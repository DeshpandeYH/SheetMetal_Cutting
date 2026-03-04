<?php

/**
 * Database Utility Class
 * 
 * Provides PDO connection management and parameterized query support
 * for MS SQL Server database operations.
 */
class Database {
    private $connection;
    private $host;
    private $database;
    private $username;
    private $password;
    
    /**
     * Constructor - Initialize database configuration
     * 
     * @param string $host Database server host
     * @param string $database Database name
     * @param string $username Database username
     * @param string $password Database password
     */
    public function __construct($host = null, $database = null, $username = null, $password = null) {
        // Load from config file or use provided parameters
        // Empty username/password defaults to Windows Authentication
        $this->host = $host ?: (getenv('DB_HOST') ?: 'localhost\\SQLEXPRESS');
        $this->database = $database ?: (getenv('DB_NAME') ?: 'SheetMetalOptimization');
        $this->username = $username !== null ? $username : (getenv('DB_USER') !== false ? getenv('DB_USER') : '');
        $this->password = $password !== null ? $password : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
    }
    
    /**
     * Establish database connection using PDO
     * 
     * @return PDO Database connection
     * @throws Exception If connection fails
     */
    public function connect() {
        if ($this->connection !== null) {
            return $this->connection;
        }
        
        try {
            $dsn = "sqlsrv:Server={$this->host};Database={$this->database};TrustServerCertificate=yes";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
            
            return $this->connection;
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * Get the current database connection
     * 
     * @return PDO Database connection
     */
    public function getConnection() {
        if ($this->connection === null) {
            $this->connect();
        }
        return $this->connection;
    }
    
    /**
     * Execute a SELECT query with parameterized values
     * 
     * @param string $query SQL query with placeholders
     * @param array $params Associative array of parameters
     * @return array Query results
     * @throws Exception If query execution fails
     */
    public function query($query, $params = []) {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            // Log technical details for debugging
            error_log("Database query error: " . $e->getMessage());
            error_log("Query: " . $query);
            
            // Return user-friendly message without exposing technical details
            throw new Exception("Unable to retrieve data. Please try again.");
        }
    }
    
    /**
     * Execute an INSERT, UPDATE, or DELETE query with parameterized values
     * 
     * @param string $query SQL query with placeholders
     * @param array $params Associative array of parameters
     * @return int Number of affected rows
     * @throws Exception If query execution fails
     */
    public function execute($query, $params = []) {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->prepare($query);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            // Log technical details for debugging
            error_log("Database execute error: " . $e->getMessage());
            error_log("Query: " . $query);
            
            // Check for specific constraint violations
            $errorCode = $e->getCode();
            $errorMessage = $e->getMessage();
            
            // Foreign key constraint violation
            if (strpos($errorMessage, 'FOREIGN KEY') !== false || 
                strpos($errorMessage, 'REFERENCE constraint') !== false) {
                throw new Exception("CONSTRAINT_VIOLATION: This record cannot be modified because it is referenced by other records.");
            }
            
            // Unique constraint violation
            if (strpos($errorMessage, 'UNIQUE') !== false || 
                strpos($errorMessage, 'duplicate') !== false) {
                throw new Exception("DUPLICATE_ENTRY: A record with this information already exists.");
            }
            
            // Return user-friendly message without exposing technical details
            throw new Exception("Unable to save data. Please try again.");
        }
    }
    
    /**
     * Execute an INSERT query and return the last inserted ID
     * 
     * @param string $query SQL INSERT query with placeholders
     * @param array $params Associative array of parameters
     * @return int Last inserted ID
     * @throws Exception If query execution fails
     */
    public function insert($query, $params = []) {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->prepare($query);
            $stmt->execute($params);
            return $conn->lastInsertId();
        } catch (PDOException $e) {
            // Log technical details for debugging
            error_log("Database insert error: " . $e->getMessage());
            error_log("Query: " . $query);
            
            // Check for specific constraint violations
            $errorMessage = $e->getMessage();
            
            // Unique constraint violation
            if (strpos($errorMessage, 'UNIQUE') !== false || 
                strpos($errorMessage, 'duplicate') !== false) {
                throw new Exception("DUPLICATE_ENTRY: A record with this information already exists.");
            }
            
            // Return user-friendly message without exposing technical details
            throw new Exception("Unable to create record. Please try again.");
        }
    }
    
    /**
     * Fetch a single row from the database
     * 
     * @param string $query SQL query with placeholders
     * @param array $params Associative array of parameters
     * @return array|null Single row or null if not found
     * @throws Exception If query execution fails
     */
    public function fetchOne($query, $params = []) {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetch();
            return $result ?: null;
        } catch (PDOException $e) {
            // Log technical details for debugging
            error_log("Database fetchOne error: " . $e->getMessage());
            error_log("Query: " . $query);
            
            // Return user-friendly message without exposing technical details
            throw new Exception("Unable to retrieve data. Please try again.");
        }
    }
    
    /**
     * Begin a database transaction
     * 
     * @return bool True on success
     */
    public function beginTransaction() {
        return $this->getConnection()->beginTransaction();
    }
    
    /**
     * Commit a database transaction
     * 
     * @return bool True on success
     */
    public function commit() {
        return $this->getConnection()->commit();
    }
    
    /**
     * Rollback a database transaction
     * 
     * @return bool True on success
     */
    public function rollback() {
        return $this->getConnection()->rollBack();
    }
    
    /**
     * Close the database connection
     */
    public function close() {
        $this->connection = null;
    }
    
    /**
     * Check if a table exists in the database
     * 
     * @param string $tableName Name of the table to check
     * @return bool True if table exists, false otherwise
     */
    public function tableExists($tableName) {
        try {
            $query = "SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.TABLES 
                      WHERE TABLE_NAME = :tableName";
            $result = $this->fetchOne($query, ['tableName' => $tableName]);
            return $result && $result['count'] > 0;
        } catch (Exception $e) {
            return false;
        }
    }
}
