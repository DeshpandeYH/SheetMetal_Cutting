# Sheet Metal Cutting Optimization API

RESTful API for managing master data (sheets, cut pieces, and kerfs) in the Sheet Metal Cutting Optimization System.

## Base URL

```
http://localhost/api
```

## Response Format

All API responses follow a consistent JSON structure:

### Success Response
```json
{
  "success": true,
  "data": { /* response data */ },
  "message": "Operation completed successfully"
}
```

### Error Response
```json
{
  "success": false,
  "error": {
    "code": "ERROR_CODE",
    "message": "User-friendly error message",
    "details": { /* specific error details */ }
  }
}
```

## HTTP Status Codes

- `200 OK` - Successful GET, PUT requests
- `201 Created` - Successful POST requests
- `204 No Content` - Successful DELETE requests
- `400 Bad Request` - Validation errors
- `404 Not Found` - Resource not found
- `500 Internal Server Error` - Server-side errors

## Endpoints

### Sheets API

#### Get All Sheets
```
GET /api/sheets
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "SheetID": 1,
      "MaterialType": "Steel",
      "Thickness": 2.5,
      "Length": 3000,
      "Width": 1500,
      "Unit": "mm",
      "ActiveStatus": 1,
      "CreatedDate": "2024-01-01 10:00:00",
      "ModifiedDate": "2024-01-01 10:00:00"
    }
  ],
  "message": "Sheets retrieved successfully"
}
```

#### Get Active Sheets Only
```
GET /api/sheets/active
```

#### Get Sheet by ID
```
GET /api/sheets/{id}
```

#### Create New Sheet
```
POST /api/sheets
Content-Type: application/json

{
  "materialType": "Steel",
  "thickness": 2.5,
  "length": 3000,
  "width": 1500,
  "unit": "mm",
  "activeStatus": 1
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "data": {
    "sheetId": 1
  },
  "message": "Sheet created successfully"
}
```

#### Update Sheet
```
PUT /api/sheets/{id}
Content-Type: application/json

{
  "materialType": "Aluminum",
  "thickness": 3.0,
  "length": 3000,
  "width": 1500,
  "unit": "mm",
  "activeStatus": 1
}
```

#### Delete Sheet
```
DELETE /api/sheets/{id}
```

**Response (204 No Content)**

---

### Cut Pieces API

#### Get All Pieces
```
GET /api/pieces
```

#### Get Piece by ID
```
GET /api/pieces/{id}
```

#### Create New Piece
```
POST /api/pieces
Content-Type: application/json

{
  "pieceCode": "P001",
  "length": 500,
  "width": 300,
  "rotationAllowed": 1,
  "unit": "mm",
  "activeStatus": 1
}
```

#### Update Piece
```
PUT /api/pieces/{id}
Content-Type: application/json

{
  "pieceCode": "P001-UPDATED",
  "length": 550,
  "width": 300,
  "rotationAllowed": 1,
  "unit": "mm",
  "activeStatus": 1
}
```

#### Delete Piece
```
DELETE /api/pieces/{id}
```

---

### Kerfs API

#### Get All Kerfs
```
GET /api/kerfs
```

#### Get Kerf by ID
```
GET /api/kerfs/{id}
```

#### Create New Kerf
```
POST /api/kerfs
Content-Type: application/json

{
  "materialType": "Steel",
  "kerfWidth": 3.5,
  "unit": "mm"
}
```

#### Update Kerf
```
PUT /api/kerfs/{id}
Content-Type: application/json

{
  "materialType": "Steel",
  "kerfWidth": 4.0,
  "unit": "mm"
}
```

#### Delete Kerf
```
DELETE /api/kerfs/{id}
```

---

### Scenarios API

#### Get Scenario Details
```
GET /api/scenarios/{id}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "scenarioId": 1,
    "runId": 123,
    "scenarioRank": 1,
    "sheetsUsed": 2,
    "totalPieces": 15,
    "wastagePercentage": 12.5,
    "yieldPercentage": 87.5,
    "placements": [
      {
        "placementId": 1,
        "pieceId": 1,
        "pieceCode": "P001",
        "sheetIndex": 0,
        "positionX": 0,
        "positionY": 0,
        "isRotated": false,
        "dimensions": {
          "length": 500,
          "width": 300,
          "unit": "mm"
        }
      }
    ],
    "runDetails": {
      "runId": 123,
      "optimizationMode": "minimize_wastage",
      "executionDate": "2024-01-15 10:30:00",
      "sheet": {
        "sheetId": 1,
        "materialType": "Steel",
        "length": 3000,
        "width": 1500,
        "unit": "mm"
      },
      "kerf": {
        "kerfId": 1,
        "kerfWidth": 3.5,
        "unit": "mm"
      }
    }
  },
  "message": "Scenario retrieved successfully"
}
```

#### Get Scenario Diagram Data
```
GET /api/scenarios/{id}/diagram
```

**Response (200 OK):**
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
    "remnants": [
      {
        "x": 500,
        "y": 0,
        "width": 1000,
        "height": 300,
        "area": 300000
      }
    ],
    "metrics": {
      "sheetsUsed": 2,
      "totalPieces": 15,
      "wastagePercentage": 12.5,
      "yieldPercentage": 87.5
    }
  },
  "message": "Diagram data retrieved successfully"
}
```

---

## Validation Rules

### Sheets
- `materialType` - Required, non-empty string
- `thickness` - Required, positive numeric value
- `length` - Required, positive numeric value
- `width` - Required, positive numeric value
- `unit` - Optional, defaults to "mm"
- `activeStatus` - Optional, defaults to 1 (active)

### Cut Pieces
- `pieceCode` - Required, non-empty string
- `length` - Required, positive numeric value
- `width` - Required, positive numeric value
- `rotationAllowed` - Optional, defaults to 1 (allowed)
- `unit` - Optional, defaults to "mm"
- `activeStatus` - Optional, defaults to 1 (active)

### Kerfs
- `materialType` - Required, non-empty string
- `kerfWidth` - Required, positive numeric value
- `unit` - Optional, defaults to "mm"

## Error Codes

- `VALIDATION_ERROR` - Input validation failed
- `NOT_FOUND` - Resource not found
- `SERVER_ERROR` - Internal server error
- `MISSING_ID` - Required ID parameter missing
- `METHOD_NOT_ALLOWED` - HTTP method not supported
- `CONSTRAINT_VIOLATION` - Foreign key constraint violation
- `INVALID_ENDPOINT` - Invalid API endpoint
- `RESOURCE_NOT_FOUND` - API resource not found

## Testing with cURL

### Create a Sheet
```bash
curl -X POST http://localhost/api/sheets \
  -H "Content-Type: application/json" \
  -d '{
    "materialType": "Steel",
    "thickness": 2.5,
    "length": 3000,
    "width": 1500
  }'
```

### Get All Sheets
```bash
curl http://localhost/api/sheets
```

### Get Active Sheets
```bash
curl http://localhost/api/sheets/active
```

### Update a Sheet
```bash
curl -X PUT http://localhost/api/sheets/1 \
  -H "Content-Type: application/json" \
  -d '{
    "materialType": "Aluminum",
    "thickness": 3.0,
    "length": 3000,
    "width": 1500
  }'
```

### Delete a Sheet
```bash
curl -X DELETE http://localhost/api/sheets/1
```

### Get Scenario Details
```bash
curl http://localhost/api/scenarios/1
```

### Get Scenario Diagram Data
```bash
curl http://localhost/api/scenarios/1/diagram
```
