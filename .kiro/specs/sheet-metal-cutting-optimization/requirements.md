# Requirements Document: Sheet Metal Cutting Optimization System

## Introduction

The Sheet Metal Cutting Optimization System is a web-based application designed to optimize the cutting of sheet metal pieces from stock sheets. The system minimizes material wastage through intelligent nesting algorithms, generates multiple optimization scenarios, and provides visual representations of cutting layouts. Built with PHP backend, MS SQL Server database, and modern web frontend technologies, the system serves manufacturing facilities requiring efficient material utilization and cutting plan generation.

## Glossary

- **System**: The Sheet Metal Cutting Optimization application
- **Sheet**: A rectangular piece of stock material with defined dimensions and properties
- **Cut_Piece**: A rectangular piece to be cut from a sheet with specific dimensions and quantity requirements
- **Kerf**: The width of material removed by the cutting process (blade/laser width)
- **Nesting**: The process of arranging cut pieces on a sheet to maximize utilization
- **Scenario**: A complete optimization solution showing piece placement on sheets
- **Wastage**: The percentage of sheet material not used for cut pieces
- **Yield**: The percentage of sheet material successfully used for cut pieces
- **Grain_Direction**: The directional property of material that may affect cutting orientation
- **Rotation**: The ability to rotate a cut piece 90 degrees during nesting
- **Remnant**: The leftover material after cutting operations
- **Utilization**: The efficiency of sheet usage expressed as a percentage
- **Machine_Bed**: The working area of a cutting machine with length and width constraints
- **Optimization_Mode**: The strategy used for nesting (minimize wastage, maximize yield, minimize sheets, minimize cuts)
- **API**: Application Programming Interface for modular communication between system components
- **Canvas**: HTML5 element for rendering 2D graphics and diagrams
- **SVG**: Scalable Vector Graphics format for rendering diagrams
- **DXF**: Drawing Exchange Format for CAD/CAM systems

## Requirements

### Requirement 1: Sheet Master Data Management

**User Story:** As a production manager, I want to manage sheet inventory data, so that I can track available stock materials for cutting operations.

#### Acceptance Criteria

1. THE System SHALL store sheet records with SheetID, MaterialType, Thickness, Length, Width,  and ActiveStatus
2. WHEN a user creates a sheet record, THE System SHALL validate that Length and Width are positive numeric values
3. WHEN a user creates a sheet record, THE System SHALL validate that Thickness is a positive numeric value
4. WHEN a user sets ActiveStatus to inactive, THE System SHALL prevent the sheet from appearing in optimization selections
5. THE System SHALL allow users to create, read, update, and delete sheet records
6. WHEN displaying sheet records, THE System SHALL show all sheet attributes in a tabular format
7. THE System SHALL persist all sheet data to the MS SQL Server database

### Requirement 2: Cut Piece Master Data Management

**User Story:** As a production planner, I want to define cut piece specifications, so that I can specify what pieces need to be cut from sheets.

#### Acceptance Criteria

1. THE System SHALL store cut piece records with PieceID, Length, Width, RotationAllowed
2. WHEN a user creates a cut piece record, THE System SHALL validate that Length and Width are positive numeric values
3. THE System SHALL allow users to specify whether rotation is allowed for each cut piece
4. THE System SHALL allow users to create, read, update, and delete cut piece records
7. WHEN displaying cut piece records, THE System SHALL show all piece attributes in a tabular format
8. THE System SHALL persist all cut piece data to the MS SQL Server database

### Requirement 3: Kerf Master Data Management

**User Story:** As a cutting operator, I want to define kerf widths for different materials, so that cutting spacing is accurately calculated in optimization.

#### Acceptance Criteria

1. THE System SHALL store kerf records with KerfID, MaterialType, KerfWidth, and Unit
2. WHEN a user creates a kerf record, THE System SHALL validate that KerfWidth is a positive numeric value
3. THE System SHALL allow users to specify the unit of measurement for kerf width
4. THE System SHALL allow users to create, read, update, and delete kerf records
5. WHEN displaying kerf records, THE System SHALL show all kerf attributes in a tabular format
6. THE System SHALL persist all kerf data to the MS SQL Server database



### Requirement 5: Optimization Input Interface

**User Story:** As a production planner, I want to configure optimization parameters, so that I can generate cutting plans tailored to specific requirements.

#### Acceptance Criteria

1. THE System SHALL provide an interface for selecting one sheet from active sheet inventory
2. THE System SHALL provide an interface for selecting multiple cut pieces with quantity requirements
3. WHEN a user selects cut pieces, THE System SHALL automatically calculate total quantity requirements
4. THE System SHALL provide an interface for selecting a kerf configuration
5. THE System SHALL provide an interface for selecting an optimization mode (minimize wastage, maximize yield, minimize sheets used, minimize cutting operations)
6. WHEN all required inputs are provided, THE System SHALL enable the optimization execution button
7. WHEN required inputs are missing, THE System SHALL disable the optimization execution button and display validation messages

### Requirement 6: Nesting Algorithm Execution

**User Story:** As a production planner, I want the system to calculate optimal cutting layouts, so that I can minimize material waste and maximize efficiency.

#### Acceptance Criteria

1. WHEN optimization is executed, THE System SHALL process all selected cut piece entries
2. WHEN placing cut pieces, THE System SHALL apply kerf spacing between all adjacent cuts
3. WHERE rotation is allowed for a cut piece, THE System SHALL consider both 0-degree and 90-degree orientations during nesting
4. WHEN nesting cut pieces, THE System SHALL respect sheet boundaries and prevent piece overlap
5. WHEN nesting cut pieces, THE System SHALL use a bin-packing algorithm to maximize sheet utilization
6. WHEN optimization completes, THE System SHALL calculate the maximum number of pieces that can be cut
7. WHEN optimization completes, THE System SHALL calculate the minimum wastage percentage
8. WHEN optimization completes, THE System SHALL calculate the maximum utilization percentage
9. WHEN optimization completes, THE System SHALL calculate leftover remnant dimensions and areas

### Requirement 7: Scenario Generation Engine

**User Story:** As a production planner, I want to review multiple optimization scenarios, so that I can choose the best cutting plan for my specific needs.

#### Acceptance Criteria

1. WHEN optimization is executed, THE System SHALL generate up to 5 distinct optimized scenarios
2. WHEN ranking scenarios, THE System SHALL evaluate based on minimum wastage percentage, maximum yield, minimum sheets used, and minimum cutting operations
3. WHEN displaying scenarios, THE System SHALL show them in ranked order from best to worst
4. FOR ALL generated scenarios, THE System SHALL include a visual nesting diagram showing piece placement
5. FOR ALL generated scenarios, THE System SHALL include dimension annotations on the diagram
6. FOR ALL generated scenarios, THE System SHALL use color-coding to distinguish different cut pieces
7. FOR ALL generated scenarios, THE System SHALL visualize kerf spacing on the diagram
8. FOR ALL generated scenarios, THE System SHALL display leftover remnant areas on the diagram

### Requirement 8: Visual Diagram Rendering

**User Story:** As a cutting operator, I want to see visual cutting layouts, so that I can understand exactly how to position and cut pieces from sheets.

#### Acceptance Criteria

1. THE System SHALL render nesting diagrams using HTML5 Canvas or SVG technology
2. WHEN rendering a diagram, THE System SHALL draw each sheet as a rectangle with accurate dimensions
3. WHEN rendering a diagram, THE System SHALL draw each cut piece as a rectangle positioned within the sheet
4. WHEN rendering a diagram, THE System SHALL annotate each cut piece with its dimensions
5. WHEN rendering a diagram, THE System SHALL use distinct colors for different cut piece types
6. WHEN rendering a diagram, THE System SHALL visualize kerf spacing as gaps between pieces
7. WHEN rendering a diagram, THE System SHALL clearly indicate leftover remnant areas
8. WHEN rendering a diagram, THE System SHALL maintain accurate scale and proportions
9. THE System SHALL allow users to zoom and pan on rendered diagrams

### Requirement 9: Optimization Results Display

**User Story:** As a production manager, I want to view detailed optimization results, so that I can evaluate cutting efficiency and make informed decisions.

#### Acceptance Criteria

1. WHEN optimization completes, THE System SHALL display a list of all generated scenarios
2. FOR ALL scenarios, THE System SHALL display the number of sheets used
3. FOR ALL scenarios, THE System SHALL display the total number of pieces produced
4. FOR ALL scenarios, THE System SHALL display the wastage percentage
5. FOR ALL scenarios, THE System SHALL display the yield percentage
6. FOR ALL scenarios, THE System SHALL display remnant dimensions and areas
7. THE System SHALL allow users to select and view detailed diagrams for each scenario
8. THE System SHALL allow users to compare multiple scenarios side-by-side

### Requirement 10: Export Functionality

**User Story:** As a production planner, I want to export optimization results, so that I can share cutting plans with operators and archive records.

#### Acceptance Criteria

1. THE System SHALL allow users to export scenario diagrams to PDF format
2. THE System SHALL allow users to export scenario diagrams to image formats (PNG, JPEG)
3. THE System SHALL allow users to export scenario summary data to CSV format
4. WHEN exporting to PDF, THE System SHALL include the visual diagram and summary statistics
5. WHEN exporting to CSV, THE System SHALL include all scenario metrics and piece placement coordinates
6. WHERE DXF export is enabled, THE System SHALL provide an option to export cutting paths to DXF format

### Requirement 11: API-Driven Architecture

**User Story:** As a system architect, I want a modular API-driven design, so that the system is maintainable, scalable, and can integrate with other systems.

#### Acceptance Criteria

1. THE System SHALL implement a RESTful API for all master data operations
2. THE System SHALL implement a RESTful API for optimization execution
3. THE System SHALL implement a RESTful API for scenario retrieval
4. WHEN API requests are made, THE System SHALL validate input parameters and return appropriate error messages
5. WHEN API requests are made, THE System SHALL return responses in JSON format
6. THE System SHALL implement proper HTTP status codes for all API responses
7. THE System SHALL separate business logic from presentation logic through API boundaries

### Requirement 12: Database Persistence

**User Story:** As a system administrator, I want all data persisted to MS SQL Server, so that data is reliably stored and can be backed up.

#### Acceptance Criteria

1. THE System SHALL store all master data tables in MS SQL Server database
2. THE System SHALL store optimization scenario results in MS SQL Server database
3. WHEN database operations fail, THE System SHALL return appropriate error messages to the user
4. THE System SHALL use parameterized queries to prevent SQL injection attacks
5. THE System SHALL implement proper database indexing for performance optimization
6. THE System SHALL maintain referential integrity between related tables

### Requirement 13: User Interface Design

**User Story:** As a user, I want a professional and intuitive interface, so that I can efficiently manage data and run optimizations.

#### Acceptance Criteria

1. THE System SHALL provide a responsive web interface that works on desktop browsers
2. THE System SHALL use consistent styling across all screens using CSS
3. THE System SHALL provide clear navigation between master data management screens
4. THE System SHALL provide visual feedback for user actions (loading indicators, success messages, error messages)
5. WHEN forms contain validation errors, THE System SHALL highlight invalid fields and display error messages
6. THE System SHALL use JavaScript for client-side interactivity and validation
7. THE System SHALL provide a professional appearance suitable for industrial use

### Requirement 14: System Scalability

**User Story:** As a system administrator, I want the system to handle growing data volumes, so that performance remains acceptable as usage increases.

#### Acceptance Criteria

1. WHEN processing large numbers of cut pieces, THE System SHALL complete optimization within reasonable time limits (under 30 seconds for typical scenarios)
2. THE System SHALL handle at least 100 concurrent user sessions
3. THE System SHALL support databases containing at least 10,000 sheet records
4. THE System SHALL support databases containing at least 10,000 cut piece records
5. WHEN database queries are executed, THE System SHALL use efficient query patterns and indexing

### Requirement 15: Error Handling and Validation

**User Story:** As a user, I want clear error messages and validation, so that I can correct issues and successfully complete operations.

#### Acceptance Criteria

1. WHEN validation errors occur, THE System SHALL display specific error messages indicating what needs to be corrected
2. WHEN database errors occur, THE System SHALL display user-friendly error messages without exposing technical details
3. WHEN optimization fails, THE System SHALL display the reason for failure and suggest corrective actions
4. IF no valid scenarios can be generated, THEN THE System SHALL inform the user and suggest parameter adjustments
5. THE System SHALL validate all user inputs before processing
6. THE System SHALL prevent submission of incomplete or invalid data
