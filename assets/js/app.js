// 7-Eleven ETTS JavaScript Functions

// Current time display
function updateCurrentTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('en-US', { 
        hour12: true, 
        hour: '2-digit', 
        minute: '2-digit', 
        second: '2-digit' 
    });
    const dateString = now.toLocaleDateString('en-US', { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
    
    const timeElement = document.getElementById('current-time');
    const dateElement = document.getElementById('current-date');
    
    if (timeElement) timeElement.textContent = timeString;
    if (dateElement) dateElement.textContent = dateString;
}

// Time in/out functionality
function timeIn() {
    if (confirm('Are you sure you want to clock in?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'action';
        input.value = 'time_in';
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}

function timeOut() {
    if (confirm('Are you sure you want to clock out?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'action';
        input.value = 'time_out';
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}

function startBreak() {
    if (confirm('Are you sure you want to start your break?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'action';
        input.value = 'break_start';
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}

function endBreak() {
    if (confirm('Are you sure you want to end your break?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'action';
        input.value = 'break_end';
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}

// Form validation
function validateLoginForm() {
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    
    if (!email || !password) {
        alert('Please fill in all fields');
        return false;
    }
    
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        alert('Please enter a valid email address');
        return false;
    }
    
    return true;
}

function validateSignupForm() {
    const firstName = document.getElementById('first_name').value;
    const lastName = document.getElementById('last_name').value;
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (!firstName || !lastName || !email || !password || !confirmPassword) {
        alert('Please fill in all fields');
        return false;
    }
    
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        alert('Please enter a valid email address');
        return false;
    }
    
    if (password.length < 6) {
        alert('Password must be at least 6 characters long');
        return false;
    }
    
    if (password !== confirmPassword) {
        alert('Passwords do not match');
        return false;
    }
    
    return true;
}

// Data table initialization
function initializeDataTable(tableId) {
    if ($.fn.DataTable) {
        $('#' + tableId).DataTable({
            responsive: true,
            pageLength: 10,
            order: [[0, 'desc']],
            language: {
                search: "Search records:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            }
        });
    }
}

// Modal functions
function openModal(modalId) {
    const modal = new bootstrap.Modal(document.getElementById(modalId));
    modal.show();
}

function closeModal(modalId) {
    const modal = bootstrap.Modal.getInstance(document.getElementById(modalId));
    if (modal) {
        modal.hide();
    }
}

// Approval functions
function approveRecord(recordId, type) {
    if (confirm('Are you sure you want to approve this ' + type + '?')) {
        updateRecordStatus(recordId, type, 'approved');
    }
}

function rejectRecord(recordId, type) {
    const reason = prompt('Please enter a reason for rejection:');
    if (reason !== null && reason.trim() !== '') {
        updateRecordStatus(recordId, type, 'rejected', reason);
    }
}

function updateRecordStatus(recordId, type, status, reason = '') {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    
    const inputs = [
        { name: 'action', value: 'update_status' },
        { name: 'record_id', value: recordId },
        { name: 'record_type', value: type },
        { name: 'status', value: status },
        { name: 'reason', value: reason }
    ];
    
    inputs.forEach(input => {
        const element = document.createElement('input');
        element.type = 'hidden';
        element.name = input.name;
        element.value = input.value;
        form.appendChild(element);
    });
    
    document.body.appendChild(form);
    form.submit();
}

// Date picker initialization
function initializeDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        if (!input.value) {
            input.value = new Date().toISOString().split('T')[0];
        }
    });
}

// Auto-refresh for real-time updates
function startAutoRefresh(interval = 30000) {
    setInterval(() => {
        if (document.hidden) return; // Don't refresh if tab is not active
        
        // Only refresh dashboard and time tracking pages
        if (window.location.pathname.includes('dashboard') || 
            window.location.pathname.includes('time-tracking')) {
            location.reload();
        }
    }, interval);
}

// Initialize on document ready
document.addEventListener('DOMContentLoaded', function() {
    // Update time every second
    updateCurrentTime();
    setInterval(updateCurrentTime, 1000);
    
    // Initialize date pickers
    initializeDatePickers();
    
    // Initialize data tables
    if (document.querySelector('.data-table')) {
        document.querySelectorAll('.data-table').forEach(table => {
            initializeDataTable(table.id);
        });
    }
    
    // Add fade-in animation to cards
    document.querySelectorAll('.card').forEach(card => {
        card.classList.add('fade-in');
    });
    
    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            if (alert.classList.contains('show')) {
                alert.classList.remove('show');
                setTimeout(() => alert.remove(), 300);
            }
        });
    }, 5000);
    
    // Start auto-refresh for real-time updates
    startAutoRefresh();
});

// Utility functions
function formatTime(timeString) {
    if (!timeString) return '-';
    const [hours, minutes] = timeString.split(':');
    const hour12 = hours % 12 || 12;
    const ampm = hours < 12 ? 'AM' : 'PM';
    return `${hour12}:${minutes} ${ampm}`;
}

function formatDate(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function calculateHours(startTime, endTime) {
    if (!startTime || !endTime) return 0;
    
    const start = new Date(`2000-01-01 ${startTime}`);
    let end = new Date(`2000-01-01 ${endTime}`);
    
    // Handle overnight shifts
    if (end < start) {
        end = new Date(`2000-01-02 ${endTime}`);
    }
    
    const diffMs = end - start;
    return Math.round((diffMs / (1000 * 60 * 60)) * 100) / 100;
}

// Export functions for global use
window.ETTS = {
    timeIn,
    timeOut,
    startBreak,
    endBreak,
    approveRecord,
    rejectRecord,
    openModal,
    closeModal,
    formatTime,
    formatDate,
    calculateHours
};
