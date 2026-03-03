<?php

/**
 * Run All Tests Script
 * 
 * Executes all test suites and provides a summary
 */

echo "=== Sheet Metal Cutting Optimization - Test Suite ===\n\n";

$testFiles = [
    'tests/DatabaseTest.php' => 'Database Utility Tests',
    'tests/ModelTest.php' => 'Model Classes Tests',
    'tests/ApiTest.php' => 'API Controllers Tests',
    'tests/NestingEngineTest.php' => 'Nesting Engine Tests',
    'tests/ScenarioGeneratorTest.php' => 'Scenario Generator Tests',
    'tests/OptimizationControllerTest.php' => 'Optimization Controller Tests',
    'tests/ScenariosApiTest.php' => 'Scenarios API Tests'
];

$totalPassed = 0;
$totalFailed = 0;
$allTestsPassed = true;

foreach ($testFiles as $file => $description) {
    echo "Running: $description\n";
    echo str_repeat('-', 60) . "\n";
    
    // Execute the test file
    $output = [];
    $returnCode = 0;
    $phpPath = PHP_BINARY; // Use the current PHP binary path
    exec("\"$phpPath\" $file 2>&1", $output, $returnCode);
    
    // Parse output for pass/fail counts
    $outputText = implode("\n", $output);
    echo $outputText . "\n\n";
    
    // Extract test counts from output
    if (preg_match('/Passed: (\d+)/', $outputText, $passedMatches)) {
        $passed = (int)$passedMatches[1];
        $totalPassed += $passed;
    }
    
    if (preg_match('/Failed: (\d+)/', $outputText, $failedMatches)) {
        $failed = (int)$failedMatches[1];
        $totalFailed += $failed;
        if ($failed > 0) {
            $allTestsPassed = false;
        }
    }
    
    echo "\n";
}

echo "=== Overall Test Summary ===\n";
echo "Total Tests Passed: $totalPassed\n";
echo "Total Tests Failed: $totalFailed\n";

if ($allTestsPassed) {
    echo "\n✓ ALL TESTS PASSED!\n";
    echo "\nThe master data layer, nesting engine, and scenario generator are working correctly:\n";
    echo "  ✓ Database connection and utility class\n";
    echo "  ✓ Sheet, CutPiece, and Kerf models with validation\n";
    echo "  ✓ CRUD operations (Create, Read, Update, Delete)\n";
    echo "  ✓ API controllers and response formatting\n";
    echo "  ✓ Nesting engine with FFDH bin-packing algorithm\n";
    echo "  ✓ Scenario generator with multiple optimization strategies\n";
    echo "\nYou can proceed to the next task!\n";
    exit(0);
} else {
    echo "\n✗ SOME TESTS FAILED\n";
    echo "Please review the errors above and fix the issues.\n";
    exit(1);
}
