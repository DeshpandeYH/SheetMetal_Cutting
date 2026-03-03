<?php

require_once __DIR__ . '/../models/Scenario.php';
require_once __DIR__ . '/../utils/Database.php';

/**
 * Export Service
 * 
 * Handles export functionality for optimization scenarios.
 * Supports PDF, PNG, CSV, and DXF formats.
 */
class ExportService {
    private $db;
    private $scenario;
    
    /**
     * Constructor
     * 
     * @param Database $db Database connection
     */
    public function __construct($db) {
        $this->db = $db;
        $this->scenario = new Scenario($db);
    }
    
    /**
     * Export scenario to specified format
     * 
     * @param int $scenarioId Scenario ID
     * @param string $format Export format (pdf, png, csv, dxf)
     * @return array Export result with file path or data
     */
    public function export($scenarioId, $format) {
        // Read scenario
        $scenarioObj = $this->scenario->read($scenarioId);
        
        if (!$scenarioObj) {
            throw new Exception('Scenario not found');
        }
        
        // Get placements and run details
        $placements = $scenarioObj->getPlacements();
        $runDetails = $scenarioObj->getRunDetails();
        
        // Route to appropriate export method
        switch (strtolower($format)) {
            case 'pdf':
                return $this->exportToPDF($scenarioObj, $placements, $runDetails);
            
            case 'png':
                return $this->exportToPNG($scenarioObj, $placements, $runDetails);
            
            case 'csv':
                return $this->exportToCSV($scenarioObj, $placements, $runDetails);
            
            case 'dxf':
                return $this->exportToDXF($scenarioObj, $placements, $runDetails);
            
            default:
                throw new Exception('Unsupported export format');
        }
    }
    
    /**
     * Export scenario to PDF format
     * Includes visual diagram and summary statistics
     * 
     * @param Scenario $scenario Scenario object
     * @param array $placements Placement data
     * @param array $runDetails Run details
     * @return array Export result
     */
    private function exportToPDF($scenario, $placements, $runDetails) {
        // Check if TCPDF is available
        if (!class_exists('TCPDF')) {
            // Try to load TCPDF from common locations
            $tcpdfPaths = [
                __DIR__ . '/../../vendor/tecnickcom/tcpdf/tcpdf.php',
                __DIR__ . '/../../lib/tcpdf/tcpdf.php',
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
                throw new Exception('TCPDF library not found. Please install TCPDF to enable PDF export.');
            }
        }
        
        // Create new PDF document
        $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
        
        // Set document information
        $pdf->SetCreator('Sheet Metal Cutting Optimization System');
        $pdf->SetAuthor('System');
        $pdf->SetTitle('Optimization Scenario ' . $scenario->scenarioId);
        $pdf->SetSubject('Cutting Layout');
        
        // Remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        
        // Set margins
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 15);
        
        // Add a page
        $pdf->AddPage();
        
        // Set font
        $pdf->SetFont('helvetica', 'B', 16);
        
        // Title
        $pdf->Cell(0, 10, 'Optimization Scenario Report', 0, 1, 'C');
        $pdf->Ln(5);
        
        // Scenario information
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'Scenario Information', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        
        $info = [
            'Scenario ID' => $scenario->scenarioId,
            'Rank' => $scenario->scenarioRank,
            'Optimization Mode' => $runDetails['OptimizationMode'],
            'Execution Date' => $runDetails['ExecutionDate']
        ];
        
        foreach ($info as $label => $value) {
            $pdf->Cell(60, 6, $label . ':', 0, 0, 'L');
            $pdf->Cell(0, 6, $value, 0, 1, 'L');
        }
        
        $pdf->Ln(5);
        
        // Sheet information
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'Sheet Information', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        
        $sheetInfo = [
            'Material Type' => $runDetails['SheetMaterial'],
            'Dimensions' => $runDetails['SheetLength'] . ' x ' . $runDetails['SheetWidth'] . ' ' . $runDetails['SheetUnit'],
            'Kerf Width' => $runDetails['KerfWidth'] . ' ' . $runDetails['KerfUnit']
        ];
        
        foreach ($sheetInfo as $label => $value) {
            $pdf->Cell(60, 6, $label . ':', 0, 0, 'L');
            $pdf->Cell(0, 6, $value, 0, 1, 'L');
        }
        
        $pdf->Ln(5);
        
        // Optimization results
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'Optimization Results', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        
        $results = [
            'Sheets Used' => $scenario->sheetsUsed,
            'Total Pieces' => $scenario->totalPieces,
            'Wastage' => number_format($scenario->wastagePercentage, 2) . '%',
            'Yield' => number_format($scenario->yieldPercentage, 2) . '%'
        ];
        
        foreach ($results as $label => $value) {
            $pdf->Cell(60, 6, $label . ':', 0, 0, 'L');
            $pdf->Cell(0, 6, $value, 0, 1, 'L');
        }
        
        $pdf->Ln(10);
        
        // Placements table
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'Piece Placements', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 9);
        
        // Table header
        $pdf->SetFillColor(200, 200, 200);
        $pdf->Cell(30, 7, 'Piece Code', 1, 0, 'C', true);
        $pdf->Cell(35, 7, 'Dimensions', 1, 0, 'C', true);
        $pdf->Cell(25, 7, 'Position X', 1, 0, 'C', true);
        $pdf->Cell(25, 7, 'Position Y', 1, 0, 'C', true);
        $pdf->Cell(20, 7, 'Sheet', 1, 0, 'C', true);
        $pdf->Cell(25, 7, 'Rotated', 1, 1, 'C', true);
        
        // Table rows
        $pdf->SetFillColor(255, 255, 255);
        foreach ($placements as $placement) {
            $dimensions = $placement['Length'] . ' x ' . $placement['Width'];
            $rotated = $placement['IsRotated'] ? 'Yes' : 'No';
            
            $pdf->Cell(30, 6, $placement['PieceCode'], 1, 0, 'C');
            $pdf->Cell(35, 6, $dimensions, 1, 0, 'C');
            $pdf->Cell(25, 6, number_format($placement['PositionX'], 2), 1, 0, 'C');
            $pdf->Cell(25, 6, number_format($placement['PositionY'], 2), 1, 0, 'C');
            $pdf->Cell(20, 6, $placement['SheetIndex'], 1, 0, 'C');
            $pdf->Cell(25, 6, $rotated, 1, 1, 'C');
        }
        
        // Generate filename
        $filename = 'scenario_' . $scenario->scenarioId . '_' . date('Ymd_His') . '.pdf';
        $filepath = __DIR__ . '/../../exports/' . $filename;
        
        // Ensure exports directory exists
        $exportDir = __DIR__ . '/../../exports';
        if (!is_dir($exportDir)) {
            mkdir($exportDir, 0755, true);
        }
        
        // Output PDF to file
        $pdf->Output($filepath, 'F');
        
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'format' => 'pdf'
        ];
    }
    
    /**
     * Export scenario to PNG format
     * Uses server-side image generation
     * 
     * @param Scenario $scenario Scenario object
     * @param array $placements Placement data
     * @param array $runDetails Run details
     * @return array Export result
     */
    private function exportToPNG($scenario, $placements, $runDetails) {
        // Check if GD library is available
        if (!function_exists('imagecreatetruecolor')) {
            throw new Exception('GD library not available. PNG export requires GD extension.');
        }
        
        // Image dimensions
        $imageWidth = 1200;
        $imageHeight = 900;
        $margin = 50;
        
        // Create image
        $image = imagecreatetruecolor($imageWidth, $imageHeight);
        
        // Allocate colors
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        $gray = imagecolorallocate($image, 200, 200, 200);
        $red = imagecolorallocate($image, 255, 0, 0);
        
        // Piece colors
        $pieceColors = [
            imagecolorallocate($image, 76, 175, 80),   // Green
            imagecolorallocate($image, 33, 150, 243),  // Blue
            imagecolorallocate($image, 255, 152, 0),   // Orange
            imagecolorallocate($image, 233, 30, 99),   // Pink
            imagecolorallocate($image, 156, 39, 176)   // Purple
        ];
        
        // Fill background
        imagefill($image, 0, 0, $white);
        
        // Calculate scale
        $sheetLength = $runDetails['SheetLength'];
        $sheetWidth = $runDetails['SheetWidth'];
        
        $availableWidth = $imageWidth - (2 * $margin);
        $availableHeight = $imageHeight - (2 * $margin) - 100; // Reserve space for title and info
        
        $scaleX = $availableWidth / $sheetWidth;
        $scaleY = $availableHeight / $sheetLength;
        $scale = min($scaleX, $scaleY);
        
        // Calculate sheet position (centered)
        $sheetPixelWidth = $sheetWidth * $scale;
        $sheetPixelHeight = $sheetLength * $scale;
        $sheetX = $margin + ($availableWidth - $sheetPixelWidth) / 2;
        $sheetY = $margin + 80; // Leave space for title
        
        // Draw title
        $title = 'Optimization Scenario ' . $scenario->scenarioId;
        imagestring($image, 5, $imageWidth / 2 - (strlen($title) * 9) / 2, 20, $title, $black);
        
        // Draw info
        $info = 'Wastage: ' . number_format($scenario->wastagePercentage, 2) . '% | ' .
                'Yield: ' . number_format($scenario->yieldPercentage, 2) . '% | ' .
                'Pieces: ' . $scenario->totalPieces;
        imagestring($image, 3, $imageWidth / 2 - (strlen($info) * 6) / 2, 45, $info, $black);
        
        // Draw sheet boundary
        imagerectangle($image, $sheetX, $sheetY, 
                      $sheetX + $sheetPixelWidth, $sheetY + $sheetPixelHeight, $black);
        
        // Draw placements
        foreach ($placements as $index => $placement) {
            // Calculate dimensions based on rotation
            $isRotated = (bool)$placement['IsRotated'];
            $width = $isRotated ? $placement['Length'] : $placement['Width'];
            $height = $isRotated ? $placement['Width'] : $placement['Length'];
            
            // Calculate pixel coordinates
            $x1 = $sheetX + ($placement['PositionX'] * $scale);
            $y1 = $sheetY + ($placement['PositionY'] * $scale);
            $x2 = $x1 + ($width * $scale);
            $y2 = $y1 + ($height * $scale);
            
            // Get color for this piece
            $colorIndex = $placement['PieceID'] % count($pieceColors);
            $color = $pieceColors[$colorIndex];
            
            // Fill rectangle
            imagefilledrectangle($image, $x1, $y1, $x2, $y2, $color);
            
            // Draw border
            imagerectangle($image, $x1, $y1, $x2, $y2, $black);
            
            // Draw piece code (if space allows)
            if (($x2 - $x1) > 40 && ($y2 - $y1) > 15) {
                $textX = $x1 + (($x2 - $x1) / 2) - (strlen($placement['PieceCode']) * 6) / 2;
                $textY = $y1 + (($y2 - $y1) / 2) - 4;
                imagestring($image, 2, $textX, $textY, $placement['PieceCode'], $white);
            }
        }
        
        // Generate filename
        $filename = 'scenario_' . $scenario->scenarioId . '_' . date('Ymd_His') . '.png';
        $filepath = __DIR__ . '/../../exports/' . $filename;
        
        // Ensure exports directory exists
        $exportDir = __DIR__ . '/../../exports';
        if (!is_dir($exportDir)) {
            mkdir($exportDir, 0755, true);
        }
        
        // Save image
        imagepng($image, $filepath);
        
        // Free memory
        imagedestroy($image);
        
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'format' => 'png'
        ];
    }
    
    /**
     * Export scenario to CSV format
     * Includes scenario metrics and placement coordinates
     * 
     * @param Scenario $scenario Scenario object
     * @param array $placements Placement data
     * @param array $runDetails Run details
     * @return array Export result
     */
    private function exportToCSV($scenario, $placements, $runDetails) {
        // Generate filename
        $filename = 'scenario_' . $scenario->scenarioId . '_' . date('Ymd_His') . '.csv';
        $filepath = __DIR__ . '/../../exports/' . $filename;
        
        // Ensure exports directory exists
        $exportDir = __DIR__ . '/../../exports';
        if (!is_dir($exportDir)) {
            mkdir($exportDir, 0755, true);
        }
        
        // Open file for writing
        $file = fopen($filepath, 'w');
        
        if (!$file) {
            throw new Exception('Failed to create CSV file');
        }
        
        // Write scenario information section
        fputcsv($file, ['SCENARIO INFORMATION']);
        fputcsv($file, ['Scenario ID', $scenario->scenarioId]);
        fputcsv($file, ['Rank', $scenario->scenarioRank]);
        fputcsv($file, ['Optimization Mode', $runDetails['OptimizationMode']]);
        fputcsv($file, ['Execution Date', $runDetails['ExecutionDate']]);
        fputcsv($file, []); // Empty line
        
        // Write sheet information section
        fputcsv($file, ['SHEET INFORMATION']);
        fputcsv($file, ['Material Type', $runDetails['SheetMaterial']]);
        fputcsv($file, ['Length', $runDetails['SheetLength'], $runDetails['SheetUnit']]);
        fputcsv($file, ['Width', $runDetails['SheetWidth'], $runDetails['SheetUnit']]);
        fputcsv($file, ['Kerf Width', $runDetails['KerfWidth'], $runDetails['KerfUnit']]);
        fputcsv($file, []); // Empty line
        
        // Write optimization results section
        fputcsv($file, ['OPTIMIZATION RESULTS']);
        fputcsv($file, ['Sheets Used', $scenario->sheetsUsed]);
        fputcsv($file, ['Total Pieces', $scenario->totalPieces]);
        fputcsv($file, ['Wastage Percentage', number_format($scenario->wastagePercentage, 2) . '%']);
        fputcsv($file, ['Yield Percentage', number_format($scenario->yieldPercentage, 2) . '%']);
        fputcsv($file, []); // Empty line
        
        // Write placements section
        fputcsv($file, ['PIECE PLACEMENTS']);
        fputcsv($file, [
            'Placement ID',
            'Piece ID',
            'Piece Code',
            'Sheet Index',
            'Position X',
            'Position Y',
            'Length',
            'Width',
            'Is Rotated',
            'Unit'
        ]);
        
        foreach ($placements as $placement) {
            fputcsv($file, [
                $placement['PlacementID'],
                $placement['PieceID'],
                $placement['PieceCode'],
                $placement['SheetIndex'],
                $placement['PositionX'],
                $placement['PositionY'],
                $placement['Length'],
                $placement['Width'],
                $placement['IsRotated'] ? 'Yes' : 'No',
                $placement['Unit']
            ]);
        }
        
        // Close file
        fclose($file);
        
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'format' => 'csv'
        ];
    }
    
    /**
     * Export scenario to DXF format (optional)
     * Exports cutting paths for CAD/CAM systems
     * 
     * @param Scenario $scenario Scenario object
     * @param array $placements Placement data
     * @param array $runDetails Run details
     * @return array Export result
     */
    private function exportToDXF($scenario, $placements, $runDetails) {
        // Generate filename
        $filename = 'scenario_' . $scenario->scenarioId . '_' . date('Ymd_His') . '.dxf';
        $filepath = __DIR__ . '/../../exports/' . $filename;
        
        // Ensure exports directory exists
        $exportDir = __DIR__ . '/../../exports';
        if (!is_dir($exportDir)) {
            mkdir($exportDir, 0755, true);
        }
        
        // Open file for writing
        $file = fopen($filepath, 'w');
        
        if (!$file) {
            throw new Exception('Failed to create DXF file');
        }
        
        // Write DXF header
        $this->writeDXFHeader($file);
        
        // Write entities section
        fwrite($file, "0\nSECTION\n2\nENTITIES\n");
        
        // Draw sheet boundary as polyline
        $this->writeDXFRectangle($file, 0, 0, 
                                 $runDetails['SheetWidth'], 
                                 $runDetails['SheetLength'], 
                                 'SHEET_BOUNDARY');
        
        // Draw each placement as a rectangle
        foreach ($placements as $placement) {
            // Calculate dimensions based on rotation
            $isRotated = (bool)$placement['IsRotated'];
            $width = $isRotated ? $placement['Length'] : $placement['Width'];
            $height = $isRotated ? $placement['Width'] : $placement['Length'];
            
            $layerName = 'PIECE_' . $placement['PieceCode'];
            
            $this->writeDXFRectangle($file, 
                                    $placement['PositionX'], 
                                    $placement['PositionY'],
                                    $width, 
                                    $height, 
                                    $layerName);
        }
        
        // End entities section
        fwrite($file, "0\nENDSEC\n");
        
        // Write DXF footer
        fwrite($file, "0\nEOF\n");
        
        // Close file
        fclose($file);
        
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'format' => 'dxf'
        ];
    }
    
    /**
     * Write DXF file header
     * 
     * @param resource $file File handle
     */
    private function writeDXFHeader($file) {
        fwrite($file, "0\nSECTION\n2\nHEADER\n");
        fwrite($file, "9\n\$ACADVER\n1\nAC1015\n"); // AutoCAD 2000 format
        fwrite($file, "0\nENDSEC\n");
        
        // Tables section (minimal)
        fwrite($file, "0\nSECTION\n2\nTABLES\n");
        fwrite($file, "0\nENDSEC\n");
    }
    
    /**
     * Write a rectangle to DXF file
     * 
     * @param resource $file File handle
     * @param float $x X coordinate
     * @param float $y Y coordinate
     * @param float $width Width
     * @param float $height Height
     * @param string $layer Layer name
     */
    private function writeDXFRectangle($file, $x, $y, $width, $height, $layer) {
        // Draw rectangle as 4 lines
        $points = [
            [$x, $y, $x + $width, $y],                    // Bottom
            [$x + $width, $y, $x + $width, $y + $height], // Right
            [$x + $width, $y + $height, $x, $y + $height],// Top
            [$x, $y + $height, $x, $y]                    // Left
        ];
        
        foreach ($points as $point) {
            fwrite($file, "0\nLINE\n");
            fwrite($file, "8\n$layer\n");
            fwrite($file, "10\n" . $point[0] . "\n");
            fwrite($file, "20\n" . $point[1] . "\n");
            fwrite($file, "30\n0.0\n");
            fwrite($file, "11\n" . $point[2] . "\n");
            fwrite($file, "21\n" . $point[3] . "\n");
            fwrite($file, "31\n0.0\n");
        }
    }
}
