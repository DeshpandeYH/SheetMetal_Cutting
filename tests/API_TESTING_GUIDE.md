# API Testing Guide

This guide provides instructions for testing the RESTful API endpoints for the Sheet Metal Cutting Optimization System.

## Prerequisites

1. PHP 7.4+ installed with PDO SQL Server extension
2. MS SQL Server running with the database schema set up
3. Web server (Apache/Nginx) configured to serve the API
4. Database connection configured in environment variables or config

## Running Basic Tests

### Test Controller Classes

```bash
php tests/ApiTest.php
```

This will verify:
- Response utility class has all required methods
- All controllers can be instantiated
- Basic class structure is correct

### Test Model Classes

```bash
php tests/ModelTest.php
```

This will verify:
- All model CRUD operations work correctly
- Validation is functioning properly
- Database operations are successful

## Testing API Endpoints

The API endpoints require a web server environment. Use the following methods to test:

### Method 1: Using cURL

#### Test Sheets API

**Create a Sheet:**
```bash
curl -X POST http://localhost/api/sheets \
  -H "Content-Type: application/json" \
  -d '{
    "materialType": "Steel",
    "thickness": 2.5,
    "length": 3000,
    "width": 1500,
    "unit": "mm",
    "activeStatus": 1
  }'
```

Expected Response (201 Created):
```json
{
  "success": true,
  "data": {
    "sheetId": 1
  },
  "message": "Sheet created successfully"
}
```

**Get All Sheets:**
```bash
curl http://localhost/api/sheets
```

Expected Response (200 OK):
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

**Get Active Sheets Only:**
```bash
curl http://localhost/api/sheets/active
```

**Get Sheet by ID:**
```bash
curl http://localhost/api/sheets/1
```

**Update a Sheet:**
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

Expected Response (200 OK):
```json
{
  "success": true,
  "data": {
    "sheetId": 1
  },
  "message": "Sheet updated successfully"
}
```

**Delete a Sheet:**
```bash
curl -X DELETE http://localhost/api/sheets/1
```

Expected Response (204 No Content)

#### Test Pieces API

**Create a Piece:**
```bash
curl -X POST http://localhost/api/pieces \
  -H "Content-Type: application/json" \
  -d '{
    "pieceCode": "P001",
    "length": 500,
    "width": 300,
    "rotationAllowed": 1,
    "unit": "mm",
    "activeStatus": 1
  }'
```

**Get All Pieces:**
```bash
curl http://localhost/api/pieces
```

**Get Piece by ID:**
```bash
curl http://localhost/api/pieces/1
```

**Update a Piece:**
```bash
curl -X PUT http://localhost/api/pieces/1 \
  -H "Content-Type: application/json" \
  -d '{
    "pieceCode": "P001-UPDATED",
    "length": 550,
    "width": 300
  }'
```

**Delete a Piece:**
```bash
curl -X DELETE http://localhost/api/pieces/1
```

#### Test Kerfs API

**Create a Kerf:**
```bash
curl -X POST http://localhost/api/kerfs \
  -H "Content-Type: application/json" \
  -d '{
    "materialType": "Steel",
    "kerfWidth": 3.5,
    "unit": "mm"
  }'
```

**Get All Kerfs:**
```bash
curl http://localhost/api/kerfs
```

**Get Kerf by ID:**
```bash
curl http://localhost/api/kerfs/1
```

**Update a Kerf:**
```bash
curl -X PUT http://localhost/api/kerfs/1 \
  -H "Content-Type: application/json" \
  -d '{
    "materialType": "Steel",
    "kerfWidth": 4.0
  }'
```

**Delete a Kerf:**
```bash
curl -X DELETE http://localhost/api/kerfs/1
```

### Method 2: Using Postman

1. Import the API endpoints into Postman
2. Set the base URL to `http://localhost/api`
3. Create requests for each endpoint
4. Set Content-Type header to `application/json` for POST/PUT requests
5. Add JSON body for POST/PUT requests

### Method 3: Using Browser (GET requests only)

Navigate to:
- `http://localhost/api/sheets` - Get all sheets
- `http://localhost/api/sheets/active` - Get active sheets
- `http://localhost/api/sheets/1` - Get sheet by ID
- `http://localhost/api/pieces` - Get all pieces
- `http://localhost/api/kerfs` - Get all kerfs

## Testing Validation

### Test Missing Required Fields

```bash
curl -X POST http://localhost/api/sheets \
  -H "Content-Type: application/json" \
  -d '{
    "materialType": "Steel"
  }'
```

Expected Response (400 Bad Request):
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Validation failed",
    "details": {
      "thickness": "Thickness is required",
      "length": "Length is required",
      "width": "Width is required"
    }
  }
}
```

### Test Negative Dimensions

```bash
curl -X POST http://localhost/api/sheets \
  -H "Content-Type: application/json" \
  -d '{
    "materialType": "Steel",
    "thickness": -1,
    "length": -100,
    "width": 0
  }'
```

Expected Response (400 Bad Request):
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Validation failed",
    "details": {
      "thickness": "Thickness must be a positive numeric value",
      "length": "Length must be a positive numeric value",
      "width": "Width must be a positive numeric value"
    }
  }
}
```

### Test Not Found

```bash
curl http://localhost/api/sheets/99999
```

Expected Response (404 Not Found):
```json
{
  "success": false,
  "error": {
    "code": "NOT_FOUND",
    "message": "Sheet not found",
    "details": []
  }
}
```

### Test Invalid JSON

```bash
curl -X POST http://localhost/api/sheets \
  -H "Content-Type: application/json" \
  -d 'invalid json'
```

Expected Response (400 Bad Request):
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Invalid JSON input",
    "details": []
  }
}
```

## Testing HTTP Status Codes

Verify the following status codes are returned correctly:

- **200 OK** - Successful GET, PUT requests
- **201 Created** - Successful POST requests
- **204 No Content** - Successful DELETE requests
- **400 Bad Request** - Validation errors, invalid input
- **404 Not Found** - Resource not found
- **500 Internal Server Error** - Server-side errors

## Testing Response Format Consistency

All responses should follow the consistent format:

**Success:**
```json
{
  "success": true,
  "data": { /* response data */ },
  "message": "Operation completed successfully"
}
```

**Error:**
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

## Testing Active Sheet Filtering

1. Create multiple sheets with different activeStatus values
2. Call GET /api/sheets/active
3. Verify only sheets with activeStatus = 1 are returned

```bash
# Create active sheet
curl -X POST http://localhost/api/sheets \
  -H "Content-Type: application/json" \
  -d '{"materialType": "Steel", "thickness": 2.5, "length": 3000, "width": 1500, "activeStatus": 1}'

# Create inactive sheet
curl -X POST http://localhost/api/sheets \
  -H "Content-Type: application/json" \
  -d '{"materialType": "Aluminum", "thickness": 3.0, "length": 2000, "width": 1000, "activeStatus": 0}'

# Get active sheets only
curl http://localhost/api/sheets/active
```

Verify the inactive sheet is not in the response.

## Testing Foreign Key Constraints

1. Create a sheet
2. Create an optimization run that references the sheet (when optimization API is implemented)
3. Try to delete the sheet
4. Verify you get a constraint violation error

Expected Response (400 Bad Request):
```json
{
  "success": false,
  "error": {
    "code": "CONSTRAINT_VIOLATION",
    "message": "Cannot delete this sheet because it is used in optimization runs. Delete the related runs first.",
    "details": []
  }
}
```

## Automated Testing Script

Create a bash script to run all tests:

```bash
#!/bin/bash

BASE_URL="http://localhost/api"

echo "Testing Sheets API..."
curl -X POST $BASE_URL/sheets -H "Content-Type: application/json" -d '{"materialType":"Steel","thickness":2.5,"length":3000,"width":1500}'
curl $BASE_URL/sheets
curl $BASE_URL/sheets/active

echo "Testing Pieces API..."
curl -X POST $BASE_URL/pieces -H "Content-Type: application/json" -d '{"pieceCode":"P001","length":500,"width":300}'
curl $BASE_URL/pieces

echo "Testing Kerfs API..."
curl -X POST $BASE_URL/kerfs -H "Content-Type: application/json" -d '{"materialType":"Steel","kerfWidth":3.5}'
curl $BASE_URL/kerfs

echo "All tests completed!"
```

## Troubleshooting

### Issue: 404 Not Found for all endpoints

**Solution:** Check that:
1. .htaccess file is in the api directory
2. mod_rewrite is enabled in Apache
3. AllowOverride is set to All in Apache config

### Issue: 500 Internal Server Error

**Solution:** Check:
1. PHP error logs for detailed error messages
2. Database connection is configured correctly
3. PDO SQL Server extension is installed
4. Database tables exist

### Issue: Empty response

**Solution:** Check:
1. Content-Type header is set to application/json
2. JSON input is valid
3. PHP error reporting is enabled

## Next Steps

After verifying all endpoints work correctly:

1. Implement integration tests for complete workflows
2. Add property-based tests for validation
3. Test concurrent requests
4. Test with large datasets
5. Perform load testing
