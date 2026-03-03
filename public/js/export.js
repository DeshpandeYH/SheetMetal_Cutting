/**
 * Export Module
 * 
 * Handles export functionality for optimization scenarios.
 * Supports PDF, PNG, CSV, and DXF formats.
 */

const ExportModule = {
    /**
     * Export scenario to specified format
     * 
     * @param {number} scenarioId - Scenario ID to export
     * @param {string} format - Export format (pdf, png, csv, dxf)
     */
    exportScenario: async function(scenarioId, format) {
        try {
            // Validate format
            const validFormats = ['pdf', 'png', 'csv', 'dxf'];
            if (!validFormats.includes(format.toLowerCase())) {
                throw new Error(`Invalid format. Supported formats: ${validFormats.join(', ')}`);
            }
            
            // Show loading indicator
            this.showExportLoading(format);
            
            // Make API request
            const response = await fetch(`/api/scenarios/${scenarioId}/export/${format}`);
            
            if (!response.ok) {
                // Try to parse error message
                const contentType = response.headers.get('content-type');
                if (contentType && contentType.includes('application/json')) {
                    const errorData = await response.json();
                    throw new Error(errorData.error?.message || 'Export failed');
                } else {
                    throw new Error(`Export failed with status ${response.status}`);
                }
            }
            
            // Get filename from Content-Disposition header
            const contentDisposition = response.headers.get('Content-Disposition');
            let filename = `scenario_${scenarioId}.${format}`;
            
            if (contentDisposition) {
                const filenameMatch = contentDisposition.match(/filename="(.+)"/);
                if (filenameMatch) {
                    filename = filenameMatch[1];
                }
            }
            
            // Get file blob
            const blob = await response.blob();
            
            // Create download link
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            
            // Clean up
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
            
            // Hide loading indicator
            this.hideExportLoading();
            
            // Show success message
            this.showExportSuccess(format, filename);
            
        } catch (error) {
            console.error('Export error:', error);
            this.hideExportLoading();
            this.showExportError(error.message);
        }
    },
    
    /**
     * Export current canvas as PNG (client-side)
     * Alternative to server-side PNG export
     * 
     * @param {HTMLCanvasElement} canvas - Canvas element to export
     * @param {number} scenarioId - Scenario ID for filename
     */
    exportCanvasToPNG: function(canvas, scenarioId) {
        try {
            // Convert canvas to blob
            canvas.toBlob((blob) => {
                if (!blob) {
                    throw new Error('Failed to create image from canvas');
                }
                
                // Create download link
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, -5);
                a.href = url;
                a.download = `scenario_${scenarioId}_${timestamp}.png`;
                document.body.appendChild(a);
                a.click();
                
                // Clean up
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
                
                this.showExportSuccess('png', a.download);
            }, 'image/png');
            
        } catch (error) {
            console.error('Canvas export error:', error);
            this.showExportError(error.message);
        }
    },
    
    /**
     * Show export loading indicator
     * 
     * @param {string} format - Export format
     */
    showExportLoading: function(format) {
        // Remove any existing loading indicator
        this.hideExportLoading();
        
        // Create loading indicator
        const loading = document.createElement('div');
        loading.id = 'export-loading';
        loading.className = 'export-loading';
        loading.innerHTML = `
            <div class="export-loading-content">
                <div class="spinner"></div>
                <p>Exporting to ${format.toUpperCase()}...</p>
            </div>
        `;
        
        document.body.appendChild(loading);
    },
    
    /**
     * Hide export loading indicator
     */
    hideExportLoading: function() {
        const loading = document.getElementById('export-loading');
        if (loading) {
            loading.remove();
        }
    },
    
    /**
     * Show export success message
     * 
     * @param {string} format - Export format
     * @param {string} filename - Downloaded filename
     */
    showExportSuccess: function(format, filename) {
        this.showMessage(
            `Successfully exported to ${format.toUpperCase()}`,
            `File: ${filename}`,
            'success'
        );
    },
    
    /**
     * Show export error message
     * 
     * @param {string} message - Error message
     */
    showExportError: function(message) {
        this.showMessage(
            'Export Failed',
            message,
            'error'
        );
    },
    
    /**
     * Show message to user
     * 
     * @param {string} title - Message title
     * @param {string} message - Message content
     * @param {string} type - Message type (success, error, info)
     */
    showMessage: function(title, message, type = 'info') {
        // Remove any existing message
        const existingMessage = document.getElementById('export-message');
        if (existingMessage) {
            existingMessage.remove();
        }
        
        // Create message element
        const messageDiv = document.createElement('div');
        messageDiv.id = 'export-message';
        messageDiv.className = `export-message export-message-${type}`;
        messageDiv.innerHTML = `
            <div class="export-message-content">
                <h4>${title}</h4>
                <p>${message}</p>
                <button onclick="this.parentElement.parentElement.remove()">Close</button>
            </div>
        `;
        
        document.body.appendChild(messageDiv);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (messageDiv.parentElement) {
                messageDiv.remove();
            }
        }, 5000);
    },
    
    /**
     * Add export buttons to a container
     * 
     * @param {HTMLElement} container - Container element
     * @param {number} scenarioId - Scenario ID
     * @param {HTMLCanvasElement} canvas - Optional canvas for client-side PNG export
     */
    addExportButtons: function(container, scenarioId, canvas = null) {
        // Create export buttons container
        const exportDiv = document.createElement('div');
        exportDiv.className = 'export-buttons';
        exportDiv.innerHTML = `
            <h4>Export Options</h4>
            <div class="export-button-group">
                <button class="btn btn-export" data-format="pdf" title="Export as PDF with diagram and statistics">
                    <span class="icon">📄</span> PDF
                </button>
                <button class="btn btn-export" data-format="png" title="Export diagram as PNG image">
                    <span class="icon">🖼️</span> PNG
                </button>
                <button class="btn btn-export" data-format="csv" title="Export data as CSV spreadsheet">
                    <span class="icon">📊</span> CSV
                </button>
                <button class="btn btn-export" data-format="dxf" title="Export cutting paths as DXF for CAD/CAM">
                    <span class="icon">📐</span> DXF
                </button>
            </div>
        `;
        
        container.appendChild(exportDiv);
        
        // Add click handlers
        const buttons = exportDiv.querySelectorAll('.btn-export');
        buttons.forEach(button => {
            button.addEventListener('click', () => {
                const format = button.getAttribute('data-format');
                
                // Use client-side PNG export if canvas is provided and format is PNG
                if (format === 'png' && canvas) {
                    this.exportCanvasToPNG(canvas, scenarioId);
                } else {
                    this.exportScenario(scenarioId, format);
                }
            });
        });
    }
};

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ExportModule;
}
