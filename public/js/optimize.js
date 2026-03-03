/**
 * Optimization Page JavaScript
 * 
 * Implements lazy loading for scenario diagrams to improve performance.
 */

let activeSheets = [];
let allPieces = [];
let allKerfs = [];
let selectedPieces = {}; // { pieceId: quantity }
let diagramCache = {}; // Cache for loaded diagram data

// Load data on page load
document.addEventListener('DOMContentLoaded', () => {
    loadInitialData();
    setupEventListeners();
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

        // Load all pieces
        const piecesResponse = await apiRequest('/pieces');
        allPieces = piecesResponse.data || [];
        renderPiecesSelector();

        // Load all kerfs
        const kerfsResponse = await apiRequest('/kerfs');
        allKerfs = kerfsResponse.data || [];
        populateKerfSelect();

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
    // Listen for changes to validate form
    document.getElementById('sheetSelect').addEventListener('change', validateForm);
    document.getElementById('kerfSelect').addEventListener('change', validateForm);
    
    // Listen for optimization mode changes
    document.querySelectorAll('input[name="optimizationMode"]').forEach(radio => {
        radio.addEventListener('change', validateForm);
    });
}

/**
 * Populate sheet selector
 */
function populateSheetSelect() {
    const select = document.getElementById('sheetSelect');
    const defaultOption = select.querySelector('option[value=""]');
    
    select.innerHTML = '';
    select.appendChild(defaultOption);

    activeSheets.forEach(sheet => {
        const option = document.createElement('option');
        option.value = sheet.sheetId;
        option.textContent = `${sheet.materialType} - ${sheet.length}x${sheet.width}x${sheet.thickness} ${sheet.unit}`;
        select.appendChild(option);
    });
}

/**
 * Populate kerf selector
 */
function populateKerfSelect() {
    const select = document.getElementById('kerfSelect');
    const defaultOption = select.querySelector('option[value=""]');
    
    select.innerHTML = '';
    select.appendChild(defaultOption);

    allKerfs.forEach(kerf => {
        const option = document.createElement('option');
        option.value = kerf.kerfId;
        option.textContent = `${kerf.materialType} - ${kerf.kerfWidth} ${kerf.unit}`;
        select.appendChild(option);
    });
}

/**
 * Render pieces selector with quantity inputs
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
        <div class="piece-item">
            <label class="piece-checkbox">
                <input type="checkbox" 
                       id="piece_${piece.pieceId}" 
                       value="${piece.pieceId}"
                       onchange="togglePiece(${piece.pieceId})">
                <span class="piece-info">
                    ${piece.pieceCode} - ${piece.length}x${piece.width} ${piece.unit}
                    ${piece.rotationAllowed ? '(Rotation allowed)' : ''}
                </span>
            </label>
            <div class="quantity-input" id="quantity_container_${piece.pieceId}" style="display: none;">
                <label for="quantity_${piece.pieceId}">Quantity:</label>
                <input type="number" 
                       id="quantity_${piece.pieceId}" 
                       min="1" 
                       value="1"
                       onchange="updateQuantity(${piece.pieceId})"
                       oninput="updateQuantity(${piece.pieceId})">
            </div>
        </div>
    `).join('');
}

/**
 * Toggle piece selection
 */
function togglePiece(pieceId) {
    const checkbox = document.getElementById(`piece_${pieceId}`);
    const quantityContainer = document.getElementById(`quantity_container_${pieceId}`);
    const quantityInput = document.getElementById(`quantity_${pieceId}`);

    if (checkbox.checked) {
        quantityContainer.style.display = 'flex';
        selectedPieces[pieceId] = parseInt(quantityInput.value) || 1;
    } else {
        quantityContainer.style.display = 'none';
        delete selectedPieces[pieceId];
    }

    updateTotalQuantity();
    validateForm();
}

/**
 * Update quantity for a piece
 */
function updateQuantity(pieceId) {
    const quantityInput = document.getElementById(`quantity_${pieceId}`);
    const quantity = parseInt(quantityInput.value) || 0;

    if (quantity > 0) {
        selectedPieces[pieceId] = quantity;
    } else {
        quantityInput.value = 1;
        selectedPieces[pieceId] = 1;
    }

    updateTotalQuantity();
}

/**
 * Update total quantity display
 */
function updateTotalQuantity() {
    const total = Object.values(selectedPieces).reduce((sum, qty) => sum + qty, 0);
    const totalDisplay = document.getElementById('totalQuantity');
    totalDisplay.textContent = total;
    
    // Warn if approaching or exceeding limit
    const MAX_PIECES = 100;
    if (total > MAX_PIECES) {
        totalDisplay.style.color = '#d32f2f';
        totalDisplay.title = `Exceeds maximum limit of ${MAX_PIECES} pieces`;
        showMessage(`Warning: Total piece count (${total}) exceeds the maximum limit of ${MAX_PIECES}. Please reduce quantities.`, 'error');
    } else if (total > MAX_PIECES * 0.9) {
        totalDisplay.style.color = '#f57c00';
        totalDisplay.title = `Approaching maximum limit of ${MAX_PIECES} pieces`;
    } else {
        totalDisplay.style.color = '';
        totalDisplay.title = '';
    }
}

/**
 * Validate form and enable/disable execute button
 */
function validateForm() {
    const sheetId = document.getElementById('sheetSelect').value;
    const kerfId = document.getElementById('kerfSelect').value;
    const mode = document.querySelector('input[name="optimizationMode"]:checked')?.value;
    const hasPieces = Object.keys(selectedPieces).length > 0;

    const isValid = sheetId && kerfId && mode && hasPieces;
    
    document.getElementById('executeBtn').disabled = !isValid;
    
    return isValid;
}

/**
 * Execute optimization
 */
async function executeOptimization() {
    if (!validateForm()) {
        showMessage('Please complete all required fields', 'error');
        return;
    }

    const sheetId = parseInt(document.getElementById('sheetSelect').value);
    const kerfId = parseInt(document.getElementById('kerfSelect').value);
    const mode = document.querySelector('input[name="optimizationMode"]:checked').value;

    // Build pieces array
    const pieces = Object.entries(selectedPieces).map(([pieceId, quantity]) => ({
        pieceId: parseInt(pieceId),
        quantity: quantity
    }));

    const requestData = {
        sheetId: sheetId,
        pieces: pieces,
        kerfId: kerfId,
        mode: mode
    };

    showLoading(true);
    try {
        const response = await apiRequest('/optimize', 'POST', requestData);
        
        // Store results in session storage for results page
        sessionStorage.setItem('optimizationResults', JSON.stringify(response.data));
        
        showMessage('Optimization completed successfully');
        displayResults(response.data);
    } catch (error) {
        // Use detailed error display
        showDetailedError(error);
    } finally {
        showLoading(false);
    }
}

/**
 * Display optimization results
 */
function displayResults(data) {
    const resultsSection = document.getElementById('resultsSection');
    const resultsContainer = document.getElementById('resultsContainer');

    if (!data || !data.scenarios || data.scenarios.length === 0) {
        resultsContainer.innerHTML = '<p>No scenarios generated</p>';
        resultsSection.style.display = 'block';
        return;
    }

    resultsContainer.innerHTML = `
        <div class="results-header">
            <p>Optimization completed successfully! ${data.scenarios.length} scenarios generated.</p>
            <a href="results.html" class="btn btn-success">View Full Results & Comparison</a>
        </div>
        <div class="scenarios-list">
            ${data.scenarios.map((scenario, index) => `
                <div class="scenario-card">
                    <h3>Scenario ${index + 1} (Rank ${scenario.rank})</h3>
                    <div class="scenario-metrics">
                        <div class="metric">
                            <span class="metric-label">Sheets Used:</span>
                            <span class="metric-value">${scenario.sheetsUsed}</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">Total Pieces:</span>
                            <span class="metric-value">${scenario.totalPieces}</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">Wastage:</span>
                            <span class="metric-value">${scenario.wastagePercentage}%</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">Yield:</span>
                            <span class="metric-value">${scenario.yieldPercentage}%</span>
                        </div>
                    </div>
                    <button class="btn btn-primary" onclick="viewScenarioDetails(${scenario.scenarioId})">
                        View Diagram
                    </button>
                </div>
            `).join('')}
        </div>
        <div id="diagramModal" class="modal" style="display: none;">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="diagramTitle">Scenario Diagram</h2>
                    <button class="modal-close" onclick="closeDiagramModal()">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="diagram-controls">
                        <button class="btn btn-secondary" onclick="resetDiagramView()">Reset View</button>
                        <span class="diagram-hint">Use mouse wheel to zoom, click and drag to pan</span>
                    </div>
                    <div class="canvas-container" style="height: 600px; border: 1px solid #ddd; margin-top: 10px;">
                        <canvas id="scenarioDiagramCanvas"></canvas>
                    </div>
                </div>
            </div>
        </div>
    `;

    resultsSection.style.display = 'block';
    resultsSection.scrollIntoView({ behavior: 'smooth' });
}

let currentDiagram = null;

/**
 * View scenario details with diagram
 * Implements lazy loading - diagram data is only fetched when user requests it
 */
async function viewScenarioDetails(scenarioId) {
    showLoading(true);
    try {
        // Check cache first
        let diagramData;
        if (diagramCache[scenarioId]) {
            diagramData = diagramCache[scenarioId];
        } else {
            // Fetch diagram data (lazy loading)
            const response = await apiRequest(`/scenarios/${scenarioId}/diagram`);
            diagramData = response.data;
            
            // Store in cache
            diagramCache[scenarioId] = diagramData;
        }
        
        // Show modal
        const modal = document.getElementById('diagramModal');
        const title = document.getElementById('diagramTitle');
        title.textContent = `Scenario ${scenarioId} - Nesting Diagram`;
        modal.style.display = 'flex';
        
        // Initialize diagram
        setTimeout(() => {
            try {
                currentDiagram = new NestingDiagram('scenarioDiagramCanvas', diagramData);
            } catch (error) {
                console.error('Error creating diagram:', error);
                showMessage('Failed to render diagram: ' + error.message, 'error');
            }
        }, 100);
        
    } catch (error) {
        showMessage('Failed to load scenario diagram: ' + error.message, 'error');
    } finally {
        showLoading(false);
    }
}

/**
 * Close diagram modal
 */
function closeDiagramModal() {
    const modal = document.getElementById('diagramModal');
    modal.style.display = 'none';
    currentDiagram = null;
}

/**
 * Reset diagram view
 */
function resetDiagramView() {
    if (currentDiagram) {
        currentDiagram.reset();
    }
}

/**
 * Reset form
 */
function resetForm() {
    document.getElementById('sheetSelect').value = '';
    document.getElementById('kerfSelect').value = '';
    document.querySelector('input[name="optimizationMode"][value="minimize_wastage"]').checked = true;
    
    // Uncheck all pieces
    allPieces.forEach(piece => {
        const checkbox = document.getElementById(`piece_${piece.pieceId}`);
        if (checkbox) {
            checkbox.checked = false;
        }
        const quantityContainer = document.getElementById(`quantity_container_${piece.pieceId}`);
        if (quantityContainer) {
            quantityContainer.style.display = 'none';
        }
    });

    selectedPieces = {};
    updateTotalQuantity();
    validateForm();

    // Hide results
    document.getElementById('resultsSection').style.display = 'none';
}
