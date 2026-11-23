<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class WalletController extends Controller
{
    /**
     * Minimum allowed withdrawal payout threshold in BDT.
     */
    public const MIN_WITHDRAWAL_AMOUNT = 500.00;

    /**
     * Display the Central Financial Hub & BDT Wallet Ledger.
     */
    public function index(): View
    {
        $user = auth()->user();
        $wallet = $user->wallet ?? Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0.00, 'earnings_balance' => 0.00]
        );

        // Paginated transaction ledger
        $transactions = WalletTransaction::where('user_id', $user->id)
            ->latest()
            ->paginate(15);

        $balance = (float) ($wallet->balance ?? $user->balance ?? 0.00);
        $earningsBalance = (float) ($user->earnings_balance ?? $wallet->earnings_balance ?? 0.00);

        // Pending payouts held in verification
        $pendingPayoutsTotal = (float) Withdrawal::where('user_id', $user->id)
            ->where('status', 'pending')
            ->sum('amount');
        $availableWithdrawable = max(0.0, $balance - $pendingPayoutsTotal);

        // Permissions & balances: Allowed for creators, sellers, admins, or any user with withdrawable balance
        $canWithdraw = $user->isSellerOrCreator() || $user->isAdmin() || $balance >= self::MIN_WITHDRAWAL_AMOUNT;

        return view('wallet.index', compact(
            'wallet',
            'transactions',
            'canWithdraw',
            'balance',
            'earningsBalance',
            'pendingPayoutsTotal',
            'availableWithdrawable'
        ));
    }

    /**
     * Manual deposit confirmation (bKash, Nagad, Bank Card).
     * Enforces Admin Approval: funds are NOT auto-credited.
     */
    public function deposit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:10', 'max:100000'],
            'payment_method' => ['required', 'string', 'in:bkash,nagad,rocket,card'],
            'sender_number' => ['required', 'string', 'max:50'],
            'transaction_id' => [
                'required',
                'string',
                'max:100',
                function ($attribute, $value, $fail) {
                    $cleanTrx = strtoupper(trim($value));
                    $exists = WalletTransaction::where('trx_id', $cleanTrx)
                        ->whereIn('status', ['pending', 'approved', 'completed'])
                        ->exists();
                    if ($exists) {
                        $fail('This Transaction ID (TrxID) has already been submitted or approved.');
                        return;
                    }
                    $existsInDesc = WalletTransaction::where('description', 'like', "%TrxID: {$cleanTrx}%")
                        ->whereIn('status', ['pending', 'approved', 'completed'])
                        ->exists();
                    if ($existsInDesc) {
                        $fail('This Transaction ID (TrxID) has already been submitted or approved.');
                    }
                },
            ],
        ], [
            'amount.required' => 'Please enter a deposit amount.',
            'amount.min' => 'Minimum deposit amount is ৳10.00.',
            'payment_method.required' => 'Please select a payment method.',
            'sender_number.required' => 'Please enter your sender mobile number.',
            'transaction_id.required' => 'Please enter the transaction ID (TrxID).',
        ]);

        $user = auth()->user();
        $wallet = $user->wallet ?? Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0.00, 'earnings_balance' => 0.00]
        );

        $methodName = match ($validated['payment_method']) {
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            'rocket' => 'Rocket',
            'card' => 'Bank Card',
            default => 'Payment Gateway',
        };

        $amount = (float) $validated['amount'];
        $sender = trim($validated['sender_number']);
        $trxId = strtoupper(trim($validated['transaction_id']));

        $descParts = ["Manual deposit via {$methodName}"];
        if ($sender) {
            $descParts[] = "Sender: {$sender}";
        }
        if ($trxId) {
            $descParts[] = "TrxID: {$trxId}";
        }
        $description = implode(' | ', $descParts);

        // Record pending deposit without immediately incrementing balance
        WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'user_id' => $user->id,
            'type' => 'deposit',
            'amount' => $amount,
            'credits_transacted' => 0,
            'balance_after' => (float) ($wallet->balance ?? 0.00),
            'reference_type' => 'manual_deposit',
            'payment_method' => $methodName,
            'sender_number' => $sender,
            'trx_id' => $trxId,
            'description' => $description,
            'status' => 'pending',
        ]);

        // Send in-app notification to the user
        Notification::send(
            $user->id,
            'Deposit Request Submitted',
            "Deposit request of ৳" . number_format($amount, 2) . " (TrxID: {$trxId}) submitted! Your balance will be credited once verified by Noksha Admin.",
            'finance',
            route('wallet.index')
        );

        $confirmationMsg = "Deposit request of ৳" . number_format($amount, 2) . " (TrxID: {$trxId}) submitted! Your balance will be credited once verified by Noksha Admin.";

        return back()->with('success', $confirmationMsg);
    }

    /**
     * Submit a creator payout / withdrawal request.
     * Enforces Admin Approval: does NOT immediately deduct balance or auto-complete.
     */
    public function withdraw(Request $request): RedirectResponse
    {
        $minThreshold = self::MIN_WITHDRAWAL_AMOUNT;

        $validated = $request->validate([
            'amount' => ['required', 'numeric', "min:{$minThreshold}"],
            'payment_method' => ['required', 'string', 'in:bkash,nagad,bank'],
            'account_details' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'Please enter the withdrawal amount.',
            'amount.min' => "Minimum payout threshold is ৳" . number_format($minThreshold, 2) . ".",
            'payment_method.required' => 'Please select a payout method.',
            'payment_method.in' => 'Selected payout method is not supported.',
            'account_details.required' => 'Please enter your phone number or bank account details.',
        ]);

        $user = auth()->user();

        if (!$user) {
            return back()->with('error', 'Please log in to submit a payout request.');
        }

        $wallet = $user->wallet ?? Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0.00, 'earnings_balance' => 0.00]
        );

        $amount = (float) $validated['amount'];
        $walletBalance = (float) ($wallet->balance ?? $user->balance ?? 0.00);

        // Calculate currently pending payout requests
        $pendingPayoutsTotal = (float) Withdrawal::where('user_id', $user->id)
            ->where('status', 'pending')
            ->sum('amount');

        $availableWithdrawable = max(0.0, $walletBalance - $pendingPayoutsTotal);

        if ($amount > $availableWithdrawable) {
            return back()->with(
                'error',
                "Insufficient available balance. You have ৳" . number_format($walletBalance, 2) . " total balance, with ৳" . number_format($pendingPayoutsTotal, 2) . " held in pending payouts. Maximum available to withdraw is ৳" . number_format($availableWithdrawable, 2) . "."
            );
        }

        // Create Withdrawal model record with status = 'pending' (funds NOT deducted yet)
        $withdrawal = Withdrawal::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'payment_method' => $validated['payment_method'],
            'account_details' => $validated['account_details'],
            'status' => 'pending',
            'note' => $validated['note'] ?? null,
        ]);

        $methodLabel = match ($validated['payment_method']) {
            'bkash' => 'bKash Personal',
            'nagad' => 'Nagad Personal',
            'bank' => 'Bank Transfer',
            default => strtoupper($validated['payment_method']),
        };

        // Record pending withdrawal transaction in wallet_transactions (status = 'pending')
        WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'user_id' => $user->id,
            'type' => 'withdrawal',
            'amount' => $amount,
            'credits_transacted' => 0,
            'balance_after' => $walletBalance,
            'reference_type' => 'withdrawal_request',
            'reference_id' => $withdrawal->id,
            'payment_method' => $methodLabel,
            'sender_number' => $validated['account_details'],
            'description' => "Payout request #WTH-{$withdrawal->id} via {$methodLabel} ({$validated['account_details']})" . (!empty($validated['note']) ? " | Note: {$validated['note']}" : ""),
            'status' => 'pending',
        ]);

        // Send in-app notification to the user
        if (class_exists(Notification::class)) {
            Notification::send(
                $user->id,
                'Payout Request Submitted',
                "Your payout request #WTH-{$withdrawal->id} for ৳" . number_format($amount, 2) . " via {$methodLabel} has been submitted for Admin approval.",
                'finance',
                route('wallet.index')
            );
        }

        return back()->with('success', "Payout request #WTH-{$withdrawal->id} of ৳" . number_format($amount, 2) . " submitted! Funds are held pending admin review and disbursement within 24–48 business hours.");
    }

    /**
     * Legacy credit purchase method (maintained for route stability).
     */
    public function buyCredits(Request $request): RedirectResponse
    {
        return redirect()->route('wallet.index')->with('info', 'Credit bundles have been retired. All Noksha services and templates now use pure BDT wallet balances directly.');
    }
}
