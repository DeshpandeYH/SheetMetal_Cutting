<?php

/**
 * Create Database Schema Script
 * 
 * This script reads the schema.sql file and executes it to create all tables
 */

require_once __DIR__ . '/../api/utils/Database.php';

echo "=== Creating Database Schema ===\n\n";

// Read the schema SQL file
$schemaFile = __DIR__ . '/schema.sql';
if (!file_exists($schemaFile)) {
    echo "✗ Error: schema.sql file not found at: $schemaFile\n";
    exit(1);
}

$sql = file_get_contents($schemaFile);
if ($sql === false) {
    echo "✗ Error: Could not read schema.sql file\n";
    exit(1);
}

echo "✓ Schema file loaded\n";

// Connect to database
try {
    $db = new Database();
    $conn = $db->connect();
    echo "✓ Database connection established\n\n";
} catch (Exception $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Split SQL into individual statements
// SQL Server uses GO as batch separator, but PDO doesn't recognize it
// We need to split by GO and execute each batch separately
$batches = preg_split('/^\s*GO\s*$/mi', $sql);

echo "Executing schema...\n";

$successCount = 0;
$errorCount = 0;

foreach ($batches as $index => $batch) {
    $batch = trim($batch);
    if (empty($batch)) {
        continue;
    }
    
    try {
        // Execute the batch
        $conn->exec($batch);
        $successCount++;
        echo ".";
    } catch (PDOException $e) {
        $errorCount++;
        echo "\n✗ Error in batch " . ($index + 1) . ": " . $e->getMessage() . "\n";
    }
}

echo "\n\n";

if ($errorCount === 0) {
    echo "✓ Schema created successfully!\n";
    echo "  Executed $successCount SQL batch(es)\n\n";
    
    // Verify tables were created
    echo "Verifying tables...\n";
    $requiredTables = [
        'Sheets',
        'CutPieces',
        'Kerfs',
        'OptimizationRuns',
        'Scenarios',
        'ScenarioPlacements',
        'OptimizationInputPieces'
    ];
    
    $allTablesExist = true;
    foreach ($requiredTables as $table) {
        if ($db->tableExists($table)) {
            echo "✓ Table '$table' created\n";
        } else {
            echo "✗ Table '$table' not found\n";
            $allTablesExist = false;
        }
    }
    
    echo "\n";
    
    if ($allTablesExist) {
        echo "=== Database Setup Complete ===\n\n";
        echo "All tables created successfully!\n";
        echo "You can now run tests: php tests/DatabaseTest.php\n";
        exit(0);
    } else {
        echo "✗ Some tables were not created. Please check the errors above.\n";
        exit(1);
    }
} else {
    echo "✗ Schema creation completed with $errorCount error(s)\n";
    echo "  Successfully executed: $successCount batch(es)\n";
    exit(1);
}
