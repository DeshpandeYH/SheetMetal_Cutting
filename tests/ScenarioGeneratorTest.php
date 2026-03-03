<?php

require_once __DIR__ . '/../api/services/ScenarioGenerator.php';

/**
 * Unit tests for ScenarioGenerator class
 * 
 * Tests scenario generation, ranking, and data structure completeness
 */
class ScenarioGeneratorTest {
    private $testsPassed = 0;
    private $testsFailed = 0;
    
    public function runAllTests() {
        echo "Running ScenarioGenerator Tests...\n";
        echo str_repeat("=", 50) . "\n\n";
        
        $this->testGenerateMultipleScenarios();
        $this->testScenarioRanking();
        $this->testScenarioDataCompleteness();
        $this->testDiagramDataStructure();
        $this->testEmptyPiecesScenario();
        $this->testSinglePieceScenario();
        $this->testMaxFiveScenariosReturned();
        
        echo "\n" . str_repeat("=", 50) . "\n";
        echo "Tests Passed: {$this->testsPassed}\n";
        echo "Tests Failed: {$this->testsFailed}\n";
        
        return $this->testsFailed === 0;
    }
    
    /**
     * Test that multiple scenarios are generated using different strategies
     */
    private function testGenerateMultipleScenarios() {
        echo "Test: Generate Multiple Scenarios\n";
        
        $sheet = [
            'Length' => 2000,
            'Width' => 1000,
            'MaterialType' => 'Steel',
            'Thickness' => 3.0
        ];
        
        $pieces = [
            [
                'PieceID' => 1,
                'Length' => 400,
                'Width' => 300,
                'RotationAllowed' => true,
                'Quantity' => 3
            ],
            [
                'PieceID' => 2,
                'Length' => 500,
                'Width' => 200,
                'RotationAllowed' => false,
                'Quantity' => 2
            ]
        ];
        
        $kerf = 5.0;
        
        $generator = new ScenarioGenerator($sheet, $pieces, $kerf);
        $scenarios = $generator->generateScenarios();
        
        // Should generate multiple scenarios (at least 1, up to 5)
        if (count($scenarios) >= 1 && count($scenarios) <= 5) {
            echo "  ✓ Generated " . count($scenarios) . " scenarios\n";
            $this->testsPassed++;
        } else {
            echo "  ✗ Expected 1-5 scenarios, got " . count($scenarios) . "\n";
            $this->testsFailed++;
        }
        
        // Each scenario should have a unique strategy
        $strategies = array_column($scenarios, 'strategy');
        if (count($strategies) === count(array_unique($strategies))) {
            echo "  ✓ All scenarios have unique strategies\n";
            $this->testsPassed++;
        } else {
            echo "  ✗ Duplicate strategies found\n";
            $this->testsFailed++;
        }
        
        echo "\n";
    }
    
    /**
     * Test that scenarios are ranked correctly
     */
    private function testScenarioRanking() {
        echo "Test: Scenario Ranking\n";
        
        $sheet = [
            'Length' => 1500,
            'Width' => 800,
            'MaterialType' => 'Aluminum',
            'Thickness' => 2.0
        ];
        
        $pieces = [
            [
                'PieceID' => 1,
                'Length' => 300,
                'Width' => 200,
                'RotationAllowed' => true,
                'Quantity' => 5
            ]
        ];
        
        $kerf = 3.0;
        
        $generator = new ScenarioGenerator($sheet, $pieces, $kerf);
        $scenarios = $generator->generateScenarios();
        
        // Check that scenarios are ranked (have scenarioRank field)
        $allRanked = true;
        foreach ($scenarios as $scenario) {
            if (!isset($scenario['scenarioRank'])) {
                $allRanked = false;
                break;
            }
        }
        
        if ($allRanked) {
            echo "  ✓ All scenarios have rank assigned\n";
            $this->testsPassed++;
        } else {
            echo "  ✗ Some scenarios missing rank\n";
            $this->testsFailed++;
        }
        
        // Check that ranks are sequential starting from 1
        $ranks = array_column($scenarios, 'scenarioRank');
        $expectedRanks = range(1, count($scenarios));
        
        if ($ranks === $expectedRanks) {
            echo "  ✓ Ranks are sequential (1, 2, 3...)\n";
            $this->testsPassed++;
        } else {
            echo "  ✗ Ranks are not sequential\n";
            $this->testsFailed++;
        }
        
        // Check that scenarios are sorted by wastage (rank 1 should have lowest wastage)
        $wastages = array_column($scenarios, 'wastagePercentage');
        $sortedWastages = $wastages;
        sort($sortedWastages);
        
        if ($wastages === $sortedWastages) {
            echo "  ✓ Scenarios sorted by wastage percentage\n";
            $this->testsPassed++;
        } else {
            echo "  ✗ Scenarios not properly sorted by wastage\n";
            $this->testsFailed++;
        }
        
        echo "\n";
    }
    
    /**
     * Test that scenario data includes all required fields
     */
    private function testScenarioDataCompleteness() {
        echo "Test: Scenario Data Completeness\n";
        
        $sheet = [
            'Length' => 1000,
            'Width' => 600,
            'MaterialType' => 'Steel',
            'Thickness' => 1.5
        ];
        
        $pieces = [
            [
                'PieceID' => 1,
                'Length' => 200,
                'Width' => 150,
                'RotationAllowed' => false,
                'Quantity' => 2
            ]
        ];
        
        $kerf = 2.0;
        
        $generator = new ScenarioGenerator($sheet, $pieces, $kerf);
        $scenarios = $generator->generateScenarios();
        
        $requiredFields = [
            'strategy',
            'strategyName',
            'sheetsUsed',
            'totalPieces',
            'wastagePercentage',
            'yieldPercentage',
            'placements',
            'remnants',
            'diagramData',
            'scenarioRank'
        ];
        
        $allComplete = true;
        foreach ($scenarios as $scenario) {
            foreach ($requiredFields as $field) {
                if (!isset($scenario[$field])) {
                    echo "  ✗ Missing field: $field\n";
                    $allComplete = false;
                    break 2;
                }
            }
        }
        
        if ($allComplete) {
            echo "  ✓ All scenarios have required fields\n";
            $this->testsPassed++;
        } else {
            $this->testsFailed++;
        }
        
        // Check that diagramData is valid JSON
        $validJson = true;
        foreach ($scenarios as $scenario) {
            $decoded = json_decode($scenario['diagramData'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $validJson = false;
                break;
            }
        }
        
        if ($validJson) {
            echo "  ✓ All diagramData fields contain valid JSON\n";
            $this->testsPassed++;
        } else {
            echo "  ✗ Invalid JSON in diagramData\n";
            $this->testsFailed++;
        }
        
        echo "\n";
    }
    
    /**
     * Test diagram data structure
     */
    private function testDiagramDataStructure() {
        echo "Test: Diagram Data Structure\n";
        
        $sheet = [
            'Length' => 1200,
            'Width' => 800,
            'MaterialType' => 'Aluminum',
            'Thickness' => 2.5
        ];
        
        $pieces = [
            [
                'PieceID' => 1,
                'Length' => 300,
                'Width' => 250,
                'RotationAllowed' => true,
                'Quantity' => 2
            ]
        ];
        
        $kerf = 4.0;
        
        $generator = new ScenarioGenerator($sheet, $pieces, $kerf);
        $scenarios = $generator->generateScenarios();
        
        if (empty($scenarios)) {
            echo "  ✗ No scenarios generated\n";
            $this->testsFailed++;
            echo "\n";
            return;
        }
        
        $diagramData = json_decode($scenarios[0]['diagramData'], true);
        
        // Check required diagram data fields
        $requiredDiagramFields = ['sheet', 'placements', 'remnants', 'kerf', 'metrics'];
        $allPresent = true;
        
        foreach ($requiredDiagramFields as $field) {
            if (!isset($diagramData[$field])) {
                echo "  ✗ Missing diagram field: $field\n";
                $allPresent = false;
            }
        }
        
        if ($allPresent) {
            echo "  ✓ Diagram data has all required fields\n";
            $this->testsPassed++;
        } else {
            $this->testsFailed++;
        }
        
        // Check sheet data structure
        if (isset($diagramData['sheet']['width']) && 
            isset($diagramData['sheet']['length'])) {
            echo "  ✓ Sheet dimensions present in diagram data\n";
            $this->testsPassed++;
        } else {
            echo "  ✗ Sheet dimensions missing in diagram data\n";
            $this->testsFailed++;
        }
        
        // Check placements structure
        if (is_array($diagramData['placements']) && 
            count($diagramData['placements']) > 0) {
            $placement = $diagramData['placements'][0];
            $requiredPlacementFields = ['pieceId', 'x', 'y', 'width', 'height', 'isRotated'];
            $placementComplete = true;
            
            foreach ($requiredPlacementFields as $field) {
                if (!isset($placement[$field])) {
                    $placementComplete = false;
                    break;
                }
            }
            
            if ($placementComplete) {
                echo "  ✓ Placement data structure is complete\n";
                $this->testsPassed++;
            } else {
                echo "  ✗ Placement data structure incomplete\n";
                $this->testsFailed++;
            }
        }
        
        echo "\n";
    }
    
    /**
     * Test scenario generation with empty pieces
     */
    private function testEmptyPiecesScenario() {
        echo "Test: Empty Pieces Scenario\n";
        
        $sheet = [
            'Length' => 1000,
            'Width' => 500,
            'MaterialType' => 'Steel',
            'Thickness' => 2.0
        ];
        
        $pieces = [];
        $kerf = 3.0;
        
        $generator = new ScenarioGenerator($sheet, $pieces, $kerf);
        $scenarios = $generator->generateScenarios();
        
        // Should still generate scenarios (with 0 pieces)
        if (count($scenarios) > 0) {
            echo "  ✓ Scenarios generated for empty pieces\n";
            $this->testsPassed++;
            
            // Check that totalPieces is 0
            if ($scenarios[0]['totalPieces'] === 0) {
                echo "  ✓ Total pieces is 0\n";
                $this->testsPassed++;
            } else {
                echo "  ✗ Total pieces should be 0\n";
                $this->testsFailed++;
            }
        } else {
            echo "  ✗ No scenarios generated for empty pieces\n";
            $this->testsFailed++;
        }
        
        echo "\n";
    }
    
    /**
     * Test scenario generation with single piece
     */
    private function testSinglePieceScenario() {
        echo "Test: Single Piece Scenario\n";
        
        $sheet = [
            'Length' => 1000,
            'Width' => 800,
            'MaterialType' => 'Aluminum',
            'Thickness' => 1.5
        ];
        
        $pieces = [
            [
                'PieceID' => 1,
                'Length' => 200,
                'Width' => 150,
                'RotationAllowed' => false,
                'Quantity' => 1
            ]
        ];
        
        $kerf = 2.0;
        
        $generator = new ScenarioGenerator($sheet, $pieces, $kerf);
        $scenarios = $generator->generateScenarios();
        
        if (count($scenarios) > 0) {
            echo "  ✓ Scenarios generated for single piece\n";
            $this->testsPassed++;
            
            // All scenarios should have exactly 1 piece
            $allHaveOnePiece = true;
            foreach ($scenarios as $scenario) {
                if ($scenario['totalPieces'] !== 1) {
                    $allHaveOnePiece = false;
                    break;
                }
            }
            
            if ($allHaveOnePiece) {
                echo "  ✓ All scenarios have exactly 1 piece\n";
                $this->testsPassed++;
            } else {
                echo "  ✗ Some scenarios don't have exactly 1 piece\n";
                $this->testsFailed++;
            }
        } else {
            echo "  ✗ No scenarios generated for single piece\n";
            $this->testsFailed++;
        }
        
        echo "\n";
    }
    
    /**
     * Test that maximum 5 scenarios are returned
     */
    private function testMaxFiveScenariosReturned() {
        echo "Test: Maximum 5 Scenarios Returned\n";
        
        $sheet = [
            'Length' => 2000,
            'Width' => 1500,
            'MaterialType' => 'Steel',
            'Thickness' => 3.0
        ];
        
        $pieces = [
            [
                'PieceID' => 1,
                'Length' => 300,
                'Width' => 200,
                'RotationAllowed' => true,
                'Quantity' => 10
            ]
        ];
        
        $kerf = 5.0;
        
        $generator = new ScenarioGenerator($sheet, $pieces, $kerf);
        $scenarios = $generator->generateScenarios();
        
        if (count($scenarios) <= 5) {
            echo "  ✓ Returned " . count($scenarios) . " scenarios (max 5)\n";
            $this->testsPassed++;
        } else {
            echo "  ✗ Returned " . count($scenarios) . " scenarios (should be max 5)\n";
            $this->testsFailed++;
        }
        
        echo "\n";
    }
}

// Run tests if executed directly
if (basename(__FILE__) === basename($_SERVER['PHP_SELF'])) {
    $tester = new ScenarioGeneratorTest();
    $success = $tester->runAllTests();
    exit($success ? 0 : 1);
}
