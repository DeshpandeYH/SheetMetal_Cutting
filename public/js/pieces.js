/**
 * Cut Pieces Management JavaScript
 */

let pieces = [];

// Load pieces on page load
document.addEventListener('DOMContentLoaded', () => {
    loadPieces();
});

/**
 * Load all pieces from API
 */
async function loadPieces() {
    showLoading(true);
    try {
        const response = await apiRequest('/pieces');
        pieces = response.data || [];
        renderPieces();
    } catch (error) {
        showDetailedError(error);
    } finally {
        showLoading(false);
    }
}

/**
 * Render pieces table
 */
function renderPieces() {
    const tbody = document.getElementById('piecesTableBody');
    const emptyState = document.getElementById('emptyState');
    const table = document.getElementById('piecesTable');

    if (pieces.length === 0) {
        table.style.display = 'none';
        emptyState.style.display = 'block';
        return;
    }

    table.style.display = 'table';
    emptyState.style.display = 'none';

    tbody.innerHTML = pieces.map(piece => `
        <tr>
            <td>${piece.pieceId}</td>
            <td>${piece.pieceCode}</td>
            <td>${piece.length}</td>
            <td>${piece.width}</td>
            <td>${piece.unit}</td>
            <td>${piece.rotationAllowed ? 'Yes' : 'No'}</td>
            <td>
                <span class="status-badge ${piece.activeStatus ? 'status-active' : 'status-inactive'}">
                    ${piece.activeStatus ? 'Active' : 'Inactive'}
                </span>
            </td>
            <td class="actions">
                <button class="btn btn-primary" onclick="openEditModal(${piece.pieceId})">Edit</button>
                <button class="btn btn-danger" onclick="deletePiece(${piece.pieceId})">Delete</button>
            </td>
        </tr>
    `).join('');
}

/**
 * Open create modal
 */
function openCreateModal() {
    document.getElementById('modalTitle').textContent = 'Add New Piece';
    document.getElementById('pieceForm').reset();
    document.getElementById('pieceId').value = '';
    clearAllErrors();
    document.getElementById('pieceModal').classList.add('active');
}

/**
 * Open edit modal
 */
function openEditModal(id) {
    const piece = pieces.find(p => p.pieceId === id);
    if (!piece) return;

    document.getElementById('modalTitle').textContent = 'Edit Piece';
    document.getElementById('pieceId').value = piece.pieceId;
    document.getElementById('pieceCode').value = piece.pieceCode;
    document.getElementById('length').value = piece.length;
    document.getElementById('width').value = piece.width;
    document.getElementById('unit').value = piece.unit;
    document.getElementById('rotationAllowed').value = piece.rotationAllowed ? '1' : '0';
    document.getElementById('activeStatus').value = piece.activeStatus ? '1' : '0';
    
    clearAllErrors();
    document.getElementById('pieceModal').classList.add('active');
}

/**
 * Close modal
 */
function closeModal() {
    document.getElementById('pieceModal').classList.remove('active');
    document.getElementById('pieceForm').reset();
    clearAllErrors();
}

/**
 * Validate form
 */
function validateForm() {
    clearAllErrors();
    let isValid = true;

    const pieceCode = document.getElementById('pieceCode').value;
    const length = document.getElementById('length').value;
    const width = document.getElementById('width').value;

    if (!isRequired(pieceCode)) {
        showFieldError('pieceCode', 'Piece code is required');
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
 * Save piece (create or update)
 */
async function savePiece(event) {
    event.preventDefault();

    if (!validateForm()) {
        return;
    }

    const pieceId = document.getElementById('pieceId').value;
    const data = {
        pieceCode: document.getElementById('pieceCode').value,
        length: parseFloat(document.getElementById('length').value),
        width: parseFloat(document.getElementById('width').value),
        unit: document.getElementById('unit').value,
        rotationAllowed: parseInt(document.getElementById('rotationAllowed').value),
        activeStatus: parseInt(document.getElementById('activeStatus').value)
    };

    showLoading(true);
    try {
        if (pieceId) {
            // Update existing piece
            await apiRequest(`/pieces/${pieceId}`, 'PUT', data);
            showMessage('Piece updated successfully');
        } else {
            // Create new piece
            await apiRequest('/pieces', 'POST', data);
            showMessage('Piece created successfully');
        }
        
        closeModal();
        await loadPieces();
    } catch (error) {
        showDetailedError(error);
    } finally {
        showLoading(false);
    }
}

/**
 * Delete piece
 */
async function deletePiece(id) {
    if (!confirmAction('Are you sure you want to delete this piece?')) {
        return;
    }

    showLoading(true);
    try {
        await apiRequest(`/pieces/${id}`, 'DELETE');
        showMessage('Piece deleted successfully');
        await loadPieces();
    } catch (error) {
        showDetailedError(error);
    } finally {
        showLoading(false);
    }
}
