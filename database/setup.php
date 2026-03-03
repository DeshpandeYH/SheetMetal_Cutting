<?php

/**
 * Database Setup Script
 * 
 * This script helps initialize the database by:
 * 1. Testing the database connection
 * 2. Checking if tables exist
 * 3. Providing instructions for schema setup
 */

require_once __DIR__ . '/../api/utils/Database.php';

echo "=== Sheet Metal Cutting Optimization - Database Setup ===\n\n";

// Test database connection
echo "Step 1: Testing database connection...\n";
try {
    $db = new Database();
    $conn = $db->connect();
    echo "✓ Database connection successful!\n\n";
} catch (Exception $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n\n";
    echo "Please check your database configuration:\n";
    echo "1. Ensure MS SQL Server is running\n";
    echo "2. Verify credentials in .env file or environment variables\n";
    echo "3. Check that the database exists\n";
    exit(1);
}

// Check if tables exist
echo "Step 2: Checking database schema...\n";
$requiredTables = [
    'Sheets',
    'CutPieces',
    'Kerfs',
    'OptimizationRuns',
    'Scenarios',
    'ScenarioPlacements',
    'OptimizationInputPieces'
];

$missingTables = [];
foreach ($requiredTables as $table) {
    if ($db->tableExists($table)) {
        echo "✓ Table '$table' exists\n";
    } else {
        echo "✗ Table '$table' is missing\n";
        $missingTables[] = $table;
    }
}

echo "\n";

if (count($missingTables) > 0) {
    echo "=== Schema Setup Required ===\n\n";
    echo "Missing tables: " . implode(', ', $missingTables) . "\n\n";
    echo "To create the database schema, run:\n";
    echo "  sqlcmd -S localhost -U sa -P your_password -d SheetMetalOptimization -i database/schema.sql\n\n";
    echo "Or execute the schema.sql file using SQL Server Management Studio (SSMS).\n";
    exit(1);
} else {
    echo "✓ All required tables exist!\n\n";
    echo "=== Database Setup Complete ===\n\n";
    echo "Your database is ready to use. Next steps:\n";
    echo "1. Run tests: php tests/DatabaseTest.php\n";
    echo "2. Start implementing master data models\n";
    echo "3. Build the API layer\n";
}
