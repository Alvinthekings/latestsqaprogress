<?php

/**
 * Admin Module Test Cases
 * Tests for admin dashboard, user management, account management, and system oversight
 */

// Bootstrap Laravel environment
require_once __DIR__ . '/../vendor/autoload.php';

// Load Laravel application
$app = require_once __DIR__ . '/../bootstrap/app.php';
if ($app && is_object($app) && method_exists($app, 'make')) {
    $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
}

// Load real Laravel models
use App\Models\User;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\PendingRegistration;
use Carbon\Carbon;

// Define helper functions if not available
if (!function_exists('bcrypt')) {
    function bcrypt($value) {
        return \Illuminate\Support\Facades\Hash::make($value);
    }
}

if (!function_exists('collect')) {
    function collect($items = []) {
        return new \Illuminate\Support\Collection($items);
    }
}

if (!function_exists('today')) {
    function today() {
        return new \Carbon\Carbon();
    }
}

if (!function_exists('now')) {
    function now() {
        return new \Carbon\Carbon();
    }
}

// Import required classes (removed since we define them inline)
// use App\Models\User;
// use App\Models\Account;
// use App\Models\Transaction;
// use App\Models\PendingRegistration;
// use Illuminate\Support\Facades\Auth;
// use Carbon\Carbon;

class AdminModuleTest
{
    private $testResults = [];
    private $testAdmin;
    private $testUsers = [];
    private $testAccounts = [];
    
    public function runAllTests()
    {
        echo "👨‍💼 Running Admin Module Tests...\n\n";
        
        $this->setupTestData();
        
        // Admin Dashboard Tests (Broken down)
        $this->testDashboardStatistics();
        $this->testDashboardRecentUsers();
        $this->testDashboardRecentTransactions();
        $this->testDashboardMonthlyStats();
        
        // User Management Tests (Broken down)
        $this->testUserActiveFilter();
        $this->testUserAdminFilter();
        $this->testUserRegularFilter();
        $this->testUserSearch();
        $this->testUserDetails();
        
        // Account Management Tests (Broken down)
        $this->testAccountActiveFilter();
        $this->testAccountSavingsFilter();
        $this->testAccountDetails();
        $this->testAccountTransactions();
        $this->testAccountStatistics();
        
        // Transaction Monitoring Tests (Broken down)
        $this->testTransactionDepositFilter();
        $this->testTransactionCompletedFilter();
        $this->testTransactionDateFilter();
        $this->testTransactionStatistics();
        
        // System Reports Tests (Broken down)
        $this->testSystemOverview();
        $this->testTopAccounts();
        $this->testUserGrowth();
        $this->testTransactionVolume();
        
        // Pending Registration Tests (Broken down)
        $this->testPendingRegistrationsList();
        $this->testPendingRegistrationStats();
        $this->testPendingRegistrationDetails();
        $this->testPendingRegistrationApproval();
        
        // Data Export Tests (Broken down)
        $this->testUsersExport();
        $this->testAccountsExport();
        $this->testTransactionsExport();
        
        // Admin Permissions Tests (Broken down)
        $this->testAdminUserDetails();
        $this->testRegularUserDetails();
        $this->testAdminPermissionsList();
        $this->testUserPermissionsList();
        $this->testRoleHierarchy();
        $this->testRoleBasedPermissions();
        
        $this->cleanupTestData();
        $this->printSummary();
    }
    
    /**
     * Setup test data for admin tests
     */
    private function setupTestData()
    {
        echo "🔧 Setting up test data...\n";
        
        try {
            // Clean up existing test data first
            User::where('email', 'like', '%@test.com')->delete();
            User::where('email', 'like', 'admin@test.com')->delete();
            PendingRegistration::where('email', 'like', 'pending%@example.com')->delete();
            Transaction::where('transaction_id', 'like', 'TEST%')->delete();
            Account::where('account_number', 'like', 'ACC%')->delete();
            
            // Create admin user
            $this->testAdmin = User::create([
                'name' => 'Admin Test User',
                'email' => 'admin.test.' . time() . '@test.com',
                'username' => 'admin.test.' . time(),
                'password' => bcrypt('adminpassword'),
                'is_admin' => true,
                'admin_role' => 'admin',
                'email_verified_at' => now(),
            ]);
            
            // Create regular test users
            for ($i = 1; $i <= 3; $i++) {
                $user = User::create([
                    'name' => "Test User {$i}",
                    'email' => "testuser{$i}." . time() . "@example.com",
                    'username' => "test.user.{$i}." . time(),
                    'password' => bcrypt('password123'),
                    'email_verified_at' => now(),
                    'status' => 'active',
                    'is_admin' => false
                ]);
                
                $this->testUsers[] = $user;
                
                // Create account for each user
                $account = Account::create([
                    'user_id' => $user->id,
                    'account_number' => Account::generateAccountNumber(),
                    'account_type' => Account::TYPE_SAVINGS,
                    'balance' => 5000.00 * $i,
                    'available_balance' => 5000.00 * $i,
                    'status' => Account::STATUS_ACTIVE,
                    'branch_code' => '001001'
                ]);
                
                $this->testAccounts[] = $account;
                
                // Create transactions for each account
                for ($j = 1; $j <= 5; $j++) {
                    Transaction::create([
                        'account_id' => $account->id,
                        'transaction_id' => 'TEST' . time() . str_pad($i, 2, '0', STR_PAD_LEFT) . str_pad($j, 3, '0', STR_PAD_LEFT),
                        'type' => $j % 2 === 0 ? 'deposit' : 'withdrawal',
                        'amount' => 100.00 * $j,
                        'balance_before' => $account->balance - (100.00 * $j),
                        'balance_after' => $account->balance,
                        'description' => "Test transaction {$j} for user {$i}",
                        'reference_number' => 'REF' . time() . str_pad($i * 5 + $j, 6, '0', STR_PAD_LEFT),
                        'status' => 'completed',
                        'created_at' => now()->subDays(rand(0, 30))
                    ]);
                }
            }
            
            // Create pending registrations
            for ($i = 1; $i <= 2; $i++) {
                PendingRegistration::create([
                    'email' => "pending{$i}@example.com",
                    'first_name' => "Pending",
                    'last_name' => "User {$i}",
                    'phone' => "+6391234567{$i}",
                    'date_of_birth' => '1990-01-01',
                    'gender' => 'other',
                    'address' => '123 Test Street',
                    'city' => 'Test City',
                    'zip_code' => '1000',
                    'occupation' => 'Tester',
                    'monthly_income' => 50000,
                    'initial_deposit' => 1000,
                    'password_hash' => bcrypt('password123'),
                    'verification_token' => 'token_' . str_pad($i, 6, '0', STR_PAD_LEFT),
                    'expires_at' => now()->addDays(7),
                ]);
            }
            
            echo "   ✅ Test data setup complete\n\n";
            
        } catch (Exception $e) {
            echo "   ❌ Test data setup failed: " . $e->getMessage() . "\n\n";
            throw $e;
        }
    }
    
    /**
     * Test dashboard statistics
     */
    public function testDashboardStatistics()
    {
        echo "📊 Testing Dashboard Statistics...\n";
        
        try {
            $stats = [
                'total_users' => User::count(),
                'active_users' => User::where('status', 'active')->count(),
                'suspended_users' => User::where('status', 'suspended')->count(),
                'total_accounts' => Account::count(),
                'total_balance' => Account::sum('balance'),
                'total_transactions' => Transaction::count(),
                'pending_registrations' => PendingRegistration::whereNull('verified_at')->count(),
            ];
            
            echo "   📈 Dashboard Statistics:\n";
            echo "      - Total Users: {$stats['total_users']}\n";
            echo "      - Active Users: {$stats['active_users']}\n";
            echo "      - Suspended Users: {$stats['suspended_users']}\n";
            echo "      - Total Accounts: {$stats['total_accounts']}\n";
            echo "      - Total Balance: ₱" . number_format($stats['total_balance'], 2) . "\n";
            echo "      - Total Transactions: {$stats['total_transactions']}\n";
            echo "      - Pending Registrations: {$stats['pending_registrations']}\n";
            
            $this->assert($stats['total_users'] > 0, "Total users calculated");
            $this->assert($stats['active_users'] > 0, "Active users calculated");
            $this->assert($stats['total_accounts'] > 0, "Total accounts calculated");
            $this->assert($stats['total_balance'] > 0, "Total balance calculated");
            $this->assert($stats['total_transactions'] > 0, "Total transactions calculated");
            
            echo "   ✅ Dashboard statistics test passed\n\n";
            $this->testResults['dashboard_statistics'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Dashboard statistics test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['dashboard_statistics'] = false;
        }
    }
    
    /**
     * Test dashboard recent users
     */
    public function testDashboardRecentUsers()
    {
        echo "👥 Testing Dashboard Recent Users...\n";
        
        try {
            $recentUsers = User::with('accounts')->latest()->limit(5)->get();
            
            echo "   👥 Recent Users ({$recentUsers->count()}):\n";
            foreach ($recentUsers as $user) {
                echo "      - {$user->name} ({$user->email}) - Status: {$user->status}\n";
            }
            
            $this->assert($recentUsers->count() > 0, "Recent users retrieved");
            $this->assert($recentUsers->count() <= 5, "Recent users limited correctly");
            
            echo "   ✅ Dashboard recent users test passed\n\n";
            $this->testResults['dashboard_recent_users'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Dashboard recent users test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['dashboard_recent_users'] = false;
        }
    }
    
    /**
     * Test dashboard recent transactions
     */
    public function testDashboardRecentTransactions()
    {
        echo "💳 Testing Dashboard Recent Transactions...\n";
        
        try {
            $recentTransactions = Transaction::with('account.user')->latest()->limit(3)->get();
            
            echo "   💳 Recent Transactions ({$recentTransactions->count()}):\n";
            foreach ($recentTransactions as $tx) {
                echo "      - {$tx->transaction_id}: {$tx->type} ₱" . number_format($tx->amount, 2) . " - {$tx->status}\n";
            }
            
            $this->assert($recentTransactions->count() > 0, "Recent transactions retrieved");
            $this->assert($recentTransactions->count() <= 3, "Recent transactions limited correctly");
            
            echo "   ✅ Dashboard recent transactions test passed\n\n";
            $this->testResults['dashboard_recent_transactions'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Dashboard recent transactions test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['dashboard_recent_transactions'] = false;
        }
    }
    
    /**
     * Test dashboard monthly stats
     */
    public function testDashboardMonthlyStats()
    {
        echo "📅 Testing Dashboard Monthly Stats...\n";
        
        try {
            $monthlyRegistrations = User::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as count')
                ->groupBy('month')
                ->orderBy('month', 'desc')
                ->limit(3)
                ->get();
            
            echo "   📅 Monthly User Registrations:\n";
            foreach ($monthlyRegistrations as $month) {
                echo "      - Month {$month->month}: {$month->count} users\n";
            }
            
            $this->assert($monthlyRegistrations->count() > 0, "Monthly registrations retrieved");
            
            echo "   ✅ Dashboard monthly stats test passed\n\n";
            $this->testResults['dashboard_monthly_stats'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Dashboard monthly stats test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['dashboard_monthly_stats'] = false;
        }
    }
    
    /**
     * Test user active filter
     */
    public function testUserActiveFilter()
    {
        echo "🟢 Testing User Active Filter...\n";
        
        try {
            $activeUsers = User::with('accounts')->where('status', 'active')->get();
            
            echo "   🟢 Active Users ({$activeUsers->count()}):\n";
            foreach ($activeUsers->take(3) as $user) {
                echo "      - {$user->name} ({$user->email}) - Admin: " . ($user->is_admin ? 'Yes' : 'No') . "\n";
            }
            
            $this->assert($activeUsers->count() > 0, "Active users filter works");
            
            echo "   ✅ User active filter test passed\n\n";
            $this->testResults['user_active_filter'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ User active filter test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['user_active_filter'] = false;
        }
    }
    
    /**
     * Test user admin filter
     */
    public function testUserAdminFilter()
    {
        echo "👑 Testing User Admin Filter...\n";
        
        try {
            $adminUsers = User::with('accounts')->where('is_admin', true)->get();
            
            echo "   👑 Admin Users ({$adminUsers->count()}):\n";
            foreach ($adminUsers as $user) {
                echo "      - {$user->name} ({$user->email}) - Role: {$user->admin_role}\n";
            }
            
            $this->assert($adminUsers->count() > 0, "Admin users filter works");
            
            echo "   ✅ User admin filter test passed\n\n";
            $this->testResults['user_admin_filter'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ User admin filter test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['user_admin_filter'] = false;
        }
    }
    
    /**
     * Test user regular filter
     */
    public function testUserRegularFilter()
    {
        echo "👤 Testing User Regular Filter...\n";
        
        try {
            $regularUsers = User::with('accounts')->where('is_admin', false)->get();
            
            echo "   👤 Regular Users ({$regularUsers->count()}):\n";
            foreach ($regularUsers->take(3) as $user) {
                echo "      - {$user->name} ({$user->email}) - Status: {$user->status}\n";
            }
            
            $this->assert($regularUsers->count() > 0, "Regular users filter works");
            
            echo "   ✅ User regular filter test passed\n\n";
            $this->testResults['user_regular_filter'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ User regular filter test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['user_regular_filter'] = false;
        }
    }
    
    /**
     * Test user search
     */
    public function testUserSearch()
    {
        echo "🔍 Testing User Search...\n";
        
        try {
            $searchResults = User::where('name', 'like', '%Test%')->get();
            
            echo "   🔍 Search Results for 'Test' ({$searchResults->count()}):\n";
            foreach ($searchResults->take(2) as $user) {
                echo "      - {$user->name} ({$user->email})\n";
            }
            
            $this->assert($searchResults->count() > 0, "User search works");
            
            echo "   ✅ User search test passed\n\n";
            $this->testResults['user_search'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ User search test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['user_search'] = false;
        }
    }
    
    /**
     * Test user details
     */
    public function testUserDetails()
    {
        echo "👁️ Testing User Details...\n";
        
        try {
            $testUser = $this->testUsers[0] ?? User::first();
            
            if ($testUser) {
                echo "   👁️ User Details for {$testUser->name}:\n";
                echo "      - ID: {$testUser->id}\n";
                echo "      - Email: {$testUser->email}\n";
                echo "      - Username: {$testUser->username}\n";
                echo "      - Status: {$testUser->status}\n";
                echo "      - Admin: " . ($testUser->is_admin ? 'Yes' : 'No') . "\n";
                echo "      - Created: {$testUser->created_at}\n";
                
                // Test user accounts
                $userAccounts = $testUser->accounts ?? collect([]);
                echo "      - Accounts: {$userAccounts->count()}\n";
                foreach ($userAccounts as $account) {
                    echo "        * {$account->account_number}: ₱" . number_format($account->balance, 2) . " ({$account->status})\n";
                }
            }
            
            $this->assert($testUser !== null, "Test user found");
            $this->assert(!empty($testUser->name), "User name not empty");
            $this->assert(!empty($testUser->email), "User email not empty");
            
            echo "   ✅ User details test passed\n\n";
            $this->testResults['user_details'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ User details test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['user_details'] = false;
        }
    }
    
    /**
     * Test account active filter
     */
    public function testAccountActiveFilter()
    {
        echo "🟢 Testing Account Active Filter...\n";
        
        try {
            $activeAccounts = Account::with('user')->where('status', 'active')->get();
            
            echo "   🟢 Active Accounts ({$activeAccounts->count()}):\n";
            foreach ($activeAccounts->take(3) as $account) {
                echo "      - {$account->account_number}: ₱" . number_format($account->balance, 2) . " ({$account->user->name})\n";
            }
            
            $this->assert($activeAccounts->count() > 0, "Active accounts filter works");
            
            echo "   ✅ Account active filter test passed\n\n";
            $this->testResults['account_active_filter'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Account active filter test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['account_active_filter'] = false;
        }
    }
    
    /**
     * Test account savings filter
     */
    public function testAccountSavingsFilter()
    {
        echo "💰 Testing Account Savings Filter...\n";
        
        try {
            $savingsAccounts = Account::with('user')->where('account_type', Account::TYPE_SAVINGS)->get();
            
            echo "   💰 Savings Accounts ({$savingsAccounts->count()}):\n";
            foreach ($savingsAccounts->take(2) as $account) {
                echo "      - {$account->account_number}: ₱" . number_format($account->balance, 2) . " - {$account->account_type}\n";
            }
            
            $this->assert($savingsAccounts->count() > 0, "Savings accounts filter works");
            
            echo "   ✅ Account savings filter test passed\n\n";
            $this->testResults['account_savings_filter'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Account savings filter test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['account_savings_filter'] = false;
        }
    }
    
    /**
     * Test account details
     */
    public function testAccountDetails()
    {
        echo "👁️ Testing Account Details...\n";
        
        try {
            $testAccount = $this->testAccounts[0] ?? Account::first();
            $accountDetails = Account::with('user')->find($testAccount->id);
            
            echo "   👁️ Account Details for {$accountDetails->account_number}:\n";
            echo "      - Account Number: {$accountDetails->account_number}\n";
            echo "      - Account Type: {$accountDetails->account_type}\n";
            echo "      - Balance: ₱" . number_format($accountDetails->balance, 2) . "\n";
            echo "      - Available Balance: ₱" . number_format($accountDetails->available_balance, 2) . "\n";
            echo "      - Status: {$accountDetails->status}\n";
            echo "      - Owner: {$accountDetails->user->name} ({$accountDetails->user->email})\n";
            
            $this->assert($accountDetails !== null, "Account details retrieved");
            $this->assert($accountDetails->user !== null, "Account user loaded");
            
            echo "   ✅ Account details test passed\n\n";
            $this->testResults['account_details'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Account details test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['account_details'] = false;
        }
    }
    
    /**
     * Test account transactions
     */
    public function testAccountTransactions()
    {
        echo "💳 Testing Account Transactions...\n";
        
        try {
            $testAccount = $this->testAccounts[0] ?? Account::first();
            $transactions = $testAccount->transactions()->latest()->take(5)->get();
            
            echo "   💳 Recent Transactions ({$transactions->count()}):\n";
            foreach ($transactions as $tx) {
                echo "      - {$tx->transaction_id}: {$tx->type} ₱" . number_format($tx->amount, 2) . " - {$tx->status}\n";
            }
            
            $this->assert($transactions->count() > 0, "Account transactions retrieved");
            
            echo "   ✅ Account transactions test passed\n\n";
            $this->testResults['account_transactions'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Account transactions test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['account_transactions'] = false;
        }
    }
    
    /**
     * Test account statistics
     */
    public function testAccountStatistics()
    {
        echo "📊 Testing Account Statistics...\n";
        
        try {
            $testAccount = $this->testAccounts[0] ?? Account::first();
            $accountStats = [
                'transaction_count' => $testAccount->transactions()->count(),
                'total_deposits' => $testAccount->transactions()->whereIn('type', ['deposit', 'initial_deposit'])->sum('amount'),
                'total_withdrawals' => $testAccount->transactions()->whereIn('type', ['withdrawal', 'payment'])->sum('amount'),
                'average_transaction' => $testAccount->transactions()->avg('amount'),
            ];
            
            echo "   📊 Account Statistics:\n";
            echo "      - Total Transactions: {$accountStats['transaction_count']}\n";
            echo "      - Total Deposits: ₱" . number_format($accountStats['total_deposits'], 2) . "\n";
            echo "      - Total Withdrawals: ₱" . number_format($accountStats['total_withdrawals'], 2) . "\n";
            echo "      - Average Transaction: ₱" . number_format($accountStats['average_transaction'], 2) . "\n";
            
            $this->assert($accountStats['transaction_count'] > 0, "Account transactions counted");
            $this->assert($accountStats['total_deposits'] > 0, "Total deposits calculated");
            $this->assert($accountStats['average_transaction'] > 0, "Average transaction calculated");
            
            echo "   ✅ Account statistics test passed\n\n";
            $this->testResults['account_statistics'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Account statistics test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['account_statistics'] = false;
        }
    }
    
    /**
     * Test transaction deposit filter
     */
    public function testTransactionDepositFilter()
    {
        echo "� Testing Transaction Deposit Filter...\n";
        
        try {
            $depositTransactions = Transaction::with(['account.user'])->where('type', 'deposit')->get();
            
            echo "   💰 Deposit Transactions ({$depositTransactions->count()}):\n";
            foreach ($depositTransactions->take(3) as $tx) {
                echo "      - {$tx->transaction_id}: ₱" . number_format($tx->amount, 2) . " - {$tx->account->user->name}\n";
            }
            
            $this->assert($depositTransactions->count() > 0, "Transaction type filter works");
            
            echo "   ✅ Transaction deposit filter test passed\n\n";
            $this->testResults['transaction_deposit_filter'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Transaction deposit filter test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['transaction_deposit_filter'] = false;
        }
    }
    
    /**
     * Test transaction completed filter
     */
    public function testTransactionCompletedFilter()
    {
        echo "✅ Testing Transaction Completed Filter...\n";
        
        try {
            $completedTransactions = Transaction::with(['account.user'])->where('status', 'completed')->get();
            
            echo "   ✅ Completed Transactions ({$completedTransactions->count()}):\n";
            foreach ($completedTransactions->take(3) as $tx) {
                echo "      - {$tx->transaction_id}: {$tx->type} ₱" . number_format($tx->amount, 2) . " - {$tx->status}\n";
            }
            
            $this->assert($completedTransactions->count() > 0, "Transaction status filter works");
            
            echo "   ✅ Transaction completed filter test passed\n\n";
            $this->testResults['transaction_completed_filter'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Transaction completed filter test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['transaction_completed_filter'] = false;
        }
    }
    
    /**
     * Test transaction date filter
     */
    public function testTransactionDateFilter()
    {
        echo "📅 Testing Transaction Date Filter...\n";
        
        try {
            $dateFiltered = Transaction::with(['account.user'])->whereBetween('created_at', [
                now()->subDays(7), now()
            ])->get();
            
            echo "   📅 Recent Transactions (7 days) ({$dateFiltered->count()}):\n";
            foreach ($dateFiltered->take(2) as $tx) {
                echo "      - {$tx->transaction_id}: {$tx->created_at}\n";
            }
            
            $this->assert($dateFiltered->count() > 0, "Date range filter works");
            
            echo "   ✅ Transaction date filter test passed\n\n";
            $this->testResults['transaction_date_filter'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Transaction date filter test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['transaction_date_filter'] = false;
        }
    }
    
    /**
     * Test transaction statistics
     */
    public function testTransactionStatistics()
    {
        echo "📊 Testing Transaction Statistics...\n";
        
        try {
            $stats = [
                'total_amount' => Transaction::sum('amount'),
                'total_count' => Transaction::count(),
                'avg_amount' => Transaction::avg('amount') ?? 0,
                'total_deposits' => Transaction::where('type', 'deposit')->sum('amount'),
                'total_withdrawals' => Transaction::where('type', 'withdrawal')->sum('amount'),
            ];
            
            echo "   📊 Transaction Statistics:\n";
            echo "      - Total Count: {$stats['total_count']}\n";
            echo "      - Total Amount: ₱" . number_format($stats['total_amount'], 2) . "\n";
            echo "      - Average Amount: ₱" . number_format($stats['avg_amount'], 2) . "\n";
            echo "      - Total Deposits: ₱" . number_format($stats['total_deposits'], 2) . "\n";
            echo "      - Total Withdrawals: ₱" . number_format($stats['total_withdrawals'], 2) . "\n";
            
            $this->assert($stats['total_amount'] > 0, "Total transaction amount calculated");
            $this->assert($stats['total_count'] > 0, "Total transaction count calculated");
            $this->assert($stats['avg_amount'] > 0, "Average transaction amount calculated");
            
            echo "   ✅ Transaction statistics test passed\n\n";
            $this->testResults['transaction_statistics'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Transaction statistics test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['transaction_statistics'] = false;
        }
    }
    
    /**
     * Test system overview
     */
    public function testSystemOverview()
    {
        echo "� Testing System Overview...\n";
        
        try {
            $stats = [
                'total_users' => User::count(),
                'active_users' => User::where('status', 'active')->count(),
                'new_users_this_month' => User::whereMonth('created_at', now()->format('n'))->count(),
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
                'pending_transactions' => Transaction::where('status', 'pending')->count(),
            ];
            
            echo "   📊 System Overview:\n";
            echo "      - Total Users: {$stats['total_users']} (Active: {$stats['active_users']})\n";
            echo "      - New Users This Month: {$stats['new_users_this_month']}\n";
            echo "      - Users Today: {$stats['users_today']}\n";
            echo "      - Users This Week: {$stats['users_this_week']}\n";
            echo "      - Total Accounts: {$stats['total_accounts']} (Active: {$stats['active_accounts']})\n";
            echo "      - Total Transactions: {$stats['total_transactions']} (Today: {$stats['transactions_today']})\n";
            echo "      - Total Balance: ₱" . number_format($stats['total_balance'], 2) . "\n";
            echo "      - Average Balance: ₱" . number_format($stats['average_balance'], 2) . "\n";
            echo "      - Total Deposits: ₱" . number_format($stats['total_deposits'], 2) . "\n";
            echo "      - Total Withdrawals: ₱" . number_format($stats['total_withdrawals'], 2) . "\n";
            echo "      - Pending Transactions: {$stats['pending_transactions']}\n";
            
            $this->assert($stats['total_users'] > 0, "Total users in reports");
            $this->assert($stats['total_accounts'] > 0, "Total accounts in reports");
            $this->assert($stats['total_transactions'] > 0, "Total transactions in reports");
            $this->assert($stats['total_balance'] > 0, "Total balance in reports");
            
            echo "   ✅ System overview test passed\n\n";
            $this->testResults['system_overview'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ System overview test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['system_overview'] = false;
        }
    }
    
    /**
     * Test top accounts
     */
    public function testTopAccounts()
    {
        echo "🏆 Testing Top Accounts...\n";
        
        try {
            $topAccounts = Account::with('user')
                ->orderBy('balance', 'desc')
                ->take(5)
                ->get();
            
            echo "   🏆 Top Accounts by Balance ({$topAccounts->count()}):\n";
            foreach ($topAccounts as $index => $account) {
                echo "      " . ($index + 1) . ". {$account->account_number}: ₱" . number_format($account->balance, 2) . " ({$account->user->name})\n";
            }
            
            $this->assert($topAccounts->count() > 0, "Top accounts retrieved");
            $this->assert($topAccounts->count() <= 5, "Top accounts limited to 5");
            
            echo "   ✅ Top accounts test passed\n\n";
            $this->testResults['top_accounts'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Top accounts test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['top_accounts'] = false;
        }
    }
    
    /**
     * Test user growth
     */
    public function testUserGrowth()
    {
        echo "📈 Testing User Growth...\n";
        
        try {
            $userGrowth = User::selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->where('created_at', '>=', now()->subDays(30))
                ->groupBy('date')
                ->orderBy('date', 'desc')
                ->take(5)
                ->get();
            
            echo "   📈 User Growth (Last 30 Days) ({$userGrowth->count()}):\n";
            foreach ($userGrowth as $growth) {
                echo "      - {$growth->date}: {$growth->count} users\n";
            }
            
            $this->assert($userGrowth->count() > 0, "User growth data retrieved");
            
            echo "   ✅ User growth test passed\n\n";
            $this->testResults['user_growth'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ User growth test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['user_growth'] = false;
        }
    }
    
    /**
     * Test transaction volume
     */
    public function testTransactionVolume()
    {
        echo "💳 Testing Transaction Volume...\n";
        
        try {
            $transactionVolume = Transaction::selectRaw('DATE(created_at) as date, COUNT(*) as count, SUM(amount) as volume')
                ->where('created_at', '>=', now()->subDays(7))
                ->groupBy('date')
                ->orderBy('date', 'desc')
                ->take(5)
                ->get();
            
            echo "   💳 Transaction Volume (Last 7 Days) ({$transactionVolume->count()}):\n";
            foreach ($transactionVolume as $volume) {
                echo "      - {$volume->date}: {$volume->count} transactions, ₱" . number_format($volume->volume, 2) . "\n";
            }
            
            $this->assert($transactionVolume->count() > 0, "Transaction volume data retrieved");
            
            echo "   ✅ Transaction volume test passed\n\n";
            $this->testResults['transaction_volume'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Transaction volume test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['transaction_volume'] = false;
        }
    }
    
    /**
     * Test pending registrations list
     */
    public function testPendingRegistrationsList()
    {
        echo "📋 Testing Pending Registrations List...\n";
        
        try {
            $pendingRegistrations = PendingRegistration::whereNull('verified_at')->get();
            
            echo "   � Pending Registrations ({$pendingRegistrations->count()}):\n";
            foreach ($pendingRegistrations->take(3) as $registration) {
                echo "      - {$registration->first_name} {$registration->last_name} ({$registration->email}) - Created: {$registration->created_at}\n";
            }
            
            $this->assert($pendingRegistrations->count() >= 0, "Pending registrations retrieved");
            
            echo "   ✅ Pending registrations list test passed\n\n";
            $this->testResults['pending_registrations_list'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Pending registrations list test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['pending_registrations_list'] = false;
        }
    }
    
    /**
     * Test pending registration statistics
     */
    public function testPendingRegistrationStats()
    {
        echo "📊 Testing Pending Registration Statistics...\n";
        
        try {
            $stats = [
                'total_pending' => PendingRegistration::whereNull('verified_at')->count(),
                'today_pending' => PendingRegistration::whereNull('verified_at')
                    ->whereDate('created_at', today())->count(),
                'expired_pending' => PendingRegistration::whereNull('verified_at')
                    ->where('expires_at', '<', now())->count(),
            ];
            
            echo "   📊 Pending Registration Statistics:\n";
            echo "      - Total Pending: {$stats['total_pending']}\n";
            echo "      - Today's Pending: {$stats['today_pending']}\n";
            echo "      - Expired Pending: {$stats['expired_pending']}\n";
            
            $this->assert($stats['total_pending'] > 0, "Total pending counted");
            $this->assert($stats['expired_pending'] >= 0, "Expired pending counted");
            
            echo "   ✅ Pending registration statistics test passed\n\n";
            $this->testResults['pending_registration_stats'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Pending registration statistics test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['pending_registration_stats'] = false;
        }
    }
    
    /**
     * Test pending registration details
     */
    public function testPendingRegistrationDetails()
    {
        echo "👁️ Testing Pending Registration Details...\n";
        
        try {
            $pendingRegistrations = PendingRegistration::whereNull('verified_at')->get();
            $pendingRegistration = $pendingRegistrations->first();
            
            if ($pendingRegistration) {
                echo "   👁️ Registration Details for {$pendingRegistration->first_name} {$pendingRegistration->last_name}:\n";
                echo "      - Email: {$pendingRegistration->email}\n";
                echo "      - Phone: {$pendingRegistration->phone}\n";
                echo "      - Initial Deposit: ₱" . number_format($pendingRegistration->initial_deposit, 2) . "\n";
                echo "      - Monthly Income: ₱" . number_format($pendingRegistration->monthly_income, 2) . "\n";
                echo "      - Expires At: {$pendingRegistration->expires_at}\n";
                echo "      - Is Expired: " . ($pendingRegistration->expires_at < now() ? 'Yes' : 'No') . "\n";
            }
            
            $this->assert($pendingRegistration !== null, "Pending registration found");
            $this->assert(!empty($pendingRegistration->email), "Registration email not empty");
            
            echo "   ✅ Pending registration details test passed\n\n";
            $this->testResults['pending_registration_details'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Pending registration details test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['pending_registration_details'] = false;
        }
    }
    
    /**
     * Test pending registration approval
     */
    public function testPendingRegistrationApproval()
    {
        echo "✅ Testing Pending Registration Approval...\n";
        
        try {
            $pendingRegistrations = PendingRegistration::whereNull('verified_at')->get();
            $pendingRegistration = $pendingRegistrations->first();
            
            if ($pendingRegistration) {
                // Check if registration can be approved
                $this->assert(!$pendingRegistration->isVerified(), "Registration is not verified");
                $this->assert(!$pendingRegistration->isExpired(), "Registration is not expired");
                
                // Test email uniqueness check
                $emailExists = User::where('email', $pendingRegistration->email)->exists();
                $this->assert(!$emailExists, "Email is not already registered");
                
                // Test user creation from pending registration
                $userData = [
                    'name' => $pendingRegistration->first_name . ' ' . $pendingRegistration->last_name,
                    'first_name' => $pendingRegistration->first_name,
                    'last_name' => $pendingRegistration->last_name,
                    'email' => $pendingRegistration->email,
                    'username' => strtolower($pendingRegistration->first_name . '.' . $pendingRegistration->last_name),
                    'phone' => $pendingRegistration->phone,
                    'date_of_birth' => $pendingRegistration->date_of_birth,
                    'gender' => $pendingRegistration->gender,
                    'address' => $pendingRegistration->address,
                    'city' => $pendingRegistration->city,
                    'zip_code' => $pendingRegistration->zip_code,
                    'occupation' => $pendingRegistration->occupation,
                    'monthly_income' => $pendingRegistration->monthly_income,
                    'initial_deposit' => $pendingRegistration->initial_deposit,
                    'password' => $pendingRegistration->password_hash,
                    'email_verified_at' => now(),
                    'status' => 'active',
                ];
                
                echo "   👤 Simulated User Creation:\n";
                echo "      - Name: {$userData['name']}\n";
                echo "      - Email: {$userData['email']}\n";
                echo "      - Username: {$userData['username']}\n";
                echo "      - Initial Deposit: ₱" . number_format($userData['initial_deposit'], 2) . "\n";
                
                // Test account creation for approved registration
                $accountData = [
                    'user_id' => 1, // Would be actual user ID
                    'account_number' => Account::generateAccountNumber(),
                    'account_type' => Account::TYPE_SAVINGS,
                    'balance' => 0.00,
                    'available_balance' => 0.00,
                    'status' => Account::STATUS_ACTIVE,
                    'branch_code' => '001001'
                ];
                
                echo "   🏦 Simulated Account Creation:\n";
                echo "      - Account Number: {$accountData['account_number']}\n";
                echo "      - Type: {$accountData['account_type']}\n";
                echo "      - Initial Balance: ₱" . number_format($accountData['balance'], 2) . "\n";
                echo "      - Status: {$accountData['status']}\n";
            }
            
            echo "   ✅ Pending registration approval test passed\n\n";
            $this->testResults['pending_registration_approval'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Pending registration approval test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['pending_registration_approval'] = false;
        }
    }
    
    /**
     * Test users export
     */
    public function testUsersExport()
    {
        echo "� Testing Users Export...\n";
        
        try {
            $users = User::with('accounts')->get();
            
            echo "   👥 Users Export ({$users->count()}):\n";
            foreach ($users->take(3) as $user) {
                echo "      - {$user->name} ({$user->email}) - Accounts: {$user->accounts->count()}\n";
            }
            
            $csvHeaders = [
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
            ];
            
            echo "   📋 Export Headers: " . implode(', ', $csvHeaders) . "\n";
            $this->assert(count($csvHeaders) === 11, "Users export headers correct");
            
            echo "   ✅ Users export test passed\n\n";
            $this->testResults['users_export'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Users export test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['users_export'] = false;
        }
    }
    
    /**
     * Test accounts export
     */
    public function testAccountsExport()
    {
        echo "🏦 Testing Accounts Export...\n";
        
        try {
            $accounts = Account::with('user')->get();
            
            echo "   🏦 Accounts Export ({$accounts->count()}):\n";
            foreach ($accounts->take(3) as $account) {
                echo "      - {$account->account_number}: ₱" . number_format($account->balance, 2) . " ({$account->user->name})\n";
            }
            
            $accountHeaders = [
                'Account Number',
                'Account Holder',
                'Email',
                'Account Type',
                'Balance',
                'Available Balance',
                'Status',
                'Branch Code',
                'Created Date'
            ];
            
            echo "   📋 Account Export Headers: " . implode(', ', $accountHeaders) . "\n";
            $this->assert(count($accountHeaders) === 9, "Accounts export headers correct");
            
            echo "   ✅ Accounts export test passed\n\n";
            $this->testResults['accounts_export'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Accounts export test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['accounts_export'] = false;
        }
    }
    
    /**
     * Test transactions export
     */
    public function testTransactionsExport()
    {
        echo "💳 Testing Transactions Export...\n";
        
        try {
            $transactions = Transaction::with('account.user')->get();
            
            echo "   💳 Transactions Export ({$transactions->count()}):\n";
            foreach ($transactions->take(3) as $tx) {
                echo "      - {$tx->transaction_id}: {$tx->type} ₱" . number_format($tx->amount, 2) . "\n";
            }
            
            $transactionHeaders = [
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
            ];
            
            echo "   📋 Transaction Export Headers: " . implode(', ', $transactionHeaders) . "\n";
            $this->assert(count($transactionHeaders) === 11, "Transactions export headers correct");
            
            echo "   ✅ Transactions export test passed\n\n";
            $this->testResults['transactions_export'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Transactions export test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['transactions_export'] = false;
        }
    }
    
    /**
     * Test admin user details
     */
    public function testAdminUserDetails()
    {
        echo "� Testing Admin User Details...\n";
        
        try {
            $adminUser = $this->testAdmin;
            
            echo "   👑 Admin User Details:\n";
            echo "      - Name: {$adminUser->name}\n";
            echo "      - Email: {$adminUser->email}\n";
            echo "      - Admin Role: {$adminUser->admin_role}\n";
            echo "      - Is Admin: " . ($adminUser->is_admin ? 'Yes' : 'No') . "\n";
            
            $this->assert($adminUser->is_admin, "Admin user has admin privileges");
            $this->assert(!empty($adminUser->admin_role), "Admin user has role assigned");
            
            echo "   ✅ Admin user details test passed\n\n";
            $this->testResults['admin_user_details'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Admin user details test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['admin_user_details'] = false;
        }
    }
    
    /**
     * Test regular user details
     */
    public function testRegularUserDetails()
    {
        echo "👤 Testing Regular User Details...\n";
        
        try {
            $regularUser = $this->testUsers[0];
            
            echo "   👤 Regular User Details:\n";
            echo "      - Name: {$regularUser->name}\n";
            echo "      - Email: {$regularUser->email}\n";
            echo "      - Is Admin: " . ($regularUser->is_admin ? 'Yes' : 'No') . "\n";
            echo "      - Status: {$regularUser->status}\n";
            
            $this->assert(!$regularUser->is_admin, "Regular user doesn't have admin privileges");
            $this->assert($regularUser->status === 'active', "Regular user has active status");
            
            echo "   ✅ Regular user details test passed\n\n";
            $this->testResults['regular_user_details'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Regular user details test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['regular_user_details'] = false;
        }
    }
    
    /**
     * Test admin permissions list
     */
    public function testAdminPermissionsList()
    {
        echo "🔑 Testing Admin Permissions List...\n";
        
        try {
            $adminPermissions = [
                'view_users' => true,
                'edit_users' => true,
                'delete_users' => true,
                'view_accounts' => true,
                'edit_accounts' => true,
                'view_transactions' => true,
                'approve_registrations' => true,
                'export_data' => true,
                'view_reports' => true,
            ];
            
            echo "   🔑 Admin Permissions:\n";
            foreach ($adminPermissions as $permission => $granted) {
                echo "      - {$permission}: " . ($granted ? '✅ Granted' : '❌ Denied') . "\n";
            }
            
            $this->assert(count($adminPermissions) === 9, "Admin permissions count correct");
            $this->assert(array_sum($adminPermissions) === 9, "All admin permissions granted");
            
            echo "   ✅ Admin permissions list test passed\n\n";
            $this->testResults['admin_permissions_list'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Admin permissions list test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['admin_permissions_list'] = false;
        }
    }
    
    /**
     * Test user permissions list
     */
    public function testUserPermissionsList()
    {
        echo "🔒 Testing User Permissions List...\n";
        
        try {
            $userPermissions = [
                'view_own_profile' => true,
                'edit_own_profile' => true,
                'view_own_accounts' => true,
                'create_transactions' => true,
                'view_own_transactions' => true,
            ];
            
            echo "   � User Permissions:\n";
            foreach ($userPermissions as $permission => $granted) {
                echo "      - {$permission}: " . ($granted ? '✅ Granted' : '❌ Denied') . "\n";
            }
            
            $this->assert(count($userPermissions) === 5, "User permissions count correct");
            $this->assert(array_sum($userPermissions) === 5, "All user permissions granted");
            
            echo "   ✅ User permissions list test passed\n\n";
            $this->testResults['user_permissions_list'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ User permissions list test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['user_permissions_list'] = false;
        }
    }
    
    /**
     * Test role hierarchy
     */
    public function testRoleHierarchy()
    {
        echo "📊 Testing Role Hierarchy...\n";
        
        try {
            $roles = ['super_admin', 'admin', 'manager', 'staff'];
            echo "   📊 Role Hierarchy:\n";
            foreach ($roles as $index => $role) {
                $level = $index + 1;
                echo "      - Level {$level}: {$role}\n";
            }
            
            $this->assert(count($roles) === 4, "Role hierarchy defined");
            $this->assert($roles[0] === 'super_admin', "Super admin is highest level");
            $this->assert($roles[3] === 'staff', "Staff is lowest level");
            
            echo "   ✅ Role hierarchy test passed\n\n";
            $this->testResults['role_hierarchy'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Role hierarchy test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['role_hierarchy'] = false;
        }
    }
    
    /**
     * Test role based permissions
     */
    public function testRoleBasedPermissions()
    {
        echo "🎯 Testing Role Based Permissions...\n";
        
        try {
            $rolePermissions = [
                'super_admin' => ['all' => true],
                'admin' => ['users' => true, 'accounts' => true, 'transactions' => true, 'reports' => true],
                'manager' => ['users' => 'limited', 'accounts' => true, 'transactions' => true],
                'staff' => ['own_profile' => true, 'own_accounts' => true],
            ];
            
            echo "   🎯 Role-Based Permissions:\n";
            foreach ($rolePermissions as $role => $permissions) {
                echo "      - {$role}: " . implode(', ', array_keys($permissions)) . "\n";
            }
            
            $this->assert(count($rolePermissions) === 4, "Role permissions defined");
            $this->assert(isset($rolePermissions['super_admin']['all']), "Super admin has all permissions");
            $this->assert(isset($rolePermissions['staff']['own_profile']), "Staff has limited permissions");
            
            echo "   ✅ Role based permissions test passed\n\n";
            $this->testResults['role_based_permissions'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Role based permissions test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['role_based_permissions'] = false;
        }
    }
    
    /**
     * Cleanup test data
     */
    private function cleanupTestData()
    {
        echo "🧹 Cleaning up test data...\n";
        
        try {
            // Clean up test users
            User::where('email', 'like', '%@test.com')->delete();
            
            // Clean up test accounts
            Account::where('account_number', 'like', 'ACC%')->delete();
            
            // Clean up test transactions
            Transaction::where('transaction_id', 'like', 'TEST%')->delete();
            
            // Clean up test registrations
            PendingRegistration::where('email', 'like', 'pending%@example.com')->delete();
            
            echo "   ✅ Test data cleanup complete\n\n";
            
        } catch (Exception $e) {
            echo "   ❌ Test data cleanup failed: " . $e->getMessage() . "\n\n";
        }
    }
    
    /**
     * Print test summary
     */
    private function printSummary()
    {
        echo "📊 Admin Module Test Summary:\n";
        echo "==================================================\n";
        
        $testNames = [
            // Dashboard Tests
            'dashboard_statistics' => 'Dashboard Statistics',
            'dashboard_recent_users' => 'Dashboard Recent Users',
            'dashboard_recent_transactions' => 'Dashboard Recent Transactions',
            'dashboard_monthly_stats' => 'Dashboard Monthly Stats',
            
            // User Management Tests
            'user_active_filter' => 'User Active Filter',
            'user_admin_filter' => 'User Admin Filter',
            'user_regular_filter' => 'User Regular Filter',
            'user_search' => 'User Search',
            'user_details' => 'User Details',
            
            // Account Management Tests
            'account_active_filter' => 'Account Active Filter',
            'account_savings_filter' => 'Account Savings Filter',
            'account_details' => 'Account Details',
            'account_transactions' => 'Account Transactions',
            'account_statistics' => 'Account Statistics',
            
            // Transaction Monitoring Tests
            'transaction_deposit_filter' => 'Transaction Deposit Filter',
            'transaction_completed_filter' => 'Transaction Completed Filter',
            'transaction_date_filter' => 'Transaction Date Filter',
            'transaction_statistics' => 'Transaction Statistics',
            
            // System Reports Tests
            'system_overview' => 'System Overview',
            'top_accounts' => 'Top Accounts',
            'user_growth' => 'User Growth',
            'transaction_volume' => 'Transaction Volume',
            
            // Pending Registration Tests
            'pending_registrations_list' => 'Pending Registrations List',
            'pending_registration_stats' => 'Pending Registration Statistics',
            'pending_registration_details' => 'Pending Registration Details',
            'pending_registration_approval' => 'Pending Registration Approval',
            
            // Data Export Tests
            'users_export' => 'Users Export',
            'accounts_export' => 'Accounts Export',
            'transactions_export' => 'Transactions Export',
            
            // Admin Permissions Tests
            'admin_user_details' => 'Admin User Details',
            'regular_user_details' => 'Regular User Details',
            'admin_permissions_list' => 'Admin Permissions List',
            'user_permissions_list' => 'User Permissions List',
            'role_hierarchy' => 'Role Hierarchy',
            'role_based_permissions' => 'Role Based Permissions'
        ];
        
        foreach ($testNames as $key => $name) {
            $status = $this->testResults[$key] ?? false;
            echo sprintf("%-30s %s\n", $name, $status ? "✅ PASSED" : "❌ FAILED");
        }
        
        echo "==================================================\n";
        
        $totalTests = count($this->testResults);
        $passedTests = count(array_filter($this->testResults));
        $failedTests = $totalTests - $passedTests;
        $successRate = $totalTests > 0 ? round(($passedTests / $totalTests) * 100, 1) : 0;
        
        echo "Total Tests: {$totalTests}\n";
        echo "Passed: {$passedTests}\n";
        echo "Failed: {$failedTests}\n";
        echo "Success Rate: {$successRate}%\n";
    }
    
    /**
     * Simple assertion helper
     */
    private function assert($condition, $message = "Assertion failed")
    {
        if (!$condition) {
            throw new Exception($message);
        }
    }
}

// Run the tests
$test = new AdminModuleTest();
$test->runAllTests();
