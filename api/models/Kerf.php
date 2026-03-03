<?php

require_once __DIR__ . '/../utils/Database.php';

/**
 * Kerf Model Class
 * 
 * Represents a kerf configuration with material type and width.
 * Provides CRUD operations and validation for kerf records.
 */
class Kerf {
    private $db;
    
    // Properties
    public $kerfId;
    public $materialType;
    public $kerfWidth;
    public $unit;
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
     * Validate kerf properties
     * 
     * @return array Array of validation errors (empty if valid)
     */
    public function validate() {
        $errors = [];
        
        // Required fields
        if (empty($this->materialType)) {
            $errors['materialType'] = 'Material type is required';
        }
        
        if (!isset($this->kerfWidth)) {
            $errors['kerfWidth'] = 'Kerf width is required';
        }
        
        // Positive numeric validation
        if (isset($this->kerfWidth) && (!is_numeric($this->kerfWidth) || $this->kerfWidth <= 0)) {
            $errors['kerfWidth'] = 'Kerf width must be a positive numeric value';
        }
        
        return $errors;
    }
    
    /**
     * Create a new kerf record
     * 
     * @return int|false Kerf ID on success, false on failure
     * @throws Exception If validation fails or database operation fails
     */
    public function create() {
        $errors = $this->validate();
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . json_encode($errors));
        }
        
        $query = "INSERT INTO Kerfs (MaterialType, KerfWidth, Unit, CreatedDate, ModifiedDate)
                  VALUES (:materialType, :kerfWidth, :unit, GETDATE(), GETDATE())";
        
        $params = [
            'materialType' => $this->materialType,
            'kerfWidth' => $this->kerfWidth,
            'unit' => $this->unit ?? 'mm'
        ];
        
        try {
            $this->kerfId = $this->db->insert($query, $params);
            return $this->kerfId;
        } catch (Exception $e) {
            throw new Exception('Failed to create kerf: ' . $e->getMessage());
        }
    }
    
    /**
     * Read a kerf record by ID
     * 
     * @param int $id Kerf ID
     * @return Kerf|null Kerf object or null if not found
     */
    public function read($id) {
        $query = "SELECT * FROM Kerfs WHERE KerfID = :id";
        
        try {
            $result = $this->db->fetchOne($query, ['id' => $id]);
            
            if ($result) {
                $this->kerfId = $result['KerfID'];
                $this->materialType = $result['MaterialType'];
                $this->kerfWidth = $result['KerfWidth'];
                $this->unit = $result['Unit'];
                $this->createdDate = $result['CreatedDate'];
                $this->modifiedDate = $result['ModifiedDate'];
                
                return $this;
            }
            
            return null;
        } catch (Exception $e) {
            throw new Exception('Failed to read kerf: ' . $e->getMessage());
        }
    }
    
    /**
     * Update an existing kerf record
     * 
     * @return bool True on success, false on failure
     * @throws Exception If validation fails or database operation fails
     */
    public function update() {
        if (!isset($this->kerfId)) {
            throw new Exception('Kerf ID is required for update');
        }
        
        $errors = $this->validate();
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . json_encode($errors));
        }
        
        $query = "UPDATE Kerfs 
                  SET MaterialType = :materialType,
                      KerfWidth = :kerfWidth,
                      Unit = :unit,
                      ModifiedDate = GETDATE()
                  WHERE KerfID = :kerfId";
        
        $params = [
            'kerfId' => $this->kerfId,
            'materialType' => $this->materialType,
            'kerfWidth' => $this->kerfWidth,
            'unit' => $this->unit ?? 'mm'
        ];
        
        try {
            $rowCount = $this->db->execute($query, $params);
            return $rowCount > 0;
        } catch (Exception $e) {
            throw new Exception('Failed to update kerf: ' . $e->getMessage());
        }
    }
    
    /**
     * Delete a kerf record
     * 
     * @param int $id Kerf ID
     * @return bool True on success, false on failure
     * @throws Exception If database operation fails
     */
    public function delete($id) {
        $query = "DELETE FROM Kerfs WHERE KerfID = :id";
        
        try {
            $rowCount = $this->db->execute($query, ['id' => $id]);
            return $rowCount > 0;
        } catch (Exception $e) {
            throw new Exception('Failed to delete kerf: ' . $e->getMessage());
        }
    }
    
    /**
     * Get all kerf records
     * 
     * @return array Array of kerf records
     */
    public function getAll() {
        $query = "SELECT * FROM Kerfs ORDER BY KerfID DESC";
        
        try {
            return $this->db->query($query);
        } catch (Exception $e) {
            throw new Exception('Failed to retrieve kerfs: ' . $e->getMessage());
        }
    }
}
