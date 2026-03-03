# Database Schema Reference

## Overview

The Sheet Metal Cutting Optimization System uses MS SQL Server with 7 tables organized into two categories:
- **Master Data Tables**: Sheets, CutPieces, Kerfs
- **Optimization Results Tables**: OptimizationRuns, Scenarios, ScenarioPlacements, OptimizationInputPieces

## Entity Relationship Diagram

```
Sheets ──┐
         ├──> OptimizationRuns ──> Scenarios ──> ScenarioPlacements ──> CutPieces
Kerfs ───┘                    └──> OptimizationInputPieces ──────────┘
```

## Master Data Tables

### Sheets
Stores sheet inventory with dimensions and material properties.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| SheetID | INT | PK, IDENTITY | Unique sheet identifier |
| MaterialType | NVARCHAR(100) | NOT NULL | Material type (e.g., Steel, Aluminum) |
| Thickness | DECIMAL(10,3) | NOT NULL, CHECK > 0 | Sheet thickness |
| Length | DECIMAL(10,2) | NOT NULL, CHECK > 0 | Sheet length |
| Width | DECIMAL(10,2) | NOT NULL, CHECK > 0 | Sheet width |
| Unit | NVARCHAR(20) | NOT NULL, DEFAULT 'mm' | Unit of measurement |
| ActiveStatus | BIT | NOT NULL, DEFAULT 1 | Whether sheet is active |
| CreatedDate | DATETIME | NOT NULL, DEFAULT GETDATE() | Creation timestamp |
| ModifiedDate | DATETIME | NOT NULL, DEFAULT GETDATE() | Last modification timestamp |

**Indexes:**
- IX_Sheets_ActiveStatus
- IX_Sheets_MaterialType

### CutPieces
Defines cut piece specifications.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| PieceID | INT | PK, IDENTITY | Unique piece identifier |
| Piececode | NVARCHAR(10) | NOT NULL | Piece code/reference |
| Length | DECIMAL(10,2) | NOT NULL, CHECK > 0 | Piece length |
| Width | DECIMAL(10,2) | NOT NULL, CHECK > 0 | Piece width |
| RotationAllowed | BIT | NOT NULL, DEFAULT 1 | Whether 90° rotation is allowed |
| Unit | NVARCHAR(20) | NOT NULL, DEFAULT 'mm' | Unit of measurement |
| ActiveStatus | BIT | NOT NULL, DEFAULT 1 | Whether piece is active |
| CreatedDate | DATETIME | NOT NULL, DEFAULT GETDATE() | Creation timestamp |
| ModifiedDate | DATETIME | NOT NULL, DEFAULT GETDATE() | Last modification timestamp |

**Indexes:**
- IX_CutPieces_ActiveStatus
- IX_CutPieces_Piececode

### Kerfs
Configures kerf widths for different materials.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| KerfID | INT | PK, IDENTITY | Unique kerf identifier |
| MaterialType | NVARCHAR(100) | NOT NULL | Material type |
| KerfWidth | DECIMAL(10,3) | NOT NULL, CHECK > 0 | Kerf width (blade/laser width) |
| Unit | NVARCHAR(20) | NOT NULL, DEFAULT 'mm' | Unit of measurement |
| CreatedDate | DATETIME | NOT NULL, DEFAULT GETDATE() | Creation timestamp |
| ModifiedDate | DATETIME | NOT NULL, DEFAULT GETDATE() | Last modification timestamp |

**Indexes:**
- IX_Kerfs_MaterialType

## Optimization Results Tables

### OptimizationRuns
Tracks optimization executions.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| RunID | INT | PK, IDENTITY | Unique run identifier |
| SheetID | INT | NOT NULL, FK → Sheets | Sheet used for optimization |
| KerfID | INT | NOT NULL, FK → Kerfs | Kerf configuration used |
| OptimizationMode | NVARCHAR(50) | NOT NULL | Optimization strategy |
| ExecutionDate | DATETIME | NOT NULL, DEFAULT GETDATE() | Execution timestamp |

**Foreign Keys:**
- FK_OptimizationRuns_Sheets (SheetID → Sheets.SheetID)
- FK_OptimizationRuns_Kerfs (KerfID → Kerfs.KerfID)

**Indexes:**
- IX_OptimizationRuns_SheetID
- IX_OptimizationRuns_KerfID
- IX_OptimizationRuns_ExecutionDate

### Scenarios
Stores optimization scenarios with metrics.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| ScenarioID | INT | PK, IDENTITY | Unique scenario identifier |
| RunID | INT | NOT NULL, FK → OptimizationRuns | Parent optimization run |
| ScenarioRank | INT | NOT NULL | Ranking (1 = best) |
| SheetsUsed | INT | NOT NULL | Number of sheets used |
| TotalPieces | INT | NOT NULL | Total pieces placed |
| WastagePercentage | DECIMAL(5,2) | NOT NULL | Wastage percentage |
| YieldPercentage | DECIMAL(5,2) | NOT NULL | Yield percentage |
| DiagramData | NVARCHAR(MAX) | NOT NULL | JSON diagram data |

**Foreign Keys:**
- FK_Scenarios_OptimizationRuns (RunID → OptimizationRuns.RunID)

**Indexes:**
- IX_Scenarios_RunID
- IX_Scenarios_ScenarioRank

### ScenarioPlacements
Stores piece placement coordinates for each scenario.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| PlacementID | INT | PK, IDENTITY | Unique placement identifier |
| ScenarioID | INT | NOT NULL, FK → Scenarios | Parent scenario |
| PieceID | INT | NOT NULL, FK → CutPieces | Piece being placed |
| SheetIndex | INT | NOT NULL | Sheet number (for multi-sheet scenarios) |
| PositionX | DECIMAL(10,2) | NOT NULL | X coordinate |
| PositionY | DECIMAL(10,2) | NOT NULL | Y coordinate |
| IsRotated | BIT | NOT NULL, DEFAULT 0 | Whether piece is rotated 90° |

**Foreign Keys:**
- FK_ScenarioPlacements_Scenarios (ScenarioID → Scenarios.ScenarioID)
- FK_ScenarioPlacements_CutPieces (PieceID → CutPieces.PieceID)

**Indexes:**
- IX_ScenarioPlacements_ScenarioID
- IX_ScenarioPlacements_PieceID

### OptimizationInputPieces
Stores optimization input pieces with quantities.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| InputID | INT | PK, IDENTITY | Unique input identifier |
| RunID | INT | NOT NULL, FK → OptimizationRuns | Parent optimization run |
| PieceID | INT | NOT NULL, FK → CutPieces | Piece to be cut |
| Quantity | INT | NOT NULL, CHECK > 0 | Quantity required |

**Foreign Keys:**
- FK_OptimizationInputPieces_OptimizationRuns (RunID → OptimizationRuns.RunID)
- FK_OptimizationInputPieces_CutPieces (PieceID → CutPieces.PieceID)

**Indexes:**
- IX_OptimizationInputPieces_RunID
- IX_OptimizationInputPieces_PieceID

## Data Integrity

### Check Constraints
- All dimension fields (Length, Width, Thickness, KerfWidth) must be positive (> 0)
- Quantity must be positive (> 0)

### Foreign Key Constraints
- All foreign keys enforce referential integrity
- Prevents orphaned records
- Cascading deletes are NOT enabled (must be handled at application level)

### Default Values
- Unit defaults to 'mm'
- ActiveStatus defaults to 1 (true)
- CreatedDate and ModifiedDate default to GETDATE()
- IsRotated defaults to 0 (false)
- RotationAllowed defaults to 1 (true)

## Performance Considerations

### Indexes
All frequently queried columns have indexes:
- Primary keys (automatic clustered indexes)
- Foreign keys for join performance
- ActiveStatus for filtering active records
- MaterialType for material-based queries
- ExecutionDate for time-based queries

### Query Optimization Tips
1. Always use parameterized queries (prevents SQL injection and improves performance)
2. Filter by ActiveStatus when querying master data
3. Use indexes in WHERE clauses
4. Limit result sets with TOP or pagination
5. Use transactions for multi-table operations

## Common Queries

### Get Active Sheets
```sql
SELECT * FROM Sheets WHERE ActiveStatus = 1 ORDER BY MaterialType, Length, Width;
```

### Get Optimization Results
```sql
SELECT 
    s.ScenarioID,
    s.ScenarioRank,
    s.SheetsUsed,
    s.TotalPieces,
    s.WastagePercentage,
    s.YieldPercentage,
    o.OptimizationMode,
    o.ExecutionDate
FROM Scenarios s
INNER JOIN OptimizationRuns o ON s.RunID = o.RunID
WHERE o.RunID = @RunID
ORDER BY s.ScenarioRank;
```

### Get Scenario Placements
```sql
SELECT 
    sp.PlacementID,
    sp.PositionX,
    sp.PositionY,
    sp.IsRotated,
    cp.Piececode,
    cp.Length,
    cp.Width
FROM ScenarioPlacements sp
INNER JOIN CutPieces cp ON sp.PieceID = cp.PieceID
WHERE sp.ScenarioID = @ScenarioID
ORDER BY sp.SheetIndex, sp.PositionY, sp.PositionX;
```

### Get Optimization Input
```sql
SELECT 
    oip.Quantity,
    cp.Piececode,
    cp.Length,
    cp.Width,
    cp.RotationAllowed
FROM OptimizationInputPieces oip
INNER JOIN CutPieces cp ON oip.PieceID = cp.PieceID
WHERE oip.RunID = @RunID;
```
