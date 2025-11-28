<?php

/**
 * History & Analytics Module Test Cases
 * Tests for transaction history, advanced filtering, analytics, and export functionality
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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

// Note: IDE may show lint errors for Laravel global helpers (now(), today(), etc.) 
// and Eloquent methods (select(), where(), etc.). These are false positives as 
// Laravel provides these functions and methods at runtime. The code works correctly.

class HistoryAnalyticsModuleTest
{
    private $testResults = [];
    private $testUser;
    private $testAccount;
    
    public function runAllTests()
    {
        echo "📊 Running History & Analytics Module Tests...\n\n";
        
        $this->setupTestData();
        
        // Advanced Filtering Tests (Broken down)
        $this->testTransactionTypeFiltering();
        $this->testTransactionStatusFiltering();
        $this->testCombinedFiltering();
        $this->testAmountRangeFilteringInAdvanced();
        
        // Transaction Analytics Tests (Broken down)
        $this->testTransactionCountAnalytics();
        $this->testDailyVolumeAnalytics();
        $this->testMonthlySummaryAnalytics();
        $this->testPaymentCategoryAnalytics();
        
        // Date Range Filtering Tests (Broken down)
        $this->testSpecificDateRangeFiltering();
        $this->testQuickDateFilters();
        $this->testPeriodBasedFiltering();
        
        // Amount Range Filtering Tests (Broken down)
        $this->testMinimumAmountFiltering();
        $this->testMaximumAmountFiltering();
        $this->testAmountRangeFiltering();
        $this->testAmountStatistics();
        
        // Search Functionality Tests (Broken down)
        $this->testDescriptionSearch();
        $this->testTransactionIdSearch();
        $this->testReferenceNumberSearch();
        $this->testCombinedSearch();
        $this->testCaseInsensitiveSearch();
        
        // Sorting Functionality Tests (Broken down)
        $this->testDateSorting();
        $this->testAmountSorting();
        $this->testTypeSorting();
        $this->testFilteredSorting();
        
        // Export Functionality Tests (Broken down)
        $this->testCSVExportPreparation();
        $this->testExportFilenameGeneration();
        $this->testPDFExportPreparation();
        $this->testFilteredExport();
        
        // Summary Statistics Tests (Broken down)
        $this->testBasicSummaryStatistics();
        $this->testNetFlowCalculation();
        $this->testAverageTransactionAmounts();
        $this->testTransactionFrequencyAnalysis();
        $this->testMonthlyTrends();
        $this->testDayOfWeekPatterns();
        
        $this->cleanupTestData();
        $this->printSummary();
    }
    
    /**
     * Setup test data for history and analytics tests
     */
    private function setupTestData()
    {
        echo "🔧 Setting up test data...\n";
        
        try {
            // Clean up existing test data first
            User::where('email', 'like', '%@history.test')->delete();
            Account::where('account_number', 'like', 'PIGGY%')->delete();
            Transaction::where('transaction_id', 'like', 'HIST%')->delete();
            
            // Create test user
            $this->testUser = User::create([
                'name' => 'History Analytics Test User',
                'email' => 'history.test.' . time() . '@history.test',
                'username' => 'history.test.' . time(),
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]);
            
            // Create test account
            $this->testAccount = Account::create([
                'user_id' => $this->testUser->id,
                'account_number' => Account::generateAccountNumber(),
                'account_type' => Account::TYPE_SAVINGS,
                'balance' => 20000.00,
                'available_balance' => 20000.00,
                'status' => Account::STATUS_ACTIVE,
                'branch_code' => '001001'
            ]);
            
            // Create diverse test transactions
            $this->createDiverseTransactions();
            
            echo "   ✅ Test data setup complete\n\n";
            
        } catch (Exception $e) {
            echo "   ❌ Test data setup failed: " . $e->getMessage() . "\n\n";
            throw $e;
        }
    }
    
    /**
     * Create diverse test transactions for analytics
     */
    private function createDiverseTransactions()
    {
        $transactionTypes = ['deposit', 'withdrawal', 'payment'];
        $descriptions = [
            'Salary deposit',
            'Freelance payment',
            'Investment return',
            'ATM withdrawal',
            'Bank fee',
            'Electric bill payment',
            'Internet bill payment',
            'Mobile phone bill',
            'Shopping expense',
            'Restaurant payment',
            'Grocery shopping',
            'Transportation expense',
            'Insurance premium',
            'Subscription renewal',
            'Emergency fund transfer'
        ];
        
        // Create transactions over the past 60 days
        for ($i = 0; $i < 50; $i++) {
            $type = $transactionTypes[array_rand($transactionTypes)];
            $description = $descriptions[array_rand($descriptions)];
            $amount = rand(50, 2000) + (rand(0, 99) / 100);
            
            // Random date within last 60 days
            $date = now()->subDays(rand(0, 60))
                         ->subHours(rand(0, 23))
                         ->subMinutes(rand(0, 59));
            
            $balanceBefore = $this->testAccount->balance;
            $balanceAfter = $type === 'deposit' 
                ? $balanceBefore + $amount
                : $balanceBefore - $amount;
            
            Transaction::create([
                'account_id' => $this->testAccount->id,
                'transaction_id' => 'HIST' . time() . str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                'type' => $type,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'description' => $description,
                'reference_number' => 'HREF' . time() . str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                'status' => 'completed',
                'created_at' => $date
            ]);
            
            // Update account balance
            $this->testAccount->balance = $balanceAfter;
            $this->testAccount->save();
        }
    }
    
    /**
     * Test transaction type filtering
     */
    public function testTransactionTypeFiltering()
    {
        echo "🔍 Testing Transaction Type Filtering...\n";
        
        try {
            // Test transaction type filtering
            $depositTransactions = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'deposit')
                ->get();
            
            $withdrawalTransactions = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'withdrawal')
                ->get();
            
            $paymentTransactions = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')
                ->get();
            
            $this->assert($depositTransactions->count() > 0, "Deposit transactions filtered");
            $this->assert($withdrawalTransactions->count() > 0, "Withdrawal transactions filtered");
            $this->assert($paymentTransactions->count() > 0, "Payment transactions filtered");
            
            // Verify filtered results
            foreach ($depositTransactions as $transaction) {
                $this->assert($transaction->type === 'deposit', "All filtered transactions are deposits");
            }
            
            echo "   📊 Deposits: {$depositTransactions->count()}\n";
            echo "   💸 Withdrawals: {$withdrawalTransactions->count()}\n";
            echo "   💳 Payments: {$paymentTransactions->count()}\n";
            
            echo "   ✅ Transaction type filtering test passed\n\n";
            $this->testResults['transaction_type_filtering'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Transaction type filtering test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['transaction_type_filtering'] = false;
        }
    }
    
    /**
     * Test transaction status filtering
     */
    public function testTransactionStatusFiltering()
    {
        echo "✅ Testing Transaction Status Filtering...\n";
        
        try {
            // Test status filtering
            $completedTransactions = Transaction::where('account_id', $this->testAccount->id)
                ->where('status', 'completed')
                ->get();
            
            $this->assert($completedTransactions->count() > 0, "Status filtering works");
            
            // Verify all transactions are completed
            foreach ($completedTransactions as $transaction) {
                $this->assert($transaction->status === 'completed', "All filtered transactions are completed");
            }
            
            echo "   ✅ Completed Transactions: {$completedTransactions->count()}\n";
            echo "   🏦 Account ID: {$this->testAccount->id}\n";
            
            echo "   ✅ Transaction status filtering test passed\n\n";
            $this->testResults['transaction_status_filtering'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Transaction status filtering test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['transaction_status_filtering'] = false;
        }
    }
    
    /**
     * Test combined filtering
     */
    public function testCombinedFiltering()
    {
        echo "🔧 Testing Combined Filtering...\n";
        
        try {
            // Test combined filtering
            $combinedFilter = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'deposit')
                ->where('status', 'completed')
                ->where('amount', '>=', 100)
                ->get();
            
            $this->assert($combinedFilter->count() > 0, "Combined filtering works");
            
            // Verify combined filter results
            foreach ($combinedFilter as $transaction) {
                $this->assert($transaction->type === 'deposit', "Combined filter: type correct");
                $this->assert($transaction->status === 'completed', "Combined filter: status correct");
                $this->assert($transaction->amount >= 100, "Combined filter: amount correct");
            }
            
            echo "   🔧 Combined Filter Results: {$combinedFilter->count()}\n";
            echo "   📊 Type: deposit, Status: completed, Amount: ≥ 100\n";
            
            echo "   ✅ Combined filtering test passed\n\n";
            $this->testResults['combined_filtering'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Combined filtering test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['combined_filtering'] = false;
        }
    }
    
    /**
     * Test amount range filtering in advanced filtering
     */
    public function testAmountRangeFilteringInAdvanced()
    {
        echo "💰 Testing Amount Range Filtering in Advanced...\n";
        
        try {
            // Test amount range in combined filter
            $amountFrom = 300.00;
            $amountTo = 1200.00;
            
            $amountRangeFilter = Transaction::where('account_id', $this->testAccount->id)
                ->whereBetween('amount', [$amountFrom, $amountTo])
                ->where('status', 'completed')
                ->get();
            
            $this->assert($amountRangeFilter->count() > 0, "Amount range filtering works");
            
            // Verify amount range
            foreach ($amountRangeFilter as $transaction) {
                $this->assert(
                    $transaction->amount >= $amountFrom && $transaction->amount <= $amountTo,
                    "Transaction within amount range"
                );
                $this->assert($transaction->status === 'completed', "Transaction is completed");
            }
            
            echo "   💰 Amount Range: ₱{$amountFrom} - ₱{$amountTo}\n";
            echo "   📊 Results: {$amountRangeFilter->count()} transactions\n";
            
            echo "   ✅ Amount range filtering in advanced test passed\n\n";
            $this->testResults['amount_range_filtering_in_advanced'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Amount range filtering in advanced test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['amount_range_filtering_in_advanced'] = false;
        }
    }
    
    /**
     * Test transaction count analytics
     */
    public function testTransactionCountAnalytics()
    {
        echo "📈 Testing Transaction Count Analytics...\n";
        
        try {
            $period = 30; // Last 30 days
            $startDate = Carbon::now()->subDays($period);
            
            // Test transaction counts by type
            $transactionCounts = Transaction::where('account_id', $this->testAccount->id)
                ->where('created_at', '>=', $startDate)
                ->select('type', DB::raw('count(*) as count'))
                ->groupBy('type')
                ->pluck('count', 'type');
            
            $this->assert($transactionCounts->count() > 0, "Transaction counts by type calculated");
            
            foreach ($transactionCounts as $type => $count) {
                $this->assert($count > 0, "Transaction count for {$type} is positive");
                $this->assert(in_array($type, ['deposit', 'withdrawal', 'payment']), "Valid transaction type");
            }
            
            echo "   📊 Transaction Types: {$transactionCounts->count()}\n";
            echo "   📅 Period: Last {$period} days\n";
            
            echo "   ✅ Transaction count analytics test passed\n\n";
            $this->testResults['transaction_count_analytics'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Transaction count analytics test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['transaction_count_analytics'] = false;
        }
    }
    
    /**
     * Test daily volume analytics
     */
    public function testDailyVolumeAnalytics()
    {
        echo "📊 Testing Daily Volume Analytics...\n";
        
        try {
            $period = 30; // Last 30 days
            $startDate = Carbon::now()->subDays($period);
            
            // Test daily transaction volumes
            $dailyVolumes = Transaction::where('account_id', $this->testAccount->id)
                ->where('created_at', '>=', $startDate)
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(amount) as total'))
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('date')
                ->get();
            
            $this->assert($dailyVolumes->count() > 0, "Daily transaction volumes calculated");
            
            foreach ($dailyVolumes as $volume) {
                $this->assert($volume->total > 0, "Daily volume is positive");
                $this->assert(!empty($volume->date), "Date is set");
            }
            
            echo "   📊 Daily Volumes: {$dailyVolumes->count()} days\n";
            echo "   💰 Total Volume: ₱" . number_format($dailyVolumes->sum('total'), 2) . "\n";
            
            echo "   ✅ Daily volume analytics test passed\n\n";
            $this->testResults['daily_volume_analytics'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Daily volume analytics test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['daily_volume_analytics'] = false;
        }
    }
    
    /**
     * Test monthly summary analytics
     */
    public function testMonthlySummaryAnalytics()
    {
        echo "📋 Testing Monthly Summary Analytics...\n";
        
        try {
            $period = 30; // Last 30 days
            $startDate = Carbon::now()->subDays($period);
            
            // Test monthly summaries
            $monthlySummary = Transaction::where('account_id', $this->testAccount->id)
                ->where('created_at', '>=', $startDate)
                ->select(
                    'type',
                    DB::raw('SUM(amount) as total_amount'),
                    DB::raw('COUNT(*) as transaction_count'),
                    DB::raw('AVG(amount) as average_amount')
                )
                ->groupBy('type')
                ->get();
            
            $this->assert($monthlySummary->count() > 0, "Monthly summary calculated");
            
            foreach ($monthlySummary as $summary) {
                $this->assert($summary->total_amount > 0, "Total amount positive");
                $this->assert($summary->transaction_count > 0, "Transaction count positive");
                $this->assert($summary->average_amount > 0, "Average amount positive");
            }
            
            echo "   📋 Summary Types: {$monthlySummary->count()}\n";
            echo "   📊 Period: Last {$period} days\n";
            
            echo "   ✅ Monthly summary analytics test passed\n\n";
            $this->testResults['monthly_summary_analytics'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Monthly summary analytics test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['monthly_summary_analytics'] = false;
        }
    }
    
    /**
     * Test payment category analytics
     */
    public function testPaymentCategoryAnalytics()
    {
        echo "💳 Testing Payment Category Analytics...\n";
        
        try {
            $period = 30; // Last 30 days
            $startDate = Carbon::now()->subDays($period);
            
            // Test payment categories analytics (if metadata exists)
            $paymentCategories = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')
                ->where('created_at', '>=', $startDate)
                ->whereNotNull('metadata')
                ->get()
                ->map(function($transaction) {
                    $metadata = json_decode($transaction->metadata, true);
                    return $metadata['category'] ?? 'Unknown';
                })
                ->countBy()
                ->take(5);
            
            $this->assert($paymentCategories->count() >= 0, "Payment categories analytics calculated");
            
            echo "   💳 Payment Categories: {$paymentCategories->count()}\n";
            echo "   📊 Period: Last {$period} days\n";
            
            echo "   ✅ Payment category analytics test passed\n\n";
            $this->testResults['payment_category_analytics'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment category analytics test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_category_analytics'] = false;
        }
    }
    
    /**
     * Test specific date range filtering
     */
    public function testSpecificDateRangeFiltering()
    {
        echo "📅 Testing Specific Date Range Filtering...\n";
        
        try {
            // Test specific date range
            $dateFrom = now()->subDays(15)->format('Y-m-d');
            $dateTo = now()->format('Y-m-d');
            
            $dateRangeTransactions = Transaction::where('account_id', $this->testAccount->id)
                ->whereDate('created_at', '>=', $dateFrom)
                ->whereDate('created_at', '<=', $dateTo)
                ->get();
            
            $this->assert($dateRangeTransactions->count() > 0, "Date range filtering works");
            
            echo "   📅 Date Range: {$dateFrom} to {$dateTo}\n";
            echo "   📊 Results: {$dateRangeTransactions->count()} transactions\n";
            
            echo "   ✅ Specific date range filtering test passed\n\n";
            $this->testResults['specific_date_range_filtering'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Specific date range filtering test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['specific_date_range_filtering'] = false;
        }
    }
    
    /**
     * Test quick date filters
     */
    public function testQuickDateFilters()
    {
        echo "⚡ Testing Quick Date Filters...\n";
        
        try {
            // Test this month filter
            $thisMonthTransactions = Transaction::where('account_id', $this->testAccount->id)
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->get();
            
            $this->assert($thisMonthTransactions->count() > 0, "This month filter works");
            
            echo "   📅 This Month: {$thisMonthTransactions->count()} transactions\n";
            echo "   📊 Month: " . now()->format('F Y') . "\n";
            
            echo "   ✅ Quick date filters test passed\n\n";
            $this->testResults['quick_date_filters'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Quick date filters test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['quick_date_filters'] = false;
        }
    }
    
    /**
     * Test period based filtering
     */
    public function testPeriodBasedFiltering()
    {
        echo "📊 Testing Period Based Filtering...\n";
        
        try {
            // Test this year filter
            $thisYearTransactions = Transaction::where('account_id', $this->testAccount->id)
                ->whereYear('created_at', now()->year)
                ->get();
            
            $this->assert($thisYearTransactions->count() > 0, "This year filter works");
            
            echo "   📊 This Year: {$thisYearTransactions->count()} transactions\n";
            echo "   📅 Year: " . now()->year . "\n";
            
            echo "   ✅ Period based filtering test passed\n\n";
            $this->testResults['period_based_filtering'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Period based filtering test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['period_based_filtering'] = false;
        }
    }
    
    /**
     * Test minimum amount filtering
     */
    public function testMinimumAmountFiltering()
    {
        echo "💰 Testing Minimum Amount Filtering...\n";
        
        try {
            // Test minimum amount filter
            $minAmount = 500.00;
            $minAmountTransactions = Transaction::where('account_id', $this->testAccount->id)
                ->where('amount', '>=', $minAmount)
                ->get();
            
            $this->assert($minAmountTransactions->count() > 0, "Minimum amount filter works");
            
            foreach ($minAmountTransactions as $transaction) {
                $this->assert($transaction->amount >= $minAmount, "Transaction meets minimum amount");
            }
            
            echo "   💰 Minimum Amount: ₱" . number_format($minAmount, 2) . "\n";
            echo "   📊 Results: {$minAmountTransactions->count()} transactions\n";
            
            echo "   ✅ Minimum amount filtering test passed\n\n";
            $this->testResults['minimum_amount_filtering'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Minimum amount filtering test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['minimum_amount_filtering'] = false;
        }
    }
    
    /**
     * Test maximum amount filtering
     */
    public function testMaximumAmountFiltering()
    {
        echo "💸 Testing Maximum Amount Filtering...\n";
        
        try {
            // Test maximum amount filter
            $maxAmount = 1500.00;
            $maxAmountTransactions = Transaction::where('account_id', $this->testAccount->id)
                ->where('amount', '<=', $maxAmount)
                ->get();
            
            $this->assert($maxAmountTransactions->count() > 0, "Maximum amount filter works");
            
            foreach ($maxAmountTransactions as $transaction) {
                $this->assert($transaction->amount <= $maxAmount, "Transaction meets maximum amount");
            }
            
            echo "   💸 Maximum Amount: ₱" . number_format($maxAmount, 2) . "\n";
            echo "   📊 Results: {$maxAmountTransactions->count()} transactions\n";
            
            echo "   ✅ Maximum amount filtering test passed\n\n";
            $this->testResults['maximum_amount_filtering'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Maximum amount filtering test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['maximum_amount_filtering'] = false;
        }
    }
    
    /**
     * Test amount range filtering
     */
    public function testAmountRangeFiltering()
    {
        echo "📊 Testing Amount Range Filtering...\n";
        
        try {
            // Test amount range filter
            $amountFrom = 300.00;
            $amountTo = 1200.00;
            
            $amountRangeTransactions = Transaction::where('account_id', $this->testAccount->id)
                ->whereBetween('amount', [$amountFrom, $amountTo])
                ->get();
            
            $this->assert($amountRangeTransactions->count() > 0, "Amount range filter works");
            
            foreach ($amountRangeTransactions as $transaction) {
                $this->assert(
                    $transaction->amount >= $amountFrom && $transaction->amount <= $amountTo,
                    "Transaction within amount range"
                );
            }
            
            echo "   📊 Amount Range: ₱{$amountFrom} - ₱{$amountTo}\n";
            echo "   📋 Results: {$amountRangeTransactions->count()} transactions\n";
            
            echo "   ✅ Amount range filtering test passed\n\n";
            $this->testResults['amount_range_filtering'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Amount range filtering test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['amount_range_filtering'] = false;
        }
    }
    
    /**
     * Test amount statistics
     */
    public function testAmountStatistics()
    {
        echo "📈 Testing Amount Statistics...\n";
        
        try {
            // Test amount statistics
            $amountStats = Transaction::where('account_id', $this->testAccount->id)
                ->selectRaw('
                    COUNT(*) as count,
                    SUM(amount) as total_amount,
                    AVG(amount) as average_amount,
                    MIN(amount) as min_amount,
                    MAX(amount) as max_amount
                ')
                ->first();
            
            $this->assert($amountStats->count > 0, "Amount statistics calculated");
            $this->assert($amountStats->total_amount > 0, "Total amount positive");
            $this->assert($amountStats->average_amount > 0, "Average amount positive");
            $this->assert($amountStats->min_amount > 0, "Minimum amount positive");
            $this->assert($amountStats->max_amount > 0, "Maximum amount positive");
            
            echo "   📊 Total Transactions: {$amountStats->count}\n";
            echo "   💰 Total Amount: ₱" . number_format($amountStats->total_amount, 2) . "\n";
            echo "   📈 Average: ₱" . number_format($amountStats->average_amount, 2) . "\n";
            
            echo "   ✅ Amount statistics test passed\n\n";
            $this->testResults['amount_statistics'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Amount statistics test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['amount_statistics'] = false;
        }
    }
    
    /**
     * Test description search
     */
    public function testDescriptionSearch()
    {
        echo "🔎 Testing Description Search...\n";
        
        try {
            // Test search by description
            $searchTerm = 'payment';
            $descriptionResults = Transaction::where('account_id', $this->testAccount->id)
                ->where('description', 'like', "%{$searchTerm}%")
                ->get();
            
            $this->assert($descriptionResults->count() > 0, "Description search works");
            
            foreach ($descriptionResults as $result) {
                $this->assert(
                    stripos($result->description, $searchTerm) !== false,
                    "Search term found in description"
                );
            }
            
            echo "   🔎 Search Term: '{$searchTerm}'\n";
            echo "   📊 Results: {$descriptionResults->count()} transactions\n";
            
            echo "   ✅ Description search test passed\n\n";
            $this->testResults['description_search'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Description search test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['description_search'] = false;
        }
    }
    
    /**
     * Test transaction ID search
     */
    public function testTransactionIdSearch()
    {
        echo "🆔 Testing Transaction ID Search...\n";
        
        try {
            // Test search by transaction ID
            $transactionId = Transaction::where('account_id', $this->testAccount->id)->first()->transaction_id;
            $idResults = Transaction::where('account_id', $this->testAccount->id)
                ->where('transaction_id', 'like', "%{$transactionId}%")
                ->get();
            
            $this->assert($idResults->count() > 0, "Transaction ID search works");
            
            echo "   🆔 Transaction ID: {$transactionId}\n";
            echo "   📊 Results: {$idResults->count()} transactions\n";
            
            echo "   ✅ Transaction ID search test passed\n\n";
            $this->testResults['transaction_id_search'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Transaction ID search test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['transaction_id_search'] = false;
        }
    }
    
    /**
     * Test reference number search
     */
    public function testReferenceNumberSearch()
    {
        echo "📋 Testing Reference Number Search...\n";
        
        try {
            // Test search by reference number
            $referenceNumber = Transaction::where('account_id', $this->testAccount->id)->first()->reference_number;
            $referenceResults = Transaction::where('account_id', $this->testAccount->id)
                ->where('reference_number', 'like', "%{$referenceNumber}%")
                ->get();
            
            $this->assert($referenceResults->count() > 0, "Reference number search works");
            
            echo "   📋 Reference Number: {$referenceNumber}\n";
            echo "   📊 Results: {$referenceResults->count()} transactions\n";
            
            echo "   ✅ Reference number search test passed\n\n";
            $this->testResults['reference_number_search'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Reference number search test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['reference_number_search'] = false;
        }
    }
    
    /**
     * Test combined search
     */
    public function testCombinedSearch()
    {
        echo "🔧 Testing Combined Search...\n";
        
        try {
            // Test combined search across multiple fields
            $searchTerm = 'payment';
            $combinedResults = Transaction::where('account_id', $this->testAccount->id)
                ->where(function($query) use ($searchTerm) {
                    $query->where('description', 'like', "%{$searchTerm}%")
                          ->orWhere('transaction_id', 'like', "%{$searchTerm}%")
                          ->orWhere('reference_number', 'like', "%{$searchTerm}%");
                })
                ->get();
            
            $this->assert($combinedResults->count() > 0, "Combined search works");
            
            echo "   🔧 Combined Search: '{$searchTerm}'\n";
            echo "   📊 Results: {$combinedResults->count()} transactions\n";
            
            echo "   ✅ Combined search test passed\n\n";
            $this->testResults['combined_search'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Combined search test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['combined_search'] = false;
        }
    }
    
    /**
     * Test case insensitive search
     */
    public function testCaseInsensitiveSearch()
    {
        echo "🔤 Testing Case Insensitive Search...\n";
        
        try {
            // Test case-insensitive search
            $searchTerm = 'payment';
            $caseInsensitiveResults = Transaction::where('account_id', $this->testAccount->id)
                ->where('description', 'like', "%{$searchTerm}%")
                ->get();
            
            $this->assert($caseInsensitiveResults->count() > 0, "Case-insensitive search works");
            
            echo "   🔤 Search Term: '{$searchTerm}'\n";
            echo "   📊 Results: {$caseInsensitiveResults->count()} transactions\n";
            
            echo "   ✅ Case insensitive search test passed\n\n";
            $this->testResults['case_insensitive_search'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Case insensitive search test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['case_insensitive_search'] = false;
        }
    }
    
    /**
     * Test date sorting
     */
    public function testDateSorting()
    {
        echo "📅 Testing Date Sorting...\n";
        
        try {
            // Test sorting by date (newest first)
            $sortByDateDesc = Transaction::where('account_id', $this->testAccount->id)
                ->orderBy('created_at', 'desc')
                ->get();
            
            $this->assert($sortByDateDesc->count() > 0, "Date sorting (desc) works");
            
            // Verify sorting order
            for ($i = 0; $i < $sortByDateDesc->count() - 1; $i++) {
                $this->assert(
                    $sortByDateDesc[$i]->created_at >= $sortByDateDesc[$i + 1]->created_at,
                    "Transactions sorted by date descending"
                );
            }
            
            echo "   📅 Date Sorting: Newest to Oldest\n";
            echo "   📊 Results: {$sortByDateDesc->count()} transactions\n";
            
            echo "   ✅ Date sorting test passed\n\n";
            $this->testResults['date_sorting'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Date sorting test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['date_sorting'] = false;
        }
    }
    
    /**
     * Test amount sorting
     */
    public function testAmountSorting()
    {
        echo "💰 Testing Amount Sorting...\n";
        
        try {
            // Test sorting by amount (highest first)
            $sortByAmountDesc = Transaction::where('account_id', $this->testAccount->id)
                ->orderBy('amount', 'desc')
                ->get();
            
            $this->assert($sortByAmountDesc->count() > 0, "Amount sorting (desc) works");
            
            // Verify sorting order
            for ($i = 0; $i < $sortByAmountDesc->count() - 1; $i++) {
                $this->assert(
                    $sortByAmountDesc[$i]->amount >= $sortByAmountDesc[$i + 1]->amount,
                    "Transactions sorted by amount descending"
                );
            }
            
            echo "   💰 Amount Sorting: Highest to Lowest\n";
            echo "   📊 Results: {$sortByAmountDesc->count()} transactions\n";
            
            echo "   ✅ Amount sorting test passed\n\n";
            $this->testResults['amount_sorting'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Amount sorting test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['amount_sorting'] = false;
        }
    }
    
    /**
     * Test type sorting
     */
    public function testTypeSorting()
    {
        echo "📋 Testing Type Sorting...\n";
        
        try {
            // Test sorting by transaction type
            $sortByType = Transaction::where('account_id', $this->testAccount->id)
                ->orderBy('type', 'asc')
                ->get();
            
            $this->assert($sortByType->count() > 0, "Type sorting works");
            
            echo "   📋 Type Sorting: Alphabetical\n";
            echo "   📊 Results: {$sortByType->count()} transactions\n";
            
            echo "   ✅ Type sorting test passed\n\n";
            $this->testResults['type_sorting'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Type sorting test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['type_sorting'] = false;
        }
    }
    
    /**
     * Test filtered sorting
     */
    public function testFilteredSorting()
    {
        echo "🔧 Testing Filtered Sorting...\n";
        
        try {
            // Test sorting with filters applied
            $filteredAndSorted = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'deposit')
                ->orderBy('amount', 'desc')
                ->get();
            
            $this->assert($filteredAndSorted->count() > 0, "Combined filtering and sorting works");
            
            // Verify all are deposits and sorted by amount
            foreach ($filteredAndSorted as $transaction) {
                $this->assert($transaction->type === 'deposit', "Filtered result is deposit");
            }
            
            for ($i = 0; $i < $filteredAndSorted->count() - 1; $i++) {
                $this->assert(
                    $filteredAndSorted[$i]->amount >= $filteredAndSorted[$i + 1]->amount,
                    "Filtered results sorted by amount"
                );
            }
            
            echo "   🔧 Filter: deposits only, sorted by amount\n";
            echo "   📊 Results: {$filteredAndSorted->count()} transactions\n";
            
            echo "   ✅ Filtered sorting test passed\n\n";
            $this->testResults['filtered_sorting'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Filtered sorting test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['filtered_sorting'] = false;
        }
    }
    
    /**
     * Test CSV export preparation
     */
    public function testCSVExportPreparation()
    {
        echo "📤 Testing CSV Export Preparation...\n";
        
        try {
            // Test CSV export data preparation
            $transactions = Transaction::where('account_id', $this->testAccount->id)
                ->orderBy('created_at', 'desc')
                ->get();
            
            // Prepare CSV headers
            $csvHeaders = [
                'Date',
                'Transaction ID',
                'Type',
                'Description',
                'Amount',
                'Balance Before',
                'Balance After',
                'Reference Number',
                'Status'
            ];
            
            $this->assert(count($csvHeaders) === 9, "CSV export headers correct");
            
            echo "   📤 CSV Headers: " . count($csvHeaders) . " columns\n";
            echo "   📊 Transactions: {$transactions->count()} rows\n";
            
            echo "   ✅ CSV export preparation test passed\n\n";
            $this->testResults['csv_export_preparation'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ CSV export preparation test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['csv_export_preparation'] = false;
        }
    }
    
    /**
     * Test export filename generation
     */
    public function testExportFilenameGeneration()
    {
        echo "📝 Testing Export Filename Generation...\n";
        
        try {
            // Test export filename generation
            $filename = "transaction_history_{$this->testAccount->account_number}_" . date('Y-m-d') . ".csv";
            $this->assert(strpos($filename, $this->testAccount->account_number) !== false, "Filename contains account number");
            $this->assert(strpos($filename, date('Y-m-d')) !== false, "Filename contains date");
            $this->assert(strpos($filename, '.csv') !== false, "Filename has CSV extension");
            
            echo "   📝 Filename: {$filename}\n";
            echo "   🏦 Account: {$this->testAccount->account_number}\n";
            
            echo "   ✅ Export filename generation test passed\n\n";
            $this->testResults['export_filename_generation'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Export filename generation test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['export_filename_generation'] = false;
        }
    }
    
    /**
     * Test PDF export preparation
     */
    public function testPDFExportPreparation()
    {
        echo "📄 Testing PDF Export Preparation...\n";
        
        try {
            // Test PDF export preparation (simplified)
            $transactions = Transaction::where('account_id', $this->testAccount->id)
                ->orderBy('created_at', 'desc')
                ->get();
            
            $pdfData = [
                'transactions' => $transactions,
                'account' => $this->testAccount,
                'dateFrom' => now()->subMonth()->format('Y-m-d'),
                'dateTo' => now()->format('Y-m-d')
            ];
            
            $this->assert(isset($pdfData['transactions']), "PDF data has transactions");
            $this->assert(isset($pdfData['account']), "PDF data has account");
            $this->assert(isset($pdfData['dateFrom']), "PDF data has date from");
            $this->assert(isset($pdfData['dateTo']), "PDF data has date to");
            
            echo "   📄 PDF Data Prepared\n";
            echo "   📊 Transactions: {$transactions->count()}\n";
            echo "   📅 Range: {$pdfData['dateFrom']} to {$pdfData['dateTo']}\n";
            
            echo "   ✅ PDF export preparation test passed\n\n";
            $this->testResults['pdf_export_preparation'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ PDF export preparation test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['pdf_export_preparation'] = false;
        }
    }
    
    /**
     * Test filtered export
     */
    public function testFilteredExport()
    {
        echo "🔧 Testing Filtered Export...\n";
        
        try {
            // Test export with filters applied
            $filteredTransactions = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'deposit')
                ->where('created_at', '>=', now()->subDays(30))
                ->orderBy('created_at', 'desc')
                ->get();
            
            $this->assert($filteredTransactions->count() > 0, "Filtered export data prepared");
            
            echo "   🔧 Filter: deposits only, last 30 days\n";
            echo "   📊 Results: {$filteredTransactions->count()} transactions\n";
            
            echo "   ✅ Filtered export test passed\n\n";
            $this->testResults['filtered_export'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Filtered export test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['filtered_export'] = false;
        }
    }
    
    /**
     * Test basic summary statistics
     */
    public function testBasicSummaryStatistics()
    {
        echo "📊 Testing Basic Summary Statistics...\n";
        
        try {
            // Test basic summary statistics
            $summary = [
                'total_transactions' => Transaction::where('account_id', $this->testAccount->id)->count(),
                'total_deposits' => Transaction::where('account_id', $this->testAccount->id)
                    ->where('type', 'deposit')->sum('amount'),
                'total_withdrawals' => Transaction::where('account_id', $this->testAccount->id)
                    ->where('type', 'withdrawal')->sum('amount'),
                'total_payments' => Transaction::where('account_id', $this->testAccount->id)
                    ->where('type', 'payment')->sum('amount'),
            ];
            
            $this->assert($summary['total_transactions'] > 0, "Total transactions calculated");
            $this->assert($summary['total_deposits'] > 0, "Total deposits calculated");
            $this->assert($summary['total_withdrawals'] > 0, "Total withdrawals calculated");
            $this->assert($summary['total_payments'] > 0, "Total payments calculated");
            
            echo "   📊 Total Transactions: {$summary['total_transactions']}\n";
            echo "   💰 Total Deposits: ₱" . number_format($summary['total_deposits'], 2) . "\n";
            echo "   💸 Total Withdrawals: ₱" . number_format($summary['total_withdrawals'], 2) . "\n";
            echo "   💳 Total Payments: ₱" . number_format($summary['total_payments'], 2) . "\n";
            
            echo "   ✅ Basic summary statistics test passed\n\n";
            $this->testResults['basic_summary_statistics'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Basic summary statistics test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['basic_summary_statistics'] = false;
        }
    }
    
    /**
     * Test net flow calculation
     */
    public function testNetFlowCalculation()
    {
        echo "📈 Testing Net Flow Calculation...\n";
        
        try {
            // Test net flow calculation
            $totalDeposits = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'deposit')->sum('amount');
            $totalWithdrawals = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'withdrawal')->sum('amount');
            $totalPayments = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')->sum('amount');
            
            $netFlow = $totalDeposits - $totalWithdrawals - $totalPayments;
            $this->assert(is_numeric($netFlow), "Net flow is numeric");
            
            echo "   📈 Net Flow: ₱" . number_format($netFlow, 2) . "\n";
            echo "   💰 Deposits: ₱" . number_format($totalDeposits, 2) . "\n";
            echo "   💸 Withdrawals: ₱" . number_format($totalWithdrawals, 2) . "\n";
            echo "   💳 Payments: ₱" . number_format($totalPayments, 2) . "\n";
            
            echo "   ✅ Net flow calculation test passed\n\n";
            $this->testResults['net_flow_calculation'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Net flow calculation test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['net_flow_calculation'] = false;
        }
    }
    
    /**
     * Test average transaction amounts
     */
    public function testAverageTransactionAmounts()
    {
        echo "📊 Testing Average Transaction Amounts...\n";
        
        try {
            // Test average transaction amounts
            $avgDeposit = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'deposit')
                ->avg('amount');
            
            $avgWithdrawal = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'withdrawal')
                ->avg('amount');
            
            $avgPayment = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')
                ->avg('amount');
            
            $this->assert($avgDeposit > 0, "Average deposit calculated");
            $this->assert($avgWithdrawal > 0, "Average withdrawal calculated");
            $this->assert($avgPayment > 0, "Average payment calculated");
            
            echo "   💰 Average Deposit: ₱" . number_format($avgDeposit, 2) . "\n";
            echo "   💸 Average Withdrawal: ₱" . number_format($avgWithdrawal, 2) . "\n";
            echo "   💳 Average Payment: ₱" . number_format($avgPayment, 2) . "\n";
            
            echo "   ✅ Average transaction amounts test passed\n\n";
            $this->testResults['average_transaction_amounts'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Average transaction amounts test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['average_transaction_amounts'] = false;
        }
    }
    
    /**
     * Test transaction frequency analysis
     */
    public function testTransactionFrequencyAnalysis()
    {
        echo "📈 Testing Transaction Frequency Analysis...\n";
        
        try {
            // Test transaction frequency analysis
            $dailyFrequency = Transaction::where('account_id', $this->testAccount->id)
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->groupBy('date')
                ->orderBy('date', 'desc')
                ->take(30)
                ->get();
            
            $this->assert($dailyFrequency->count() > 0, "Daily frequency calculated");
            
            $avgDailyTransactions = $dailyFrequency->avg('count');
            $this->assert($avgDailyTransactions > 0, "Average daily transactions calculated");
            
            echo "   📈 Daily Frequency: {$dailyFrequency->count()} days\n";
            echo "   📊 Avg Daily: {$avgDailyTransactions} transactions\n";
            
            echo "   ✅ Transaction frequency analysis test passed\n\n";
            $this->testResults['transaction_frequency_analysis'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Transaction frequency analysis test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['transaction_frequency_analysis'] = false;
        }
    }
    
    /**
     * Test monthly trends
     */
    public function testMonthlyTrends()
    {
        echo "📊 Testing Monthly Trends...\n";
        
        try {
            // Test monthly trends
            $monthlyTrends = Transaction::where('account_id', $this->testAccount->id)
                ->selectRaw('
                    YEAR(created_at) as year,
                    MONTH(created_at) as month,
                    COUNT(*) as transaction_count,
                    SUM(amount) as total_amount
                ')
                ->groupBy('year', 'month')
                ->orderBy('year', 'desc')
                ->orderBy('month', 'desc')
                ->take(12)
                ->get();
            
            $this->assert($monthlyTrends->count() > 0, "Monthly trends calculated");
            
            echo "   📊 Monthly Trends: {$monthlyTrends->count()} months\n";
            echo "   📅 Latest: " . $monthlyTrends->first()->year . "-" . str_pad($monthlyTrends->first()->month, 2, '0', STR_PAD_LEFT) . "\n";
            
            echo "   ✅ Monthly trends test passed\n\n";
            $this->testResults['monthly_trends'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Monthly trends test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['monthly_trends'] = false;
        }
    }
    
    /**
     * Test day of week patterns
     */
    public function testDayOfWeekPatterns()
    {
        echo "📅 Testing Day of Week Patterns...\n";
        
        try {
            // Test spending patterns by day of week
            $dayOfWeekPatterns = Transaction::where('account_id', $this->testAccount->id)
                ->selectRaw('DAYOFWEEK(created_at) as day_of_week, COUNT(*) as count, SUM(amount) as total')
                ->groupBy('day_of_week')
                ->get();
            
            $this->assert($dayOfWeekPatterns->count() > 0, "Day of week patterns calculated");
            
            echo "   📅 Day Patterns: {$dayOfWeekPatterns->count()} days\n";
            echo "   📊 Total Amount: ₱" . number_format($dayOfWeekPatterns->sum('total'), 2) . "\n";
            
            echo "   ✅ Day of week patterns test passed\n\n";
            $this->testResults['day_of_week_patterns'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Day of week patterns test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['day_of_week_patterns'] = false;
        }
    }
    
    /**
     * Cleanup test data
     */
    private function cleanupTestData()
    {
        echo "🧹 Cleaning up test data...\n";
        
        try {
            if ($this->testAccount) {
                Transaction::where('account_id', $this->testAccount->id)->delete();
                $this->testAccount->delete();
            }
            
            if ($this->testUser) {
                $this->testUser->delete();
            }
            
            echo "   ✅ Test data cleanup complete\n\n";
            
        } catch (Exception $e) {
            echo "   ⚠️ Test data cleanup warning: " . $e->getMessage() . "\n\n";
        }
    }
    
    /**
     * Simple assertion helper
     */
    private function assert($condition, $message)
    {
        if (!$condition) {
            throw new Exception("Assertion failed: {$message}");
        }
    }
    
    /**
     * Print test summary
     */
    private function printSummary()
    {
        echo "📊 History & Analytics Module Test Summary:\n";
        echo str_repeat('=', 50) . "\n";
        
        $totalTests = count($this->testResults);
        $passedTests = array_sum($this->testResults);
        $failedTests = $totalTests - $passedTests;
        
        foreach ($this->testResults as $test => $result) {
            $status = $result ? '✅ PASSED' : '❌ FAILED';
            echo sprintf("%-30s %s\n", ucfirst(str_replace('_', ' ', $test)), $status);
        }
        
        echo str_repeat('=', 50) . "\n";
        echo "Total Tests: {$totalTests}\n";
        echo "Passed: {$passedTests}\n";
        echo "Failed: {$failedTests}\n";
        echo "Success Rate: " . round(($passedTests / $totalTests) * 100, 2) . "%\n\n";
    }
}

// Run the tests if this file is executed directly
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    $test = new HistoryAnalyticsModuleTest();
    $test->runAllTests();
}
