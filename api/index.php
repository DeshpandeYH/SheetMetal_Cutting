<?php

/**
 * API Router
 * 
 * Routes incoming API requests to the appropriate controller.
 * Handles URL parsing and HTTP method detection.
 */

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to client
ini_set('log_errors', 1);

// Set CORS headers if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Load controllers
require_once __DIR__ . '/controllers/SheetsController.php';
require_once __DIR__ . '/controllers/PiecesController.php';
require_once __DIR__ . '/controllers/KerfsController.php';
require_once __DIR__ . '/controllers/OptimizationController.php';
require_once __DIR__ . '/controllers/ScenariosController.php';
require_once __DIR__ . '/utils/Response.php';

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Parse the request URI
$requestUri = $_SERVER['REQUEST_URI'];
$scriptName = dirname($_SERVER['SCRIPT_NAME']);

// Remove script path from request URI
if (strpos($requestUri, $scriptName) === 0) {
    $requestUri = substr($requestUri, strlen($scriptName));
}

// Remove query string
$requestUri = strtok($requestUri, '?');

// Remove leading and trailing slashes
$requestUri = trim($requestUri, '/');

// Split URI into parts
$uriParts = explode('/', $requestUri);

// Route the request
try {
    // Check if this is an API request
    if (empty($uriParts[0]) || $uriParts[0] !== 'api') {
        Response::error('Invalid API endpoint', 'INVALID_ENDPOINT', [], 404);
    }
    
    // Get the resource (sheets, pieces, kerfs, scenarios)
    $resource = $uriParts[1] ?? null;
    
    // Get the ID or action (if present)
    $idOrAction = $uriParts[2] ?? null;
    
    // Get additional action (for scenarios/{id}/diagram)
    $additionalAction = $uriParts[3] ?? null;
    
    // Route to appropriate controller
    switch ($resource) {
        case 'sheets':
            $controller = new SheetsController();
            
            // Check if this is the /active endpoint
            if ($idOrAction === 'active') {
                $controller->handleRequest($method, null, 'active');
            } else {
                // Parse ID if numeric
                $id = is_numeric($idOrAction) ? (int)$idOrAction : null;
                $controller->handleRequest($method, $id);
            }
            break;
            
        case 'pieces':
            $controller = new PiecesController();
            $id = is_numeric($idOrAction) ? (int)$idOrAction : null;
            $controller->handleRequest($method, $id);
            break;
            
        case 'kerfs':
            $controller = new KerfsController();
            $id = is_numeric($idOrAction) ? (int)$idOrAction : null;
            $controller->handleRequest($method, $id);
            break;
            
        case 'optimize':
            $controller = new OptimizationController();
            $controller->handleRequest($method);
            break;
            
        case 'scenarios':
            $controller = new ScenariosController();
            $id = is_numeric($idOrAction) ? (int)$idOrAction : null;
            
            // Check for export endpoint: /api/scenarios/{id}/export/{format}
            if ($additionalAction === 'export') {
                $format = $uriParts[4] ?? null;
                $controller->handleRequest($method, $id, 'export', $format);
            } else {
                // Regular action: 'diagram' or null
                $action = $additionalAction;
                $controller->handleRequest($method, $id, $action);
            }
            break;
            
        default:
            Response::error('Resource not found', 'RESOURCE_NOT_FOUND', [], 404);
    }
} catch (Exception $e) {
    // Log the error
    error_log('API Router Error: ' . $e->getMessage());
    
    // Return generic error
    Response::serverError('An unexpected error occurred');
}
