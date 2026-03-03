<?php

/**
 * Model Classes Test
 * 
 * Test script to verify Sheet, CutPiece, and Kerf model functionality
 * Tests CRUD operations and validation
 */

require_once __DIR__ . '/../api/models/Sheet.php';
require_once __DIR__ . '/../api/models/CutPiece.php';
require_once __DIR__ . '/../api/models/Kerf.php';

class ModelTest {
    private $db;
    private $testsPassed = 0;
    private $testsFailed = 0;
    
    public function __construct() {
        echo "=== Model Classes Tests ===\n\n";
        
        try {
            $this->db = new Database();
            echo "✓ Database instance created\n";
        } catch (Exception $e) {
            echo "✗ Failed to create database instance: " . $e->getMessage() . "\n";
            exit(1);
        }
    }
    
    public function runAllTests() {
        // Sheet model tests
        $this->testSheetValidation();
        $this->testSheetCreate();
        $this->testSheetRead();
        $this->testSheetUpdate();
        $this->testSheetGetAll();
        $this->testSheetGetActive();
        $this->testSheetDelete();
        
        // CutPiece model tests
        $this->testCutPieceValidation();
        $this->testCutPieceCreate();
        $this->testCutPieceRead();
        $this->testCutPieceUpdate();
        $this->testCutPieceGetAll();
        $this->testCutPieceDelete();
        
        // Kerf model tests
        $this->testKerfValidation();
        $this->testKerfCreate();
        $this->testKerfRead();
        $this->testKerfUpdate();
        $this->testKerfGetAll();
        $this->testKerfDelete();
        
        echo "\n=== Test Summary ===\n";
        echo "Passed: {$this->testsPassed}\n";
        echo "Failed: {$this->testsFailed}\n";
        
        return $this->testsFailed === 0;
    }
    
    // ===== Sheet Model Tests =====
    
    private function testSheetValidation() {
        echo "\nTest: Sheet Validation\n";
        
        // Test missing required fields
        $sheet = new Sheet($this->db);
        $errors = $sheet->validate();
        
        if (count($errors) > 0) {
            echo "✓ Validation correctly identifies missing fields\n";
            $this->testsPassed++;
        } else {
            echo "✗ Validation failed to identify missing fields\n";
            $this->testsFailed++;
        }
        
        // Test negative dimensions
        $sheet->materialType = 'Steel';
        $sheet->thickness = -1;
        $sheet->length = -100;
        $sheet->width = 0;
        $errors = $sheet->validate();
        
        if (isset($errors['thickness']) && isset($errors['length']) && isset($errors['width'])) {
            echo "✓ Validation correctly identifies negative/zero dimensions\n";
            $this->testsPassed++;
        } else {
            echo "✗ Validation failed to identify negative/zero dimensions\n";
            $this->testsFailed++;
        }
        
        // Test valid sheet
        $sheet->thickness = 2.5;
        $sheet->length = 2400;
        $sheet->width = 1200;
        $errors = $sheet->validate();
        
        if (count($errors) === 0) {
            echo "✓ Validation passes for valid sheet\n";
            $this->testsPassed++;
        } else {
            echo "✗ Validation failed for valid sheet\n";
            $this->testsFailed++;
        }
    }
    
    private function testSheetCreate() {
        echo "\nTest: Sheet Create\n";
        
        try {
            $sheet = new Sheet($this->db);
            $sheet->materialType = 'Test Steel';
            $sheet->thickness = 2.5;
            $sheet->length = 2400;
            $sheet->width = 1200;
            $sheet->unit = 'mm';
            $sheet->activeStatus = 1;
            
            $sheetId = $sheet->create();
            
            if ($sheetId > 0) {
                echo "✓ Sheet created successfully (ID: $sheetId)\n";
                $this->testsPassed++;
                return $sheetId;
            } else {
                echo "✗ Sheet creation failed\n";
                $this->testsFailed++;
                return null;
            }
        } catch (Exception $e) {
            echo "✗ Sheet creation error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
            return null;
        }
    }
    
    private function testSheetRead() {
        echo "\nTest: Sheet Read\n";
        
        try {
            // First create a sheet
            $sheet = new Sheet($this->db);
            $sheet->materialType = 'Read Test Steel';
            $sheet->thickness = 3.0;
            $sheet->length = 3000;
            $sheet->width = 1500;
            $sheetId = $sheet->create();
            
            // Now read it back
            $readSheet = new Sheet($this->db);
            $result = $readSheet->read($sheetId);
            
            if ($result && $readSheet->materialType === 'Read Test Steel' && 
                $readSheet->thickness == 3.0 && $readSheet->length == 3000) {
                echo "✓ Sheet read successfully\n";
                $this->testsPassed++;
                
                // Clean up
                $readSheet->delete($sheetId);
            } else {
                echo "✗ Sheet read failed or data mismatch\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Sheet read error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testSheetUpdate() {
        echo "\nTest: Sheet Update\n";
        
        try {
            // Create a sheet
            $sheet = new Sheet($this->db);
            $sheet->materialType = 'Update Test';
            $sheet->thickness = 2.0;
            $sheet->length = 2000;
            $sheet->width = 1000;
            $sheetId = $sheet->create();
            
            // Update it
            $sheet->materialType = 'Updated Steel';
            $sheet->thickness = 2.5;
            $success = $sheet->update();
            
            if ($success) {
                // Verify update
                $verifySheet = new Sheet($this->db);
                $verifySheet->read($sheetId);
                
                if ($verifySheet->materialType === 'Updated Steel' && $verifySheet->thickness == 2.5) {
                    echo "✓ Sheet updated successfully\n";
                    $this->testsPassed++;
                } else {
                    echo "✗ Sheet update verification failed\n";
                    $this->testsFailed++;
                }
                
                // Clean up
                $sheet->delete($sheetId);
            } else {
                echo "✗ Sheet update failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Sheet update error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testSheetGetAll() {
        echo "\nTest: Sheet GetAll\n";
        
        try {
            $sheet = new Sheet($this->db);
            $results = $sheet->getAll();
            
            if (is_array($results)) {
                echo "✓ GetAll returned array with " . count($results) . " sheet(s)\n";
                $this->testsPassed++;
            } else {
                echo "✗ GetAll failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ GetAll error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testSheetGetActive() {
        echo "\nTest: Sheet GetActive\n";
        
        try {
            // Create an active and inactive sheet
            $activeSheet = new Sheet($this->db);
            $activeSheet->materialType = 'Active Test';
            $activeSheet->thickness = 2.0;
            $activeSheet->length = 2000;
            $activeSheet->width = 1000;
            $activeSheet->activeStatus = 1;
            $activeId = $activeSheet->create();
            
            $inactiveSheet = new Sheet($this->db);
            $inactiveSheet->materialType = 'Inactive Test';
            $inactiveSheet->thickness = 2.0;
            $inactiveSheet->length = 2000;
            $inactiveSheet->width = 1000;
            $inactiveSheet->activeStatus = 0;
            $inactiveId = $inactiveSheet->create();
            
            // Get active sheets
            $sheet = new Sheet($this->db);
            $activeSheets = $sheet->getActive();
            
            // Check if inactive sheet is not in the list
            $foundInactive = false;
            foreach ($activeSheets as $s) {
                if ($s['SheetID'] == $inactiveId) {
                    $foundInactive = true;
                    break;
                }
            }
            
            if (!$foundInactive) {
                echo "✓ GetActive correctly filters inactive sheets\n";
                $this->testsPassed++;
            } else {
                echo "✗ GetActive returned inactive sheets\n";
                $this->testsFailed++;
            }
            
            // Clean up
            $sheet->delete($activeId);
            $sheet->delete($inactiveId);
        } catch (Exception $e) {
            echo "✗ GetActive error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testSheetDelete() {
        echo "\nTest: Sheet Delete\n";
        
        try {
            // Create a sheet
            $sheet = new Sheet($this->db);
            $sheet->materialType = 'Delete Test';
            $sheet->thickness = 2.0;
            $sheet->length = 2000;
            $sheet->width = 1000;
            $sheetId = $sheet->create();
            
            // Delete it
            $success = $sheet->delete($sheetId);
            
            if ($success) {
                // Verify deletion
                $verifySheet = new Sheet($this->db);
                $result = $verifySheet->read($sheetId);
                
                if ($result === null) {
                    echo "✓ Sheet deleted successfully\n";
                    $this->testsPassed++;
                } else {
                    echo "✗ Sheet deletion verification failed\n";
                    $this->testsFailed++;
                }
            } else {
                echo "✗ Sheet deletion failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Sheet deletion error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    // ===== CutPiece Model Tests =====
    
    private function testCutPieceValidation() {
        echo "\nTest: CutPiece Validation\n";
        
        // Test missing required fields
        $piece = new CutPiece($this->db);
        $errors = $piece->validate();
        
        if (count($errors) > 0) {
            echo "✓ Validation correctly identifies missing fields\n";
            $this->testsPassed++;
        } else {
            echo "✗ Validation failed to identify missing fields\n";
            $this->testsFailed++;
        }
        
        // Test negative dimensions
        $piece->pieceCode = 'P001';
        $piece->length = -50;
        $piece->width = 0;
        $errors = $piece->validate();
        
        if (isset($errors['length']) && isset($errors['width'])) {
            echo "✓ Validation correctly identifies negative/zero dimensions\n";
            $this->testsPassed++;
        } else {
            echo "✗ Validation failed to identify negative/zero dimensions\n";
            $this->testsFailed++;
        }
        
        // Test valid piece
        $piece->length = 500;
        $piece->width = 300;
        $errors = $piece->validate();
        
        if (count($errors) === 0) {
            echo "✓ Validation passes for valid cut piece\n";
            $this->testsPassed++;
        } else {
            echo "✗ Validation failed for valid cut piece\n";
            $this->testsFailed++;
        }
    }
    
    private function testCutPieceCreate() {
        echo "\nTest: CutPiece Create\n";
        
        try {
            $piece = new CutPiece($this->db);
            $piece->pieceCode = 'TEST001';
            $piece->length = 500;
            $piece->width = 300;
            $piece->rotationAllowed = 1;
            $piece->unit = 'mm';
            
            $pieceId = $piece->create();
            
            if ($pieceId > 0) {
                echo "✓ CutPiece created successfully (ID: $pieceId)\n";
                $this->testsPassed++;
                
                // Clean up
                $piece->delete($pieceId);
                return $pieceId;
            } else {
                echo "✗ CutPiece creation failed\n";
                $this->testsFailed++;
                return null;
            }
        } catch (Exception $e) {
            echo "✗ CutPiece creation error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
            return null;
        }
    }
    
    private function testCutPieceRead() {
        echo "\nTest: CutPiece Read\n";
        
        try {
            // Create a piece
            $piece = new CutPiece($this->db);
            $piece->pieceCode = 'READ001';
            $piece->length = 600;
            $piece->width = 400;
            $pieceId = $piece->create();
            
            // Read it back
            $readPiece = new CutPiece($this->db);
            $result = $readPiece->read($pieceId);
            
            if ($result && $readPiece->pieceCode === 'READ001' && 
                $readPiece->length == 600 && $readPiece->width == 400) {
                echo "✓ CutPiece read successfully\n";
                $this->testsPassed++;
            } else {
                echo "✗ CutPiece read failed or data mismatch\n";
                $this->testsFailed++;
            }
            
            // Clean up
            $readPiece->delete($pieceId);
        } catch (Exception $e) {
            echo "✗ CutPiece read error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testCutPieceUpdate() {
        echo "\nTest: CutPiece Update\n";
        
        try {
            // Create a piece
            $piece = new CutPiece($this->db);
            $piece->pieceCode = 'UPD001';
            $piece->length = 500;
            $piece->width = 300;
            $pieceId = $piece->create();
            
            // Update it
            $piece->pieceCode = 'UPDATED001';
            $piece->length = 550;
            $success = $piece->update();
            
            if ($success) {
                // Verify update
                $verifyPiece = new CutPiece($this->db);
                $verifyPiece->read($pieceId);
                
                if ($verifyPiece->pieceCode === 'UPDATED001' && $verifyPiece->length == 550) {
                    echo "✓ CutPiece updated successfully\n";
                    $this->testsPassed++;
                } else {
                    echo "✗ CutPiece update verification failed\n";
                    $this->testsFailed++;
                }
            } else {
                echo "✗ CutPiece update failed\n";
                $this->testsFailed++;
            }
            
            // Clean up
            $piece->delete($pieceId);
        } catch (Exception $e) {
            echo "✗ CutPiece update error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testCutPieceGetAll() {
        echo "\nTest: CutPiece GetAll\n";
        
        try {
            $piece = new CutPiece($this->db);
            $results = $piece->getAll();
            
            if (is_array($results)) {
                echo "✓ GetAll returned array with " . count($results) . " piece(s)\n";
                $this->testsPassed++;
            } else {
                echo "✗ GetAll failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ GetAll error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testCutPieceDelete() {
        echo "\nTest: CutPiece Delete\n";
        
        try {
            // Create a piece
            $piece = new CutPiece($this->db);
            $piece->pieceCode = 'DEL001';
            $piece->length = 500;
            $piece->width = 300;
            $pieceId = $piece->create();
            
            // Delete it
            $success = $piece->delete($pieceId);
            
            if ($success) {
                // Verify deletion
                $verifyPiece = new CutPiece($this->db);
                $result = $verifyPiece->read($pieceId);
                
                if ($result === null) {
                    echo "✓ CutPiece deleted successfully\n";
                    $this->testsPassed++;
                } else {
                    echo "✗ CutPiece deletion verification failed\n";
                    $this->testsFailed++;
                }
            } else {
                echo "✗ CutPiece deletion failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ CutPiece deletion error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    // ===== Kerf Model Tests =====
    
    private function testKerfValidation() {
        echo "\nTest: Kerf Validation\n";
        
        // Test missing required fields
        $kerf = new Kerf($this->db);
        $errors = $kerf->validate();
        
        if (count($errors) > 0) {
            echo "✓ Validation correctly identifies missing fields\n";
            $this->testsPassed++;
        } else {
            echo "✗ Validation failed to identify missing fields\n";
            $this->testsFailed++;
        }
        
        // Test negative kerf width
        $kerf->materialType = 'Steel';
        $kerf->kerfWidth = -0.5;
        $errors = $kerf->validate();
        
        if (isset($errors['kerfWidth'])) {
            echo "✓ Validation correctly identifies negative kerf width\n";
            $this->testsPassed++;
        } else {
            echo "✗ Validation failed to identify negative kerf width\n";
            $this->testsFailed++;
        }
        
        // Test valid kerf
        $kerf->kerfWidth = 3.0;
        $errors = $kerf->validate();
        
        if (count($errors) === 0) {
            echo "✓ Validation passes for valid kerf\n";
            $this->testsPassed++;
        } else {
            echo "✗ Validation failed for valid kerf\n";
            $this->testsFailed++;
        }
    }
    
    private function testKerfCreate() {
        echo "\nTest: Kerf Create\n";
        
        try {
            $kerf = new Kerf($this->db);
            $kerf->materialType = 'Test Steel';
            $kerf->kerfWidth = 3.0;
            $kerf->unit = 'mm';
            
            $kerfId = $kerf->create();
            
            if ($kerfId > 0) {
                echo "✓ Kerf created successfully (ID: $kerfId)\n";
                $this->testsPassed++;
                
                // Clean up
                $kerf->delete($kerfId);
                return $kerfId;
            } else {
                echo "✗ Kerf creation failed\n";
                $this->testsFailed++;
                return null;
            }
        } catch (Exception $e) {
            echo "✗ Kerf creation error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
            return null;
        }
    }
    
    private function testKerfRead() {
        echo "\nTest: Kerf Read\n";
        
        try {
            // Create a kerf
            $kerf = new Kerf($this->db);
            $kerf->materialType = 'Read Test';
            $kerf->kerfWidth = 2.5;
            $kerfId = $kerf->create();
            
            // Read it back
            $readKerf = new Kerf($this->db);
            $result = $readKerf->read($kerfId);
            
            if ($result && $readKerf->materialType === 'Read Test' && $readKerf->kerfWidth == 2.5) {
                echo "✓ Kerf read successfully\n";
                $this->testsPassed++;
            } else {
                echo "✗ Kerf read failed or data mismatch\n";
                $this->testsFailed++;
            }
            
            // Clean up
            $readKerf->delete($kerfId);
        } catch (Exception $e) {
            echo "✗ Kerf read error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testKerfUpdate() {
        echo "\nTest: Kerf Update\n";
        
        try {
            // Create a kerf
            $kerf = new Kerf($this->db);
            $kerf->materialType = 'Update Test';
            $kerf->kerfWidth = 2.0;
            $kerfId = $kerf->create();
            
            // Update it
            $kerf->materialType = 'Updated Material';
            $kerf->kerfWidth = 3.5;
            $success = $kerf->update();
            
            if ($success) {
                // Verify update
                $verifyKerf = new Kerf($this->db);
                $verifyKerf->read($kerfId);
                
                if ($verifyKerf->materialType === 'Updated Material' && $verifyKerf->kerfWidth == 3.5) {
                    echo "✓ Kerf updated successfully\n";
                    $this->testsPassed++;
                } else {
                    echo "✗ Kerf update verification failed\n";
                    $this->testsFailed++;
                }
            } else {
                echo "✗ Kerf update failed\n";
                $this->testsFailed++;
            }
            
            // Clean up
            $kerf->delete($kerfId);
        } catch (Exception $e) {
            echo "✗ Kerf update error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testKerfGetAll() {
        echo "\nTest: Kerf GetAll\n";
        
        try {
            $kerf = new Kerf($this->db);
            $results = $kerf->getAll();
            
            if (is_array($results)) {
                echo "✓ GetAll returned array with " . count($results) . " kerf(s)\n";
                $this->testsPassed++;
            } else {
                echo "✗ GetAll failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ GetAll error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
    
    private function testKerfDelete() {
        echo "\nTest: Kerf Delete\n";
        
        try {
            // Create a kerf
            $kerf = new Kerf($this->db);
            $kerf->materialType = 'Delete Test';
            $kerf->kerfWidth = 2.0;
            $kerfId = $kerf->create();
            
            // Delete it
            $success = $kerf->delete($kerfId);
            
            if ($success) {
                // Verify deletion
                $verifyKerf = new Kerf($this->db);
                $result = $verifyKerf->read($kerfId);
                
                if ($result === null) {
                    echo "✓ Kerf deleted successfully\n";
                    $this->testsPassed++;
                } else {
                    echo "✗ Kerf deletion verification failed\n";
                    $this->testsFailed++;
                }
            } else {
                echo "✗ Kerf deletion failed\n";
                $this->testsFailed++;
            }
        } catch (Exception $e) {
            echo "✗ Kerf deletion error: " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }
}

// Run tests
$test = new ModelTest();
$success = $test->runAllTests();

exit($success ? 0 : 1);
