<?php
/**
 * Direct Scenarios API Endpoint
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
require_once __DIR__ . '/controllers/ScenariosController.php';
require_once __DIR__ . '/utils/Response.php';

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Parse the request URI to get ID and action
$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);

// Extract ID and action from path if present
$pathParts = explode('/', trim($path, '/'));
$id = null;
$action = null;
$format = null;

// Find scenarios.php in the path and get what comes after
$scenariosIndex = array_search('scenarios.php', $pathParts);
if ($scenariosIndex !== false) {
    // Get ID (next part after scenarios.php)
    if (isset($pathParts[$scenariosIndex + 1]) && is_numeric($pathParts[$scenariosIndex + 1])) {
        $id = (int)$pathParts[$scenariosIndex + 1];
    }
    
    // Get action (e.g., 'diagram' or 'export')
    if (isset($pathParts[$scenariosIndex + 2])) {
        $action = $pathParts[$scenariosIndex + 2];
    }
    
    // Get format for export (e.g., 'csv', 'json', 'pdf')
    if ($action === 'export' && isset($pathParts[$scenariosIndex + 3])) {
        $format = $pathParts[$scenariosIndex + 3];
    }
}

// Also check query string for ID
if (!$id && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
}

// Check for action in query string
if (!$action && isset($_GET['action'])) {
    $action = $_GET['action'];
}

// Check for format in query string
if (!$format && isset($_GET['format'])) {
    $format = $_GET['format'];
}

// For PUT and DELETE, also check the request body or path info
if (($method === 'PUT' || $method === 'DELETE') && !$id) {
    // Check PATH_INFO
    if (isset($_SERVER['PATH_INFO'])) {
        $pathInfo = trim($_SERVER['PATH_INFO'], '/');
        $pathInfoParts = explode('/', $pathInfo);
        if (is_numeric($pathInfoParts[0])) {
            $id = (int)$pathInfoParts[0];
        }
    }
    
    // Check if ID is in the URL after scenarios.php
    if (!$id && preg_match('/scenarios\.php\/(\d+)/', $requestUri, $matches)) {
        $id = (int)$matches[1];
    }
}

// Route to controller
try {
    $controller = new ScenariosController();
    $controller->handleRequest($method, $id, $action, $format);
} catch (Exception $e) {
    error_log('Scenarios API Error: ' . $e->getMessage());
    Response::serverError('An unexpected error occurred');
}
?>
