<?php

require_once __DIR__ . '/../models/Sheet.php';
require_once __DIR__ . '/../models/CutPiece.php';
require_once __DIR__ . '/../models/Kerf.php';
require_once __DIR__ . '/../services/NestingEngine.php';
require_once __DIR__ . '/../services/ScenarioGenerator.php';
require_once __DIR__ . '/../services/AutoFillOptimizer.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Database.php';

/**
 * Optimization Controller
 * 
 * Handles optimization execution endpoint.
 * Supports two modes:
 * 1. Manual mode: User specifies piece quantities
 * 2. Auto-fill mode: System calculates optimal quantities
 */
class OptimizationController {
    private $db;
    private $sheet;
    private $piece;
    private $kerf;
    
    // Performance limits
    const MAX_PIECES = 100;
    const OPTIMIZATION_TIMEOUT = 30; // seconds
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->db = new Database();
        $this->sheet = new Sheet($this->db);
        $this->piece = new CutPiece($this->db);
        $this->kerf = new Kerf($this->db);
    }
    
    /**
     * Route the request to the appropriate method
     * 
     * @param string $method HTTP method (POST)
     */
    public function handleRequest($method) {
        try {
            switch ($method) {
                case 'POST':
                    $this->optimize();
                    break;
                    
                default:
                    Response::error('Method not allowed', 'METHOD_NOT_ALLOWED', [], 405);
            }
        } catch (Exception $e) {
            // Log the error for debugging
            error_log('OptimizationController Error: ' . $e->getMessage());
            
            // Return user-friendly error message
            Response::serverError('An error occurred while processing your request. Please try again.');
        }
    }
    
    /**
     * POST /api/optimize - Execute optimization
     * 
     * For Manual Mode:
     * {
     *   "sheetId": 1,
     *   "pieces": [{"pieceId": 1, "quantity": 10}],
     *   "kerfId": 1,
     *   "mode": "minimize_wastage"
     * }
     * 
     * For Auto-Fill Mode:
     * {
     *   "sheetId": 1,
     *   "kerfId": 1,
     *   "mode": "auto_fill",
     *   "pieceIds": [1, 2, 3]  // Optional: specific pieces, or uses all active
     * }
     */
    private function optimize() {
        try {
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                Response::validationError([], 'Invalid JSON input');
            }
            
            $mode = $input['mode'] ?? 'minimize_wastage';
            
            // Route to appropriate optimization method
            if ($mode === 'auto_fill') {
                $this->autoFillOptimize($input);
            } else {
                $this->manualOptimize($input);
            }
            
        } catch (Exception $e) {
            error_log('Optimization error: ' . $e->getMessage());
            
            if (strpos($e->getMessage(), 'Validation failed') !== false) {
                Response::validationError([], $e->getMessage());
            }
            
            if (strpos($e->getMessage(), 'not found') !== false) {
                Response::notFound($e->getMessage());
            }
            
            Response::serverError('Failed to execute optimization');
        }
    }
    
    /**
     * Auto-fill optimization - calculates optimal quantities automatically
     */
    private function autoFillOptimize($input) {
        // Validate required fields
        $errors = [];
        if (!isset($input['sheetId']) || !is_numeric($input['sheetId'])) {
            $errors['sheetId'] = 'Valid sheet ID is required';
        }
        if (!isset($input['kerfId']) || !is_numeric($input['kerfId'])) {
            $errors['kerfId'] = 'Valid kerf ID is required';
        }
        if (!empty($errors)) {
            Response::validationError($errors, 'Validation failed');
        }
        
        $sheetId = $input['sheetId'];
        $kerfId = $input['kerfId'];
        $pieceIds = $input['pieceIds'] ?? null; // Optional: specific pieces
        
        // Fetch sheet data
        $sheetData = $this->fetchSheetData($sheetId);
        if (!$sheetData) {
            Response::notFound('Sheet not found');
        }
        
        // Fetch kerf data
        $kerfData = $this->fetchKerfData($kerfId);
        if (!$kerfData) {
            Response::notFound('Kerf not found');
        }
        
        // Fetch all active pieces or specific pieces
        $pieceTypes = $this->fetchAllActivePieces($pieceIds);
        if (empty($pieceTypes)) {
            Response::validationError(['pieces' => 'No active pieces found'], 'No pieces available');
        }
        
        // Set timeout
        set_time_limit(self::OPTIMIZATION_TIMEOUT);
        
        // Execute auto-fill optimization
        $optimizer = new AutoFillOptimizer($sheetData, $pieceTypes, $kerfData['KerfWidth']);
        $scenarios = $optimizer->generateAutoFillScenarios();
        
        if (empty($scenarios)) {
            Response::error(
                'Unable to fit any pieces on the selected sheet.',
                'OPTIMIZATION_FAILED',
                ['suggestions' => ['Select a larger sheet', 'Check piece dimensions']]
            );
        }
        
        // Store results with calculated quantities
        $runId = $this->storeAutoFillResults($sheetId, $kerfId, 'auto_fill', $scenarios);
        
        // Prepare response
        $scenarioSummaries = [];
        foreach ($scenarios as $scenario) {
            $scenarioSummaries[] = [
                'scenarioId' => $scenario['scenarioId'] ?? null,
                'rank' => $scenario['scenarioRank'],
                'strategy' => $scenario['strategyName'],
                'sheetsUsed' => $scenario['sheetsUsed'],
                'totalPieces' => $scenario['totalPieces'],
                'wastagePercentage' => round($scenario['wastagePercentage'], 2),
                'yieldPercentage' => round($scenario['yieldPercentage'], 2),
                'pieceBreakdown' => $scenario['pieceBreakdown'] ?? [],
                'diagramData' => $scenario['diagramData']
            ];
        }
        
        Response::created([
            'runId' => $runId,
            'mode' => 'auto_fill',
            'scenarios' => $scenarioSummaries
        ], 'Auto-fill optimization completed successfully');
    }
    
    /**
     * Manual optimization with specified quantities
     */
    private function manualOptimize($input) {
        // Validate input parameters
        $validationErrors = $this->validateInput($input);
        if (!empty($validationErrors)) {
            Response::validationError($validationErrors, 'Validation failed');
        }
        
        // Extract input parameters
        $sheetId = $input['sheetId'];
        $piecesInput = $input['pieces'];
        $kerfId = $input['kerfId'];
        $mode = $input['mode'] ?? 'minimize_wastage';
        
        // Fetch sheet data
        $sheetData = $this->fetchSheetData($sheetId);
        if (!$sheetData) {
            Response::notFound('Sheet not found');
        }
        
        // Fetch kerf data
        $kerfData = $this->fetchKerfData($kerfId);
        if (!$kerfData) {
            Response::notFound('Kerf not found');
        }
        
        // Fetch and prepare pieces data
        $piecesData = $this->fetchPiecesData($piecesInput);
        if (empty($piecesData)) {
            Response::validationError(['pieces' => 'No valid pieces found'], 'Invalid pieces');
        }
        
        // Calculate total quantity
        $totalQuantity = array_sum(array_column($piecesInput, 'quantity'));
        
        // Check piece count limit
        if ($totalQuantity > self::MAX_PIECES) {
            Response::error(
                "Total piece count ({$totalQuantity}) exceeds maximum limit of " . self::MAX_PIECES,
                'PIECE_LIMIT_EXCEEDED',
                ['totalQuantity' => $totalQuantity, 'maxAllowed' => self::MAX_PIECES],
                400
            );
        }
        
        // Set timeout
        set_time_limit(self::OPTIMIZATION_TIMEOUT);
        
        // Execute optimization
        $generator = new ScenarioGenerator($sheetData, $piecesData, $kerfData['KerfWidth']);
        $scenarios = $generator->generateScenarios();
        
        if (empty($scenarios)) {
            $suggestions = $this->generateOptimizationSuggestions($sheetData, $piecesData, $kerfData['KerfWidth']);
            Response::error(
                'Unable to fit the requested pieces on the selected sheet.',
                'OPTIMIZATION_FAILED',
                ['suggestions' => $suggestions],
                400
            );
        }
        
        // Store results
        $runId = $this->storeOptimizationResults($sheetId, $kerfId, $mode, $piecesInput, $scenarios);
        
        // Prepare response
        $scenarioSummaries = $this->prepareScenarioSummaries($scenarios, $runId);
        
        Response::created([
            'runId' => $runId,
            'totalQuantity' => $totalQuantity,
            'scenarios' => $scenarioSummaries
        ], 'Optimization completed successfully');
    }
    
    /**
     * Fetch all active pieces or specific piece IDs
     */
    private function fetchAllActivePieces($pieceIds = null) {
        $pieces = [];
        
        if ($pieceIds && is_array($pieceIds)) {
            // Fetch specific pieces
            foreach ($pieceIds as $pieceId) {
                $pieceObj = $this->piece->read($pieceId);
                if ($pieceObj && $pieceObj->activeStatus) {
                    $pieces[] = [
                        'PieceID' => $pieceObj->pieceId,
                        'Piececode' => $pieceObj->pieceCode,
                        'Length' => $pieceObj->length,
                        'Width' => $pieceObj->width,
                        'RotationAllowed' => $pieceObj->rotationAllowed,
                        'Unit' => $pieceObj->unit
                    ];
                }
            }
        } else {
            // Fetch all active pieces using getActive() method
            $allPieces = $this->piece->getActive();
            foreach ($allPieces as $pieceData) {
                $pieces[] = [
                    'PieceID' => $pieceData['PieceID'],
                    'Piececode' => $pieceData['Piececode'],
                    'Length' => $pieceData['Length'],
                    'Width' => $pieceData['Width'],
                    'RotationAllowed' => $pieceData['RotationAllowed'],
                    'Unit' => $pieceData['Unit']
                ];
            }
        }
        
        return $pieces;
    }
    
    /**
     * Store auto-fill optimization results
     */
    private function storeAutoFillResults($sheetId, $kerfId, $mode, &$scenarios) {
        try {
            $this->db->beginTransaction();
            
            // Insert OptimizationRuns record
            $runId = $this->db->insert(
                "INSERT INTO OptimizationRuns (SheetID, KerfID, OptimizationMode, ExecutionDate) VALUES (:sheetId, :kerfId, :mode, GETDATE())",
                ['sheetId' => $sheetId, 'kerfId' => $kerfId, 'mode' => $mode]
            );
            
            // Insert input pieces based on calculated quantities from first scenario
            if (!empty($scenarios) && isset($scenarios[0]['calculatedQuantities'])) {
                foreach ($scenarios[0]['calculatedQuantities'] as $pieceId => $quantity) {
                    if ($quantity > 0) {
                        $this->db->execute(
                            "INSERT INTO OptimizationInputPieces (RunID, PieceID, Quantity) VALUES (:runId, :pieceId, :quantity)",
                            ['runId' => $runId, 'pieceId' => $pieceId, 'quantity' => $quantity]
                        );
                    }
                }
            }
            
            // Insert scenarios
            foreach ($scenarios as &$scenario) {
                $scenarioId = $this->db->insert(
                    "INSERT INTO Scenarios (RunID, ScenarioRank, SheetsUsed, TotalPieces, WastagePercentage, YieldPercentage, DiagramData) 
                     VALUES (:runId, :rank, :sheetsUsed, :totalPieces, :wastage, :yield, :diagramData)",
                    [
                        'runId' => $runId,
                        'rank' => $scenario['scenarioRank'],
                        'sheetsUsed' => $scenario['sheetsUsed'],
                        'totalPieces' => $scenario['totalPieces'],
                        'wastage' => $scenario['wastagePercentage'],
                        'yield' => $scenario['yieldPercentage'],
                        'diagramData' => $scenario['diagramData']
                    ]
                );
                
                $scenario['scenarioId'] = $scenarioId;
                
                // Insert placements
                foreach ($scenario['placements'] as $placement) {
                    $pieceId = $placement['pieceId'] ?? $placement['PieceID'] ?? null;
                    if ($pieceId === null) continue;
                    
                    $this->db->execute(
                        "INSERT INTO ScenarioPlacements (ScenarioID, PieceID, SheetIndex, PositionX, PositionY, IsRotated) 
                         VALUES (:scenarioId, :pieceId, :sheetIndex, :posX, :posY, :isRotated)",
                        [
                            'scenarioId' => $scenarioId,
                            'pieceId' => $pieceId,
                            'sheetIndex' => 0,
                            'posX' => $placement['x'],
                            'posY' => $placement['y'],
                            'isRotated' => isset($placement['isRotated']) && $placement['isRotated'] ? 1 : 0
                        ]
                    );
                }
            }
            
            $this->db->commit();
            return $runId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Validate optimization input parameters (for manual mode)
     * 
     * @param array $input Input data
     * @return array Validation errors
     */
    private function validateInput($input) {
        $errors = [];
        
        // Validate sheetId
        if (!isset($input['sheetId']) || !is_numeric($input['sheetId']) || $input['sheetId'] <= 0) {
            $errors['sheetId'] = 'Valid sheet ID is required';
        }
        
        // Validate pieces
        if (!isset($input['pieces']) || !is_array($input['pieces']) || empty($input['pieces'])) {
            $errors['pieces'] = 'At least one piece with quantity is required';
        } else {
            // Validate each piece entry
            foreach ($input['pieces'] as $index => $piece) {
                if (!isset($piece['pieceId']) || !is_numeric($piece['pieceId']) || $piece['pieceId'] <= 0) {
                    $errors["pieces[$index].pieceId"] = 'Valid piece ID is required';
                }
                
                if (!isset($piece['quantity']) || !is_numeric($piece['quantity']) || $piece['quantity'] <= 0) {
                    $errors["pieces[$index].quantity"] = 'Quantity must be a positive number';
                }
            }
        }
        
        // Validate kerfId
        if (!isset($input['kerfId']) || !is_numeric($input['kerfId']) || $input['kerfId'] <= 0) {
            $errors['kerfId'] = 'Valid kerf ID is required';
        }
        
        return $errors;
    }
    
    /**
     * Fetch sheet data from database
     * 
     * @param int $sheetId Sheet ID
     * @return array|null Sheet data
     */
    private function fetchSheetData($sheetId) {
        try {
            $sheetObj = $this->sheet->read($sheetId);
            
            if (!$sheetObj) {
                return null;
            }
            
            // Check if sheet is active
            if (!$sheetObj->activeStatus) {
                throw new Exception('Selected sheet is not active');
            }
            
            return [
                'SheetID' => $sheetObj->sheetId,
                'MaterialType' => $sheetObj->materialType,
                'Thickness' => $sheetObj->thickness,
                'Length' => $sheetObj->length,
                'Width' => $sheetObj->width,
                'Unit' => $sheetObj->unit
            ];
        } catch (Exception $e) {
            error_log('Fetch sheet data error: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Fetch kerf data from database
     * 
     * @param int $kerfId Kerf ID
     * @return array|null Kerf data
     */
    private function fetchKerfData($kerfId) {
        try {
            $kerfObj = $this->kerf->read($kerfId);
            
            if (!$kerfObj) {
                return null;
            }
            
            return [
                'KerfID' => $kerfObj->kerfId,
                'MaterialType' => $kerfObj->materialType,
                'KerfWidth' => $kerfObj->kerfWidth,
                'Unit' => $kerfObj->unit
            ];
        } catch (Exception $e) {
            error_log('Fetch kerf data error: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Fetch pieces data from database and prepare for optimization
     * 
     * @param array $piecesInput Array of piece IDs with quantities
     * @return array Array of pieces with quantities
     */
    private function fetchPiecesData($piecesInput) {
        $piecesData = [];
        
        try {
            foreach ($piecesInput as $pieceInput) {
                $pieceId = $pieceInput['pieceId'];
                $quantity = $pieceInput['quantity'];
                
                $pieceObj = $this->piece->read($pieceId);
                
                if (!$pieceObj) {
                    throw new Exception("Piece with ID $pieceId not found");
                }
                
                // Check if piece is active
                if (!$pieceObj->activeStatus) {
                    throw new Exception("Piece with ID $pieceId is not active");
                }
                
                $piecesData[] = [
                    'PieceID' => $pieceObj->pieceId,
                    'Piececode' => $pieceObj->pieceCode,
                    'Length' => $pieceObj->length,
                    'Width' => $pieceObj->width,
                    'RotationAllowed' => $pieceObj->rotationAllowed,
                    'Unit' => $pieceObj->unit,
                    'Quantity' => $quantity
                ];
            }
            
            return $piecesData;
        } catch (Exception $e) {
            error_log('Fetch pieces data error: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Store optimization results in database
     * 
     * @param int $sheetId Sheet ID
     * @param int $kerfId Kerf ID
     * @param string $mode Optimization mode
     * @param array $piecesInput Input pieces with quantities
     * @param array $scenarios Generated scenarios
     * @return int Run ID
     */
    private function storeOptimizationResults($sheetId, $kerfId, $mode, $piecesInput, $scenarios) {
        try {
            // Begin transaction
            $this->db->beginTransaction();
            
            // Insert OptimizationRuns record
            $runQuery = "INSERT INTO OptimizationRuns (SheetID, KerfID, OptimizationMode, ExecutionDate)
                         VALUES (:sheetId, :kerfId, :mode, GETDATE())";
            
            $runId = $this->db->insert($runQuery, [
                'sheetId' => $sheetId,
                'kerfId' => $kerfId,
                'mode' => $mode
            ]);
            
            // Insert OptimizationInputPieces records
            foreach ($piecesInput as $pieceInput) {
                $inputQuery = "INSERT INTO OptimizationInputPieces (RunID, PieceID, Quantity)
                               VALUES (:runId, :pieceId, :quantity)";
                
                $this->db->execute($inputQuery, [
                    'runId' => $runId,
                    'pieceId' => $pieceInput['pieceId'],
                    'quantity' => $pieceInput['quantity']
                ]);
            }
            
            // Insert Scenarios and ScenarioPlacements records
            foreach ($scenarios as $scenario) {
                // Insert Scenario record
                $scenarioQuery = "INSERT INTO Scenarios (RunID, ScenarioRank, SheetsUsed, TotalPieces, WastagePercentage, YieldPercentage, DiagramData)
                                  VALUES (:runId, :rank, :sheetsUsed, :totalPieces, :wastage, :yield, :diagramData)";
                
                $scenarioId = $this->db->insert($scenarioQuery, [
                    'runId' => $runId,
                    'rank' => $scenario['scenarioRank'],
                    'sheetsUsed' => $scenario['sheetsUsed'],
                    'totalPieces' => $scenario['totalPieces'],
                    'wastage' => $scenario['wastagePercentage'],
                    'yield' => $scenario['yieldPercentage'],
                    'diagramData' => $scenario['diagramData']
                ]);
                
                // Insert ScenarioPlacements records
                foreach ($scenario['placements'] as $placement) {
                    $placementQuery = "INSERT INTO ScenarioPlacements (ScenarioID, PieceID, SheetIndex, PositionX, PositionY, IsRotated)
                                       VALUES (:scenarioId, :pieceId, :sheetIndex, :posX, :posY, :isRotated)";
                    
                    $this->db->execute($placementQuery, [
                        'scenarioId' => $scenarioId,
                        'pieceId' => $placement['PieceID'],
                        'sheetIndex' => 0, // Currently single-sheet optimization
                        'posX' => $placement['x'],
                        'posY' => $placement['y'],
                        'isRotated' => $placement['isRotated'] ? 1 : 0
                    ]);
                }
                
                // Store scenario ID for response
                $scenario['scenarioId'] = $scenarioId;
            }
            
            // Commit transaction
            $this->db->commit();
            
            return $runId;
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $this->db->rollback();
            error_log('Store optimization results error: ' . $e->getMessage());
            throw new Exception('Failed to store optimization results: ' . $e->getMessage());
        }
    }
    
    /**
     * Prepare scenario summaries for response
     * 
     * @param array $scenarios Generated scenarios
     * @param int $runId Run ID
     * @return array Scenario summaries
     */
    private function prepareScenarioSummaries($scenarios, $runId) {
        $summaries = [];
        
        foreach ($scenarios as $scenario) {
            $summaries[] = [
                'scenarioId' => $scenario['scenarioId'] ?? null,
                'rank' => $scenario['scenarioRank'],
                'strategy' => $scenario['strategyName'],
                'sheetsUsed' => $scenario['sheetsUsed'],
                'totalPieces' => $scenario['totalPieces'],
                'wastagePercentage' => $scenario['wastagePercentage'],
                'yieldPercentage' => $scenario['yieldPercentage'],
                'diagramUrl' => "/api/scenarios/{$scenario['scenarioId']}/diagram"
            ];
        }
        
        return $summaries;
    }
    
    /**
     * Generate specific suggestions for optimization failure
     * 
     * @param array $sheetData Sheet data
     * @param array $piecesData Pieces data
     * @param float $kerfWidth Kerf width
     * @return array Array of suggestions
     */
    private function generateOptimizationSuggestions($sheetData, $piecesData, $kerfWidth) {
        $suggestions = [];
        
        // Calculate total area needed
        $totalPieceArea = 0;
        $largestPieceLength = 0;
        $largestPieceWidth = 0;
        $totalQuantity = 0;
        $rotationDisabledCount = 0;
        
        foreach ($piecesData as $piece) {
            $quantity = $piece['Quantity'] ?? 1;
            $totalQuantity += $quantity;
            $pieceArea = $piece['Length'] * $piece['Width'];
            $totalPieceArea += $pieceArea * $quantity;
            
            if ($piece['Length'] > $largestPieceLength) {
                $largestPieceLength = $piece['Length'];
            }
            if ($piece['Width'] > $largestPieceWidth) {
                $largestPieceWidth = $piece['Width'];
            }
            
            if (!$piece['RotationAllowed']) {
                $rotationDisabledCount++;
            }
        }
        
        $sheetArea = $sheetData['Length'] * $sheetData['Width'];
        
        // Check if pieces are too large for sheet
        if ($largestPieceLength > $sheetData['Length'] && $largestPieceWidth > $sheetData['Width']) {
            $suggestions[] = "Some pieces are too large for the selected sheet. Select a larger sheet or reduce piece dimensions.";
        } else if ($largestPieceLength > $sheetData['Length'] || $largestPieceWidth > $sheetData['Width']) {
            if ($rotationDisabledCount > 0) {
                $suggestions[] = "Some pieces may fit if rotation is enabled. Enable rotation for more pieces.";
            } else {
                $suggestions[] = "Some pieces are too large for the selected sheet. Select a larger sheet.";
            }
        }
        
        // Check if total area exceeds sheet area
        if ($totalPieceArea > $sheetArea * 0.9) { // 90% threshold accounting for kerf
            $suggestions[] = "Total piece area is close to or exceeds sheet area. Reduce piece quantities or select a larger sheet.";
        }
        
        // Check if kerf is too large
        $kerfImpact = ($kerfWidth * $totalQuantity * 2) / $sheetArea;
        if ($kerfImpact > 0.3) { // 30% of sheet area consumed by kerf
            $suggestions[] = "The kerf width is consuming significant space. Consider using a smaller kerf or reducing piece quantities.";
        }
        
        // Check quantity
        if ($totalQuantity > 50) {
            $suggestions[] = "Large number of pieces requested. Try reducing quantities or splitting into multiple optimization runs.";
        }
        
        // General suggestions if no specific issues found
        if (empty($suggestions)) {
            $suggestions = [
                'Reduce piece quantities',
                'Select a larger sheet',
                'Enable rotation for more pieces',
                'Try a different optimization mode'
            ];
        }
        
        return $suggestions;
    }
}
