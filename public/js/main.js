// Main JavaScript for Document Management System

document.addEventListener('DOMContentLoaded', function() {
    initializeEventListeners();
    checkDocumentStatus();
});

/**
 * Initialize all event listeners
 */
function initializeEventListeners() {
    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
}

/**
 * Upload a document
 */
function uploadDocument(file) {
    const formData = new FormData();
    formData.append('file', file);

    const progressBar = document.getElementById('progressBar');
    if (progressBar) {
        progressBar.style.width = '0%';
    }

    return fetch('/api/documents/upload', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`Upload failed with status ${response.status}`);
        }
        return response.json();
    })
    .catch(error => {
        console.error('Upload error:', error);
        showNotification('Error uploading document: ' + error.message, 'danger');
        throw error;
    });
}

/**
 * Process a document
 */
function processDocument(documentId) {
    if (!confirm('Start processing this document?')) {
        return;
    }

    showLoadingState(true);

    return fetch(`/api/documents/${documentId}/process`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        showLoadingState(false);
        if (response.ok) {
            showNotification('Document queued for processing', 'success');
            setTimeout(() => location.reload(), 1500);
            return response.json();
        } else {
            throw new Error('Failed to process document');
        }
    })
    .catch(error => {
        showLoadingState(false);
        console.error('Process error:', error);
        showNotification('Error: ' + error.message, 'danger');
    });
}

/**
 * Delete a document
 */
function deleteDocument(documentId) {
    if (!confirm('Are you sure you want to delete this document? This action cannot be undone.')) {
        return;
    }

    showLoadingState(true);

    return fetch(`/api/documents/${documentId}`, {
        method: 'DELETE'
    })
    .then(response => {
        showLoadingState(false);
        if (response.ok) {
            showNotification('Document deleted successfully', 'success');
            setTimeout(() => location.reload(), 1500);
            return response.json();
        } else {
            throw new Error('Failed to delete document');
        }
    })
    .catch(error => {
        showLoadingState(false);
        console.error('Delete error:', error);
        showNotification('Error: ' + error.message, 'danger');
    });
}

/**
 * Get document details
 */
function getDocument(documentId) {
    return fetch(`/api/documents/${documentId}`, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        if (response.ok) {
            return response.json();
        } else {
            throw new Error('Failed to fetch document');
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        showNotification('Error fetching document: ' + error.message, 'danger');
    });
}

/**
 * Search documents
 */
function searchDocuments(query = '', status = '', page = 1, limit = 20) {
    const params = new URLSearchParams();
    if (query) params.append('query', query);
    if (status) params.append('status', status);
    params.append('page', page);
    params.append('limit', limit);

    return fetch(`/api/documents?${params.toString()}`, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        if (response.ok) {
            return response.json();
        } else {
            throw new Error('Failed to search documents');
        }
    })
    .catch(error => {
        console.error('Search error:', error);
        showNotification('Error searching documents: ' + error.message, 'danger');
    });
}

/**
 * Check document status periodically
 */
function checkDocumentStatus() {
    // Check if we're on a document view page
    const documentId = getDocumentIdFromUrl();
    if (!documentId) {
        return;
    }

    // Poll every 5 seconds
    setInterval(() => {
        getDocument(documentId)
        .then(doc => {
            if (doc && doc.status) {
                updateDocumentStatus(doc.status);
            }
        });
    }, 5000);
}

/**
 * Update document status display
 */
function updateDocumentStatus(status) {
    const statusElements = document.querySelectorAll('[data-status]');
    statusElements.forEach(element => {
        element.textContent = formatStatus(status);
        element.className = 'badge ' + getStatusClass(status);
    });
}

/**
 * Format status for display
 */
function formatStatus(status) {
    const statusMap = {
        'pending': '⏳ Pending',
        'processing': '⚙️ Processing',
        'completed': '✅ Completed',
        'failed': '❌ Failed'
    };
    return statusMap[status] || status;
}

/**
 * Get Bootstrap badge class for status
 */
function getStatusClass(status) {
    const classMap = {
        'pending': 'bg-warning',
        'processing': 'bg-primary',
        'completed': 'bg-success',
        'failed': 'bg-danger'
    };
    return classMap[status] || 'bg-secondary';
}

/**
 * Show notification
 */
function showNotification(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.setAttribute('role', 'alert');
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

    const container = document.querySelector('.container');
    if (container) {
        container.insertBefore(alertDiv, container.firstChild);

        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alertDiv);
            bsAlert.close();
        }, 5000);
    }
}

/**
 * Toggle loading state
 */
function showLoadingState(show) {
    const buttons = document.querySelectorAll('button[type="submit"], button.btn-primary');
    buttons.forEach(button => {
        if (show) {
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading...';
        } else {
            button.disabled = false;
            // Restore original text (you may need to adjust this)
            button.innerHTML = button.dataset.originalText || button.innerHTML;
        }
    });
}

/**
 * Get document ID from current URL
 */
function getDocumentIdFromUrl() {
    const match = window.location.pathname.match(/\/documents\/(\d+)/);
    return match ? match[1] : null;
}

/**
 * Format file size for display
 */
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Validate file before upload
 */
function validateFile(file) {
    const maxSize = 50 * 1024 * 1024; // 50MB
    const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];

    if (file.size > maxSize) {
        showNotification('File size exceeds 50MB limit', 'danger');
        return false;
    }

    if (!allowedTypes.includes(file.type)) {
        showNotification('File type not allowed. Allowed types: PDF, JPG, PNG', 'danger');
        return false;
    }

    return true;
}

// Export functions for use in templates
window.uploadDocument = uploadDocument;
window.processDocument = processDocument;
window.deleteDocument = deleteDocument;
window.getDocument = getDocument;
window.searchDocuments = searchDocuments;
window.formatFileSize = formatFileSize;
window.validateFile = validateFile;
