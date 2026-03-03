# Implementation Plan: Sheet Metal Cutting Optimization System

## Overview

This implementation plan breaks down the Sheet Metal Cutting Optimization System into discrete, incremental coding tasks. The system will be built using PHP 7.4+ for the backend API, JavaScript (ES6+) with HTML5 Canvas for the frontend, and MS SQL Server for data persistence. The implementation follows a bottom-up approach, starting with database schema and core infrastructure, then building the nesting algorithm, API layer, and finally the user interface with visualization and export capabilities.

## Tasks

- [x] 1. Set up database schema and core infrastructure
  - Create MS SQL Server database with all required tables
  - Create Sheets table with SheetID, MaterialType, Thickness, Length, Width, Unit, ActiveStatus, CreatedDate, ModifiedDate
  - Create CutPieces table with PieceID, Piececode, Length, Width, RotationAllowed, Unit, ActiveStatus, CreatedDate, ModifiedDate
  - Create Kerfs table with KerfID, MaterialType, KerfWidth, Unit, CreatedDate, ModifiedDate
  - Create OptimizationRuns table with RunID, SheetID, KerfID, OptimizationMode, ExecutionDate
  - Create Scenarios table with ScenarioID, RunID, ScenarioRank, SheetsUsed, TotalPieces, WastagePercentage, YieldPercentage, DiagramData
  - Create ScenarioPlacements table with PlacementID, ScenarioID, PieceID, SheetIndex, PositionX, PositionY, IsRotated
  - Create OptimizationInputPieces table with InputID, RunID, PieceID, Quantity
  - Add indexes on SheetID, PieceID, KerfID, ActiveStatus, RunID for performance
  - Set up foreign key constraints for referential integrity
  - Create Database.php utility class with PDO connection and parameterized query support
  - _Requirements: 1.1, 2.1, 3.1, 12.1, 12.2, 12.4, 12.5, 12.6_

- [x] 2. Implement master data models and validation
  - [x] 2.1 Create Sheet, CutPiece, and Kerf model classes in PHP
    - Implement Sheet model with properties and validation (positive Length, Width, Thickness)
    - Implement CutPiece model with properties and validation (positive Length, Width)
    - Implement Kerf model with properties and validation (positive KerfWidth)
    - Implement CRUD methods (create, read, update, delete) using parameterized queries
    - Implement validation methods for required fields and positive numeric values
    - _Requirements: 1.2, 1.3, 1.5, 2.2, 2.3, 2.4, 3.2, 3.3, 3.4_
  
  - [ ]* 2.2 Write property test for positive dimension validation
    - **Property 1: Positive Dimension Validation**
    - **Validates: Requirements 1.2, 1.3, 2.2, 3.2**
  
  - [ ]* 2.3 Write property test for master data persistence round-trip
    - **Property 2: Master Data Persistence Round-Trip**
    - **Validates: Requirements 1.7, 2.6, 3.6**
  
  - [ ]* 2.4 Write unit tests for model CRUD operations
    - Test create, read, update, delete for Sheet model
    - Test create, read, update, delete for CutPiece model
    - Test create, read, update, delete for Kerf model
    - Test validation error cases (negative dimensions, missing fields)
    - _Requirements: 1.5, 2.4, 3.4_

- [x] 3. Implement master data API controllers
  - [x] 3.1 Create RESTful API endpoints for master data management
    - Create SheetsController.php with GET /api/sheets, GET /api/sheets/{id}, POST /api/sheets, PUT /api/sheets/{id}, DELETE /api/sheets/{id}
    - Create GET /api/sheets/active endpoint to return only active sheets
    - Create PiecesController.php with GET /api/pieces, GET /api/pieces/{id}, POST /api/pieces, PUT /api/pieces/{id}, DELETE /api/pieces/{id}
    - Create KerfsController.php with GET /api/kerfs, GET /api/kerfs/{id}, POST /api/kerfs, PUT /api/kerfs/{id}, DELETE /api/kerfs/{id}
    - Implement input validation and return structured error responses
    - Return JSON responses with consistent format (success/error wrapper)
    - Use proper HTTP status codes (200 OK, 201 Created, 204 No Content, 400 Bad Request, 404 Not Found, 500 Internal Server Error)
    - Create Response.php utility class for consistent API responses
    - _Requirements: 1.4, 11.1, 11.4, 11.5, 11.6_
  
  - [ ]* 3.2 Write property test for inactive sheet filtering
    - **Property 3: Inactive Sheet Filtering**
    - **Validates: Requirements 1.4**
  
  - [ ]* 3.3 Write property test for API response format consistency
    - **Property 19: API Response Format Consistency**
    - **Validates: Requirements 11.5**
  
  - [ ]* 3.4 Write property test for HTTP status code correctness
    - **Property 20: HTTP Status Code Correctness**
    - **Validates: Requirements 11.6**
  
  - [ ]* 3.5 Write integration tests for master data API endpoints
    - Test all CRUD operations through API for each entity
    - Test validation error responses (400 status)
    - Test not found responses (404 status)
    - Test active sheets filtering
    - _Requirements: 11.1, 11.4_

- [x] 4. Checkpoint - Ensure master data layer is working
  - Ensure all tests pass, ask the user if questions arise.

- [x] 5. Implement core nesting algorithm
  - [x] 5.1 Create NestingEngine.php class with bin-packing algorithm
    - Implement First-Fit Decreasing Height (FFDH) shelf-based packing algorithm
    - Sort pieces by area (largest first) in preprocessing step
    - Implement shelf management (track current shelf position, height, remaining width)
    - Support piece rotation when RotationAllowed is true (try both 0° and 90° orientations)
    - Apply kerf spacing between all adjacent pieces
    - Implement boundary checking to prevent pieces from exceeding sheet dimensions
    - Implement overlap detection e, no pieces, pieces too large)
    - _Requirements: 6.1, 6.2, 6.3, 6.4_

- [x] 6. Implement metrics calculation
  - [x] 6.1 Add methods to calculate optimization metrics
    - Calculate total pieces placed
    - Calculate wastage percentage
    - Calculate yield percentage (100 - wastage)
    - Calculate remnant areas
    - _Requirements: 6.6, 6.7, 6.8, 6.9_
  
  - [ ]* 6.2 Write property test for piece count accuracy
    - **Property 10: Piece Count Accuracy**
    - **Validates: Requirements 6.6**
  
  - [ ]* 6.3 Write property test for wastage calculation accuracy
    - **Property 11: Wastage Calculation Accuracy**
    - **Validates: Requirements 6.7, 6.8**
  
  - [ ]* 6.4 Write property test for area conservation
    - **Property 12: Area Conservation**
    - **Validates: Requirements 6.9**
  
  - [ ]* 6.5 Write unit tests for metrics calculations
    - Test with known scenarios
    - Test edge cases (100% utilization, 0% utilization)
    - _Requirements: 6.6, 6.7, 6.8, 6.9_

- [x] 7. Implement scenario generation engine
  - [x] 7.1 Create ScenarioGenerator class
    - Generate up to 5 scenarios using different strategies (standard, with rotation, width-first, length-first, random)
    - Rank scenarios by wastage, sheets used, and pieces produced
    - Store scenario data including placements and diagram data
    - _Requirements: 7.1, 7.2, 7.3_
  
  - [ ]* 7.2 Write property test for scenario count bounds
    - **Property 13: Scenario Count Bounds**
    - **Validates: Requirements 7.1**
  
  - [ ]* 7.3 Write property test for scenario ranking correctness
    - **Property 14: Scenario Ranking Correctness**
    - **Validates: Requirements 7.2, 7.3**
  
  - [ ]* 7.4 Write unit tests for scenario generation
    - Test with various input configurations
    - Test ranking logic
    - _Requirements: 7.1, 7.2, 7.3_

- [x] 8. Checkpoint - Ensure optimization engine is working
  - Ensure all tests pass, ask the user if questions arise.

- [x] 9. Implement optimization API endpoint
  - [x] 9.1 Create OptimizationController with POST /api/optimize endpoint
    - Accept optimization input (sheetId, pieces with quantities, kerfId, mode)
    - Validate all inputs
    - Execute optimization using NestingEngine and ScenarioGenerator
    - Store results in database (OptimizationRuns, Scenarios, ScenarioPlacements, OptimizationInputPieces)
    - Return scenario summaries with JSON response
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 11.2_
  
  - [ ]* 9.2 Write property test for quantity calculation accuracy
    - **Property 4: Quantity Calculation Accuracy**
    - **Validates: Requirements 5.3**
  
  - [ ]* 9.3 Write property test for scenario data completeness
    - **Property 15: Scenario Data Completeness**
    - **Validates: Requirements 9.2, 9.3, 9.4, 9.5, 9.6**
  
  - [ ]* 9.4 Write property test for API error response quality
    - **Property 21: API Error Response Quality**
    - **Validates: Requirements 11.4, 15.1, 15.2**
  
  - [ ]* 9.5 Write integration tests for optimization endpoint
    - Test successful optimization
    - Test validation errors
    - Test optimization failures
    - _Requirements: 11.2, 15.3, 15.4_

- [x] 10. Implement scenario retrieval API endpoints
  - [x] 10.1 Create endpoints for scenario data retrieval
    - GET /api/scenarios/{id} - Get scenario details
    - GET /api/scenarios/{id}/diagram - Get diagram data
    - _Requirements: 11.3_
  
  - [ ]* 10.2 Write property test for diagram data completeness
    - **Property 16: Diagram Data Completeness**
    - **Validates: Requirements 7.5, 7.7, 8.4, 8.6**
  
  - [ ]* 10.3 Write integration tests for scenario retrieval
    - Test retrieving existing scenarios
    - Test 404 for non-existent scenarios
    - _Requirements: 11.3_

- [x] 11. Implement frontend master data management UI
  - [x] 11.1 Create HTML pages for Sheets, CutPieces, and Kerfs management
    - Create data tables to display records
    - Create forms for create/edit operations
    - Add delete buttons with confirmation
    - Implement client-side validation (positive dimensions, required fields)
    - Add visual feedback (loading indicators, success/error messages)
    - _Requirements: 13.1, 13.2, 13.3, 13.4, 13.5, 13.6_
  
  - [ ]* 11.2 Write unit tests for form validation
    - Test validation logic
    - Test error message display
    - _Requirements: 13.5, 15.1_

- [x] 12. Implement optimization input interface
  - [x] 12.1 Create optimization configuration page
    - Add sheet selector (dropdown of active sheets)
    - Add piece selector (multi-select with quantity inputs)
    - Add kerf selector (dropdown)
    - Add optimization mode selector (radio buttons)
    - Implement automatic quantity calculation
    - Enable/disable execute button based on input completeness
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 5.7_
  
  - [ ]* 12.2 Write property test for optimization button state consistency
    - **Property 5: Optimization Button State Consistency**
    - **Validates: Requirements 5.6, 5.7**
  
  - [ ]* 12.3 Write unit tests for input interface
    - Test quantity calculation
    - Test button enable/disable logic
    - _Requirements: 5.3, 5.6, 5.7_

- [x] 13. Implement visualization component
  - [x] 13.1 Create NestingDiagram class using HTML5 Canvas
    - Render sheet boundaries
    - Render placed pieces with accurate positions and dimensions
    - Apply color-coding for different piece types
    - Render dimension annotations
    - Visualize kerf spacing as gaps
    - Render remnant areas
    - Maintain accurate scale and proportions
    - Implement zoom and pan functionality
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6, 8.7, 8.8, 8.9_
  
  - [ ]* 13.2 Write property test for piece color uniqueness
    - **Property 17: Piece Color Uniqueness**
    - **Validates: Requirements 7.6, 8.5**
  
  - [ ]* 13.3 Write property test for rendering dimension accuracy
    - **Property 18: Rendering Dimension Accuracy**
    - **Validates: Requirements 8.2, 8.3, 8.8**
  
  - [ ]* 13.4 Write unit tests for visualization
    - Test rendering with known scenarios
    - Test zoom and pan functionality
    - _Requirements: 8.2, 8.3, 8.4, 8.6, 8.8, 8.9_

- [x] 14. Implement results display interface
  - [x] 14.1 Create optimization results page
    - Display list of generated scenarios with metrics (sheets used, pieces, wastage, yield, remnants)
    - Show scenarios in ranked order
    - Allow selection to view detailed diagrams
    - Implement side-by-side scenario comparison
    - _Requirements: 9.1, 9.2, 9.3, 9.4, 9.5, 9.6, 9.7, 9.8_
  
  - [ ]* 14.2 Write unit tests for results display
    - Test scenario list rendering
    - Test diagram selection
    - _Requirements: 9.1, 9.7_

- [x] 15. Checkpoint - Ensure UI is functional
  - Ensure all tests pass, ask the user if questions arise.

- [x] 16. Implement export functionality
  - [x] 16.1 Create export service for PDF, PNG, and CSV
    - Implement PDF export with diagram and statistics (using TCPDF)
    - Implement PNG export using Canvas toDataURL
    - Implement CSV export with scenario metrics and placement coordinates
    - Add optional DXF export for cutting paths
    - Create API endpoints: GET /api/scenarios/{id}/export/{format}
    - _Requirements: 10.1, 10.2, 10.3, 10.4, 10.5, 10.6_
  
  - [ ]* 16.2 Write unit tests for export functionality
    - Test PDF generation
    - Test PNG generation
    - Test CSV generation
    - Verify content completeness
    - _Requirements: 10.4, 10.5_

- [x] 17. Implement comprehensive error handling
  - [x] 17.1 Add error handling throughout the application
    - Implement validation error responses with specific messages
    - Implement database error handling with user-friendly messages
    - Implement optimization failure messages with suggestions
    - Add referential integrity error handling
    - Ensure no technical details exposed in error messages
    - _Requirements: 15.1, 15.2, 15.3, 15.4, 15.5, 15.6_
  
  - [ ]* 17.2 Write property test for input validation completeness
    - **Property 23: Input Validation Completeness**
    - **Validates: Requirements 15.5, 15.6**
  
  - [ ]* 17.3 Write property test for optimization failure messaging
    - **Property 24: Optimization Failure Messaging**
    - **Validates: Requirements 15.3**
  
  - [ ]* 17.4 Write property test for referential integrity enforcement
    - **Property 22: Referential Integrity Enforcement**
    - **Validates: Requirements 12.6**
  
  - [ ]* 17.5 Write unit tests for error handling
    - Test validation errors
    - Test database errors
    - Test optimization failures
    - _Requirements: 15.1, 15.2, 15.3, 15.4_

- [x] 18. Implement performance optimizations
  - [x] 18.1 Add caching and optimization limits
    - Cache active sheets list
    - Cache kerf configurations
    - Implement timeout for optimizations (30 seconds)
    - Add piece count limit (e.g., max 100 pieces)
    - Implement lazy loading for scenario diagrams
    - _Requirements: 14.1_
  
  - [ ]* 18.2 Write performance tests
    - Test optimization with large piece counts
    - Verify timeout enforcement
    - _Requirements: 14.1_

- [x] 19. Final integration and testing
  - [x] 19.1 Wire all components together
    - Connect frontend to API endpoints
    - Test end-to-end workflows (create master data, run optimization, view results, export)
    - Verify all navigation flows
    - _Requirements: All_
  
  - [ ]* 19.2 Write end-to-end integration tests
    - Test complete optimization workflow
    - Test master data management workflow
    - Test export workflow
    - _Requirements: All_

- [x] 20. Final checkpoint - Ensure all tests pass
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- Tasks marked with `*` are optional and can be skipped for faster MVP
- Each task references specific requirements for traceability
- Property tests validate universal correctness properties across all inputs (minimum 100 iterations each)
- Unit tests validate specific examples, edge cases, and integration points
- Checkpoints ensure incremental validation and provide opportunities for user feedback
- The implementation follows a bottom-up approach: database → models → algorithms → API → UI
- All API responses use consistent JSON format with proper HTTP status codes
- All database operations use parameterized queries to prevent SQL injection
