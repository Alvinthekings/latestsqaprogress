<?php

require_once __DIR__ . '/vendor/autoload.php';

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\Chrome\ChromeDriver;
use Facebook\WebDriver\Chrome\ChromeOptions;

class TestRunnerUITest
{
    protected $webDriver;

    public function setUp()
    {
        // Download ChromeDriver automatically using Chrome for Testing
        $chromeDriverUrl = 'https://storage.googleapis.com/chrome-for-testing-public/142.0.7444.177/win64/chromedriver-win64.zip';
        $chromeDriverPath = __DIR__ . '/chromedriver.exe';
        
        if (!file_exists($chromeDriverPath)) {
            echo "Downloading ChromeDriver...\n";
            $zipPath = __DIR__ . '/chromedriver.zip';
            file_put_contents($zipPath, file_get_contents($chromeDriverUrl));
            
            $zip = new ZipArchive();
            $zip->open($zipPath);
            $zip->extractTo(__DIR__);
            $zip->close();
            
            // Move chromedriver.exe to root
            if (file_exists(__DIR__ . '/chromedriver-win64/chromedriver.exe')) {
                rename(__DIR__ . '/chromedriver-win64/chromedriver.exe', $chromeDriverPath);
            }
            unlink($zipPath);
            // Remove directory recursively
            $this->removeDirectory(__DIR__ . '/chromedriver-win64');
        }
        
        // Set environment variable for ChromeDriver
        putenv('WEBDRIVER_CHROME_DRIVER=' . $chromeDriverPath);
        
        // Start Chrome with options
        $chromeOptions = new ChromeOptions();
        $chromeOptions->addArguments(['--headless', '--disable-gpu', '--no-sandbox']);
        
        $capabilities = DesiredCapabilities::chrome();
        $capabilities->setCapability(ChromeOptions::CAPABILITY, $chromeOptions);
        
        $this->webDriver = ChromeDriver::start($capabilities);
    }
    
    private function removeDirectory($dir) {
        if (!is_dir($dir)) return;
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            unlink("$dir/$file");
        }
        rmdir($dir);
    }

    public function testTestRunnerUI()
    {
        // Navigate to test runner
        $this->webDriver->get('http://127.0.0.1:8000/test-runner');
        
        // Test 1: Check if page loads
        $this->assertContains('Test Runner', $this->webDriver->getTitle());
        
        // Test 2: Click "Run All Tests" button
        $runAllButton = $this->webDriver->findElement(WebDriverBy::cssSelector('#runAllTests'));
        $runAllButton->click();
        
        // Wait for modal to be visible
        $this->webDriver->wait(10, 500)->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(
                WebDriverBy::id('testOutputModal')
            )
        );
        
        // Test 3: Check if modal shows loading message
        $modalContent = $this->webDriver->findElement(WebDriverBy::id('modalContent'));
        $this->assertStringContainsString('Running all tests', $modalContent->getText());
        
        // Wait for tests to complete (up to 60 seconds)
        $this->webDriver->wait(60, 1000)->until(
            function () {
                $modalContent = $this->webDriver->findElement(WebDriverBy::id('modalContent'));
                return !str_contains($modalContent->getText(), 'please wait...');
            }
        );
        
        // Test 4: Check if test results are displayed
        $modalContent = $this->webDriver->findElement(WebDriverBy::id('modalContent'));
        $this->assertNotEmpty($modalContent->getText());
        
        // Close modal
        $closeButton = $this->webDriver->findElement(
            WebDriverBy::cssSelector('#testOutputModal .close-button')
        );
        $closeButton->click();
        
        // Test 5: Run individual test
        $firstTestButton = $this->webDriver->findElement(
            WebDriverBy::cssSelector('.run-test-btn')
        );
        $firstTestButton->click();
        
        // Wait for individual test to complete
        $this->webDriver->wait(30, 1000)->until(
            function () {
                $modalContent = $this->webDriver->findElement(WebDriverBy::id('modalContent'));
                return !str_contains($modalContent->getText(), 'please wait...');
            }
        );
        
        // Test 6: Verify individual test output
        $modalContent = $this->webDriver->findElement(WebDriverBy::id('modalContent'));
        $this->assertNotEmpty($modalContent->getText());
    }

    public function tearDown()
    {
        if ($this->webDriver) {
            $this->webDriver->quit();
        }
    }
}

// Run the test
$test = new TestRunnerUITest();
$test->setUp();
try {
    $test->testTestRunnerUI();
    echo "All UI tests passed!\n";
} catch (\Exception $e) {
    echo "Test failed: " . $e->getMessage() . "\n";
} finally {
    $test->tearDown();
}
