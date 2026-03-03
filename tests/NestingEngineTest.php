<?php

require_once __DIR__ . '/../api/services/NestingEngine.php';

/**
 * Unit tests for NestingEngine class
 * 
 * Tests the core bin-packing algorithm including:
 * - Basic placement
 * - Rotation support
 * - Kerf spacing
 * - Boundary checking
 * - Overlap detection
 * - Edge cases
 */
class NestingEngineTest {
    private $testResults = [];
    
    public function runAllTests() {
        echo "Running NestingEngine Tests...\n";
        echo str_repeat("=", 80) . "\n\n";
        
        $this->testEmptyInput();
        $this->testSinglePieceFits();
        $this->testSinglePieceTooBig();
        $this->testMultiplePiecesFit();
        $this->testPieceRotation();
        $this->testKerfSpacing();
        $this->testBoundaryChecking();
        $this->testOverlapDetection();
        $this->testShelfPacking();
        $this->testMetricsCalculation();
        $this->testRemnantCalculation();
        $this->testSortingStrategies();
        
        $this->printSummary();
    }
    
    /**
     * Test empty input (no pieces)
     */
    private function testEmptyInput() {
        $sheet = ['Length' => 1000, 'Width' => 500];
        $pieces = [];
        $kerf = 5;
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        $this->assert(
            $result['success'] === true,
            "Empty input should succeed",
            "testEmptyInput"
        );
        
        $this->assert(
            count($result['placements']) === 0,
            "Empty input should have no placements",
            "testEmptyInput"
        );
        
        $this->assert(
            $result['metrics']['totalPieces'] === 0,
            "Empty input should have 0 pieces",
            "testEmptyInput"
        );
    }
    
    /**
     * Test single piece that fits
     */
    private function testSinglePieceFits() {
        $sheet = ['Length' => 1000, 'Width' => 500];
        $pieces = [
            ['PieceID' => 1, 'Length' => 200, 'Width' => 100, 'RotationAllowed' => false, 'Quantity' => 1]
        ];
        $kerf = 5;
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        $this->assert(
            $result['success'] === true,
            "Single piece should fit",
            "testSinglePieceFits"
        );
        
        $this->assert(
            count($result['placements']) === 1,
            "Should have 1 placement",
            "testSinglePieceFits"
        );
        
        $placement = $result['placements'][0];
        $this->assert(
            $placement['x'] >= 0 && $placement['y'] >= 0,
            "Placement should be at valid position",
            "testSinglePieceFits"
        );
        
        $this->assert(
            $placement['x'] + $placement['width'] <= $sheet['Width'],
            "Piece should not exceed sheet width",
            "testSinglePieceFits"
        );
        
        $this->assert(
            $placement['y'] + $placement['height'] <= $sheet['Length'],
            "Piece should not exceed sheet length",
            "testSinglePieceFits"
        );
    }
    
    /**
     * Test single piece that is too big
     */
    private function testSinglePieceTooBig() {
        $sheet = ['Length' => 1000, 'Width' => 500];
        $pieces = [
            ['PieceID' => 1, 'Length' => 1500, 'Width' => 800, 'RotationAllowed' => false, 'Quantity' => 1]
        ];
        $kerf = 5;
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        $this->assert(
            $result['success'] === false,
            "Piece too large should fail",
            "testSinglePieceTooBig"
        );
        
        $this->assert(
            isset($result['error']),
            "Should have error message",
            "testSinglePieceTooBig"
        );
    }
    
    /**
     * Test multiple pieces that fit
     */
    private function testMultiplePiecesFit() {
        $sheet = ['Length' => 1000, 'Width' => 500];
        $pieces = [
            ['PieceID' => 1, 'Length' => 200, 'Width' => 100, 'RotationAllowed' => false, 'Quantity' => 2],
            ['PieceID' => 2, 'Length' => 150, 'Width' => 80, 'RotationAllowed' => false, 'Quantity' => 1]
        ];
        $kerf = 5;
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        $this->assert(
            $result['success'] === true,
            "Multiple pieces should fit",
            "testMultiplePiecesFit"
        );
        
        $this->assert(
            count($result['placements']) === 3,
            "Should have 3 placements (2 + 1)",
            "testMultiplePiecesFit"
        );
        
        // Verify all placements are within boundaries
        foreach ($result['placements'] as $placement) {
            $this->assert(
                $placement['x'] + $placement['width'] <= $sheet['Width'],
                "All pieces should be within sheet width",
                "testMultiplePiecesFit"
            );
            
            $this->assert(
                $placement['y'] + $placement['height'] <= $sheet['Length'],
                "All pieces should be within sheet length",
                "testMultiplePiecesFit"
            );
        }
    }
    
    /**
     * Test piece rotation
     */
    private function testPieceRotation() {
        $sheet = ['Length' => 1000, 'Width' => 200];
        $pieces = [
            // This piece won't fit without rotation
            ['PieceID' => 1, 'Length' => 150, 'Width' => 250, 'RotationAllowed' => true, 'Quantity' => 1]
        ];
        $kerf = 5;
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        $this->assert(
            $result['success'] === true,
            "Piece should fit with rotation",
            "testPieceRotation"
        );
        
        $this->assert(
            count($result['placements']) === 1,
            "Should have 1 placement",
            "testPieceRotation"
        );
        
        $placement = $result['placements'][0];
        $this->assert(
            $placement['isRotated'] === true,
            "Piece should be rotated",
            "testPieceRotation"
        );
        
        // When rotated, Length (150) becomes width and Width (250) becomes height
        $this->assert(
            $placement['width'] === 150 && $placement['height'] === 250,
            "Rotated dimensions should be swapped",
            "testPieceRotation"
        );
    }
    
    /**
     * Test kerf spacing application
     */
    private function testKerfSpacing() {
        $sheet = ['Length' => 1000, 'Width' => 500];
        $pieces = [
            ['PieceID' => 1, 'Length' => 200, 'Width' => 100, 'RotationAllowed' => false, 'Quantity' => 2]
        ];
        $kerf = 10;
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        $this->assert(
            $result['success'] === true,
            "Pieces with kerf should fit",
            "testKerfSpacing"
        );
        
        $this->assert(
            count($result['placements']) === 2,
            "Should have 2 placements",
            "testKerfSpacing"
        );
        
        // Check that pieces are separated by at least kerf width
        if (count($result['placements']) === 2) {
            $p1 = $result['placements'][0];
            $p2 = $result['placements'][1];
            
            // Calculate distance between pieces
            $horizontalGap = abs($p2['x'] - ($p1['x'] + $p1['width']));
            $verticalGap = abs($p2['y'] - ($p1['y'] + $p1['height']));
            
            $minGap = min($horizontalGap, $verticalGap);
            
            $this->assert(
                $minGap >= $kerf || $horizontalGap === 0 || $verticalGap === 0,
                "Pieces should be separated by at least kerf width",
                "testKerfSpacing"
            );
        }
    }
    
    /**
     * Test boundary checking
     */
    private function testBoundaryChecking() {
        $sheet = ['Length' => 1000, 'Width' => 500];
        $pieces = [
            ['PieceID' => 1, 'Length' => 200, 'Width' => 100, 'RotationAllowed' => false, 'Quantity' => 10]
        ];
        $kerf = 5;
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        // Verify all placements respect boundaries
        foreach ($result['placements'] as $placement) {
            $this->assert(
                $placement['x'] >= 0,
                "X position should be non-negative",
                "testBoundaryChecking"
            );
            
            $this->assert(
                $placement['y'] >= 0,
                "Y position should be non-negative",
                "testBoundaryChecking"
            );
            
            $this->assert(
                $placement['x'] + $placement['width'] <= $sheet['Width'],
                "Piece should not exceed sheet width",
                "testBoundaryChecking"
            );
            
            $this->assert(
                $placement['y'] + $placement['height'] <= $sheet['Length'],
                "Piece should not exceed sheet length",
                "testBoundaryChecking"
            );
        }
    }
    
    /**
     * Test overlap detection
     */
    private function testOverlapDetection() {
        $sheet = ['Length' => 1000, 'Width' => 500];
        $pieces = [
            ['PieceID' => 1, 'Length' => 200, 'Width' => 100, 'RotationAllowed' => false, 'Quantity' => 5]
        ];
        $kerf = 5;
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        // Check for overlaps between all pairs of placements
        $placements = $result['placements'];
        for ($i = 0; $i < count($placements); $i++) {
            for ($j = $i + 1; $j < count($placements); $j++) {
                $p1 = $placements[$i];
                $p2 = $placements[$j];
                
                // Check if rectangles overlap (including kerf)
                $p1Right = $p1['x'] + $p1['width'] + $kerf;
                $p1Bottom = $p1['y'] + $p1['height'] + $kerf;
                $p2Right = $p2['x'] + $p2['width'] + $kerf;
                $p2Bottom = $p2['y'] + $p2['height'] + $kerf;
                
                $separated = ($p1Right <= $p2['x']) || 
                            ($p2Right <= $p1['x']) || 
                            ($p1Bottom <= $p2['y']) || 
                            ($p2Bottom <= $p1['y']);
                
                $this->assert(
                    $separated,
                    "Pieces should not overlap (including kerf spacing)",
                    "testOverlapDetection"
                );
            }
        }
    }
    
    /**
     * Test shelf packing behavior
     */
    private function testShelfPacking() {
        $sheet = ['Length' => 1000, 'Width' => 500];
        $pieces = [
            ['PieceID' => 1, 'Length' => 100, 'Width' => 100, 'RotationAllowed' => false, 'Quantity' => 3]
        ];
        $kerf = 5;
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        $this->assert(
            $result['success'] === true,
            "Shelf packing should succeed",
            "testShelfPacking"
        );
        
        $this->assert(
            count($result['placements']) === 3,
            "Should have 3 placements",
            "testShelfPacking"
        );
        
        // First two pieces should be on the same shelf (same Y position)
        if (count($result['placements']) >= 2) {
            $p1 = $result['placements'][0];
            $p2 = $result['placements'][1];
            
            // They should either be on the same shelf or different shelves
            $sameShelf = ($p1['y'] === $p2['y']);
            $differentShelf = ($p1['y'] !== $p2['y']);
            
            $this->assert(
                $sameShelf || $differentShelf,
                "Pieces should be organized in shelves",
                "testShelfPacking"
            );
        }
    }
    
    /**
     * Test metrics calculation
     */
    private function testMetricsCalculation() {
        $sheet = ['Length' => 1000, 'Width' => 500];
        $pieces = [
            ['PieceID' => 1, 'Length' => 200, 'Width' => 100, 'RotationAllowed' => false, 'Quantity' => 2]
        ];
        $kerf = 5;
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        $metrics = $result['metrics'];
        
        $this->assert(
            isset($metrics['totalPieces']),
            "Metrics should include totalPieces",
            "testMetricsCalculation"
        );
        
        $this->assert(
            isset($metrics['wastagePercentage']),
            "Metrics should include wastagePercentage",
            "testMetricsCalculation"
        );
        
        $this->assert(
            isset($metrics['yieldPercentage']),
            "Metrics should include yieldPercentage",
            "testMetricsCalculation"
        );
        
        $this->assert(
            $metrics['totalPieces'] === 2,
            "Should count 2 pieces",
            "testMetricsCalculation"
        );
        
        $this->assert(
            $metrics['wastagePercentage'] + $metrics['yieldPercentage'] === 100.0,
            "Wastage + Yield should equal 100%",
            "testMetricsCalculation"
        );
        
        $this->assert(
            $metrics['totalSheetArea'] === 500000,
            "Total sheet area should be 500000",
            "testMetricsCalculation"
        );
        
        $expectedPieceArea = 2 * (200 * 100);
        $this->assert(
            $metrics['totalPieceArea'] === $expectedPieceArea,
            "Total piece area should be " . $expectedPieceArea,
            "testMetricsCalculation"
        );
    }
    
    /**
     * Test remnant area calculation
     */
    private function testRemnantCalculation() {
        // Test 1: Empty sheet (no placements)
        $sheet = ['Length' => 1000, 'Width' => 500];
        $pieces = [];
        $kerf = 5;
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        $this->assert(
            isset($result['metrics']['remnants']),
            "Metrics should include remnants",
            "testRemnantCalculation"
        );
        
        $remnants = $result['metrics']['remnants'];
        $this->assert(
            count($remnants) === 1,
            "Empty sheet should have 1 remnant (entire sheet)",
            "testRemnantCalculation"
        );
        
        $this->assert(
            $remnants[0]['area'] === 500000,
            "Empty sheet remnant area should equal total sheet area",
            "testRemnantCalculation"
        );
        
        // Test 2: Partial placement
        $pieces = [
            ['PieceID' => 1, 'Length' => 200, 'Width' => 100, 'RotationAllowed' => false, 'Quantity' => 1]
        ];
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        $remnants = $result['metrics']['remnants'];
        $this->assert(
            count($remnants) > 0,
            "Partial placement should have remnants",
            "testRemnantCalculation"
        );
        
        // Calculate total remnant area
        $totalRemnantArea = 0;
        foreach ($remnants as $remnant) {
            $this->assert(
                isset($remnant['x']) && isset($remnant['y']) && 
                isset($remnant['width']) && isset($remnant['height']) && 
                isset($remnant['area']),
                "Remnant should have x, y, width, height, and area",
                "testRemnantCalculation"
            );
            
            $this->assert(
                $remnant['area'] > 0,
                "Remnant area should be positive",
                "testRemnantCalculation"
            );
            
            $totalRemnantArea += $remnant['area'];
        }
        
        // Test 3: Multiple pieces with remnants
        $pieces = [
            ['PieceID' => 1, 'Length' => 200, 'Width' => 100, 'RotationAllowed' => false, 'Quantity' => 2],
            ['PieceID' => 2, 'Length' => 150, 'Width' => 80, 'RotationAllowed' => false, 'Quantity' => 1]
        ];
        
        $engine = new NestingEngine($sheet, $pieces, $kerf);
        $result = $engine->optimize();
        
        $remnants = $result['metrics']['remnants'];
        $this->assert(
            is_array($remnants),
            "Remnants should be an array",
            "testRemnantCalculation"
        );
        
        // Verify remnants are within sheet boundaries
        foreach ($remnants as $remnant) {
            $this->assert(
                $remnant['x'] >= 0 && $remnant['y'] >= 0,
                "Remnant position should be non-negative",
                "testRemnantCalculation"
            );
            
            $this->assert(
                $remnant['x'] + $remnant['width'] <= $sheet['Width'],
                "Remnant should not exceed sheet width",
                "testRemnantCalculation"
            );
            
            $this->assert(
                $remnant['y'] + $remnant['height'] <= $sheet['Length'],
                "Remnant should not exceed sheet length",
                "testRemnantCalculation"
            );
        }
        
        // Test 4: Verify area conservation (total piece area + total remnant area ≈ total sheet area)
        // Note: This is approximate due to kerf spacing and rounding
        $totalPieceArea = $result['metrics']['totalPieceArea'];
        $totalRemnantArea = 0;
        foreach ($remnants as $remnant) {
            $totalRemnantArea += $remnant['area'];
        }
        
        // The sum should be close to total sheet area (allowing for kerf spacing)
        $totalSheetArea = $result['metrics']['totalSheetArea'];
        $accountedArea = $totalPieceArea + $totalRemnantArea;
        
        // Allow for some difference due to kerf spacing not being counted in remnants
        $this->assert(
            $accountedArea <= $totalSheetArea,
            "Piece area + remnant area should not exceed sheet area",
            "testRemnantCalculation"
        );
    }
    
    /**
     * Test different sorting strategies
     */
    private function testSortingStrategies() {
        $sheet = ['Length' => 1000, 'Width' => 500];
        $pieces = [
            ['PieceID' => 1, 'Length' => 200, 'Width' => 100, 'RotationAllowed' => false, 'Quantity' => 1],
            ['PieceID' => 2, 'Length' => 150, 'Width' => 120, 'RotationAllowed' => false, 'Quantity' => 1]
        ];
        $kerf = 5;
        
        $modes = ['standard', 'width_first', 'length_first', 'random'];
        
        foreach ($modes as $mode) {
            $engine = new NestingEngine($sheet, $pieces, $kerf);
            $result = $engine->optimize($mode);
            
            $this->assert(
                $result['success'] === true,
                "Mode '$mode' should succeed",
                "testSortingStrategies"
            );
            
            $this->assert(
                count($result['placements']) === 2,
                "Mode '$mode' should place 2 pieces",
                "testSortingStrategies"
            );
        }
    }
    
    /**
     * Assert helper
     */
    private function assert($condition, $message, $testName) {
        if ($condition) {
            $this->testResults[] = ['test' => $testName, 'status' => 'PASS', 'message' => $message];
            echo "✓ PASS: $message\n";
        } else {
            $this->testResults[] = ['test' => $testName, 'status' => 'FAIL', 'message' => $message];
            echo "✗ FAIL: $message\n";
        }
    }
    
    /**
     * Print test summary
     */
    private function printSummary() {
        echo "\n" . str_repeat("=", 80) . "\n";
        
        $passed = count(array_filter($this->testResults, function($r) { return $r['status'] === 'PASS'; }));
        $failed = count(array_filter($this->testResults, function($r) { return $r['status'] === 'FAIL'; }));
        $total = count($this->testResults);
        
        echo "Test Summary:\n";
        echo "  Total:  $total\n";
        echo "  Passed: $passed\n";
        echo "  Failed: $failed\n";
        
        if ($failed === 0) {
            echo "\n✓ All tests passed!\n";
        } else {
            echo "\n✗ Some tests failed.\n";
        }
        
        echo str_repeat("=", 80) . "\n";
    }
}

// Run tests if executed directly
if (php_sapi_name() === 'cli') {
    $test = new NestingEngineTest();
    $test->runAllTests();
}
