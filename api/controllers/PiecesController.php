<?php

require_once __DIR__ . '/../models/CutPiece.php';
require_once __DIR__ . '/../utils/Response.php';

/**
 * Pieces Controller
 * 
 * Handles RESTful API endpoints for cut piece master data management.
 * Provides CRUD operations with input validation and consistent JSON responses.
 */
class PiecesController {
    private $piece;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->piece = new CutPiece();
    }
    
    /**
     * Route the request to the appropriate method
     * 
     * @param string $method HTTP method (GET, POST, PUT, DELETE)
     * @param int|null $id Resource ID (optional)
     * @param string|null $action Special action (e.g., 'active')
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
                        Response::error('Piece ID is required for update', 'MISSING_ID', [], 400);
                    }
                    $this->update($id);
                    break;
                    
                case 'DELETE':
                    if (!$id) {
                        Response::error('Piece ID is required for delete', 'MISSING_ID', [], 400);
                    }
                    $this->delete($id);
                    break;
                    
                default:
                    Response::error('Method not allowed', 'METHOD_NOT_ALLOWED', [], 405);
            }
        } catch (Exception $e) {
            // Log the error for debugging
            error_log('PiecesController Error: ' . $e->getMessage());
            
            // Return user-friendly error message
            Response::serverError('An error occurred while processing your request. Please try again.');
        }
    }
    
    /**
     * GET /api/pieces/active - Get only active pieces
     */
    private function getActive() {
        try {
            $pieces = $this->piece->getAll();
            
            // Filter to only active pieces and transform field names
            $transformedPieces = [];
            foreach ($pieces as $piece) {
                if ($piece['ActiveStatus']) {
                    $transformedPieces[] = [
                        'pieceId' => $piece['PieceID'],
                        'pieceCode' => $piece['Piececode'],
                        'length' => $piece['Length'],
                        'width' => $piece['Width'],
                        'rotationAllowed' => $piece['RotationAllowed'],
                        'unit' => $piece['Unit'],
                        'activeStatus' => $piece['ActiveStatus'],
                        'createdDate' => $piece['CreatedDate'],
                        'modifiedDate' => $piece['ModifiedDate']
                    ];
                }
            }
            
            Response::success($transformedPieces, 'Active pieces retrieved successfully');
        } catch (Exception $e) {
            error_log('Get active pieces error: ' . $e->getMessage());
            Response::serverError('Failed to retrieve active pieces');
        }
    }
    
    /**
     * GET /api/pieces - Get all pieces
     */
    private function getAll() {
        try {
            $pieces = $this->piece->getAll();
            
            // Transform field names from PascalCase to camelCase
            $transformedPieces = array_map(function($piece) {
                return [
                    'pieceId' => $piece['PieceID'],
                    'pieceCode' => $piece['PieceCode'],
                    'length' => $piece['Length'],
                    'width' => $piece['Width'],
                    'rotationAllowed' => $piece['RotationAllowed'],
                    'unit' => $piece['Unit'],
                    'activeStatus' => $piece['ActiveStatus'],
                    'createdDate' => $piece['CreatedDate'],
                    'modifiedDate' => $piece['ModifiedDate']
                ];
            }, $pieces);
            
            Response::success($transformedPieces, 'Pieces retrieved successfully');
        } catch (Exception $e) {
            error_log('Get all pieces error: ' . $e->getMessage());
            Response::serverError('Failed to retrieve pieces');
        }
    }
    
    /**
     * GET /api/pieces/{id} - Get piece by ID
     * 
     * @param int $id Piece ID
     */
    private function getById($id) {
        try {
            $piece = $this->piece->read($id);
            
            if (!$piece) {
                Response::notFound('Piece not found');
            }
            
            $data = [
                'pieceId' => $piece->pieceId,
                'pieceCode' => $piece->pieceCode,
                'length' => $piece->length,
                'width' => $piece->width,
                'rotationAllowed' => $piece->rotationAllowed,
                'unit' => $piece->unit,
                'activeStatus' => $piece->activeStatus,
                'createdDate' => $piece->createdDate,
                'modifiedDate' => $piece->modifiedDate
            ];
            
            Response::success($data, 'Piece retrieved successfully');
        } catch (Exception $e) {
            error_log('Get piece by ID error: ' . $e->getMessage());
            Response::serverError('Failed to retrieve piece');
        }
    }
    
    /**
     * POST /api/pieces - Create a new piece
     */
    private function create() {
        try {
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                Response::validationError([], 'Invalid JSON input');
            }
            
            // Set piece properties
            $this->piece->pieceCode = $input['pieceCode'] ?? null;
            $this->piece->length = $input['length'] ?? null;
            $this->piece->width = $input['width'] ?? null;
            $this->piece->rotationAllowed = $input['rotationAllowed'] ?? 1;
            $this->piece->unit = $input['unit'] ?? 'mm';
            $this->piece->activeStatus = $input['activeStatus'] ?? 1;
            
            // Validate
            $errors = $this->piece->validate();
            if (!empty($errors)) {
                Response::validationError($errors, 'Validation failed');
            }
            
            // Create piece
            $pieceId = $this->piece->create();
            
            Response::created(['pieceId' => $pieceId], 'Piece created successfully');
        } catch (Exception $e) {
            error_log('Create piece error: ' . $e->getMessage());
            
            // Check if it's a validation error
            if (strpos($e->getMessage(), 'Validation failed') !== false) {
                Response::validationError([], $e->getMessage());
            }
            
            Response::serverError('Failed to create piece');
        }
    }
    
    /**
     * PUT /api/pieces/{id} - Update an existing piece
     * 
     * @param int $id Piece ID
     */
    private function update($id) {
        try {
            // Check if piece exists
            $existingPiece = $this->piece->read($id);
            if (!$existingPiece) {
                Response::notFound('Piece not found');
            }
            
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                Response::validationError([], 'Invalid JSON input');
            }
            
            // Update piece properties
            $this->piece->pieceId = $id;
            $this->piece->pieceCode = $input['pieceCode'] ?? $existingPiece->pieceCode;
            $this->piece->length = $input['length'] ?? $existingPiece->length;
            $this->piece->width = $input['width'] ?? $existingPiece->width;
            $this->piece->rotationAllowed = isset($input['rotationAllowed']) ? $input['rotationAllowed'] : $existingPiece->rotationAllowed;
            $this->piece->unit = $input['unit'] ?? $existingPiece->unit;
            $this->piece->activeStatus = isset($input['activeStatus']) ? $input['activeStatus'] : $existingPiece->activeStatus;
            
            // Validate
            $errors = $this->piece->validate();
            if (!empty($errors)) {
                Response::validationError($errors, 'Validation failed');
            }
            
            // Update piece
            $success = $this->piece->update();
            
            if ($success) {
                Response::success(['pieceId' => $id], 'Piece updated successfully');
            } else {
                Response::serverError('Failed to update piece');
            }
        } catch (Exception $e) {
            error_log('Update piece error: ' . $e->getMessage());
            
            // Check if it's a validation error
            if (strpos($e->getMessage(), 'Validation failed') !== false) {
                Response::validationError([], $e->getMessage());
            }
            
            Response::serverError('Failed to update piece');
        }
    }
    
    /**
     * DELETE /api/pieces/{id} - Delete a piece
     * 
     * @param int $id Piece ID
     */
    private function delete($id) {
        try {
            // Check if piece exists
            $existingPiece = $this->piece->read($id);
            if (!$existingPiece) {
                Response::notFound('Piece not found');
            }
            
            // Delete piece
            $success = $this->piece->delete($id);
            
            if ($success) {
                Response::noContent();
            } else {
                Response::serverError('Failed to delete piece');
            }
        } catch (Exception $e) {
            error_log('Delete piece error: ' . $e->getMessage());
            
            // Check for foreign key constraint violations
            if (strpos($e->getMessage(), 'FOREIGN KEY') !== false || 
                strpos($e->getMessage(), 'constraint') !== false) {
                Response::error(
                    'Cannot delete this piece because it is used in optimization runs. Delete the related runs first.',
                    'CONSTRAINT_VIOLATION',
                    [],
                    400
                );
            }
            
            Response::serverError('Failed to delete piece');
        }
    }
}
