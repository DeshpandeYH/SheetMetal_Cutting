/**
 * Kerfs Management JavaScript
 */

let kerfs = [];

// Load kerfs on page load
document.addEventListener('DOMContentLoaded', () => {
    loadKerfs();
});

/**
 * Load all kerfs from API
 */
async function loadKerfs() {
    showLoading(true);
    try {
        const response = await apiRequest('/kerfs');
        kerfs = response.data || [];
        renderKerfs();
    } catch (error) {
        showDetailedError(error);
    } finally {
        showLoading(false);
    }
}

/**
 * Render kerfs table
 */
function renderKerfs() {
    const tbody = document.getElementById('kerfsTableBody');
    const emptyState = document.getElementById('emptyState');
    const table = document.getElementById('kerfsTable');

    if (kerfs.length === 0) {
        table.style.display = 'none';
        emptyState.style.display = 'block';
        return;
    }

    table.style.display = 'table';
    emptyState.style.display = 'none';

    tbody.innerHTML = kerfs.map(kerf => `
        <tr>
            <td>${kerf.kerfId}</td>
            <td>${kerf.materialType}</td>
            <td>${kerf.kerfWidth}</td>
            <td>${kerf.unit}</td>
            <td class="actions">
                <button class="btn btn-primary" onclick="openEditModal(${kerf.kerfId})">Edit</button>
                <button class="btn btn-danger" onclick="deleteKerf(${kerf.kerfId})">Delete</button>
            </td>
        </tr>
    `).join('');
}

/**
 * Open create modal
 */
function openCreateModal() {
    document.getElementById('modalTitle').textContent = 'Add New Kerf';
    document.getElementById('kerfForm').reset();
    document.getElementById('kerfId').value = '';
    clearAllErrors();
    document.getElementById('kerfModal').classList.add('active');
}

/**
 * Open edit modal
 */
function openEditModal(id) {
    const kerf = kerfs.find(k => k.kerfId === id);
    if (!kerf) return;

    document.getElementById('modalTitle').textContent = 'Edit Kerf';
    document.getElementById('kerfId').value = kerf.kerfId;
    document.getElementById('materialType').value = kerf.materialType;
    document.getElementById('kerfWidth').value = kerf.kerfWidth;
    document.getElementById('unit').value = kerf.unit;
    
    clearAllErrors();
    document.getElementById('kerfModal').classList.add('active');
}

/**
 * Close modal
 */
function closeModal() {
    document.getElementById('kerfModal').classList.remove('active');
    document.getElementById('kerfForm').reset();
    clearAllErrors();
}

/**
 * Validate form
 */
function validateForm() {
    clearAllErrors();
    let isValid = true;

    const materialType = document.getElementById('materialType').value;
    const kerfWidth = document.getElementById('kerfWidth').value;

    if (!isRequired(materialType)) {
        showFieldError('materialType', 'Material type is required');
        isValid = false;
    }

    if (!isRequired(kerfWidth)) {
        showFieldError('kerfWidth', 'Kerf width is required');
        isValid = false;
    } else if (!isPositiveNumber(kerfWidth)) {
        showFieldError('kerfWidth', 'Kerf width must be a positive number');
        isValid = false;
    }

    return isValid;
}

/**
 * Save kerf (create or update)
 */
async function saveKerf(event) {
    event.preventDefault();

    if (!validateForm()) {
        return;
    }

    const kerfId = document.getElementById('kerfId').value;
    const data = {
        materialType: document.getElementById('materialType').value,
        kerfWidth: parseFloat(document.getElementById('kerfWidth').value),
        unit: document.getElementById('unit').value
    };

    showLoading(true);
    try {
        if (kerfId) {
            // Update existing kerf
            await apiRequest(`/kerfs/${kerfId}`, 'PUT', data);
            showMessage('Kerf updated successfully');
        } else {
            // Create new kerf
            await apiRequest('/kerfs', 'POST', data);
            showMessage('Kerf created successfully');
        }
        
        closeModal();
        await loadKerfs();
    } catch (error) {
        showDetailedError(error);
    } finally {
        showLoading(false);
    }
}

/**
 * Delete kerf
 */
async function deleteKerf(id) {
    if (!confirmAction('Are you sure you want to delete this kerf?')) {
        return;
    }

    showLoading(true);
    try {
        await apiRequest(`/kerfs/${id}`, 'DELETE');
        showMessage('Kerf deleted successfully');
        await loadKerfs();
    } catch (error) {
        showDetailedError(error);
    } finally {
        showLoading(false);
    }
}
