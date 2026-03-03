# Sheet Metal Cutting Optimization - Frontend

This directory contains the HTML/CSS/JavaScript frontend for the Sheet Metal Cutting Optimization System.

## Files Structure

```
public/
├── index.html          # Landing page with navigation
├── sheets.html         # Sheets management page
├── pieces.html         # Cut pieces management page
├── kerfs.html          # Kerfs management page
├── optimize.html       # Optimization interface (to be implemented)
├── css/
│   └── styles.css      # Shared styles
└── js/
    ├── api.js          # API utility functions
    ├── sheets.js       # Sheets page logic
    ├── pieces.js       # Pieces page logic
    └── kerfs.js        # Kerfs page logic
```

## Features Implemented

### Sheets Management (sheets.html)
- Display all sheets in a data table
- Create new sheets with validation
- Edit existing sheets
- Delete sheets with confirmation
- Client-side validation for positive dimensions
- Visual feedback (loading indicators, success/error messages)
- Active/Inactive status management

### Cut Pieces Management (pieces.html)
- Display all cut pieces in a data table
- Create new pieces with validation
- Edit existing pieces
- Delete pieces with confirmation
- Client-side validation for positive dimensions
- Rotation allowed configuration
- Active/Inactive status management

### Kerfs Management (kerfs.html)
- Display all kerfs in a data table
- Create new kerfs with validation
- Edit existing kerfs
- Delete kerfs with confirmation
- Client-side validation for positive kerf width

## Validation Rules

All forms implement client-side validation:
- **Required fields**: Material type, dimensions, piece code
- **Positive numbers**: All dimension fields (length, width, thickness, kerf width) must be > 0
- **Visual feedback**: Invalid fields are highlighted with error messages

## API Integration

All pages communicate with the backend API at `/api`:
- `GET /api/sheets` - List all sheets
- `POST /api/sheets` - Create sheet
- `PUT /api/sheets/{id}` - Update sheet
- `DELETE /api/sheets/{id}` - Delete sheet
- Similar endpoints for pieces and kerfs

## Usage

1. Start the PHP server (from project root):
   ```bash
   php -S localhost:8000 -t public
   ```

2. Open browser to `http://localhost:8000`

3. Navigate to different management pages using the top navigation

## Browser Compatibility

- Modern browsers (Chrome, Firefox, Safari, Edge)
- ES6+ JavaScript features used
- Fetch API for HTTP requests
- CSS Grid and Flexbox for layout

## Notes

- The `optimize.html` page is referenced but not yet implemented (Task 12.1)
- All API calls include error handling with user-friendly messages
- Loading indicators show during API operations
- Success/error messages auto-dismiss after 5 seconds
