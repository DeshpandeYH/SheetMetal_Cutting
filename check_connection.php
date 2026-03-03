<?php
/**
 * Check SQL Server Connection Details
 */

echo "<h2>SQL Server Connection Diagnostic</h2>";

// Test 1: Check current config
echo "<h3>Current Configuration:</h3>";
$config = require 'config/database.php';
echo "<pre>";
print_r($config);
echo "</pre>";

// Test 2: Try connecting with different server names
$servers = [
    'localhost',
    'localhost\SQLEXPRESS',
    '(local)',
    '(local)\SQLEXPRESS',
    '.\SQLEXPRESS',
    'localhost,1433'
];

echo "<h3>Testing Different Server Names:</h3>";

foreach ($servers as $server) {
    echo "<p><strong>Testing: {$server}</strong></p>";
    
    try {
        $dsn = "sqlsrv:Server={$server};Database=SheetMetalOptimization";
        $conn = new PDO($dsn, 'sa', 'LineAnalytics@2025', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        
        echo "<p style='color: green;'>✓ Connection successful!</p>";
        
        // Try to query the Sheets table
        $stmt = $conn->query("SELECT COUNT(*) as count FROM Sheets");
        $result = $stmt->fetch();
        echo "<p>Sheets count: {$result['count']}</p>";
        
        // Get server info
        $stmt = $conn->query("SELECT @@SERVERNAME as ServerName, @@VERSION as Version");
        $info = $stmt->fetch();
        echo "<p>Server Name: {$info['ServerName']}</p>";
        echo "<p>Version: " . substr($info['Version'], 0, 100) . "...</p>";
        
        echo "<hr>";
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>✗ Failed: " . $e->getMessage() . "</p>";
        echo "<hr>";
    }
}
?>
