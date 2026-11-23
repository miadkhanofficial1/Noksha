<?php

namespace App\Http\Controllers;

use App\Models\Contest;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminFinanceController extends Controller
{
    /**
     * Authorize that the current authenticated user is an administrator.
     */
    protected function checkAdminAuthorization(): void
    {
        $user = auth()->user();

        if (!$user) {
            abort(403, 'Unauthorized. Please sign in to access the financial control room.');
        }

        $isAdmin = false;
        if (method_exists($user, 'isAdmin')) {
            $isAdmin = $user->isAdmin();
        } elseif (isset($user->is_admin) && $user->is_admin) {
            $isAdmin = true;
        } elseif (in_array($user->role ?? '', ['admin', 'super_admin'])) {
            $isAdmin = true;
        }

        abort_unless($isAdmin, 403, 'Forbidden. You do not have permission to access the financial analytics console.');
    }

    /**
     * Display the Super Admin Financial Analytics & Platform Commission overview dashboard.
     */
    public function index(Request $request): View
    {
        $this->checkAdminAuthorization();

        // 1. Template Sales Gross Volume
        $orderSales = (float) Order::where('payment_status', 'completed')->sum('total');
        $walletSales = (float) WalletTransaction::where('type', 'template_purchase')->sum('amount');
        $templateGmv = max($orderSales, $walletSales);

        // 2. Contest Prize Pools & Fees
        $contestPrizeGmv = (float) Contest::whereNotIn('status', ['rejected', 'cancelled'])->sum('prize_amount');
        $contestFees = (float) Contest::whereNotIn('status', ['rejected', 'cancelled'])->sum('posting_fee');

        // Platform Gross Volume (GMV): Total BDT transacted across template sales & contest prize pools
        $totalGmv = $templateGmv + $contestPrizeGmv;

        // Net Platform Commission Revenue: 15% marketplace commission from template sales + contest escrow/posting fees
        $templateCommission = $templateGmv * 0.15;
        $totalCommissionRevenue = $templateCommission + $contestFees;

        // 3. Total AI Credit Sales: Sum of BDT revenue from users purchasing AI token packages
        $totalAiCreditSales = (float) WalletTransaction::where('type', 'credit_purchase')->sum('amount');

        // 4. Active Escrow Locked Funds: Ongoing, unawarded contests
        $activeEscrowFunds = (float) Contest::whereIn('status', ['active', 'judging', 'handover'])->sum('prize_amount');

        // 5. Pending Payouts Pipeline: Total BDT of pending creator withdrawal requests
        $pendingPayoutsSum = (float) Withdrawal::where('status', 'pending')->sum('amount');
        $pendingPayoutsCount = Withdrawal::where('status', 'pending')->count();
        $approvedPayoutsSum = (float) Withdrawal::where('status', 'approved')->sum('amount');

        // Pending Creator Withdrawals Queue
        $pendingWithdrawals = Withdrawal::with('user')
            ->where('status', 'pending')
            ->latest()
            ->get();

        // 5.5 Pending Manual Deposit Approvals Queue
        $pendingDeposits = WalletTransaction::with('user')
            ->where('type', 'deposit')
            ->where('status', 'pending')
            ->latest()
            ->get();
        $pendingDepositsCount = $pendingDeposits->count();
        $pendingDepositsSum = (float) $pendingDeposits->sum('amount');

        // Recent Completed/Processed Withdrawals
        $recentWithdrawals = Withdrawal::with('user')
            ->whereIn('status', ['approved', 'rejected'])
            ->latest()
            ->take(8)
            ->get();

        // 6. Ledger Audit Log (Paginated & Searchable)
        $search = trim($request->input('search', ''));
        $typeFilter = $request->input('type', 'all');

        $ledgerQuery = WalletTransaction::with(['user', 'wallet'])->latest();

        if (!empty($search)) {
            $ledgerQuery->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('reference_id', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($typeFilter !== 'all' && !empty($typeFilter)) {
            $ledgerQuery->where('type', $typeFilter);
        }

        $ledgerTransactions = $ledgerQuery->paginate(15)->withQueryString();

        // Available distinct transaction types for filter
        $transactionTypes = WalletTransaction::select('type')
            ->distinct()
            ->pluck('type')
            ->filter()
            ->values();

        return view('admin.finance.index', compact(
            'totalGmv',
            'templateGmv',
            'contestPrizeGmv',
            'totalCommissionRevenue',
            'templateCommission',
            'contestFees',
            'totalAiCreditSales',
            'activeEscrowFunds',
            'pendingPayoutsSum',
            'pendingPayoutsCount',
            'pendingDeposits',
            'pendingDepositsCount',
            'pendingDepositsSum',
            'approvedPayoutsSum',
            'pendingWithdrawals',
            'recentWithdrawals',
            'ledgerTransactions',
            'transactionTypes',
            'search',
            'typeFilter'
        ));
    }

    /**
     * Approve a pending creator payout request, permanently deduct funds from wallet balance, and disburse.
     */
    public function approveWithdrawal(int|string $id): RedirectResponse
    {
        $this->checkAdminAuthorization();

        $withdrawal = Withdrawal::with('user')->findOrFail($id);

        if ($withdrawal->status === 'approved') {
            return back()->with('info', "Withdrawal #WTH-{$withdrawal->id} has already been approved.");
        }

        DB::transaction(function () use ($withdrawal) {
            $seller = $withdrawal->user;
            $wallet = $seller->wallet ?? Wallet::firstOrCreate(['user_id' => $seller->id], ['balance' => 0.00]);

            // Deduct the requested payout amount permanently from wallet balance upon Admin approval
            $wallet->decrement('balance', $withdrawal->amount);
            if (Schema::hasColumn('users', 'balance')) {
                $seller->update(['balance' => $wallet->balance]);
            }

            // Also deduct from earnings_balance if creator has earnings
            if (Schema::hasColumn('users', 'earnings_balance') && ($seller->earnings_balance ?? 0) >= $withdrawal->amount) {
                $seller->decrement('earnings_balance', $withdrawal->amount);
            }
            if (Schema::hasColumn('wallets', 'earnings_balance') && ($wallet->earnings_balance ?? 0) >= $withdrawal->amount) {
                $wallet->decrement('earnings_balance', $withdrawal->amount);
            }

            $withdrawal->update(['status' => 'approved']);

            // Find matching pending withdrawal transaction in wallet ledger and mark as completed with final balance_after
            $tx = WalletTransaction::where('user_id', $withdrawal->user_id)
                ->whereIn('type', ['withdrawal', 'payout'])
                ->where(function ($q) use ($withdrawal) {
                    $q->where('reference_id', $withdrawal->id)
                      ->orWhere('description', 'like', "%#WTH-{$withdrawal->id}%");
                })
                ->latest()
                ->first();

            if (!$tx) {
                $tx = WalletTransaction::where('user_id', $withdrawal->user_id)
                    ->whereIn('type', ['withdrawal', 'payout'])
                    ->where('status', 'pending')
                    ->where('amount', $withdrawal->amount)
                    ->latest()
                    ->first();
            }

            if ($tx) {
                $tx->update([
                    'status' => 'completed',
                    'balance_after' => $wallet->balance,
                ]);
            }

            // Send in-app notification to the user
            Notification::send(
                $withdrawal->user_id,
                'Payout Approved & Disbursed',
                "Your payout request of ৳" . number_format($withdrawal->amount, 2) . " has been approved and disbursed.",
                'finance',
                route('wallet.index')
            );
        });

        return back()->with('success', "✅ Payout #WTH-{$withdrawal->id} of ৳" . number_format($withdrawal->amount, 2) . " for {$withdrawal->user->name} was approved and disbursed successfully.");
    }

    /**
     * Reject a creator payout request, release the pending hold on their wallet balance, and notify the user.
     */
    public function rejectWithdrawal(Request $request, int|string $id): RedirectResponse
    {
        $this->checkAdminAuthorization();

        $withdrawal = Withdrawal::with('user')->findOrFail($id);

        if ($withdrawal->status === 'rejected') {
            return back()->with('info', "Withdrawal #WTH-{$withdrawal->id} has already been rejected.");
        }

        $reason = trim($request->input('reason', $request->input('note', '')));
        if (empty($reason)) {
            $reason = 'Payout request declined by administrator (Verification or account detail mismatch).';
        }

        DB::transaction(function () use ($withdrawal, $reason) {
            $withdrawal->update([
                'status' => 'rejected',
                'note' => $reason,
            ]);

            // Notice: Funds were NEVER deducted on request submission, so rejecting simply releases the held pending amount!
            // No manual refund transaction needed because funds remained in the user's wallet.
            $origTx = WalletTransaction::where('user_id', $withdrawal->user_id)
                ->whereIn('type', ['withdrawal', 'payout'])
                ->where(function ($q) use ($withdrawal) {
                    $q->where('reference_id', $withdrawal->id)
                      ->orWhere('description', 'like', "%#WTH-{$withdrawal->id}%");
                })
                ->latest()
                ->first();

            if (!$origTx) {
                $origTx = WalletTransaction::where('user_id', $withdrawal->user_id)
                    ->whereIn('type', ['withdrawal', 'payout'])
                    ->where('status', 'pending')
                    ->where('amount', $withdrawal->amount)
                    ->latest()
                    ->first();
            }

            if ($origTx) {
                $origTx->update([
                    'status' => 'rejected',
                    'description' => $origTx->description . " | Declined: {$reason}",
                ]);
            }

            // Notify user
            Notification::send(
                $withdrawal->user_id,
                'Withdrawal Request Declined',
                "Your payout request #WTH-{$withdrawal->id} of ৳" . number_format($withdrawal->amount, 2) . " was declined: {$reason}. The pending hold on your wallet balance has been released.",
                'finance',
                route('wallet.index')
            );
        });

        return back()->with('success', "⚠️ Payout #WTH-{$withdrawal->id} of ৳" . number_format($withdrawal->amount, 2) . " for {$withdrawal->user->name} was rejected. The pending hold on their wallet balance has been released.");
    }

    /**
     * Approve a pending user deposit request, credit their wallet balance, and notify the user.
     */
    public function approveDeposit(int|string $id): RedirectResponse
    {
        $this->checkAdminAuthorization();

        $tx = WalletTransaction::with('user')->findOrFail($id);

        if ($tx->type !== 'deposit') {
            return back()->with('error', 'Invalid transaction type for deposit approval.');
        }

        if (in_array($tx->status, ['approved', 'completed'])) {
            return back()->with('info', "Deposit #{$tx->id} has already been approved.");
        }

        DB::transaction(function () use ($tx) {
            $user = $tx->user;
            $wallet = $user->wallet ?? Wallet::firstOrCreate(['user_id' => $user->id], ['balance' => 0.00]);

            // Increment wallet balance
            $wallet->increment('balance', $tx->amount);

            // Synchronize users.balance if column exists
            if (Schema::hasColumn('users', 'balance')) {
                $user->update(['balance' => $wallet->balance]);
            }

            // Update transaction status & balance_after
            $tx->update([
                'status' => 'approved',
                'balance_after' => $wallet->balance,
            ]);

            // In-app notification to the user
            $trxLabel = $tx->trx_id ? " (TrxID: {$tx->trx_id})" : "";
            Notification::send(
                $tx->user_id,
                'Deposit Approved & Credited',
                "Your deposit request of ৳" . number_format($tx->amount, 2) . "{$trxLabel} has been verified and credited to your wallet balance. Your available balance is now ৳" . number_format($wallet->balance, 2) . ".",
                'finance',
                route('wallet.index')
            );
        });

        return back()->with('success', "✅ Deposit #{$tx->id} of ৳" . number_format($tx->amount, 2) . " for {$tx->user->name} was approved and credited successfully.");
    }

    /**
     * Reject a user deposit request, log the rejection note, and notify the user without crediting funds.
     */
    public function rejectDeposit(Request $request, int|string $id): RedirectResponse
    {
        $this->checkAdminAuthorization();

        $tx = WalletTransaction::with('user')->findOrFail($id);

        if ($tx->type !== 'deposit') {
            return back()->with('error', 'Invalid transaction type for deposit rejection.');
        }

        if ($tx->status === 'rejected') {
            return back()->with('info', "Deposit #{$tx->id} has already been rejected.");
        }

        $reason = trim($request->input('reason', $request->input('note', '')));
        if (empty($reason)) {
            $reason = 'Deposit rejected by administrator (Invalid TrxID, mismatched sender number, or unverified payment).';
        }

        DB::transaction(function () use ($tx, $reason) {
            $tx->update([
                'status' => 'rejected',
                'description' => $tx->description . " | Rejected: {$reason}",
            ]);

            // In-app notification to the user
            $trxLabel = $tx->trx_id ? " (TrxID: {$tx->trx_id})" : "";
            Notification::send(
                $tx->user_id,
                'Deposit Request Declined',
                "Your deposit request of ৳" . number_format($tx->amount, 2) . "{$trxLabel} was declined by Noksha Admin. Reason: {$reason}. No funds were added.",
                'finance',
                route('wallet.index')
            );
        });

        return back()->with('success', "⚠️ Deposit #{$tx->id} of ৳" . number_format($tx->amount, 2) . " for {$tx->user->name} was rejected.");
    }
}
