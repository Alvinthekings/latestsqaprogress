<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class TestRunnerController extends Controller
{
    private $testFiles = [
        'AuthenticationModuleTest.php',
        'DashboardModuleTest.php',
        'TransactionModuleTest.php',
        'PaymentModuleTest.php',
        'AdminModuleTest.php',
        'HistoryAnalyticsModuleTest.php',

        'SystemIntegrationTest.php'
    ];

    public function index()
    {
        $testModules = array_map(function($file) {
            if ($file === 'SystemIntegrationTest.php') {
                return 'SystemIntegration';
            } else {
                return str_replace('ModuleTest.php', '', $file);
            }
        }, $this->testFiles);

        return view('test-selector', [
            'testModules' => $testModules
        ]);
    }

    public function runTest(Request $request)
    {
        $module = $request->input('module');
        
        // Handle different test file naming patterns
        if ($module === 'SystemIntegration') {
            $testFile = 'SystemIntegrationTest.php';
        } else {
            $testFile = $module . 'ModuleTest.php';
        }
        
        if (!in_array($testFile, $this->testFiles)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid test module'
            ], 400);
        }

        try {
            // Change to test_cases directory for file includes
            $originalDir = getcwd();
            chdir(base_path('test_cases'));
            
            // Start output buffering
            ob_start();
            
            // Include and run the test (Laravel is already bootstrapped in the controller context)
            // Use require_once to avoid class redeclaration
            require_once $testFile;
            $className = str_replace('.php', '', $testFile);
            
            if (class_exists($className)) {
                $testInstance = new $className();
                if (method_exists($testInstance, 'runAllTests')) {
                    $testInstance->runAllTests();
                } else {
                    throw new Exception("runAllTests method not found in {$className}");
                }
            } else {
                throw new Exception("Test class {$className} not found");
            }
            
            $output = ob_get_clean();
            
            return response()->json([
                'success' => true,
                'output' => $output
            ]);
            
        } catch (Exception $e) {
            ob_get_clean(); // Clean output buffer
            chdir($originalDir ?? getcwd()); // Restore original directory
            
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'output' => ''
            ], 500);
        }
    }
    
    public function runAllTests()
    {
        try {
            // Change to test_cases directory for file includes
            $originalDir = getcwd();
            chdir(base_path('test_cases'));
            
            // Start output buffering
            ob_start();
            
            // Include and run the test runner (Laravel is already bootstrapped in the controller context)
            // Use require_once to avoid class redeclaration
            require_once 'RunAllTests.php';
            $runner = new TestRunner();
            $runner->runAllTests();
            
            $output = ob_get_clean();
            
            return response()->json([
                'success' => true,
                'output' => $output
            ]);
            
        } catch (Exception $e) {
            ob_get_clean(); // Clean output buffer
            chdir($originalDir ?? getcwd()); // Restore original directory
            
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'output' => ''
            ], 500);
        }
    }
}
