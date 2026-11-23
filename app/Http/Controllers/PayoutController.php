<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\OrderItem;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PayoutController extends Controller
{
    /**
     * Minimum allowed payout threshold in BDT.
     */
    public const MIN_WITHDRAWAL_AMOUNT = 500.00;

    /**
     * Display the Seller Earnings & Withdrawal management dashboard.
     */
    public function index(): View|RedirectResponse
    {
        $user = auth()->user();

        // If not an approved contributor, redirect cleanly to wallet financial hub with payouts tab
        if (!$user || !$user->isApprovedContributor()) {
            return redirect()->route('wallet.index', ['tab' => 'payouts']);
        }

        $wallet = $user->wallet;

        // 1. Calculate Gross Sales from completed orders containing this user's resources
        $orderSales = (float) OrderItem::whereHas('resource', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->whereHas('order', function ($query) {
            $query->where('payment_status', 'completed');
        })->sum('price');

        // Check wallet template sales transactions
        $walletSales = (float) WalletTransaction::where('user_id', $user->id)
            ->where('type', 'template_sale')
            ->sum('amount');
        $calculatedGross = $walletSales > 0 ? round($walletSales / 0.85, 2) : 0.00;

        $totalGrossSales = max($orderSales, $calculatedGross);

        // 2. Net Available Royalties Balance (Strict Seller Earnings Only, excluding buyer deposits)
        $availableBalance = (float) ($user->earnings_balance);

        // 3. Pending Withdrawal Sum
        $pendingWithdrawals = (float) Withdrawal::where('user_id', $user->id)
            ->where('status', 'pending')
            ->sum('amount');

        // 4. Lifetime Completed Payouts
        $completedPayouts = (float) Withdrawal::where('user_id', $user->id)
            ->where('status', 'approved')
            ->sum('amount');

        // 5. Paginated Withdrawal Requests Ledger
        $withdrawals = Withdrawal::where('user_id', $user->id)
            ->latest()
            ->paginate(10);

        $minThreshold = self::MIN_WITHDRAWAL_AMOUNT;
        $shoppingBalance = (float) ($user->wallet_balance);

        return view('seller.payouts', compact(
            'totalGrossSales',
            'availableBalance',
            'shoppingBalance',
            'pendingWithdrawals',
            'completedPayouts',
            'withdrawals',
            'minThreshold'
        ));
    }

    /**
     * Submit a new withdrawal payout request.
     */
    public function requestWithdrawal(Request $request): RedirectResponse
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
        $wallet = $user->wallet ?? \App\Models\Wallet::firstOrCreate(['user_id' => $user->id], ['balance' => 0.00, 'earnings_balance' => 0.00]);
        $amount = (float) $validated['amount'];
        $availableEarnings = (float) $user->earnings_balance;

        $pendingWithdrawals = (float) Withdrawal::where('user_id', $user->id)
            ->where('status', 'pending')
            ->sum('amount');
        $effectiveAvailable = max(0.0, $availableEarnings - $pendingWithdrawals);

        // Ensure sufficient available seller royalties balance
        if ($effectiveAvailable < $amount) {
            return back()->with('error', "Insufficient available seller earnings balance. You requested ৳" . number_format($amount, 2) . ", but your available royalty earnings balance after pending requests is ৳" . number_format($effectiveAvailable, 2) . ". (Pending payouts: ৳" . number_format($pendingWithdrawals, 2) . ")");
        }

        // Create Withdrawal record with status = 'pending' (funds NOT deducted yet; deducted upon admin approval)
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
            'nagad' => 'Nagad',
            'bank' => 'Bank Transfer',
            default => strtoupper($validated['payment_method']),
        };

        // Log transaction in wallet_transactions
        WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'user_id' => $user->id,
            'type' => 'withdrawal',
            'amount' => $amount,
            'credits_transacted' => 0,
            'balance_after' => $user->fresh()->earnings_balance,
            'description' => "Payout request #WTH-{$withdrawal->id} via {$methodLabel} ({$validated['account_details']})",
            'status' => 'pending',
        ]);

        // Send in-app notification to the seller
        Notification::send(
            $user->id,
            'Withdrawal Request Submitted',
            "Your payout request #WTH-{$withdrawal->id} for ৳" . number_format($amount, 2) . " via {$methodLabel} is pending approval and processing.",
            'seller',
            route('seller.payouts.index')
        );

        return back()->with('success', "✅ Withdrawal request for ৳" . number_format($amount, 2) . " submitted successfully! Our financial team will review and disburse your funds within 24-48 business hours.");
    }
}
