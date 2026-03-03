<?php
/**
 * Direct Optimization API Endpoint
 * Bypasses .htaccess routing issues
 */

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Load required files
require_once __DIR__ . '/controllers/OptimizationController.php';
require_once __DIR__ . '/utils/Response.php';

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Route to controller
try {
    $controller = new OptimizationController();
    $controller->handleRequest($method);
} catch (Exception $e) {
    error_log('Optimization API Error: ' . $e->getMessage());
    Response::serverError('An unexpected error occurred');
}
?>
