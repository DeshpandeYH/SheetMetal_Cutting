<?php

/**
 * Export Service Test
 * 
 * Tests the export functionality for PDF, PNG, CSV, and DXF formats.
 */

require_once __DIR__ . '/../api/utils/Database.php';
require_once __DIR__ . '/../api/services/ExportService.php';
require_once __DIR__ . '/../api/models/Scenario.php';

class ExportServiceTest {
    private $db;
    private $exportService;
    
    public function __construct() {
        $this->db = new Database();
        $this->exportService = new ExportService($this->db);
    }
    
    /**
     * Run all tests
     */
    public function runTests() {
        echo "=== Export Service Tests ===\n\n";
        
        $this->testExportToCSV();
        $this->testExportToPNG();
        $this->testExportToPDF();
        $this->testExportToDXF();
        $this->testInvalidFormat();
        $this->testNonExistentScenario();
        
        echo "\n=== All Export Tests Complete ===\n";
    }
    
    /**
     * Test CSV export
     */
    private function testExportToCSV() {
        echo "Test: Export to CSV\n";
        
        try {
            // Get first scenario from database
            $scenarioId = $this->getFirstScenarioId();
            
            if (!$scenarioId) {
                echo "  ⚠ SKIPPED: No scenarios found in database\n\n";
                return;
            }
            
            // Export to CSV
            $result = $this->exportService->export($scenarioId, 'csv');
            
            // Verify result
            if ($result['success'] && $result['format'] === 'csv') {
                // Check if file exists
                if (file_exists($result['filepath'])) {
                    $fileSize = filesize($result['filepath']);
                    echo "  ✓ PASSED: CSV file created ({$result['filename']}, {$fileSize} bytes)\n";
                    
                    // Verify CSV content
                    $content = file_get_contents($result['filepath']);
                    if (strpos($content, 'SCENARIO INFORMATION') !== false &&
                        strpos($content, 'PIECE PLACEMENTS') !== false) {
                        echo "  ✓ PASSED: CSV content is valid\n";
                    } else {
                        echo "  ✗ FAILED: CSV content is incomplete\n";
                    }
                    
                    // Clean up
                    unlink($result['filepath']);
                } else {
                    echo "  ✗ FAILED: CSV file not created\n";
                }
            } else {
                echo "  ✗ FAILED: Export returned unsuccessful result\n";
            }
        } catch (Exception $e) {
            echo "  ✗ FAILED: " . $e->getMessage() . "\n";
        }
        
        echo "\n";
    }
    
    /**
     * Test PNG export
     */
    private function testExportToPNG() {
        echo "Test: Export to PNG\n";
        
        try {
            // Get first scenario from database
            $scenarioId = $this->getFirstScenarioId();
            
            if (!$scenarioId) {
                echo "  ⚠ SKIPPED: No scenarios found in database\n\n";
                return;
            }
            
            // Check if GD is available
            if (!function_exists('imagecreatetruecolor')) {
                echo "  ⚠ SKIPPED: GD library not available\n\n";
                return;
            }
            
            // Export to PNG
            $result = $this->exportService->export($scenarioId, 'png');
            
            // Verify result
            if ($result['success'] && $result['format'] === 'png') {
                // Check if file exists
                if (file_exists($result['filepath'])) {
                    $fileSize = filesize($result['filepath']);
                    echo "  ✓ PASSED: PNG file created ({$result['filename']}, {$fileSize} bytes)\n";
                    
                    // Verify it's a valid PNG
                    $imageInfo = getimagesize($result['filepath']);
                    if ($imageInfo && $imageInfo[2] === IMAGETYPE_PNG) {
                        echo "  ✓ PASSED: PNG file is valid ({$imageInfo[0]}x{$imageInfo[1]})\n";
                    } else {
                        echo "  ✗ FAILED: PNG file is not valid\n";
                    }
                    
                    // Clean up
                    unlink($result['filepath']);
                } else {
                    echo "  ✗ FAILED: PNG file not created\n";
                }
            } else {
                echo "  ✗ FAILED: Export returned unsuccessful result\n";
            }
        } catch (Exception $e) {
            echo "  ✗ FAILED: " . $e->getMessage() . "\n";
        }
        
        echo "\n";
    }
    
    /**
     * Test PDF export
     */
    private function testExportToPDF() {
        echo "Test: Export to PDF\n";
        
        try {
            // Get first scenario from database
            $scenarioId = $this->getFirstScenarioId();
            
            if (!$scenarioId) {
                echo "  ⚠ SKIPPED: No scenarios found in database\n\n";
                return;
            }
            
            // Check if TCPDF is available
            if (!class_exists('TCPDF')) {
                // Try to load TCPDF
                $tcpdfPaths = [
                    __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php',
                    __DIR__ . '/../lib/tcpdf/tcpdf.php',
                    '/usr/share/php/tcpdf/tcpdf.php'
                ];
                
                $tcpdfLoaded = false;
                foreach ($tcpdfPaths as $path) {
                    if (file_exists($path)) {
                        require_once $path;
                        $tcpdfLoaded = true;
                        break;
                    }
                }
                
                if (!$tcpdfLoaded) {
                    echo "  ⚠ SKIPPED: TCPDF library not found\n\n";
                    return;
                }
            }
            
            // Export to PDF
            $result = $this->exportService->export($scenarioId, 'pdf');
            
            // Verify result
            if ($result['success'] && $result['format'] === 'pdf') {
                // Check if file exists
                if (file_exists($result['filepath'])) {
                    $fileSize = filesize($result['filepath']);
                    echo "  ✓ PASSED: PDF file created ({$result['filename']}, {$fileSize} bytes)\n";
                    
                    // Verify it's a PDF (check magic bytes)
                    $handle = fopen($result['filepath'], 'r');
                    $header = fread($handle, 4);
                    fclose($handle);
                    
                    if ($header === '%PDF') {
                        echo "  ✓ PASSED: PDF file is valid\n";
                    } else {
                        echo "  ✗ FAILED: PDF file is not valid\n";
                    }
                    
                    // Clean up
                    unlink($result['filepath']);
                } else {
                    echo "  ✗ FAILED: PDF file not created\n";
                }
            } else {
                echo "  ✗ FAILED: Export returned unsuccessful result\n";
            }
        } catch (Exception $e) {
            echo "  ✗ FAILED: " . $e->getMessage() . "\n";
        }
        
        echo "\n";
    }
    
    /**
     * Test DXF export
     */
    private function testExportToDXF() {
        echo "Test: Export to DXF\n";
        
        try {
            // Get first scenario from database
            $scenarioId = $this->getFirstScenarioId();
            
            if (!$scenarioId) {
                echo "  ⚠ SKIPPED: No scenarios found in database\n\n";
                return;
            }
            
            // Export to DXF
            $result = $this->exportService->export($scenarioId, 'dxf');
            
            // Verify result
            if ($result['success'] && $result['format'] === 'dxf') {
                // Check if file exists
                if (file_exists($result['filepath'])) {
                    $fileSize = filesize($result['filepath']);
                    echo "  ✓ PASSED: DXF file created ({$result['filename']}, {$fileSize} bytes)\n";
                    
                    // Verify DXF content
                    $content = file_get_contents($result['filepath']);
                    if (strpos($content, 'SECTION') !== false &&
                        strpos($content, 'ENTITIES') !== false &&
                        strpos($content, 'EOF') !== false) {
                        echo "  ✓ PASSED: DXF content is valid\n";
                    } else {
                        echo "  ✗ FAILED: DXF content is incomplete\n";
                    }
                    
                    // Clean up
                    unlink($result['filepath']);
                } else {
                    echo "  ✗ FAILED: DXF file not created\n";
                }
            } else {
                echo "  ✗ FAILED: Export returned unsuccessful result\n";
            }
        } catch (Exception $e) {
            echo "  ✗ FAILED: " . $e->getMessage() . "\n";
        }
        
        echo "\n";
    }
    
    /**
     * Test invalid format
     */
    private function testInvalidFormat() {
        echo "Test: Invalid export format\n";
        
        try {
            $scenarioId = $this->getFirstScenarioId();
            
            if (!$scenarioId) {
                echo "  ⚠ SKIPPED: No scenarios found in database\n\n";
                return;
            }
            
            // Try to export with invalid format
            $result = $this->exportService->export($scenarioId, 'invalid');
            
            echo "  ✗ FAILED: Should have thrown exception for invalid format\n";
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Unsupported') !== false) {
                echo "  ✓ PASSED: Correctly rejected invalid format\n";
            } else {
                echo "  ✗ FAILED: Wrong exception message: " . $e->getMessage() . "\n";
            }
        }
        
        echo "\n";
    }
    
    /**
     * Test non-existent scenario
     */
    private function testNonExistentScenario() {
        echo "Test: Non-existent scenario\n";
        
        try {
            // Try to export non-existent scenario
            $result = $this->exportService->export(999999, 'csv');
            
            echo "  ✗ FAILED: Should have thrown exception for non-existent scenario\n";
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'not found') !== false) {
                echo "  ✓ PASSED: Correctly rejected non-existent scenario\n";
            } else {
                echo "  ✗ FAILED: Wrong exception message: " . $e->getMessage() . "\n";
            }
        }
        
        echo "\n";
    }
    
    /**
     * Get first scenario ID from database
     * 
     * @return int|null Scenario ID or null if none found
     */
    private function getFirstScenarioId() {
        try {
            $query = "SELECT TOP 1 ScenarioID FROM Scenarios ORDER BY ScenarioID";
            $result = $this->db->fetchOne($query);
            
            return $result ? $result['ScenarioID'] : null;
        } catch (Exception $e) {
            return null;
        }
    }
}

// Run tests if executed directly
if (php_sapi_name() === 'cli') {
    $test = new ExportServiceTest();
    $test->runTests();
}
