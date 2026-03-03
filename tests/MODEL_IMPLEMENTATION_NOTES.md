# Model Implementation Notes

## Task 2.1: Create Sheet, CutPiece, and Kerf model classes in PHP

### Implementation Summary

All three model classes have been successfully implemented with the following features:

#### Sheet Model (`api/models/Sheet.php`)
- **Properties**: sheetId, materialType, thickness, length, width, unit, activeStatus, createdDate, modifiedDate
- **Validation**: 
  - Required fields: materialType, thickness, length, width
  - Positive numeric validation for thickness, length, width (must be > 0)
- **CRUD Methods**:
  - `create()` - Insert new sheet with parameterized query
  - `read($id)` - Fetch sheet by ID
  - `update()` - Update existing sheet
  - `delete($id)` - Delete sheet by ID
  - `getAll()` - Retrieve all sheets
  - `getActive()` - Retrieve only active sheets (ActiveStatus = 1)
- **Security**: All queries use parameterized statements via PDO

#### CutPiece Model (`api/models/CutPiece.php`)
- **Properties**: pieceId, pieceCode, length, width, rotationAllowed, unit, activeStatus, createdDate, modifiedDate
- **Validation**:
  - Required fields: pieceCode, length, width
  - Positive numeric validation for length, width (must be > 0)
- **CRUD Methods**:
  - `create()` - Insert new cut piece with parameterized query
  - `read($id)` - Fetch cut piece by ID
  - `update()` - Update existing cut piece
  - `delete($id)` - Delete cut piece by ID
  - `getAll()` - Retrieve all cut pieces
  - `getActive()` - Retrieve only active cut pieces
- **Security**: All queries use parameterized statements via PDO

#### Kerf Model (`api/models/Kerf.php`)
- **Properties**: kerfId, materialType, kerfWidth, unit, createdDate, modifiedDate
- **Validation**:
  - Required fields: materialType, kerfWidth
  - Positive numeric validation for kerfWidth (must be > 0)
- **CRUD Methods**:
  - `create()` - Insert new kerf with parameterized query
  - `read($id)` - Fetch kerf by ID
  - `update()` - Update existing kerf
  - `delete($id)` - Delete kerf by ID
  - `getAll()` - Retrieve all kerfs
- **Security**: All queries use parameterized statements via PDO

### Requirements Validation

✅ **Requirement 1.2**: Sheet validation for positive Length and Width
✅ **Requirement 1.3**: Sheet validation for positive Thickness
✅ **Requirement 1.5**: Sheet CRUD operations (create, read, update, delete)
✅ **Requirement 2.2**: CutPiece validation for positive Length and Width
✅ **Requirement 2.3**: CutPiece rotation specification support
✅ **Requirement 2.4**: CutPiece CRUD operations
✅ **Requirement 3.2**: Kerf validation for positive KerfWidth
✅ **Requirement 3.3**: Kerf unit specification support
✅ **Requirement 3.4**: Kerf CRUD operations

### Key Features

1. **Validation Methods**: Each model has a `validate()` method that returns an array of validation errors
2. **Error Handling**: All methods throw exceptions with descriptive messages on failure
3. **Parameterized Queries**: All SQL queries use PDO parameterized statements to prevent SQL injection
4. **Database Abstraction**: Models use the Database utility class for all database operations
5. **Flexible Construction**: Models accept an optional Database instance for dependency injection (useful for testing)
6. **Default Values**: Sensible defaults for unit ('mm') and activeStatus (1)

### Testing

A comprehensive test suite (`tests/ModelTest.php`) has been created that tests:

- **Validation**: Missing fields, negative dimensions, zero values, valid data
- **CRUD Operations**: Create, read, update, delete for all three models
- **Data Integrity**: Round-trip persistence (create → read → verify)
- **Active Filtering**: Sheet.getActive() correctly filters inactive sheets
- **Error Handling**: Proper exception throwing on validation failures

### Test Execution

To run the tests (requires PHP 7.4+ and configured database):

```bash
php tests/ModelTest.php
```

Expected output: All tests should pass with detailed output for each test case.

### Notes

- The models follow the Active Record pattern with instance methods for CRUD operations
- All timestamp fields (CreatedDate, ModifiedDate) use SQL Server's GETDATE() function
- The models are designed to work with the existing Database utility class
- Error messages include JSON-encoded validation errors for easy parsing
- The implementation is ready for integration with API controllers

### Next Steps

1. Run the test suite once PHP environment is available
2. Integrate models with API controllers (Task 3.1)
3. Implement property-based tests (Tasks 2.2, 2.3, 2.4)
