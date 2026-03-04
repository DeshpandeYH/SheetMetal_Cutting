/**
 * API Utility Functions
 * Handles all API communication with consistent error handling
 */

// Detect if we're running in a subdirectory (like XAMPP htdocs)
// Extract the base path dynamically from current URL
function getBasePath() {
    const path = window.location.pathname;
    // Match common folder patterns (SheetMetal_Cutting, sheet-cutting, etc.)
    const match = path.match(/^(\/[^\/]+)/);
    if (match && !path.startsWith('/public') && !path.startsWith('/api')) {
        return match[1] + '/api';
    }
    return '/api';
}

const API_BASE_URL = getBasePath();

// Map endpoints to direct PHP files (bypasses .htaccess routing)
const ENDPOINT_MAP = {
    '/sheets': '/sheets.php',
    '/pieces': '/pieces.php',
    '/kerfs': '/kerfs.php',
    '/optimize': '/optimize.php',
    '/scenarios': '/scenarios.php'
};

/**
 * Convert endpoint to direct PHP file if needed
 */
function getActualEndpoint(endpoint) {
    // Check if endpoint starts with a mapped path
    for (const [key, value] of Object.entries(ENDPOINT_MAP)) {
        if (endpoint === key) {
            return value;
        }
        // Handle endpoints with ID or additional path (e.g., /sheets/123 or /sheets/active)
        if (endpoint.startsWith(key + '/')) {
            const suffix = endpoint.substring(key.length);
            return value + suffix;
        }
        // Handle endpoints with query string
        if (endpoint.startsWith(key + '?')) {
            return endpoint.replace(key, value);
        }
    }
    return endpoint;
}

/**
 * Make an API request
 * @param {string} endpoint - API endpoint
 * @param {string} method - HTTP method
 * @param {object} data - Request body data
 * @returns {Promise<object>} Response data
 */
async function apiRequest(endpoint, method = 'GET', data = null) {
    // Convert endpoint to direct PHP file
    const actualEndpoint = getActualEndpoint(endpoint);
    
    const options = {
        method,
        headers: {
            'Content-Type': 'application/json'
        }
    };

    if (data && method !== 'GET') {
        options.body = JSON.stringify(data);
    }

    try {
        const response = await fetch(`${API_BASE_URL}${actualEndpoint}`, options);
        const result = await response.json();

        if (!response.ok) {
            // Extract detailed error information
            const errorMessage = result.error?.message || result.message || 'Request failed';
            const errorDetails = result.error?.details || {};
            const errorCode = result.error?.code || 'UNKNOWN_ERROR';
            
            // Create error object with all details
            const error = new Error(errorMessage);
            error.code = errorCode;
            error.details = errorDetails;
            error.statusCode = response.status;
            
            throw error;
        }

        return result;
    } catch (error) {
        // If it's a network error or JSON parse error, wrap it
        if (!error.code) {
            console.error('API Error:', error);
            const wrappedError = new Error('Network error. Please check your connection and try again.');
            wrappedError.code = 'NETWORK_ERROR';
            wrappedError.originalError = error;
            throw wrappedError;
        }
        
        console.error('API Error:', error);
        throw error;
    }
}

/**
 * Show a message to the user
 * @param {string} message - Message text
 * @param {string} type - Message type ('success' or 'error')
 */
function showMessage(message, type = 'success') {
    const messageEl = document.getElementById('message');
    if (!messageEl) return;

    messageEl.textContent = message;
    messageEl.className = `message ${type} active`;

    setTimeout(() => {
        messageEl.classList.remove('active');
    }, 5000);
}

/**
 * Show detailed error message with suggestions
 * @param {Error} error - Error object with code, message, and details
 */
function showDetailedError(error) {
    let message = error.message || 'An error occurred';
    
    // Add suggestions if available
    if (error.details && error.details.suggestions && Array.isArray(error.details.suggestions)) {
        message += '\n\nSuggestions:\n' + error.details.suggestions.map(s => '• ' + s).join('\n');
    }
    
    // Handle specific error codes
    switch (error.code) {
        case 'CONSTRAINT_VIOLATION':
            message = 'This record cannot be deleted because it is being used by other records. Please delete the related records first.';
            break;
        case 'DUPLICATE_ENTRY':
            message = 'A record with this information already exists. Please use different values.';
            break;
        case 'VALIDATION_ERROR':
            if (error.details) {
                message += '\n\nPlease correct the following:\n';
                for (const [field, fieldError] of Object.entries(error.details)) {
                    message += `• ${field}: ${fieldError}\n`;
                }
            }
            break;
        case 'OPTIMIZATION_FAILED':
            // Message already includes suggestions from backend
            break;
        case 'NETWORK_ERROR':
            message = 'Unable to connect to the server. Please check your internet connection and try again.';
            break;
    }
    
    showMessage(message, 'error');
}

/**
 * Show loading indicator
 * @param {boolean} show - Whether to show or hide
 */
function showLoading(show = true) {
    const loadingEl = document.getElementById('loading');
    if (!loadingEl) return;

    if (show) {
        loadingEl.classList.add('active');
    } else {
        loadingEl.classList.remove('active');
    }
}

/**
 * Validate positive number
 * @param {number} value - Value to validate
 * @returns {boolean} Is valid
 */
function isPositiveNumber(value) {
    return !isNaN(value) && parseFloat(value) > 0;
}

/**
 * Validate required field
 * @param {string} value - Value to validate
 * @returns {boolean} Is valid
 */
function isRequired(value) {
    return value !== null && value !== undefined && value.toString().trim() !== '';
}

/**
 * Show field error
 * @param {string} fieldId - Field ID
 * @param {string} message - Error message
 */
function showFieldError(fieldId, message) {
    const field = document.getElementById(fieldId);
    if (!field) return;

    field.classList.add('error');
    
    let errorEl = field.parentElement.querySelector('.error-message');
    if (!errorEl) {
        errorEl = document.createElement('div');
        errorEl.className = 'error-message';
        field.parentElement.appendChild(errorEl);
    }
    errorEl.textContent = message;
}

/**
 * Clear field error
 * @param {string} fieldId - Field ID
 */
function clearFieldError(fieldId) {
    const field = document.getElementById(fieldId);
    if (!field) return;

    field.classList.remove('error');
    
    const errorEl = field.parentElement.querySelector('.error-message');
    if (errorEl) {
        errorEl.remove();
    }
}

/**
 * Clear all field errors
 */
function clearAllErrors() {
    document.querySelectorAll('.error').forEach(el => el.classList.remove('error'));
    document.querySelectorAll('.error-message').forEach(el => el.remove());
}

/**
 * Confirm action
 * @param {string} message - Confirmation message
 * @returns {boolean} User confirmed
 */
function confirmAction(message) {
    return confirm(message);
}
