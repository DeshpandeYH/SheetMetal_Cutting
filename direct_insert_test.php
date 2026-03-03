<?php
/**
 * Direct Insert Test - Bypass all layers and insert directly
 */

echo "<h2>Direct Database Insert Test</h2>";

try {
    // Direct PDO connection
    $dsn = "sqlsrv:Server=localhost;Database=SheetMetalOptimization";
    $conn = new PDO($dsn, 'sa', 'LineAnalytics@2025', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "<p>✓ Connected to database</p>";
    
    // Insert a test record
    $sql = "INSERT INTO Sheets (MaterialType, Thickness, Length, Width, Unit, ActiveStatus, CreatedDate, ModifiedDate)
            VALUES ('Test Material', 5.0, 2000.00, 1000.00, 'mm', 1, GETDATE(), GETDATE())";
    
    $conn->exec($sql);
    
    echo "<p style='color: green;'>✓ Record inserted successfully!</p>";
    
    // Verify the insert
    $stmt = $conn->query("SELECT * FROM Sheets ORDER BY SheetID DESC");
    $sheets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>All Sheets in Database:</h3>";
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Material</th><th>Thickness</th><th>Length</th><th>Width</th><th>Unit</th><th>Status</th></tr>";
    
    foreach ($sheets as $sheet) {
        echo "<tr>";
        echo "<td>{$sheet['SheetID']}</td>";
        echo "<td>{$sheet['MaterialType']}</td>";
        echo "<td>{$sheet['Thickness']}</td>";
        echo "<td>{$sheet['Length']}</td>";
        echo "<td>{$sheet['Width']}</td>";
        echo "<td>{$sheet['Unit']}</td>";
        echo "<td>" . ($sheet['ActiveStatus'] ? 'Active' : 'Inactive') . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    echo "<p><strong>Total sheets: " . count($sheets) . "</strong></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}
?>
