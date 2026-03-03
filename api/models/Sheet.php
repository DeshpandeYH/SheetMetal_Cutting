<?php

require_once __DIR__ . '/../utils/Database.php';

/**
 * Sheet Model Class
 * 
 * Represents a sheet of stock material with dimensions and properties.
 * Provides CRUD operations and validation for sheet records.
 */
class Sheet {
    private $db;
    
    // Properties
    public $sheetId;
    public $materialType;
    public $thickness;
    public $length;
    public $width;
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
     * Validate sheet properties
     * 
     * @return array Array of validation errors (empty if valid)
     */
    public function validate() {
        $errors = [];
        
        // Required fields
        if (empty($this->materialType)) {
            $errors['materialType'] = 'Material type is required';
        }
        
        if (!isset($this->thickness)) {
            $errors['thickness'] = 'Thickness is required';
        }
        
        if (!isset($this->length)) {
            $errors['length'] = 'Length is required';
        }
        
        if (!isset($this->width)) {
            $errors['width'] = 'Width is required';
        }
        
        // Positive numeric validation
        if (isset($this->thickness) && (!is_numeric($this->thickness) || $this->thickness <= 0)) {
            $errors['thickness'] = 'Thickness must be a positive numeric value';
        }
        
        if (isset($this->length) && (!is_numeric($this->length) || $this->length <= 0)) {
            $errors['length'] = 'Length must be a positive numeric value';
        }
        
        if (isset($this->width) && (!is_numeric($this->width) || $this->width <= 0)) {
            $errors['width'] = 'Width must be a positive numeric value';
        }
        
        return $errors;
    }
    
    /**
     * Create a new sheet record
     * 
     * @return int|false Sheet ID on success, false on failure
     * @throws Exception If validation fails or database operation fails
     */
    public function create() {
        $errors = $this->validate();
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . json_encode($errors));
        }
        
        $query = "INSERT INTO Sheets (MaterialType, Thickness, Length, Width, Unit, ActiveStatus, CreatedDate, ModifiedDate)
                  VALUES (:materialType, :thickness, :length, :width, :unit, :activeStatus, GETDATE(), GETDATE())";
        
        $params = [
            'materialType' => $this->materialType,
            'thickness' => $this->thickness,
            'length' => $this->length,
            'width' => $this->width,
            'unit' => $this->unit ?? 'mm',
            'activeStatus' => $this->activeStatus ?? 1
        ];
        
        try {
            $this->sheetId = $this->db->insert($query, $params);
            return $this->sheetId;
        } catch (Exception $e) {
            throw new Exception('Failed to create sheet: ' . $e->getMessage());
        }
    }
    
    /**
     * Read a sheet record by ID
     * 
     * @param int $id Sheet ID
     * @return Sheet|null Sheet object or null if not found
     */
    public function read($id) {
        $query = "SELECT * FROM Sheets WHERE SheetID = :id";
        
        try {
            $result = $this->db->fetchOne($query, ['id' => $id]);
            
            if ($result) {
                $this->sheetId = $result['SheetID'];
                $this->materialType = $result['MaterialType'];
                $this->thickness = $result['Thickness'];
                $this->length = $result['Length'];
                $this->width = $result['Width'];
                $this->unit = $result['Unit'];
                $this->activeStatus = $result['ActiveStatus'];
                $this->createdDate = $result['CreatedDate'];
                $this->modifiedDate = $result['ModifiedDate'];
                
                return $this;
            }
            
            return null;
        } catch (Exception $e) {
            throw new Exception('Failed to read sheet: ' . $e->getMessage());
        }
    }
    
    /**
     * Update an existing sheet record
     * 
     * @return bool True on success, false on failure
     * @throws Exception If validation fails or database operation fails
     */
    public function update() {
        if (!isset($this->sheetId)) {
            throw new Exception('Sheet ID is required for update');
        }
        
        $errors = $this->validate();
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . json_encode($errors));
        }
        
        $query = "UPDATE Sheets 
                  SET MaterialType = :materialType,
                      Thickness = :thickness,
                      Length = :length,
                      Width = :width,
                      Unit = :unit,
                      ActiveStatus = :activeStatus,
                      ModifiedDate = GETDATE()
                  WHERE SheetID = :sheetId";
        
        $params = [
            'sheetId' => $this->sheetId,
            'materialType' => $this->materialType,
            'thickness' => $this->thickness,
            'length' => $this->length,
            'width' => $this->width,
            'unit' => $this->unit ?? 'mm',
            'activeStatus' => $this->activeStatus ?? 1
        ];
        
        try {
            $rowCount = $this->db->execute($query, $params);
            return $rowCount > 0;
        } catch (Exception $e) {
            throw new Exception('Failed to update sheet: ' . $e->getMessage());
        }
    }
    
    /**
     * Delete a sheet record
     * 
     * @param int $id Sheet ID
     * @return bool True on success, false on failure
     * @throws Exception If database operation fails
     */
    public function delete($id) {
        $query = "DELETE FROM Sheets WHERE SheetID = :id";
        
        try {
            $rowCount = $this->db->execute($query, ['id' => $id]);
            return $rowCount > 0;
        } catch (Exception $e) {
            throw new Exception('Failed to delete sheet: ' . $e->getMessage());
        }
    }
    
    /**
     * Get all sheet records
     * 
     * @return array Array of sheet records
     */
    public function getAll() {
        $query = "SELECT * FROM Sheets ORDER BY SheetID DESC";
        
        try {
            return $this->db->query($query);
        } catch (Exception $e) {
            throw new Exception('Failed to retrieve sheets: ' . $e->getMessage());
        }
    }
    
    /**
     * Get all active sheet records
     * 
     * @return array Array of active sheet records
     */
    public function getActive() {
        $query = "SELECT * FROM Sheets WHERE ActiveStatus = 1 ORDER BY SheetID DESC";
        
        try {
            return $this->db->query($query);
        } catch (Exception $e) {
            throw new Exception('Failed to retrieve active sheets: ' . $e->getMessage());
        }
    }
}
