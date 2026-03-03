<?php
/**
 * Direct Sheets API Endpoint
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
require_once __DIR__ . '/controllers/SheetsController.php';
require_once __DIR__ . '/utils/Response.php';

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Parse the request URI to get ID
$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);

// Extract ID from path if present (e.g., /api/sheets.php/123)
$pathParts = explode('/', trim($path, '/'));
$id = null;
$action = null;

// Find sheets.php in the path and get what comes after
$sheetsIndex = array_search('sheets.php', $pathParts);
if ($sheetsIndex !== false && isset($pathParts[$sheetsIndex + 1])) {
    $nextPart = $pathParts[$sheetsIndex + 1];
    if (is_numeric($nextPart)) {
        $id = (int)$nextPart;
    } elseif ($nextPart === 'active') {
        $action = 'active';
    }
}

// Also check query string for ID
if (!$id && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
}

// For PUT and DELETE, also check the request body or path info
if (($method === 'PUT' || $method === 'DELETE') && !$id) {
    // Check PATH_INFO
    if (isset($_SERVER['PATH_INFO'])) {
        $pathInfo = trim($_SERVER['PATH_INFO'], '/');
        if (is_numeric($pathInfo)) {
            $id = (int)$pathInfo;
        }
    }
    
    // Check if ID is in the URL after sheets.php
    if (!$id && preg_match('/sheets\.php\/(\d+)/', $requestUri, $matches)) {
        $id = (int)$matches[1];
    }
}

// Route to controller
try {
    $controller = new SheetsController();
    $controller->handleRequest($method, $id, $action);
} catch (Exception $e) {
    error_log('Sheets API Error: ' . $e->getMessage());
    Response::serverError('An unexpected error occurred');
}
?>
