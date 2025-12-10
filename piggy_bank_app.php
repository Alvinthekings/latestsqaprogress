<?php
// Security headers for InfinityFree
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');

// Start session with secure settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
session_start();

// Database configuration for InfinityFree hosting
// IMPORTANT: Update these with your actual InfinityFree database credentials
$host = 'sql200.infinityfree.com'; // Your InfinityFree MySQL hostname (e.g., sql200.infinityfree.com)
$dbname = 'if0_37849174_piggy_bank'; // Your database name (format: if0_XXXXXXXX_dbname)
$username = 'if0_37849174'; // Your InfinityFree username
$password = 'YourDatabasePassword'; // Your database password

// For local development, uncomment these:
// $host = '127.0.0.1';
// $dbname = 'piggy_bank';
// $username = 'root';
// $password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ]);
} catch(PDOException $e) {
    // Don't show detailed error messages in production
    error_log("Database connection failed: " . $e->getMessage());
    die("<h1>Service Temporarily Unavailable</h1><p>Please try again later.</p>");
}

// Initialize database tables if they don't exist
function initializeTables($pdo) {
    $tables = array(
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            first_name VARCHAR(255) NOT NULL,
            last_name VARCHAR(255) NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            username VARCHAR(100) UNIQUE,
            password VARCHAR(255) NOT NULL,
            phone VARCHAR(20),
            date_of_birth DATE,
            gender ENUM('male', 'female', 'other') DEFAULT 'other',
            address TEXT,
            city VARCHAR(100),
            zip_code VARCHAR(10),
            occupation VARCHAR(100),
            monthly_income DECIMAL(15,2) DEFAULT 0,
            initial_deposit DECIMAL(15,2) DEFAULT 0,
            is_admin BOOLEAN DEFAULT FALSE,
            admin_since TIMESTAMP NULL,
            admin_role VARCHAR(50) DEFAULT 'user',
            last_login_at TIMESTAMP NULL,
            status ENUM('active', 'inactive', 'suspended', 'banned') DEFAULT 'active',
            email_verified_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",
        
        "CREATE TABLE IF NOT EXISTS accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            account_number VARCHAR(12) UNIQUE NOT NULL,
            account_type ENUM('savings', 'checking', 'credit') DEFAULT 'savings',
            balance DECIMAL(15,2) DEFAULT 0.00,
            available_balance DECIMAL(15,2) DEFAULT 0.00,
            status ENUM('active', 'inactive', 'frozen', 'closed') DEFAULT 'active',
            branch_code VARCHAR(6) DEFAULT '001001',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )",
        
        "CREATE TABLE IF NOT EXISTS transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            account_id INT NOT NULL,
            transaction_id VARCHAR(20) UNIQUE NOT NULL,
            type ENUM('deposit', 'withdrawal', 'transfer', 'payment', 'initial_deposit', 'fee', 'interest') NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            balance_before DECIMAL(15,2) NOT NULL,
            balance_after DECIMAL(15,2) NOT NULL,
            description TEXT NOT NULL,
            reference_number VARCHAR(20),
            status ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'completed',
            metadata JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
        )"
    );
    
    foreach ($tables as $sql) {
        try {
            $pdo->exec($sql);
        } catch(PDOException $e) {
            // Table might already exist
        }
    }
}

// Helper functions
function generateAccountNumber($pdo) {
    do {
        $accountNumber = 'PIGGY' . str_pad(mt_rand(100000, 999999), 6, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM accounts WHERE account_number = ?");
        $stmt->execute([$accountNumber]);
    } while ($stmt->fetchColumn() > 0);
    
    return $accountNumber;
}

function generateTransactionId($pdo) {
    do {
        $transactionId = 'TXN' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE transaction_id = ?");
        $stmt->execute([$transactionId]);
    } while ($stmt->fetchColumn() > 0);
    
    return $transactionId;
}

function formatMoney($amount) {
    return '₱' . number_format($amount, 2);
}

// Handle form submissions
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'register':
                handleRegistration($pdo);
                break;
            case 'login':
                handleLogin($pdo);
                break;
            case 'deposit':
                handleDeposit($pdo);
                break;
            case 'withdraw':
                handleWithdrawal($pdo);
                break;
            case 'transfer':
                handleTransfer($pdo);
                break;
            case 'logout':
                session_destroy();
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
        }
    }
}

function handleRegistration($pdo) {
    $errors = [];
    
    // Validate input
    if (empty($_POST['first_name']) || empty($_POST['last_name']) || empty($_POST['email']) || empty($_POST['password'])) {
        $errors[] = "All required fields must be filled.";
    }
    
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    
    if (strlen($_POST['password']) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }
    
    // Check if email exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $stmt->execute([$_POST['email']]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "Email already exists.";
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Create user
            $stmt = $pdo->prepare("INSERT INTO users (name, first_name, last_name, email, password, phone, date_of_birth, gender, address, city, zip_code, occupation, monthly_income, initial_deposit, email_verified_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            
            $name = $_POST['first_name'] . ' ' . $_POST['last_name'];
            $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $initialDeposit = floatval($_POST['initial_deposit'] ?? 0);
            
            $stmt->execute([
                $name,
                $_POST['first_name'],
                $_POST['last_name'],
                $_POST['email'],
                $hashedPassword,
                $_POST['phone'] ?? '',
                $_POST['date_of_birth'] ?? '1990-01-01',
                $_POST['gender'] ?? 'other',
                $_POST['address'] ?? '',
                $_POST['city'] ?? '',
                $_POST['zip_code'] ?? '',
                $_POST['occupation'] ?? '',
                floatval($_POST['monthly_income'] ?? 0),
                $initialDeposit
            ]);
            
            $userId = $pdo->lastInsertId();
            
            // Create account
            $accountNumber = generateAccountNumber($pdo);
            $stmt = $pdo->prepare("INSERT INTO accounts (user_id, account_number, account_type, balance, available_balance, status, branch_code) VALUES (?, ?, 'savings', ?, ?, 'active', '001001')");
            $stmt->execute([$userId, $accountNumber, $initialDeposit, $initialDeposit]);
            
            $accountId = $pdo->lastInsertId();
            
            // Create initial deposit transaction if amount > 0
            if ($initialDeposit > 0) {
                $transactionId = generateTransactionId($pdo);
                $stmt = $pdo->prepare("INSERT INTO transactions (account_id, transaction_id, type, amount, balance_before, balance_after, description, status) VALUES (?, ?, 'initial_deposit', ?, 0, ?, 'Initial Deposit - Account Opening', 'completed')");
                $stmt->execute([$accountId, $transactionId, $initialDeposit, $initialDeposit]);
            }
            
            $pdo->commit();
            
            $_SESSION['success'] = "Account created successfully! Account Number: " . $accountNumber;
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $name;
            $_SESSION['account_number'] = $accountNumber;
            
        } catch(Exception $e) {
            $pdo->rollback();
            $_SESSION['error'] = "Registration failed: " . $e->getMessage();
        }
    } else {
        $_SESSION['errors'] = $errors;
    }
}

function handleLogin($pdo) {
    if (empty($_POST['email']) || empty($_POST['password'])) {
        $_SESSION['error'] = "Email and password are required.";
        return;
    }
    
    $stmt = $pdo->prepare("SELECT u.*, a.account_number, a.balance FROM users u LEFT JOIN accounts a ON u.id = a.user_id WHERE u.email = ? AND u.status = 'active'");
    $stmt->execute([$_POST['email']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($_POST['password'], $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['account_number'] = $user['account_number'];
        $_SESSION['is_admin'] = $user['is_admin'];
        $_SESSION['admin_role'] = $user['admin_role'];
        
        // Update last login (only if column exists)
        try {
            $stmt = $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
        } catch(PDOException $e) {
            // Column might not exist, ignore this error
        }
        
        if ($user['is_admin']) {
            $_SESSION['success'] = "Welcome back, Administrator " . $user['first_name'] . "!";
        } else {
            $_SESSION['success'] = "Welcome back, " . $user['first_name'] . "!";
        }
    } else {
        $_SESSION['error'] = "Invalid email or password.";
    }
}

function handleDeposit($pdo) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Please log in first.";
        return;
    }
    
    $amount = floatval($_POST['amount']);
    if ($amount <= 0) {
        $_SESSION['error'] = "Amount must be greater than 0.";
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Get account
        $stmt = $pdo->prepare("SELECT * FROM accounts WHERE user_id = ? AND status = 'active'");
        $stmt->execute([$_SESSION['user_id']]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$account) {
            throw new Exception("Account not found.");
        }
        
        $balanceBefore = $account['balance'];
        $balanceAfter = $balanceBefore + $amount;
        
        // Update account balance
        $stmt = $pdo->prepare("UPDATE accounts SET balance = ?, available_balance = ? WHERE id = ?");
        $stmt->execute([$balanceAfter, $balanceAfter, $account['id']]);
        
        // Create transaction
        $transactionId = generateTransactionId($pdo);
        $stmt = $pdo->prepare("INSERT INTO transactions (account_id, transaction_id, type, amount, balance_before, balance_after, description, status) VALUES (?, ?, 'deposit', ?, ?, ?, ?, 'completed')");
        $stmt->execute([$account['id'], $transactionId, $amount, $balanceBefore, $balanceAfter, $_POST['description'] ?? 'Cash Deposit']);
        
        $pdo->commit();
        $_SESSION['success'] = "Deposit successful! New balance: " . formatMoney($balanceAfter);
        
    } catch(Exception $e) {
        $pdo->rollback();
        $_SESSION['error'] = "Deposit failed: " . $e->getMessage();
    }
}

function handleWithdrawal($pdo) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Please log in first.";
        return;
    }
    
    $amount = floatval($_POST['amount']);
    if ($amount <= 0) {
        $_SESSION['error'] = "Amount must be greater than 0.";
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Get account
        $stmt = $pdo->prepare("SELECT * FROM accounts WHERE user_id = ? AND status = 'active'");
        $stmt->execute([$_SESSION['user_id']]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$account) {
            throw new Exception("Account not found.");
        }
        
        if ($account['balance'] < $amount) {
            throw new Exception("Insufficient funds.");
        }
        
        $balanceBefore = $account['balance'];
        $balanceAfter = $balanceBefore - $amount;
        
        // Update account balance
        $stmt = $pdo->prepare("UPDATE accounts SET balance = ?, available_balance = ? WHERE id = ?");
        $stmt->execute([$balanceAfter, $balanceAfter, $account['id']]);
        
        // Create transaction
        $transactionId = generateTransactionId($pdo);
        $stmt = $pdo->prepare("INSERT INTO transactions (account_id, transaction_id, type, amount, balance_before, balance_after, description, status) VALUES (?, ?, 'withdrawal', ?, ?, ?, ?, 'completed')");
        $stmt->execute([$account['id'], $transactionId, $amount, $balanceBefore, $balanceAfter, $_POST['description'] ?? 'Cash Withdrawal']);
        
        $pdo->commit();
        $_SESSION['success'] = "Withdrawal successful! New balance: " . formatMoney($balanceAfter);
        
    } catch(Exception $e) {
        $pdo->rollback();
        $_SESSION['error'] = "Withdrawal failed: " . $e->getMessage();
    }
}

function handleTransfer($pdo) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Please log in first.";
        return;
    }
    
    $amount = floatval($_POST['amount']);
    $recipientAccount = $_POST['recipient_account'];
    
    if ($amount <= 0) {
        $_SESSION['error'] = "Amount must be greater than 0.";
        return;
    }
    
    if (empty($recipientAccount)) {
        $_SESSION['error'] = "Recipient account number is required.";
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Get sender account
        $stmt = $pdo->prepare("SELECT * FROM accounts WHERE user_id = ? AND status = 'active'");
        $stmt->execute([$_SESSION['user_id']]);
        $senderAccount = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$senderAccount) {
            throw new Exception("Sender account not found.");
        }
        
        if ($senderAccount['balance'] < $amount) {
            throw new Exception("Insufficient funds.");
        }
        
        // Get recipient account
        $stmt = $pdo->prepare("SELECT a.*, u.name as recipient_name FROM accounts a JOIN users u ON a.user_id = u.id WHERE a.account_number = ? AND a.status = 'active'");
        $stmt->execute([$recipientAccount]);
        $recipientAccountData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$recipientAccountData) {
            throw new Exception("Recipient account not found or inactive.");
        }
        
        if ($senderAccount['account_number'] === $recipientAccount) {
            throw new Exception("Cannot transfer to the same account.");
        }
        
        // Process withdrawal from sender
        $senderBalanceBefore = $senderAccount['balance'];
        $senderBalanceAfter = $senderBalanceBefore - $amount;
        
        $stmt = $pdo->prepare("UPDATE accounts SET balance = ?, available_balance = ? WHERE id = ?");
        $stmt->execute([$senderBalanceAfter, $senderBalanceAfter, $senderAccount['id']]);
        
        // Process deposit to recipient
        $recipientBalanceBefore = $recipientAccountData['balance'];
        $recipientBalanceAfter = $recipientBalanceBefore + $amount;
        
        $stmt = $pdo->prepare("UPDATE accounts SET balance = ?, available_balance = ? WHERE id = ?");
        $stmt->execute([$recipientBalanceAfter, $recipientBalanceAfter, $recipientAccountData['id']]);
        
        // Create sender transaction
        $transactionId1 = generateTransactionId($pdo);
        $description = $_POST['description'] ?? 'Transfer';
        $stmt = $pdo->prepare("INSERT INTO transactions (account_id, transaction_id, type, amount, balance_before, balance_after, description, status) VALUES (?, ?, 'transfer', ?, ?, ?, ?, 'completed')");
        $stmt->execute([$senderAccount['id'], $transactionId1, $amount, $senderBalanceBefore, $senderBalanceAfter, "Transfer to {$recipientAccount}: {$description}"]);
        
        // Create recipient transaction
        $transactionId2 = generateTransactionId($pdo);
        $stmt = $pdo->prepare("INSERT INTO transactions (account_id, transaction_id, type, amount, balance_before, balance_after, description, status) VALUES (?, ?, 'deposit', ?, ?, ?, ?, 'completed')");
        $stmt->execute([$recipientAccountData['id'], $transactionId2, $amount, $recipientBalanceBefore, $recipientBalanceAfter, "Transfer from {$senderAccount['account_number']}: {$description}"]);
        
        $pdo->commit();
        $_SESSION['success'] = "Transfer successful! Sent " . formatMoney($amount) . " to {$recipientAccountData['recipient_name']}. New balance: " . formatMoney($senderBalanceAfter);
        
    } catch(Exception $e) {
        $pdo->rollback();
        $_SESSION['error'] = "Transfer failed: " . $e->getMessage();
    }
}

// Initialize tables
initializeTables($pdo);

// Create admin user if it doesn't exist
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = 'admin@piggybank.com'");
$stmt->execute();
if ($stmt->fetchColumn() == 0) {
    $stmt = $pdo->prepare("INSERT INTO users (name, first_name, last_name, email, password, is_admin, admin_role, status, email_verified_at) VALUES ('System Administrator', 'System', 'Administrator', 'admin@piggybank.com', ?, 1, 'super_admin', 'active', NOW())");
    $stmt->execute([password_hash('admin123', PASSWORD_DEFAULT)]);
}

// Admin Functions
function getAdminStats($pdo) {
    $stats = [];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users");
    $stmt->execute();
    $stats['total_users'] = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE status = 'active'");
    $stmt->execute();
    $stats['active_users'] = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM accounts");
    $stmt->execute();
    $stats['total_accounts'] = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM accounts WHERE status = 'active'");
    $stmt->execute();
    $stats['active_accounts'] = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(balance), 0) FROM accounts");
    $stmt->execute();
    $stats['total_balance'] = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM transactions");
    $stmt->execute();
    $stats['total_transactions'] = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE DATE(created_at) = CURDATE()");
    $stmt->execute();
    $stats['today_transactions'] = $stmt->fetchColumn();
    
    return $stats;
}

function getAllUsers($pdo, $limit = 20) {
    $limit = (int)$limit; // Ensure it's an integer
    $stmt = $pdo->prepare("SELECT u.*, a.account_number, a.balance FROM users u LEFT JOIN accounts a ON u.id = a.user_id ORDER BY u.created_at DESC LIMIT " . $limit);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllTransactions($pdo, $limit = 50) {
    $limit = (int)$limit; // Ensure it's an integer
    $stmt = $pdo->prepare("SELECT t.*, a.account_number, u.name as user_name FROM transactions t JOIN accounts a ON t.account_id = a.id JOIN users u ON a.user_id = u.id ORDER BY t.created_at DESC LIMIT " . $limit);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get current user data if logged in
$currentUser = null;
$currentAccount = null;
$recentTransactions = [];
$adminStats = null;
$allUsers = [];
$allTransactions = [];

if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT u.*, a.id as account_id, a.account_number, a.balance, a.available_balance FROM users u LEFT JOIN accounts a ON u.id = a.user_id WHERE u.id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // If admin, get admin data
    if ($currentUser && $currentUser['is_admin']) {
        $adminStats = getAdminStats($pdo);
        $allUsers = getAllUsers($pdo);
        $allTransactions = getAllTransactions($pdo);
    }
    
    // Get user transactions if not admin or if admin wants to see their personal account
    if ($currentUser && $currentUser['account_id']) {
        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE account_id = ? ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([$currentUser['account_id']]);
        $recentTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PIGGY Bank - Digital Banking Solution</title>
    <link href="https://fonts.googleapis.com/css2?family=Lalezar&family=Inter:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #FFB6C1 0%, #FF9898 100%);
            min-height: 100vh;
            color: #2d3748;
        }
        
        /* Welcome Page Styles */
        .wrapper {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .top_header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 20px;
            background: #ff9999;
            flex-wrap: wrap;
        }

        .brand_section {
            flex: 1;
            padding-left: 40px;
            min-width: 200px;
        }

        .title {
            font-family: 'Lalezar', Arial, sans-serif;
            font-size: clamp(40px, 8vw, 77px);
            font-weight: normal;
            color: white;
            margin: 0;
            margin-bottom: -30px;
        }

        .subtitle {
            font-family: 'Lalezar', Arial, sans-serif;
            font-size: clamp(18px, 3vw, 25px);
            font-weight: normal;
            color: #FFD3D3;
            margin: 0;
        }

        .nav_section {
            flex: 1;
            text-align: right;
            min-width: 300px;
        }

        .header {
            display: flex;
            align-items: center;
            gap: 30px;
            justify-content: flex-end;
        }

        .header a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .header a:hover {
            color: #FFD3D3;
        }

        .signin_button {
            background: white !important;
            color: #ff9999 !important;
            padding: 6px 20px !important;
            border-radius: 25px !important;
            text-decoration: none !important;
            font-weight: normal !important;
            font-size: clamp(14px, 2vw, 16px) !important;
            display: inline-block !important;
            white-space: nowrap !important;
        }

        .signin_button:hover {
            background: #f0f0f0 !important;
            text-decoration: none !important;
            color: #ff9999 !important;
        }

        .main_content {
            display: flex;
            flex: 1;
            background: #ff9999;
            align-items: center;
            min-height: 500px;
        }

        .content_left {
            flex: 1;
            padding-left: 60px;
            padding-right: 20px;
            display: flex;
            flex-direction: column;
            max-width: 50%;
        }

        .content_right {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            max-width: 50%;
        }

        .description_title {
            font-family: 'Inter', Arial, sans-serif;
            font-size: clamp(18px, 3.5vw, 32px);
            font-weight: 600;
            color: white;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .title_line1, .title_line2 {
            height: 3px;
            background-color: white;
            margin: 0px 0;
            width: 65%;
        }

        .description {
            font-family: 'Inter', Arial, sans-serif;
            font-size: clamp(14px, 2.2vw, 18px);
            color: #FFD3D3;
            margin: 20px 0 30px 0;
            line-height: 1.6;
        }

        .button {
            display: inline-flex;
            align-items: center;
            background: white;
            color: #ff9999;
            padding: 12px 24px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
            width: fit-content;
            gap: 10px;
        }

        .button:hover {
            background: #f0f0f0;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 255, 255, 0.3);
            color: #ff9999;
            text-decoration: none;
        }

        .piggy_image {
            width: 100%;
            max-width: 500px;
            height: auto;
            object-fit: contain;
        }

        /* Dashboard Header */
        .dashboard-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 80px;
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #FF9898 0%, #FF7B7B 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }

        .brand-name {
            font-family: 'Poppins', sans-serif;
            font-size: 24px;
            font-weight: 700;
            color: #2d3748;
        }

        .user-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #FF9898 0%, #FF7B7B 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
        }

        .user-details h3 {
            font-size: 16px;
            font-weight: 600;
            color: #2d3748;
        }

        .user-details p {
            font-size: 14px;
            color: #718096;
        }

        .logout-btn {
            background: #FF9898;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .logout-btn:hover {
            background: #FF7B7B;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 152, 152, 0.3);
            color: white;
            text-decoration: none;
        }
        
        /* Main Content */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 32px 24px;
        }

        .welcome-section {
            margin-bottom: 32px;
        }

        .welcome-title {
            font-size: 28px;
            font-weight: 700;
            color: white;
            margin-bottom: 8px;
        }

        .welcome-subtitle {
            font-size: 16px;
            color: rgba(255, 255, 255, 0.9);
        }

        /* Alert Messages */
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 32px;
        }

        /* Account Card */
        .account-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 32px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .account-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #FF9898 0%, #FF7B7B 100%);
        }

        .account-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 24px;
        }

        .account-info h3 {
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 4px;
        }

        .account-number {
            font-size: 14px;
            color: #718096;
            font-family: 'Courier New', monospace;
        }

        .account-status {
            background: #f0fdf4;
            color: #16a34a;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .balance-section {
            margin-bottom: 24px;
        }

        .balance-label {
            font-size: 14px;
            color: #718096;
            margin-bottom: 8px;
        }

        .balance-amount {
            font-size: 36px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 4px;
        }

        .balance-currency {
            font-size: 14px;
            color: #718096;
        }

        .account-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .action-btn {
            padding: 12px 20px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-send-money {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
        }

        .btn-send-money:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
        }

        .btn-history {
            background: linear-gradient(135deg, #FF9898, #FF7B7B);
            color: white;
        }

        .btn-history:hover {
            background: linear-gradient(135deg, #FF7B7B, #FF5E5E);
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
        }
        /* Stats Card */
        .stats-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 32px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stats-header h3 {
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 24px;
        }

        .stats-grid {
            display: grid;
            gap: 20px;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .stat-item:last-child {
            border-bottom: none;
        }

        .stat-label {
            font-size: 14px;
            color: #718096;
        }

        .stat-value {
            font-size: 16px;
            font-weight: 600;
            color: #2d3748;
        }

        .stat-positive {
            color: #16a34a;
        }

        .stat-negative {
            color: #dc2626;
        }

        /* Transactions Section */
        .transactions-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 32px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .transactions-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .transactions-header h3 {
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
        }

        .transactions-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .transaction-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .transaction-item:last-child {
            border-bottom: none;
        }

        .transaction-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .transaction-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: white;
        }

        .icon-deposit {
            background: #16a34a;
        }

        .icon-withdraw {
            background: #dc2626;
        }

        .icon-transfer {
            background: #3b82f6;
        }

        .transaction-details h4 {
            font-size: 14px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 2px;
        }

        .transaction-details p {
            font-size: 12px;
            color: #718096;
        }

        .transaction-amount {
            text-align: right;
        }

        .amount {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .amount-positive {
            color: #16a34a;
        }

        .amount-negative {
            color: #dc2626;
        }

        /* Modals */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 32px;
            width: 100%;
            max-width: 500px;
            margin: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .modal-title {
            font-size: 20px;
            font-weight: 600;
            color: #2d3748;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 24px;
            color: #718096;
            cursor: pointer;
            padding: 4px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-weight: 500;
            color: #374151;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 16px;
            color: #2d3748;
            transition: all 0.3s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: #FF9898;
            box-shadow: 0 0 0 3px rgba(255, 152, 152, 0.1);
        }

        .form-submit {
            width: 100%;
            padding: 14px;
            background: #FF9898;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .form-submit:hover {
            background: #FF7B7B;
            transform: translateY(-2px);
        }

        /* Auth Forms */
        .auth-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 24px;
        }

        .auth-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .auth-title {
            font-size: 24px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Admin Interface Styles */
        .admin-interface {
            display: flex;
            min-height: 100vh;
            margin-top: -30px;
        }

        .admin-sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 240px;
            height: 100vh;
            background: white;
            color: #374151;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .admin-content {
            margin-left: 240px;
            flex: 1;
            background: linear-gradient(135deg, #fef7f0 0%, #fde8e8 100%);
            min-height: 100vh;
        }

        .admin-section {
            display: none;
        }

        .admin-section.active {
            display: block;
        }

        .sidebar-header {
            padding: 24px;
            border-bottom: 1px solid #f3f4f6;
        }

        .admin-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .admin-brand i {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #ff6b9d, #ff8a9b);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
        }

        .brand-info h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 2px;
            color: #111827;
        }

        .brand-info span {
            font-size: 12px;
            color: #6b7280;
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .nav-item {
            margin-bottom: 6px;
            padding: 0 16px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: #6b7280;
            text-decoration: none;
            transition: all 0.3s;
            border-radius: 12px;
            font-weight: 500;
            background: none;
            border: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
        }

        .nav-link:hover {
            background: linear-gradient(135deg, #fef2f2, #fce7e7);
            color: #ff6b9d;
            transform: translateX(4px);
        }

        .nav-link.active {
            background: linear-gradient(135deg, #ff6b9d, #ff8a9b);
            color: white;
            box-shadow: 0 4px 12px rgba(255, 107, 157, 0.3);
        }

        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 16px;
        }

        .logout-btn {
            margin-top: 20px !important;
        }

        .admin-header {
            padding: 32px 40px 20px;
            background: transparent;
        }

        .header-left h1 {
            font-size: 32px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 4px;
        }

        .header-left .breadcrumb {
            font-size: 16px;
            color: #6b7280;
            margin-top: 4px;
        }

        .content-padding {
            padding: 0 40px 40px;
        }

        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border: 1px solid #f3f4f6;
        }

        .card-header {
            padding: 24px 28px 20px;
            border-bottom: 1px solid #f3f4f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-size: 20px;
            font-weight: 700;
            color: #111827;
        }

        .card-body {
            padding: 28px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }

        .admin-table th,
        .admin-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #f1f5f9;
        }

        .admin-table th {
            font-weight: 600;
            color: #374151;
            background: #f8fafc;
            font-size: 12px;
            text-transform: uppercase;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar-small {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff6b9d, #ff8a9b);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            font-weight: 600;
        }

        .user-name {
            font-weight: 500;
            color: #1e293b;
        }

        .user-username {
            font-size: 12px;
            color: #64748b;
        }

        .text-muted {
            color: #64748b;
            font-size: 12px;
        }

        .date-info div:first-child {
            font-weight: 500;
        }

        .admin-badge {
            background: linear-gradient(135deg, #fef2f2, #fce7e7);
            color: #ff6b9d;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            border: 1px solid #fde2e2;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .admin-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .admin-stat-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .admin-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px -4px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .stat-blue .stat-icon { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
        .stat-green .stat-icon { background: linear-gradient(135deg, #10b981, #047857); }
        .stat-purple .stat-icon { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }
        .stat-orange .stat-icon { background: linear-gradient(135deg, #f59e0b, #d97706); }

        .stat-content h3 {
            font-size: 28px;
            font-weight: 700;
            color: #1f2937;
            margin: 0 0 4px 0;
        }

        .stat-content p {
            font-size: 14px;
            color: #6b7280;
            margin: 0 0 8px 0;
        }

        .stat-change {
            font-size: 12px;
            color: #059669;
            background: #d1fae5;
            padding: 2px 8px;
            border-radius: 8px;
        }

        .admin-tabs {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .admin-tab-nav {
            display: flex;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }

        .admin-tab-btn {
            flex: 1;
            padding: 16px 24px;
            background: none;
            border: none;
            font-size: 14px;
            font-weight: 500;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .admin-tab-btn:hover {
            background: #e2e8f0;
            color: #475569;
        }

        .admin-tab-btn.active {
            background: white;
            color: #e11d48;
            border-bottom: 2px solid #e11d48;
        }

        .admin-tab-content {
            display: none;
            padding: 24px;
        }

        .admin-tab-content.active {
            display: block;
        }

        .admin-section h3 {
            font-size: 20px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 16px;
        }

        .admin-table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }

        .admin-table th {
            background: #f8fafc;
            padding: 12px 16px;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            border-bottom: 1px solid #e2e8f0;
        }

        .admin-table td {
            padding: 16px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 14px;
            color: #374151;
        }

        .admin-table tbody tr:hover {
            background: #f8fafc;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #ec4899, #be185d);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
        }

        .user-name {
            font-weight: 600;
            color: #1f2937;
        }

        .user-role {
            font-size: 12px;
            color: #64748b;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .transaction-type {
            padding: 4px 8px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 500;
        }

        .type-deposit {
            background: #d1fae5;
            color: #065f46;
        }

        .type-withdrawal {
            background: #fee2e2;
            color: #991b1b;
        }

        .type-transfer {
            background: #dbeafe;
            color: #1e40af;
        }

        .amount-cell {
            font-weight: 600;
            font-family: 'Courier New', monospace;
        }

        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .report-card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e2e8f0;
        }

        .report-card h4 {
            font-size: 16px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .report-stats {
            space-y: 8px;
        }

        .report-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .report-item:last-child {
            border-bottom: none;
        }

        .text-green { color: #059669; }
        .text-red { color: #dc2626; }
        .text-blue { color: #2563eb; }
        .text-purple { color: #7c3aed; }

        /* Responsive Design */
        @media (max-width: 768px) {
            .admin-stats-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .admin-stat-card {
                padding: 20px;
            }
            
            .stat-content h3 {
                font-size: 24px;
            }
            
            .admin-tab-nav {
                flex-direction: column;
            }
            
            .admin-tab-btn {
                padding: 12px 16px;
                text-align: left;
            }
            
            .admin-table-container {
                font-size: 12px;
            }
            
            .admin-table th,
            .admin-table td {
                padding: 8px 12px;
            }
            
            .reports-grid {
                grid-template-columns: 1fr;
            }

            .dashboard-grid, .auth-container {
                grid-template-columns: 1fr;
            }
            
            .main-container {
                padding: 20px 16px;
            }
            
            .header-content {
                padding: 0 16px;
                height: 60px;
            }
            
            .brand-name {
                font-size: 20px;
            }
            
            .welcome-title {
                font-size: 24px;
            }
            
            .balance-amount {
                font-size: 28px;
            }

            .top_header {
                flex-direction: column;
                padding: 15px;
            }

            .brand_section {
                padding-left: 20px;
                margin-bottom: 10px;
            }

            .content_left {
                padding-left: 30px;
                max-width: 100%;
            }

            .main_content {
                flex-direction: column;
                padding: 20px 0;
            }

            .content_right {
                max-width: 100%;
                margin-top: 20px;
            }
        }
    </style>
</head>
<body>
    <?php if (isset($_SESSION['user_id']) && $currentUser): ?>
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="header-content">
                <div class="logo-section">
                    <div class="logo-icon">🐷</div>
                    <div class="brand-name">PIGGY Bank</div>
                </div>
                <div class="user-section">
                    <div class="user-info">
                        <div class="user-avatar">
                            <?= strtoupper(substr($currentUser['first_name'], 0, 1)) ?>
                        </div>
                        <div class="user-details">
                            <h3><?= htmlspecialchars($currentUser['first_name']) ?></h3>
                            <p><?= htmlspecialchars($currentUser['email']) ?></p>
                        </div>
                    </div>
                    <form method="post" style="display: inline;">
                        <input type="hidden" name="action" value="logout">
                        <button type="submit" class="logout-btn">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Welcome Header -->
        <div class="wrapper">
            <div class="top_header">
                <div class="brand_section">
                    <div class="title">PIGGY</div>
                    <div class="subtitle">we find pays</div>
                </div>
                <div class="nav_section">
                    <div class="header">
                        <a href="#home">HOME</a>
                        <a href="#services">SERVICES</a>
                        <a href="#about">ABOUT US</a>
                        <a href="#" onclick="showAuthModal('login')" class="signin_button">SIGN IN</a>
                    </div>
                </div>
            </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['user_id']) && $currentUser): ?>
        <!-- Dashboard Content -->
        <div class="main-container">
            <?php if ($currentUser['is_admin']): ?>
            <div class="welcome-section">
                <h1 class="welcome-title">
                    <i class="fas fa-crown" style="color: #e11d48; margin-right: 10px;"></i>
                    Admin Dashboard - Welcome back, <?= htmlspecialchars($currentUser['first_name']) ?>!
                </h1>
                <p class="welcome-subtitle">Manage the entire PIGGY banking system</p>
            </div>
            <?php else: ?>
            <div class="welcome-section">
                <h1 class="welcome-title">Welcome back, <?= htmlspecialchars($currentUser['first_name']) ?>!</h1>
                <p class="welcome-subtitle">Manage your finances with ease</p>
            </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success']) ?>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($_SESSION['error']) ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['errors'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <ul style="margin-left: 20px;">
                        <?php foreach ($_SESSION['errors'] as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php unset($_SESSION['errors']); ?>
            <?php endif; ?>
            
            <?php if ($currentUser['is_admin']): ?>
                <!-- Admin Interface -->
                <div class="admin-interface">
                    <!-- Sidebar -->
                    <div class="admin-sidebar" id="adminSidebar">
                        <div class="sidebar-header">
                            <div class="admin-brand">
                                <i class="fas fa-shield-alt"></i>
                                <div class="brand-info">
                                    <h3>PIGGY Admin</h3>
                                    <span>Control Panel</span>
                                </div>
                            </div>
                        </div>
                        
                        <nav class="sidebar-nav">
                            <div class="nav-item">
                                <a href="#" class="nav-link active" onclick="showAdminSection('dashboard')">
                                    <i class="fas fa-chart-line"></i>
                                    Dashboard
                                </a>
                            </div>
                            <div class="nav-item">
                                <a href="#" class="nav-link" onclick="showAdminSection('users')">
                                    <i class="fas fa-users"></i>
                                    Users
                                </a>
                            </div>
                            <div class="nav-item">
                                <a href="#" class="nav-link" onclick="showAdminSection('accounts')">
                                    <i class="fas fa-credit-card"></i>
                                    Accounts
                                </a>
                            </div>
                            <div class="nav-item">
                                <a href="#" class="nav-link" onclick="showAdminSection('transactions')">
                                    <i class="fas fa-exchange-alt"></i>
                                    Transactions
                                </a>
                            </div>
                            <div class="nav-item">
                                <a href="#" class="nav-link" onclick="showAdminSection('reports')">
                                    <i class="fas fa-chart-bar"></i>
                                    Reports
                                </a>
                            </div>
                            <div class="nav-item" style="margin-top: 20px; border-top: 1px solid #f3f4f6; padding-top: 20px;">
                                <form method="POST" style="margin: 0;">
                                    <input type="hidden" name="action" value="logout">
                                    <button type="submit" class="nav-link logout-btn">
                                        <i class="fas fa-sign-out-alt"></i>
                                        Logout
                                    </button>
                                </form>
                            </div>
                        </nav>
                    </div>

                    <!-- Admin Content -->
                    <div class="admin-content">
                        <!-- Dashboard Section -->
                        <div id="admin-dashboard" class="admin-section active">
                            <div class="admin-header">
                                <div class="header-left">
                                    <h1>Admin Dashboard</h1>
                                    <div class="breadcrumb">Welcome back, <?= htmlspecialchars($currentUser['name']) ?></div>
                                </div>
                            </div>
                            
                            <!-- Stats Cards -->
                            <div class="admin-stats-grid">
                                <div class="admin-stat-card stat-blue">
                                    <div class="stat-icon">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div class="stat-content">
                                        <h3><?= number_format($adminStats['total_users']) ?></h3>
                                        <p>Total Users</p>
                                        <span class="stat-change">+<?= number_format($adminStats['active_users']) ?> active</span>
                                    </div>
                                </div>
                                
                                <div class="admin-stat-card stat-green">
                                    <div class="stat-icon">
                                        <i class="fas fa-piggy-bank"></i>
                                    </div>
                                    <div class="stat-content">
                                        <h3><?= number_format($adminStats['active_accounts']) ?></h3>
                                        <p>Active Accounts</p>
                                        <span class="stat-change"><?= formatMoney($adminStats['total_balance']) ?> total</span>
                                    </div>
                                </div>
                                
                                <div class="admin-stat-card stat-purple">
                                    <div class="stat-icon">
                                        <i class="fas fa-exchange-alt"></i>
                                    </div>
                                    <div class="stat-content">
                                        <h3><?= number_format($adminStats['today_transactions']) ?></h3>
                                        <p>Today's Transactions</p>
                                        <span class="stat-change"><?= number_format($adminStats['total_transactions']) ?> total</span>
                                    </div>
                                </div>
                                
                                <div class="admin-stat-card stat-orange">
                                    <div class="stat-icon">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                    <div class="stat-content">
                                        <h3><?= formatMoney($adminStats['total_balance']) ?></h3>
                                        <p>System Balance</p>
                                        <span class="stat-change">All accounts combined</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Users Section -->
                        <div id="admin-users" class="admin-section">
                            <div class="admin-header">
                                <div class="header-left">
                                    <h1>Users Management</h1>
                                    <div class="breadcrumb">Dashboard / Users</div>
                                </div>
                            </div>
                            
                            <div class="content-padding">
                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="card-title">All Users (<?= count($allUsers) ?>)</h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="admin-table">
                                                <thead>
                                                    <tr>
                                                        <th>User</th>
                                                        <th>Contact</th>
                                                        <th>Accounts</th>
                                                        <th>Status</th>
                                                        <th>Role</th>
                                                        <th>Joined</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($allUsers as $user): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="user-info">
                                                                <div class="user-avatar-small">
                                                                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                                                </div>
                                                                <div>
                                                                    <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
                                                                    <div class="user-username"><?= htmlspecialchars($user['email']) ?></div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <div><?= htmlspecialchars($user['email']) ?></div>
                                                        </td>
                                                        <td>
                                                            <div class="account-info">
                                                                <span>1 account</span>
                                                                <div class="text-muted"><?= formatMoney($user['balance'] ?: 0) ?></div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span class="status-badge status-<?= $user['status'] ?>">
                                                                <?= ucfirst($user['status']) ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <?php if ($user['is_admin']): ?>
                                                                <span class="admin-badge">
                                                                    <i class="fas fa-shield-alt"></i> Admin
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="text-muted">User</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <div class="date-info">
                                                                <div><?= date('M j, Y', strtotime($user['created_at'])) ?></div>
                                                                <div class="text-muted"><?= date('g:i A', strtotime($user['created_at'])) ?></div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Accounts Section -->
                        <div id="admin-accounts" class="admin-section">
                            <div class="admin-header">
                                <div class="header-left">
                                    <h1>Account Management</h1>
                                    <div class="breadcrumb">Dashboard / Accounts</div>
                                </div>
                            </div>
                            
                            <div class="content-padding">
                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="card-title">Bank Accounts (<?= count($allUsers) ?>)</h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="admin-table">
                                                <thead>
                                                    <tr>
                                                        <th>Account</th>
                                                        <th>Account Holder</th>
                                                        <th>Type</th>
                                                        <th>Balance</th>
                                                        <th>Status</th>
                                                        <th>Created</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($allUsers as $user): ?>
                                                        <?php if ($user['account_number']): ?>
                                                        <tr>
                                                            <td>
                                                                <div>
                                                                    <div style="font-weight: 600; font-family: monospace;"><?= htmlspecialchars($user['account_number']) ?></div>
                                                                    <div class="text-muted">Branch: MAIN</div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <div class="user-info">
                                                                    <div class="user-avatar-small">
                                                                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                                                    </div>
                                                                    <div>
                                                                        <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
                                                                        <div class="user-username"><?= htmlspecialchars($user['email']) ?></div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <span class="status-badge status-active">Savings</span>
                                                            </td>
                                                            <td>
                                                                <div>
                                                                    <div style="font-weight: 600;"><?= formatMoney($user['balance'] ?: 0) ?></div>
                                                                    <div class="text-muted">Available</div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <span class="status-badge status-active">Active</span>
                                                            </td>
                                                            <td>
                                                                <div class="date-info">
                                                                    <div><?= date('M j, Y', strtotime($user['created_at'])) ?></div>
                                                                    <div class="text-muted"><?= date('g:i A', strtotime($user['created_at'])) ?></div>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Transactions Section -->
                        <div id="admin-transactions" class="admin-section">
                            <div class="admin-header">
                                <div class="header-left">
                                    <h1>Transaction Management</h1>
                                    <div class="breadcrumb">Dashboard / Transactions</div>
                                </div>
                            </div>
                            
                            <div class="content-padding">
                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="card-title">Transactions (<?= count($allTransactions) ?>)</h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="admin-table">
                                                <thead>
                                                    <tr>
                                                        <th>User</th>
                                                        <th>Account</th>
                                                        <th>Type</th>
                                                        <th>Amount</th>
                                                        <th>Description</th>
                                                        <th>Date</th>
                                                        <th>Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($allTransactions as $transaction): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($transaction['user_name']) ?></td>
                                                        <td style="font-family: monospace; font-weight: 600;"><?= htmlspecialchars($transaction['account_number']) ?></td>
                                                        <td>
                                                            <span class="transaction-type type-<?= $transaction['type'] ?>">
                                                                <?= ucfirst($transaction['type']) ?>
                                                            </span>
                                                        </td>
                                                        <td class="amount-cell"><?= formatMoney($transaction['amount']) ?></td>
                                                        <td><?= htmlspecialchars($transaction['description']) ?></td>
                                                        <td>
                                                            <div class="date-info">
                                                                <div><?= date('M j, Y', strtotime($transaction['created_at'])) ?></div>
                                                                <div class="text-muted"><?= date('g:i A', strtotime($transaction['created_at'])) ?></div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span class="status-badge status-completed">Completed</span>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Reports Section -->
                        <div id="admin-reports" class="admin-section">
                            <div class="admin-header">
                                <div class="header-left">
                                    <h1>System Reports</h1>
                                    <div class="breadcrumb">Dashboard / Reports</div>
                                </div>
                            </div>
                            
                            <div class="content-padding">
                                <div class="reports-grid">
                                    <div class="card">
                                        <div class="card-body" style="text-align: center;">
                                            <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #ff6b9d, #ff8a9b); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                                                <i class="fas fa-users" style="font-size: 24px; color: white;"></i>
                                            </div>
                                            <h3 style="font-size: 24px; font-weight: 700; margin-bottom: 8px;"><?= number_format($adminStats['total_users']) ?></h3>
                                            <p style="color: #6b7280;">Total Users</p>
                                            <div style="margin-top: 12px;">
                                                <span style="color: #059669; font-size: 14px; font-weight: 500;">
                                                    <?= number_format($adminStats['active_users']) ?> active
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="card">
                                        <div class="card-body" style="text-align: center;">
                                            <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #ff6b9d, #ff8a9b); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                                                <i class="fas fa-credit-card" style="font-size: 24px; color: white;"></i>
                                            </div>
                                            <h3 style="font-size: 24px; font-weight: 700; margin-bottom: 8px;"><?= number_format($adminStats['total_accounts']) ?></h3>
                                            <p style="color: #6b7280;">Total Accounts</p>
                                            <div style="margin-top: 12px;">
                                                <span style="color: #059669; font-size: 14px; font-weight: 500;">
                                                    <?= number_format($adminStats['active_accounts']) ?> active
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="card">
                                        <div class="card-body" style="text-align: center;">
                                            <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #ff6b9d, #ff8a9b); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                                                <i class="fas fa-exchange-alt" style="font-size: 24px; color: white;"></i>
                                            </div>
                                            <h3 style="font-size: 24px; font-weight: 700; margin-bottom: 8px;"><?= number_format($adminStats['total_transactions']) ?></h3>
                                            <p style="color: #6b7280;">Total Transactions</p>
                                            <div style="margin-top: 12px;">
                                                <span style="color: #059669; font-size: 14px; font-weight: 500;">
                                                    <?= number_format($adminStats['today_transactions']) ?> today
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="card">
                                        <div class="card-body" style="text-align: center;">
                                            <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #ff6b9d, #ff8a9b); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                                                <i class="fas fa-money-bill-wave" style="font-size: 24px; color: white;"></i>
                                            </div>
                                            <h3 style="font-size: 24px; font-weight: 700; margin-bottom: 8px;"><?= formatMoney($adminStats['total_balance']) ?></h3>
                                            <p style="color: #6b7280;">System Balance</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
            <!-- Dashboard Grid -->
            <div class="dashboard-grid">
                <!-- Account Card -->
                <div class="account-card">
                    <div class="account-header">
                        <div class="account-info">
                            <h3>Primary Account</h3>
                            <p class="account-number"><?= htmlspecialchars($currentUser['account_number'] ?? 'N/A') ?></p>
                        </div>
                        <div class="account-status">Active</div>
                    </div>
                    
                    <div class="balance-section">
                        <p class="balance-label">Available Balance</p>
                        <h2 class="balance-amount"><?= formatMoney($currentUser['balance'] ?? 0) ?></h2>
                        <p class="balance-currency">Philippine Peso</p>
                    </div>
                    
                    <div class="account-actions">
                        <button class="action-btn btn-send-money" onclick="showModal('transferModal')">
                            <i class="fas fa-paper-plane"></i>
                            Send Money
                        </button>
                        <button class="action-btn btn-history" onclick="showModal('depositModal')">
                            <i class="fas fa-plus"></i>
                            Deposit
                        </button>
                    </div>
                </div>

                <!-- Stats Card -->
                <div class="stats-card">
                    <div class="stats-header">
                        <h3>Account Summary</h3>
                    </div>
                    <div class="stats-grid">
                        <?php
                        $transactionCount = count($recentTransactions);
                        $totalDeposits = 0;
                        $totalWithdrawals = 0;
                        
                        foreach ($recentTransactions as $transaction) {
                            if (in_array($transaction['type'], ['deposit', 'initial_deposit'])) {
                                $totalDeposits += $transaction['amount'];
                            } else {
                                $totalWithdrawals += $transaction['amount'];
                            }
                        }
                        ?>
                        <div class="stat-item">
                            <span class="stat-label">Total Transactions</span>
                            <span class="stat-value"><?= $transactionCount ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Total Deposits</span>
                            <span class="stat-value stat-positive"><?= formatMoney($totalDeposits) ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Total Withdrawals</span>
                            <span class="stat-value stat-negative"><?= formatMoney($totalWithdrawals) ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Account Status</span>
                            <span class="stat-value" style="color: #16a34a;">Active</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Transactions -->
            <div class="transactions-section">
                <div class="transactions-header">
                    <h3>Recent Transactions</h3>
                </div>
                <div class="transactions-list">
                    <?php if (empty($recentTransactions)): ?>
                        <div class="empty-state">
                            <i class="fas fa-receipt"></i>
                            <p>No transactions yet. Start by making a deposit!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentTransactions as $transaction): ?>
                            <div class="transaction-item">
                                <div class="transaction-info">
                                    <div class="transaction-icon <?= $transaction['type'] === 'deposit' || $transaction['type'] === 'initial_deposit' ? 'icon-deposit' : ($transaction['type'] === 'transfer' ? 'icon-transfer' : 'icon-withdraw') ?>">
                                        <?php
                                        $icons = [
                                            'deposit' => 'fas fa-plus',
                                            'withdrawal' => 'fas fa-minus',
                                            'transfer' => 'fas fa-exchange-alt',
                                            'initial_deposit' => 'fas fa-gift'
                                        ];
                                        $icon = $icons[$transaction['type']] ?? 'fas fa-circle';
                                        ?>
                                        <i class="<?= $icon ?>"></i>
                                    </div>
                                    <div class="transaction-details">
                                        <h4><?= ucfirst(str_replace('_', ' ', $transaction['type'])) ?></h4>
                                        <p><?= htmlspecialchars($transaction['description']) ?></p>
                                        <p><?= date('M j, Y • g:i A', strtotime($transaction['created_at'])) ?></p>
                                    </div>
                                </div>
                                <div class="transaction-amount">
                                    <div class="amount <?= in_array($transaction['type'], ['deposit', 'initial_deposit']) ? 'amount-positive' : 'amount-negative' ?>">
                                        <?= in_array($transaction['type'], ['deposit', 'initial_deposit']) ? '+' : '-' ?>
                                        <?= formatMoney($transaction['amount']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; // End of regular user dashboard ?>
        </div>

        <?php else: ?>
            <!-- Welcome Page Content -->
            <div class="main_content">
                <div class="content_left">
                    <div class="description_title">ONLINE BANKING</div>
                    <hr class="title_line1">
                    <hr class="title_line2">
                    <div class="description">
                        More than just a piggy bank.<br>
                        Turn your cents into sense.
                    </div>
                    <a href="#" onclick="showAuthModal('register')" class="button">
                        <span class="button-text">JOIN US NOW</span>
                        <span class="button-icon">
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </a>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success" style="margin-top: 20px;">
                            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success']) ?>
                        </div>
                        <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-error" style="margin-top: 20px;">
                            <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($_SESSION['error']) ?>
                        </div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['errors'])): ?>
                        <div class="alert alert-error" style="margin-top: 20px;">
                            <i class="fas fa-exclamation-triangle"></i>
                            <ul style="margin-left: 20px;">
                                <?php foreach ($_SESSION['errors'] as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php unset($_SESSION['errors']); ?>
                    <?php endif; ?>
                </div>

                <div class="content_right">
                    <!-- SVG Piggy Bank Image -->
                    <svg class="piggy_image" viewBox="0 0 500 400" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="piggyGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" style="stop-color:#FFB6C1"/>
                                <stop offset="100%" style="stop-color:#FF9898"/>
                            </linearGradient>
                        </defs>
                        <!-- Piggy body -->
                        <ellipse cx="250" cy="200" rx="150" ry="100" fill="url(#piggyGradient)" stroke="#FF7B7B" stroke-width="3"/>
                        <!-- Piggy nose -->
                        <ellipse cx="180" cy="180" rx="25" ry="20" fill="#FF9898" stroke="#FF7B7B" stroke-width="2"/>
                        <circle cx="175" cy="175" r="3" fill="#FF7B7B"/>
                        <circle cx="185" cy="185" r="3" fill="#FF7B7B"/>
                        <!-- Eyes -->
                        <circle cx="220" cy="150" r="8" fill="white"/>
                        <circle cx="280" cy="150" r="8" fill="white"/>
                        <circle cx="220" cy="150" r="5" fill="black"/>
                        <circle cx="280" cy="150" r="5" fill="black"/>
                        <!-- Ears -->
                        <ellipse cx="200" cy="120" rx="15" ry="25" fill="#FF9898" stroke="#FF7B7B" stroke-width="2"/>
                        <ellipse cx="300" cy="120" rx="15" ry="25" fill="#FF9898" stroke="#FF7B7B" stroke-width="2"/>
                        <!-- Legs -->
                        <rect x="180" y="280" width="20" height="30" rx="10" fill="#FF9898"/>
                        <rect x="220" y="280" width="20" height="30" rx="10" fill="#FF9898"/>
                        <rect x="260" y="280" width="20" height="30" rx="10" fill="#FF9898"/>
                        <rect x="300" y="280" width="20" height="30" rx="10" fill="#FF9898"/>
                        <!-- Tail -->
                        <path d="M 400 180 Q 420 160 410 200" stroke="#FF7B7B" stroke-width="6" fill="none" stroke-linecap="round"/>
                        <!-- Coin slot -->
                        <rect x="240" y="120" width="20" height="4" rx="2" fill="#FF7B7B"/>
                        <!-- Coins -->
                        <circle cx="250" cy="80" r="12" fill="#FFD700" stroke="#DAA520" stroke-width="2"/>
                        <text x="250" y="85" text-anchor="middle" font-family="Arial" font-size="14" font-weight="bold" fill="#B8860B">₱</text>
                    </svg>
                </div>
            </div>

            <!-- Wave footer -->
            <div class="footer">
                <svg style="transform:rotate(0deg); transition: 0.3s" viewBox="0 0 1440 230" version="1.1" xmlns="http://www.w3.org/2000/svg">
                    <path style="transform:translate(0, 0px); opacity:1" fill="white" d="M0,92L80,84.3C160,77,320,61,480,80.5C640,100,800,153,960,145.7C1120,138,1280,69,1440,38.3C1600,8,1760,15,1920,15.3C2080,15,2240,8,2400,19.2C2560,31,2720,61,2880,92C3040,123,3200,153,3360,138C3520,123,3680,61,3840,57.5C4000,54,4160,107,4320,130.3C4480,153,4640,146,4800,145.7C4960,146,5120,153,5280,134.2C5440,115,5600,69,5760,76.7C5920,84,6080,146,6240,176.3C6400,207,6560,207,6720,191.7C6880,176,7040,146,7200,111.2C7360,77,7520,38,7680,49.8C7840,61,8000,123,8160,157.2C8320,192,8480,199,8640,172.5C8800,146,8960,84,9120,80.5C9280,77,9440,130,9600,149.5C9760,169,9920,153,10080,141.8C10240,130,10400,123,10560,118.8C10720,115,10880,115,11040,118.8C11200,123,11360,130,11440,134.2L11520,138L11520,230L11440,230C11360,230,11200,230,11040,230C10880,230,10720,230,10560,230C10400,230,10240,230,10080,230C9920,230,9760,230,9600,230C9440,230,9280,230,9120,230C8960,230,8800,230,8640,230C8480,230,8320,230,8160,230C8000,230,7840,230,7680,230C7520,230,7360,230,7200,230C7040,230,6880,230,6720,230C6560,230,6400,230,6240,230C6080,230,5920,230,5760,230C5600,230,5440,230,5280,230C5120,230,4960,230,4800,230C4640,230,4480,230,4320,230C4160,230,4000,230,3840,230C3680,230,3520,230,3360,230C3200,230,3040,230,2880,230C2720,230,2560,230,2400,230C2240,230,2080,230,1920,230C1760,230,1600,230,1440,230C1280,230,1120,230,960,230C800,230,640,230,480,230C320,230,160,230,80,230L0,230Z"></path>
                </svg>
            </div>
        </div>
        <?php endif; ?>

        <!-- Modals -->
        <!-- Deposit Modal -->
        <div id="depositModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">Make a Deposit</h2>
                    <button class="close-btn" onclick="hideModal('depositModal')">&times;</button>
                </div>
                <form method="post">
                    <input type="hidden" name="action" value="deposit">
                    <div class="form-group">
                        <label class="form-label">Amount</label>
                        <input type="number" name="amount" class="form-input" step="0.01" min="0.01" placeholder="Enter amount" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description (Optional)</label>
                        <input type="text" name="description" class="form-input" placeholder="What is this deposit for?">
                    </div>
                    <button type="submit" class="form-submit">
                        <i class="fas fa-plus"></i>
                        Deposit Money
                    </button>
                </form>
            </div>
        </div>

        <!-- Transfer Modal -->
        <div id="transferModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">Send Money</h2>
                    <button class="close-btn" onclick="hideModal('transferModal')">&times;</button>
                </div>
                <form method="post">
                    <input type="hidden" name="action" value="transfer">
                    <div class="form-group">
                        <label class="form-label">Recipient Account Number</label>
                        <input type="text" name="recipient_account" class="form-input" placeholder="PIGGY123456" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Amount</label>
                        <input type="number" name="amount" class="form-input" step="0.01" min="0.01" max="<?= $currentUser['balance'] ?? 0 ?>" placeholder="Enter amount" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description (Optional)</label>
                        <input type="text" name="description" class="form-input" placeholder="What is this transfer for?">
                    </div>
                    <button type="submit" class="form-submit">
                        <i class="fas fa-paper-plane"></i>
                        Send Money
                    </button>
                </form>
            </div>
        </div>

        <!-- Auth Modals for Welcome Page -->
        <div id="loginModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">Sign In to PIGGY</h2>
                    <button class="close-btn" onclick="hideModal('loginModal')">&times;</button>
                </div>
                <form method="post">
                    <input type="hidden" name="action" value="login">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-input" placeholder="Enter your email" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-input" placeholder="Enter your password" required>
                    </div>
                    <button type="submit" class="form-submit">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                </form>
                <div style="margin-top: 20px; padding: 16px; background: #f8f9fa; border-radius: 10px; text-align: center;">
                    <p><strong>Demo Account:</strong><br>
                    Email: admin@piggybank.com<br>
                    Password: admin123</p>
                </div>
                <div style="margin-top: 16px; text-align: center;">
                    <p>Don't have an account? <a href="#" onclick="hideModal('loginModal'); showAuthModal('register')" style="color: #FF9898; font-weight: 600;">Register here</a></p>
                </div>
            </div>
        </div>

        <div id="registerModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">Join PIGGY Bank</h2>
                    <button class="close-btn" onclick="hideModal('registerModal')">&times;</button>
                </div>
                <form method="post">
                    <input type="hidden" name="action" value="register">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div class="form-group">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-input" placeholder="First name" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-input" placeholder="Last name" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-input" placeholder="Enter your email" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-input" placeholder="Choose a password" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-input" placeholder="Phone number (optional)">
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div class="form-group">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-input">
                                <option value="other">Prefer not to say</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Initial Deposit (Optional)</label>
                        <input type="number" name="initial_deposit" class="form-input" step="0.01" min="0" placeholder="0.00">
                    </div>
                    <button type="submit" class="form-submit">
                        <i class="fas fa-user-plus"></i>
                        Create Account
                    </button>
                </form>
                <div style="margin-top: 16px; text-align: center;">
                    <p>Already have an account? <a href="#" onclick="hideModal('registerModal'); showAuthModal('login')" style="color: #FF9898; font-weight: 600;">Sign in here</a></p>
                </div>
            </div>
        </div>

    <script>
        // Modal Functions
        function showModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('show');
                document.body.style.overflow = 'hidden';
            }
        }

        function hideModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('show');
                document.body.style.overflow = 'auto';
            }
        }

        function showAuthModal(type) {
            if (type === 'login') {
                showModal('loginModal');
            } else if (type === 'register') {
                showModal('registerModal');
            }
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    hideModal(modal.id);
                }
            });
        });

        // Close modal with escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const activeModal = document.querySelector('.modal.show');
                if (activeModal) {
                    hideModal(activeModal.id);
                }
            }
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);

        // Format currency inputs
        document.addEventListener('DOMContentLoaded', function() {
            const currencyInputs = document.querySelectorAll('input[type="number"][step="0.01"]');
            currencyInputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (this.value) {
                        this.value = parseFloat(this.value).toFixed(2);
                    }
                });
            });
        });

        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const requiredInputs = this.querySelectorAll('input[required]');
                    let valid = true;
                    
                    requiredInputs.forEach(input => {
                        if (!input.value.trim()) {
                            valid = false;
                            input.style.borderColor = '#dc2626';
                        } else {
                            input.style.borderColor = '#e2e8f0';
                        }
                    });
                    
                    if (!valid) {
                        e.preventDefault();
                        alert('Please fill in all required fields.');
                    }
                });
            });
        });

        // Admin Interface Navigation
        function showAdminSection(sectionName) {
            // Hide all admin sections
            const sections = document.getElementsByClassName('admin-section');
            for (let i = 0; i < sections.length; i++) {
                sections[i].classList.remove('active');
            }

            // Remove active class from all nav links
            const navLinks = document.getElementsByClassName('nav-link');
            for (let i = 0; i < navLinks.length; i++) {
                navLinks[i].classList.remove('active');
            }

            // Show the selected section
            const targetSection = document.getElementById('admin-' + sectionName);
            if (targetSection) {
                targetSection.classList.add('active');
            }

            // Mark the corresponding nav link as active
            const navLink = document.querySelector('[onclick="showAdminSection(\'' + sectionName + '\')"]');
            if (navLink) {
                navLink.classList.add('active');
            }
        }
    </script>
</body>
</html>
<?php
// Flush output buffer
ob_end_flush();
?>