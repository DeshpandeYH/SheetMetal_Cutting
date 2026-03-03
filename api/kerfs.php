<?php
/**
 * Direct Kerfs API Endpoint
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/controllers/KerfsController.php';
require_once __DIR__ . '/utils/Response.php';

$method = $_SERVER['REQUEST_METHOD'];
$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);

$pathParts = explode('/', trim($path, '/'));
$id = null;

$kerfsIndex = array_search('kerfs.php', $pathParts);
if ($kerfsIndex !== false && isset($pathParts[$kerfsIndex + 1])) {
    $nextPart = $pathParts[$kerfsIndex + 1];
    if (is_numeric($nextPart)) {
        $id = (int)$nextPart;
    }
}

if (!$id && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
}

if (($method === 'PUT' || $method === 'DELETE') && !$id) {
    if (isset($_SERVER['PATH_INFO'])) {
        $pathInfo = trim($_SERVER['PATH_INFO'], '/');
        if (is_numeric($pathInfo)) {
            $id = (int)$pathInfo;
        }
    }
    
    if (!$id && preg_match('/kerfs\.php\/(\d+)/', $requestUri, $matches)) {
        $id = (int)$matches[1];
    }
}

try {
    $controller = new KerfsController();
    $controller->handleRequest($method, $id);
} catch (Exception $e) {
    error_log('Kerfs API Error: ' . $e->getMessage());
    Response::serverError('An unexpected error occurred');
}
?>
