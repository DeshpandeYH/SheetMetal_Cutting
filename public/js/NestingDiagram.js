/**
 * NestingDiagram Class
 * 
 * HTML5 Canvas-based visualization component for rendering sheet metal cutting layouts.
 * Provides interactive, zoomable, and pannable diagram display.
 */
class NestingDiagram {
    /**
     * Color palette for different piece types
     */
    static COLORS = [
        '#4CAF50', // Green
        '#2196F3', // Blue
        '#FF9800', // Orange
        '#9C27B0', // Purple
        '#00BCD4', // Cyan
        '#E91E63', // Pink
        '#CDDC39', // Lime
        '#FF5722', // Deep Orange
        '#3F51B5', // Indigo
        '#009688', // Teal
        '#FFC107', // Amber
        '#795548', // Brown
    ];

    /**
     * Constructor
     * 
     * @param {string} canvasId - The ID of the HTML canvas element
     * @param {object} diagramData - The diagram data structure
     */
    constructor(canvasId, diagramData) {
        this.canvas = document.getElementById(canvasId);
        if (!this.canvas) {
            console.error(`Canvas element with id '${canvasId}' not found`);
            return;
        }
        
        this.ctx = this.canvas.getContext('2d');
        this.data = diagramData;
        
        // Zoom and pan state
        this.scale = 1;
        this.offsetX = 0;
        this.offsetY = 0;
        this.isDragging = false;
        this.lastMouseX = 0;
        this.lastMouseY = 0;
        
        // Color mapping for piece IDs
        this.pieceColors = new Map();
        this.colorIndex = 0;
        
        // Padding around the sheet
        this.padding = 40;
        
        // Initialize
        this.setupEventListeners();
        this.calculateScale();
        this.render();
    }

    /**
     * Setup mouse event listeners for zoom and pan
     */
    setupEventListeners() {
        // Mouse wheel zoom
        this.canvas.addEventListener('wheel', (e) => {
            e.preventDefault();
            const zoomFactor = e.deltaY > 0 ? 0.9 : 1.1;
            const newScale = this.scale * zoomFactor;
            
            // Limit zoom range
            if (newScale >= 0.1 && newScale <= 5) {
                this.scale = newScale;
                this.render();
            }
        });

        // Pan functionality
        this.canvas.addEventListener('mousedown', (e) => {
            this.isDragging = true;
            this.lastMouseX = e.clientX;
            this.lastMouseY = e.clientY;
            this.canvas.style.cursor = 'grabbing';
        });

        this.canvas.addEventListener('mousemove', (e) => {
            if (this.isDragging) {
                const dx = e.clientX - this.lastMouseX;
                const dy = e.clientY - this.lastMouseY;
                this.offsetX += dx;
                this.offsetY += dy;
                this.lastMouseX = e.clientX;
                this.lastMouseY = e.clientY;
                this.render();
            }
        });

        this.canvas.addEventListener('mouseup', () => {
            this.isDragging = false;
            this.canvas.style.cursor = 'grab';
        });

        this.canvas.addEventListener('mouseleave', () => {
            this.isDragging = false;
            this.canvas.style.cursor = 'default';
        });

        this.canvas.addEventListener('mouseenter', () => {
            if (!this.isDragging) {
                this.canvas.style.cursor = 'grab';
            }
        });
    }

    /**
     * Calculate optimal scale to fit sheet in canvas
     */
    calculateScale() {
        if (!this.data || !this.data.sheet) return;
        
        const sheet = this.data.sheet;
        // Sheet width is the horizontal axis (x), length is the vertical axis (y)
        this.sheetWidth = parseFloat(sheet.width);
        this.sheetHeight = parseFloat(sheet.length);
        
        const availableWidth = this.canvas.width - (this.padding * 2);
        const availableHeight = this.canvas.height - (this.padding * 2);
        
        // Calculate scale to fit
        const scaleX = availableWidth / this.sheetWidth;
        const scaleY = availableHeight / this.sheetHeight;
        
        this.baseScale = Math.min(scaleX, scaleY);
        this.scale = 1; // User zoom multiplier
        
        // Center the sheet
        this.offsetX = (this.canvas.width - this.sheetWidth * this.baseScale) / 2;
        this.offsetY = (this.canvas.height - this.sheetHeight * this.baseScale) / 2;
    }

    /**
     * Get color for a piece ID
     * 
     * @param {number|string} pieceId - The piece ID
     * @returns {string} Color hex code
     */
    getPieceColor(pieceId) {
        const id = String(pieceId);
        if (!this.pieceColors.has(id)) {
            this.pieceColors.set(id, NestingDiagram.COLORS[this.colorIndex % NestingDiagram.COLORS.length]);
            this.colorIndex++;
        }
        return this.pieceColors.get(id);
    }

    /**
     * Transform coordinates from sheet space to canvas space
     * 
     * @param {number} x - X coordinate in sheet space
     * @param {number} y - Y coordinate in sheet space
     * @returns {object} Transformed coordinates
     */
    transform(x, y) {
        return {
            x: this.offsetX + x * this.baseScale * this.scale,
            y: this.offsetY + y * this.baseScale * this.scale
        };
    }

    /**
     * Transform dimension from sheet space to canvas space
     * 
     * @param {number} dimension - Dimension in sheet units
     * @returns {number} Dimension in canvas pixels
     */
    transformDimension(dimension) {
        return dimension * this.baseScale * this.scale;
    }

    /**
     * Render the complete diagram
     */
    render() {
        if (!this.data || !this.data.sheet) {
            console.error('No diagram data available');
            return;
        }

        // Clear canvas
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
        
        // Draw background
        this.ctx.fillStyle = '#e8e8e8';
        this.ctx.fillRect(0, 0, this.canvas.width, this.canvas.height);

        // Draw sheet
        this.drawSheet();
        
        // Draw placements
        this.drawPlacements();
        
        // Draw remnants (if available)
        if (this.data.remnants && this.data.remnants.length > 0) {
            this.drawRemnants();
        }
        
        // Draw legend
        this.drawLegend();
    }

    /**
     * Draw the sheet boundary
     */
    drawSheet() {
        const sheet = this.data.sheet;
        
        const pos = this.transform(0, 0);
        const w = this.transformDimension(this.sheetWidth);
        const h = this.transformDimension(this.sheetHeight);
        
        // Sheet background
        this.ctx.fillStyle = '#f5f5f5';
        this.ctx.fillRect(pos.x, pos.y, w, h);
        
        // Sheet border
        this.ctx.strokeStyle = '#333';
        this.ctx.lineWidth = 2;
        this.ctx.strokeRect(pos.x, pos.y, w, h);
        
        // Dimension labels
        this.ctx.fillStyle = '#333';
        this.ctx.font = '11px Arial';
        this.ctx.textAlign = 'center';
        
        // Width label (top)
        this.ctx.fillText(`${this.sheetWidth} ${sheet.unit || 'mm'}`, pos.x + w / 2, pos.y - 8);
        
        // Height label (left, rotated)
        this.ctx.save();
        this.ctx.translate(pos.x - 8, pos.y + h / 2);
        this.ctx.rotate(-Math.PI / 2);
        this.ctx.fillText(`${this.sheetHeight} ${sheet.unit || 'mm'}`, 0, 0);
        this.ctx.restore();
    }

    /**
     * Draw all piece placements
     */
    drawPlacements() {
        if (!this.data.placements || this.data.placements.length === 0) {
            return;
        }

        this.data.placements.forEach((placement, index) => {
            const x = parseFloat(placement.x);
            const y = parseFloat(placement.y);
            const pieceWidth = parseFloat(placement.width);
            const pieceHeight = parseFloat(placement.height);
            
            // Get color for this piece
            const color = this.getPieceColor(placement.pieceId);
            
            // Transform to canvas coordinates
            const pos = this.transform(x, y);
            const w = this.transformDimension(pieceWidth);
            const h = this.transformDimension(pieceHeight);
            
            // Draw piece fill
            this.ctx.fillStyle = color;
            this.ctx.globalAlpha = 0.7;
            this.ctx.fillRect(pos.x, pos.y, w, h);
            this.ctx.globalAlpha = 1.0;
            
            // Draw piece border
            this.ctx.strokeStyle = this.darkenColor(color, 30);
            this.ctx.lineWidth = 1;
            this.ctx.strokeRect(pos.x, pos.y, w, h);
            
            // Draw dimension label if piece is large enough
            if (w > 40 && h > 25) {
                this.ctx.fillStyle = '#000';
                this.ctx.font = 'bold 10px Arial';
                this.ctx.textAlign = 'center';
                this.ctx.textBaseline = 'middle';
                
                // Format dimensions
                const dimText = `${pieceWidth.toFixed(0)}×${pieceHeight.toFixed(0)}`;
                this.ctx.fillText(dimText, pos.x + w / 2, pos.y + h / 2);
            }
        });
    }

    /**
     * Draw remnant areas
     */
    drawRemnants() {
        this.data.remnants.forEach(remnant => {
            const pos = this.transform(remnant.x, remnant.y);
            const w = this.transformDimension(remnant.width);
            const h = this.transformDimension(remnant.height);
            
            // Semi-transparent gray fill
            this.ctx.fillStyle = 'rgba(128, 128, 128, 0.3)';
            this.ctx.fillRect(pos.x, pos.y, w, h);
            
            // Hatched pattern
            this.ctx.strokeStyle = 'rgba(128, 128, 128, 0.5)';
            this.ctx.lineWidth = 1;
            this.ctx.setLineDash([4, 4]);
            this.ctx.strokeRect(pos.x, pos.y, w, h);
            this.ctx.setLineDash([]);
        });
    }

    /**
     * Draw legend showing piece types and colors
     */
    drawLegend() {
        if (this.pieceColors.size === 0) return;
        
        // Count pieces by type
        const pieceCounts = new Map();
        if (this.data.placements) {
            this.data.placements.forEach(p => {
                const id = String(p.pieceId);
                pieceCounts.set(id, (pieceCounts.get(id) || 0) + 1);
            });
        }
        
        const legendX = 10;
        let legendY = this.canvas.height - (this.pieceColors.size * 18) - 10;
        
        this.ctx.font = '11px Arial';
        this.ctx.textAlign = 'left';
        this.ctx.textBaseline = 'middle';
        
        this.pieceColors.forEach((color, pieceId) => {
            const count = pieceCounts.get(pieceId) || 0;
            
            // Color box
            this.ctx.fillStyle = color;
            this.ctx.fillRect(legendX, legendY, 14, 14);
            this.ctx.strokeStyle = '#333';
            this.ctx.lineWidth = 1;
            this.ctx.strokeRect(legendX, legendY, 14, 14);
            
            // Label
            this.ctx.fillStyle = '#333';
            this.ctx.fillText(`Piece ${pieceId}: ${count} pcs`, legendX + 20, legendY + 7);
            
            legendY += 18;
        });
    }

    /**
     * Darken a hex color by a percentage
     * 
     * @param {string} color - Hex color code
     * @param {number} percent - Percentage to darken
     * @returns {string} Darkened color
     */
    darkenColor(color, percent) {
        const num = parseInt(color.replace('#', ''), 16);
        const amt = Math.round(2.55 * percent);
        const R = Math.max((num >> 16) - amt, 0);
        const G = Math.max((num >> 8 & 0x00FF) - amt, 0);
        const B = Math.max((num & 0x0000FF) - amt, 0);
        return '#' + (0x1000000 + R * 0x10000 + G * 0x100 + B).toString(16).slice(1);
    }

    /**
     * Reset zoom and pan to initial state
     */
    reset() {
        this.colorIndex = 0;
        this.pieceColors.clear();
        this.calculateScale();
        this.render();
    }

    /**
     * Update diagram with new data
     * 
     * @param {object} newData - New diagram data
     */
    updateData(newData) {
        this.data = newData;
        this.colorIndex = 0;
        this.pieceColors.clear();
        this.calculateScale();
        this.render();
    }
}
