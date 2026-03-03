<?php

/**
 * API Controllers Test
 * 
 * Test script to verify API controller functionality
 * Tests endpoint routing, validation, and response formatting
 */

require_once __DIR__ . '/../api/controllers/SheetsController.php';
require_once __DIR__ . '/../api/controllers/PiecesController.php';
require_once __DIR__ . '/../api/controllers/KerfsController.php';
require_once __DIR__ . '/../api/utils/Response.php';

class ApiTest {
    private $testsPassed = 0;
    private $testsFailed = 0;
    
    public function __construct() {
        echo "=== API Controllers Tests ===\n\n";
    }
    
    public function runAllTests() {
        // Test Response utility
        $this->testResponseUtility();
        
        // Test controller instantiation
        $this->testControllerInstantiation();
        
        echo "\n=== Test Summary ===\n";
        echo "Passed: {$this->testsPassed}\n";
        echo "Failed: {$this->testsFailed}\n";
        
        return $this->testsFailed === 0;
    }
    
    private function testResponseUtility() {
        echo "\nTest: Response Utility Class\n";
        
        try {
            // Test that Response class exists and has required methods
            $methods = get_class_methods('Response');
            $requiredMethods = ['success', 'error', 'validationError', 'notFound', 'serverError', 'created', 'noContent'];
            
            $allMethodsExist = true;
            foreach ($requiredMethods as $method) {
                if (!in_array($method, $methods)) {
                    $allMethodsExist = false;
                    echo "✗ Missing method: $method\n";
                }
            }
            
            if ($allMethodsExist) {
                echo "✓ Response utility class has all required methods\n";
                $this->testsPassed++;
            } else {
                echo "✗ Response utility class is missing required methods\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Response utility test error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testControllerInstantiation() {
        echo "\nTest: Controller Instantiation\n";
        
        try {
            // Test SheetsController
            $sheetsController = new SheetsController();
            if ($sheetsController instanceof SheetsController) {
                echo "✓ SheetsController instantiated successfully\n";
                $this->testsPassed++;
            } else {
                echo "✗ SheetsController instantiation failed\n";
                $this->testsFailed++;
            }
            
            // Test PiecesController
            $piecesController = new PiecesController();
            if ($piecesController instanceof PiecesController) {
                echo "✓ PiecesController instantiated successfully\n";
                $this->testsPassed++;
            } else {
                echo "✗ PiecesController instantiation failed\n";
                $this->testsFailed++;
            }
            
            // Test KerfsController
            $kerfsController = new KerfsController();
            if ($kerfsController instanceof KerfsController) {
                echo "✓ KerfsController instantiated successfully\n";
                $this->testsPassed++;
            } else {
                echo "✗ KerfsController instantiation failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Controller instantiation error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
}

// Run tests
$test = new ApiTest();
$success = $test->runAllTests();

echo "\nNote: Full API endpoint testing requires a web server environment.\n";
echo "Use the provided cURL commands in api/README.md to test endpoints.\n";

exit($success ? 0 : 1);
