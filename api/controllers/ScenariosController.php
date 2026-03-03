<?php

require_once __DIR__ . '/../models/Scenario.php';
require_once __DIR__ . '/../services/ExportService.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Database.php';

/**
 * Scenarios Controller
 * 
 * Handles scenario retrieval and export endpoints.
 * Provides access to scenario details, diagram data, and exports.
 */
class ScenariosController {
    private $db;
    private $scenario;
    private $exportService;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->db = new Database();
        $this->scenario = new Scenario($this->db);
        $this->exportService = new ExportService($this->db);
    }
    
    /**
     * Route the request to the appropriate method
     * 
     * @param string $method HTTP method (GET)
     * @param int|null $id Scenario ID
     * @param string|null $action Action (e.g., 'diagram', 'export')
     * @param string|null $format Export format (e.g., 'pdf', 'png', 'csv', 'dxf')
     */
    public function handleRequest($method, $id = null, $action = null, $format = null) {
        try {
            switch ($method) {
                case 'GET':
                    if ($id === null) {
                        Response::error('Scenario ID is required', 'MISSING_ID', [], 400);
                    }
                    
                    if ($action === 'diagram') {
                        $this->getDiagram($id);
                    } elseif ($action === 'export') {
                        if ($format === null) {
                            Response::error('Export format is required', 'MISSING_FORMAT', [], 400);
                        }
                        $this->exportScenario($id, $format);
                    } else {
                        $this->getScenario($id);
                    }
                    break;
                    
                default:
                    Response::error('Method not allowed', 'METHOD_NOT_ALLOWED', [], 405);
            }
        } catch (Exception $e) {
            // Log the error for debugging
            error_log('ScenariosController Error: ' . $e->getMessage());
            
            // Return user-friendly error message
            Response::serverError('An error occurred while processing your request. Please try again.');
        }
    }
    
    /**
     * GET /api/scenarios/{id} - Get scenario details
     * 
     * Returns complete scenario information including:
     * - Scenario metrics (rank, sheets used, pieces, wastage, yield)
     * - Placements with piece details
     * - Optimization run details (sheet, kerf, mode)
     */
    private function getScenario($id) {
        try {
            // Read scenario
            $scenarioObj = $this->scenario->read($id);
            
            if (!$scenarioObj) {
                Response::notFound('Scenario not found');
            }
            
            // Get placements
            $placements = $scenarioObj->getPlacements();
            
            // Get run details
            $runDetails = $scenarioObj->getRunDetails();
            
            // Prepare response data
            $data = [
                'scenarioId' => $scenarioObj->scenarioId,
                'runId' => $scenarioObj->runId,
                'scenarioRank' => $scenarioObj->scenarioRank,
                'sheetsUsed' => $scenarioObj->sheetsUsed,
                'totalPieces' => $scenarioObj->totalPieces,
                'wastagePercentage' => $scenarioObj->wastagePercentage,
                'yieldPercentage' => $scenarioObj->yieldPercentage,
                'placements' => $this->formatPlacements($placements),
                'runDetails' => [
                    'runId' => $runDetails['RunID'],
                    'optimizationMode' => $runDetails['OptimizationMode'],
                    'executionDate' => $runDetails['ExecutionDate'],
                    'sheet' => [
                        'sheetId' => $runDetails['SheetID'],
                        'materialType' => $runDetails['SheetMaterial'],
                        'length' => $runDetails['SheetLength'],
                        'width' => $runDetails['SheetWidth'],
                        'unit' => $runDetails['SheetUnit']
                    ],
                    'kerf' => [
                        'kerfId' => $runDetails['KerfID'],
                        'kerfWidth' => $runDetails['KerfWidth'],
                        'unit' => $runDetails['KerfUnit']
                    ]
                ]
            ];
            
            Response::success($data, 'Scenario retrieved successfully');
            
        } catch (Exception $e) {
            error_log('Get scenario error: ' . $e->getMessage());
            
            if (strpos($e->getMessage(), 'not found') !== false) {
                Response::notFound('Scenario not found');
            }
            
            Response::serverError('Failed to retrieve scenario');
        }
    }
    
    /**
     * GET /api/scenarios/{id}/diagram - Get diagram data
     * 
     * Returns diagram data in JSON format for rendering.
     * Includes sheet dimensions, placements, and remnant areas.
     */
    private function getDiagram($id) {
        try {
            // Read scenario
            $scenarioObj = $this->scenario->read($id);
            
            if (!$scenarioObj) {
                Response::notFound('Scenario not found');
            }
            
            // Get placements
            $placements = $scenarioObj->getPlacements();
            
            // Get run details for sheet and kerf info
            $runDetails = $scenarioObj->getRunDetails();
            
            // Parse diagram data (stored as JSON)
            $diagramData = json_decode($scenarioObj->diagramData, true);
            
            if (!$diagramData) {
                // If diagram data is not stored, construct it from placements
                $diagramData = $this->constructDiagramData($runDetails, $placements);
            }
            
            // Prepare response
            $data = [
                'scenarioId' => $scenarioObj->scenarioId,
                'sheet' => [
                    'length' => $runDetails['SheetLength'],
                    'width' => $runDetails['SheetWidth'],
                    'unit' => $runDetails['SheetUnit'],
                    'materialType' => $runDetails['SheetMaterial']
                ],
                'kerf' => [
                    'kerfWidth' => $runDetails['KerfWidth'],
                    'unit' => $runDetails['KerfUnit']
                ],
                'placements' => $this->formatPlacementsForDiagram($placements),
                'remnants' => $diagramData['remnants'] ?? [],
                'metrics' => [
                    'sheetsUsed' => $scenarioObj->sheetsUsed,
                    'totalPieces' => $scenarioObj->totalPieces,
                    'wastagePercentage' => $scenarioObj->wastagePercentage,
                    'yieldPercentage' => $scenarioObj->yieldPercentage
                ]
            ];
            
            Response::success($data, 'Diagram data retrieved successfully');
            
        } catch (Exception $e) {
            error_log('Get diagram error: ' . $e->getMessage());
            
            if (strpos($e->getMessage(), 'not found') !== false) {
                Response::notFound('Scenario not found');
            }
            
            Response::serverError('Failed to retrieve diagram data');
        }
    }
    
    /**
     * Format placements for general response
     * 
     * @param array $placements Raw placement data
     * @return array Formatted placements
     */
    private function formatPlacements($placements) {
        $formatted = [];
        
        foreach ($placements as $placement) {
            $formatted[] = [
                'placementId' => $placement['PlacementID'],
                'pieceId' => $placement['PieceID'],
                'pieceCode' => $placement['PieceCode'],
                'sheetIndex' => $placement['SheetIndex'],
                'positionX' => $placement['PositionX'],
                'positionY' => $placement['PositionY'],
                'isRotated' => (bool)$placement['IsRotated'],
                'dimensions' => [
                    'length' => $placement['Length'],
                    'width' => $placement['Width'],
                    'unit' => $placement['Unit']
                ]
            ];
        }
        
        return $formatted;
    }
    
    /**
     * Format placements for diagram rendering
     * 
     * @param array $placements Raw placement data
     * @return array Formatted placements for diagram
     */
    private function formatPlacementsForDiagram($placements) {
        $formatted = [];
        
        foreach ($placements as $placement) {
            // Calculate actual dimensions based on rotation
            $isRotated = (bool)$placement['IsRotated'];
            $width = $isRotated ? $placement['Length'] : $placement['Width'];
            $height = $isRotated ? $placement['Width'] : $placement['Length'];
            
            $formatted[] = [
                'pieceId' => $placement['PieceID'],
                'pieceCode' => $placement['PieceCode'],
                'x' => $placement['PositionX'],
                'y' => $placement['PositionY'],
                'width' => $width,
                'height' => $height,
                'isRotated' => $isRotated,
                'originalDimensions' => [
                    'length' => $placement['Length'],
                    'width' => $placement['Width']
                ]
            ];
        }
        
        return $formatted;
    }
    
    /**
     * Construct diagram data from placements when not stored
     * 
     * @param array $runDetails Run details with sheet info
     * @param array $placements Placement data
     * @return array Diagram data structure
     */
    private function constructDiagramData($runDetails, $placements) {
        // Basic diagram data structure
        return [
            'sheet' => [
                'length' => $runDetails['SheetLength'],
                'width' => $runDetails['SheetWidth']
            ],
            'placements' => $this->formatPlacementsForDiagram($placements),
            'remnants' => [] // Would need calculation logic to determine remnants
        ];
    }
    
    /**
     * GET /api/scenarios/{id}/export/{format} - Export scenario
     * 
     * Exports scenario to specified format (pdf, png, csv, dxf).
     * Returns file download or JSON response with file information.
     * 
     * @param int $id Scenario ID
     * @param string $format Export format
     */
    private function exportScenario($id, $format) {
        try {
            // Validate format
            $validFormats = ['pdf', 'png', 'csv', 'dxf'];
            if (!in_array(strtolower($format), $validFormats)) {
                Response::error(
                    'Invalid export format. Supported formats: ' . implode(', ', $validFormats),
                    'INVALID_FORMAT',
                    [],
                    400
                );
            }
            
            // Export scenario
            $result = $this->exportService->export($id, $format);
            
            if (!$result['success']) {
                Response::error('Export failed', 'EXPORT_FAILED', [], 500);
            }
            
            // Determine content type
            $contentTypes = [
                'pdf' => 'application/pdf',
                'png' => 'image/png',
                'csv' => 'text/csv',
                'dxf' => 'application/dxf'
            ];
            
            $contentType = $contentTypes[$result['format']] ?? 'application/octet-stream';
            
            // Check if file exists
            if (!file_exists($result['filepath'])) {
                Response::error('Export file not found', 'FILE_NOT_FOUND', [], 500);
            }
            
            // Set headers for file download
            header('Content-Type: ' . $contentType);
            header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
            header('Content-Length: ' . filesize($result['filepath']));
            header('Cache-Control: no-cache, must-revalidate');
            header('Pragma: public');
            
            // Output file
            readfile($result['filepath']);
            
            // Optionally delete file after download (uncomment if desired)
            // unlink($result['filepath']);
            
            exit;
            
        } catch (Exception $e) {
            error_log('Export scenario error: ' . $e->getMessage());
            
            if (strpos($e->getMessage(), 'not found') !== false) {
                Response::notFound('Scenario not found');
            }
            
            if (strpos($e->getMessage(), 'library') !== false || 
                strpos($e->getMessage(), 'extension') !== false) {
                Response::error($e->getMessage(), 'LIBRARY_MISSING', [], 500);
            }
            
            Response::serverError('Failed to export scenario');
        }
    }
}
