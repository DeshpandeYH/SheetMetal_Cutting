/**
 * Optimization Results Page JavaScript
 * 
 * Displays optimization results with:
 * - List of scenarios in ranked order
 * - Detailed metrics for each scenario
 * - Ability to view individual diagrams (lazy loaded)
 * - Side-by-side scenario comparison
 * 
 * Implements lazy loading for diagrams to improve performance.
 * 
 * Requirements: 9.1, 9.2, 9.3, 9.4, 9.5, 9.6, 9.7, 9.8, 14.1
 */

let scenarios = [];
let currentDiagram = null;
let comparisonDiagram1 = null;
let comparisonDiagram2 = null;
let diagramCache = {}; // Cache for loaded diagram data

// Load results on page load
document.addEventListener('DOMContentLoaded', () => {
    loadResults();
});

/**
 * Load optimization results from session storage or API
 */
async function loadResults() {
    showLoading(true);
    
    try {
        // Check if we have results in session storage (from recent optimization)
        const sessionResults = sessionStorage.getItem('optimizationResults');
        
        if (sessionResults) {
            const data = JSON.parse(sessionResults);
            scenarios = data.scenarios || [];
            displayResults();
        } else {
            // No results available
            showNoResults();
        }
    } catch (error) {
        console.error('Error loading results:', error);
        showMessage('Failed to load results: ' + error.message, 'error');
        showNoResults();
    } finally {
        showLoading(false);
    }
}

/**
 * Display results
 */
function displayResults() {
    if (!scenarios || scenarios.length === 0) {
        showNoResults();
        return;
    }

    document.getElementById('resultsContainer').style.display = 'block';
    document.getElementById('noResults').style.display = 'none';
    
    // Populate comparison selectors
    populateComparisonSelectors();
    
    // Render scenarios list
    renderScenariosList();
}

/**
 * Show no results message
 */
function showNoResults() {
    document.getElementById('resultsContainer').style.display = 'none';
    document.getElementById('noResults').style.display = 'block';
}

/**
 * Populate comparison scenario selectors
 */
function populateComparisonSelectors() {
    const select1 = document.getElementById('compareScenario1');
    const select2 = document.getElementById('compareScenario2');
    
    // Clear existing options except first
    select1.innerHTML = '<option value="">-- Select --</option>';
    select2.innerHTML = '<option value="">-- Select --</option>';
    
    scenarios.forEach((scenario, index) => {
        const option1 = document.createElement('option');
        option1.value = index;
        option1.textContent = `Scenario ${index + 1} (Rank ${scenario.rank})`;
        select1.appendChild(option1);
        
        const option2 = document.createElement('option');
        option2.value = index;
        option2.textContent = `Scenario ${index + 1} (Rank ${scenario.rank})`;
        select2.appendChild(option2);
    });
}

/**
 * Render scenarios list in ranked order
 */
function renderScenariosList() {
    const grid = document.getElementById('scenariosGrid');
    
    // Sort scenarios by rank
    const sortedScenarios = [...scenarios].sort((a, b) => a.rank - b.rank);
    
    grid.innerHTML = sortedScenarios.map((scenario, index) => {
        return createScenarioCard(scenario, index);
    }).join('');
}

/**
 * Create scenario card HTML
 */
function createScenarioCard(scenario, index) {
    // Calculate remnant info if available
    let remnantInfo = '';
    if (scenario.remnants && scenario.remnants.length > 0) {
        const totalRemnantArea = scenario.remnants.reduce((sum, r) => sum + (r.area || r.width * r.height), 0);
        remnantInfo = `
            <div class="metric">
                <span class="metric-label">Remnant Area:</span>
                <span class="metric-value">${totalRemnantArea.toFixed(2)} sq units</span>
            </div>
        `;
    }
    
    return `
        <div class="scenario-card" data-scenario-index="${index}">
            <div class="scenario-header">
                <h3>Scenario ${index + 1}</h3>
                <span class="rank-badge">Rank ${scenario.rank}</span>
            </div>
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
                    <span class="metric-value wastage">${scenario.wastagePercentage.toFixed(2)}%</span>
                </div>
                <div class="metric">
                    <span class="metric-label">Yield:</span>
                    <span class="metric-value yield">${scenario.yieldPercentage.toFixed(2)}%</span>
                </div>
                ${remnantInfo}
            </div>
            <div class="scenario-actions">
                <button class="btn btn-primary" onclick="viewScenarioDetails(${scenario.scenarioId}, ${index})">
                    View Diagram
                </button>
            </div>
        </div>
    `;
}

/**
 * Toggle comparison mode
 */
function toggleComparisonMode() {
    const enabled = document.getElementById('enableComparison').checked;
    const options = document.getElementById('comparisonOptions');
    const comparisonView = document.getElementById('comparisonView');
    const scenariosList = document.getElementById('scenariosList');
    
    if (enabled) {
        options.style.display = 'flex';
        scenariosList.style.display = 'none';
    } else {
        options.style.display = 'none';
        comparisonView.style.display = 'none';
        scenariosList.style.display = 'block';
        
        // Clear selections
        document.getElementById('compareScenario1').value = '';
        document.getElementById('compareScenario2').value = '';
    }
}

/**
 * Update comparison view
 * Implements lazy loading for comparison diagrams
 */
async function updateComparison() {
    const index1 = document.getElementById('compareScenario1').value;
    const index2 = document.getElementById('compareScenario2').value;
    
    if (index1 === '' || index2 === '') {
        document.getElementById('comparisonView').style.display = 'none';
        return;
    }
    
    if (index1 === index2) {
        showMessage('Please select two different scenarios to compare', 'error');
        return;
    }
    
    const scenario1 = scenarios[parseInt(index1)];
    const scenario2 = scenarios[parseInt(index2)];
    
    showLoading(true);
    
    try {
        // Load diagram data with caching (lazy loading)
        const loadDiagramData = async (scenarioId) => {
            if (diagramCache[scenarioId]) {
                return diagramCache[scenarioId];
            }
            const response = await apiRequest(`/scenarios/${scenarioId}/diagram`);
            diagramCache[scenarioId] = response.data;
            return response.data;
        };
        
        // Load both diagrams
        const [data1, data2] = await Promise.all([
            loadDiagramData(scenario1.scenarioId),
            loadDiagramData(scenario2.scenarioId)
        ]);
        
        // Display comparison
        displayComparison(scenario1, scenario2, data1, data2, index1, index2);
        
    } catch (error) {
        showMessage('Failed to load comparison data: ' + error.message, 'error');
    } finally {
        showLoading(false);
    }
}

/**
 * Display side-by-side comparison
 */
function displayComparison(scenario1, scenario2, diagramData1, diagramData2, index1, index2) {
    const comparisonView = document.getElementById('comparisonView');
    const card1 = document.getElementById('compareCard1');
    const card2 = document.getElementById('compareCard2');
    
    // Create comparison cards
    card1.innerHTML = createComparisonCard(scenario1, parseInt(index1) + 1);
    card2.innerHTML = createComparisonCard(scenario2, parseInt(index2) + 1);
    
    // Show comparison view
    comparisonView.style.display = 'block';
    
    // Render diagrams
    setTimeout(() => {
        try {
            comparisonDiagram1 = new NestingDiagram('compareDiagram1', diagramData1);
            comparisonDiagram2 = new NestingDiagram('compareDiagram2', diagramData2);
        } catch (error) {
            console.error('Error rendering comparison diagrams:', error);
            showMessage('Failed to render diagrams: ' + error.message, 'error');
        }
    }, 100);
    
    // Scroll to comparison view
    comparisonView.scrollIntoView({ behavior: 'smooth' });
}

/**
 * Create comparison card HTML
 */
function createComparisonCard(scenario, scenarioNumber) {
    let remnantInfo = '';
    if (scenario.remnants && scenario.remnants.length > 0) {
        const totalRemnantArea = scenario.remnants.reduce((sum, r) => sum + (r.area || r.width * r.height), 0);
        remnantInfo = `
            <div class="metric">
                <span class="metric-label">Remnant Area:</span>
                <span class="metric-value">${totalRemnantArea.toFixed(2)} sq units</span>
            </div>
            <div class="metric">
                <span class="metric-label">Remnant Count:</span>
                <span class="metric-value">${scenario.remnants.length}</span>
            </div>
        `;
    }
    
    return `
        <div class="scenario-header">
            <h3>Scenario ${scenarioNumber}</h3>
            <span class="rank-badge">Rank ${scenario.rank}</span>
        </div>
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
                <span class="metric-value wastage">${scenario.wastagePercentage.toFixed(2)}%</span>
            </div>
            <div class="metric">
                <span class="metric-label">Yield:</span>
                <span class="metric-value yield">${scenario.yieldPercentage.toFixed(2)}%</span>
            </div>
            ${remnantInfo}
        </div>
    `;
}

/**
 * View scenario details with diagram in modal
 * Implements lazy loading - diagram data is only fetched when user requests it
 */
async function viewScenarioDetails(scenarioId, index) {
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
        
        const scenario = scenarios[index];
        
        // Show modal
        const modal = document.getElementById('diagramModal');
        const title = document.getElementById('diagramTitle');
        title.textContent = `Scenario ${index + 1} - Nesting Diagram (Rank ${scenario.rank})`;
        
        // Display scenario details
        displayScenarioDetails(scenario, diagramData);
        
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
 * Display scenario details in modal
 */
function displayScenarioDetails(scenario, diagramData) {
    const detailsContainer = document.getElementById('scenarioDetails');
    
    let remnantDetails = '';
    if (diagramData.remnants && diagramData.remnants.length > 0) {
        const totalRemnantArea = diagramData.remnants.reduce((sum, r) => sum + (r.area || r.width * r.height), 0);
        remnantDetails = `
            <div class="detail-row">
                <span class="detail-label">Remnant Count:</span>
                <span class="detail-value">${diagramData.remnants.length}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Total Remnant Area:</span>
                <span class="detail-value">${totalRemnantArea.toFixed(2)} sq units</span>
            </div>
        `;
    }
    
    detailsContainer.innerHTML = `
        <div class="scenario-details-grid">
            <div class="detail-row">
                <span class="detail-label">Rank:</span>
                <span class="detail-value">${scenario.rank}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Sheets Used:</span>
                <span class="detail-value">${scenario.sheetsUsed}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Total Pieces:</span>
                <span class="detail-value">${scenario.totalPieces}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Wastage:</span>
                <span class="detail-value wastage">${scenario.wastagePercentage.toFixed(2)}%</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Yield:</span>
                <span class="detail-value yield">${scenario.yieldPercentage.toFixed(2)}%</span>
            </div>
            ${remnantDetails}
        </div>
        <div id="exportButtonsContainer"></div>
    `;
    
    // Add export buttons
    const exportContainer = document.getElementById('exportButtonsContainer');
    const canvas = document.getElementById('scenarioDiagramCanvas');
    ExportModule.addExportButtons(exportContainer, scenario.scenarioId, canvas);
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
