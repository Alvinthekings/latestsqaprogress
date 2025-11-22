<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\PendingRegistration;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminController extends Controller
{
    /**
     * Show admin dashboard with overview statistics
     */
    public function dashboard()
    {
        // Get system statistics
        $stats = [
            'total_users' => User::count(),
            'active_users' => User::active()->count(),
            'suspended_users' => User::suspended()->count(),
            'total_accounts' => Account::count(),
            'active_accounts' => Account::where('status', 'active')->count(),
            'total_balance' => Account::sum('balance'),
            'total_transactions' => Transaction::count(),
            'pending_registrations' => PendingRegistration::where('verified_at', null)->count(),
        ];

        // Get recent activities
        $recent_users = User::with('account')->latest()->limit(5)->get();
        $recent_transactions = Transaction::with('account.user')
            ->latest()
            ->limit(10)
            ->get();

        // Get monthly statistics for charts
        $monthly_users = User::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
            ->whereYear('created_at', date('Y'))
            ->groupBy('month')
            ->pluck('count', 'month')
            ->toArray();

        $monthly_transactions = Transaction::selectRaw('MONTH(created_at) as month, COUNT(*) as count, SUM(amount) as total_amount')
            ->whereYear('created_at', date('Y'))
            ->groupBy('month')
            ->get()
            ->keyBy('month');

        return view('admin.dashboard', compact(
            'stats', 
            'recent_users', 
            'recent_transactions', 
            'monthly_users', 
            'monthly_transactions'
        ));
    }

    /**
     * Show all users with management capabilities
     */
    public function users(Request $request)
    {
        $query = User::with('accounts');

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('admin_filter')) {
            if ($request->admin_filter === 'admins') {
                $query->where('is_admin', true);
            } elseif ($request->admin_filter === 'users') {
                $query->where('is_admin', false);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('username', 'LIKE', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    /**
     * Show specific user details
     */
    public function showUser(User $user)
    {
        $user->load(['accounts.transactions' => function($query) {
            $query->latest()->limit(10);
        }]);

        $stats = [
            'total_accounts' => $user->accounts->count(),
            'total_balance' => $user->accounts->sum('balance'),
            'total_transactions' => $user->accounts->sum(function($account) {
                return $account->transactions->count();
            }),
            'last_transaction' => $user->accounts->flatMap->transactions->sortByDesc('created_at')->first(),
        ];

        return view('admin.users.show', compact('user', 'stats'));
    }

    /**
     * Update user status (suspend, unsuspend, ban)
     */
    public function updateUserStatus(Request $request, User $user)
    {
        $request->validate([
            'status' => 'required|in:active,suspended,banned',
            'reason' => 'nullable|string|max:500'
        ]);

        $oldStatus = $user->status;
        $user->update(['status' => $request->status]);

        // Log the status change (you could create an admin_logs table for this)
        \Log::info("Admin {$request->user()->name} changed user {$user->name} status from {$oldStatus} to {$request->status}. Reason: " . ($request->reason ?: 'No reason provided'));

        return back()->with('success', "User status updated to {$request->status} successfully.");
    }

    /**
     * Toggle admin status for a user
     */
    public function toggleAdmin(Request $request, User $user)
    {
        $request->validate([
            'admin_role' => 'nullable|in:admin,moderator,super_admin'
        ]);

        if ($user->isAdmin()) {
            $user->removeAdmin();
            $message = "Admin privileges removed from {$user->name}";
        } else {
            $role = $request->admin_role ?: 'admin';
            $user->makeAdmin($role);
            $message = "Admin privileges granted to {$user->name} as {$role}";
        }

        \Log::info("Admin {$request->user()->name} toggled admin status for user {$user->name}");

        return back()->with('success', $message);
    }

    /**
     * Show all accounts with management capabilities
     */
    public function accounts(Request $request)
    {
        $query = Account::with('user');

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('account_type', $request->type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('account_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', function($userQuery) use ($search) {
                      $userQuery->where('name', 'LIKE', "%{$search}%")
                               ->orWhere('email', 'LIKE', "%{$search}%");
                  });
            });
        }

        $accounts = $query->latest()->paginate(20)->withQueryString();

        return view('admin.accounts.index', compact('accounts'));
    }

    /**
     * Show specific account details
     */
    public function showAccount(Account $account)
    {
        $account->load(['user']);
        
        // Get recent transactions separately
        $transactions = $account->transactions()->latest()->take(20)->get();

        $stats = [
            'transaction_count' => $account->transactions()->count(),
            'total_deposits' => $account->transactions()->whereIn('type', ['deposit', 'initial_deposit'])->sum('amount'),
            'total_withdrawals' => $account->transactions()->whereIn('type', ['withdrawal', 'payment'])->sum('amount'),
            'average_transaction' => $account->transactions()->avg('amount'),
        ];

        return view('admin.accounts.show', compact('account', 'transactions', 'stats'));
    }

    /**
     * Update account status (freeze, unfreeze, close)
     */
    public function updateAccountStatus(Request $request, Account $account)
    {
        $request->validate([
            'status' => 'required|in:active,frozen,closed',
            'reason' => 'nullable|string|max:500'
        ]);

        $oldStatus = $account->status;
        $account->update(['status' => $request->status]);

        \Log::info("Admin {$request->user()->name} changed account {$account->account_number} status from {$oldStatus} to {$request->status}. Reason: " . ($request->reason ?: 'No reason provided'));

        return back()->with('success', "Account status updated to {$request->status} successfully.");
    }

    /**
     * Show all transactions with monitoring capabilities
     */
    public function transactions(Request $request)
    {
        $query = Transaction::with(['account.user']);

        // Apply filters
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('min_amount')) {
            $query->where('amount', '>=', $request->min_amount);
        }

        if ($request->filled('max_amount')) {
            $query->where('amount', '<=', $request->max_amount);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('transaction_id', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%")
                  ->orWhere('reference_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('account', function($accountQuery) use ($search) {
                      $accountQuery->where('account_number', 'LIKE', "%{$search}%");
                  });
            });
        }

        $transactions = $query->latest()->paginate(25)->withQueryString();

        // Get statistics for the filtered results (rebuild query without pagination)
        $statsQuery = Transaction::with(['account.user']);
        
        if ($request->filled('type')) {
            $statsQuery->where('type', $request->type);
        }
        if ($request->filled('status')) {
            $statsQuery->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $statsQuery->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $statsQuery->whereDate('created_at', '<=', $request->date_to);
        }
        if ($request->filled('min_amount')) {
            $statsQuery->where('amount', '>=', $request->min_amount);
        }
        if ($request->filled('max_amount')) {
            $statsQuery->where('amount', '<=', $request->max_amount);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $statsQuery->where(function($q) use ($search) {
                $q->where('transaction_id', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%")
                  ->orWhere('reference_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('account', function($accountQuery) use ($search) {
                      $accountQuery->where('account_number', 'LIKE', "%{$search}%");
                  });
            });
        }
        
        $stats = [
            'total_amount' => $statsQuery->sum('amount'),
            'total_count' => $statsQuery->count(),
            'avg_amount' => $statsQuery->avg('amount') ?? 0,
        ];

        return view('admin.transactions.index', compact('transactions', 'stats'));
    }

    /**
     * Show specific transaction details
     */
    public function showTransaction(Transaction $transaction)
    {
        $transaction->load(['account.user']);

        // Get related transactions from the same account
        $relatedTransactions = Transaction::where('account_id', $transaction->account_id)
            ->latest()
            ->take(10)
            ->get();

        return view('admin.transactions.show', compact('transaction', 'relatedTransactions'));
    }

    /**
     * Show system reports and analytics
     */
    public function reports()
    {
        // Get comprehensive statistics
        $stats = [
            'total_users' => User::count(),
            'active_users' => User::active()->count(),
            'new_users_this_month' => User::whereMonth('created_at', now()->month)->count(),
            'users_today' => User::whereDate('created_at', today())->count(),
            'users_this_week' => User::where('created_at', '>=', now()->subWeek())->count(),
            'total_accounts' => Account::count(),
            'active_accounts' => Account::where('status', 'active')->count(),
            'total_transactions' => Transaction::count(),
            'transactions_today' => Transaction::whereDate('created_at', today())->count(),
            'total_balance' => Account::sum('balance'),
            'average_balance' => Account::avg('balance'),
            'total_deposits' => Transaction::where('type', 'deposit')->sum('amount'),
            'total_withdrawals' => Transaction::where('type', 'withdrawal')->sum('amount'),
            'total_transfers' => Transaction::where('type', 'transfer')->sum('amount'),
            'pending_transactions' => Transaction::where('status', 'pending')->count(),
        ];

        // Get top accounts by balance
        $topAccounts = Account::with('user')
            ->orderBy('balance', 'desc')
            ->take(10)
            ->get();

        return view('admin.reports', compact('stats', 'topAccounts'));
    }

    /**
     * Get user growth data for charts
     */
    private function getUserGrowthData()
    {
        return User::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }

    /**
     * Get transaction volume data for charts
     */
    private function getTransactionVolumeData()
    {
        return Transaction::selectRaw('DATE(created_at) as date, COUNT(*) as count, SUM(amount) as total_amount')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }

    /**
     * Get account type distribution
     */
    private function getAccountDistributionData()
    {
        return Account::selectRaw('account_type, COUNT(*) as count, SUM(balance) as total_balance')
            ->groupBy('account_type')
            ->get();
    }

    /**
     * Get top users by transaction volume
     */
    private function getTopUsersData()
    {
        return User::withCount('accounts')
            ->with('accounts')
            ->get()
            ->map(function ($user) {
                $user->total_balance = $user->accounts->sum('balance');
                return $user;
            })
            ->sortByDesc('total_balance')
            ->take(10);
    }

    /**
     * Freeze an account
     */
    public function freezeAccount(Request $request, Account $account)
    {
        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        $account->update([
            'status' => 'frozen'
        ]);

        // Log the action (you could create an admin action log table)
        
        return redirect()->route('admin.accounts.show', $account)
            ->with('success', 'Account has been frozen successfully.');
    }

    /**
     * Unfreeze an account
     */
    public function unfreezeAccount(Request $request, Account $account)
    {
        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        $account->update([
            'status' => 'active'
        ]);

        return redirect()->route('admin.accounts.show', $account)
            ->with('success', 'Account has been unfrozen successfully.');
    }

    /**
     * Export accounts data
     */
    public function exportAccounts(Request $request)
    {
        $accounts = Account::with('user')->get();
        
        $filename = 'accounts_export_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($accounts) {
            $file = fopen('php://output', 'w');
            
            // CSV Headers
            fputcsv($file, [
                'Account Number',
                'Account Holder',
                'Email',
                'Account Type',
                'Balance',
                'Available Balance',
                'Status',
                'Branch Code',
                'Created Date'
            ]);

            // Data rows
            foreach ($accounts as $account) {
                fputcsv($file, [
                    $account->account_number,
                    $account->user->name,
                    $account->user->email,
                    ucfirst(str_replace('_', ' ', $account->account_type)),
                    $account->balance,
                    $account->available_balance,
                    ucfirst($account->status),
                    $account->branch_code,
                    $account->created_at->format('Y-m-d H:i:s')
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Approve transaction
     */
    public function approveTransaction(Request $request, Transaction $transaction)
    {
        if ($transaction->status !== 'pending') {
            return redirect()->back()->with('error', 'Only pending transactions can be approved.');
        }

        $transaction->update([
            'status' => 'completed'
        ]);

        return redirect()->route('admin.transactions.show', $transaction)
            ->with('success', 'Transaction has been approved successfully.');
    }

    /**
     * Reject transaction
     */
    public function rejectTransaction(Request $request, Transaction $transaction)
    {
        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        if ($transaction->status !== 'pending') {
            return redirect()->back()->with('error', 'Only pending transactions can be rejected.');
        }

        $transaction->update([
            'status' => 'failed'
        ]);

        return redirect()->route('admin.transactions.show', $transaction)
            ->with('success', 'Transaction has been rejected successfully.');
    }

    /**
     * Export transactions data
     */
    public function exportTransactions(Request $request)
    {
        $transactions = Transaction::with('account.user')->get();
        
        $filename = 'transactions_export_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($transactions) {
            $file = fopen('php://output', 'w');
            
            // CSV Headers
            fputcsv($file, [
                'Transaction ID',
                'Account Number',
                'Account Holder',
                'Type',
                'Amount',
                'Balance Before',
                'Balance After',
                'Description',
                'Reference Number',
                'Status',
                'Date'
            ]);

            // Data rows
            foreach ($transactions as $transaction) {
                fputcsv($file, [
                    $transaction->transaction_id,
                    $transaction->account->account_number,
                    $transaction->account->user->name,
                    ucfirst(str_replace('_', ' ', $transaction->type)),
                    $transaction->amount,
                    $transaction->balance_before,
                    $transaction->balance_after,
                    $transaction->description,
                    $transaction->reference_number,
                    ucfirst($transaction->status),
                    $transaction->created_at->format('Y-m-d H:i:s')
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Generic export method for different data types
     */
    public function export(Request $request)
    {
        $type = $request->get('type', 'users');
        $format = $request->get('format', 'csv');

        switch ($type) {
            case 'users':
                return $this->exportUsers();
            case 'accounts':
                return $this->exportAccounts($request);
            case 'transactions':
                return $this->exportTransactions($request);
            default:
                return redirect()->back()->with('error', 'Invalid export type');
        }
    }

    /**
     * Export users data
     */
    private function exportUsers()
    {
        $users = User::with('accounts')->get();
        
        $filename = 'users_export_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($users) {
            $file = fopen('php://output', 'w');
            
            // CSV Headers
            fputcsv($file, [
                'Name',
                'Email',
                'Username',
                'Phone',
                'Status',
                'Is Admin',
                'Admin Role',
                'Accounts Count',
                'Total Balance',
                'Joined Date',
                'Last Login'
            ]);

            // Data rows
            foreach ($users as $user) {
                fputcsv($file, [
                    $user->name,
                    $user->email,
                    $user->username,
                    $user->phone,
                    ucfirst($user->status),
                    $user->is_admin ? 'Yes' : 'No',
                    $user->admin_role ? ucfirst(str_replace('_', ' ', $user->admin_role)) : 'N/A',
                    $user->accounts->count(),
                    $user->accounts->sum('balance'),
                    $user->created_at->format('Y-m-d H:i:s'),
                    $user->last_login_at ? $user->last_login_at->format('Y-m-d H:i:s') : 'Never'
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
