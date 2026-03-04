<?php

/**
 * GuillotineBinPack - Guillotine Cutting Algorithm for Sheet Metal
 * 
 * Implements guillotine cutting which is more practical for sheet metal
 * as it produces straight cuts across the entire sheet/section.
 * 
 * This algorithm maintains free rectangles and splits them using
 * guillotine cuts (horizontal or vertical splits that go edge to edge).
 * 
 * Based on:
 * - "A Thousand Ways to Pack the Bin" by Jukka Jylänki
 * - Guillotine algorithms from rectpack
 */
class GuillotineBinPack {
    
    private $binWidth;
    private $binHeight;
    private $kerf;
    private $pieceSpacing = 5; // Fixed 5mm between pieces
    
    private $offsetX;
    private $offsetY;
    private $usableWidth;
    private $usableHeight;
    
    private $freeRectangles = [];
    private $usedRectangles = [];
    
    // Split rules
    const SPLIT_SHORTER_LEFTOVER = 'SLL';  // Split along shorter leftover
    const SPLIT_LONGER_LEFTOVER = 'LLL';   // Split along longer leftover
    const SPLIT_MIN_AREA = 'SMA';          // Minimize area of smaller piece
    const SPLIT_MAX_AREA = 'LMA';          // Maximize area of smaller piece
    const SPLIT_SHORTER_AXIS = 'SSA';      // Split along shorter axis
    const SPLIT_LONGER_AXIS = 'SLA';       // Split along longer axis
    
    // Selection rules
    const BEST_AREA_FIT = 'BAF';
    const BEST_SHORT_SIDE = 'BSSF';
    const BEST_LONG_SIDE = 'BLSF';
    const WORST_AREA_FIT = 'WAF';
    const WORST_SHORT_SIDE = 'WSSF';
    const WORST_LONG_SIDE = 'WLSF';
    
    public function __construct($width, $height, $kerf = 0) {
        $this->binWidth = $width;
        $this->binHeight = $height;
        $this->kerf = $kerf;
        
        $this->offsetX = $kerf;
        $this->offsetY = $kerf;
        $this->usableWidth = $width - (2 * $kerf);
        $this->usableHeight = $height - (2 * $kerf);
        
        $this->reset();
    }
    
    public function reset() {
        $this->freeRectangles = [
            ['x' => $this->offsetX, 'y' => $this->offsetY, 
             'width' => $this->usableWidth, 'height' => $this->usableHeight]
        ];
        $this->usedRectangles = [];
    }
    
    /**
     * Insert a rectangle using best fit
     */
    public function insert($width, $height, $allowRotation = true, $selectionRule = self::BEST_AREA_FIT, $splitRule = self::SPLIT_SHORTER_LEFTOVER, $pieceId = null) {
        $effectiveWidth = $width + $this->pieceSpacing;
        $effectiveHeight = $height + $this->pieceSpacing;
        
        // Find best free rectangle
        $bestIndex = -1;
        $bestScore = PHP_INT_MAX;
        $bestRotated = false;
        
        for ($i = 0; $i < count($this->freeRectangles); $i++) {
            $freeRect = $this->freeRectangles[$i];
            
            // Try normal orientation
            if ($effectiveWidth <= $freeRect['width'] && $effectiveHeight <= $freeRect['height']) {
                $score = $this->scoreRect($freeRect, $effectiveWidth, $effectiveHeight, $selectionRule);
                if ($score < $bestScore) {
                    $bestScore = $score;
                    $bestIndex = $i;
                    $bestRotated = false;
                }
            }
            
            // Try rotated
            if ($allowRotation && $effectiveHeight <= $freeRect['width'] && $effectiveWidth <= $freeRect['height']) {
                $score = $this->scoreRect($freeRect, $effectiveHeight, $effectiveWidth, $selectionRule);
                if ($score < $bestScore) {
                    $bestScore = $score;
                    $bestIndex = $i;
                    $bestRotated = true;
                }
            }
        }
        
        if ($bestIndex === -1) {
            return null;
        }
        
        $freeRect = $this->freeRectangles[$bestIndex];
        $placedWidth = $bestRotated ? $height : $width;
        $placedHeight = $bestRotated ? $width : $height;
        $placedEffWidth = $placedWidth + $this->pieceSpacing;
        $placedEffHeight = $placedHeight + $this->pieceSpacing;
        
        // Create placement
        $placement = [
            'x' => $freeRect['x'],
            'y' => $freeRect['y'],
            'width' => $placedWidth,
            'height' => $placedHeight,
            'isRotated' => $bestRotated,
            'pieceId' => $pieceId
        ];
        
        $this->usedRectangles[] = $placement;
        
        // Split the free rectangle using guillotine cut
        $this->splitFreeRect($bestIndex, $placedEffWidth, $placedEffHeight, $splitRule);
        
        // Merge adjacent free rectangles
        $this->mergeFreeRectangles();
        
        return $placement;
    }
    
    /**
     * Score a placement based on selection rule
     */
    private function scoreRect($freeRect, $width, $height, $rule) {
        $leftoverH = $freeRect['width'] - $width;
        $leftoverV = $freeRect['height'] - $height;
        
        switch ($rule) {
            case self::BEST_AREA_FIT:
                return $freeRect['width'] * $freeRect['height'] - $width * $height;
            case self::BEST_SHORT_SIDE:
                return min($leftoverH, $leftoverV);
            case self::BEST_LONG_SIDE:
                return max($leftoverH, $leftoverV);
            case self::WORST_AREA_FIT:
                return -($freeRect['width'] * $freeRect['height'] - $width * $height);
            case self::WORST_SHORT_SIDE:
                return -min($leftoverH, $leftoverV);
            case self::WORST_LONG_SIDE:
                return -max($leftoverH, $leftoverV);
            default:
                return $freeRect['width'] * $freeRect['height'] - $width * $height;
        }
    }
    
    /**
     * Split free rectangle after placing a piece
     */
    private function splitFreeRect($index, $placedWidth, $placedHeight, $splitRule) {
        $freeRect = $this->freeRectangles[$index];
        
        // Remove the used free rectangle
        array_splice($this->freeRectangles, $index, 1);
        
        $rightWidth = $freeRect['width'] - $placedWidth;
        $bottomHeight = $freeRect['height'] - $placedHeight;
        
        // Determine split direction based on rule
        $splitHorizontal = $this->decideSplitDirection($freeRect, $placedWidth, $placedHeight, $splitRule);
        
        if ($splitHorizontal) {
            // Horizontal split: right piece gets full height, bottom gets placed width
            if ($rightWidth > 0) {
                $this->freeRectangles[] = [
                    'x' => $freeRect['x'] + $placedWidth,
                    'y' => $freeRect['y'],
                    'width' => $rightWidth,
                    'height' => $freeRect['height']
                ];
            }
            if ($bottomHeight > 0) {
                $this->freeRectangles[] = [
                    'x' => $freeRect['x'],
                    'y' => $freeRect['y'] + $placedHeight,
                    'width' => $placedWidth,
                    'height' => $bottomHeight
                ];
            }
        } else {
            // Vertical split: bottom piece gets full width, right gets placed height
            if ($bottomHeight > 0) {
                $this->freeRectangles[] = [
                    'x' => $freeRect['x'],
                    'y' => $freeRect['y'] + $placedHeight,
                    'width' => $freeRect['width'],
                    'height' => $bottomHeight
                ];
            }
            if ($rightWidth > 0) {
                $this->freeRectangles[] = [
                    'x' => $freeRect['x'] + $placedWidth,
                    'y' => $freeRect['y'],
                    'width' => $rightWidth,
                    'height' => $placedHeight
                ];
            }
        }
    }
    
    /**
     * Decide split direction based on rule
     */
    private function decideSplitDirection($freeRect, $placedWidth, $placedHeight, $rule) {
        $rightWidth = $freeRect['width'] - $placedWidth;
        $bottomHeight = $freeRect['height'] - $placedHeight;
        
        switch ($rule) {
            case self::SPLIT_SHORTER_LEFTOVER:
                return $rightWidth < $bottomHeight;
            case self::SPLIT_LONGER_LEFTOVER:
                return $rightWidth >= $bottomHeight;
            case self::SPLIT_MIN_AREA:
                $horizArea = $rightWidth * $freeRect['height'];
                $vertArea = $bottomHeight * $freeRect['width'];
                return $horizArea < $vertArea;
            case self::SPLIT_MAX_AREA:
                $horizArea = $rightWidth * $freeRect['height'];
                $vertArea = $bottomHeight * $freeRect['width'];
                return $horizArea >= $vertArea;
            case self::SPLIT_SHORTER_AXIS:
                return $freeRect['width'] < $freeRect['height'];
            case self::SPLIT_LONGER_AXIS:
                return $freeRect['width'] >= $freeRect['height'];
            default:
                return $rightWidth < $bottomHeight;
        }
    }
    
    /**
     * Merge adjacent free rectangles to reduce fragmentation
     */
    private function mergeFreeRectangles() {
        $merged = true;
        while ($merged) {
            $merged = false;
            for ($i = 0; $i < count($this->freeRectangles); $i++) {
                for ($j = $i + 1; $j < count($this->freeRectangles); $j++) {
                    $a = $this->freeRectangles[$i];
                    $b = $this->freeRectangles[$j];
                    
                    // Try horizontal merge (same y, same height, adjacent x)
                    if (abs($a['y'] - $b['y']) < 0.001 && 
                        abs($a['height'] - $b['height']) < 0.001) {
                        if (abs($a['x'] + $a['width'] - $b['x']) < 0.001) {
                            $this->freeRectangles[$i] = [
                                'x' => $a['x'],
                                'y' => $a['y'],
                                'width' => $a['width'] + $b['width'],
                                'height' => $a['height']
                            ];
                            array_splice($this->freeRectangles, $j, 1);
                            $merged = true;
                            break;
                        }
                        if (abs($b['x'] + $b['width'] - $a['x']) < 0.001) {
                            $this->freeRectangles[$i] = [
                                'x' => $b['x'],
                                'y' => $a['y'],
                                'width' => $a['width'] + $b['width'],
                                'height' => $a['height']
                            ];
                            array_splice($this->freeRectangles, $j, 1);
                            $merged = true;
                            break;
                        }
                    }
                    
                    // Try vertical merge (same x, same width, adjacent y)
                    if (abs($a['x'] - $b['x']) < 0.001 && 
                        abs($a['width'] - $b['width']) < 0.001) {
                        if (abs($a['y'] + $a['height'] - $b['y']) < 0.001) {
                            $this->freeRectangles[$i] = [
                                'x' => $a['x'],
                                'y' => $a['y'],
                                'width' => $a['width'],
                                'height' => $a['height'] + $b['height']
                            ];
                            array_splice($this->freeRectangles, $j, 1);
                            $merged = true;
                            break;
                        }
                        if (abs($b['y'] + $b['height'] - $a['y']) < 0.001) {
                            $this->freeRectangles[$i] = [
                                'x' => $a['x'],
                                'y' => $b['y'],
                                'width' => $a['width'],
                                'height' => $a['height'] + $b['height']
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
     * Pack all rectangles using best configuration
     */
    public function packAll($pieces, $selectionRule = self::BEST_AREA_FIT, $splitRule = self::SPLIT_SHORTER_LEFTOVER) {
        $this->reset();
        $placements = [];
        
        foreach ($pieces as $piece) {
            $allowRotation = isset($piece['RotationAllowed']) ? $piece['RotationAllowed'] : true;
            $placement = $this->insert(
                $piece['Width'],
                $piece['Length'],
                $allowRotation,
                $selectionRule,
                $splitRule,
                $piece['PieceID']
            );
            
            if ($placement) {
                $placements[] = $placement;
            } else {
                return ['success' => false, 'placements' => $placements];
            }
        }
        
        return ['success' => true, 'placements' => $placements];
    }
    
    public function getUsedRectangles() {
        return $this->usedRectangles;
    }
    
    public function getFreeRectangles() {
        return $this->freeRectangles;
    }
    
    public function getUtilization() {
        $usedArea = 0;
        foreach ($this->usedRectangles as $rect) {
            $usedArea += $rect['width'] * $rect['height'];
        }
        return ($usedArea / ($this->binWidth * $this->binHeight)) * 100;
    }
    
    public function getWastage() {
        return 100 - $this->getUtilization();
    }
}
