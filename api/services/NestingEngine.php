<?php

/**
 * NestingEngine - Core bin-packing algorithm for sheet metal cutting optimization
 * 
 * Implements First-Fit Decreasing Height (FFDH) shelf-based packing algorithm
 * with support for piece rotation and kerf spacing.
 */
class NestingEngine {
    private $sheet;
    private $pieces;
    private $kerf;
    private $placements = [];
    private $shelves = [];
    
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
    }
    
    /**
     * Execute optimization using FFDH algorithm
     * 
     * @param string $mode Optimization mode (affects sorting strategy)
     * @return array Result with success status, placements, and metrics
     */
    public function optimize($mode = 'standard') {
        // Handle edge cases
        if (empty($this->pieces)) {
            return [
                'success' => true,
                'placements' => [],
                'metrics' => $this->calculateMetrics([])
            ];
        }
        
        // Sort pieces based on mode
        $sortedPieces = $this->sortPieces($mode);
        
        // Execute bin packing
        $result = $this->binPack($sortedPieces);
        
        if (!$result['success']) {
            return $result;
        }
        
        // Calculate metrics
        $metrics = $this->calculateMetrics($result['placements']);
        
        return [
            'success' => true,
            'placements' => $result['placements'],
            'metrics' => $metrics
        ];
    }
    
    /**
     * Sort pieces based on optimization mode
     * 
     * @param string $mode Optimization mode
     * @return array Sorted pieces
     */
    private function sortPieces($mode) {
        $expandedPieces = [];
        
        // Expand pieces by quantity
        foreach ($this->pieces as $piece) {
            $quantity = isset($piece['Quantity']) ? $piece['Quantity'] : 1;
            for ($i = 0; $i < $quantity; $i++) {
                $expandedPieces[] = $piece;
            }
        }
        
        // Sort based on mode
        switch ($mode) {
            case 'width_first':
                usort($expandedPieces, function($a, $b) {
                    return $b['Width'] <=> $a['Width'];
                });
                break;
            
            case 'length_first':
                usort($expandedPieces, function($a, $b) {
                    return $b['Length'] <=> $a['Length'];
                });
                break;
            
            case 'random':
                shuffle($expandedPieces);
                break;
            
            case 'standard':
            case 'with_rotation':
            default:
                // Sort by area (largest first) - FFDH standard
                usort($expandedPieces, function($a, $b) {
                    $areaA = $a['Length'] * $a['Width'];
                    $areaB = $b['Length'] * $b['Width'];
                    return $areaB <=> $areaA;
                });
                break;
        }
        
        return $expandedPieces;
    }
    
    /**
     * Execute First-Fit Decreasing Height bin packing algorithm
     * 
     * @param array $pieces Sorted pieces to pack
     * @return array Result with success status and placements
     */
    private function binPack($pieces) {
        $this->placements = [];
        $this->shelves = [];
        
        // Initialize first shelf
        $currentShelf = [
            'y' => 0,
            'height' => 0,
            'remainingWidth' => $this->sheet['Width']
        ];
        
        foreach ($pieces as $index => $piece) {
            $placed = false;
            
            // Check if piece is too large for sheet (both orientations)
            $fitsNormally = ($piece['Length'] <= $this->sheet['Length'] && $piece['Width'] <= $this->sheet['Width']);
            $fitsRotated = ($piece['Width'] <= $this->sheet['Length'] && $piece['Length'] <= $this->sheet['Width']);
            
            if (!$fitsNormally && !$fitsRotated) {
                return [
                    'success' => false,
                    'error' => 'PIECE_TOO_LARGE',
                    'message' => "Piece {$piece['PieceID']} ({$piece['Length']}x{$piece['Width']}) is too large for the sheet ({$this->sheet['Length']}x{$this->sheet['Width']})",
                    'placements' => $this->placements
                ];
            }
            
            // Try both orientations if rotation allowed
            $orientations = $this->getOrientations($piece);
            
            foreach ($orientations as $orientation) {
                // Try placing on current shelf
                if ($this->tryPlaceOnShelf($piece, $orientation, $currentShelf)) {
                    $placed = true;
                    break;
                }
                
                // Try placing on new shelf
                if ($this->tryPlaceOnNewShelf($piece, $orientation, $currentShelf)) {
                    $placed = true;
                    break;
                }
            }
            
            if (!$placed) {
                return [
                    'success' => false,
                    'error' => 'INSUFFICIENT_SPACE',
                    'message' => "Unable to fit all pieces. Placed {$index} of " . count($pieces) . " pieces.",
                    'placements' => $this->placements
                ];
            }
        }
        
        return [
            'success' => true,
            'placements' => $this->placements
        ];
    }
    
    /**
     * Get possible orientations for a piece
     * 
     * @param array $piece Piece data
     * @return array Array of orientations with width, height, and rotated flag
     */
    private function getOrientations($piece) {
        $orientations = [
            [
                'width' => $piece['Width'],
                'height' => $piece['Length'],
                'rotated' => false
            ]
        ];
        
        // Add rotated orientation if allowed
        if (isset($piece['RotationAllowed']) && $piece['RotationAllowed']) {
            $orientations[] = [
                'width' => $piece['Length'],
                'height' => $piece['Width'],
                'rotated' => true
            ];
        }
        
        return $orientations;
    }
    
    /**
     * Try to place piece on current shelf
     * 
     * @param array $piece Piece data
     * @param array $orientation Orientation data
     * @param array &$currentShelf Current shelf reference
     * @return bool True if placed successfully
     */
    private function tryPlaceOnShelf($piece, $orientation, &$currentShelf) {
        $adjustedWidth = $orientation['width'] + $this->kerf;
        $adjustedHeight = $orientation['height'] + $this->kerf;
        
        // Check if piece fits on current shelf
        if ($adjustedWidth <= $currentShelf['remainingWidth'] && 
            $adjustedHeight <= $currentShelf['height']) {
            
            $x = $this->sheet['Width'] - $currentShelf['remainingWidth'];
            $y = $currentShelf['y'];
            
            // Boundary check
            if (!$this->checkBoundary($x, $y, $orientation['width'], $orientation['height'])) {
                return false;
            }
            
            // Overlap check
            if ($this->checkOverlap($x, $y, $orientation['width'], $orientation['height'])) {
                return false;
            }
            
            // Place the piece
            $this->placements[] = [
                'PieceID' => $piece['PieceID'],
                'x' => $x,
                'y' => $y,
                'width' => $orientation['width'],
                'height' => $orientation['height'],
                'isRotated' => $orientation['rotated']
            ];
            
            $currentShelf['remainingWidth'] -= $adjustedWidth;
            return true;
        }
        
        return false;
    }
    
    /**
     * Try to place piece on a new shelf
     * 
     * @param array $piece Piece data
     * @param array $orientation Orientation data
     * @param array &$currentShelf Current shelf reference
     * @return bool True if placed successfully
     */
    private function tryPlaceOnNewShelf($piece, $orientation, &$currentShelf) {
        $adjustedWidth = $orientation['width'] + $this->kerf;
        $adjustedHeight = $orientation['height'] + $this->kerf;
        
        // Calculate new shelf position
        $newShelfY = $currentShelf['y'] + $currentShelf['height'];
        
        // Check if new shelf fits within sheet
        if ($adjustedWidth <= $this->sheet['Width'] && 
            $newShelfY + $adjustedHeight <= $this->sheet['Length']) {
            
            $x = 0;
            $y = $newShelfY;
            
            // Boundary check
            if (!$this->checkBoundary($x, $y, $orientation['width'], $orientation['height'])) {
                return false;
            }
            
            // Overlap check
            if ($this->checkOverlap($x, $y, $orientation['width'], $orientation['height'])) {
                return false;
            }
            
            // Place the piece
            $this->placements[] = [
                'PieceID' => $piece['PieceID'],
                'x' => $x,
                'y' => $y,
                'width' => $orientation['width'],
                'height' => $orientation['height'],
                'isRotated' => $orientation['rotated']
            ];
            
            // Update current shelf
            $this->shelves[] = $currentShelf;
            $currentShelf = [
                'y' => $newShelfY,
                'height' => $adjustedHeight,
                'remainingWidth' => $this->sheet['Width'] - $adjustedWidth
            ];
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Check if piece placement is within sheet boundaries
     * 
     * @param float $x X position
     * @param float $y Y position
     * @param float $width Piece width
     * @param float $height Piece height
     * @return bool True if within boundaries
     */
    private function checkBoundary($x, $y, $width, $height) {
        return ($x >= 0 && 
                $y >= 0 && 
                $x + $width <= $this->sheet['Width'] && 
                $y + $height <= $this->sheet['Length']);
    }
    
    /**
     * Check if piece overlaps with any existing placements
     * 
     * @param float $x X position
     * @param float $y Y position
     * @param float $width Piece width
     * @param float $height Piece height
     * @return bool True if overlaps
     */
    private function checkOverlap($x, $y, $width, $height) {
        foreach ($this->placements as $placement) {
            // Check if rectangles overlap (including kerf spacing)
            $p1Right = $placement['x'] + $placement['width'] + $this->kerf;
            $p1Bottom = $placement['y'] + $placement['height'] + $this->kerf;
            $p2Right = $x + $width + $this->kerf;
            $p2Bottom = $y + $height + $this->kerf;
            
            // Rectangles overlap if they are NOT separated
            $separated = ($p1Right <= $x) || 
                        ($p2Right <= $placement['x']) || 
                        ($p1Bottom <= $y) || 
                        ($p2Bottom <= $placement['y']);
            
            if (!$separated) {
                return true; // Overlap detected
            }
        }
        
        return false; // No overlap
    }
    
    /**
     * Calculate optimization metrics
     * 
     * @param array $placements Array of placements
     * @return array Metrics including wastage, yield, piece count, and remnants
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
        
        $yieldPercentage = 100 - $wastagePercentage;
        
        // Calculate remnant areas
        $remnants = $this->calculateRemnants($placements);
        
        return [
            'totalPieces' => count($placements),
            'totalSheetArea' => $totalSheetArea,
            'totalPieceArea' => $totalPieceArea,
            'wastagePercentage' => round($wastagePercentage, 2),
            'yieldPercentage' => round($yieldPercentage, 2),
            'remnants' => $remnants
        ];
    }
    
    /**
     * Calculate remnant areas (leftover rectangular regions)
     * 
     * Uses a simplified approach: identifies major remnant regions based on shelf layout
     * 
     * @param array $placements Array of placements
     * @return array Array of remnant objects with x, y, width, height, area
     */
    private function calculateRemnants($placements) {
        $remnants = [];
        
        // If no placements, entire sheet is remnant
        if (empty($placements)) {
            return [
                [
                    'x' => 0,
                    'y' => 0,
                    'width' => $this->sheet['Width'],
                    'height' => $this->sheet['Length'],
                    'area' => $this->sheet['Width'] * $this->sheet['Length']
                ]
            ];
        }
        
        // Find the maximum Y extent (bottom of last shelf)
        $maxY = 0;
        foreach ($placements as $placement) {
            $bottomY = $placement['y'] + $placement['height'] + $this->kerf;
            if ($bottomY > $maxY) {
                $maxY = $bottomY;
            }
        }
        
        // Calculate remnant at bottom of sheet (if any)
        if ($maxY < $this->sheet['Length']) {
            $remnantHeight = $this->sheet['Length'] - $maxY;
            $remnantArea = $this->sheet['Width'] * $remnantHeight;
            
            if ($remnantArea > 0) {
                $remnants[] = [
                    'x' => 0,
                    'y' => $maxY,
                    'width' => $this->sheet['Width'],
                    'height' => $remnantHeight,
                    'area' => round($remnantArea, 2)
                ];
            }
        }
        
        // Calculate remnants at the end of each shelf
        // Group placements by Y position (shelf)
        $shelves = [];
        foreach ($placements as $placement) {
            $shelfY = $placement['y'];
            if (!isset($shelves[$shelfY])) {
                $shelves[$shelfY] = [];
            }
            $shelves[$shelfY][] = $placement;
        }
        
        // For each shelf, find the rightmost piece and calculate remnant
        foreach ($shelves as $shelfY => $shelfPlacements) {
            $maxX = 0;
            $shelfHeight = 0;
            
            foreach ($shelfPlacements as $placement) {
                $rightX = $placement['x'] + $placement['width'] + $this->kerf;
                if ($rightX > $maxX) {
                    $maxX = $rightX;
                }
                
                $pieceHeight = $placement['height'] + $this->kerf;
                if ($pieceHeight > $shelfHeight) {
                    $shelfHeight = $pieceHeight;
                }
            }
            
            // Calculate remnant at end of shelf
            if ($maxX < $this->sheet['Width']) {
                $remnantWidth = $this->sheet['Width'] - $maxX;
                $remnantArea = $remnantWidth * $shelfHeight;
                
                if ($remnantArea > 0) {
                    $remnants[] = [
                        'x' => $maxX,
                        'y' => $shelfY,
                        'width' => $remnantWidth,
                        'height' => $shelfHeight,
                        'area' => round($remnantArea, 2)
                    ];
                }
            }
        }
        
        return $remnants;
    }
}
