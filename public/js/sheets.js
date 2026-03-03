/**
 * Sheets Management JavaScript
 */

let sheets = [];

// Load sheets on page load
document.addEventListener('DOMContentLoaded', () => {
    loadSheets();
});

/**
 * Load all sheets from API
 */
async function loadSheets() {
    showLoading(true);
    try {
        const response = await apiRequest('/sheets');
        sheets = response.data || [];
        renderSheets();
    } catch (error) {
        showDetailedError(error);
    } finally {
        showLoading(false);
    }
}

/**
 * Render sheets table
 */
function renderSheets() {
    const tbody = document.getElementById('sheetsTableBody');
    const emptyState = document.getElementById('emptyState');
    const table = document.getElementById('sheetsTable');

    if (sheets.length === 0) {
        table.style.display = 'none';
        emptyState.style.display = 'block';
        return;
    }

    table.style.display = 'table';
    emptyState.style.display = 'none';

    tbody.innerHTML = sheets.map(sheet => `
        <tr>
            <td>${sheet.sheetId}</td>
            <td>${sheet.materialType}</td>
            <td>${sheet.thickness}</td>
            <td>${sheet.length}</td>
            <td>${sheet.width}</td>
            <td>${sheet.unit}</td>
            <td>
                <span class="status-badge ${sheet.activeStatus ? 'status-active' : 'status-inactive'}">
                    ${sheet.activeStatus ? 'Active' : 'Inactive'}
                </span>
            </td>
            <td class="actions">
                <button class="btn btn-primary" onclick="openEditModal(${sheet.sheetId})">Edit</button>
                <button class="btn btn-danger" onclick="deleteSheet(${sheet.sheetId})">Delete</button>
            </td>
        </tr>
    `).join('');
}

/**
 * Open create modal
 */
function openCreateModal() {
    document.getElementById('modalTitle').textContent = 'Add New Sheet';
    document.getElementById('sheetForm').reset();
    document.getElementById('sheetId').value = '';
    clearAllErrors();
    document.getElementById('sheetModal').classList.add('active');
}

/**
 * Open edit modal
 */
function openEditModal(id) {
    const sheet = sheets.find(s => s.sheetId === id);
    if (!sheet) return;

    document.getElementById('modalTitle').textContent = 'Edit Sheet';
    document.getElementById('sheetId').value = sheet.sheetId;
    document.getElementById('materialType').value = sheet.materialType;
    document.getElementById('thickness').value = sheet.thickness;
    document.getElementById('length').value = sheet.length;
    document.getElementById('width').value = sheet.width;
    document.getElementById('unit').value = sheet.unit;
    document.getElementById('activeStatus').value = sheet.activeStatus ? '1' : '0';
    
    clearAllErrors();
    document.getElementById('sheetModal').classList.add('active');
}

/**
 * Close modal
 */
function closeModal() {
    document.getElementById('sheetModal').classList.remove('active');
    document.getElementById('sheetForm').reset();
    clearAllErrors();
}

/**
 * Validate form
 */
function validateForm() {
    clearAllErrors();
    let isValid = true;

    const materialType = document.getElementById('materialType').value;
    const thickness = document.getElementById('thickness').value;
    const length = document.getElementById('length').value;
    const width = document.getElementById('width').value;

    if (!isRequired(materialType)) {
        showFieldError('materialType', 'Material type is required');
        isValid = false;
    }

    if (!isRequired(thickness)) {
        showFieldError('thickness', 'Thickness is required');
        isValid = false;
    } else if (!isPositiveNumber(thickness)) {
        showFieldError('thickness', 'Thickness must be a positive number');
        isValid = false;
    }

    if (!isRequired(length)) {
        showFieldError('length', 'Length is required');
        isValid = false;
    } else if (!isPositiveNumber(length)) {
        showFieldError('length', 'Length must be a positive number');
        isValid = false;
    }

    if (!isRequired(width)) {
        showFieldError('width', 'Width is required');
        isValid = false;
    } else if (!isPositiveNumber(width)) {
        showFieldError('width', 'Width must be a positive number');
        isValid = false;
    }

    return isValid;
}

/**
 * Save sheet (create or update)
 */
async function saveSheet(event) {
    event.preventDefault();

    if (!validateForm()) {
        return;
    }

    const sheetId = document.getElementById('sheetId').value;
    const data = {
        materialType: document.getElementById('materialType').value,
        thickness: parseFloat(document.getElementById('thickness').value),
        length: parseFloat(document.getElementById('length').value),
        width: parseFloat(document.getElementById('width').value),
        unit: document.getElementById('unit').value,
        activeStatus: parseInt(document.getElementById('activeStatus').value)
    };

    showLoading(true);
    try {
        if (sheetId) {
            // Update existing sheet
            await apiRequest(`/sheets/${sheetId}`, 'PUT', data);
            showMessage('Sheet updated successfully');
        } else {
            // Create new sheet
            await apiRequest('/sheets', 'POST', data);
            showMessage('Sheet created successfully');
        }
        
        closeModal();
        await loadSheets();
    } catch (error) {
        showDetailedError(error);
    } finally {
        showLoading(false);
    }
}

/**
 * Delete sheet
 */
async function deleteSheet(id) {
    if (!confirmAction('Are you sure you want to delete this sheet?')) {
        return;
    }

    showLoading(true);
    try {
        await apiRequest(`/sheets/${id}`, 'DELETE');
        showMessage('Sheet deleted successfully');
        await loadSheets();
    } catch (error) {
        showDetailedError(error);
    } finally {
        showLoading(false);
    }
}
