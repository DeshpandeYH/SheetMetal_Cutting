-- Sheet Metal Cutting Optimization System - Database Schema
-- MS SQL Server 2016+

-- Drop existing tables if they exist (in reverse order of dependencies)
IF OBJECT_ID('dbo.ScenarioPlacements', 'U') IS NOT NULL DROP TABLE dbo.ScenarioPlacements;
IF OBJECT_ID('dbo.OptimizationInputPieces', 'U') IS NOT NULL DROP TABLE dbo.OptimizationInputPieces;
IF OBJECT_ID('dbo.Scenarios', 'U') IS NOT NULL DROP TABLE dbo.Scenarios;
IF OBJECT_ID('dbo.OptimizationRuns', 'U') IS NOT NULL DROP TABLE dbo.OptimizationRuns;
IF OBJECT_ID('dbo.Kerfs', 'U') IS NOT NULL DROP TABLE dbo.Kerfs;
IF OBJECT_ID('dbo.CutPieces', 'U') IS NOT NULL DROP TABLE dbo.CutPieces;
IF OBJECT_ID('dbo.Sheets', 'U') IS NOT NULL DROP TABLE dbo.Sheets;

-- Master Data Tables

-- Sheets Table
CREATE TABLE Sheets (
    SheetID INT PRIMARY KEY IDENTITY(1,1),
    MaterialType NVARCHAR(100) NOT NULL,
    Thickness DECIMAL(10,3) NOT NULL CHECK (Thickness > 0),
    Length DECIMAL(10,2) NOT NULL CHECK (Length > 0),
    Width DECIMAL(10,2) NOT NULL CHECK (Width > 0),
    Unit NVARCHAR(20) NOT NULL DEFAULT 'mm',
    ActiveStatus BIT NOT NULL DEFAULT 1,
    CreatedDate DATETIME NOT NULL DEFAULT GETDATE(),
    ModifiedDate DATETIME NOT NULL DEFAULT GETDATE()
);

-- CutPieces Table
CREATE TABLE CutPieces (
    PieceID INT PRIMARY KEY IDENTITY(1,1),
    Piececode NVARCHAR(10) NOT NULL,
    Length DECIMAL(10,2) NOT NULL CHECK (Length > 0),
    Width DECIMAL(10,2) NOT NULL CHECK (Width > 0),
    RotationAllowed BIT NOT NULL DEFAULT 1,
    Unit NVARCHAR(20) NOT NULL DEFAULT 'mm',
    ActiveStatus BIT NOT NULL DEFAULT 1,
    CreatedDate DATETIME NOT NULL DEFAULT GETDATE(),
    ModifiedDate DATETIME NOT NULL DEFAULT GETDATE()
);

-- Kerfs Table
CREATE TABLE Kerfs (
    KerfID INT PRIMARY KEY IDENTITY(1,1),
    MaterialType NVARCHAR(100) NOT NULL,
    KerfWidth DECIMAL(10,3) NOT NULL CHECK (KerfWidth > 0),
    Unit NVARCHAR(20) NOT NULL DEFAULT 'mm',
    CreatedDate DATETIME NOT NULL DEFAULT GETDATE(),
    ModifiedDate DATETIME NOT NULL DEFAULT GETDATE()
);

-- Optimization Results Tables

-- OptimizationRuns Table
CREATE TABLE OptimizationRuns (
    RunID INT PRIMARY KEY IDENTITY(1,1),
    SheetID INT NOT NULL,
    KerfID INT NOT NULL,
    OptimizationMode NVARCHAR(50) NOT NULL,
    ExecutionDate DATETIME NOT NULL DEFAULT GETDATE(),
    CONSTRAINT FK_OptimizationRuns_Sheets FOREIGN KEY (SheetID) REFERENCES Sheets(SheetID),
    CONSTRAINT FK_OptimizationRuns_Kerfs FOREIGN KEY (KerfID) REFERENCES Kerfs(KerfID)
);

-- Scenarios Table
CREATE TABLE Scenarios (
    ScenarioID INT PRIMARY KEY IDENTITY(1,1),
    RunID INT NOT NULL,
    ScenarioRank INT NOT NULL,
    SheetsUsed INT NOT NULL,
    TotalPieces INT NOT NULL,
    WastagePercentage DECIMAL(5,2) NOT NULL,
    YieldPercentage DECIMAL(5,2) NOT NULL,
    DiagramData NVARCHAR(MAX) NOT NULL,
    CONSTRAINT FK_Scenarios_OptimizationRuns FOREIGN KEY (RunID) REFERENCES OptimizationRuns(RunID)
);

-- ScenarioPlacements Table
CREATE TABLE ScenarioPlacements (
    PlacementID INT PRIMARY KEY IDENTITY(1,1),
    ScenarioID INT NOT NULL,
    PieceID INT NOT NULL,
    SheetIndex INT NOT NULL,
    PositionX DECIMAL(10,2) NOT NULL,
    PositionY DECIMAL(10,2) NOT NULL,
    IsRotated BIT NOT NULL DEFAULT 0,
    CONSTRAINT FK_ScenarioPlacements_Scenarios FOREIGN KEY (ScenarioID) REFERENCES Scenarios(ScenarioID),
    CONSTRAINT FK_ScenarioPlacements_CutPieces FOREIGN KEY (PieceID) REFERENCES CutPieces(PieceID)
);

-- OptimizationInputPieces Table
CREATE TABLE OptimizationInputPieces (
    InputID INT PRIMARY KEY IDENTITY(1,1),
    RunID INT NOT NULL,
    PieceID INT NOT NULL,
    Quantity INT NOT NULL CHECK (Quantity > 0),
    CONSTRAINT FK_OptimizationInputPieces_OptimizationRuns FOREIGN KEY (RunID) REFERENCES OptimizationRuns(RunID),
    CONSTRAINT FK_OptimizationInputPieces_CutPieces FOREIGN KEY (PieceID) REFERENCES CutPieces(PieceID)
);

-- Performance Indexes

-- Indexes on Sheets table
CREATE INDEX IX_Sheets_ActiveStatus ON Sheets(ActiveStatus);
CREATE INDEX IX_Sheets_MaterialType ON Sheets(MaterialType);

-- Indexes on CutPieces table
CREATE INDEX IX_CutPieces_ActiveStatus ON CutPieces(ActiveStatus);
CREATE INDEX IX_CutPieces_Piececode ON CutPieces(Piececode);

-- Indexes on Kerfs table
CREATE INDEX IX_Kerfs_MaterialType ON Kerfs(MaterialType);

-- Indexes on OptimizationRuns table
CREATE INDEX IX_OptimizationRuns_SheetID ON OptimizationRuns(SheetID);
CREATE INDEX IX_OptimizationRuns_KerfID ON OptimizationRuns(KerfID);
CREATE INDEX IX_OptimizationRuns_ExecutionDate ON OptimizationRuns(ExecutionDate);

-- Indexes on Scenarios table
CREATE INDEX IX_Scenarios_RunID ON Scenarios(RunID);
CREATE INDEX IX_Scenarios_ScenarioRank ON Scenarios(ScenarioRank);

-- Indexes on ScenarioPlacements table
CREATE INDEX IX_ScenarioPlacements_ScenarioID ON ScenarioPlacements(ScenarioID);
CREATE INDEX IX_ScenarioPlacements_PieceID ON ScenarioPlacements(PieceID);

-- Indexes on OptimizationInputPieces table
CREATE INDEX IX_OptimizationInputPieces_RunID ON OptimizationInputPieces(RunID);
CREATE INDEX IX_OptimizationInputPieces_PieceID ON OptimizationInputPieces(PieceID);
