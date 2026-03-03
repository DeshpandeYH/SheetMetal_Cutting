# Sheet Metal Cutting Optimization System

A web-based application that optimizes the cutting of rectangular pieces from sheet metal stock using intelligent nesting algorithms to minimize material waste.

## Features

- Master data management for sheets, cut pieces, and kerf configurations
- Multiple optimization strategies (minimize wastage, maximize yield, minimize sheets, minimize cuts)
- Visual cutting layout diagrams with HTML5 Canvas
- Multiple scenario generation and comparison
- Export to PDF, PNG, CSV, and DXF formats
- RESTful API architecture
- MS SQL Server database with referential integrity

## Technology Stack

- **Backend**: PHP 7.4+ with PDO SQL Server extension
- **Database**: Microsoft SQL Server 2016+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Visualization**: HTML5 Canvas for 2D rendering

## Prerequisites

- PHP 7.4 or higher
- Microsoft SQL Server 2016 or higher
- PHP PDO SQL Server extension (`pdo_sqlsrv`)
- Web server (Apache or Nginx)

## Installation

### 1. Clone the Repository

```bash
git clone <repository-url>
cd sheet-metal-cutting-optimization
```

### 2. Configure Database Connection

Copy the example environment file and update with your database credentials:

```bash
cp .env.example .env
```

Edit `.env` and set your database connection details:

```
DB_HOST=localhost
DB_NAME=SheetMetalOptimization
DB_USER=sa
DB_PASS=your_password_here
```

### 3. Create Database

Create a new database in MS SQL Server:

```sql
CREATE DATABASE SheetMetalOptimization;
```

### 4. Run Database Schema

Execute the schema SQL file to create all tables and indexes:

```bash
sqlcmd -S localhost -U sa -P your_password -d SheetMetalOptimization -i database/schema.sql
```

Or use SQL Server Management Studio (SSMS) to execute the `database/schema.sql` file.

### 5. Verify Installation

Check that all tables were created successfully:

```sql
USE SheetMetalOptimization;
SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE = 'BASE TABLE';
```

You should see the following tables:
- Sheets
- CutPieces
- Kerfs
- OptimizationRuns
- Scenarios
- ScenarioPlacements
- OptimizationInputPieces

## Database Schema

### Master Data Tables

**Sheets**: Store sheet inventory with dimensions and material properties
- SheetID (PK), MaterialType, Thickness, Length, Width, Unit, ActiveStatus, CreatedDate, ModifiedDate

**CutPieces**: Define cut piece specifications
- PieceID (PK), Piececode, Length, Width, RotationAllowed, Unit, ActiveStatus, CreatedDate, ModifiedDate

**Kerfs**: Configure kerf widths for different materials
- KerfID (PK), MaterialType, KerfWidth, Unit, CreatedDate, ModifiedDate

### Optimization Results Tables

**OptimizationRuns**: Track optimization executions
- RunID (PK), SheetID (FK), KerfID (FK), OptimizationMode, ExecutionDate

**Scenarios**: Store optimization scenarios with metrics
- ScenarioID (PK), RunID (FK), ScenarioRank, SheetsUsed, TotalPieces, WastagePercentage, YieldPercentage, DiagramData

**ScenarioPlacements**: Store piece placement coordinates
- PlacementID (PK), ScenarioID (FK), PieceID (FK), SheetIndex, PositionX, PositionY, IsRotated

**OptimizationInputPieces**: Store optimization input pieces with quantities
- InputID (PK), RunID (FK), PieceID (FK), Quantity

## Database Utility Class

The `Database.php` utility class provides:

- PDO connection management with MS SQL Server
- Parameterized query support to prevent SQL injection
- Transaction support (begin, commit, rollback)
- Helper methods for common operations (query, execute, insert, fetchOne)
- Error handling with exceptions

### Usage Example

```php
require_once 'api/utils/Database.php';

// Create database instance
$db = new Database();

// Execute a SELECT query
$sheets = $db->query(
    "SELECT * FROM Sheets WHERE ActiveStatus = :active",
    ['active' => 1]
);

// Insert a new record
$sheetId = $db->insert(
    "INSERT INTO Sheets (MaterialType, Thickness, Length, Width, Unit) 
     VALUES (:material, :thickness, :length, :width, :unit)",
    [
        'material' => 'Steel',
        'thickness' => 2.0,
        'length' => 2400,
        'width' => 1200,
        'unit' => 'mm'
    ]
);

// Update a record
$db->execute(
    "UPDATE Sheets SET ActiveStatus = :status WHERE SheetID = :id",
    ['status' => 0, 'id' => $sheetId]
);

// Fetch a single record
$sheet = $db->fetchOne(
    "SELECT * FROM Sheets WHERE SheetID = :id",
    ['id' => $sheetId]
);
```

## Project Structure

```
sheet-metal-cutting-optimization/
├── api/
│   ├── controllers/       # API endpoint controllers
│   ├── models/           # Data models
│   ├── services/         # Business logic services
│   └── utils/            # Utility classes (Database, Response, Validator)
├── config/               # Configuration files
├── database/             # Database schema and migrations
├── public/               # Public web files (HTML, CSS, JS)
├── .env.example          # Example environment configuration
└── README.md            # This file
```

## Next Steps

After completing the database setup, the next tasks are:

1. Implement master data models (Sheet, CutPiece, Kerf) with validation
2. Create RESTful API controllers for master data management
3. Implement the nesting algorithm (bin-packing)
4. Build the optimization engine and scenario generator
5. Create the frontend UI with visualization
6. Implement export functionality

## Security Considerations

- All database queries use parameterized statements to prevent SQL injection
- Environment variables for sensitive configuration
- Input validation on both client and server side
- Error messages don't expose technical details
- Foreign key constraints enforce referential integrity

## Performance Optimization

- Indexes on frequently queried columns (SheetID, PieceID, KerfID, ActiveStatus, RunID)
- Optimization timeout limit (30 seconds)
- Caching for active sheets and kerf configurations
- Lazy loading for scenario diagrams

## License

[Your License Here]

## Support

For issues and questions, please contact [Your Contact Information]
