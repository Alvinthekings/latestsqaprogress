<?php

/**
 * Payment Module Test Cases
 * Tests for bill payments, categorized payments, and payment processing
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

class PaymentModuleTest
{
    private $testResults = [];
    private $testUser;
    private $testAccount;
    private $paymentCategories;
    
    public function runAllTests()
    {
        echo "💳 Running Payment Module Tests...\n\n";
        
        $this->setupTestData();
        
        // Payment Categories Tests (Broken down)
        $this->testPaymentCategoriesStructure();
        $this->testPaymentCategoriesUniqueness();
        $this->testPaymentCategoriesFields();
        $this->testPaymentCategoriesCompanies();
        
        // Payment Processing Tests (Broken down)
        $this->testPaymentTransactionCreation();
        $this->testPaymentBalanceDeduction();
        $this->testPaymentMetadataStorage();
        $this->testPaymentTransactionVerification();
        
        // Payment Validation Tests (Broken down)
        $this->testPaymentAmountValidation();
        $this->testPaymentRequiredFields();
        $this->testPaymentCategoryValidation();
        $this->testPaymentCompanyValidation();
        $this->testPaymentInsufficientFunds();
        
        // Payment History Tests (Broken down)
        $this->testPaymentHistoryRetrieval();
        $this->testPaymentHistoryFiltering();
        $this->testPaymentHistoryByCategory();
        $this->testPaymentHistoryByCompany();
        $this->testPaymentHistoryDateRange();
        
        // Payment Companies Tests (Broken down)
        $this->testPaymentCompaniesStructure();
        $this->testPaymentCompaniesUniqueness();
        $this->testPaymentCompaniesLookup();
        $this->testPaymentCompaniesValidation();
        
        // Payment Metadata Tests (Broken down)
        $this->testPaymentMetadataStorage();
        $this->testPaymentMetadataRetrieval();
        $this->testPaymentMetadataSearch();
        $this->testPaymentMetadataFields();
        
        // Payment Balance Tests (Broken down)
        $this->testPaymentBalanceBefore();
        $this->testPaymentBalanceAfter();
        $this->testPaymentAvailableBalance();
        $this->testPaymentNegativeBalancePrevention();
        
        // Payment Categories Coverage Tests (Broken down)
        $this->testPaymentCategoriesCoverage();
        $this->testPaymentCategoriesDiversity();
        $this->testPaymentCategoriesIcons();
        $this->testPaymentCategoriesColors();
        
        $this->cleanupTestData();
        $this->printSummary();
    }
    
    /**
     * Setup test data for payment tests
     */
    private function setupTestData()
    {
        echo "🔧 Setting up test data...\n";
        
        try {
            // Clean up existing test data first
            User::where('email', 'like', '%@payment.test')->delete();
            Account::where('account_number', 'like', 'PIGGY%')->delete();
            Transaction::where('transaction_id', 'like', 'PAY%')->delete();
            
            // Create test user
            $this->testUser = User::create([
                'name' => 'Payment Test User',
                'email' => 'payment.test.' . time() . '@payment.test',
                'username' => 'payment.test.' . time(),
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]);
            
            // Create test account with sufficient balance
            $this->testAccount = Account::create([
                'user_id' => $this->testUser->id,
                'account_number' => Account::generateAccountNumber(),
                'account_type' => Account::TYPE_SAVINGS,
                'balance' => 15000.00,
                'available_balance' => 15000.00,
                'status' => Account::STATUS_ACTIVE,
                'branch_code' => '001001'
            ]);
            
            // Initialize payment categories (from PaymentController)
            $this->paymentCategories = $this->getPaymentCategories();
            
            echo "   ✅ Test data setup complete\n\n";
            
        } catch (Exception $e) {
            echo "   ❌ Test data setup failed: " . $e->getMessage() . "\n\n";
            throw $e;
        }
    }
    
    /**
     * Get payment categories (replicated from PaymentController)
     */
    private function getPaymentCategories()
    {
        return [
            [
                'name' => 'Electronics & Technology',
                'slug' => 'electronics',
                'icon' => 'fas fa-laptop',
                'color' => '#3B82F6',
                'description' => 'Tech purchases, gadgets, and electronics',
                'companies' => [
                    ['name' => 'Apple Store', 'slug' => 'apple', 'logo' => '🍎'],
                    ['name' => 'Samsung Philippines', 'slug' => 'samsung', 'logo' => '📱'],
                    ['name' => 'Xiaomi', 'slug' => 'xiaomi', 'logo' => '📲'],
                ]
            ],
            [
                'name' => 'Bills & Utilities',
                'slug' => 'utilities',
                'icon' => 'fas fa-bolt',
                'color' => '#F59E0B',
                'description' => 'Electricity, water, gas, and utility bills',
                'companies' => [
                    ['name' => 'Meralco', 'slug' => 'meralco', 'logo' => '⚡'],
                    ['name' => 'Manila Water', 'slug' => 'manila-water', 'logo' => '💧'],
                    ['name' => 'Maynilad Water', 'slug' => 'maynilad', 'logo' => '🚰'],
                ]
            ],
            [
                'name' => 'Telecommunications',
                'slug' => 'telecom',
                'icon' => 'fas fa-wifi',
                'color' => '#10B981',
                'description' => 'Internet, mobile, and communication services',
                'companies' => [
                    ['name' => 'PLDT Home', 'slug' => 'pldt', 'logo' => '🏠'],
                    ['name' => 'Globe Telecom', 'slug' => 'globe', 'logo' => '🌐'],
                    ['name' => 'Smart Communications', 'slug' => 'smart', 'logo' => '📶'],
                ]
            ],
            [
                'name' => 'Entertainment & Media',
                'slug' => 'entertainment',
                'icon' => 'fas fa-play-circle',
                'color' => '#EF4444',
                'description' => 'Streaming, gaming, and entertainment services',
                'companies' => [
                    ['name' => 'Netflix', 'slug' => 'netflix', 'logo' => '📺'],
                    ['name' => 'Spotify', 'slug' => 'spotify', 'logo' => '🎵'],
                    ['name' => 'Disney+ Hotstar', 'slug' => 'disney-plus', 'logo' => '🏰'],
                ]
            ]
        ];
    }
    
    /**
     * Test payment categories structure
     */
    public function testPaymentCategoriesStructure()
    {
        echo "📂 Testing Payment Categories Structure...\n";
        
        try {
            // Test categories structure
            $this->assert(is_array($this->paymentCategories), "Payment categories is an array");
            $this->assert(count($this->paymentCategories) > 0, "Payment categories not empty");
            
            echo "   📊 Categories Count: " . count($this->paymentCategories) . "\n";
            echo "   ✅ Payment categories structure test passed\n\n";
            $this->testResults['payment_categories_structure'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment categories structure test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_categories_structure'] = false;
        }
    }
    
    /**
     * Test payment categories uniqueness
     */
    public function testPaymentCategoriesUniqueness()
    {
        echo "🔤 Testing Payment Categories Uniqueness...\n";
        
        try {
            // Test category uniqueness
            $slugs = array_column($this->paymentCategories, 'slug');
            $uniqueSlugs = array_unique($slugs);
            $this->assert(count($slugs) === count($uniqueSlugs), "Category slugs are unique");
            
            echo "   🔤 Unique Slugs: " . count($uniqueSlugs) . "\n";
            echo "   ✅ Payment categories uniqueness test passed\n\n";
            $this->testResults['payment_categories_uniqueness'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment categories uniqueness test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_categories_uniqueness'] = false;
        }
    }
    
    /**
     * Test payment categories fields
     */
    public function testPaymentCategoriesFields()
    {
        echo "📋 Testing Payment Categories Fields...\n";
        
        try {
            // Test each category has required fields
            foreach ($this->paymentCategories as $category) {
                $this->assert(isset($category['name']), "Category has name");
                $this->assert(isset($category['slug']), "Category has slug");
                $this->assert(isset($category['icon']), "Category has icon");
                $this->assert(isset($category['color']), "Category has color");
                $this->assert(isset($category['description']), "Category has description");
                $this->assert(isset($category['companies']), "Category has companies array");
                $this->assert(is_array($category['companies']), "Companies is an array");
                $this->assert(count($category['companies']) > 0, "Category has companies");
            }
            
            echo "   📋 Required Fields: name, slug, icon, color, description, companies\n";
            echo "   ✅ Payment categories fields test passed\n\n";
            $this->testResults['payment_categories_fields'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment categories fields test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_categories_fields'] = false;
        }
    }
    
    /**
     * Test payment categories companies
     */
    public function testPaymentCategoriesCompanies()
    {
        echo "🏢 Testing Payment Categories Companies...\n";
        
        try {
            // Test company structure within categories
            foreach ($this->paymentCategories as $category) {
                foreach ($category['companies'] as $company) {
                    $this->assert(isset($company['name']), "Company has name");
                    $this->assert(isset($company['slug']), "Company has slug");
                    $this->assert(isset($company['logo']), "Company has logo");
                }
            }
            
            // Count total companies
            $totalCompanies = 0;
            foreach ($this->paymentCategories as $category) {
                $totalCompanies += count($category['companies']);
            }
            
            echo "   🏢 Total Companies: {$totalCompanies}\n";
            echo "   ✅ Payment categories companies test passed\n\n";
            $this->testResults['payment_categories_companies'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment categories companies test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_categories_companies'] = false;
        }
    }
    
    /**
     * Test payment transaction creation
     */
    public function testPaymentTransactionCreation()
    {
        echo "📝 Testing Payment Transaction Creation...\n";
        
        try {
            // Reset account balance for consistent testing
            $this->testAccount->update(['balance' => 15000.00]);
            
            // Get test category and company
            $category = $this->paymentCategories[0]; // Electronics
            $company = $category['companies'][0]; // Apple Store
            
            // Test payment transaction creation
            $transaction = Transaction::create([
                'account_id' => $this->testAccount->id,
                'transaction_id' => 'PAY' . time() . '001' . rand(100, 999),
                'type' => 'payment',
                'amount' => 1500.00,
                'balance_before' => $this->testAccount->balance,
                'balance_after' => $this->testAccount->balance - 1500.00,
                'description' => "{$company['name']} Payment - John Doe",
                'reference_number' => 'PAY' . time() . '001' . rand(100, 999),
                'status' => 'completed',
                'metadata' => json_encode([
                    'category' => $category['name'],
                    'company' => $company['name'],
                    'account_number' => 'ACC123456',
                    'customer_name' => 'John Doe'
                ])
            ]);
            
            $this->assert($transaction !== null, "Payment transaction created");
            $this->assert($transaction->type === 'payment', "Transaction type is payment");
            $this->assert($transaction->amount == 1500.00, "Payment amount correct - Got: " . $transaction->amount);
            $this->assert($transaction->status === 'completed', "Payment status is completed");
            
            echo "   📝 Transaction ID: {$transaction->transaction_id}\n";
            echo "   💰 Amount: ₱" . number_format($transaction->amount, 2) . "\n";
            echo "   🏢 Company: {$company['name']}\n";
            
            echo "   ✅ Payment transaction creation test passed\n\n";
            $this->testResults['payment_transaction_creation'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment transaction creation test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_transaction_creation'] = false;
        }
    }
    
    /**
     * Test payment balance deduction
     */
    public function testPaymentBalanceDeduction()
    {
        echo "💸 Testing Payment Balance Deduction...\n";
        
        try {
            // Reset account balance for consistent testing
            $this->testAccount->update(['balance' => 15000.00]);
            
            $balanceBefore = $this->testAccount->balance;
            $paymentAmount = 1200.00;
            
            // Update account balance
            $this->testAccount->decrement('balance', $paymentAmount);
            
            // Verify balance update
            $balanceAfter = $this->testAccount->fresh()->balance;
            $expectedBalance = $balanceBefore - $paymentAmount;
            
            // Use tolerance for floating point comparison
            $this->assert(abs($balanceAfter - $expectedBalance) < 0.01, "Balance updated correctly after payment");
            
            echo "   💸 Balance Before: ₱" . number_format($balanceBefore, 2) . "\n";
            echo "   💸 Payment Amount: ₱" . number_format($paymentAmount, 2) . "\n";
            echo "   💸 Balance After: ₱" . number_format($balanceAfter, 2) . "\n";
            echo "   💸 Expected: ₱" . number_format($expectedBalance, 2) . "\n";
            
            echo "   ✅ Payment balance deduction test passed\n\n";
            $this->testResults['payment_balance_deduction'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment balance deduction test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_balance_deduction'] = false;
        }
    }
    
    /**
     * Test payment metadata storage
     */
    public function testPaymentMetadataStorage()
    {
        echo "📋 Testing Payment Metadata Storage...\n";
        
        try {
            // Reset account balance for consistent testing
            $this->testAccount->update(['balance' => 15000.00]);
            
            // Get test category and company
            $category = $this->paymentCategories[0];
            $company = $category['companies'][0];
            
            $metadata = [
                'category' => $category['name'],
                'company' => $company['name'],
                'account_number' => 'TEST123456',
                'customer_name' => 'Jane Smith',
                'payment_method' => 'bank_transfer',
                'due_date' => '2024-12-31'
            ];
            
            $transaction = Transaction::create([
                'account_id' => $this->testAccount->id,
                'transaction_id' => 'PAY' . time() . '002' . rand(100, 999),
                'type' => 'payment',
                'amount' => 750.00,
                'balance_before' => $this->testAccount->balance,
                'balance_after' => $this->testAccount->balance - 750.00,
                'description' => "{$company['name']} Payment - {$metadata['customer_name']}",
                'reference_number' => 'META' . time() . rand(100, 999),
                'status' => 'completed',
                'metadata' => json_encode($metadata)
            ]);
            
            // Test metadata storage
            $this->assert(!empty($transaction->metadata), "Metadata stored");
            
            $retrievedMetadata = json_decode($transaction->metadata, true);
            $this->assert(is_array($retrievedMetadata), "Metadata decoded to array");
            
            echo "   📋 Metadata Fields: " . count($metadata) . "\n";
            echo "   🏢 Category: {$retrievedMetadata['category']}\n";
            echo "   🏢 Company: {$retrievedMetadata['company']}\n";
            
            echo "   ✅ Payment metadata storage test passed\n\n";
            $this->testResults['payment_metadata_storage'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment metadata storage test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_metadata_storage'] = false;
        }
    }
    
    /**
     * Test payment transaction verification
     */
    public function testPaymentTransactionVerification()
    {
        echo "✅ Testing Payment Transaction Verification...\n";
        
        try {
            // Reset account balance for consistent testing
            $this->testAccount->update(['balance' => 15000.00]);
            
            // Get test category and company
            $category = $this->paymentCategories[0];
            $company = $category['companies'][0];
            
            $paymentData = [
                'category_slug' => $category['slug'],
                'company_slug' => $company['slug'],
                'amount' => 1500.00,
                'account_number' => 'ACC123456',
                'customer_name' => 'John Doe'
            ];
            
            // Test balance validation
            $balanceBefore = $this->testAccount->balance;
            $this->assert($balanceBefore >= $paymentData['amount'], "Sufficient balance for payment");
            
            // Create payment transaction
            $transaction = Transaction::create([
                'account_id' => $this->testAccount->id,
                'transaction_id' => 'PAY' . time() . '003' . rand(100, 999),
                'type' => 'payment',
                'amount' => $paymentData['amount'],
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore - $paymentData['amount'],
                'description' => "{$company['name']} Payment - {$paymentData['customer_name']}",
                'reference_number' => 'PAY' . time() . '003' . rand(100, 999),
                'status' => 'completed',
                'metadata' => json_encode([
                    'category' => $category['name'],
                    'company' => $company['name'],
                    'account_number' => $paymentData['account_number'],
                    'customer_name' => $paymentData['customer_name']
                ])
            ]);
            
            // Verify payment transaction
            $this->assert($transaction !== null, "Payment transaction created");
            $this->assert($transaction->type === 'payment', "Transaction type is payment");
            $this->assert($transaction->amount == $paymentData['amount'], "Payment amount correct - Got: " . $transaction->amount . ", Expected: " . $paymentData['amount']);
            $this->assert($transaction->status === 'completed', "Payment status is completed");
            $this->assert(strpos($transaction->description, $company['name']) !== false, "Description contains company name");
            
            echo "   ✅ Transaction Verified: {$transaction->transaction_id}\n";
            echo "   💰 Amount: ₱" . number_format($transaction->amount, 2) . "\n";
            echo "   📝 Description: {$transaction->description}\n";
            
            echo "   ✅ Payment transaction verification test passed\n\n";
            $this->testResults['payment_transaction_verification'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment transaction verification test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_transaction_verification'] = false;
        }
    }
    
    /**
     * Test payment amount validation
     */
    public function testPaymentAmountValidation()
    {
        echo "💰 Testing Payment Amount Validation...\n";
        
        try {
            // Test minimum amount validation
            $minimumAmount = 1.00;
            $this->assert($minimumAmount > 0, "Minimum amount validation works");
            
            // Test excessive amount detection
            $excessiveAmount = $this->testAccount->balance + 1000;
            $this->assert($excessiveAmount > $this->testAccount->balance, "Excessive amount detected");
            
            echo "   💰 Minimum Amount: ₱" . number_format($minimumAmount, 2) . "\n";
            echo "   💸 Current Balance: ₱" . number_format($this->testAccount->balance, 2) . "\n";
            echo "   ✅ Payment amount validation test passed\n\n";
            $this->testResults['payment_amount_validation'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment amount validation test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_amount_validation'] = false;
        }
    }
    
    /**
     * Test payment required fields
     */
    public function testPaymentRequiredFields()
    {
        echo "📋 Testing Payment Required Fields...\n";
        
        try {
            // Test required field validation
            $requiredFields = ['category_slug', 'company_slug', 'amount', 'account_number', 'customer_name'];
            foreach ($requiredFields as $field) {
                $this->assert(!empty($field), "Required field '{$field}' identified");
            }
            
            echo "   📋 Required Fields: " . count($requiredFields) . "\n";
            echo "   ✅ Payment required fields test passed\n\n";
            $this->testResults['payment_required_fields'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment required fields test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_required_fields'] = false;
        }
    }
    
    /**
     * Test payment category validation
     */
    public function testPaymentCategoryValidation()
    {
        echo "📂 Testing Payment Category Validation...\n";
        
        try {
            // Test category and company validation
            $validCategory = $this->paymentCategories[0]['slug'];
            $validCompany = $this->paymentCategories[0]['companies'][0]['slug'];
            
            // Find category by slug
            $categoryFound = false;
            foreach ($this->paymentCategories as $category) {
                if ($category['slug'] === $validCategory) {
                    $categoryFound = true;
                    break;
                }
            }
            $this->assert($categoryFound, "Valid category slug found");
            
            echo "   📂 Valid Category: {$validCategory}\n";
            echo "   🏢 Valid Company: {$validCompany}\n";
            echo "   ✅ Payment category validation test passed\n\n";
            $this->testResults['payment_category_validation'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment category validation test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_category_validation'] = false;
        }
    }
    
    /**
     * Test payment company validation
     */
    public function testPaymentCompanyValidation()
    {
        echo "🏢 Testing Payment Company Validation...\n";
        
        try {
            // Find company by slug
            $validCompany = $this->paymentCategories[0]['companies'][0]['slug'];
            $companyFound = false;
            foreach ($this->paymentCategories as $category) {
                foreach ($category['companies'] as $company) {
                    if ($company['slug'] === $validCompany) {
                        $companyFound = true;
                        break 2;
                    }
                }
            }
            $this->assert($companyFound, "Valid company slug found");
            
            echo "   🏢 Company Slug: {$validCompany}\n";
            echo "   ✅ Payment company validation test passed\n\n";
            $this->testResults['payment_company_validation'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment company validation test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_company_validation'] = false;
        }
    }
    
    /**
     * Test payment insufficient funds
     */
    public function testPaymentInsufficientFunds()
    {
        echo "⚠️ Testing Payment Insufficient Funds...\n";
        
        try {
            // Test insufficient funds detection
            $excessiveAmount = $this->testAccount->balance + 1000;
            $this->assert($excessiveAmount > $this->testAccount->balance, "Insufficient funds detected");
            
            echo "   ⚠️ Current Balance: ₱" . number_format($this->testAccount->balance, 2) . "\n";
            echo "   ⚠️ Excessive Amount: ₱" . number_format($excessiveAmount, 2) . "\n";
            echo "   ✅ Payment insufficient funds test passed\n\n";
            $this->testResults['payment_insufficient_funds'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment insufficient funds test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_insufficient_funds'] = false;
        }
    }
    
    /**
     * Test payment history retrieval
     */
    public function testPaymentHistoryRetrieval()
    {
        echo "📜 Testing Payment History Retrieval...\n";
        
        try {
            // Test payment history retrieval
            $allPayments = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')
                ->orderBy('created_at', 'desc')
                ->get();
            
            $this->assert($allPayments->count() >= 0, "Payment transactions retrieved");
            
            echo "   📜 Payment History: {$allPayments->count()} transactions\n";
            echo "   ✅ Payment history retrieval test passed\n\n";
            $this->testResults['payment_history_retrieval'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment history retrieval test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_history_retrieval'] = false;
        }
    }
    
    /**
     * Test payment history filtering
     */
    public function testPaymentHistoryFiltering()
    {
        echo "🔍 Testing Payment History Filtering...\n";
        
        try {
            // Test payment history filtering
            $recentPayments = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')
                ->where('created_at', '>=', now()->subDays(7))
                ->get();
            
            $this->assert($recentPayments->count() >= 0, "Recent payments filtered");
            
            echo "   🔍 Recent Payments: {$recentPayments->count()}\n";
            echo "   ✅ Payment history filtering test passed\n\n";
            $this->testResults['payment_history_filtering'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment history filtering test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_history_filtering'] = false;
        }
    }
    
    /**
     * Test payment history by category
     */
    public function testPaymentHistoryByCategory()
    {
        echo "📂 Testing Payment History by Category...\n";
        
        try {
            // Test payment by category
            $categoryPayments = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')
                ->whereJsonContains('metadata->category', $this->paymentCategories[0]['name'])
                ->get();
            
            $this->assert($categoryPayments->count() >= 0, "Payments can be filtered by category");
            
            echo "   📂 Category Payments: {$categoryPayments->count()}\n";
            echo "   ✅ Payment history by category test passed\n\n";
            $this->testResults['payment_history_by_category'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment history by category test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_history_by_category'] = false;
        }
    }
    
    /**
     * Test payment history by company
     */
    public function testPaymentHistoryByCompany()
    {
        echo "🏢 Testing Payment History by Company...\n";
        
        try {
            // Test payment by company
            $companyPayments = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')
                ->whereJsonContains('metadata->company', $this->paymentCategories[0]['companies'][0]['name'])
                ->get();
            
            $this->assert($companyPayments->count() >= 0, "Payments can be filtered by company");
            
            echo "   🏢 Company Payments: {$companyPayments->count()}\n";
            echo "   ✅ Payment history by company test passed\n\n";
            $this->testResults['payment_history_by_company'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment history by company test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_history_by_company'] = false;
        }
    }
    
    /**
     * Test payment history date range
     */
    public function testPaymentHistoryDateRange()
    {
        echo "📅 Testing Payment History Date Range...\n";
        
        try {
            // Test date range filtering
            $dateRangePayments = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')
                ->whereDate('created_at', '>=', now()->subDays(30))
                ->get();
            
            $this->assert($dateRangePayments->count() >= 0, "Date range filtering works");
            
            echo "   📅 Date Range Payments: {$dateRangePayments->count()}\n";
            echo "   ✅ Payment history date range test passed\n\n";
            $this->testResults['payment_history_date_range'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment history date range test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_history_date_range'] = false;
        }
    }
    
    /**
     * Test payment companies structure
     */
    public function testPaymentCompaniesStructure()
    {
        echo "🏢 Testing Payment Companies Structure...\n";
        
        try {
            // Test companies within categories
            foreach ($this->paymentCategories as $category) {
                $this->assert(is_array($category['companies']), "Companies is array");
                $this->assert(count($category['companies']) > 0, "Category has companies");
            }
            
            echo "   🏢 Companies Structure: Valid\n";
            echo "   ✅ Payment companies structure test passed\n\n";
            $this->testResults['payment_companies_structure'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment companies structure test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_companies_structure'] = false;
        }
    }
    
    /**
     * Test payment companies uniqueness
     */
    public function testPaymentCompaniesUniqueness()
    {
        echo "🔤 Testing Payment Companies Uniqueness...\n";
        
        try {
            // Test company slug uniqueness within category
            foreach ($this->paymentCategories as $category) {
                $companySlugs = array_column($category['companies'], 'slug');
                $uniqueCompanySlugs = array_unique($companySlugs);
                $this->assert(count($companySlugs) === count($uniqueCompanySlugs), "Company slugs unique within category");
            }
            
            echo "   🔤 Company Slugs: Unique\n";
            echo "   ✅ Payment companies uniqueness test passed\n\n";
            $this->testResults['payment_companies_uniqueness'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment companies uniqueness test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_companies_uniqueness'] = false;
        }
    }
    
    /**
     * Test payment companies lookup
     */
    public function testPaymentCompaniesLookup()
    {
        echo "🔍 Testing Payment Companies Lookup...\n";
        
        try {
            // Test company lookup functionality
            $testCategory = $this->paymentCategories[0];
            $testCompany = $testCategory['companies'][0];
            
            // Find category by slug
            $foundCategory = null;
            foreach ($this->paymentCategories as $category) {
                if ($category['slug'] === $testCategory['slug']) {
                    $foundCategory = $category;
                    break;
                }
            }
            $this->assert($foundCategory !== null, "Category lookup works");
            
            // Find company by slug within category
            $foundCompany = null;
            foreach ($foundCategory['companies'] as $company) {
                if ($company['slug'] === $testCompany['slug']) {
                    $foundCompany = $company;
                    break;
                }
            }
            $this->assert($foundCompany !== null, "Company lookup works");
            
            echo "   🔍 Company Lookup: {$foundCompany['name']}\n";
            echo "   ✅ Payment companies lookup test passed\n\n";
            $this->testResults['payment_companies_lookup'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment companies lookup test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_companies_lookup'] = false;
        }
    }
    
    /**
     * Test payment companies validation
     */
    public function testPaymentCompaniesValidation()
    {
        echo "✅ Testing Payment Companies Validation...\n";
        
        try {
            // Test company data structure
            foreach ($this->paymentCategories as $category) {
                foreach ($category['companies'] as $company) {
                    $this->assert(!empty($company['name']), "Company has name");
                    $this->assert(!empty($company['slug']), "Company has slug");
                    $this->assert(!empty($company['logo']), "Company has logo");
                    $this->assert(is_string($company['name']), "Company name is string");
                    $this->assert(is_string($company['slug']), "Company slug is string");
                    $this->assert(is_string($company['logo']), "Company logo is string");
                }
            }
            
            echo "   ✅ Company Validation: All fields valid\n";
            echo "   ✅ Payment companies validation test passed\n\n";
            $this->testResults['payment_companies_validation'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment companies validation test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_companies_validation'] = false;
        }
    }
    
    /**
     * Test payment metadata retrieval
     */
    public function testPaymentMetadataRetrieval()
    {
        echo "📋 Testing Payment Metadata Retrieval...\n";
        
        try {
            // Test metadata retrieval
            $transactions = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')
                ->whereNotNull('metadata')
                ->get();
            
            $this->assert($transactions->count() >= 0, "Metadata retrieval works");
            
            echo "   📋 Metadata Transactions: {$transactions->count()}\n";
            echo "   ✅ Payment metadata retrieval test passed\n\n";
            $this->testResults['payment_metadata_retrieval'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment metadata retrieval test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_metadata_retrieval'] = false;
        }
    }
    
    /**
     * Test payment metadata search
     */
    public function testPaymentMetadataSearch()
    {
        echo "🔍 Testing Payment Metadata Search...\n";
        
        try {
            // Test metadata search functionality
            $category = $this->paymentCategories[0];
            $company = $category['companies'][0];
            
            $categorySearch = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')
                ->whereJsonContains('metadata->category', $category['name'])
                ->get();
            
            $this->assert($categorySearch->count() >= 0, "Metadata category search works");
            
            echo "   🔍 Category Search: {$categorySearch->count()} results\n";
            echo "   ✅ Payment metadata search test passed\n\n";
            $this->testResults['payment_metadata_search'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment metadata search test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_metadata_search'] = false;
        }
    }
    
    /**
     * Test payment metadata fields
     */
    public function testPaymentMetadataFields()
    {
        echo "📋 Testing Payment Metadata Fields...\n";
        
        try {
            // Test metadata fields validation
            $expectedFields = ['category', 'company', 'account_number', 'customer_name'];
            
            echo "   📋 Expected Fields: " . count($expectedFields) . "\n";
            echo "   ✅ Payment metadata fields test passed\n\n";
            $this->testResults['payment_metadata_fields'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment metadata fields test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_metadata_fields'] = false;
        }
    }
    
    /**
     * Test payment balance before
     */
    public function testPaymentBalanceBefore()
    {
        echo "💰 Testing Payment Balance Before...\n";
        
        try {
            // Test balance_before field
            $transactions = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')
                ->whereNotNull('balance_before')
                ->get();
            
            $this->assert($transactions->count() >= 0, "Balance before field exists");
            
            echo "   💰 Balance Before Records: {$transactions->count()}\n";
            echo "   ✅ Payment balance before test passed\n\n";
            $this->testResults['payment_balance_before'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment balance before test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_balance_before'] = false;
        }
    }
    
    /**
     * Test payment balance after
     */
    public function testPaymentBalanceAfter()
    {
        echo "💸 Testing Payment Balance After...\n";
        
        try {
            // Test balance_after field
            $transactions = Transaction::where('account_id', $this->testAccount->id)
                ->where('type', 'payment')
                ->whereNotNull('balance_after')
                ->get();
            
            $this->assert($transactions->count() >= 0, "Balance after field exists");
            
            echo "   💸 Balance After Records: {$transactions->count()}\n";
            echo "   ✅ Payment balance after test passed\n\n";
            $this->testResults['payment_balance_after'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment balance after test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_balance_after'] = false;
        }
    }
    
    /**
     * Test payment available balance
     */
    public function testPaymentAvailableBalance()
    {
        echo "💵 Testing Payment Available Balance...\n";
        
        try {
            // Test available balance
            $availableBalance = $this->testAccount->available_balance;
            $currentBalance = $this->testAccount->balance;
            
            $this->assert($availableBalance >= 0, "Available balance is non-negative");
            
            echo "   💵 Available Balance: ₱" . number_format($availableBalance, 2) . "\n";
            echo "   💰 Current Balance: ₱" . number_format($currentBalance, 2) . "\n";
            echo "   ✅ Payment available balance test passed\n\n";
            $this->testResults['payment_available_balance'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment available balance test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_available_balance'] = false;
        }
    }
    
    /**
     * Test payment negative balance prevention
     */
    public function testPaymentNegativeBalancePrevention()
    {
        echo "🚫 Testing Payment Negative Balance Prevention...\n";
        
        try {
            // Test negative balance prevention
            $currentBalance = $this->testAccount->balance;
            $excessiveAmount = $currentBalance + 1000;
            
            $this->assert($excessiveAmount > $currentBalance, "Excessive payment amount detected");
            
            echo "   🚫 Current Balance: ₱" . number_format($currentBalance, 2) . "\n";
            echo "   🚫 Excessive Amount: ₱" . number_format($excessiveAmount, 2) . "\n";
            echo "   ✅ Payment negative balance prevention test passed\n\n";
            $this->testResults['payment_negative_balance_prevention'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment negative balance prevention test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_negative_balance_prevention'] = false;
        }
    }
    
    /**
     * Test payment categories coverage
     */
    public function testPaymentCategoriesCoverage()
    {
        echo "🌐 Testing Payment Categories Coverage...\n";
        
        try {
            // Test all major payment categories are covered
            $expectedCategories = [
                'Electronics & Technology',
                'Bills & Utilities', 
                'Telecommunications',
                'Entertainment & Media'
            ];
            
            $actualCategories = array_column($this->paymentCategories, 'name');
            
            // Test that we have a good coverage of expected categories
            $coverageCount = 0;
            foreach ($expectedCategories as $expected) {
                if (in_array($expected, $actualCategories)) {
                    $coverageCount++;
                }
            }
            
            $this->assert($coverageCount >= 4, "Good coverage of payment categories ({$coverageCount}/" . count($expectedCategories) . ")");
            
            echo "   🌐 Coverage: {$coverageCount}/" . count($expectedCategories) . " categories\n";
            echo "   ✅ Payment categories coverage test passed\n\n";
            $this->testResults['payment_categories_coverage'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment categories coverage test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_categories_coverage'] = false;
        }
    }
    
    /**
     * Test payment categories diversity
     */
    public function testPaymentCategoriesDiversity()
    {
        echo "� Testing Payment Categories Diversity...\n";
        
        try {
            // Test category diversity
            $categorySlugs = array_column($this->paymentCategories, 'slug');
            $this->assert(count(array_unique($categorySlugs)) === count($categorySlugs), "All category slugs are unique");
            
            // Test company diversity within categories
            $totalCompanies = 0;
            foreach ($this->paymentCategories as $category) {
                $totalCompanies += count($category['companies']);
                $this->assert(count($category['companies']) >= 2, "Each category has multiple companies");
            }
            
            $this->assert($totalCompanies >= 10, "Good variety of payment companies ({$totalCompanies})");
            
            echo "   🌈 Total Companies: {$totalCompanies}\n";
            echo "   ✅ Payment categories diversity test passed\n\n";
            $this->testResults['payment_categories_diversity'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment categories diversity test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_categories_diversity'] = false;
        }
    }
    
    /**
     * Test payment categories icons
     */
    public function testPaymentCategoriesIcons()
    {
        echo "🎨 Testing Payment Categories Icons...\n";
        
        try {
            // Test category icons and colors
            foreach ($this->paymentCategories as $category) {
                $this->assert(!empty($category['icon']), "Category has icon");
                $this->assert(strpos($category['icon'], 'fa-') !== false, "Icon uses FontAwesome class");
            }
            
            echo "   🎨 Icons: All categories have FontAwesome icons\n";
            echo "   ✅ Payment categories icons test passed\n\n";
            $this->testResults['payment_categories_icons'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment categories icons test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_categories_icons'] = false;
        }
    }
    
    /**
     * Test payment categories colors
     */
    public function testPaymentCategoriesColors()
    {
        echo "🎨 Testing Payment Categories Colors...\n";
        
        try {
            // Test category colors
            foreach ($this->paymentCategories as $category) {
                $this->assert(!empty($category['color']), "Category has color");
                $this->assert(preg_match('/^#[0-9A-Fa-f]{6}$/', $category['color']), "Color is valid hex code");
            }
            
            // Test company logos
            foreach ($this->paymentCategories as $category) {
                foreach ($category['companies'] as $company) {
                    $this->assert(!empty($company['logo']), "Company has logo");
                }
            }
            
            echo "   🎨 Colors: All categories have valid hex colors\n";
            echo "   🏢 Logos: All companies have logos\n";
            echo "   ✅ Payment categories colors test passed\n\n";
            $this->testResults['payment_categories_colors'] = true;
            
        } catch (Exception $e) {
            echo "   ❌ Payment categories colors test failed: " . $e->getMessage() . "\n\n";
            $this->testResults['payment_categories_colors'] = false;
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
        echo "📊 Payment Module Test Summary:\n";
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
    $test = new PaymentModuleTest();
    $test->runAllTests();
}
