<?php

/**
 * NestingEngine - Advanced Multi-Algorithm Sheet Metal Cutting Optimizer
 * 
 * Uses multiple algorithms and heuristics to find optimal packing:
 * 1. MaxRects - Maintains free rectangles with multiple selection heuristics
 * 2. Guillotine - Practical for sheet metal (straight cuts)
 * 3. Strip Packing - Grid-based approach for similar pieces
 * 
 * Tries many combinations and returns the best result.
 */

require_once __DIR__ . '/MaxRectsBinPack.php';
require_once __DIR__ . '/GuillotineBinPack.php';

class NestingEngine {
    private $sheet;
    private $pieces;
    private $kerf;
    
    // Fixed spacing between pieces
    const PIECE_SPACING = 5;
    
    public function __construct($sheet, $pieces, $kerf) {
        $this->sheet = $sheet;
        $this->pieces = $pieces;
        $this->kerf = $kerf;
    }
    
    /**
     * Execute optimization using best of multiple algorithms
     */
    public function optimize($mode = 'standard') {
        if (empty($this->pieces)) {
            return [
                'success' => true,
                'placements' => [],
                'metrics' => $this->calculateMetrics([])
            ];
        }
        
        $expandedPieces = $this->expandPieces();
        $results = [];
        
        // Strategy 1: Try strip packing first (best for uniform pieces)
        $stripResult = $this->tryStripPacking($expandedPieces);
        if ($stripResult['success']) {
            $results[] = $stripResult;
        }
        
        // Strategy 2: Try MaxRects with multiple heuristics and sort orders
        $maxRectsResults = $this->tryMaxRects($expandedPieces);
        $results = array_merge($results, $maxRectsResults);
        
        // Strategy 3: Try Guillotine with multiple configurations
        $guillotineResults = $this->tryGuillotine($expandedPieces);
        $results = array_merge($results, $guillotineResults);
        
        // Find best result (highest utilization with all pieces placed)
        $bestResult = $this->selectBestResult($results, count($expandedPieces));
        
        if ($bestResult === null) {
            return [
                'success' => false,
                'error' => 'PACKING_FAILED',
                'message' => 'Unable to pack pieces on sheet',
                'placements' => []
            ];
        }
        
        $metrics = $this->calculateMetrics($bestResult['placements']);
        
        return [
            'success' => $bestResult['success'],
            'placements' => $bestResult['placements'],
            'metrics' => $metrics
        ];
    }
    
    /**
     * Strip packing - Best for pieces of similar or same dimensions
     * Places pieces in rows, filling each row before starting next
     */
    private function tryStripPacking($pieces) {
        $usableWidth = $this->sheet['Width'] - (2 * $this->kerf);
        $usableHeight = $this->sheet['Length'] - (2 * $this->kerf);
        
        // Sort by height descending for better strip packing
        usort($pieces, function($a, $b) {
            return $b['Length'] <=> $a['Length'];
        });
        
        $placements = [];
        $currentX = $this->kerf;
        $currentY = $this->kerf;
        $rowHeight = 0;
        
        foreach ($pieces as $piece) {
            $width = $piece['Width'];
            $height = $piece['Length'];
            $rotated = false;
            
            // Try to fit in current row
            if ($currentX + $width + self::PIECE_SPACING > $this->kerf + $usableWidth) {
                // Try rotated
                if (isset($piece['RotationAllowed']) && $piece['RotationAllowed']) {
                    if ($currentX + $height + self::PIECE_SPACING <= $this->kerf + $usableWidth) {
                        list($width, $height) = [$height, $width];
                        $rotated = true;
                    } else {
                        // Move to next row
                        $currentX = $this->kerf;
                        $currentY += $rowHeight + self::PIECE_SPACING;
                        $rowHeight = 0;
                    }
                } else {
                    // Move to next row
                    $currentX = $this->kerf;
                    $currentY += $rowHeight + self::PIECE_SPACING;
                    $rowHeight = 0;
                }
            }
            
            // Check if piece fits on sheet
            if ($currentY + $height > $this->kerf + $usableHeight) {
                // Try rotated if not already
                if (!$rotated && isset($piece['RotationAllowed']) && $piece['RotationAllowed']) {
                    list($width, $height) = [$piece['Length'], $piece['Width']];
                    $rotated = true;
                    
                    // Reset to start of new row if needed
                    if ($currentX + $width + self::PIECE_SPACING > $this->kerf + $usableWidth) {
                        $currentX = $this->kerf;
                        $currentY += $rowHeight + self::PIECE_SPACING;
                        $rowHeight = 0;
                    }
                    
                    if ($currentY + $height > $this->kerf + $usableHeight) {
                        return ['success' => false, 'placements' => $placements, 'utilization' => 0];
                    }
                } else {
                    return ['success' => false, 'placements' => $placements, 'utilization' => 0];
                }
            }
            
            // Place piece
            $placements[] = [
                'x' => $currentX,
                'y' => $currentY,
                'width' => $width,
                'height' => $height,
                'isRotated' => $rotated,
                'pieceId' => $piece['PieceID']
            ];
            
            $currentX += $width + self::PIECE_SPACING;
            $rowHeight = max($rowHeight, $height);
        }
        
        $utilization = $this->calculateUtilization($placements);
        
        return [
            'success' => true,
            'placements' => $placements,
            'utilization' => $utilization,
            'wastage' => 100 - $utilization
        ];
    }
    
    /**
     * Try MaxRects algorithm with reduced configurations for speed
     */
    private function tryMaxRects($pieces) {
        $results = [];
        
        // Use only the most effective heuristics
        $heuristics = [
            MaxRectsBinPack::BEST_AREA_FIT,
            MaxRectsBinPack::BEST_SHORT_SIDE_FIT,
            MaxRectsBinPack::BOTTOM_LEFT
        ];
        
        // Reduced sort orders
        $sortOrders = ['area', 'height'];
        
        foreach ($sortOrders as $sortOrder) {
            $sortedPieces = $this->sortPieces($pieces, $sortOrder);
            
            foreach ($heuristics as $heuristic) {
                $packer = new MaxRectsBinPack(
                    $this->sheet['Width'],
                    $this->sheet['Length'],
                    $this->kerf
                );
                
                $rectangles = [];
                foreach ($sortedPieces as $piece) {
                    $rectangles[] = [
                        'Width' => $piece['Width'],
                        'Length' => $piece['Length'],
                        'RotationAllowed' => $piece['RotationAllowed'] ?? true,
                        'PieceID' => $piece['PieceID']
                    ];
                }
                
                $result = $packer->packAll($rectangles, $heuristic);
                $result['utilization'] = $packer->getUtilization();
                $result['wastage'] = $packer->getWastage();
                $results[] = $result;
            }
        }
        
        return $results;
    }
    
    /**
     * Try Guillotine algorithm with reduced configurations
     */
    private function tryGuillotine($pieces) {
        $results = [];
        
        // Use most effective rules only
        $selectionRules = [
            GuillotineBinPack::BEST_AREA_FIT,
            GuillotineBinPack::BEST_SHORT_SIDE
        ];
        
        $splitRules = [
            GuillotineBinPack::SPLIT_SHORTER_LEFTOVER,
            GuillotineBinPack::SPLIT_MIN_AREA
        ];
        
        $sortOrders = ['area', 'height'];
        
        foreach ($sortOrders as $sortOrder) {
            $sortedPieces = $this->sortPieces($pieces, $sortOrder);
            
            foreach ($selectionRules as $selectRule) {
                foreach ($splitRules as $splitRule) {
                    $packer = new GuillotineBinPack(
                        $this->sheet['Width'],
                        $this->sheet['Length'],
                        $this->kerf
                    );
                    
                    $rectangles = [];
                    foreach ($sortedPieces as $piece) {
                        $rectangles[] = [
                            'Width' => $piece['Width'],
                            'Length' => $piece['Length'],
                            'RotationAllowed' => $piece['RotationAllowed'] ?? true,
                            'PieceID' => $piece['PieceID']
                        ];
                    }
                    
                    $result = $packer->packAll($rectangles, $selectRule, $splitRule);
                    $result['utilization'] = $packer->getUtilization();
                    $result['wastage'] = $packer->getWastage();
                    $results[] = $result;
                }
            }
        }
        
        return $results;
    }
    
    /**
     * Select best result from all attempts
     */
    private function selectBestResult($results, $totalPieces) {
        $bestResult = null;
        $bestScore = -1;
        
        foreach ($results as $result) {
            if (!$result['success']) continue;
            
            $placedCount = count($result['placements']);
            
            // Only consider if all pieces placed
            if ($placedCount < $totalPieces) continue;
            
            // Score by utilization
            $score = $result['utilization'];
            
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestResult = $result;
            }
        }
        
        // If no complete packing, find best partial
        if ($bestResult === null) {
            $bestPieces = 0;
            foreach ($results as $result) {
                $placedCount = count($result['placements']);
                if ($placedCount > $bestPieces) {
                    $bestPieces = $placedCount;
                    $bestResult = $result;
                }
            }
        }
        
        return $bestResult;
    }
    
    /**
     * Expand pieces by quantity
     */
    private function expandPieces() {
        $expanded = [];
        foreach ($this->pieces as $piece) {
            $quantity = isset($piece['Quantity']) ? (int)$piece['Quantity'] : 1;
            for ($i = 0; $i < $quantity; $i++) {
                $expanded[] = $piece;
            }
        }
        return $expanded;
    }
    
    /**
     * Sort pieces by criteria (descending)
     */
    private function sortPieces($pieces, $criteria = 'area') {
        usort($pieces, function($a, $b) use ($criteria) {
            switch ($criteria) {
                case 'area':
                    return ($b['Length'] * $b['Width']) <=> ($a['Length'] * $a['Width']);
                case 'width':
                    return $b['Width'] <=> $a['Width'];
                case 'height':
                case 'length':
                    return $b['Length'] <=> $a['Length'];
                case 'perimeter':
                    return (2 * ($b['Length'] + $b['Width'])) <=> (2 * ($a['Length'] + $a['Width']));
                case 'maxside':
                    return max($b['Length'], $b['Width']) <=> max($a['Length'], $a['Width']);
                default:
                    return 0;
            }
        });
        return $pieces;
    }
    
    /**
     * Calculate utilization from placements
     */
    private function calculateUtilization($placements) {
        $totalSheetArea = $this->sheet['Length'] * $this->sheet['Width'];
        $usedArea = 0;
        foreach ($placements as $p) {
            $usedArea += $p['width'] * $p['height'];
        }
        return $totalSheetArea > 0 ? ($usedArea / $totalSheetArea) * 100 : 0;
    }
    
    /**
     * Calculate optimization metrics
     */
    private function calculateMetrics($placements) {
        $totalSheetArea = $this->sheet['Length'] * $this->sheet['Width'];
        $totalPieceArea = 0;
        
        foreach ($placements as $placement) {
            $totalPieceArea += $placement['width'] * $placement['height'];
        }
        
        $wastagePercentage = $totalSheetArea > 0 
            ? (($totalSheetArea - $totalPieceArea) / $totalSheetArea) * 100 
            : 0;
        
        return [
            'totalPieces' => count($placements),
            'totalSheetArea' => $totalSheetArea,
            'totalPieceArea' => $totalPieceArea,
            'wastagePercentage' => round($wastagePercentage, 2),
            'yieldPercentage' => round(100 - $wastagePercentage, 2),
            'remnants' => []
        ];
    }
}
