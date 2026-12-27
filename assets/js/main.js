// Main JavaScript for Personal App

document.addEventListener('DOMContentLoaded', function() {
    // Initialize
    initializeApp();
    initializeSidebar();
});

function initializeApp() {
    // Bootstrap tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Form validation
    var forms = document.querySelectorAll('.needs-validation');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Auto-dismiss alerts after 5 seconds
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Initialize dynamic field groups (phone / email)
    initializeDynamicFields();

    // Initialize dynamic attachment rows (multi upload)
    initializeDynamicAttachments();
}

// Dynamic attachment rows (Name + Remarks + Upload, with add/remove)
function initializeDynamicAttachments() {
    const groups = document.querySelectorAll('.attachments-dynamic-group');
    groups.forEach(function(group) {
        const tbody = group.querySelector('.attachments-tbody');
        const templateRow = group.querySelector('tr[data-attachment-template="true"]');
        const addButton = group.querySelector('.btn-add-attachment');

        if (!tbody || !templateRow || !addButton) return;

        function renumber() {
            tbody.querySelectorAll('tr[data-attachment-row="true"]').forEach(function(row, idx) {
                const snoCell = row.querySelector('.attachment-sno');
                if (snoCell) snoCell.textContent = (idx + 1).toString();
            });
        }

        function clearRowInputs(row) {
            // Clear text/textarea values (file inputs can't be prefilled for security reasons)
            row.querySelectorAll('input[type="text"], textarea').forEach(function(el) {
                el.value = '';
            });
            row.querySelectorAll('input[type="file"]').forEach(function(el) {
                el.value = '';
            });
        }

        // Use a single delegated handler so we don't rebind after cloning
        tbody.addEventListener('click', function(e) {
            const removeBtn = e.target.closest('.btn-remove-attachment');
            if (!removeBtn) return;

            const row = removeBtn.closest('tr[data-attachment-row="true"]');
            if (row) row.remove();
            renumber();
        });

        addButton.addEventListener('click', function() {
            const newRow = templateRow.cloneNode(true);
            newRow.classList.remove('d-none');
            newRow.dataset.attachmentRow = 'true';
            newRow.removeAttribute('data-attachment-template');

            clearRowInputs(newRow);
            tbody.appendChild(newRow);
            renumber();
        });

        // If there are pre-rendered rows, number them
        renumber();
    });
}

// Dynamic field groups (e.g., mobile numbers, emails)
function initializeDynamicFields() {
    var groups = document.querySelectorAll('.dynamic-field-group');
    groups.forEach(function(group) {
        var addButton = group.querySelector('.btn-add-field');
        var container = group.querySelector('.dynamic-fields');
        var placeholder = group.dataset.placeholder || '';
        var validate = group.dataset.validate || null;

        function getInputType(validate) {
            switch(validate) {
                case 'email':
                    return 'email';
                case 'phone':
                    return 'tel';
                case 'url':
                    return 'url';
                default:
                    return 'text';
            }
        }

        function createField(value) {
            var wrapper = document.createElement('div');
            wrapper.className = 'input-group mb-2';

            var input = document.createElement('input');
            input.type = getInputType(validate);
            input.name = group.dataset.fieldName;
            input.className = 'form-control';
            input.placeholder = placeholder;
            input.value = value || '';

            var removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-outline-danger btn-remove-field';
            removeBtn.title = 'Remove';
            removeBtn.innerHTML = '<i class="fas fa-trash"></i>';
            removeBtn.addEventListener('click', function() {
                wrapper.remove();
            });

            wrapper.appendChild(input);
            wrapper.appendChild(removeBtn);
            return wrapper;
        }

        // Add default field if none
        if (container.children.length === 0) {
            container.appendChild(createField(''));
        }

        // Attach remove handlers for existing fields
        container.querySelectorAll('.btn-remove-field').forEach(function(btn) {
            btn.addEventListener('click', function() {
                btn.closest('.input-group').remove();
            });
        });

        // Add new field
        if (addButton) {
            addButton.addEventListener('click', function() {
                container.appendChild(createField(''));
            });
        }
    });
}

// Sidebar functionality
function initializeSidebar() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    const body = document.body;

    if (sidebarToggle && sidebar && mainContent) {
        // Toggle sidebar on button click
        sidebarToggle.addEventListener('click', function(e) {
            e.preventDefault();
            toggleSidebar();
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target) && sidebar.classList.contains('sidebar-open')) {
                    toggleSidebar();
                }
            }
        });

        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                // Reset mobile state on desktop
                sidebar.classList.remove('sidebar-open');
                mainContent.classList.remove('sidebar-open');
                body.classList.remove('sidebar-open');
            }
        });
    }
}

function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    const body = document.body;

    if (sidebar && mainContent) {
        sidebar.classList.toggle('sidebar-open');
        mainContent.classList.toggle('sidebar-open');
        body.classList.toggle('sidebar-open');
    }
}

// Fetch wrapper for API calls
async function apiCall(endpoint, method = 'GET', data = null) {
    try {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            }
        };

        if (data && (method === 'POST' || method === 'PUT')) {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(endpoint, options);
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'API Error');
        }

        return result;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

// Format date
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-IN', options);
}

// Format datetime
function formatDateTime(datetimeString) {
    const options = { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return new Date(datetimeString).toLocaleDateString('en-IN', options);
}

// Show notification
function showNotification(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    
    const icon = type === 'success' ? '<i class="fas fa-check-circle"></i>' :
                 type === 'danger' ? '<i class="fas fa-exclamation-circle"></i>' :
                 type === 'warning' ? '<i class="fas fa-exclamation-triangle"></i>' :
                 '<i class="fas fa-info-circle"></i>';
    
    alertDiv.innerHTML = `
        ${icon} ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertDiv);
    
    setTimeout(function() {
        new bootstrap.Alert(alertDiv).close();
    }, 5000);
}

// Confirm dialog
function confirmAction(message) {
    return confirm(message || 'Are you sure?');
}

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        showNotification('Copied to clipboard', 'success');
    });
}

// Export table to CSV
function exportTableToCSV(filename, tableElement) {
    let csv = [];
    let rows = tableElement.querySelectorAll("tr");

    for (let i = 0; i < rows.length; i++) {
        let row = [];
        let cols = rows[i].querySelectorAll("td, th");

        for (let j = 0; j < cols.length; j++) {
            row.push(cols[j].innerText);
        }

        csv.push(row.join(","));
    }

    downloadCSV(csv.join("\n"), filename);
}

// Download CSV
function downloadCSV(csv, filename) {
    let csvFile;
    let downloadLink;

    csvFile = new Blob([csv], { type: "text/csv" });
    downloadLink = document.createElement("a");
    downloadLink.href = URL.createObjectURL(csvFile);
    downloadLink.download = filename;
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

// Print element
function printElement(elementId) {
    let printContents = document.getElementById(elementId).innerHTML;
    let originalContents = document.body.innerHTML;
    document.body.innerHTML = printContents;
    window.print();
    document.body.innerHTML = originalContents;
}

// Loader
function showLoader() {
    document.body.insertAdjacentHTML('beforeend', '<div id="loader" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 10000;"><div class="spinner-border text-light" role="status"><span class="visually-hidden">Loading...</span></div></div>');
}

function hideLoader() {
    const loader = document.getElementById('loader');
    if (loader) loader.remove();
}

// Status badge color
function getStatusBadgeClass(status) {
    const classes = {
        'Open': 'danger',
        'WIP': 'warning',
        'Won': 'success',
        'Drop': 'secondary',
        'Complete': 'success'
    };
    return classes[status] || 'secondary';
}

// Type badge color
function getTypeBadgeClass(type) {
    const classes = {
        'Hot': 'danger',
        'Warm': 'warning',
        'Cold': 'info'
    };
    return classes[type] || 'secondary';
}

// Initialize charts (if needed)
function initializeCharts() {
    // Add chart.js code here if needed
}

// Local storage helpers
const LocalStorage = {
    set: (key, value) => localStorage.setItem(key, JSON.stringify(value)),
    get: (key) => JSON.parse(localStorage.getItem(key)),
    remove: (key) => localStorage.removeItem(key),
    clear: () => localStorage.clear()
};

// Session storage helpers
const SessionStorage = {
    set: (key, value) => sessionStorage.setItem(key, JSON.stringify(value)),
    get: (key) => JSON.parse(sessionStorage.getItem(key)),
    remove: (key) => sessionStorage.removeItem(key),
    clear: () => sessionStorage.clear()
};
