<?php
// Test database connection and PHP extensions

echo "<h2>PHP Configuration Test</h2>";

// Check PHP version
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";

// Check if PDO is available
echo "<p><strong>PDO Extension:</strong> " . (extension_loaded('pdo') ? 'Installed ✓' : 'NOT Installed ✗') . "</p>";

// Check if SQL Server PDO driver is available
echo "<p><strong>PDO SQL Server Driver:</strong> " . (extension_loaded('pdo_sqlsrv') ? 'Installed ✓' : 'NOT Installed ✗') . "</p>";

// List all loaded extensions
echo "<h3>All Loaded Extensions:</h3>";
echo "<pre>";
print_r(get_loaded_extensions());
echo "</pre>";

// Try to connect to database
echo "<h3>Database Connection Test:</h3>";

try {
    $host = 'localhost';
    $database = 'SheetMetalOptimization';
    $username = 'sa';
    $password = 'LineAnalytics@2025';
    
    $dsn = "sqlsrv:Server={$host};Database={$database}";
    
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    
    $conn = new PDO($dsn, $username, $password, $options);
    
    echo "<p style='color: green;'><strong>✓ Database connection successful!</strong></p>";
    
    // Test if Sheets table exists
    $stmt = $conn->query("SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = 'Sheets'");
    $result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        echo "<p style='color: green;'><strong>✓ Sheets table exists!</strong></p>";
        
        // Count records in Sheets table
        $stmt = $conn->query("SELECT COUNT(*) as count FROM Sheets");
        $result = $stmt->fetch();
        echo "<p><strong>Records in Sheets table:</strong> " . $result['count'] . "</p>";
    } else {
        echo "<p style='color: red;'><strong>✗ Sheets table does NOT exist!</strong></p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'><strong>✗ Database connection failed:</strong> " . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>✗ Error:</strong> " . $e->getMessage() . "</p>";
}
?>
