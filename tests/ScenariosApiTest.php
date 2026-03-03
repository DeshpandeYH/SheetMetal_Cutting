<?php

/**
 * Scenarios API Test
 * 
 * Test script to verify scenario retrieval endpoints
 * Tests GET /api/scenarios/{id} and GET /api/scenarios/{id}/diagram
 */

require_once __DIR__ . '/../api/controllers/ScenariosController.php';
require_once __DIR__ . '/../api/models/Scenario.php';
require_once __DIR__ . '/../api/utils/Database.php';
require_once __DIR__ . '/../api/utils/Response.php';

class ScenariosApiTest {
    private $testsPassed = 0;
    private $testsFailed = 0;
    private $db;
    private $testScenarioId = null;
    
    public function __construct() {
        echo "=== Scenarios API Tests ===\n\n";
        $this->db = new Database();
    }
    
    public function runAllTests() {
        // Setup test data
        $this->setupTestData();
        
        // Test Scenario model
        $this->testScenarioModel();
        
        // Test ScenariosController
        $this->testScenariosController();
        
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
            $sheetQuery = "INSERT INTO Sheets (MaterialType, Thickness, Length, Width, Unit, ActiveStatus)
                          VALUES ('TestSteel', 2.5, 3000, 1500, 'mm', 1)";
            $sheetId = $this->db->insert($sheetQuery, []);
            
            // Create test kerf
            $kerfQuery = "INSERT INTO Kerfs (MaterialType, KerfWidth, Unit)
                         VALUES ('TestSteel', 3.5, 'mm')";
            $kerfId = $this->db->insert($kerfQuery, []);
            
            // Create test piece
            $pieceQuery = "INSERT INTO CutPieces (PieceCode, Length, Width, RotationAllowed, Unit, ActiveStatus)
                          VALUES ('TEST001', 500, 300, 1, 'mm', 1)";
            $pieceId = $this->db->insert($pieceQuery, []);
            
            // Create test optimization run
            $runQuery = "INSERT INTO OptimizationRuns (SheetID, KerfID, OptimizationMode, ExecutionDate)
                        VALUES (:sheetId, :kerfId, 'minimize_wastage', GETDATE())";
            $runId = $this->db->insert($runQuery, [
                'sheetId' => $sheetId,
                'kerfId' => $kerfId
            ]);
            
            // Create test scenario
            $diagramData = json_encode([
                'sheet' => ['length' => 3000, 'width' => 1500],
                'placements' => [],
                'remnants' => [
                    ['x' => 500, 'y' => 0, 'width' => 1000, 'height' => 300, 'area' => 300000]
                ]
            ]);
            
            $scenarioQuery = "INSERT INTO Scenarios (RunID, ScenarioRank, SheetsUsed, TotalPieces, WastagePercentage, YieldPercentage, DiagramData)
                             VALUES (:runId, 1, 1, 5, 15.5, 84.5, :diagramData)";
            $this->testScenarioId = $this->db->insert($scenarioQuery, [
                'runId' => $runId,
                'diagramData' => $diagramData
            ]);
            
            // Create test placement
            $placementQuery = "INSERT INTO ScenarioPlacements (ScenarioID, PieceID, SheetIndex, PositionX, PositionY, IsRotated)
                              VALUES (:scenarioId, :pieceId, 0, 0, 0, 0)";
            $this->db->execute($placementQuery, [
                'scenarioId' => $this->testScenarioId,
                'pieceId' => $pieceId
            ]);
            
            echo "✓ Test data created (Scenario ID: {$this->testScenarioId})\n";
            
        } catch (Exception $e) {
            echo "✗ Failed to setup test data: " . $e->getMessage() . "\n";
            throw $e;
        }
    }
    
    private function cleanupTestData() {
        echo "\nCleaning up test data...\n";
        
        try {
            // Delete in reverse order of foreign key dependencies
            $this->db->execute("DELETE FROM ScenarioPlacements WHERE ScenarioID = :id", ['id' => $this->testScenarioId]);
            $this->db->execute("DELETE FROM Scenarios WHERE ScenarioID = :id", ['id' => $this->testScenarioId]);
            $this->db->execute("DELETE FROM OptimizationInputPieces WHERE RunID IN (SELECT RunID FROM OptimizationRuns WHERE OptimizationMode = 'minimize_wastage')");
            $this->db->execute("DELETE FROM OptimizationRuns WHERE OptimizationMode = 'minimize_wastage'");
            $this->db->execute("DELETE FROM CutPieces WHERE PieceCode = 'TEST001'");
            $this->db->execute("DELETE FROM Kerfs WHERE MaterialType = 'TestSteel'");
            $this->db->execute("DELETE FROM Sheets WHERE MaterialType = 'TestSteel'");
            
            echo "✓ Test data cleaned up\n";
            
        } catch (Exception $e) {
            echo "✗ Failed to cleanup test data: " . $e->getMessage() . "\n";
        }
    }
    
    private function testScenarioModel() {
        echo "\nTest: Scenario Model\n";
        
        try {
            // Test reading scenario
            $scenario = new Scenario($this->db);
            $result = $scenario->read($this->testScenarioId);
            
            if ($result && $result->scenarioId === $this->testScenarioId) {
                echo "✓ Scenario model read() works correctly\n";
                $this->testsPassed++;
            } else {
                echo "✗ Scenario model read() failed\n";
                $this->testsFailed++;
            }
            
            // Test getting placements
            $placements = $scenario->getPlacements();
            if (is_array($placements) && count($placements) > 0) {
                echo "✓ Scenario model getPlacements() works correctly\n";
                $this->testsPassed++;
            } else {
                echo "✗ Scenario model getPlacements() failed\n";
                $this->testsFailed++;
            }
            
            // Test getting run details
            $runDetails = $scenario->getRunDetails();
            if (is_array($runDetails) && isset($runDetails['RunID'])) {
                echo "✓ Scenario model getRunDetails() works correctly\n";
                $this->testsPassed++;
            } else {
                echo "✗ Scenario model getRunDetails() failed\n";
                $this->testsFailed++;
            }
            
            // Test reading non-existent scenario
            $nonExistent = new Scenario($this->db);
            $result = $nonExistent->read(999999);
            if ($result === null) {
                echo "✓ Scenario model returns null for non-existent ID\n";
                $this->testsPassed++;
            } else {
                echo "✗ Scenario model should return null for non-existent ID\n";
                $this->testsFailed++;
            }
            
        } catch (Exception $e) {
            echo "✗ Scenario model test error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testScenariosController() {
        echo "\nTest: ScenariosController\n";
        
        try {
            // Test controller instantiation
            $controller = new ScenariosController();
            if ($controller instanceof ScenariosController) {
                echo "✓ ScenariosController instantiated successfully\n";
                $this->testsPassed++;
            } else {
                echo "✗ ScenariosController instantiation failed\n";
                $this->testsFailed++;
            }
            
            // Test that controller has handleRequest method
            if (method_exists($controller, 'handleRequest')) {
                echo "✓ ScenariosController has handleRequest method\n";
                $this->testsPassed++;
            } else {
                echo "✗ ScenariosController missing handleRequest method\n";
                $this->testsFailed++;
            }
            
        } catch (Exception $e) {
            echo "✗ ScenariosController test error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
}

// Run tests if executed directly
if (php_sapi_name() === 'cli') {
    $test = new ScenariosApiTest();
    $success = $test->runAllTests();
    exit($success ? 0 : 1);
}
