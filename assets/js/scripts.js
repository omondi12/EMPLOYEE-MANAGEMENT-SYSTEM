// Wait for the DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize components
    initializeAlerts();
    initializePasswordToggle();
    initializeSearchFilters();
    initializeFormValidation();

    // Handle employee search functionality if on admin pages
    if (document.querySelector('#employeeSearch')) {
        initializeEmployeeSearch();
    }

    // Handle status change form if on activation/deactivation page
    if (document.querySelector('#statusChangeForm')) {
        initializeStatusChangeForm();
    }
});

// Handle automatic dismissal of alert messages
function initializeAlerts() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        // Add close button
        const closeBtn = document.createElement('span');
        closeBtn.innerHTML = '&times;';
        closeBtn.className = 'alert-close';
        closeBtn.style.float = 'right';
        closeBtn.style.cursor = 'pointer';
        closeBtn.style.fontWeight = 'bold';
        alert.appendChild(closeBtn);

        // Set up click event to close
        closeBtn.addEventListener('click', function() {
            alert.style.display = 'none';
        });

        // Auto-dismiss success and warning messages after 5 seconds
        if (alert.classList.contains('alert-success') || alert.classList.contains('alert-warning')) {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 1s';
                setTimeout(() => {
                    alert.style.display = 'none';
                }, 1000);
            }, 5000);
        }
    });
}

// Password visibility toggle
function initializePasswordToggle() {
    const passwordFields = document.querySelectorAll('input[type="password"]');
    
    passwordFields.forEach(field => {
        const wrapper = document.createElement('div');
        wrapper.className = 'password-field-wrapper';
        wrapper.style.position = 'relative';
        
        // Insert wrapper before the field
        field.parentNode.insertBefore(wrapper, field);
        
        // Move field into wrapper
        wrapper.appendChild(field);
        
        // Create toggle button
        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.innerHTML = '👁️';
        toggleBtn.className = 'password-toggle';
        toggleBtn.style.position = 'absolute';
        toggleBtn.style.right = '10px';
        toggleBtn.style.top = '50%';
        toggleBtn.style.transform = 'translateY(-50%)';
        toggleBtn.style.border = 'none';
        toggleBtn.style.background = 'none';
        toggleBtn.style.cursor = 'pointer';
        
        // Add toggle functionality
        toggleBtn.addEventListener('click', function() {
            if (field.type === 'password') {
                field.type = 'text';
                toggleBtn.innerHTML = '👁️‍🗨️';
            } else {
                field.type = 'password';
                toggleBtn.innerHTML = '👁️';
            }
        });
        
        wrapper.appendChild(toggleBtn);
    });
}

// Employee search functionality
function initializeEmployeeSearch() {
    const searchInput = document.getElementById('employeeSearch');
    const searchResults = document.getElementById('searchResults');
    
    searchInput.addEventListener('keyup', function() {
        const searchTerm = this.value.trim();
        
        if (searchTerm.length < 2) {
            searchResults.innerHTML = '';
            return;
        }
        
        // Ajax request to search employees
        const xhr = new XMLHttpRequest();
        xhr.open('POST', '../includes/search_employees.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        xhr.onload = function() {
            if (this.status === 200) {
                searchResults.innerHTML = this.responseText;
            }
        };
        
        xhr.send('search=' + encodeURIComponent(searchTerm));
    });
}

// Handle employee status change form
function initializeStatusChangeForm() {
    const statusSelect = document.getElementById('newStatus');
    const reasonContainer = document.getElementById('reasonContainer');
    
    if (statusSelect && reasonContainer) {
        statusSelect.addEventListener('change', function() {
            if (this.value === 'inactive' || this.value === 'suspended') {
                reasonContainer.style.display = 'block';
            } else {
                reasonContainer.style.display = 'none';
            }
        });
    }
}

// Basic form validation
function initializeFormValidation() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            let valid = true;
            
            // Check required fields
            const requiredFields = form.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.style.borderColor = '#e74c3c';
                    
                    // Create error message if it doesn't exist
                    let errorMsg = field.nextElementSibling;
                    if (!errorMsg || !errorMsg.classList.contains('error-message')) {
                        errorMsg = document.createElement('div');
                        errorMsg.className = 'error-message';
                        errorMsg.style.color = '#e74c3c';
                        errorMsg.style.fontSize = '12px';
                        errorMsg.style.marginTop = '5px';
                        field.parentNode.insertBefore(errorMsg, field.nextSibling);
                    }
                    
                    errorMsg.textContent = 'This field is required';
                } else {
                    field.style.borderColor = '';
                    
                    // Remove error message if it exists
                    const errorMsg = field.nextElementSibling;
                    if (errorMsg && errorMsg.classList.contains('error-message')) {
                        errorMsg.textContent = '';
                    }
                }
            });
            
            // Check email format
            const emailFields = form.querySelectorAll('input[type="email"]');
            emailFields.forEach(field => {
                if (field.value.trim() && !validateEmail(field.value)) {
                    valid = false;
                    field.style.borderColor = '#e74c3c';
                    
                    // Create error message if it doesn't exist
                    let errorMsg = field.nextElementSibling;
                    if (!errorMsg || !errorMsg.classList.contains('error-message')) {
                        errorMsg = document.createElement('div');
                        errorMsg.className = 'error-message';
                        errorMsg.style.color = '#e74c3c';
                        errorMsg.style.fontSize = '12px';
                        errorMsg.style.marginTop = '5px';
                        field.parentNode.insertBefore(errorMsg, field.nextSibling);
                    }
                    
                    errorMsg.textContent = 'Please enter a valid email address';
                }
            });
            
            // Check password strength
            const passwordFields = form.querySelectorAll('input[type="password"]');
            passwordFields.forEach(field => {
                if (field.id === 'password' && field.value.trim() && !validatePassword(field.value)) {
                    valid = false;
                    field.style.borderColor = '#e74c3c';
                    
                    // Create error message if it doesn't exist
                    let errorMsg = field.nextElementSibling;
                    if (!errorMsg || !errorMsg.classList.contains('error-message')) {
                        errorMsg = document.createElement('div');
                        errorMsg.className = 'error-message';
                        errorMsg.style.color = '#e74c3c';
                        errorMsg.style.fontSize = '12px';
                        errorMsg.style.marginTop = '5px';
                        field.parentNode.insertBefore(errorMsg, field.nextSibling);
                    }
                    
                    errorMsg.textContent = 'Password must be at least 8 characters and include upper/lowercase letters and numbers';
                }
            });
            
            if (!valid) {
                event.preventDefault();
            }
        });
    });
}

// Email validation function
function validateEmail(email) {
    const re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
    return re.test(String(email).toLowerCase());
}

// Password validation function
function validatePassword(password) {
    // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
    const re = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d]{8,}$/;
    return re.test(password);
}

// Initialize search filters
function initializeSearchFilters() {
    const filterSelects = document.querySelectorAll('.table-filter');
    
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            const table = document.querySelector(this.dataset.target);
            const column = parseInt(this.dataset.column);
            const value = this.value.toLowerCase();
            
            if (table) {
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    const cell = row.cells[column];
                    const cellText = cell.textContent.toLowerCase();
                    
                    if (value === '' || cellText.includes(value)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }
        });
    });
}

// Function to confirm delete operations
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item? This action cannot be undone.');
}