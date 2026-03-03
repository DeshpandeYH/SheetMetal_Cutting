<?php

require_once __DIR__ . '/../models/Sheet.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Cache.php';

/**
 * Sheets Controller
 * 
 * Handles RESTful API endpoints for sheet master data management.
 * Provides CRUD operations with input validation and consistent JSON responses.
 * Implements caching for active sheets list to improve performance.
 */
class SheetsController {
    private $sheet;
    private $cacheKey = 'active_sheets';
    private $cacheTTL = 300; // 5 minutes
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->sheet = new Sheet();
    }
    
    /**
     * Route the request to the appropriate method
     * 
     * @param string $method HTTP method (GET, POST, PUT, DELETE)
     * @param int|null $id Resource ID (optional)
     * @param string|null $action Additional action (e.g., 'active')
     */
    public function handleRequest($method, $id = null, $action = null) {
        try {
            switch ($method) {
                case 'GET':
                    if ($action === 'active') {
                        $this->getActive();
                    } elseif ($id) {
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
                        Response::error('Sheet ID is required for update', 'MISSING_ID', [], 400);
                    }
                    $this->update($id);
                    break;
                    
                case 'DELETE':
                    if (!$id) {
                        Response::error('Sheet ID is required for delete', 'MISSING_ID', [], 400);
                    }
                    $this->delete($id);
                    break;
                    
                default:
                    Response::error('Method not allowed', 'METHOD_NOT_ALLOWED', [], 405);
            }
        } catch (Exception $e) {
            // Log the error for debugging
            error_log('SheetsController Error: ' . $e->getMessage());
            
            // Return user-friendly error message
            Response::serverError('An error occurred while processing your request. Please try again.');
        }
    }
    
    /**
     * GET /api/sheets - Get all sheets
     */
    private function getAll() {
        try {
            $sheets = $this->sheet->getAll();
            
            // Transform field names from PascalCase to camelCase
            $transformedSheets = array_map(function($sheet) {
                return [
                    'sheetId' => $sheet['SheetID'],
                    'materialType' => $sheet['MaterialType'],
                    'thickness' => $sheet['Thickness'],
                    'length' => $sheet['Length'],
                    'width' => $sheet['Width'],
                    'unit' => $sheet['Unit'],
                    'activeStatus' => $sheet['ActiveStatus'],
                    'createdDate' => $sheet['CreatedDate'],
                    'modifiedDate' => $sheet['ModifiedDate']
                ];
            }, $sheets);
            
            Response::success($transformedSheets, 'Sheets retrieved successfully');
        } catch (Exception $e) {
            error_log('Get all sheets error: ' . $e->getMessage());
            Response::serverError('Failed to retrieve sheets');
        }
    }
    
    /**
     * GET /api/sheets/{id} - Get sheet by ID
     * 
     * @param int $id Sheet ID
     */
    private function getById($id) {
        try {
            $sheet = $this->sheet->read($id);
            
            if (!$sheet) {
                Response::notFound('Sheet not found');
            }
            
            $data = [
                'sheetId' => $sheet->sheetId,
                'materialType' => $sheet->materialType,
                'thickness' => $sheet->thickness,
                'length' => $sheet->length,
                'width' => $sheet->width,
                'unit' => $sheet->unit,
                'activeStatus' => $sheet->activeStatus,
                'createdDate' => $sheet->createdDate,
                'modifiedDate' => $sheet->modifiedDate
            ];
            
            Response::success($data, 'Sheet retrieved successfully');
        } catch (Exception $e) {
            error_log('Get sheet by ID error: ' . $e->getMessage());
            Response::serverError('Failed to retrieve sheet');
        }
    }
    
    /**
     * GET /api/sheets/active - Get all active sheets
     * Uses caching to improve performance
     */
    private function getActive() {
        try {
            // Check cache first
            $cachedSheets = Cache::get($this->cacheKey);
            if ($cachedSheets !== null) {
                Response::success($cachedSheets, 'Active sheets retrieved successfully (cached)');
                return;
            }
            
            // Fetch from database
            $sheets = $this->sheet->getActive();
            
            // Transform field names from PascalCase to camelCase
            $transformedSheets = array_map(function($sheet) {
                return [
                    'sheetId' => $sheet['SheetID'],
                    'materialType' => $sheet['MaterialType'],
                    'thickness' => $sheet['Thickness'],
                    'length' => $sheet['Length'],
                    'width' => $sheet['Width'],
                    'unit' => $sheet['Unit'],
                    'activeStatus' => $sheet['ActiveStatus'],
                    'createdDate' => $sheet['CreatedDate'],
                    'modifiedDate' => $sheet['ModifiedDate']
                ];
            }, $sheets);
            
            // Store in cache
            Cache::set($this->cacheKey, $transformedSheets, $this->cacheTTL);
            
            Response::success($transformedSheets, 'Active sheets retrieved successfully');
        } catch (Exception $e) {
            error_log('Get active sheets error: ' . $e->getMessage());
            Response::serverError('Failed to retrieve active sheets');
        }
    }
    
    /**
     * POST /api/sheets - Create a new sheet
     */
    private function create() {
        try {
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                Response::validationError([], 'Invalid JSON input');
            }
            
            // Set sheet properties
            $this->sheet->materialType = $input['materialType'] ?? null;
            $this->sheet->thickness = $input['thickness'] ?? null;
            $this->sheet->length = $input['length'] ?? null;
            $this->sheet->width = $input['width'] ?? null;
            $this->sheet->unit = $input['unit'] ?? 'mm';
            $this->sheet->activeStatus = $input['activeStatus'] ?? 1;
            
            // Validate
            $errors = $this->sheet->validate();
            if (!empty($errors)) {
                Response::validationError($errors, 'Validation failed');
            }
            
            // Create sheet
            $sheetId = $this->sheet->create();
            
            // Invalidate active sheets cache
            Cache::delete($this->cacheKey);
            
            Response::created(['sheetId' => $sheetId], 'Sheet created successfully');
        } catch (Exception $e) {
            error_log('Create sheet error: ' . $e->getMessage());
            
            // Check if it's a validation error
            if (strpos($e->getMessage(), 'Validation failed') !== false) {
                Response::validationError([], $e->getMessage());
            }
            
            Response::serverError('Failed to create sheet');
        }
    }
    
    /**
     * PUT /api/sheets/{id} - Update an existing sheet
     * 
     * @param int $id Sheet ID
     */
    private function update($id) {
        try {
            // Check if sheet exists
            $existingSheet = $this->sheet->read($id);
            if (!$existingSheet) {
                Response::notFound('Sheet not found');
            }
            
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                Response::validationError([], 'Invalid JSON input');
            }
            
            // Update sheet properties
            $this->sheet->sheetId = $id;
            $this->sheet->materialType = $input['materialType'] ?? $existingSheet->materialType;
            $this->sheet->thickness = $input['thickness'] ?? $existingSheet->thickness;
            $this->sheet->length = $input['length'] ?? $existingSheet->length;
            $this->sheet->width = $input['width'] ?? $existingSheet->width;
            $this->sheet->unit = $input['unit'] ?? $existingSheet->unit;
            $this->sheet->activeStatus = isset($input['activeStatus']) ? $input['activeStatus'] : $existingSheet->activeStatus;
            
            // Validate
            $errors = $this->sheet->validate();
            if (!empty($errors)) {
                Response::validationError($errors, 'Validation failed');
            }
            
            // Update sheet
            $success = $this->sheet->update();
            
            if ($success) {
                // Invalidate active sheets cache
                Cache::delete($this->cacheKey);
                
                Response::success(['sheetId' => $id], 'Sheet updated successfully');
            } else {
                Response::serverError('Failed to update sheet');
            }
        } catch (Exception $e) {
            error_log('Update sheet error: ' . $e->getMessage());
            
            // Check if it's a validation error
            if (strpos($e->getMessage(), 'Validation failed') !== false) {
                Response::validationError([], $e->getMessage());
            }
            
            Response::serverError('Failed to update sheet');
        }
    }
    
    /**
     * DELETE /api/sheets/{id} - Delete a sheet
     * 
     * @param int $id Sheet ID
     */
    private function delete($id) {
        try {
            // Check if sheet exists
            $existingSheet = $this->sheet->read($id);
            if (!$existingSheet) {
                Response::notFound('Sheet not found');
            }
            
            // Delete sheet
            $success = $this->sheet->delete($id);
            
            if ($success) {
                // Invalidate active sheets cache
                Cache::delete($this->cacheKey);
                
                Response::noContent();
            } else {
                Response::serverError('Failed to delete sheet');
            }
        } catch (Exception $e) {
            error_log('Delete sheet error: ' . $e->getMessage());
            
            // Check for foreign key constraint violations
            if (strpos($e->getMessage(), 'FOREIGN KEY') !== false || 
                strpos($e->getMessage(), 'constraint') !== false) {
                Response::error(
                    'Cannot delete this sheet because it is used in optimization runs. Delete the related runs first.',
                    'CONSTRAINT_VIOLATION',
                    [],
                    400
                );
            }
            
            Response::serverError('Failed to delete sheet');
        }
    }
}
