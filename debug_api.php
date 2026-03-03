<?php
// Direct API test - bypass routing to see actual errors

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Direct API Debug Test</h2>";

// Test 1: Check if files exist
echo "<h3>File Check:</h3>";
$files = [
    'api/index.php',
    'api/controllers/SheetsController.php',
    'api/models/Sheet.php',
    'api/utils/Database.php',
    'config/database.php'
];

foreach ($files as $file) {
    $exists = file_exists($file);
    echo "<p>" . ($exists ? '✓' : '✗') . " {$file}</p>";
}

// Test 2: Try to load Database class
echo "<h3>Database Connection Test:</h3>";
try {
    require_once 'api/utils/Database.php';
    echo "<p>✓ Database.php loaded successfully</p>";
    
    $db = new Database();
    echo "<p>✓ Database object created</p>";
    
    $conn = $db->connect();
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
    
    // Test query
    $result = $db->query("SELECT COUNT(*) as count FROM Sheets");
    echo "<p>✓ Query executed. Sheets count: " . $result[0]['count'] . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}

// Test 3: Try to load Sheet model
echo "<h3>Sheet Model Test:</h3>";
try {
    require_once 'api/models/Sheet.php';
    echo "<p>✓ Sheet.php loaded successfully</p>";
    
    $sheet = new Sheet();
    echo "<p>✓ Sheet object created</p>";
    
    $sheets = $sheet->getAll();
    echo "<p>✓ getAll() executed. Found " . count($sheets) . " sheets</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}

// Test 4: Simulate API request
echo "<h3>Simulated API Request Test:</h3>";
try {
    require_once 'api/controllers/SheetsController.php';
    echo "<p>✓ SheetsController.php loaded successfully</p>";
    
    // Capture output
    ob_start();
    $controller = new SheetsController();
    $controller->handleRequest('GET', null, null);
    $output = ob_get_clean();
    
    echo "<p>✓ Controller executed</p>";
    echo "<h4>API Response:</h4>";
    echo "<pre>" . htmlspecialchars($output) . "</pre>";
    
    // Try to decode as JSON
    $json = json_decode($output);
    if ($json) {
        echo "<p style='color: green;'>✓ Valid JSON response</p>";
    } else {
        echo "<p style='color: red;'>✗ Invalid JSON response. Error: " . json_last_error_msg() . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>
