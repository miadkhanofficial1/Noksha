<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MessageController extends Controller
{
    /**
     * Regex pattern to detect phone numbers (e.g. BD mobile and international formats).
     */
    protected const PHONE_REGEX = '/(?:\+?880?|01)\d{8,9}|\b(?:\+?88|01)?\d{9,11}\b|\b\d{10,14}\b/';

    /**
     * Regex pattern to detect email addresses.
     */
    protected const EMAIL_REGEX = '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/';

    /**
     * Regex pattern to detect external links and social channels.
     */
    protected const EXTERNAL_LINKS_REGEX = '/(https?:\/\/|www\.|wa\.me|wa\.link|facebook\.com|fb\.com|t\.me|telegram|whatsapp|instagram\.com|discord\.gg|linkedin\.com|skype|zoom\.us)/i';

    /**
     * Display the main Inbox hub or auto-create/open thread when ?recipient={id} is provided.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->filled('recipient')) {
            $recipientId = (int) $request->query('recipient');
            $authId = (int) auth()->id();

            if ($recipientId && $recipientId !== $authId) {
                $conversation = Conversation::where(function ($q) use ($authId, $recipientId) {
                    $q->where('buyer_id', $authId)->where('seller_id', $recipientId);
                })->orWhere(function ($q) use ($authId, $recipientId) {
                    $q->where('buyer_id', $recipientId)->where('seller_id', $authId);
                })->first();

                if (!$conversation) {
                    $conversation = Conversation::create([
                        'buyer_id' => $authId,
                        'seller_id' => $recipientId,
                        'conversation_type' => 'direct',
                        'is_frozen' => false,
                        'last_message_at' => now(),
                    ]);
                }

                return redirect()->route('inbox.show', $conversation->id);
            }
        }

        return app(InboxController::class)->index($request);
    }

    /**
     * Display a specific conversation or delegate to InboxController.
     */
    public function show(string|int $identifier, Request $request): View|RedirectResponse
    {
        return app(InboxController::class)->show($identifier, $request);
    }

    /**
     * Store and dispatch a new message within a conversation.
     * Enforces strict contact leak guard and attachment authorization.
     */
    public function store(Request $request, Conversation|string|int $conversation): JsonResponse|RedirectResponse
    {
        if (!$conversation instanceof Conversation) {
            $conversation = Conversation::find($conversation);
            if (!$conversation) {
                return $this->respondError('Conversation not found.', $request, 404);
            }
        }

        $user = Auth::user();

        // 1. Authorize thread participant or administrator
        if (!$conversation->isParticipant($user) && !$user->isAdmin()) {
            abort(403, 'Unauthorized access to this conversation thread.');
        }

        // 2. Enforce system support broadcast rules (replies strictly disabled for non-admins)
        if ($conversation->conversation_type === 'system_support' && !$user->isAdmin()) {
            return $this->respondError(
                'This is an official system notice. Replies are disabled.',
                $request,
                403
            );
        }

        // 3. Auto-unfreeze conversation if previously flagged, ensuring frictionless messaging
        if ($conversation->isFrozen()) {
            $conversation->update([
                'is_frozen' => false,
                'left_by_user_id' => null,
                'reopen_status' => 'approved',
                'reopen_requested_by' => null,
            ]);
        }

        // Validate payload
        $request->validate([
            'body' => 'nullable|string|max:5000',
            'message' => 'nullable|string|max:5000',
            'attachment' => 'nullable|file|max:51200', // max 50MB
            'message_type' => 'nullable|string|in:text,service_proposal,order_status,system_notice',
        ]);

        $body = trim((string) ($request->input('body') ?? $request->input('message') ?? ''));
        $hasAttachment = $request->hasFile('attachment');

        if (empty($body) && !$hasAttachment) {
            return $this->respondError('Message content or attachment is required.', $request, 422);
        }

        // 4. Check whether conversation has an active funded order
        $activeOrder = $conversation->activeOrder;
        $isFunded = $activeOrder && $activeOrder->isFunded();

        // 5. ANTI-BYPASS / PRIVACY GUARD: Validate against sensitive contact leakage BEFORE order is funded
        if (!$isFunded && !$user->isAdmin()) {
            if ($this->containsSensitiveContactInfo($body)) {
                return $this->respondError(
                    '⚠️ Security Policy Alert: Sharing personal phone numbers, email addresses, or external links outside Noksha is strictly prohibited.',
                    $request,
                    422
                );
            }
        }

        // 6. ATTACHMENT LOCK POLICY: Strictly disabled until order is 'funded_in_progress'
        if ($hasAttachment) {
            $isOrderFundedInProgress = $activeOrder && $activeOrder->status === 'funded_in_progress';

            if (!$isOrderFundedInProgress && !$user->isAdmin()) {
                return $this->respondError(
                    '⚠️ File attachments remain locked until a service order has been funded in progress.',
                    $request,
                    422
                );
            }
        }

        // 7. Persist Message
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'body' => $body,
            'message_type' => $request->input('message_type', 'text'),
            'is_read' => false,
            'metadata' => $request->input('metadata', null),
        ]);

        // 8. Handle Attachment upload if provided and authorized
        if ($hasAttachment) {
            $file = $request->file('attachment');
            $originalName = $file->getClientOriginalName();
            $mimeType = $file->getClientMimeType() ?: 'application/octet-stream';
            $fileSize = $file->getSize();

            $disk = config('filesystems.default', 's3');
            $path = $file->store('inbox/attachments/' . $conversation->id, $disk);

            MessageAttachment::create([
                'message_id' => $message->id,
                'file_name' => $originalName,
                'file_path' => $path,
                'file_type' => $mimeType,
                'file_size' => $fileSize,
            ]);
        }

        // Touch conversation activity
        $conversation->update(['last_message_at' => now()]);

        // Clear active typing indicator for sender and refresh online presence
        Cache::forget("typing_{$conversation->id}_{$user->id}");
        Cache::put("user_online_{$user->id}", now()->toIso8601String(), now()->addMinutes(2));

        if ($request->expectsJson() || $request->ajax()) {
            $message->load(['sender', 'attachments']);
            return response()->json([
                'status' => 'success',
                'message' => 'Message dispatched successfully.',
                'data' => [
                    'id' => $message->id,
                    'conversation_id' => $message->conversation_id,
                    'sender_id' => $message->sender_id,
                    'is_me' => true,
                    'sender_name' => $user->name,
                    'sender_initials' => $user->initials,
                    'sender_avatar' => $user->avatar_url,
                    'body' => $message->body,
                    'message_type' => $message->message_type,
                    'metadata' => $message->metadata,
                    'created_at_human' => $message->created_at ? $message->created_at->format('H:i') : '',
                    'attachments' => $message->attachments->map(fn($a) => [
                        'file_name' => $a->file_name,
                        'url' => $a->url,
                        'size' => $a->formatted_size,
                    ]),
                ],
            ]);
        }

        return redirect()->route('inbox.show', $conversation->id)
            ->with('success', 'Message sent successfully.');
    }

    /**
     * Inspect text for sensitive contact info (phone, email, external URLs/socials).
     */
    protected function containsSensitiveContactInfo(string $text): bool
    {
        if (empty($text)) {
            return false;
        }

        // 1. Email check
        if (preg_match(self::EMAIL_REGEX, $text)) {
            return true;
        }

        // 2. External links & social domains check
        if (preg_match(self::EXTERNAL_LINKS_REGEX, $text)) {
            return true;
        }

        // 3. Phone check (clean whitespace, dots, and hyphens to catch spaced numbers like 0 1 7 ...)
        $stripped = preg_replace('/[\s\-\.\(\)]/', '', $text);
        if (preg_match(self::PHONE_REGEX, $text) || preg_match('/(?:\+?88|01)\d{8,11}/', $stripped)) {
            return true;
        }

        return false;
    }

    /**
     * Delete a conversation thread and its messages.
     * Verifies the authenticated user is a participant.
     */
    public function destroy(Request $request, Conversation|string|int $conversation): RedirectResponse|JsonResponse
    {
        if (!$conversation instanceof Conversation) {
            $conversation = Conversation::find($conversation);
            if (!$conversation) {
                return $this->respondError('Conversation not found.', $request, 404);
            }
        }

        $user = Auth::user();

        // 1. Authorize thread participant or administrator
        if (!$conversation->isParticipant($user) && !$user->isAdmin()) {
            abort(403, 'Unauthorized access to delete this conversation.');
        }

        // 2. Safely remove message attachment files from storage
        try {
            $conversation->load('messages.attachments');
            $disk = config('filesystems.default', 's3');
            foreach ($conversation->messages as $msg) {
                foreach ($msg->attachments as $att) {
                    if ($att->file_path && Storage::disk($disk)->exists($att->file_path)) {
                        Storage::disk($disk)->delete($att->file_path);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Continue deletion even if storage driver fails
        }

        // 3. Clear active order foreign key reference to prevent circular FK constraint violation
        $conversation->update(['active_order_id' => null]);

        // 4. Delete messages and conversation
        $conversation->messages()->delete();
        $conversation->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Conversation deleted successfully.',
            ]);
        }

        return redirect()->route('inbox.index')
            ->with('success', 'Conversation deleted successfully.');
    }

    /**
     * Format standardized error response for both JSON and standard web requests.
     */
    protected function respondError(string $message, Request $request, int $statusCode = 422): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'error',
                'message' => $message,
            ], $statusCode);
        }

        return back()
            ->withInput()
            ->withErrors(['body' => $message])
            ->with('error', $message);
    }
}
