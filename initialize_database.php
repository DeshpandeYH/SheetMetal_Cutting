<?php
/**
 * Initialize Database with Sample Data
 * Run this from XAMPP: http://localhost/sheet-cutting/initialize_database.php
 */

require_once 'api/utils/Database.php';

echo "<h2>Database Initialization</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<p>✓ Connected to database</p>";
    
    // Check if Sheets table has data
    $result = $db->query("SELECT COUNT(*) as count FROM Sheets");
    $count = $result[0]['count'];
    
    echo "<p>Current sheets in database: {$count}</p>";
    
    if ($count == 0) {
        echo "<h3>Adding sample data...</h3>";
        
        // Insert sample sheets
        $sampleSheets = [
            ['SS', 5, 6000, 1500, 'mm', 1],
            ['Aluminum', 3, 2400, 1200, 'mm', 1],
            ['Steel', 10, 3000, 1500, 'mm', 1],
            ['Copper', 2, 2000, 1000, 'mm', 1]
        ];
        
        foreach ($sampleSheets as $sheet) {
            $query = "INSERT INTO Sheets (MaterialType, Thickness, Length, Width, Unit, ActiveStatus, CreatedDate, ModifiedDate)
                      VALUES (:materialType, :thickness, :length, :width, :unit, :activeStatus, GETDATE(), GETDATE())";
            
            $params = [
                'materialType' => $sheet[0],
                'thickness' => $sheet[1],
                'length' => $sheet[2],
                'width' => $sheet[3],
                'unit' => $sheet[4],
                'activeStatus' => $sheet[5]
            ];
            
            $conn = $db->getConnection();
            $stmt = $conn->prepare($query);
            $stmt->execute($params);
            $id = $conn->lastInsertId();
            
            echo "<p>✓ Added sheet: {$sheet[0]} (ID: {$id})</p>";
        }
        
        // Verify the inserts
        $verifyResult = $db->query("SELECT COUNT(*) as count FROM Sheets");
        $newCount = $verifyResult[0]['count'];
        echo "<p><strong>Verification: {$newCount} sheets now in database</strong></p>";
        
        echo "<h3 style='color: green;'>✓ Sample data added successfully!</h3>";
    } else {
        echo "<p>Database already has data. No sample data added.</p>";
    }
    
    // Show all sheets
    echo "<h3>Current Sheets:</h3>";
    $sheets = $db->query("SELECT * FROM Sheets ORDER BY SheetID");
    
    if (count($sheets) > 0) {
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Material</th><th>Thickness</th><th>Length</th><th>Width</th><th>Unit</th><th>Status</th></tr>";
        
        foreach ($sheets as $sheet) {
            $status = $sheet['ActiveStatus'] ? 'Active' : 'Inactive';
            echo "<tr>";
            echo "<td>{$sheet['SheetID']}</td>";
            echo "<td>{$sheet['MaterialType']}</td>";
            echo "<td>{$sheet['Thickness']}</td>";
            echo "<td>{$sheet['Length']}</td>";
            echo "<td>{$sheet['Width']}</td>";
            echo "<td>{$sheet['Unit']}</td>";
            echo "<td>{$status}</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
    
    echo "<hr>";
    echo "<p><a href='public/sheets.html'>Go to Sheets Management</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}
?>
