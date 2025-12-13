<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportsController;

Route::get('/', function () {
    return view('welcome');
});

// Authentication Routes
Route::get('/signin', [AuthController::class, 'showSignin'])->name('signin');
Route::get('/login', [AuthController::class, 'showSignin'])->name('login'); // Laravel default login route alias
Route::post('/signin', [AuthController::class, 'signin'])->name('signin.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Registration Success Page
Route::get('/registration-success', function () {
    return view('auth.registration-success');
})->name('registration.success');

// Registration Verification Route
Route::get('/verify-registration/{token}', [AuthController::class, 'verifyRegistration'])
    ->name('registration.verify');

// Registration Status Check (different from Laravel's email verification)
Route::get('/registration-status', [AuthController::class, 'verificationNotice'])
    ->name('registration.status');

// Test and admin routes for development
Route::get('/test-registration', function () {
    return view('test-registration');
})->name('test.registration');

Route::get('/simple-test', function () {
    return view('simple-test');
})->name('simple.test');

Route::get('/status', function () {
    $totalPending = \App\Models\PendingRegistration::count();
    $totalUsers = \App\Models\User::count();
    $todayRegistrations = \App\Models\PendingRegistration::whereDate('created_at', today())->count();
    $expiredPending = \App\Models\PendingRegistration::where('expires_at', '<', now())->count();
    
    $recentPending = \App\Models\PendingRegistration::orderBy('created_at', 'desc')->take(5)->get();
    $recentUsers = \App\Models\User::with('account')->orderBy('created_at', 'desc')->take(5)->get();
    
    return view('status', compact('totalPending', 'totalUsers', 'todayRegistrations', 'expiredPending', 'recentPending', 'recentUsers'));
})->name('status');

// Admin Routes - Protected with admin middleware
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [\App\Http\Controllers\AdminController::class, 'dashboard'])->name('dashboard');
    
    // User Management
    Route::get('/users', [\App\Http\Controllers\AdminController::class, 'users'])->name('users');
    Route::get('/users/{user}', [\App\Http\Controllers\AdminController::class, 'showUser'])->name('users.show');
    Route::patch('/users/{user}/status', [\App\Http\Controllers\AdminController::class, 'updateUserStatus'])->name('users.status');
    Route::patch('/users/{user}/admin', [\App\Http\Controllers\AdminController::class, 'toggleAdmin'])->name('users.admin');
    
    // Account Management
    Route::get('/accounts/export', [\App\Http\Controllers\AdminController::class, 'exportAccounts'])->name('accounts.export');
    Route::get('/accounts', [\App\Http\Controllers\AdminController::class, 'accounts'])->name('accounts');
    Route::get('/accounts/{account}', [\App\Http\Controllers\AdminController::class, 'showAccount'])->name('accounts.show');
    Route::patch('/accounts/{account}/status', [\App\Http\Controllers\AdminController::class, 'updateAccountStatus'])->name('accounts.status');
    Route::post('/accounts/{account}/freeze', [\App\Http\Controllers\AdminController::class, 'freezeAccount'])->name('accounts.freeze');
    Route::post('/accounts/{account}/unfreeze', [\App\Http\Controllers\AdminController::class, 'unfreezeAccount'])->name('accounts.unfreeze');
    
    // Transaction Management
    Route::get('/transactions/export', [\App\Http\Controllers\AdminController::class, 'exportTransactions'])->name('transactions.export');
    Route::get('/transactions', [\App\Http\Controllers\AdminController::class, 'transactions'])->name('transactions');
    Route::get('/transactions/{transaction}', [\App\Http\Controllers\AdminController::class, 'showTransaction'])->name('transactions.show');
    Route::post('/transactions/{transaction}/approve', [\App\Http\Controllers\AdminController::class, 'approveTransaction'])->name('transactions.approve');
    Route::post('/transactions/{transaction}/reject', [\App\Http\Controllers\AdminController::class, 'rejectTransaction'])->name('transactions.reject');
    
    // Reports & Analytics
    Route::get('/reports', [\App\Http\Controllers\AdminController::class, 'reports'])->name('reports');
    
    // Data Export
    Route::get('/export', [\App\Http\Controllers\AdminController::class, 'export'])->name('export');
    
    // Pending Registrations Management
    Route::get('/pending-registrations', [\App\Http\Controllers\AdminController::class, 'pendingRegistrations'])->name('pending.registrations');
    Route::post('/pending-registrations/{id}/approve', [\App\Http\Controllers\AdminController::class, 'approvePendingRegistration'])->name('pending.registrations.approve');
    Route::delete('/pending-registrations/{id}/reject', [\App\Http\Controllers\AdminController::class, 'rejectPendingRegistration'])->name('pending.registrations.reject');
});

// Additional testing routes
Route::get('/test-accounts', function () {
    return view('test-accounts');
})->name('test.accounts');

Route::get('/test-direct-account', function () {
    try {
        // Create a test user directly
        $user = \App\Models\User::create([
            'name' => 'Maria Santos',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria@directtest.com',
            'phone' => '+639171234568',
            'date_of_birth' => '1992-05-15',
            'gender' => 'female',
            'address' => '456 Direct St., Quezon City, Metro Manila',
            'password' => bcrypt('password123'),
            'email_verified_at' => now(),
        ]);

        // Create account with initial deposit
        $account = \App\Models\Account::create([
            'user_id' => $user->id,
            'account_number' => \App\Models\Account::generateAccountNumber(),
            'account_type' => \App\Models\Account::TYPE_SAVINGS,
            'balance' => 0.00,
            'available_balance' => 0.00,
            'status' => \App\Models\Account::STATUS_ACTIVE,
            'branch_code' => '001001'
        ]);

        // Make initial deposit
        $account->deposit(5000.00, 'Account opening deposit', [
            'deposit_type' => 'account_opening',
            'source' => 'direct_test',
            'currency' => 'PHP'
        ]);

        return redirect()->route('test.accounts')->with('success', "Account created successfully! User: {$user->email}, Account: {$account->account_number}, Balance: ₱5,000.00");
    } catch (\Exception $e) {
        return redirect()->route('test.accounts')->with('error', "Account creation failed: " . $e->getMessage());
    }
})->name('test.direct.account');

Route::get('/test-transactions', function () {
    try {
        $account = \App\Models\Account::with('user')->latest()->first();
        
        if (!$account) {
            return redirect()->route('test.accounts')->with('error', 'No accounts found. Create an account first.');
        }

        // Test deposit
        $account->deposit(1500.00, 'Test deposit transaction', [
            'source' => 'test_function',
            'type' => 'test'
        ]);

        // Test withdrawal  
        $account->withdraw(500.00, 'Test withdrawal transaction', [
            'source' => 'test_function',
            'type' => 'test'
        ]);

        $newBalance = $account->fresh()->balance;
        
        return redirect()->route('test.accounts')->with('success', "Transactions completed! Account: {$account->account_number}, New Balance: ₱" . number_format($newBalance, 2));
    } catch (\Exception $e) {
        return redirect()->route('test.accounts')->with('error', "Transaction failed: " . $e->getMessage());
    }
})->name('test.transactions');

Route::get('/test-login', function () {
    $testAccounts = \App\Models\User::with('account')->latest()->take(5)->get();
    return view('test-login', compact('testAccounts'));
})->name('test.login');


// Protected routes - require authentication only
Route::middleware(['auth'])->group(function () {
    // Account Dashboard
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/account/transactions', [\App\Http\Controllers\DashboardController::class, 'transactions'])->name('account.transactions');
    Route::post('/account/send-money', [\App\Http\Controllers\DashboardController::class, 'sendMoney'])->name('account.send-money');
    
    // Account Lookup APIs
    Route::post('/api/account/lookup', [\App\Http\Controllers\DashboardController::class, 'lookupAccount'])->name('api.account.lookup');
    Route::get('/api/accounts/available', [\App\Http\Controllers\DashboardController::class, 'getAvailableAccounts'])->name('api.accounts.available');
    Route::get('/api/recipients/recent', [\App\Http\Controllers\DashboardController::class, 'getRecentRecipients'])->name('api.recipients.recent');
    
    // Transaction Management
    Route::get('/transactions', [\App\Http\Controllers\TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{transaction}', [\App\Http\Controllers\TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/transactions/{transaction}/details', [\App\Http\Controllers\TransactionController::class, 'details'])->name('transactions.details');
    Route::get('/transactions/export/csv', [\App\Http\Controllers\TransactionController::class, 'export'])->name('transactions.export');
    
    // History Management
    Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
    Route::get('/history/{transaction}', [HistoryController::class, 'show'])->name('history.show');
    Route::get('/history/export', [HistoryController::class, 'export'])->name('history.export');
    Route::get('/history/analytics', [HistoryController::class, 'analytics'])->name('history.analytics');
    
    // Payment Processing
    Route::get('/payment', [PaymentController::class, 'index'])->name('payment.index');
    Route::get('/payment/category/{category}', [PaymentController::class, 'category'])->name('payment.category');
    Route::get('/payment/company/{company}', [PaymentController::class, 'company'])->name('payment.company');
    Route::post('/payment/process', [PaymentController::class, 'processPayment'])->name('payment.process');
    
    // Reports & Analytics
    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::get('/reports/account-statement', [ReportsController::class, 'accountStatement'])->name('reports.account-statement');
    Route::get('/reports/financial-analysis', [ReportsController::class, 'financialAnalysis'])->name('reports.financial-analysis');
    
    // Legacy routes for existing features
    Route::get('/transaction', [AccountController::class, 'transactions']);
    Route::get('/withdrawal', function () {
        return view('withdrawal');
    });
});


// Test Runner Routes
Route::prefix('test-runner')->group(function () {
    Route::get('/', [\App\Http\Controllers\TestRunnerController::class, 'index'])->name('test-runner.index');
    Route::post('/run', [\App\Http\Controllers\TestRunnerController::class, 'runTest'])->name('test-runner.run');
    Route::post('/run-all', [\App\Http\Controllers\TestRunnerController::class, 'runAllTests'])->name('test-runner.run-all');
});


