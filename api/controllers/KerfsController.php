<?php

require_once __DIR__ . '/../models/Kerf.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Cache.php';

/**
 * Kerfs Controller
 * 
 * Handles RESTful API endpoints for kerf master data management.
 * Provides CRUD operations with input validation and consistent JSON responses.
 * Implements caching for kerfs list to improve performance.
 */
class KerfsController {
    private $kerf;
    private $cacheKey = 'all_kerfs';
    private $cacheTTL = 300; // 5 minutes
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->kerf = new Kerf();
    }
    
    /**
     * Route the request to the appropriate method
     * 
     * @param string $method HTTP method (GET, POST, PUT, DELETE)
     * @param int|null $id Resource ID (optional)
     */
    public function handleRequest($method, $id = null) {
        try {
            switch ($method) {
                case 'GET':
                    if ($id) {
                        $this->getById($id);
                    } else {
                        $this->getAll();
                    }
                    break;
                    
                case 'POST':
                    $this->create();
                    break;
                    
                case 'PUT':
                    if (!$id) {
                        Response::error('Kerf ID is required for update', 'MISSING_ID', [], 400);
                    }
                    $this->update($id);
                    break;
                    
                case 'DELETE':
                    if (!$id) {
                        Response::error('Kerf ID is required for delete', 'MISSING_ID', [], 400);
                    }
                    $this->delete($id);
                    break;
                    
                default:
                    Response::error('Method not allowed', 'METHOD_NOT_ALLOWED', [], 405);
            }
        } catch (Exception $e) {
            // Log the error for debugging
            error_log('KerfsController Error: ' . $e->getMessage());
            
            // Return user-friendly error message
            Response::serverError('An error occurred while processing your request. Please try again.');
        }
    }
    
    /**
     * GET /api/kerfs - Get all kerfs
     * Uses caching to improve performance
     */
    private function getAll() {
        try {
            // Check cache first
            $cachedKerfs = Cache::get($this->cacheKey);
            if ($cachedKerfs !== null) {
                Response::success($cachedKerfs, 'Kerfs retrieved successfully (cached)');
                return;
            }
            
            // Fetch from database
            $kerfs = $this->kerf->getAll();
            
            // Transform field names from PascalCase to camelCase
            $transformedKerfs = array_map(function($kerf) {
                return [
                    'kerfId' => $kerf['KerfID'],
                    'materialType' => $kerf['MaterialType'],
                    'kerfWidth' => $kerf['KerfWidth'],
                    'unit' => $kerf['Unit'],
                    'createdDate' => $kerf['CreatedDate'],
                    'modifiedDate' => $kerf['ModifiedDate']
                ];
            }, $kerfs);
            
            // Store in cache
            Cache::set($this->cacheKey, $transformedKerfs, $this->cacheTTL);
            
            Response::success($transformedKerfs, 'Kerfs retrieved successfully');
        } catch (Exception $e) {
            error_log('Get all kerfs error: ' . $e->getMessage());
            Response::serverError('Failed to retrieve kerfs');
        }
    }
    
    /**
     * GET /api/kerfs/{id} - Get kerf by ID
     * 
     * @param int $id Kerf ID
     */
    private function getById($id) {
        try {
            $kerf = $this->kerf->read($id);
            
            if (!$kerf) {
                Response::notFound('Kerf not found');
            }
            
            $data = [
                'kerfId' => $kerf->kerfId,
                'materialType' => $kerf->materialType,
                'kerfWidth' => $kerf->kerfWidth,
                'unit' => $kerf->unit,
                'createdDate' => $kerf->createdDate,
                'modifiedDate' => $kerf->modifiedDate
            ];
            
            Response::success($data, 'Kerf retrieved successfully');
        } catch (Exception $e) {
            error_log('Get kerf by ID error: ' . $e->getMessage());
            Response::serverError('Failed to retrieve kerf');
        }
    }
    
    /**
     * POST /api/kerfs - Create a new kerf
     */
    private function create() {
        try {
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                Response::validationError([], 'Invalid JSON input');
            }
            
            // Set kerf properties
            $this->kerf->materialType = $input['materialType'] ?? null;
            $this->kerf->kerfWidth = $input['kerfWidth'] ?? null;
            $this->kerf->unit = $input['unit'] ?? 'mm';
            
            // Validate
            $errors = $this->kerf->validate();
            if (!empty($errors)) {
                Response::validationError($errors, 'Validation failed');
            }
            
            // Create kerf
            $kerfId = $this->kerf->create();
            
            // Invalidate kerfs cache
            Cache::delete($this->cacheKey);
            
            Response::created(['kerfId' => $kerfId], 'Kerf created successfully');
        } catch (Exception $e) {
            error_log('Create kerf error: ' . $e->getMessage());
            
            // Check if it's a validation error
            if (strpos($e->getMessage(), 'Validation failed') !== false) {
                Response::validationError([], $e->getMessage());
            }
            
            Response::serverError('Failed to create kerf');
        }
    }
    
    /**
     * PUT /api/kerfs/{id} - Update an existing kerf
     * 
     * @param int $id Kerf ID
     */
    private function update($id) {
        try {
            // Check if kerf exists
            $existingKerf = $this->kerf->read($id);
            if (!$existingKerf) {
                Response::notFound('Kerf not found');
            }
            
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                Response::validationError([], 'Invalid JSON input');
            }
            
            // Update kerf properties
            $this->kerf->kerfId = $id;
            $this->kerf->materialType = $input['materialType'] ?? $existingKerf->materialType;
            $this->kerf->kerfWidth = $input['kerfWidth'] ?? $existingKerf->kerfWidth;
            $this->kerf->unit = $input['unit'] ?? $existingKerf->unit;
            
            // Validate
            $errors = $this->kerf->validate();
            if (!empty($errors)) {
                Response::validationError($errors, 'Validation failed');
            }
            
            // Update kerf
            $success = $this->kerf->update();
            
            if ($success) {
                // Invalidate kerfs cache
                Cache::delete($this->cacheKey);
                
                Response::success(['kerfId' => $id], 'Kerf updated successfully');
            } else {
                Response::serverError('Failed to update kerf');
            }
        } catch (Exception $e) {
            error_log('Update kerf error: ' . $e->getMessage());
            
            // Check if it's a validation error
            if (strpos($e->getMessage(), 'Validation failed') !== false) {
                Response::validationError([], $e->getMessage());
            }
            
            Response::serverError('Failed to update kerf');
        }
    }
    
    /**
     * DELETE /api/kerfs/{id} - Delete a kerf
     * 
     * @param int $id Kerf ID
     */
    private function delete($id) {
        try {
            // Check if kerf exists
            $existingKerf = $this->kerf->read($id);
            if (!$existingKerf) {
                Response::notFound('Kerf not found');
            }
            
            // Delete kerf
            $success = $this->kerf->delete($id);
            
            if ($success) {
                // Invalidate kerfs cache
                Cache::delete($this->cacheKey);
                
                Response::noContent();
            } else {
                Response::serverError('Failed to delete kerf');
            }
        } catch (Exception $e) {
            error_log('Delete kerf error: ' . $e->getMessage());
            
            // Check for foreign key constraint violations
            if (strpos($e->getMessage(), 'FOREIGN KEY') !== false || 
                strpos($e->getMessage(), 'constraint') !== false) {
                Response::error(
                    'Cannot delete this kerf because it is used in optimization runs. Delete the related runs first.',
                    'CONSTRAINT_VIOLATION',
                    [],
                    400
                );
            }
            
            Response::serverError('Failed to delete kerf');
        }
    }
}
