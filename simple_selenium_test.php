<?php

require_once __DIR__ . '/vendor/autoload.php';

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;

// Create screenshots directory
$screenshotDir = __DIR__ . '/screenshots';
if (!file_exists($screenshotDir)) {
    mkdir($screenshotDir, 0777, true);
}

// Set up Chrome options
$options = new ChromeOptions();
$options->addArguments(['--headless', '--disable-gpu', '--no-sandbox']);

// Set up capabilities
$capabilities = DesiredCapabilities::chrome();
$capabilities->setCapability(ChromeOptions::CAPABILITY, $options);

// Start the browser (using port 9516)
$driver = RemoteWebDriver::create('http://localhost:9516', $capabilities);
$driver->manage()->window()->maximize();

try {
    // Test 1: Welcome Page
    echo "Testing Welcome Page...\n";
    $driver->get('http://127.0.0.1:8000/');
    sleep(2);
    takeScreenshot($driver, $screenshotDir, 'welcome_page');
    echo "Welcome page title: " . $driver->getTitle() . "\n";
    
    // Test 2: Signin Page
    echo "\nTesting Signin Page...\n";
    $driver->get('http://127.0.0.1:8000/signin');
    sleep(2);
    takeScreenshot($driver, $screenshotDir, 'signin_page');
    echo "Signin page title: " . $driver->getTitle() . "\n";
    
    // Test 3: Register Page
    echo "\nTesting Register Page...\n";
    $driver->get('http://127.0.0.1:8000/register');
    sleep(2);
    takeScreenshot($driver, $screenshotDir, 'register_page');
    echo "Register page title: " . $driver->getTitle() . "\n";
    
    // Test 4: Status Page
    echo "\nTesting Status Page...\n";
    $driver->get('http://127.0.0.1:8000/status');
    sleep(2);
    takeScreenshot($driver, $screenshotDir, 'status_page');
    echo "Status page title: " . $driver->getTitle() . "\n";
    
    // Test 5: Test Accounts Page
    echo "\nTesting Test Accounts Page...\n";
    $driver->get('http://127.0.0.1:8000/test-accounts');
    sleep(2);
    takeScreenshot($driver, $screenshotDir, 'test_accounts_page');
    echo "Test accounts page title: " . $driver->getTitle() . "\n";
    
    // Test 6: Test Login Page
    echo "\nTesting Test Login Page...\n";
    $driver->get('http://127.0.0.1:8000/test-login');
    sleep(2);
    takeScreenshot($driver, $screenshotDir, 'test_login_page');
    echo "Test login page title: " . $driver->getTitle() . "\n";
    
    // Test 7: Test Registration Page
    echo "\nTesting Test Registration Page...\n";
    $driver->get('http://127.0.0.1:8000/test-registration');
    sleep(2);
    takeScreenshot($driver, $screenshotDir, 'test_registration_page');
    echo "Test registration page title: " . $driver->getTitle() . "\n";
    
    // Test 8: Simple Test Page
    echo "\nTesting Simple Test Page...\n";
    $driver->get('http://127.0.0.1:8000/simple-test');
    sleep(2);
    takeScreenshot($driver, $screenshotDir, 'simple_test_page');
    echo "Simple test page title: " . $driver->getTitle() . "\n";
    
    // Test 8.5: Create test account with data
    echo "\nCreating test account with sample data...\n";
    $driver->get('http://127.0.0.1:8000/test-direct-account');
    sleep(3);
    takeScreenshot($driver, $screenshotDir, 'account_creation');
    
    // Check if account creation succeeded
    $currentUrl = $driver->getCurrentURL();
    echo "Account creation URL: $currentUrl\n";
    
    // Test 9: Login to access protected pages
    echo "\nAttempting to login with new account...\n";
    $driver->get('http://127.0.0.1:8000/test-login');
    sleep(2);
    
    try {
        // Get the first test account email from the test login page
        $emailField = $driver->findElement(WebDriverBy::name('email'));
        $existingEmail = $emailField->getAttribute('value');
        
        if (!empty($existingEmail)) {
            echo "Using existing test account: $existingEmail\n";
            $emailField->clear();
            $emailField->sendKeys($existingEmail);
        } else {
            // Fallback to hardcoded account
            $emailField->clear();
            $emailField->sendKeys('recipient.1764970106@recipient.test');
        }
        
        $passwordField = $driver->findElement(WebDriverBy::name('password'));
        $passwordField->clear();
        $passwordField->sendKeys('password123');
        
        $signinButton = $driver->findElement(WebDriverBy::cssSelector('button[type="submit"]'));
        
        takeScreenshot($driver, $screenshotDir, 'before_login');
        echo "Filled login form, attempting to sign in...\n";
        
        // Click login button
        $signinButton->click();
        
        // Wait for login to complete (redirect to dashboard or show error)
        sleep(3);
        takeScreenshot($driver, $screenshotDir, 'after_login');
        
        $currentUrl = $driver->getCurrentURL();
        echo "URL after login attempt: $currentUrl\n";
        
        if (strpos($currentUrl, 'dashboard') !== false) {
            echo "Login successful! Testing protected pages...\n";
            $isLoggedIn = true;
        } else {
            echo "Login failed. Testing redirects instead...\n";
            $isLoggedIn = false;
        }
    } catch (Exception $e) {
        echo "Login form not found or error: " . $e->getMessage() . "\n";
        $isLoggedIn = false;
    }
    
    if ($isLoggedIn) {
        // Test protected pages when logged in
        echo "\nTesting Protected Pages (Logged In)...\n";
        
        $protectedPages = [
            'dashboard' => '/dashboard',
            'transactions' => '/transactions',
            'payment' => '/payment',
            'history' => '/history',
            'reports' => '/reports'
        ];
        
        foreach ($protectedPages as $name => $url) {
            echo "\nTesting $name page...\n";
            $driver->get('http://127.0.0.1:8000' . $url);
            sleep(2);
            takeScreenshot($driver, $screenshotDir, $name . '_logged_in');
            echo "$name page title: " . $driver->getTitle() . "\n";
            
            // Additional tests for each page
            switch ($name) {
                case 'dashboard':
                    testDashboardFeatures($driver, $screenshotDir);
                    break;
                case 'transactions':
                    testTransactionFeatures($driver, $screenshotDir);
                    break;
                case 'payment':
                    testPaymentFeatures($driver, $screenshotDir);
                    break;
                case 'history':
                    testHistoryFeatures($driver, $screenshotDir);
                    break;
                case 'reports':
                    testReportsFeatures($driver, $screenshotDir);
                    break;
            }
        }
        
        // Test navigation between pages
        echo "\nTesting Navigation Between Pages...\n";
        testNavigation($driver, $screenshotDir);
        
        // Test responsive design
        echo "\nTesting Responsive Design...\n";
        testResponsiveDesign($driver, $screenshotDir);
        
    } else {
        // Test protected pages when not logged in (should redirect)
        echo "\nTesting Protected Pages (Not Logged In)...\n";
        
        $protectedPages = [
            'dashboard' => '/dashboard',
            'transactions' => '/transactions',
            'payment' => '/payment',
            'history' => '/history',
            'reports' => '/reports'
        ];
        
        foreach ($protectedPages as $name => $url) {
            echo "\nTesting $name page redirect...\n";
            $driver->get('http://127.0.0.1:8000' . $url);
            sleep(2);
            takeScreenshot($driver, $screenshotDir, $name . '_redirect');
            $currentUrl = $driver->getCurrentURL();
            echo "$name redirected to: $currentUrl\n";
        }
    }
    
    echo "\nComplete application UI testing finished!\n";
    echo "Screenshots saved in: $screenshotDir\n";
    echo "Total screenshots taken: " . count(glob("$screenshotDir/*.png")) . "\n";
} catch (Exception $e) {
    takeScreenshot($driver, $screenshotDir, 'error');
    echo "Test failed: " . $e->getMessage() . "\n";
} finally {
    // Close the browser
    $driver->quit();
}

function takeScreenshot($driver, $dir, $name) {
    $filename = sprintf('%s/%s_%s.png', 
        $dir, 
        date('Y-m-d_His'), 
        preg_replace('/[^a-zA-Z0-9\-_]/', '_', $name)
    );
    $driver->takeScreenshot($filename);
    echo "Screenshot saved: $filename\n";
}
