<?php

require_once __DIR__ . '/NestingEngine.php';

/**
 * AutoFillOptimizer - Efficiently calculates optimal piece quantities
 * 
 * Uses smart estimation and binary search to minimize NestingEngine calls.
 * Given a sheet and available piece types, determines how many of each 
 * piece can fit on the sheet to minimize wastage.
 */
class AutoFillOptimizer {
    private $sheet;
    private $pieceTypes;
    private $kerf;
    private $sheetArea;
    
    /**
     * Constructor
     * 
     * @param array $sheet Sheet data with Length, Width
     * @param array $pieceTypes Array of piece types with PieceID, Length, Width, RotationAllowed
     * @param float $kerf Kerf width
     */
    public function __construct($sheet, $pieceTypes, $kerf) {
        $this->sheet = $sheet;
        $this->pieceTypes = $pieceTypes;
        $this->kerf = $kerf;
        $this->sheetArea = $sheet['Length'] * $sheet['Width'];
    }
    
    /**
     * Generate scenarios with auto-calculated quantities
     * 
     * @return array Array of scenarios with calculated quantities
     */
    public function generateAutoFillScenarios() {
        $scenarios = [];
        
        // Filter pieces that can fit on the sheet
        $validPieces = array_values(array_filter($this->pieceTypes, function($p) {
            return $this->pieceFitsSheet($p);
        }));
        
        if (empty($validPieces)) {
            return [];
        }
        
        // If only one piece type, create just one scenario
        if (count($validPieces) == 1) {
            $scenario = $this->singleTypeFillOptimized($validPieces[0]);
            if ($scenario) {
                $scenario['strategyName'] = 'Optimal Fill';
                $scenario['strategy'] = 'optimal';
                $scenarios[] = $scenario;
            }
            return $scenarios;
        }
        
        // Generate multiple MIXED scenarios using different distribution strategies
        // All strategies use heuristic quantity estimation + single optimizer run
        
        // Strategy 1: Balanced mix (equal distribution of all types)
        $scenario = $this->balancedMixOptimized($validPieces);
        if ($scenario) {
            $scenario['strategyName'] = 'Balanced Mix (All Types)';
            $scenario['strategy'] = 'balanced';
            $scenarios[] = $scenario;
        }
        
        // Strategy 2: Large pieces priority (more large, fewer small)
        $scenario = $this->distributionByPriority($validPieces, 'large_first');
        if ($scenario) {
            $scenario['strategyName'] = 'Large Pieces Priority';
            $scenario['strategy'] = 'large_first';
            $scenarios[] = $scenario;
        }
        
        // Strategy 3: Small pieces priority (more small, fewer large)  
        $scenario = $this->distributionByPriority($validPieces, 'small_first');
        if ($scenario) {
            $scenario['strategyName'] = 'Small Pieces Priority';
            $scenario['strategy'] = 'small_first';
            $scenarios[] = $scenario;
        }
        
        // Strategy 4: Area-weighted mix (proportional to piece area)
        $scenario = $this->areaWeightedMix($validPieces);
        if ($scenario) {
            $scenario['strategyName'] = 'Area-Weighted Mix';
            $scenario['strategy'] = 'area_weighted';
            $scenarios[] = $scenario;
        }
        
        // Strategy 5: Maximize variety (at least N of each type)
        $scenario = $this->maximizeVariety($validPieces);
        if ($scenario) {
            $scenario['strategyName'] = 'Maximum Variety';
            $scenario['strategy'] = 'max_variety';
            $scenarios[] = $scenario;
        }
        
        // Remove duplicates and rank by wastage
        $scenarios = $this->removeDuplicates($scenarios);
        $scenarios = $this->rankScenarios($scenarios);
        
        return array_slice($scenarios, 0, 5);
    }
    
    /**
     * Distribution by priority: allocates sheet space based on piece size priority
     * Uses heuristic estimation - runs optimizer only once
     */
    private function distributionByPriority($validPieces, $mode) {
        // Sort pieces by area
        $sorted = $validPieces;
        usort($sorted, function($a, $b) use ($mode) {
            $areaA = $a['Length'] * $a['Width'];
            $areaB = $b['Length'] * $b['Width'];
            return $mode === 'large_first' ? ($areaB <=> $areaA) : ($areaA <=> $areaB);
        });
        
        $usableArea = ($this->sheet['Length'] - 2 * $this->kerf) * ($this->sheet['Width'] - 2 * $this->kerf);
        $quantities = [];
        $pieceCount = count($sorted);
        
        // Allocate decreasing shares based on priority
        $remainingShare = 1.0;
        foreach ($sorted as $index => $piece) {
            $pieceArea = ($piece['Length'] + 5) * ($piece['Width'] + 5);
            
            // Higher priority pieces get larger share
            $share = $remainingShare * (0.5 + 0.3 * (($pieceCount - $index) / $pieceCount));
            $remainingShare -= $share * 0.5;
            
            $targetArea = $usableArea * $share * 0.7; // 70% utilization factor
            $estimated = max(1, floor($targetArea / $pieceArea));
            $quantities[$piece['PieceID']] = $estimated;
        }
        
        // Validate and adjust if needed
        return $this->validateAndCreateScenario($quantities, $validPieces);
    }
    
    /**
     * Area-weighted mix: pieces get quantity inversely proportional to their area
     * (more small pieces, fewer large ones)
     */
    private function areaWeightedMix($validPieces) {
        $usableArea = ($this->sheet['Length'] - 2 * $this->kerf) * ($this->sheet['Width'] - 2 * $this->kerf);
        $quantities = [];
        
        // Calculate inverse area weights
        $totalInverseArea = 0;
        foreach ($validPieces as $piece) {
            $totalInverseArea += 1 / ($piece['Length'] * $piece['Width']);
        }
        
        foreach ($validPieces as $piece) {
            $area = $piece['Length'] * $piece['Width'];
            $pieceAreaWithSpacing = ($piece['Length'] + 5) * ($piece['Width'] + 5);
            
            // Weight inversely by area
            $weight = (1 / $area) / $totalInverseArea;
            $shareOfSheet = $usableArea * $weight * 0.65; // 65% utilization target
            
            $estimated = max(1, floor($shareOfSheet / $pieceAreaWithSpacing));
            $quantities[$piece['PieceID']] = $estimated;
        }
        
        return $this->validateAndCreateScenario($quantities, $validPieces);
    }
    
    /**
     * Maximize variety: ensure at least minimum count of each piece type
     * then fill remaining space
     */
    private function maximizeVariety($validPieces) {
        $usableArea = ($this->sheet['Length'] - 2 * $this->kerf) * ($this->sheet['Width'] - 2 * $this->kerf);
        $quantities = [];
        $pieceCount = count($validPieces);
        
        // Start with minimum of 3 of each (or what fits)
        $minPerType = max(2, floor(15 / $pieceCount)); // At least 2, scale down for many types
        
        $usedArea = 0;
        foreach ($validPieces as $piece) {
            $pieceArea = ($piece['Length'] + 5) * ($piece['Width'] + 5);
            $quantities[$piece['PieceID']] = $minPerType;
            $usedArea += $minPerType * $pieceArea;
        }
        
        // If estimated usage exceeds sheet, scale down proportionally
        if ($usedArea > $usableArea * 0.9) {
            $scale = ($usableArea * 0.7) / $usedArea;
            foreach ($quantities as $id => $qty) {
                $quantities[$id] = max(1, floor($qty * $scale));
            }
        }
        
        return $this->validateAndCreateScenario($quantities, $validPieces);
    }
    
    /**
     * Validate quantities fit and create scenario (runs optimizer once)
     */
    private function validateAndCreateScenario($quantities, $validPieces) {
        // First try the estimated quantities
        if ($this->canFit($quantities)) {
            // Try to add more using simple increment
            $improved = true;
            $maxIterations = 20; // Limit iterations
            $iterations = 0;
            
            while ($improved && $iterations < $maxIterations) {
                $improved = false;
                $iterations++;
                
                foreach ($validPieces as $piece) {
                    if (!isset($quantities[$piece['PieceID']])) continue;
                    $testQty = $quantities;
                    $testQty[$piece['PieceID']]++;
                    
                    if ($this->canFit($testQty)) {
                        $quantities = $testQty;
                        $improved = true;
                    }
                }
            }
            
            return $this->createScenarioFromQuantities($quantities);
        }
        
        // If doesn't fit, scale down until it does
        for ($scale = 0.8; $scale >= 0.2; $scale -= 0.1) {
            $scaledQty = [];
            foreach ($quantities as $id => $qty) {
                $scaledQty[$id] = max(1, floor($qty * $scale));
            }
            
            if ($this->canFit($scaledQty)) {
                return $this->createScenarioFromQuantities($scaledQty);
            }
        }
        
        // Fallback: 1 of each
        $fallbackQty = [];
        foreach ($validPieces as $piece) {
            $fallbackQty[$piece['PieceID']] = 1;
        }
        
        if ($this->canFit($fallbackQty)) {
            return $this->createScenarioFromQuantities($fallbackQty);
        }
        
        return null;
    }
    
    /**
     * Optimized single-type fill using grid calculation + binary search
     * 
     * @param array $piece Piece type to fill with
     * @return array|null Scenario or null if failed
     */
    private function singleTypeFillOptimized($piece) {
        // Calculate theoretical maximum using simple grid layout
        $pieceWidth = $piece['Width'] + $this->kerf;
        $pieceHeight = $piece['Length'] + $this->kerf;
        
        // Try both orientations
        $cols1 = floor($this->sheet['Width'] / $pieceWidth);
        $rows1 = floor($this->sheet['Length'] / $pieceHeight);
        $max1 = $cols1 * $rows1;
        
        $cols2 = floor($this->sheet['Width'] / $pieceHeight);
        $rows2 = floor($this->sheet['Length'] / $pieceWidth);
        $max2 = $cols2 * $rows2;
        
        $theoreticalMax = max($max1, $max2);
        
        if ($theoreticalMax < 1) {
            return null;
        }
        
        // Binary search to find actual max that fits
        $low = 1;
        $high = $theoreticalMax;
        $bestQuantity = 0;
        
        while ($low <= $high) {
            $mid = floor(($low + $high) / 2);
            
            if ($this->canFit([$piece['PieceID'] => $mid])) {
                $bestQuantity = $mid;
                $low = $mid + 1;
            } else {
                $high = $mid - 1;
            }
        }
        
        if ($bestQuantity > 0) {
            return $this->createScenarioFromQuantities([$piece['PieceID'] => $bestQuantity]);
        }
        
        return null;
    }
    
    /**
     * Optimized balanced mix - distribute pieces evenly
     * 
     * @param array $validPieces Valid pieces that fit on sheet
     * @return array|null Scenario or null if failed
     */
    private function balancedMixOptimized($validPieces) {
        // Start with estimated quantities based on area
        $quantities = [];
        $pieceCount = count($validPieces);
        
        // Calculate max theoretical for each piece
        foreach ($validPieces as $piece) {
            $pieceArea = ($piece['Length'] + $this->kerf) * ($piece['Width'] + $this->kerf);
            $shareOfSheet = $this->sheetArea / $pieceCount;
            $estimated = floor($shareOfSheet / $pieceArea);
            $quantities[$piece['PieceID']] = max(1, $estimated);
        }
        
        // Try the estimated quantities
        if (!$this->canFit($quantities)) {
            // Scale down proportionally
            for ($scale = 0.9; $scale >= 0.1; $scale -= 0.1) {
                $scaledQty = [];
                foreach ($quantities as $id => $qty) {
                    $scaledQty[$id] = max(1, floor($qty * $scale));
                }
                if ($this->canFit($scaledQty)) {
                    $quantities = $scaledQty;
                    break;
                }
            }
            
            // If still doesn't fit, try just 1 of each
            if (!$this->canFit($quantities)) {
                $quantities = [];
                foreach ($validPieces as $piece) {
                    $quantities[$piece['PieceID']] = 1;
                }
                
                if (!$this->canFit($quantities)) {
                    return null;
                }
            }
        }
        
        // Try to add more pieces
        $improved = true;
        $iterations = 0;
        $maxIterations = 50;
        
        while ($improved && $iterations < $maxIterations) {
            $improved = false;
            $iterations++;
            
            foreach ($validPieces as $piece) {
                $testQty = $quantities;
                $testQty[$piece['PieceID']]++;
                
                if ($this->canFit($testQty)) {
                    $quantities = $testQty;
                    $improved = true;
                }
            }
        }
        
        if (array_sum($quantities) > 0) {
            return $this->createScenarioFromQuantities($quantities);
        }
        
        return null;
    }
    
    /**
     * Check if a piece can fit on the sheet
     */
    private function pieceFitsSheet($piece) {
        $w = $piece['Width'] + $this->kerf;
        $h = $piece['Length'] + $this->kerf;
        
        $fitsNormal = ($h <= $this->sheet['Length'] && $w <= $this->sheet['Width']);
        $fitsRotated = isset($piece['RotationAllowed']) && $piece['RotationAllowed'] &&
                       ($w <= $this->sheet['Length'] && $h <= $this->sheet['Width']);
        
        return $fitsNormal || $fitsRotated;
    }
    
    /**
     * Test if quantities can fit on the sheet
     */
    private function canFit($quantities) {
        $pieces = $this->buildPiecesWithQuantity($quantities);
        
        if (empty($pieces)) {
            return false;
        }
        
        $engine = new NestingEngine($this->sheet, $pieces, $this->kerf);
        $result = $engine->optimize('standard');
        
        return $result['success'];
    }
    
    /**
     * Build pieces array with quantities for NestingEngine
     */
    private function buildPiecesWithQuantity($quantities) {
        $pieces = [];
        
        foreach ($this->pieceTypes as $piece) {
            $qty = $quantities[$piece['PieceID']] ?? 0;
            if ($qty > 0) {
                $p = $piece;
                $p['Quantity'] = $qty;
                $pieces[] = $p;
            }
        }
        
        return $pieces;
    }
    
    /**
     * Create scenario from calculated quantities
     */
    private function createScenarioFromQuantities($quantities) {
        $piecesWithQuantity = $this->buildPiecesWithQuantity($quantities);
        
        $engine = new NestingEngine($this->sheet, $piecesWithQuantity, $this->kerf);
        $result = $engine->optimize('standard');
        
        if (!$result['success']) {
            return null;
        }
        
        $metrics = $result['metrics'];
        
        // Build piece breakdown
        $pieceBreakdown = [];
        foreach ($this->pieceTypes as $piece) {
            $qty = $quantities[$piece['PieceID']] ?? 0;
            if ($qty > 0) {
                $pieceBreakdown[] = [
                    'pieceId' => $piece['PieceID'],
                    'pieceCode' => $piece['Piececode'] ?? ('P' . $piece['PieceID']),
                    'dimensions' => $piece['Length'] . 'x' . $piece['Width'],
                    'quantity' => $qty
                ];
            }
        }
        
        return [
            'sheetsUsed' => 1,
            'totalPieces' => $metrics['totalPieces'],
            'wastagePercentage' => $metrics['wastagePercentage'],
            'yieldPercentage' => $metrics['yieldPercentage'],
            'placements' => $result['placements'],
            'pieceBreakdown' => $pieceBreakdown,
            'calculatedQuantities' => $quantities,
            'metrics' => $metrics,
            'diagramData' => json_encode([
                'sheet' => [
                    'width' => $this->sheet['Width'],
                    'length' => $this->sheet['Length'],
                    'materialType' => $this->sheet['MaterialType'] ?? 'Unknown'
                ],
                'placements' => array_map(function($p) {
                    return [
                        'pieceId' => $p['pieceId'] ?? $p['PieceID'] ?? null,
                        'x' => $p['x'],
                        'y' => $p['y'],
                        'width' => $p['width'],
                        'height' => $p['height'],
                        'isRotated' => $p['isRotated'] ?? false
                    ];
                }, $result['placements']),
                'kerf' => $this->kerf
            ])
        ];
    }
    
    /**
     * Remove duplicate scenarios
     */
    private function removeDuplicates($scenarios) {
        $unique = [];
        $seen = [];
        
        foreach ($scenarios as $scenario) {
            $qtyHash = json_encode($scenario['calculatedQuantities'] ?? []);
            $wastage = round($scenario['wastagePercentage'], 2);
            $key = $qtyHash . '_' . $wastage;
            
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $unique[] = $scenario;
            }
        }
        
        return $unique;
    }
    
    /**
     * Rank scenarios by wastage (lower is better)
     */
    private function rankScenarios($scenarios) {
        usort($scenarios, function($a, $b) {
            if ($a['wastagePercentage'] != $b['wastagePercentage']) {
                return $a['wastagePercentage'] <=> $b['wastagePercentage'];
            }
            return $b['totalPieces'] <=> $a['totalPieces'];
        });
        
        foreach ($scenarios as $i => &$scenario) {
            $scenario['scenarioRank'] = $i + 1;
        }
        
        return $scenarios;
    }
}
