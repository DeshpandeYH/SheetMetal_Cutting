<?php

/**
 * Response Utility Class
 * 
 * Provides consistent JSON response formatting for API endpoints
 * with proper HTTP status codes and error handling.
 */
class Response {
    /**
     * Send a success response
     * 
     * @param mixed $data Response data
     * @param string $message Success message
     * @param int $statusCode HTTP status code (default: 200)
     */
    public static function success($data = null, $message = 'Operation completed successfully', $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        
        echo json_encode([
            'success' => true,
            'data' => $data,
            'message' => $message
        ], JSON_PRETTY_PRINT);
        
        exit;
    }
    
    /**
     * Send an error response
     * 
     * @param string $message Error message
     * @param string $code Error code
     * @param array $details Additional error details
     * @param int $statusCode HTTP status code (default: 400)
     */
    public static function error($message, $code = 'ERROR', $details = [], $statusCode = 400) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        
        echo json_encode([
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details
            ]
        ], JSON_PRETTY_PRINT);
        
        exit;
    }
    
    /**
     * Send a validation error response
     * 
     * @param array $errors Validation errors
     * @param string $message Error message
     */
    public static function validationError($errors, $message = 'Validation failed') {
        self::error($message, 'VALIDATION_ERROR', $errors, 400);
    }
    
    /**
     * Send a not found error response
     * 
     * @param string $message Error message
     */
    public static function notFound($message = 'Resource not found') {
        self::error($message, 'NOT_FOUND', [], 404);
    }
    
    /**
     * Send a server error response
     * 
     * @param string $message Error message
     */
    public static function serverError($message = 'Internal server error') {
        self::error($message, 'SERVER_ERROR', [], 500);
    }
    
    /**
     * Send a created response
     * 
     * @param mixed $data Response data
     * @param string $message Success message
     */
    public static function created($data = null, $message = 'Resource created successfully') {
        self::success($data, $message, 201);
    }
    
    /**
     * Send a no content response
     */
    public static function noContent() {
        http_response_code(204);
        exit;
    }
}
