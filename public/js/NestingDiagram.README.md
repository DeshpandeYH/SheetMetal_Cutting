# NestingDiagram Class Documentation

## Overview

The `NestingDiagram` class is an HTML5 Canvas-based visualization component for rendering sheet metal cutting layouts. It provides an interactive, zoomable, and pannable diagram that displays:

- Sheet boundaries with dimensions
- Placed pieces with accurate positions and dimensions
- Color-coding for different piece types
- Dimension annotations on each piece
- Kerf spacing visualization (gaps between pieces)
- Remnant areas (unused material)
- Interactive legend showing piece types and counts
- Zoom and pan functionality for detailed inspection

## Requirements Validation

This implementation validates the following requirements:

- **8.1**: Renders nesting diagrams using HTML5 Canvas technology
- **8.2**: Draws each sheet as a rectangle with accurate dimensions
- **8.3**: Draws each cut piece as a rectangle positioned within the sheet
- **8.4**: Annotates each cut piece with its dimensions
- **8.5**: Uses distinct colors for different cut piece types
- **8.6**: Visualizes kerf spacing as gaps between pieces (red dashed lines)
- **8.7**: Clearly indicates leftover remnant areas (semi-transparent gray)
- **8.8**: Maintains accurate scale and proportions
- **8.9**: Allows users to zoom and pan on rendered diagrams

## Constructor

```javascript
new NestingDiagram(canvasId, diagramData)
```

### Parameters

- **canvasId** (string): The ID of the HTML canvas element to render into
- **diagramData** (object): The diagram data structure containing:
  - `sheet` (object): Sheet dimensions and properties
    - `width` (number): Sheet width
    - `length` (number): Sheet length
    - `unit` (string): Unit of measurement (e.g., 'mm', 'in')
  - `kerf` (number): Kerf width for spacing visualization
  - `placements` (array): Array of placed piece objects
    - `pieceId` (number): Unique piece identifier
    - `pieceCode` (string): Human-readable piece code
    - `x` (number): X position on sheet
    - `y` (number): Y position on sheet
    - `width` (number): Piece width
    - `height` (number): Piece height
    - `isRotated` (boolean): Whether piece is rotated 90°
  - `remnants` (array): Array of remnant area objects
    - `x` (number): X position
    - `y` (number): Y position
    - `width` (number): Remnant width
    - `height` (number): Remnant height
    - `area` (number): Remnant area

### Example

```javascript
const diagramData = {
    sheet: {
        width: 2400,
        length: 1200,
        unit: 'mm'
    },
    kerf: 3,
    placements: [
        {
            pieceId: 1,
            pieceCode: 'A1',
            x: 0,
            y: 0,
            width: 600,
            height: 400,
            isRotated: false
        }
    ],
    remnants: [
        {
            x: 603,
            y: 0,
            width: 1797,
            height: 1200,
            area: 2156400
        }
    ]
};

const diagram = new NestingDiagram('myCanvas', diagramData);
```

## Public Methods

### render()

Renders the complete diagram including sheet, placements, remnants, and legend.

```javascript
diagram.render();
```

### reset()

Resets zoom and pan to initial state, recalculates optimal scale.

```javascript
diagram.reset();
```

### updateData(newData)

Updates the diagram with new data and re-renders.

```javascript
const newData = { /* new diagram data */ };
diagram.updateData(newData);
```

### getPieceColor(pieceId)

Returns the color assigned to a specific piece ID.

```javascript
const color = diagram.getPieceColor(1); // Returns '#4CAF50'
```

## Interactive Features

### Zoom

- **Mouse Wheel Up**: Zoom in (up to 5x)
- **Mouse Wheel Down**: Zoom out (down to 0.1x)

### Pan

- **Click and Drag**: Pan the diagram in any direction
- **Cursor Changes**: 
  - `grab` when hovering
  - `grabbing` when dragging

## Visual Elements

### Sheet Boundary

- Light gray background (#f5f5f5)
- Black border (2px solid)
- Dimension labels on top and left sides

### Placed Pieces

- Filled with unique colors from the color palette
- Dark border (#333, 1px solid)
- Dimension text centered in the piece
- Piece code displayed below dimensions
- Rotation indicator "(R)" for rotated pieces

### Kerf Spacing

- Red dashed lines (#ff0000, 3px dash pattern)
- Visualizes the cutting gap around each piece

### Remnant Areas

- Semi-transparent gray fill (rgba(200, 200, 200, 0.4))
- Dashed border (#999, 5px dash pattern)
- "Remnant" label with dimensions (if space allows)

### Legend

- Positioned in top-right corner
- White background with transparency
- Shows each piece type with:
  - Color box
  - Piece code
  - Count of pieces

## Color Palette

The class uses a predefined palette of 10 distinct colors:

1. #4CAF50 (Green)
2. #2196F3 (Blue)
3. #FF9800 (Orange)
4. #E91E63 (Pink)
5. #9C27B0 (Purple)
6. #00BCD4 (Cyan)
7. #FFEB3B (Yellow)
8. #795548 (Brown)
9. #607D8B (Blue Grey)
10. #F44336 (Red)

Colors are assigned cyclically based on piece ID modulo 10.

## Automatic Scaling

The diagram automatically calculates an optimal scale to fit the sheet within the canvas while maintaining:

- Accurate proportions
- 50px padding on all sides
- Maximum scale of 1 (no enlargement beyond actual size)

## Canvas Setup

The canvas automatically sizes to match its container element, or defaults to 800x600 if no container is found.

## Error Handling

The constructor throws an error if:
- The specified canvas element is not found
- The canvas ID is invalid

## Browser Compatibility

Requires:
- HTML5 Canvas support
- ES6+ JavaScript features (arrow functions, const/let, template literals)
- Modern event handling (addEventListener)

## Performance Considerations

- Efficient rendering using canvas transformations
- Minimal redraws (only on zoom, pan, or data update)
- Optimized for diagrams with up to 100 pieces
- Legend dynamically adjusts to number of piece types

## Integration Example

```html
<!DOCTYPE html>
<html>
<head>
    <style>
        .canvas-container {
            width: 100%;
            height: 600px;
            border: 1px solid #ddd;
        }
        canvas {
            width: 100%;
            height: 100%;
        }
    </style>
</head>
<body>
    <div class="canvas-container">
        <canvas id="nestingCanvas"></canvas>
    </div>
    
    <button onclick="diagram.reset()">Reset View</button>
    
    <script src="js/NestingDiagram.js"></script>
    <script>
        const data = { /* diagram data */ };
        const diagram = new NestingDiagram('nestingCanvas', data);
    </script>
</body>
</html>
```

## Testing

Unit tests are available in `tests/NestingDiagramTest.html`. Run the test file in a browser to verify:

- Constructor functionality
- Color palette assignment
- Scale calculation
- Pan and zoom state management
- Data update handling
- Rendering with various data configurations
- Error handling for invalid inputs

## Future Enhancements

Potential improvements for future versions:

- Export to PNG/SVG
- Piece selection and highlighting
- Measurement tools
- Grid overlay
- Print optimization
- Touch gesture support for mobile devices
- Keyboard shortcuts for zoom/pan
- Undo/redo for manual adjustments
