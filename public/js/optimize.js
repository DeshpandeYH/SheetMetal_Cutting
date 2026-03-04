/**
 * Optimization Page JavaScript
 * 
 * Supports two modes:
 * 1. Auto-Fill: System calculates optimal quantities automatically
 * 2. Manual: User specifies piece quantities
 */

let activeSheets = [];
let allPieces = [];
let allKerfs = [];
let selectedPieceIds = new Set(); // For auto-fill mode: which piece types to consider
let manualQuantities = {}; // For manual mode: { pieceId: quantity }
let currentMode = 'auto_fill'; // 'auto_fill' or 'manual'
let diagramCache = {};

// Load data on page load
document.addEventListener('DOMContentLoaded', () => {
    loadInitialData();
    setupEventListeners();
    setMode('auto_fill'); // Default to auto-fill
});

/**
 * Load initial data (sheets, pieces, kerfs)
 */
async function loadInitialData() {
    showLoading(true);
    try {
        // Load active sheets
        const sheetsResponse = await apiRequest('/sheets/active');
        activeSheets = sheetsResponse.data || [];
        populateSheetSelect();

        // Load all active pieces
        const piecesResponse = await apiRequest('/pieces/active');
        allPieces = piecesResponse.data || [];
        renderPiecesSelector();

        // Load all kerfs
        const kerfsResponse = await apiRequest('/kerfs');
        allKerfs = kerfsResponse.data || [];
        populateKerfSelect();

        validateForm();
    } catch (error) {
        showMessage('Failed to load data: ' + error.message, 'error');
    } finally {
        showLoading(false);
    }
}

/**
 * Setup event listeners
 */
function setupEventListeners() {
    document.getElementById('sheetSelect').addEventListener('change', validateForm);
    document.getElementById('kerfSelect').addEventListener('change', validateForm);
}

/**
 * Set optimization mode
 */
function setMode(mode) {
    currentMode = mode;
    
    // Update button states
    document.getElementById('autoFillMode').classList.toggle('active', mode === 'auto_fill');
    document.getElementById('manualMode').classList.toggle('active', mode === 'manual');
    
    // Show/hide relevant sections
    document.getElementById('autoFillInfo').classList.toggle('hidden', mode !== 'auto_fill');
    document.getElementById('pieceSelectionSection').classList.toggle('hidden', mode === 'manual');
    document.getElementById('manualQuantitySection').classList.toggle('hidden', mode !== 'manual');
    document.getElementById('totalQuantitySection').classList.toggle('hidden', mode !== 'manual');
    
    // Update button text
    const executeBtn = document.getElementById('executeBtn');
    executeBtn.textContent = mode === 'auto_fill' 
        ? '🚀 Calculate Optimal Layout' 
        : '🚀 Execute Optimization';
    
    // Render appropriate piece selector
    if (mode === 'manual') {
        renderManualPiecesSelector();
    }
    
    validateForm();
}

/**
 * Populate sheet selector
 */
function populateSheetSelect() {
    const select = document.getElementById('sheetSelect');
    select.innerHTML = '<option value="">-- Select a sheet --</option>';

    activeSheets.forEach(sheet => {
        const option = document.createElement('option');
        option.value = sheet.sheetId;
        option.textContent = `${sheet.materialType} - ${sheet.length}×${sheet.width}×${sheet.thickness} ${sheet.unit}`;
        select.appendChild(option);
    });
}

/**
 * Populate kerf selector
 */
function populateKerfSelect() {
    const select = document.getElementById('kerfSelect');
    select.innerHTML = '<option value="">-- Select a kerf --</option>';

    allKerfs.forEach(kerf => {
        const option = document.createElement('option');
        option.value = kerf.kerfId;
        option.textContent = `${kerf.materialType} - ${kerf.kerfWidth} ${kerf.unit}`;
        select.appendChild(option);
    });
}

/**
 * Render pieces selector for auto-fill mode (checkboxes only, no quantities)
 */
function renderPiecesSelector() {
    const container = document.getElementById('piecesContainer');
    const emptyState = document.getElementById('emptyPieces');

    if (allPieces.length === 0) {
        container.style.display = 'none';
        emptyState.style.display = 'block';
        return;
    }

    container.style.display = 'block';
    emptyState.style.display = 'none';

    container.innerHTML = allPieces.map(piece => `
        <div class="piece-item" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 5px;">
            <label class="piece-checkbox" style="display: flex; align-items: center; cursor: pointer;">
                <input type="checkbox" 
                       id="autopiece_${piece.pieceId}" 
                       value="${piece.pieceId}"
                       onchange="toggleAutoFillPiece(${piece.pieceId})"
                       style="margin-right: 10px;">
                <span class="piece-info">
                    <strong>${piece.pieceCode}</strong> - ${piece.length}×${piece.width} ${piece.unit}
                    ${piece.rotationAllowed ? '<span style="color: #28a745;">(Rotation ✓)</span>' : ''}
                </span>
            </label>
        </div>
    `).join('');
}

/**
 * Render pieces selector for manual mode (with quantity inputs)
 */
function renderManualPiecesSelector() {
    const container = document.getElementById('manualPiecesContainer');

    if (allPieces.length === 0) {
        container.innerHTML = '<p>No cut pieces available.</p>';
        return;
    }

    container.innerHTML = allPieces.map(piece => `
        <div class="piece-item" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
            <label class="piece-checkbox" style="display: flex; align-items: center; cursor: pointer; flex: 1;">
                <input type="checkbox" 
                       id="manualpiece_${piece.pieceId}" 
                       value="${piece.pieceId}"
                       onchange="toggleManualPiece(${piece.pieceId})"
                       style="margin-right: 10px;">
                <span class="piece-info">
                    <strong>${piece.pieceCode}</strong> - ${piece.length}×${piece.width} ${piece.unit}
                </span>
            </label>
            <div id="manual_qty_${piece.pieceId}" style="display: none;">
                <label style="margin-right: 5px;">Qty:</label>
                <input type="number" 
                       id="quantity_${piece.pieceId}" 
                       min="1" 
                       value="1"
                       style="width: 60px; padding: 5px;"
                       onchange="updateManualQuantity(${piece.pieceId})"
                       oninput="updateManualQuantity(${piece.pieceId})">
            </div>
        </div>
    `).join('');
}

/**
 * Toggle piece selection for auto-fill mode
 */
function toggleAutoFillPiece(pieceId) {
    const checkbox = document.getElementById(`autopiece_${pieceId}`);
    if (checkbox.checked) {
        selectedPieceIds.add(pieceId);
    } else {
        selectedPieceIds.delete(pieceId);
    }
    validateForm();
}

/**
 * Toggle piece selection for manual mode
 */
function toggleManualPiece(pieceId) {
    const checkbox = document.getElementById(`manualpiece_${pieceId}`);
    const qtyContainer = document.getElementById(`manual_qty_${pieceId}`);
    const qtyInput = document.getElementById(`quantity_${pieceId}`);

    if (checkbox.checked) {
        qtyContainer.style.display = 'block';
        manualQuantities[pieceId] = parseInt(qtyInput.value) || 1;
    } else {
        qtyContainer.style.display = 'none';
        delete manualQuantities[pieceId];
    }

    updateTotalQuantity();
    validateForm();
}

/**
 * Update quantity for manual mode
 */
function updateManualQuantity(pieceId) {
    const qtyInput = document.getElementById(`quantity_${pieceId}`);
    const quantity = parseInt(qtyInput.value) || 1;
    
    if (quantity < 1) {
        qtyInput.value = 1;
        manualQuantities[pieceId] = 1;
    } else {
        manualQuantities[pieceId] = quantity;
    }

    updateTotalQuantity();
}

/**
 * Update total quantity display (manual mode only)
 */
function updateTotalQuantity() {
    const total = Object.values(manualQuantities).reduce((sum, qty) => sum + qty, 0);
    document.getElementById('totalQuantity').textContent = total;
}

/**
 * Validate form and enable/disable execute button
 */
function validateForm() {
    const sheetId = document.getElementById('sheetSelect').value;
    const kerfId = document.getElementById('kerfSelect').value;
    
    let isValid = sheetId && kerfId;
    
    if (currentMode === 'manual') {
        // Manual mode requires at least one piece with quantity
        isValid = isValid && Object.keys(manualQuantities).length > 0;
    }
    // Auto-fill mode: no piece selection required (uses all active pieces by default)
    
    document.getElementById('executeBtn').disabled = !isValid;
    return isValid;
}

/**
 * Execute optimization
 */
async function executeOptimization() {
    if (!validateForm()) {
        showMessage('Please select a sheet and kerf', 'error');
        return;
    }

    const sheetId = parseInt(document.getElementById('sheetSelect').value);
    const kerfId = parseInt(document.getElementById('kerfSelect').value);

    let requestData;
    
    if (currentMode === 'auto_fill') {
        requestData = {
            sheetId: sheetId,
            kerfId: kerfId,
            mode: 'auto_fill'
        };
        
        // Add selected piece IDs if any were specifically selected
        if (selectedPieceIds.size > 0) {
            requestData.pieceIds = Array.from(selectedPieceIds);
        }
    } else {
        // Manual mode
        const pieces = Object.entries(manualQuantities).map(([pieceId, quantity]) => ({
            pieceId: parseInt(pieceId),
            quantity: quantity
        }));
        
        requestData = {
            sheetId: sheetId,
            pieces: pieces,
            kerfId: kerfId,
            mode: 'minimize_wastage'
        };
    }

    showLoading(true);
    try {
        const response = await apiRequest('/optimize', 'POST', requestData);
        
        // Store results
        sessionStorage.setItem('optimizationResults', JSON.stringify(response.data));
        
        showMessage('Optimization completed successfully!', 'success');
        displayResults(response.data);
    } catch (error) {
        showDetailedError(error);
    } finally {
        showLoading(false);
    }
}

/**
 * Display optimization results with scenario cards
 */
function displayResults(data) {
    const resultsSection = document.getElementById('resultsSection');
    const resultsContainer = document.getElementById('resultsContainer');
    const resultsInfo = document.getElementById('resultsInfo');

    if (!data || !data.scenarios || data.scenarios.length === 0) {
        resultsContainer.innerHTML = '<p class="empty-state">No scenarios could be generated. Try different parameters.</p>';
        resultsSection.style.display = 'block';
        return;
    }

    resultsInfo.textContent = `Generated ${data.scenarios.length} optimization scenario${data.scenarios.length > 1 ? 's' : ''}. Scenarios are ranked by wastage (lower is better).`;

    resultsContainer.innerHTML = data.scenarios.map((scenario, index) => `
        <div class="scenario-card ${scenario.rank === 1 ? 'rank-1' : ''}">
            <div class="scenario-header">
                <h3>${scenario.strategy}</h3>
                <span class="scenario-rank">${scenario.rank === 1 ? '🏆 Best' : '#' + scenario.rank}</span>
            </div>
            
            <div class="scenario-metrics">
                <div class="metric">
                    <div class="metric-value">${scenario.wastagePercentage}%</div>
                    <div class="metric-label">Wastage</div>
                </div>
                <div class="metric">
                    <div class="metric-value">${scenario.yieldPercentage}%</div>
                    <div class="metric-label">Yield</div>
                </div>
                <div class="metric">
                    <div class="metric-value">${scenario.totalPieces}</div>
                    <div class="metric-label">Total Pieces</div>
                </div>
                <div class="metric">
                    <div class="metric-value">${scenario.sheetsUsed}</div>
                    <div class="metric-label">Sheets Used</div>
                </div>
            </div>
            
            ${scenario.pieceBreakdown && scenario.pieceBreakdown.length > 0 ? `
                <div class="piece-breakdown">
                    <h4>Piece Breakdown:</h4>
                    <div class="piece-list">
                        ${scenario.pieceBreakdown.map(p => `
                            <span class="piece-tag">${p.pieceCode}: ${p.quantity} pcs (${p.dimensions})</span>
                        `).join('')}
                    </div>
                </div>
            ` : ''}
            
            <div class="diagram-container">
                <canvas id="diagram_${index}" width="600" height="400"></canvas>
            </div>
        </div>
    `).join('');

    resultsSection.style.display = 'block';
    
    // Render diagrams
    data.scenarios.forEach((scenario, index) => {
        setTimeout(() => {
            try {
                const diagramData = JSON.parse(scenario.diagramData);
                new NestingDiagram(`diagram_${index}`, diagramData);
            } catch (e) {
                console.error('Error rendering diagram:', e);
            }
        }, 100 * index);
    });

    resultsSection.scrollIntoView({ behavior: 'smooth' });
}

/**
 * Reset form
 */
function resetForm() {
    document.getElementById('sheetSelect').value = '';
    document.getElementById('kerfSelect').value = '';
    
    // Reset auto-fill selections
    selectedPieceIds.clear();
    allPieces.forEach(piece => {
        const checkbox = document.getElementById(`autopiece_${piece.pieceId}`);
        if (checkbox) checkbox.checked = false;
    });
    
    // Reset manual selections
    manualQuantities = {};
    allPieces.forEach(piece => {
        const checkbox = document.getElementById(`manualpiece_${piece.pieceId}`);
        if (checkbox) checkbox.checked = false;
        const qtyContainer = document.getElementById(`manual_qty_${piece.pieceId}`);
        if (qtyContainer) qtyContainer.style.display = 'none';
    });
    
    updateTotalQuantity();
    validateForm();
    document.getElementById('resultsSection').style.display = 'none';
}

/**
 * Show loading state
 */
function showLoading(show) {
    const loading = document.getElementById('loading');
    if (loading) {
        loading.style.display = show ? 'flex' : 'none';
    }
}

/**
 * Show message
 */
function showMessage(text, type = 'info') {
    const messageDiv = document.getElementById('message');
    if (messageDiv) {
        messageDiv.textContent = text;
        messageDiv.className = `message ${type}`;
        messageDiv.style.display = 'block';
        
        if (type !== 'error') {
            setTimeout(() => {
                messageDiv.style.display = 'none';
            }, 5000);
        }
    }
}

/**
 * Show detailed error
 */
function showDetailedError(error) {
    let message = 'An error occurred';
    
    if (error.message) {
        message = error.message;
    }
    
    if (error.suggestions && Array.isArray(error.suggestions)) {
        message += '\n\nSuggestions:\n• ' + error.suggestions.join('\n• ');
    }
    
    showMessage(message, 'error');
}
