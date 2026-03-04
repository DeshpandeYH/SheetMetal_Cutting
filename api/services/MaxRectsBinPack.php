<?php

/**
 * MaxRectsBinPack - Maximal Rectangles Bin Packing Algorithm
 * 
 * Implements the Maximal Rectangles algorithm for 2D bin packing.
 * This is one of the most efficient algorithms for rectangle packing,
 * maintaining a list of free rectangles and finding optimal placements.
 * 
 * References:
 * - "A Thousand Ways to Pack the Bin" by Jukka Jylänki
 * - rectpack Python library
 * - DeepNest nesting algorithm
 */
class MaxRectsBinPack {
    
    // Sheet dimensions (full sheet)
    private $binWidth;
    private $binHeight;
    
    // Kerf width (margin at sheet boundaries)
    private $kerf;
    
    // Fixed spacing between cut pieces (always 5mm)
    private $pieceSpacing = 5;
    
    // Usable area offset (where pieces can be placed)
    private $offsetX;
    private $offsetY;
    private $usableWidth;
    private $usableHeight;
    
    // List of free rectangles (available space)
    private $freeRectangles = [];
    
    // List of placed rectangles
    private $usedRectangles = [];
    
    // Scoring heuristics
    const BEST_SHORT_SIDE_FIT = 'BSSF';
    const BEST_LONG_SIDE_FIT = 'BLSF';
    const BEST_AREA_FIT = 'BAF';
    const BOTTOM_LEFT = 'BL';
    const CONTACT_POINT = 'CP';
    
    /**
     * Constructor
     * 
     * @param float $width Sheet width
     * @param float $height Sheet height (length)
     * @param float $kerf Kerf width (margin at sheet boundaries)
     */
    public function __construct($width, $height, $kerf = 0) {
        $this->binWidth = $width;
        $this->binHeight = $height;
        $this->kerf = $kerf;
        
        // Calculate usable area (inside kerf boundary)
        $this->offsetX = $kerf;
        $this->offsetY = $kerf;
        $this->usableWidth = $width - (2 * $kerf);
        $this->usableHeight = $height - (2 * $kerf);
        
        // Initialize with usable area as free space (offset by kerf)
        $this->freeRectangles = [
            ['x' => $this->offsetX, 'y' => $this->offsetY, 'width' => $this->usableWidth, 'height' => $this->usableHeight]
        ];
        $this->usedRectangles = [];
    }
    
    /**
     * Reset the packer to initial state
     */
    public function reset() {
        $this->freeRectangles = [
            ['x' => $this->offsetX, 'y' => $this->offsetY, 'width' => $this->usableWidth, 'height' => $this->usableHeight]
        ];
        $this->usedRectangles = [];
    }
    
    /**
     * Insert a rectangle using specified heuristic
     * 
     * @param float $width Rectangle width
     * @param float $height Rectangle height
     * @param bool $allowRotation Allow 90-degree rotation
     * @param string $method Scoring heuristic
     * @param mixed $pieceId Piece identifier
     * @return array|null Placement or null if couldn't fit
     */
    public function insert($width, $height, $allowRotation = true, $method = self::BEST_SHORT_SIDE_FIT, $pieceId = null) {
        // Add piece spacing (5mm) to effective dimensions for placement calculation
        $effectiveWidth = $width + $this->pieceSpacing;
        $effectiveHeight = $height + $this->pieceSpacing;
        
        $bestNode = null;
        $bestScore1 = PHP_INT_MAX;
        $bestScore2 = PHP_INT_MAX;
        $bestRotated = false;
        
        // Find best position for the rectangle
        foreach ($this->freeRectangles as $freeRect) {
            // Try normal orientation
            if ($effectiveWidth <= $freeRect['width'] && $effectiveHeight <= $freeRect['height']) {
                list($score1, $score2) = $this->score($effectiveWidth, $effectiveHeight, $freeRect, $method);
                
                if ($score1 < $bestScore1 || ($score1 == $bestScore1 && $score2 < $bestScore2)) {
                    $bestNode = [
                        'x' => $freeRect['x'],
                        'y' => $freeRect['y'],
                        'width' => $width,
                        'height' => $height
                    ];
                    $bestScore1 = $score1;
                    $bestScore2 = $score2;
                    $bestRotated = false;
                }
            }
            
            // Try rotated orientation
            if ($allowRotation && $effectiveHeight <= $freeRect['width'] && $effectiveWidth <= $freeRect['height']) {
                list($score1, $score2) = $this->score($effectiveHeight, $effectiveWidth, $freeRect, $method);
                
                if ($score1 < $bestScore1 || ($score1 == $bestScore1 && $score2 < $bestScore2)) {
                    $bestNode = [
                        'x' => $freeRect['x'],
                        'y' => $freeRect['y'],
                        'width' => $height,  // Swapped
                        'height' => $width   // Swapped
                    ];
                    $bestScore1 = $score1;
                    $bestScore2 = $score2;
                    $bestRotated = true;
                }
            }
        }
        
        if ($bestNode === null) {
            return null; // Couldn't fit
        }
        
        // Place the rectangle
        $placement = [
            'x' => $bestNode['x'],
            'y' => $bestNode['y'],
            'width' => $bestNode['width'],
            'height' => $bestNode['height'],
            'isRotated' => $bestRotated,
            'pieceId' => $pieceId
        ];
        
        $this->usedRectangles[] = $placement;
        
        // Split free rectangles using piece spacing (5mm between pieces)
        $this->splitFreeRectangles($bestNode, $this->pieceSpacing);
        
        // Remove redundant free rectangles
        $this->pruneFreeRectangles();
        
        return $placement;
    }
    
    /**
     * Calculate score for a placement based on heuristic
     * 
     * @param float $width Effective width (including kerf)
     * @param float $height Effective height (including kerf)
     * @param array $freeRect Free rectangle
     * @param string $method Scoring method
     * @return array [score1, score2]
     */
    private function score($width, $height, $freeRect, $method) {
        switch ($method) {
            case self::BEST_SHORT_SIDE_FIT:
                // Minimize leftover along short side
                $leftoverH = abs($freeRect['width'] - $width);
                $leftoverV = abs($freeRect['height'] - $height);
                return [min($leftoverH, $leftoverV), max($leftoverH, $leftoverV)];
                
            case self::BEST_LONG_SIDE_FIT:
                // Minimize leftover along long side
                $leftoverH = abs($freeRect['width'] - $width);
                $leftoverV = abs($freeRect['height'] - $height);
                return [max($leftoverH, $leftoverV), min($leftoverH, $leftoverV)];
                
            case self::BEST_AREA_FIT:
                // Minimize wasted area
                $areaFit = $freeRect['width'] * $freeRect['height'] - $width * $height;
                $leftoverH = abs($freeRect['width'] - $width);
                $leftoverV = abs($freeRect['height'] - $height);
                return [$areaFit, min($leftoverH, $leftoverV)];
                
            case self::BOTTOM_LEFT:
                // Prefer bottom-left positions
                return [$freeRect['y'], $freeRect['x']];
                
            case self::CONTACT_POINT:
                // Maximize contact with placed pieces or edges
                $contactScore = $this->calculateContactScore($freeRect['x'], $freeRect['y'], $width, $height);
                return [-$contactScore, 0]; // Negative to maximize
                
            default:
                return [0, 0];
        }
    }
    
    /**
     * Calculate contact score - how much edge touches other pieces or bin edges
     */
    private function calculateContactScore($x, $y, $width, $height) {
        $score = 0;
        
        // Contact with left boundary (kerf offset)
        if ($x == $this->offsetX) $score += $height;
        
        // Contact with top boundary (kerf offset)
        if ($y == $this->offsetY) $score += $width;
        
        // Contact with right boundary
        if ($x + $width == $this->offsetX + $this->usableWidth) $score += $height;
        
        // Contact with bottom boundary
        if ($y + $height == $this->offsetY + $this->usableHeight) $score += $width;
        
        // Contact with placed rectangles (using piece spacing)
        foreach ($this->usedRectangles as $used) {
            // Left side contact
            if (abs($x - ($used['x'] + $used['width'] + $this->pieceSpacing)) < 0.001) {
                $overlapY = $this->calculateOverlap($y, $y + $height, $used['y'], $used['y'] + $used['height']);
                $score += $overlapY;
            }
            // Right side contact
            if (abs(($x + $width + $this->pieceSpacing) - $used['x']) < 0.001) {
                $overlapY = $this->calculateOverlap($y, $y + $height, $used['y'], $used['y'] + $used['height']);
                $score += $overlapY;
            }
            // Top contact
            if (abs($y - ($used['y'] + $used['height'] + $this->pieceSpacing)) < 0.001) {
                $overlapX = $this->calculateOverlap($x, $x + $width, $used['x'], $used['x'] + $used['width']);
                $score += $overlapX;
            }
            // Bottom contact
            if (abs(($y + $height + $this->pieceSpacing) - $used['y']) < 0.001) {
                $overlapX = $this->calculateOverlap($x, $x + $width, $used['x'], $used['x'] + $used['width']);
                $score += $overlapX;
            }
        }
        
        return $score;
    }
    
    /**
     * Calculate 1D overlap between two intervals
     */
    private function calculateOverlap($start1, $end1, $start2, $end2) {
        return max(0, min($end1, $end2) - max($start1, $start2));
    }
    
    /**
     * Split free rectangles after placing a new rectangle
     * 
     * @param array $usedNode Placed rectangle
     * @param float $kerf Kerf spacing
     */
    private function splitFreeRectangles($usedNode, $kerf) {
        $newFreeRects = [];
        
        // Effective dimensions including kerf
        $effectiveWidth = $usedNode['width'] + $kerf;
        $effectiveHeight = $usedNode['height'] + $kerf;
        
        foreach ($this->freeRectangles as $freeRect) {
            // Check if this free rectangle intersects with the placed piece
            if (!$this->intersects($freeRect, $usedNode, $kerf)) {
                $newFreeRects[] = $freeRect;
                continue;
            }
            
            // Split horizontally and vertically
            
            // Left part
            if ($usedNode['x'] > $freeRect['x']) {
                $newFreeRects[] = [
                    'x' => $freeRect['x'],
                    'y' => $freeRect['y'],
                    'width' => $usedNode['x'] - $freeRect['x'],
                    'height' => $freeRect['height']
                ];
            }
            
            // Right part
            if ($usedNode['x'] + $effectiveWidth < $freeRect['x'] + $freeRect['width']) {
                $newFreeRects[] = [
                    'x' => $usedNode['x'] + $effectiveWidth,
                    'y' => $freeRect['y'],
                    'width' => $freeRect['x'] + $freeRect['width'] - ($usedNode['x'] + $effectiveWidth),
                    'height' => $freeRect['height']
                ];
            }
            
            // Top part
            if ($usedNode['y'] > $freeRect['y']) {
                $newFreeRects[] = [
                    'x' => $freeRect['x'],
                    'y' => $freeRect['y'],
                    'width' => $freeRect['width'],
                    'height' => $usedNode['y'] - $freeRect['y']
                ];
            }
            
            // Bottom part
            if ($usedNode['y'] + $effectiveHeight < $freeRect['y'] + $freeRect['height']) {
                $newFreeRects[] = [
                    'x' => $freeRect['x'],
                    'y' => $usedNode['y'] + $effectiveHeight,
                    'width' => $freeRect['width'],
                    'height' => $freeRect['y'] + $freeRect['height'] - ($usedNode['y'] + $effectiveHeight)
                ];
            }
        }
        
        $this->freeRectangles = $newFreeRects;
    }
    
    /**
     * Check if free rectangle intersects with placed rectangle (including kerf)
     */
    private function intersects($freeRect, $usedNode, $kerf) {
        $effectiveWidth = $usedNode['width'] + $kerf;
        $effectiveHeight = $usedNode['height'] + $kerf;
        
        return !(
            $freeRect['x'] >= $usedNode['x'] + $effectiveWidth ||
            $freeRect['x'] + $freeRect['width'] <= $usedNode['x'] ||
            $freeRect['y'] >= $usedNode['y'] + $effectiveHeight ||
            $freeRect['y'] + $freeRect['height'] <= $usedNode['y']
        );
    }
    
    /**
     * Remove redundant free rectangles (those contained within others)
     */
    private function pruneFreeRectangles() {
        // First merge adjacent rectangles
        $this->mergeFreeRectangles();
        
        $pruned = [];
        
        for ($i = 0; $i < count($this->freeRectangles); $i++) {
            $rectI = $this->freeRectangles[$i];
            $isContained = false;
            
            for ($j = 0; $j < count($this->freeRectangles); $j++) {
                if ($i == $j) continue;
                $rectJ = $this->freeRectangles[$j];
                
                // Check if rectI is contained within rectJ
                if ($this->isContainedIn($rectI, $rectJ)) {
                    $isContained = true;
                    break;
                }
            }
            
            if (!$isContained) {
                $pruned[] = $rectI;
            }
        }
        
        $this->freeRectangles = $pruned;
    }
    
    /**
     * Merge adjacent free rectangles to reduce fragmentation
     */
    private function mergeFreeRectangles() {
        $merged = true;
        $iterations = 0;
        $maxIterations = 100;
        
        while ($merged && $iterations < $maxIterations) {
            $merged = false;
            $iterations++;
            
            for ($i = 0; $i < count($this->freeRectangles); $i++) {
                for ($j = $i + 1; $j < count($this->freeRectangles); $j++) {
                    $a = $this->freeRectangles[$i];
                    $b = $this->freeRectangles[$j];
                    
                    // Horizontal merge (same y, same height, adjacent x)
                    if (abs($a['y'] - $b['y']) < 0.001 && abs($a['height'] - $b['height']) < 0.001) {
                        if (abs($a['x'] + $a['width'] - $b['x']) < 0.001) {
                            $this->freeRectangles[$i] = [
                                'x' => $a['x'], 'y' => $a['y'],
                                'width' => $a['width'] + $b['width'], 'height' => $a['height']
                            ];
                            array_splice($this->freeRectangles, $j, 1);
                            $merged = true;
                            break;
                        }
                        if (abs($b['x'] + $b['width'] - $a['x']) < 0.001) {
                            $this->freeRectangles[$i] = [
                                'x' => $b['x'], 'y' => $a['y'],
                                'width' => $a['width'] + $b['width'], 'height' => $a['height']
                            ];
                            array_splice($this->freeRectangles, $j, 1);
                            $merged = true;
                            break;
                        }
                    }
                    
                    // Vertical merge (same x, same width, adjacent y)
                    if (abs($a['x'] - $b['x']) < 0.001 && abs($a['width'] - $b['width']) < 0.001) {
                        if (abs($a['y'] + $a['height'] - $b['y']) < 0.001) {
                            $this->freeRectangles[$i] = [
                                'x' => $a['x'], 'y' => $a['y'],
                                'width' => $a['width'], 'height' => $a['height'] + $b['height']
                            ];
                            array_splice($this->freeRectangles, $j, 1);
                            $merged = true;
                            break;
                        }
                        if (abs($b['y'] + $b['height'] - $a['y']) < 0.001) {
                            $this->freeRectangles[$i] = [
                                'x' => $a['x'], 'y' => $b['y'],
                                'width' => $a['width'], 'height' => $a['height'] + $b['height']
                            ];
                            array_splice($this->freeRectangles, $j, 1);
                            $merged = true;
                            break;
                        }
                    }
                }
                if ($merged) break;
            }
        }
    }
    
    /**
     * Check if rectangle A is contained within rectangle B
     */
    private function isContainedIn($a, $b) {
        return (
            $a['x'] >= $b['x'] &&
            $a['y'] >= $b['y'] &&
            $a['x'] + $a['width'] <= $b['x'] + $b['width'] &&
            $a['y'] + $a['height'] <= $b['y'] + $b['height']
        );
    }
    
    /**
     * Get all placed rectangles
     * 
     * @return array Placed rectangles
     */
    public function getUsedRectangles() {
        return $this->usedRectangles;
    }
    
    /**
     * Get remaining free rectangles
     * 
     * @return array Free rectangles
     */
    public function getFreeRectangles() {
        return $this->freeRectangles;
    }
    
    /**
     * Calculate utilization percentage
     * 
     * @return float Utilization percentage (0-100)
     */
    public function getUtilization() {
        $usedArea = 0;
        foreach ($this->usedRectangles as $rect) {
            $usedArea += $rect['width'] * $rect['height'];
        }
        
        $totalArea = $this->binWidth * $this->binHeight;
        
        return ($usedArea / $totalArea) * 100;
    }
    
    /**
     * Calculate wastage percentage
     * 
     * @return float Wastage percentage (0-100)
     */
    public function getWastage() {
        return 100 - $this->getUtilization();
    }
    
    /**
     * Pack multiple rectangles with the same heuristic
     * 
     * @param array $rectangles Array of [width, height, allowRotation, pieceId]
     * @param string $method Scoring heuristic
     * @return array Results with placements and success status
     */
    public function packAll($rectangles, $method = self::BEST_SHORT_SIDE_FIT) {
        $placements = [];
        $success = true;
        $failedPieces = [];
        
        foreach ($rectangles as $rect) {
            $width = $rect['width'] ?? $rect['Width'] ?? $rect[0];
            $height = $rect['height'] ?? $rect['Height'] ?? $rect['Length'] ?? $rect[1];
            $allowRotation = isset($rect['allowRotation']) ? $rect['allowRotation'] : 
                            (isset($rect['RotationAllowed']) ? $rect['RotationAllowed'] : true);
            $pieceId = $rect['pieceId'] ?? $rect['PieceID'] ?? null;
            
            $placement = $this->insert($width, $height, $allowRotation, $method, $pieceId);
            
            if ($placement) {
                $placements[] = $placement;
            } else {
                $success = false;
                $failedPieces[] = $pieceId;
            }
        }
        
        return [
            'success' => $success,
            'placements' => $placements,
            'failedPieces' => $failedPieces,
            'utilization' => $this->getUtilization(),
            'wastage' => $this->getWastage()
        ];
    }
}
