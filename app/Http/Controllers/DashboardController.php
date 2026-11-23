<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Resource;
use App\Models\Review;
use App\Models\SellerVerification;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Unified Top-Tabs User & Seller Dashboard (/dashboard).
     */
    public function index(Request $request): View
    {
        $user = auth()->user();

        // ==========================================
        // 1. BUYER & GENERAL USER DATA
        // ==========================================
        $orders = Order::where('user_id', $user->id)
            ->with(['items.resource.category', 'items.resource.owner'])
            ->latest()
            ->get();

        $orderDownloads = $orders->pluck('items')
            ->flatten()
            ->pluck('resource')
            ->filter();

        $userWishlists = Wishlist::where('user_id', $user->id)
            ->with(['resource.category', 'resource.owner'])
            ->latest()
            ->get();

        $wishlistItems = $userWishlists->pluck('resource')->filter();
        $cartCount = Cart::where('user_id', $user->id)->count();

        $ordersCount = $orders->count();
        $downloadsCount = $orderDownloads->count();
        $wishlistCount = $wishlistItems->count();

        // Hired Services (Buyer hired creators)
        $hiredServices = \App\Models\ServiceOrder::where('buyer_id', $user->id)
            ->with(['service', 'seller', 'reviews'])
            ->latest()
            ->get();
        $hiredServicesCount = $hiredServices->count();

        // ==========================================
        // 2. CONTRIBUTOR / SELLER STUDIO DATA
        // ==========================================
        $contributorResources = Resource::where('user_id', $user->id)
            ->with(['category', 'orderItems.order'])
            ->latest()
            ->get();
        $myAssets = $contributorResources;

        $totalResources = $contributorResources->count();
        $totalDownloads = (int) $contributorResources->sum('downloads');
        $totalViews = (int) $contributorResources->sum('views');
        $pendingApproval = $contributorResources->where('status', 'pending')->count();
        $approvedResources = $contributorResources->where('status', 'approved')->count();
        $rejectedResources = $contributorResources->where('status', 'rejected')->count();

        $sellerResourceIds = $contributorResources->pluck('id');

        // Sales and Earnings (50% Contributor Royalty)
        $completedSalesQuery = OrderItem::whereIn('resource_id', $sellerResourceIds)
            ->whereHas('order', function ($q) {
                $q->where('payment_status', 'completed');
            })
            ->with(['order.user', 'resource'])
            ->latest();

        $completedSales = $completedSalesQuery->get();
        $totalSales = $completedSales->count();
        $grossSales = (float) $completedSales->sum('price');
        $contestWinnings = (float) ($user->balance ?? 0);
        $totalEarnings = ($grossSales * 0.50) + $contestWinnings; // 50.00% royalty + contest escrow prizes
        $recentSales = $completedSales->take(15);

        // Verification application record
        $verification = SellerVerification::where('user_id', $user->id)->first();

        // Creative Services (Max 5 per creator)
        $creatorServices = \App\Models\Service::where('user_id', $user->id)->withCount('orders')->latest()->get();
        $creatorServicesCount = $creatorServices->count();

        // Seller Reviews
        $sellerReviews = Review::whereIn('resource_id', $sellerResourceIds)
            ->with(['user', 'resource'])
            ->latest()
            ->get();

        $avgRating = $sellerReviews->avg('rating') ? number_format($sellerReviews->avg('rating'), 1) : '5.0';
        $totalReviews = $sellerReviews->count();

        // Categories for embedded upload form (auto-seed if empty)
        if (Category::count() === 0) {
            $defaultCategories = [
                ['name' => 'Graphics', 'slug' => 'graphics', 'icon' => 'bi-palette'],
                ['name' => 'UI Kit', 'slug' => 'ui-kit', 'icon' => 'bi-layers-fill'],
                ['name' => 'Mockups', 'slug' => 'mockups', 'icon' => 'bi-box'],
                ['name' => 'Templates', 'slug' => 'templates', 'icon' => 'bi-window'],
                ['name' => 'Illustrations', 'slug' => 'illustrations', 'icon' => 'bi-stars'],
                ['name' => 'Icons', 'slug' => 'icons', 'icon' => 'bi-vector-pen'],
                ['name' => 'Fonts', 'slug' => 'fonts', 'icon' => 'bi-fonts'],
            ];
            $now = now();
            foreach ($defaultCategories as $cat) {
                Category::updateOrCreate(
                    ['slug' => $cat['slug']],
                    [
                        'name' => $cat['name'],
                        'icon' => $cat['icon'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }
        $categories = Category::all();

        // Top Performing AI Tags
        $allTags = $contributorResources->pluck('tags')->flatten()->filter()->toArray();
        $tagCounts = array_count_values(array_map('strtolower', $allTags));
        arsort($tagCounts);
        $topTags = array_slice($tagCounts, 0, 8, true);

        $totalSpent = (float) $orders->where('payment_status', 'completed')->sum('total');
        $isUserAdmin = $user->isAdmin();
        $isUserContributor = $user->isContributor();
        $isUserKycPending = $user->isKycPending();
        $isUserKycRejectedInCooldown = $user->isKycRejectedInCooldown();
        $kycCooldownDate = $user->getKycCooldownRemainingDate();
        $kycRejectionReason = $user->getKycRejectionReason();
        $userBadgeLabel = $user->getRoleBadgeLabel();

        // Active mode (seller or buyer)
        $tabParam = $request->query('tab');
        $isApproved = ($isUserAdmin || $isUserContributor);
        $defaultMode = $isApproved ? session('dashboard_mode', $user->active_mode ?? 'seller') : 'buyer';
        if (in_array($tabParam, ['upload', 'designs', 'services', 'wallet']) && $isApproved) {
            $initialMode = 'seller';
        } else {
            $requestedMode = $request->query('mode', session('dashboard_mode', $defaultMode));
            $initialMode = ($requestedMode === 'seller' && $isApproved) ? 'seller' : 'buyer';
        }

        return view('dashboard', compact(
            'user',
            'tabParam',
            'orders',
            'orderDownloads',
            'wishlistItems',
            'cartCount',
            'ordersCount',
            'downloadsCount',
            'wishlistCount',
            'totalSpent',
            'contributorResources',
            'totalResources',
            'totalDownloads',
            'totalViews',
            'pendingApproval',
            'approvedResources',
            'rejectedResources',
            'totalSales',
            'grossSales',
            'totalEarnings',
            'recentSales',
            'verification',
            'sellerReviews',
            'avgRating',
            'totalReviews',
            'categories',
            'topTags',
            'initialMode',
            'isUserAdmin',
            'isUserContributor',
            'isUserKycPending',
            'isUserKycRejectedInCooldown',
            'kycCooldownDate',
            'kycRejectionReason',
            'userBadgeLabel',
            'creatorServices',
            'creatorServicesCount',
            'hiredServices',
            'hiredServicesCount',
            'myAssets'
        ));
    }

    /**
     * Submit a payout withdrawal request (Minimum threshold: 1,000 BDT).
     */
    public function requestPayout(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $sellerResourceIds = Resource::where('user_id', $user->id)->pluck('id');

        $grossSales = (float) OrderItem::whereIn('resource_id', $sellerResourceIds)
            ->whereHas('order', function ($q) {
                $q->where('payment_status', 'completed');
            })->sum('price');

        $contestWinnings = (float) ($user->balance ?? 0);
        $availableBalance = ($grossSales * 0.50) + $contestWinnings;

        // Enforce strict 1,000 BDT minimum withdrawal threshold
        if ($availableBalance < 1000) {
            return redirect()->to(route('dashboard') . '#wallet')
                ->with('error', 'Minimum balance for payout is 1,000 BDT.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1000', 'max:' . $availableBalance],
            'payment_method' => ['required', 'in:bkash,nagad,bank'],
            'account_type' => ['nullable', 'string', 'in:personal,merchant'],
            'phone' => ['required_if:payment_method,bkash,nagad', 'nullable', 'string', 'max:25'],
            'bank_name' => ['required_if:payment_method,bank', 'nullable', 'string', 'max:100'],
            'account_name' => ['required_if:payment_method,bank', 'nullable', 'string', 'max:100'],
            'account_number' => ['required_if:payment_method,bank', 'nullable', 'string', 'max:50'],
            'routing_number' => ['nullable', 'string', 'max:50'],
        ], [
            'amount.min' => 'Minimum payout amount is 1,000 BDT.',
            'amount.max' => 'Insufficient available balance.',
            'payment_method.required' => 'Please select a payment gateway.',
            'phone.required_if' => 'Phone number is required.',
            'bank_name.required_if' => 'Bank name is required.',
            'account_name.required_if' => 'Account holder name is required.',
            'account_number.required_if' => 'Account number is required.',
        ]);

        $gatewayName = strtoupper($validated['payment_method']);

        // Send confirmation notification to Contributor
        Notification::send(
            $user->id,
            'Payout Request Submitted',
            "Your payout request for ৳" . number_format($validated['amount'], 2) . " via {$gatewayName} has been received and will be processed within 24-48 hours.",
            'seller',
            route('dashboard') . '#wallet'
        );

        // Send alert notification to Administrators
        $adminUsers = User::whereIn('role', ['admin', 'super_admin'])->get();
        foreach ($adminUsers as $admin) {
            Notification::send(
                $admin->id,
                'New Payout Request',
                "Contributor {$user->name} requested ৳" . number_format($validated['amount'], 2) . " via {$gatewayName}",
                'admin',
                route('admin.payouts.index')
            );
        }

        return redirect()->to(route('dashboard') . '#wallet')
            ->with('success', 'Payout request submitted successfully! Funds will be disbursed within 24-48 hours.');
    }

    /**
     * Update an existing digital asset owned by the authenticated contributor.
     */
    public function updateResource(Request $request, Resource $resource): RedirectResponse
    {
        if ($resource->user_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'category' => 'nullable|string',
            'description' => 'nullable|string',
            'tags' => 'nullable|string',
            'cover_image' => 'nullable|file|mimes:jpeg,png,webp,jpg|max:5120',
            'source_file' => 'nullable|file|max:102400',
        ]);

        $resource->title = $request->title;
        $resource->price = (float) $request->price;
        $resource->is_paid = $resource->price > 0;

        if ($request->filled('category_id')) {
            $resource->category_id = $request->category_id;
        } elseif ($request->filled('category')) {
            $resource->category = $request->category;
        }

        if ($request->has('description')) {
            $resource->description = $request->description;
        }

        if ($request->has('tags')) {
            $resource->tags = $request->tags;
        }

        // Replace Cover Image if uploaded
        if ($request->hasFile('cover_image')) {
            $coverPath = $request->file('cover_image')->store('resources/previews', 'public');
            $resource->preview_image = $coverPath;
            $resource->thumbnail_path = $coverPath;
        }

        // Replace Source File if uploaded
        if ($request->hasFile('source_file')) {
            $sourceFile = $request->file('source_file');
            $ext = strtolower($sourceFile->getClientOriginalExtension());
            $allowed = ['psd', 'ai', 'fig', 'eps', 'svg', 'zip'];
            if (!in_array($ext, $allowed)) {
                return redirect()->to(route('dashboard') . '#assets')
                    ->with('error', 'Source file must be one of: .PSD, .AI, .FIG, .EPS, .SVG, or .ZIP.');
            }
            $sourcePath = $sourceFile->store('resources/source_files', 'public');
            $resource->source_file_path = $sourcePath;
            $resource->file_path = $sourcePath;
            $resource->file_type = strtoupper($ext);
        }

        $resource->save();

        return redirect()->to(route('dashboard') . '#assets')
            ->with('success', 'Asset "' . $resource->title . '" updated successfully!');
    }

    /**
     * Delete a design resource owned by the authenticated contributor.
     */
    public function destroyResource(Resource $resource): RedirectResponse
    {
        if ($resource->user_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        $title = $resource->title;
        $resource->delete();

        return redirect()->to(route('dashboard') . '#assets')
            ->with('success', 'Asset "' . $title . '" deleted successfully from your portfolio.');
    }

    /**
     * Switch user active mode between Buyer and Seller/Contributor.
     */
    public function switchMode(Request $request): RedirectResponse
    {
        $user = auth()->user();

        if (!$user->isApprovedContributor()) {
            return redirect()->route('contributor.apply')
                ->with('error', 'Please apply and get approved as a verified Contributor before accessing Contributor Mode.');
        }

        $targetMode = $request->input('mode');
        if (!in_array($targetMode, ['buyer', 'seller'])) {
            $targetMode = ($user->active_mode === 'seller') ? 'buyer' : 'seller';
        }

        $user->update(['active_mode' => $targetMode]);

        $modeLabel = ($targetMode === 'seller') ? 'Contributor Mode' : 'Buyer Mode';
        return redirect()->back()->with('success', "Switched to {$modeLabel} successfully.");
    }

    /**
     * Mark the creator upload guidelines as seen for the authenticated user.
     */
    public function markGuidelinesSeen(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = auth()->user();
        if ($user) {
            $user->update(['has_seen_creator_guidelines' => true]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Creator guidelines marked as seen.',
        ]);
    }
}
