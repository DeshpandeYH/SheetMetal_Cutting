<?php

/**
 * Database Utility Class Test
 * 
 * Simple test script to verify Database class functionality
 * Run this after setting up the database schema
 */

require_once __DIR__ . '/../api/utils/Database.php';

class DatabaseTest {
    private $db;
    private $testsPassed = 0;
    private $testsFailed = 0;
    
    public function __construct() {
        echo "=== Database Utility Class Tests ===\n\n";
        
        try {
            $this->db = new Database();
            echo "✓ Database instance created\n";
        } catch (Exception $e) {
            echo "✗ Failed to create database instance: " . $e->getMessage() . "\n";
            exit(1);
        }
    }
    
    public function runAllTests() {
        $this->testConnection();
        $this->testTableExists();
        $this->testInsertSheet();
        $this->testQuerySheets();
        $this->testUpdateSheet();
        $this->testFetchOne();
        $this->testDeleteSheet();
        $this->testTransaction();
        
        echo "\n=== Test Summary ===\n";
        echo "Passed: {$this->testsPassed}\n";
        echo "Failed: {$this->testsFailed}\n";
        
        return $this->testsFailed === 0;
    }
    
    private function testConnection() {
        echo "\nTest: Database Connection\n";
        try {
            $conn = $this->db->connect();
            if ($conn instanceof PDO) {
                echo "✓ Connection established successfully\n";
                $this->testsPassed++;
            } else {
                echo "✗ Connection failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Connection error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testTableExists() {
        echo "\nTest: Table Existence Check\n";
        try {
            $exists = $this->db->tableExists('Sheets');
            if ($exists) {
                echo "✓ Sheets table exists\n";
                $this->testsPassed++;
            } else {
                echo "✗ Sheets table not found\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Table check error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testInsertSheet() {
        echo "\nTest: Insert Sheet Record\n";
        try {
            $query = "INSERT INTO Sheets (MaterialType, Thickness, Length, Width, Unit) 
                      VALUES (:material, :thickness, :length, :width, :unit)";
            
            $params = [
                'material' => 'Test Steel',
                'thickness' => 2.5,
                'length' => 2400,
                'width' => 1200,
                'unit' => 'mm'
            ];
            
            $sheetId = $this->db->insert($query, $params);
            
            if ($sheetId > 0) {
                echo "✓ Sheet inserted successfully (ID: $sheetId)\n";
                $this->testsPassed++;
                return $sheetId;
            } else {
                echo "✗ Insert failed\n";
                $this->testsFailed++;
                return null;
            }
        } catch (Exception $e) {
            echo "✗ Insert error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
            return null;
        }
    }
    
    private function testQuerySheets() {
        echo "\nTest: Query Sheets\n";
        try {
            $query = "SELECT * FROM Sheets WHERE MaterialType = :material";
            $results = $this->db->query($query, ['material' => 'Test Steel']);
            
            if (is_array($results) && count($results) > 0) {
                echo "✓ Query returned " . count($results) . " result(s)\n";
                $this->testsPassed++;
            } else {
                echo "✗ Query returned no results\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Query error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testUpdateSheet() {
        echo "\nTest: Update Sheet Record\n";
        try {
            $query = "UPDATE Sheets SET ActiveStatus = :status 
                      WHERE MaterialType = :material";
            
            $rowCount = $this->db->execute($query, [
                'status' => 0,
                'material' => 'Test Steel'
            ]);
            
            if ($rowCount > 0) {
                echo "✓ Updated $rowCount record(s)\n";
                $this->testsPassed++;
            } else {
                echo "✗ Update failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Update error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testFetchOne() {
        echo "\nTest: Fetch Single Record\n";
        try {
            $query = "SELECT * FROM Sheets WHERE MaterialType = :material";
            $result = $this->db->fetchOne($query, ['material' => 'Test Steel']);
            
            if ($result && is_array($result)) {
                echo "✓ Fetched single record successfully\n";
                $this->testsPassed++;
            } else {
                echo "✗ Fetch failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Fetch error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testDeleteSheet() {
        echo "\nTest: Delete Sheet Record\n";
        try {
            $query = "DELETE FROM Sheets WHERE MaterialType = :material";
            $rowCount = $this->db->execute($query, ['material' => 'Test Steel']);
            
            if ($rowCount > 0) {
                echo "✓ Deleted $rowCount record(s)\n";
                $this->testsPassed++;
            } else {
                echo "✗ Delete failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Delete error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testTransaction() {
        echo "\nTest: Transaction Support\n";
        try {
            $this->db->beginTransaction();
            
            $query = "INSERT INTO Sheets (MaterialType, Thickness, Length, Width, Unit) 
                      VALUES (:material, :thickness, :length, :width, :unit)";
            
            $this->db->insert($query, [
                'material' => 'Transaction Test',
                'thickness' => 1.0,
                'length' => 1000,
                'width' => 500,
                'unit' => 'mm'
            ]);
            
            $this->db->rollback();
            
            // Verify rollback worked
            $result = $this->db->fetchOne(
                "SELECT * FROM Sheets WHERE MaterialType = :material",
                ['material' => 'Transaction Test']
            );
            
            if ($result === null) {
                echo "✓ Transaction rollback successful\n";
                $this->testsPassed++;
            } else {
                echo "✗ Transaction rollback failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Transaction error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
}

// Run tests
$test = new DatabaseTest();
$success = $test->runAllTests();

exit($success ? 0 : 1);
