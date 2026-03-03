<?php

/**
 * Optimization Controller Test
 * 
 * Test script to verify OptimizationController functionality
 * Tests input validation, optimization execution, and database storage
 */

require_once __DIR__ . '/../api/controllers/OptimizationController.php';
require_once __DIR__ . '/../api/models/Sheet.php';
require_once __DIR__ . '/../api/models/CutPiece.php';
require_once __DIR__ . '/../api/models/Kerf.php';
require_once __DIR__ . '/../api/utils/Database.php';

class OptimizationControllerTest {
    private $testsPassed = 0;
    private $testsFailed = 0;
    private $db;
    private $testSheetId;
    private $testPieceIds = [];
    private $testKerfId;
    
    public function __construct() {
        echo "=== Optimization Controller Tests ===\n\n";
        $this->db = new Database();
    }
    
    public function runAllTests() {
        // Setup test data
        if (!$this->setupTestData()) {
            echo "✗ Failed to setup test data. Aborting tests.\n";
            return false;
        }
        
        // Test controller instantiation
        $this->testControllerInstantiation();
        
        // Test input validation
        $this->testInputValidation();
        
        // Test optimization execution (integration test)
        $this->testOptimizationExecution();
        
        // Cleanup test data
        $this->cleanupTestData();
        
        echo "\n=== Test Summary ===\n";
        echo "Passed: {$this->testsPassed}\n";
        echo "Failed: {$this->testsFailed}\n";
        
        return $this->testsFailed === 0;
    }
    
    private function setupTestData() {
        echo "\nSetting up test data...\n";
        
        try {
            // Create test sheet
            $sheet = new Sheet($this->db);
            $sheet->materialType = 'Test Steel';
            $sheet->thickness = 5.0;
            $sheet->length = 2000;
            $sheet->width = 1000;
            $sheet->unit = 'mm';
            $sheet->activeStatus = 1;
            $this->testSheetId = $sheet->create();
            echo "✓ Created test sheet (ID: {$this->testSheetId})\n";
            
            // Create test pieces
            $piece1 = new CutPiece($this->db);
            $piece1->pieceCode = 'TEST-P1';
            $piece1->length = 300;
            $piece1->width = 200;
            $piece1->rotationAllowed = 1;
            $piece1->unit = 'mm';
            $piece1->activeStatus = 1;
            $this->testPieceIds[] = $piece1->create();
            
            $piece2 = new CutPiece($this->db);
            $piece2->pieceCode = 'TEST-P2';
            $piece2->length = 250;
            $piece2->width = 150;
            $piece2->rotationAllowed = 1;
            $piece2->unit = 'mm';
            $piece2->activeStatus = 1;
            $this->testPieceIds[] = $piece2->create();
            
            echo "✓ Created test pieces (IDs: " . implode(', ', $this->testPieceIds) . ")\n";
            
            // Create test kerf
            $kerf = new Kerf($this->db);
            $kerf->materialType = 'Test Steel';
            $kerf->kerfWidth = 3.0;
            $kerf->unit = 'mm';
            $this->testKerfId = $kerf->create();
            echo "✓ Created test kerf (ID: {$this->testKerfId})\n";
            
            return true;
        } catch (Exception $e) {
            echo "✗ Setup error: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    private function cleanupTestData() {
        echo "\nCleaning up test data...\n";
        
        try {
            // Delete in correct order to respect foreign key constraints
            
            // 1. Delete ScenarioPlacements (child of Scenarios)
            $query = "DELETE sp FROM ScenarioPlacements sp
                      INNER JOIN Scenarios s ON sp.ScenarioID = s.ScenarioID
                      INNER JOIN OptimizationRuns r ON s.RunID = r.RunID
                      WHERE r.SheetID = :sheetId";
            $this->db->execute($query, ['sheetId' => $this->testSheetId]);
            
            // 2. Delete Scenarios (child of OptimizationRuns)
            $query = "DELETE s FROM Scenarios s
                      INNER JOIN OptimizationRuns r ON s.RunID = r.RunID
                      WHERE r.SheetID = :sheetId";
            $this->db->execute($query, ['sheetId' => $this->testSheetId]);
            
            // 3. Delete OptimizationInputPieces (child of OptimizationRuns)
            $query = "DELETE oip FROM OptimizationInputPieces oip
                      INNER JOIN OptimizationRuns r ON oip.RunID = r.RunID
                      WHERE r.SheetID = :sheetId";
            $this->db->execute($query, ['sheetId' => $this->testSheetId]);
            
            // 4. Delete OptimizationRuns
            $query = "DELETE FROM OptimizationRuns WHERE SheetID = :sheetId";
            $this->db->execute($query, ['sheetId' => $this->testSheetId]);
            
            // 5. Delete test sheet
            $sheet = new Sheet($this->db);
            $sheet->delete($this->testSheetId);
            
            // 6. Delete test pieces
            $piece = new CutPiece($this->db);
            foreach ($this->testPieceIds as $pieceId) {
                $piece->delete($pieceId);
            }
            
            // 7. Delete test kerf
            $kerf = new Kerf($this->db);
            $kerf->delete($this->testKerfId);
            
            echo "✓ Test data cleaned up\n";
        } catch (Exception $e) {
            echo "✗ Cleanup error: " . $e->getMessage() . "\n";
        }
    }
    
    private function testControllerInstantiation() {
        echo "\nTest: Controller Instantiation\n";
        
        try {
            $controller = new OptimizationController();
            if ($controller instanceof OptimizationController) {
                echo "✓ OptimizationController instantiated successfully\n";
                $this->testsPassed++;
            } else {
                echo "✗ OptimizationController instantiation failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Controller instantiation error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testInputValidation() {
        echo "\nTest: Input Validation\n";
        
        // Test missing sheetId
        $this->testValidationCase(
            'Missing sheetId',
            [
                'pieces' => [['pieceId' => 1, 'quantity' => 5]],
                'kerfId' => 1,
                'mode' => 'minimize_wastage'
            ],
            'sheetId'
        );
        
        // Test invalid sheetId
        $this->testValidationCase(
            'Invalid sheetId',
            [
                'sheetId' => 'invalid',
                'pieces' => [['pieceId' => 1, 'quantity' => 5]],
                'kerfId' => 1,
                'mode' => 'minimize_wastage'
            ],
            'sheetId'
        );
        
        // Test missing pieces
        $this->testValidationCase(
            'Missing pieces',
            [
                'sheetId' => 1,
                'kerfId' => 1,
                'mode' => 'minimize_wastage'
            ],
            'pieces'
        );
        
        // Test empty pieces array
        $this->testValidationCase(
            'Empty pieces array',
            [
                'sheetId' => 1,
                'pieces' => [],
                'kerfId' => 1,
                'mode' => 'minimize_wastage'
            ],
            'pieces'
        );
        
        // Test invalid piece quantity
        $this->testValidationCase(
            'Invalid piece quantity',
            [
                'sheetId' => 1,
                'pieces' => [['pieceId' => 1, 'quantity' => -5]],
                'kerfId' => 1,
                'mode' => 'minimize_wastage'
            ],
            'pieces[0].quantity'
        );
        
        // Test missing kerfId
        $this->testValidationCase(
            'Missing kerfId',
            [
                'sheetId' => 1,
                'pieces' => [['pieceId' => 1, 'quantity' => 5]],
                'mode' => 'minimize_wastage'
            ],
            'kerfId'
        );
        
        // Test invalid mode
        $this->testValidationCase(
            'Invalid mode',
            [
                'sheetId' => 1,
                'pieces' => [['pieceId' => 1, 'quantity' => 5]],
                'kerfId' => 1,
                'mode' => 'invalid_mode'
            ],
            'mode'
        );
    }
    
    private function testValidationCase($testName, $input, $expectedErrorKey) {
        try {
            // Use reflection to access private method
            $controller = new OptimizationController();
            $reflection = new ReflectionClass($controller);
            $method = $reflection->getMethod('validateInput');
            $method->setAccessible(true);
            
            $errors = $method->invoke($controller, $input);
            
            if (isset($errors[$expectedErrorKey])) {
                echo "✓ Validation test passed: $testName\n";
                $this->testsPassed++;
            } else {
                echo "✗ Validation test failed: $testName (expected error key: $expectedErrorKey)\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Validation test error ($testName): " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testOptimizationExecution() {
        echo "\nTest: Optimization Execution (Integration)\n";
        
        try {
            // Prepare valid optimization input
            $input = [
                'sheetId' => $this->testSheetId,
                'pieces' => [
                    ['pieceId' => $this->testPieceIds[0], 'quantity' => 3],
                    ['pieceId' => $this->testPieceIds[1], 'quantity' => 2]
                ],
                'kerfId' => $this->testKerfId,
                'mode' => 'minimize_wastage'
            ];
            
            // Use reflection to access private methods
            $controller = new OptimizationController();
            $reflection = new ReflectionClass($controller);
            
            // Test validateInput
            $validateMethod = $reflection->getMethod('validateInput');
            $validateMethod->setAccessible(true);
            $errors = $validateMethod->invoke($controller, $input);
            
            if (empty($errors)) {
                echo "✓ Input validation passed for valid input\n";
                $this->testsPassed++;
            } else {
                echo "✗ Input validation failed for valid input: " . json_encode($errors) . "\n";
                $this->testsFailed++;
                return;
            }
            
            // Test fetchSheetData
            $fetchSheetMethod = $reflection->getMethod('fetchSheetData');
            $fetchSheetMethod->setAccessible(true);
            $sheetData = $fetchSheetMethod->invoke($controller, $this->testSheetId);
            
            if ($sheetData && isset($sheetData['Length']) && $sheetData['Length'] == 2000) {
                echo "✓ Sheet data fetched successfully\n";
                $this->testsPassed++;
            } else {
                echo "✗ Sheet data fetch failed\n";
                $this->testsFailed++;
            }
            
            // Test fetchKerfData
            $fetchKerfMethod = $reflection->getMethod('fetchKerfData');
            $fetchKerfMethod->setAccessible(true);
            $kerfData = $fetchKerfMethod->invoke($controller, $this->testKerfId);
            
            if ($kerfData && isset($kerfData['KerfWidth']) && $kerfData['KerfWidth'] == 3.0) {
                echo "✓ Kerf data fetched successfully\n";
                $this->testsPassed++;
            } else {
                echo "✗ Kerf data fetch failed\n";
                $this->testsFailed++;
            }
            
            // Test fetchPiecesData
            $fetchPiecesMethod = $reflection->getMethod('fetchPiecesData');
            $fetchPiecesMethod->setAccessible(true);
            $piecesData = $fetchPiecesMethod->invoke($controller, $input['pieces']);
            
            if (is_array($piecesData) && count($piecesData) == 2) {
                echo "✓ Pieces data fetched successfully\n";
                $this->testsPassed++;
            } else {
                echo "✗ Pieces data fetch failed\n";
                $this->testsFailed++;
            }
            
            // Test full optimization execution
            echo "\nExecuting full optimization...\n";
            
            // Generate scenarios
            $generator = new ScenarioGenerator($sheetData, $piecesData, $kerfData['KerfWidth']);
            $scenarios = $generator->generateScenarios();
            
            if (!empty($scenarios)) {
                echo "✓ Scenarios generated successfully (count: " . count($scenarios) . ")\n";
                $this->testsPassed++;
                
                // Test storing results
                $storeMethod = $reflection->getMethod('storeOptimizationResults');
                $storeMethod->setAccessible(true);
                $runId = $storeMethod->invoke($controller, $this->testSheetId, $this->testKerfId, 'minimize_wastage', $input['pieces'], $scenarios);
                
                if ($runId > 0) {
                    echo "✓ Optimization results stored successfully (RunID: $runId)\n";
                    $this->testsPassed++;
                    
                    // Verify database records
                    $this->verifyDatabaseRecords($runId, $scenarios);
                } else {
                    echo "✗ Failed to store optimization results\n";
                    $this->testsFailed++;
                }
            } else {
                echo "✗ No scenarios generated\n";
                $this->testsFailed++;
            }
            
        } catch (Exception $e) {
            echo "✗ Optimization execution test error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function verifyDatabaseRecords($runId, $scenarios) {
        echo "\nVerifying database records...\n";
        
        try {
            // Verify OptimizationRuns record
            $runQuery = "SELECT * FROM OptimizationRuns WHERE RunID = :runId";
            $runRecord = $this->db->fetchOne($runQuery, ['runId' => $runId]);
            
            if ($runRecord) {
                echo "✓ OptimizationRuns record exists\n";
                $this->testsPassed++;
            } else {
                echo "✗ OptimizationRuns record not found\n";
                $this->testsFailed++;
            }
            
            // Verify OptimizationInputPieces records
            $inputQuery = "SELECT COUNT(*) as count FROM OptimizationInputPieces WHERE RunID = :runId";
            $inputCount = $this->db->fetchOne($inputQuery, ['runId' => $runId]);
            
            if ($inputCount && $inputCount['count'] == 2) {
                echo "✓ OptimizationInputPieces records exist (count: 2)\n";
                $this->testsPassed++;
            } else {
                echo "✗ OptimizationInputPieces records incorrect\n";
                $this->testsFailed++;
            }
            
            // Verify Scenarios records
            $scenarioQuery = "SELECT COUNT(*) as count FROM Scenarios WHERE RunID = :runId";
            $scenarioCount = $this->db->fetchOne($scenarioQuery, ['runId' => $runId]);
            
            if ($scenarioCount && $scenarioCount['count'] > 0) {
                echo "✓ Scenarios records exist (count: {$scenarioCount['count']})\n";
                $this->testsPassed++;
            } else {
                echo "✗ Scenarios records not found\n";
                $this->testsFailed++;
            }
            
            // Verify ScenarioPlacements records
            $placementQuery = "SELECT COUNT(*) as count FROM ScenarioPlacements sp
                               INNER JOIN Scenarios s ON sp.ScenarioID = s.ScenarioID
                               WHERE s.RunID = :runId";
            $placementCount = $this->db->fetchOne($placementQuery, ['runId' => $runId]);
            
            if ($placementCount && $placementCount['count'] > 0) {
                echo "✓ ScenarioPlacements records exist (count: {$placementCount['count']})\n";
                $this->testsPassed++;
            } else {
                echo "✗ ScenarioPlacements records not found\n";
                $this->testsFailed++;
            }
            
        } catch (Exception $e) {
            echo "✗ Database verification error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
}

// Run tests
$test = new OptimizationControllerTest();
$success = $test->runAllTests();

exit($success ? 0 : 1);
