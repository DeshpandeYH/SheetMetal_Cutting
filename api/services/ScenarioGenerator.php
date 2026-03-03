<?php

require_once __DIR__ . '/NestingEngine.php';

/**
 * ScenarioGenerator - Generates multiple optimization scenarios using different strategies
 * 
 * Creates up to 5 distinct optimization scenarios using various sorting and placement
 * strategies, then ranks them by wastage percentage, sheets used, and pieces produced.
 */
class ScenarioGenerator {
    private $sheet;
    private $pieces;
    private $kerf;
    private $startTime;
    private $timeout = 28; // 28 seconds (leave 2 seconds buffer for response)
    
    /**
     * Constructor
     * 
     * @param array $sheet Sheet data with Length, Width
     * @param array $pieces Array of pieces with PieceID, Length, Width, RotationAllowed, Quantity
     * @param float $kerf Kerf width to apply between pieces
     */
    public function __construct($sheet, $pieces, $kerf) {
        $this->sheet = $sheet;
        $this->pieces = $pieces;
        $this->kerf = $kerf;
        $this->startTime = microtime(true);
    }
    
    /**
     * Generate multiple optimization scenarios using different strategies
     * 
     * Generates up to 5 scenarios using:
     * 1. Standard FFDH (area-based, no rotation)
     * 2. FFDH with rotation enabled
     * 3. Width-first sorting
     * 4. Length-first sorting
     * 5. Random permutation
     * 
     * @return array Array of ranked scenarios (max 5)
     */
    public function generateScenarios() {
        $scenarios = [];
        
        // Define optimization strategies
        $strategies = [
            'standard' => 'Standard (Area-based)',
            'with_rotation' => 'With Rotation',
            'width_first' => 'Width-First',
            'length_first' => 'Length-First',
            'random' => 'Random Permutation'
        ];
        
        // Generate scenario for each strategy
        foreach ($strategies as $strategyKey => $strategyName) {
            // Check timeout
            if ($this->isTimeout()) {
                error_log('Scenario generation timeout reached');
                break;
            }
            
            $engine = new NestingEngine($this->sheet, $this->pieces, $this->kerf);
            $result = $engine->optimize($strategyKey);
            
            // Only include successful scenarios
            if ($result['success']) {
                $scenarios[] = $this->createScenario($result, $strategyKey, $strategyName);
            }
        }
        
        // Rank scenarios by wastage, sheets used, and pieces produced
        $rankedScenarios = $this->rankScenarios($scenarios);
        
        // Return up to 5 scenarios
        return array_slice($rankedScenarios, 0, 5);
    }
    
    /**
     * Create a scenario object from optimization result
     * 
     * @param array $result Optimization result from NestingEngine
     * @param string $strategyKey Strategy identifier
     * @param string $strategyName Human-readable strategy name
     * @return array Scenario object
     */
    private function createScenario($result, $strategyKey, $strategyName) {
        $metrics = $result['metrics'];
        $placements = $result['placements'];
        
        // Create diagram data (JSON structure for visualization)
        $diagramData = $this->createDiagramData($placements, $metrics);
        
        return [
            'strategy' => $strategyKey,
            'strategyName' => $strategyName,
            'sheetsUsed' => 1, // Currently single-sheet optimization
            'totalPieces' => $metrics['totalPieces'],
            'wastagePercentage' => $metrics['wastagePercentage'],
            'yieldPercentage' => $metrics['yieldPercentage'],
            'placements' => $placements,
            'remnants' => $metrics['remnants'],
            'diagramData' => json_encode($diagramData),
            'metrics' => $metrics
        ];
    }
    
    /**
     * Rank scenarios by optimization criteria
     * 
     * Primary: Wastage percentage (lower is better)
     * Secondary: Sheets used (fewer is better)
     * Tertiary: Total pieces produced (more is better)
     * 
     * @param array $scenarios Array of scenarios
     * @return array Ranked scenarios with rank field added
     */
    private function rankScenarios($scenarios) {
        // Sort scenarios using multi-criteria comparison
        usort($scenarios, function($a, $b) {
            // Primary: Lower wastage is better
            if ($a['wastagePercentage'] != $b['wastagePercentage']) {
                return $a['wastagePercentage'] <=> $b['wastagePercentage'];
            }
            
            // Secondary: Fewer sheets is better
            if ($a['sheetsUsed'] != $b['sheetsUsed']) {
                return $a['sheetsUsed'] <=> $b['sheetsUsed'];
            }
            
            // Tertiary: More pieces is better
            return $b['totalPieces'] <=> $a['totalPieces'];
        });
        
        // Assign rank numbers
        foreach ($scenarios as $index => &$scenario) {
            $scenario['scenarioRank'] = $index + 1;
        }
        
        return $scenarios;
    }
    
    /**
     * Create diagram data structure for visualization
     * 
     * @param array $placements Array of piece placements
     * @param array $metrics Optimization metrics
     * @return array Diagram data structure
     */
    private function createDiagramData($placements, $metrics) {
        return [
            'sheet' => [
                'width' => $this->sheet['Width'],
                'length' => $this->sheet['Length'],
                'materialType' => isset($this->sheet['MaterialType']) ? $this->sheet['MaterialType'] : 'Unknown',
                'thickness' => isset($this->sheet['Thickness']) ? $this->sheet['Thickness'] : 0
            ],
            'placements' => array_map(function($placement) {
                return [
                    'pieceId' => $placement['PieceID'],
                    'x' => $placement['x'],
                    'y' => $placement['y'],
                    'width' => $placement['width'],
                    'height' => $placement['height'],
                    'isRotated' => $placement['isRotated']
                ];
            }, $placements),
            'remnants' => $metrics['remnants'],
            'kerf' => $this->kerf,
            'metrics' => [
                'totalPieces' => $metrics['totalPieces'],
                'totalSheetArea' => $metrics['totalSheetArea'],
                'totalPieceArea' => $metrics['totalPieceArea'],
                'wastagePercentage' => $metrics['wastagePercentage'],
                'yieldPercentage' => $metrics['yieldPercentage']
            ]
        ];
    }
    
    /**
     * Check if timeout has been reached
     * 
     * @return bool True if timeout exceeded
     */
    private function isTimeout() {
        $elapsed = microtime(true) - $this->startTime;
        return $elapsed >= $this->timeout;
    }
}
