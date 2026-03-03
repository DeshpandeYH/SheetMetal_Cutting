# Design Document: Sheet Metal Cutting Optimization System

## Overview

The Sheet Metal Cutting Optimization System is a web-based application that optimizes the cutting of rectangular pieces from sheet metal stock. The system uses bin-packing algorithms to minimize material waste, generates multiple optimization scenarios, and provides visual cutting layouts. The architecture follows a three-tier design with a PHP backend, MS SQL Server database, and modern web frontend using HTML5 Canvas/SVG for visualization.

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: Microsoft SQL Server 2016+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Visualization**: HTML5 Canvas or SVG
- **API**: RESTful JSON API
- **Export**: PDF generation library (e.g., TCPDF), image export (Canvas toDataURL), CSV generation

## System Architecture

### Three-Tier Architecture

```
┌─────────────────────────────────────────┐
│         Presentation Layer              │
│  (HTML/CSS/JavaScript + Canvas/SVG)     │
└─────────────────┬───────────────────────┘
                  │ HTTP/JSON
┌─────────────────▼───────────────────────┐
│         Application Layer               │
│         (PHP REST API)                  │
│  - Master Data Controllers              │
│  - Optimization Engine                  │
│  - Scenario Generator                   │
└─────────────────┬───────────────────────┘
                  │ SQL
┌─────────────────▼───────────────────────┐
│         Data Layer                      │
│      (MS SQL Server)                    │
│  - Master Data Tables                   │
│  - Scenario Results Tables              │
└─────────────────────────────────────────┘
```

## Database Schema

### Master Data Tables

#### Sheets Table
```sql
CREATE TABLE Sheets (
    SheetID INT PRIMARY KEY IDENTITY(1,1),
    MaterialType NVARCHAR(100) NOT NULL,
    Thickness DECIMAL(10,3) NOT NULL,
    Length DECIMAL(10,2) NOT NULL,
    Width DECIMAL(10,2) NOT NULL,
    ActiveStatus BIT NOT NULL DEFAULT 1,
    CreatedDate DATETIME DEFAULT GETDATE(),
    ModifiedDate DATETIME DEFAULT GETDATE()
);
```

#### CutPieces Table
```sql
CREATE TABLE CutPieces (
    PieceID INT PRIMARY KEY IDENTITY(1,1),
    Length DECIMAL(10,2) NOT NULL,
    Width DECIMAL(10,2) NOT NULL,
    RotationAllowed BIT NOT NULL DEFAULT 1,
    CreatedDate DATETIME DEFAULT GETDATE(),
    ModifiedDate DATETIME DEFAULT GETDATE()
);
```

#### Kerfs Table
```sql
CREATE TABLE Kerfs (
    KerfID INT PRIMARY KEY IDENTITY(1,1),
    MaterialType NVARCHAR(100) NOT NULL,
    KerfWidth DECIMAL(10,3) NOT NULL,
    Unit NVARCHAR(20) NOT NULL DEFAULT 'mm',
    CreatedDate DATETIME DEFAULT GETDATE(),
    ModifiedDate DATETIME DEFAULT GETDATE()
);
```

### Optimization Results Tables

#### OptimizationRuns Table
```sql
CREATE TABLE OptimizationRuns (
    RunID INT PRIMARY KEY IDENTITY(1,1),
    SheetID INT NOT NULL,
    KerfID INT NOT NULL,
    OptimizationMode NVARCHAR(50) NOT NULL,
    ExecutionDate DATETIME DEFAULT GETDATE(),
    FOREIGN KEY (SheetID) REFERENCES Sheets(SheetID),
    FOREIGN KEY (KerfID) REFERENCES Kerfs(KerfID)
);
```

#### Scenarios Table
```sql
CREATE TABLE Scenarios (
    ScenarioID INT PRIMARY KEY IDENTITY(1,1),
    RunID INT NOT NULL,
    ScenarioRank INT NOT NULL,
    SheetsUsed INT NOT NULL,
    TotalPieces INT NOT NULL,
    WastagePercentage DECIMAL(5,2) NOT NULL,
    YieldPercentage DECIMAL(5,2) NOT NULL,
    DiagramData NVARCHAR(MAX) NOT NULL, -- JSON
    FOREIGN KEY (RunID) REFERENCES OptimizationRuns(RunID)
);
```

#### ScenarioPlacements Table
```sql
CREATE TABLE ScenarioPlacements (
    PlacementID INT PRIMARY KEY IDENTITY(1,1),
    ScenarioID INT NOT NULL,
    PieceID INT NOT NULL,
    SheetIndex INT NOT NULL,
    PositionX DECIMAL(10,2) NOT NULL,
    PositionY DECIMAL(10,2) NOT NULL,
    IsRotated BIT NOT NULL DEFAULT 0,
    FOREIGN KEY (ScenarioID) REFERENCES Scenarios(ScenarioID),
    FOREIGN KEY (PieceID) REFERENCES CutPieces(PieceID)
);
```

#### OptimizationInputPieces Table
```sql
CREATE TABLE OptimizationInputPieces (
    InputID INT PRIMARY KEY IDENTITY(1,1),
    RunID INT NOT NULL,
    PieceID INT NOT NULL,
    Quantity INT NOT NULL,
    FOREIGN KEY (RunID) REFERENCES OptimizationRuns(RunID),
    FOREIGN KEY (PieceID) REFERENCES CutPieces(PieceID)
);
```

## API Design

### Master Data Endpoints

#### Sheets API
- `GET /api/sheets` - List all sheets
- `GET /api/sheets/{id}` - Get sheet by ID
- `POST /api/sheets` - Create new sheet
- `PUT /api/sheets/{id}` - Update sheet
- `DELETE /api/sheets/{id}` - Delete sheet
- `GET /api/sheets/active` - List active sheets only

#### Cut Pieces API
- `GET /api/pieces` - List all cut pieces
- `GET /api/pieces/{id}` - Get piece by ID
- `POST /api/pieces` - Create new piece
- `PUT /api/pieces/{id}` - Update piece
- `DELETE /api/pieces/{id}` - Delete piece

#### Kerfs API
- `GET /api/kerfs` - List all kerfs
- `GET /api/kerfs/{id}` - Get kerf by ID
- `POST /api/kerfs` - Create new kerf
- `PUT /api/kerfs/{id}` - Update kerf
- `DELETE /api/kerfs/{id}` - Delete kerf

### Optimization Endpoints

#### Optimization Execution
- `POST /api/optimize` - Execute optimization
  ```json
  {
    "sheetId": 1,
    "pieces": [
      {"pieceId": 1, "quantity": 10},
      {"pieceId": 2, "quantity": 5}
    ],
    "kerfId": 1,
    "mode": "minimize_wastage"
  }
  ```
  Response:
  ```json
  {
    "runId": 123,
    "scenarios": [
      {
        "scenarioId": 1,
        "rank": 1,
        "sheetsUsed": 2,
        "totalPieces": 15,
        "wastagePercentage": 12.5,
        "yieldPercentage": 87.5,
        "diagramUrl": "/api/scenarios/1/diagram"
      }
    ]
  }
  ```

#### Scenario Retrieval
- `GET /api/scenarios/{id}` - Get scenario details
- `GET /api/scenarios/{id}/diagram` - Get diagram data (JSON)
- `GET /api/scenarios/{id}/export/pdf` - Export to PDF
- `GET /api/scenarios/{id}/export/png` - Export to PNG
- `GET /api/scenarios/{id}/export/csv` - Export to CSV

## Core Algorithms

### Nesting Algorithm (Bin Packing)

The system implements a 2D bin-packing algorithm using a First-Fit Decreasing Height (FFDH) approach with modifications for rotation support:

#### Algorithm Steps:

1. **Preprocessing**:
   - Sort pieces by area (largest first)
   - For each piece, determine if rotation is beneficial
   - Apply kerf spacing to piece dimensions

2. **Placement Strategy**:
   - Use shelf-based packing (horizontal strips)
   - For each piece:
     - Try placing at current shelf position
     - If rotation allowed, try both orientations
     - If doesn't fit, move to next shelf or new sheet
     - Track placement coordinates and rotation state

3. **Optimization Modes**:
   - **Minimize Wastage**: Prioritize tightest packing
   - **Maximize Yield**: Maximize pieces per sheet
   - **Minimize Sheets**: Use fewest sheets possible
   - **Minimize Cuts**: Reduce number of cutting operations

#### Pseudocode:

```
function nestPieces(sheet, pieces, kerf):
    shelves = []
    currentShelf = {y: 0, height: 0, remainingWidth: sheet.width}
    placements = []
    
    for piece in sortByAreaDescending(pieces):
        placed = false
        
        // Try both orientations if rotation allowed
        orientations = piece.rotationAllowed ? 
            [{w: piece.width, h: piece.length, rotated: false},
             {w: piece.length, h: piece.width, rotated: true}] :
            [{w: piece.width, h: piece.length, rotated: false}]
        
        for orientation in orientations:
            adjustedWidth = orientation.w + kerf
            adjustedHeight = orientation.h + kerf
            
            // Try current shelf
            if (adjustedWidth <= currentShelf.remainingWidth &&
                adjustedHeight <= currentShelf.height):
                
                placements.add({
                    piece: piece,
                    x: sheet.width - currentShelf.remainingWidth,
                    y: currentShelf.y,
                    rotated: orientation.rotated
                })
                currentShelf.remainingWidth -= adjustedWidth
                placed = true
                break
            
            // Try new shelf
            if (adjustedWidth <= sheet.width &&
                currentShelf.y + currentShelf.height + adjustedHeight <= sheet.length):
                
                currentShelf = {
                    y: currentShelf.y + currentShelf.height,
                    height: adjustedHeight,
                    remainingWidth: sheet.width - adjustedWidth
                }
                placements.add({
                    piece: piece,
                    x: 0,
                    y: currentShelf.y,
                    rotated: orientation.rotated
                })
                placed = true
                break
        
        if (!placed):
            return {success: false, placements: placements}
    
    return {success: true, placements: placements}
```

### Scenario Generation

Generate multiple scenarios using different strategies:

1. **Scenario 1**: Standard FFDH (no rotation)
2. **Scenario 2**: FFDH with rotation enabled
3. **Scenario 3**: Sort by width (widest first)
4. **Scenario 4**: Sort by length (longest first)
5. **Scenario 5**: Genetic algorithm variation (random permutations)

Rank scenarios by:
- Primary: Wastage percentage (lower is better)
- Secondary: Sheets used (fewer is better)
- Tertiary: Total pieces produced (more is better)

### Wastage Calculation

```
totalSheetArea = sheet.length * sheet.width * sheetsUsed
totalPieceArea = sum(piece.length * piece.width for all placed pieces)
wastagePercentage = ((totalSheetArea - totalPieceArea) / totalSheetArea) * 100
yieldPercentage = 100 - wastagePercentage
```

## Frontend Design

### Page Structure

#### 1. Master Data Management Pages
- **Sheets Management**: CRUD interface with data table
- **Cut Pieces Management**: CRUD interface with data table
- **Kerfs Management**: CRUD interface with data table

#### 2. Optimization Page
- **Input Section**:
  - Sheet selector (dropdown of active sheets)
  - Piece selector (multi-select with quantity inputs)
  - Kerf selector (dropdown)
  - Optimization mode selector (radio buttons)
  - Execute button
- **Results Section**:
  - Scenario cards showing metrics
  - Visual diagrams (Canvas/SVG)
  - Export buttons

### Visualization Component

#### Canvas/SVG Rendering

```javascript
class NestingDiagram {
    constructor(canvasId, scenarioData) {
        this.canvas = document.getElementById(canvasId);
        this.ctx = this.canvas.getContext('2d');
        this.data = scenarioData;
        this.scale = 1;
        this.offsetX = 0;
        this.offsetY = 0;
    }
    
    render() {
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
        
        // Draw sheet boundary
        this.drawSheet();
        
        // Draw placed pieces
        for (let placement of this.data.placements) {
            this.drawPiece(placement);
        }
        
        // Draw remnants
        this.drawRemnants();
        
        // Draw dimensions
        this.drawDimensions();
    }
    
    drawSheet() {
        this.ctx.strokeStyle = '#000';
        this.ctx.lineWidth = 2;
        this.ctx.strokeRect(
            this.offsetX,
            this.offsetY,
            this.data.sheet.width * this.scale,
            this.data.sheet.length * this.scale
        );
    }
    
    drawPiece(placement) {
        const x = this.offsetX + placement.x * this.scale;
        const y = this.offsetY + placement.y * this.scale;
        const w = placement.width * this.scale;
        const h = placement.height * this.scale;
        
        // Fill with color
        this.ctx.fillStyle = this.getPieceColor(placement.pieceId);
        this.ctx.fillRect(x, y, w, h);
        
        // Draw border
        this.ctx.strokeStyle = '#333';
        this.ctx.lineWidth = 1;
        this.ctx.strokeRect(x, y, w, h);
        
        // Draw kerf spacing
        if (placement.kerf > 0) {
            this.ctx.strokeStyle = '#f00';
            this.ctx.setLineDash([5, 5]);
            this.ctx.strokeRect(x, y, w + placement.kerf, h + placement.kerf);
            this.ctx.setLineDash([]);
        }
        
        // Draw dimensions
        this.ctx.fillStyle = '#000';
        this.ctx.font = '12px Arial';
        this.ctx.fillText(
            `${placement.width} x ${placement.height}`,
            x + w/2 - 30,
            y + h/2
        );
    }
    
    drawRemnants() {
        this.ctx.fillStyle = 'rgba(200, 200, 200, 0.3)';
        for (let remnant of this.data.remnants) {
            this.ctx.fillRect(
                this.offsetX + remnant.x * this.scale,
                this.offsetY + remnant.y * this.scale,
                remnant.width * this.scale,
                remnant.height * this.scale
            );
        }
    }
    
    getPieceColor(pieceId) {
        const colors = ['#4CAF50', '#2196F3', '#FF9800', '#E91E63', '#9C27B0'];
        return colors[pieceId % colors.length];
    }
}
```

## PHP Backend Structure

### Directory Structure
```
/api
  /controllers
    SheetsController.php
    PiecesController.php
    KerfsController.php
    OptimizationController.php
  /models
    Sheet.php
    CutPiece.php
    Kerf.php
    Scenario.php
  /services
    NestingEngine.php
    ScenarioGenerator.php
    DiagramRenderer.php
  /utils
    Database.php
    Validator.php
    Response.php
  index.php
```

### Key Classes

#### NestingEngine.php
```php
class NestingEngine {
    private $sheet;
    private $pieces;
    private $kerf;
    
    public function __construct($sheet, $pieces, $kerf) {
        $this->sheet = $sheet;
        $this->pieces = $pieces;
        $this->kerf = $kerf;
    }
    
    public function optimize($mode) {
        // Sort pieces based on mode
        $sortedPieces = $this->sortPieces($mode);
        
        // Execute bin packing
        $placements = $this->binPack($sortedPieces);
        
        // Calculate metrics
        $metrics = $this->calculateMetrics($placements);
        
        return [
            'placements' => $placements,
            'metrics' => $metrics
        ];
    }
    
    private function binPack($pieces) {
        // Implementation of FFDH algorithm
        // Returns array of placement objects
    }
    
    private function calculateMetrics($placements) {
        // Calculate wastage, yield, etc.
    }
}
```

#### ScenarioGenerator.php
```php
class ScenarioGenerator {
    public function generateScenarios($sheet, $pieces, $kerf) {
        $scenarios = [];
        
        // Generate 5 different scenarios
        $strategies = [
            'standard',
            'with_rotation',
            'width_first',
            'length_first',
            'random_permutation'
        ];
        
        foreach ($strategies as $strategy) {
            $engine = new NestingEngine($sheet, $pieces, $kerf);
            $result = $engine->optimize($strategy);
            $scenarios[] = $this->createScenario($result, $strategy);
        }
        
        // Rank scenarios
        usort($scenarios, function($a, $b) {
            return $a['wastagePercentage'] <=> $b['wastagePercentage'];
        });
        
        return array_slice($scenarios, 0, 5);
    }
}
```

## Security Considerations

1. **SQL Injection Prevention**: Use parameterized queries for all database operations
2. **Input Validation**: Validate all user inputs on both client and server side
3. **Authentication**: Implement user authentication if multi-user access required
4. **Authorization**: Implement role-based access control if needed
5. **HTTPS**: Use HTTPS for all API communications in production
6. **Error Handling**: Don't expose sensitive error details to clients

## Performance Optimization

1. **Database Indexing**:
   - Index on SheetID, PieceID, KerfID
   - Index on ActiveStatus for sheets
   - Index on RunID for scenarios

2. **Caching**:
   - Cache active sheets list
   - Cache kerf configurations
   - Cache scenario diagrams

3. **Algorithm Optimization**:
   - Limit piece count per optimization (e.g., max 100 pieces)
   - Implement timeout for long-running optimizations (30 seconds)
   - Use early termination for poor-performing scenarios

4. **Frontend Optimization**:
   - Lazy load scenario diagrams
   - Use canvas for large diagrams (better performance than SVG)
   - Implement virtual scrolling for large data tables

## Testing Strategy

### Unit Tests
- Test nesting algorithm with known inputs
- Test wastage calculations
- Test rotation logic
- Test kerf spacing application

### Integration Tests
- Test API endpoints
- Test database operations
- Test scenario generation end-to-end

### Property-Based Tests
Property-based testing will be used to verify correctness properties of the nesting algorithm.

## Correctness Properties

### Property 1: No Piece Overlap
**Validates: Requirements 6.4**

For any two placed pieces P1 and P2 in a scenario, their bounding rectangles (including kerf spacing) must not overlap.

```
∀ P1, P2 ∈ placements where P1 ≠ P2:
  (P1.x + P1.width + kerf ≤ P2.x) ∨
  (P2.x + P2.width + kerf ≤ P1.x) ∨
  (P1.y + P1.height + kerf ≤ P2.y) ∨
  (P2.y + P2.height + kerf ≤ P1.y)
```

### Property 2: Sheet Boundary Compliance
**Validates: Requirements 6.4**

All placed pieces must fit within the sheet boundaries.

```
∀ P ∈ placements:
  (P.x ≥ 0) ∧
  (P.y ≥ 0) ∧
  (P.x + P.width ≤ sheet.width) ∧
  (P.y + P.height ≤ sheet.length)
```

### Property 3: Kerf Spacing Consistency
**Validates: Requirements 6.2**

The minimum distance between any two adjacent pieces must be at least the kerf width.

```
∀ P1, P2 ∈ placements where P1 and P2 are adjacent:
  distance(P1, P2) ≥ kerf.width
```

### Property 4: Rotation Constraint Compliance
**Validates: Requirements 6.3**

If a piece does not allow rotation, it must be placed in its original orientation.

```
∀ P ∈ placements:
  (P.piece.rotationAllowed = false) ⇒ (P.isRotated = false)
```

### Property 5: Wastage Calculation Accuracy
**Validates: Requirements 6.7, 6.8**

The calculated wastage percentage must accurately reflect the unused sheet area.

```
wastagePercentage = ((totalSheetArea - totalUsedArea) / totalSheetArea) × 100
yieldPercentage = 100 - wastagePercentage

where:
  totalSheetArea = sheet.length × sheet.width × sheetsUsed
  totalUsedArea = Σ(piece.length × piece.width) for all placed pieces
```

### Property 6: Piece Quantity Fulfillment
**Validates: Requirements 6.1, 6.6**

The number of pieces placed must not exceed the requested quantity for each piece type.

```
∀ pieceType ∈ inputPieces:
  count(placements where placement.pieceId = pieceType.id) ≤ pieceType.quantity
```

### Property 7: Scenario Ranking Consistency
**Validates: Requirements 7.2, 7.3**

Scenarios must be ranked correctly based on optimization criteria.

```
∀ S1, S2 ∈ scenarios where S1.rank < S2.rank:
  (S1.wastagePercentage < S2.wastagePercentage) ∨
  (S1.wastagePercentage = S2.wastagePercentage ∧ S1.sheetsUsed < S2.sheetsUsed) ∨
  (S1.wastagePercentage = S2.wastagePercentage ∧ S1.sheetsUsed = S2.sheetsUsed ∧ S1.totalPieces > S2.totalPieces)
```

### Property 8: Positive Dimension Validation
**Validates: Requirements 1.2, 1.3, 2.2, 3.2**

All dimensions (sheet, piece, kerf) must be positive values.

```
∀ sheet ∈ sheets:
  (sheet.length > 0) ∧ (sheet.width > 0) ∧ (sheet.thickness > 0)

∀ piece ∈ pieces:
  (piece.length > 0) ∧ (piece.width > 0)

∀ kerf ∈ kerfs:
  (kerf.width > 0)
```

## Property-Based Testing Framework

**Testing Framework**: PHPUnit with property-based testing extension (e.g., Eris or custom implementation)

### Test Structure

Each property will be tested using randomly generated inputs within valid ranges:

```php
class NestingPropertiesTest extends TestCase {
    use PropertyBasedTesting;
    
    public function testNoOverlap() {
        $this->forAll(
            $this->generateSheet(),
            $this->generatePieces(5, 20),
            $this->generateKerf()
        )->then(function($sheet, $pieces, $kerf) {
            $engine = new NestingEngine($sheet, $pieces, $kerf);
            $result = $engine->optimize('standard');
            
            // Verify no overlap property
            foreach ($result['placements'] as $i => $p1) {
                foreach (array_slice($result['placements'], $i + 1) as $p2) {
                    $this->assertFalse(
                        $this->checkOverlap($p1, $p2, $kerf),
                        "Pieces overlap detected"
                    );
                }
            }
        });
    }
    
    private function generateSheet() {
        return [
            'length' => $this->randomFloat(1000, 5000),
            'width' => $this->randomFloat(1000, 5000)
        ];
    }
    
    private function generatePieces($min, $max) {
        $count = $this->randomInt($min, $max);
        $pieces = [];
        for ($i = 0; $i < $count; $i++) {
            $pieces[] = [
                'id' => $i,
                'length' => $this->randomFloat(100, 1000),
                'width' => $this->randomFloat(100, 1000),
                'rotationAllowed' => $this->randomBool()
            ];
        }
        return $pieces;
    }
}
```

## Deployment Considerations

1. **Server Requirements**:
   - PHP 7.4+ with PDO SQL Server extension
   - MS SQL Server 2016+
   - Web server (Apache/Nginx)
   - Minimum 4GB RAM, 2 CPU cores

2. **Configuration**:
   - Database connection strings in config file
   - API base URL configuration
   - Export directory permissions
   - Session management

3. **Monitoring**:
   - Log optimization execution times
   - Monitor database query performance
   - Track API response times
   - Alert on optimization failures

## Future Enhancements

1. **Advanced Features**:
   - Multi-sheet optimization (optimize across multiple sheet types)
   - Material grain direction support
   - Priority-based piece placement
   - Real-time collaboration

2. **Algorithm Improvements**:
   - Genetic algorithm implementation
   - Machine learning for pattern recognition
   - Parallel processing for faster optimization

3. **Integration**:
   - CAD/CAM system integration
   - ERP system integration
   - Automated cutting machine integration
   - Cloud deployment option
