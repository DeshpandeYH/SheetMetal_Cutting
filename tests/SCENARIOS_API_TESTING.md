# Scenarios API Testing Guide

This guide provides instructions for testing the scenario retrieval endpoints.

## Prerequisites

Before testing the scenarios endpoints, you need to:

1. Have an active database connection
2. Have at least one optimization run completed (which creates scenarios)
3. Know the scenario ID you want to retrieve

## Test Endpoints

### 1. Get Scenario Details

**Endpoint:** `GET /api/scenarios/{id}`

**Purpose:** Retrieve complete scenario information including metrics, placements, and run details.

**Test Steps:**

1. First, run an optimization to create a scenario:
   ```bash
   curl -X POST http://localhost/api/optimize \
     -H "Content-Type: application/json" \
     -d '{
       "sheetId": 1,
       "pieces": [{"pieceId": 1, "quantity": 5}],
       "kerfId": 1,
       "mode": "minimize_wastage"
     }'
   ```

2. Note the `scenarioId` from the response

3. Retrieve the scenario details:
   ```bash
   curl http://localhost/api/scenarios/{scenarioId}
   ```

**Expected Response:**
```json
{
  "success": true,
  "data": {
    "scenarioId": 1,
    "runId": 123,
    "scenarioRank": 1,
    "sheetsUsed": 1,
    "totalPieces": 5,
    "wastagePercentage": 15.5,
    "yieldPercentage": 84.5,
    "placements": [...],
    "runDetails": {...}
  },
  "message": "Scenario retrieved successfully"
}
```

**Validation Checks:**
- ✓ Response has `success: true`
- ✓ `scenarioId` matches the requested ID
- ✓ `placements` array contains placement records
- ✓ `runDetails` contains sheet and kerf information
- ✓ Metrics (wastage, yield) are present and valid

### 2. Get Scenario Diagram Data

**Endpoint:** `GET /api/scenarios/{id}/diagram`

**Purpose:** Retrieve diagram data formatted for rendering, including sheet dimensions, placements, and remnants.

**Test Steps:**

1. Using a scenario ID from a completed optimization:
   ```bash
   curl http://localhost/api/scenarios/{scenarioId}/diagram
   ```

**Expected Response:**
```json
{
  "success": true,
  "data": {
    "scenarioId": 1,
    "sheet": {
      "length": 3000,
      "width": 1500,
      "unit": "mm",
      "materialType": "Steel"
    },
    "kerf": {
      "kerfWidth": 3.5,
      "unit": "mm"
    },
    "placements": [
      {
        "pieceId": 1,
        "pieceCode": "P001",
        "x": 0,
        "y": 0,
        "width": 300,
        "height": 500,
        "isRotated": false,
        "originalDimensions": {
          "length": 500,
          "width": 300
        }
      }
    ],
    "remnants": [...],
    "metrics": {
      "sheetsUsed": 1,
      "totalPieces": 5,
      "wastagePercentage": 15.5,
      "yieldPercentage": 84.5
    }
  },
  "message": "Diagram data retrieved successfully"
}
```

**Validation Checks:**
- ✓ Response has `success: true`
- ✓ `sheet` object contains dimensions and material type
- ✓ `kerf` object contains kerf width
- ✓ `placements` array has correct format for rendering (x, y, width, height)
- ✓ Rotated pieces have swapped dimensions
- ✓ `remnants` array is present (may be empty)
- ✓ `metrics` object contains all required fields

### 3. Error Cases

#### Test Non-Existent Scenario

```bash
curl http://localhost/api/scenarios/999999
```

**Expected Response:**
```json
{
  "success": false,
  "error": {
    "code": "NOT_FOUND",
    "message": "Scenario not found",
    "details": {}
  }
}
```

**Validation:**
- ✓ HTTP status code is 404
- ✓ Response has `success: false`
- ✓ Error code is "NOT_FOUND"

#### Test Invalid Scenario ID

```bash
curl http://localhost/api/scenarios/invalid
```

**Expected Response:**
```json
{
  "success": false,
  "error": {
    "code": "MISSING_ID",
    "message": "Scenario ID is required",
    "details": {}
  }
}
```

**Validation:**
- ✓ HTTP status code is 400
- ✓ Response has `success: false`
- ✓ Error message indicates invalid ID

## Integration Testing

### Complete Workflow Test

1. **Create master data:**
   - Create a sheet
   - Create cut pieces
   - Create a kerf

2. **Run optimization:**
   - POST to `/api/optimize` with valid inputs
   - Verify scenarios are created
   - Note the scenario IDs

3. **Retrieve scenario details:**
   - GET `/api/scenarios/{id}` for each scenario
   - Verify all data is present and correct

4. **Retrieve diagram data:**
   - GET `/api/scenarios/{id}/diagram` for each scenario
   - Verify diagram data is formatted correctly
   - Check that placements fit within sheet boundaries
   - Verify rotation is applied correctly

## Automated Testing

To run the automated test suite:

```bash
php tests/ScenariosApiTest.php
```

Or run all tests:

```bash
php run_all_tests.php
```

## Common Issues

### Issue: "Scenario not found"
**Cause:** The scenario ID doesn't exist in the database
**Solution:** Run an optimization first to create scenarios, or verify the ID is correct

### Issue: "Database connection error"
**Cause:** Database is not accessible or credentials are incorrect
**Solution:** Check `config/database.php` and verify database is running

### Issue: "Empty placements array"
**Cause:** Scenario was created but placements weren't stored
**Solution:** Check the optimization process and ensure placements are being saved

## Requirements Validation

This implementation validates **Requirement 11.3**:
- ✓ GET /api/scenarios/{id} - Retrieves complete scenario details
- ✓ GET /api/scenarios/{id}/diagram - Retrieves diagram data for rendering
- ✓ Proper error handling for non-existent scenarios
- ✓ JSON response format with consistent structure
- ✓ Includes all necessary data for visualization

## Next Steps

After verifying these endpoints work correctly:

1. Implement frontend visualization component to consume diagram data
2. Add export endpoints (PDF, PNG, CSV)
3. Implement scenario comparison functionality
4. Add caching for frequently accessed scenarios
