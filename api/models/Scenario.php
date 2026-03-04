<?php

require_once __DIR__ . '/../utils/Database.php';

/**
 * Scenario Model
 * 
 * Represents an optimization scenario with placements and metrics.
 * Handles database operations for scenario retrieval.
 */
class Scenario {
    private $db;
    
    public $scenarioId;
    public $runId;
    public $scenarioRank;
    public $sheetsUsed;
    public $totalPieces;
    public $wastagePercentage;
    public $yieldPercentage;
    public $diagramData;
    
    /**
     * Constructor
     * 
     * @param Database $db Database connection
     */
    public function __construct($db) {
        $this->db = $db;
    }
    
    /**
     * Read scenario by ID
     * 
     * @param int $id Scenario ID
     * @return Scenario|null Scenario object or null if not found
     */
    public function read($id) {
        try {
            $query = "SELECT ScenarioID, RunID, ScenarioRank, SheetsUsed, TotalPieces, 
                             WastagePercentage, YieldPercentage, DiagramData
                      FROM Scenarios
                      WHERE ScenarioID = :id";
            
            $result = $this->db->fetchOne($query, ['id' => $id]);
            
            if (!$result) {
                return null;
            }
            
            // Map database fields to object properties
            $this->scenarioId = $result['ScenarioID'];
            $this->runId = $result['RunID'];
            $this->scenarioRank = $result['ScenarioRank'];
            $this->sheetsUsed = $result['SheetsUsed'];
            $this->totalPieces = $result['TotalPieces'];
            $this->wastagePercentage = $result['WastagePercentage'];
            $this->yieldPercentage = $result['YieldPercentage'];
            $this->diagramData = $result['DiagramData'];
            
            return $this;
        } catch (Exception $e) {
            error_log('Scenario read error: ' . $e->getMessage());
            throw new Exception('Failed to read scenario');
        }
    }
    
    /**
     * Get placements for this scenario
     * 
     * @return array Array of placement records
     */
    public function getPlacements() {
        try {
            $query = "SELECT sp.PlacementID, sp.ScenarioID, sp.PieceID, sp.SheetIndex,
                             sp.PositionX, sp.PositionY, sp.IsRotated,
                             cp.Piececode, cp.Length, cp.Width, cp.Unit
                      FROM ScenarioPlacements sp
                      INNER JOIN CutPieces cp ON sp.PieceID = cp.PieceID
                      WHERE sp.ScenarioID = :scenarioId
                      ORDER BY sp.SheetIndex, sp.PositionY, sp.PositionX";
            
            $placements = $this->db->fetchAll($query, ['scenarioId' => $this->scenarioId]);
            
            return $placements;
        } catch (Exception $e) {
            error_log('Get placements error: ' . $e->getMessage());
            throw new Exception('Failed to retrieve placements');
        }
    }
    
    /**
     * Get optimization run details for this scenario
     * 
     * @return array|null Run details
     */
    public function getRunDetails() {
        try {
            $query = "SELECT r.RunID, r.SheetID, r.KerfID, r.OptimizationMode, r.ExecutionDate,
                             s.MaterialType as SheetMaterial, s.Length as SheetLength, 
                             s.Width as SheetWidth, s.Unit as SheetUnit,
                             k.KerfWidth, k.Unit as KerfUnit
                      FROM OptimizationRuns r
                      INNER JOIN Sheets s ON r.SheetID = s.SheetID
                      INNER JOIN Kerfs k ON r.KerfID = k.KerfID
                      WHERE r.RunID = :runId";
            
            $result = $this->db->fetchOne($query, ['runId' => $this->runId]);
            
            return $result;
        } catch (Exception $e) {
            error_log('Get run details error: ' . $e->getMessage());
            throw new Exception('Failed to retrieve run details');
        }
    }
}
