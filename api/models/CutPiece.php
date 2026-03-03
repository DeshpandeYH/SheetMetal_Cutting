<?php

require_once __DIR__ . '/../utils/Database.php';

/**
 * CutPiece Model Class
 * 
 * Represents a cut piece specification with dimensions and rotation properties.
 * Provides CRUD operations and validation for cut piece records.
 */
class CutPiece {
    private $db;
    
    // Properties
    public $pieceId;
    public $pieceCode;
    public $length;
    public $width;
    public $rotationAllowed;
    public $unit;
    public $activeStatus;
    public $createdDate;
    public $modifiedDate;
    
    /**
     * Constructor
     * 
     * @param Database $database Database connection instance
     */
    public function __construct($database = null) {
        $this->db = $database ?? new Database();
    }
    
    /**
     * Validate cut piece properties
     * 
     * @return array Array of validation errors (empty if valid)
     */
    public function validate() {
        $errors = [];
        
        // Required fields
        if (empty($this->pieceCode)) {
            $errors['pieceCode'] = 'Piece code is required';
        }
        
        if (!isset($this->length)) {
            $errors['length'] = 'Length is required';
        }
        
        if (!isset($this->width)) {
            $errors['width'] = 'Width is required';
        }
        
        // Positive numeric validation
        if (isset($this->length) && (!is_numeric($this->length) || $this->length <= 0)) {
            $errors['length'] = 'Length must be a positive numeric value';
        }
        
        if (isset($this->width) && (!is_numeric($this->width) || $this->width <= 0)) {
            $errors['width'] = 'Width must be a positive numeric value';
        }
        
        return $errors;
    }
    
    /**
     * Create a new cut piece record
     * 
     * @return int|false Piece ID on success, false on failure
     * @throws Exception If validation fails or database operation fails
     */
    public function create() {
        $errors = $this->validate();
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . json_encode($errors));
        }
        
        $query = "INSERT INTO CutPieces (Piececode, Length, Width, RotationAllowed, Unit, ActiveStatus, CreatedDate, ModifiedDate)
                  VALUES (:pieceCode, :length, :width, :rotationAllowed, :unit, :activeStatus, GETDATE(), GETDATE())";
        
        $params = [
            'pieceCode' => $this->pieceCode,
            'length' => $this->length,
            'width' => $this->width,
            'rotationAllowed' => $this->rotationAllowed ?? 1,
            'unit' => $this->unit ?? 'mm',
            'activeStatus' => $this->activeStatus ?? 1
        ];
        
        try {
            $this->pieceId = $this->db->insert($query, $params);
            return $this->pieceId;
        } catch (Exception $e) {
            throw new Exception('Failed to create cut piece: ' . $e->getMessage());
        }
    }
    
    /**
     * Read a cut piece record by ID
     * 
     * @param int $id Piece ID
     * @return CutPiece|null CutPiece object or null if not found
     */
    public function read($id) {
        $query = "SELECT * FROM CutPieces WHERE PieceID = :id";
        
        try {
            $result = $this->db->fetchOne($query, ['id' => $id]);
            
            if ($result) {
                $this->pieceId = $result['PieceID'];
                $this->pieceCode = $result['Piececode'];
                $this->length = $result['Length'];
                $this->width = $result['Width'];
                $this->rotationAllowed = $result['RotationAllowed'];
                $this->unit = $result['Unit'];
                $this->activeStatus = $result['ActiveStatus'];
                $this->createdDate = $result['CreatedDate'];
                $this->modifiedDate = $result['ModifiedDate'];
                
                return $this;
            }
            
            return null;
        } catch (Exception $e) {
            throw new Exception('Failed to read cut piece: ' . $e->getMessage());
        }
    }
    
    /**
     * Update an existing cut piece record
     * 
     * @return bool True on success, false on failure
     * @throws Exception If validation fails or database operation fails
     */
    public function update() {
        if (!isset($this->pieceId)) {
            throw new Exception('Piece ID is required for update');
        }
        
        $errors = $this->validate();
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . json_encode($errors));
        }
        
        $query = "UPDATE CutPieces 
                  SET Piececode = :pieceCode,
                      Length = :length,
                      Width = :width,
                      RotationAllowed = :rotationAllowed,
                      Unit = :unit,
                      ActiveStatus = :activeStatus,
                      ModifiedDate = GETDATE()
                  WHERE PieceID = :pieceId";
        
        $params = [
            'pieceId' => $this->pieceId,
            'pieceCode' => $this->pieceCode,
            'length' => $this->length,
            'width' => $this->width,
            'rotationAllowed' => $this->rotationAllowed ?? 1,
            'unit' => $this->unit ?? 'mm',
            'activeStatus' => $this->activeStatus ?? 1
        ];
        
        try {
            $rowCount = $this->db->execute($query, $params);
            return $rowCount > 0;
        } catch (Exception $e) {
            throw new Exception('Failed to update cut piece: ' . $e->getMessage());
        }
    }
    
    /**
     * Delete a cut piece record
     * 
     * @param int $id Piece ID
     * @return bool True on success, false on failure
     * @throws Exception If database operation fails
     */
    public function delete($id) {
        $query = "DELETE FROM CutPieces WHERE PieceID = :id";
        
        try {
            $rowCount = $this->db->execute($query, ['id' => $id]);
            return $rowCount > 0;
        } catch (Exception $e) {
            throw new Exception('Failed to delete cut piece: ' . $e->getMessage());
        }
    }
    
    /**
     * Get all cut piece records
     * 
     * @return array Array of cut piece records
     */
    public function getAll() {
        $query = "SELECT * FROM CutPieces ORDER BY PieceID DESC";
        
        try {
            return $this->db->query($query);
        } catch (Exception $e) {
            throw new Exception('Failed to retrieve cut pieces: ' . $e->getMessage());
        }
    }
    
    /**
     * Get all active cut piece records
     * 
     * @return array Array of active cut piece records
     */
    public function getActive() {
        $query = "SELECT * FROM CutPieces WHERE ActiveStatus = 1 ORDER BY PieceID DESC";
        
        try {
            return $this->db->query($query);
        } catch (Exception $e) {
            throw new Exception('Failed to retrieve active cut pieces: ' . $e->getMessage());
        }
    }
}
