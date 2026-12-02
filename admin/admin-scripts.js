/**
 * Modern Admin Panel JavaScript - Enhanced Interactions
 * Professional animations and interactions for Chemistry Teacher Platform
 */

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeAdminPanel();
});

function initializeAdminPanel() {
    // Initialize all components
    initializeAnimations();
    initializeInteractions();
    initializeNotifications();
    initializeDataTables();
    initializeModals();
    initializeForms();
    initializeCharts();
    initializeTooltips();
    initializeSearch();
    initializeKeyboardShortcuts();
}

// ===== ENHANCED ANIMATIONS =====
function initializeAnimations() {
    // Intersection Observer for scroll animations with enhanced options
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-in');
                
                // Add staggered animation for child elements
                const children = entry.target.querySelectorAll('.animate-child');
                children.forEach((child, index) => {
                    setTimeout(() => {
                        child.classList.add('animate-in');
                    }, index * 100);
                });
            }
        });
    }, observerOptions);
    
    // Observe all animated elements
    document.querySelectorAll('.fade-in, .slide-in-right, .stat-card, .card, .table-row').forEach(el => {
        observer.observe(el);
    });
    
    // Add floating animation to stat cards
    document.querySelectorAll('.stat-card').forEach((card, index) => {
        card.style.animationDelay = `${index * 0.2}s`;
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px) scale(1.05) rotate(1deg)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1) rotate(0deg)';
        });
    });
    
    // Add particle effect to header
    createParticleEffect();
}

// ===== ENHANCED INTERACTIONS =====
function initializeInteractions() {
    // Enhanced ripple effect for buttons
    document.querySelectorAll('.btn').forEach(button => {
        button.addEventListener('click', createEnhancedRippleEffect);
        
        // Add hover sound effect (optional)
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px) scale(1.02)';
            addGlowEffect(this);
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
            removeGlowEffect(this);
        });
    });
    
    // Enhanced hover effects for cards
    document.querySelectorAll('.card, .stat-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) scale(1.02)';
            addCardGlow(this);
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
            removeCardGlow(this);
        });
    });
    
    // Enhanced table row interactions
    document.querySelectorAll('tbody tr').forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.02) translateX(5px)';
            this.style.boxShadow = '0 8px 25px rgba(0,0,0,0.1)';
        });
        
        row.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1) translateX(0)';
            this.style.boxShadow = 'none';
        });
    });
    
    // Smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// ===== ENHANCED NOTIFICATIONS =====
function initializeNotifications() {
    // Auto-hide success messages with enhanced animation
    document.querySelectorAll('.alert-success').forEach(alert => {
        setTimeout(() => {
            slideOutNotification(alert);
        }, 5000);
    });
    
    // Auto-hide error messages with enhanced animation
    document.querySelectorAll('.alert-danger').forEach(alert => {
        setTimeout(() => {
            slideOutNotification(alert);
        }, 8000);
    });
    
    // Add notification sound (optional)
    document.querySelectorAll('.alert').forEach(alert => {
        alert.addEventListener('click', function() {
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);
        });
    });
}

// ===== ENHANCED DATA TABLES =====
function initializeDataTables() {
    const tables = document.querySelectorAll('table');
    
    tables.forEach(table => {
        // Add sorting functionality
        const headers = table.querySelectorAll('th[data-sort]');
        headers.forEach(header => {
            header.addEventListener('click', function() {
                sortTable(table, this.dataset.sort);
                addSortAnimation(this);
            });
        });
        
        // Add search functionality
        const searchInput = table.parentElement.querySelector('.table-search');
        if (searchInput) {
            searchInput.addEventListener('input', debounce(function() {
                filterTable(table, this.value);
            }, 300));
        }
        
        // Add row selection
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            row.addEventListener('click', function() {
                rows.forEach(r => r.classList.remove('selected'));
                this.classList.add('selected');
            });
        });
    });
}

// ===== ENHANCED MODALS =====
function initializeModals() {
    // Enhanced modal interactions
    document.querySelectorAll('.modal').forEach(modal => {
        const closeBtn = modal.querySelector('.close');
        const modalContent = modal.querySelector('.modal-content');
        
        if (closeBtn) {
            closeBtn.addEventListener('click', () => closeModal(modal));
        }
        
        // Close on outside click with enhanced animation
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal(this);
            }
        });
        
        // Add keyboard support
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.style.display === 'block') {
                closeModal(modal);
            }
        });
        
        // Add modal content animation
        if (modalContent) {
            modalContent.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        }
    });
}

// ===== ENHANCED FORMS =====
function initializeForms() {
    // Enhanced form validation with real-time feedback
    document.querySelectorAll('form').forEach(form => {
        const inputs = form.querySelectorAll('input, textarea, select');
        
        inputs.forEach(input => {
            // Real-time validation
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            // Enhanced focus effects
            input.addEventListener('focus', function() {
                addFocusEffect(this);
            });
            
            input.addEventListener('blur', function() {
                removeFocusEffect(this);
            });
            
            // Auto-save form data
            input.addEventListener('input', debounce(function() {
                saveFormData(form, form.id || 'default-form');
            }, 1000));
        });
        
        // Form submission enhancement
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
                showFormErrors(this);
            } else {
                addSubmitAnimation(this);
            }
        });
        
        // Restore form data on page load
        restoreFormData(form, form.id || 'default-form');
    });
}

// ===== ENHANCED CHARTS =====
function initializeCharts() {
    // Initialize charts if Chart.js is available
    if (typeof Chart !== 'undefined') {
        const chartElements = document.querySelectorAll('canvas[data-chart]');
        
        chartElements.forEach(canvas => {
            const ctx = canvas.getContext('2d');
            const chartType = canvas.dataset.chart;
            const chartData = JSON.parse(canvas.dataset.chartData || '{}');
            
            new Chart(ctx, {
                type: chartType,
                data: chartData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 2000,
                        easing: 'easeInOutQuart'
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                font: {
                                    family: 'Cairo',
                                    size: 12
                                }
                            }
                        }
                    }
                }
            });
        });
    }
}

// ===== TOOLTIPS =====
function initializeTooltips() {
    document.querySelectorAll('[data-tooltip]').forEach(element => {
        element.addEventListener('mouseenter', function() {
            showTooltip(this, this.dataset.tooltip);
        });
        
        element.addEventListener('mouseleave', function() {
            hideTooltip();
        });
    });
}

// ===== SEARCH FUNCTIONALITY =====
function initializeSearch() {
    const searchInputs = document.querySelectorAll('.search-input');
    
    searchInputs.forEach(input => {
        input.addEventListener('input', debounce(function() {
            performSearch(this.value);
        }, 300));
        
        // Add search icon animation
        const searchIcon = input.parentElement.querySelector('.search-icon');
        if (searchIcon) {
            input.addEventListener('focus', function() {
                searchIcon.style.transform = 'scale(1.2) rotate(5deg)';
            });
            
            input.addEventListener('blur', function() {
                searchIcon.style.transform = 'scale(1) rotate(0deg)';
            });
        }
    });
}

// ===== KEYBOARD SHORTCUTS =====
function initializeKeyboardShortcuts() {
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + K for search
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            const searchInput = document.querySelector('.search-input');
            if (searchInput) {
                searchInput.focus();
            }
        }
        
        // Ctrl/Cmd + N for new item
        if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
            e.preventDefault();
            const newBtn = document.querySelector('.btn-primary');
            if (newBtn) {
                newBtn.click();
            }
        }
        
        // Escape to close modals
        if (e.key === 'Escape') {
            const openModal = document.querySelector('.modal[style*="block"]');
            if (openModal) {
                closeModal(openModal);
            }
        }
    });
}

// ===== UTILITY FUNCTIONS =====

// Enhanced ripple effect
function createEnhancedRippleEffect(e) {
    const ripple = document.createElement('span');
    const rect = this.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const x = e.clientX - rect.left - size / 2;
    const y = e.clientY - rect.top - size / 2;
    
    ripple.style.width = ripple.style.height = size + 'px';
    ripple.style.left = x + 'px';
    ripple.style.top = y + 'px';
    ripple.classList.add('ripple-enhanced');
    
    this.appendChild(ripple);
    
    setTimeout(() => {
        ripple.remove();
    }, 1000);
}

// Add glow effect
function addGlowEffect(element) {
    element.style.boxShadow = '0 0 20px rgba(102, 126, 234, 0.5)';
}

// Remove glow effect
function removeGlowEffect(element) {
    element.style.boxShadow = '';
}

// Add card glow
function addCardGlow(card) {
    card.style.boxShadow = '0 15px 40px rgba(102, 126, 234, 0.2)';
}

// Remove card glow
function removeCardGlow(card) {
    card.style.boxShadow = '';
}

// Slide out notification
function slideOutNotification(alert) {
    alert.style.transform = 'translateX(100%)';
    alert.style.opacity = '0';
    setTimeout(() => {
        alert.remove();
    }, 300);
}

// Sort table
function sortTable(table, column) {
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    const index = parseInt(column);
    
    rows.sort((a, b) => {
        const aValue = a.cells[index].textContent;
        const bValue = b.cells[index].textContent;
        return aValue.localeCompare(bValue);
    });
    
    rows.forEach(row => tbody.appendChild(row));
}

// Add sort animation
function addSortAnimation(header) {
    header.style.transform = 'scale(1.1)';
    setTimeout(() => {
        header.style.transform = 'scale(1)';
    }, 200);
}

// Filter table
function filterTable(table, searchTerm) {
    const rows = table.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const match = text.includes(searchTerm.toLowerCase());
        row.style.display = match ? '' : 'none';
        
        if (match) {
            row.style.animation = 'highlightRow 0.5s ease';
        }
    });
}

// Close modal with animation
function closeModal(modal) {
    const content = modal.querySelector('.modal-content');
    content.style.transform = 'scale(0.9)';
    content.style.opacity = '0';
    
    setTimeout(() => {
        modal.style.display = 'none';
        content.style.transform = 'scale(1)';
        content.style.opacity = '1';
    }, 300);
}

// Validate field
function validateField(field) {
    const value = field.value.trim();
    const isValid = value.length > 0;
    
    if (isValid) {
        field.classList.remove('invalid');
        field.classList.add('valid');
    } else {
        field.classList.remove('valid');
        field.classList.add('invalid');
    }
    
    return isValid;
}

// Add focus effect
function addFocusEffect(field) {
    field.style.transform = 'scale(1.02)';
    field.style.boxShadow = '0 0 0 3px rgba(102, 126, 234, 0.1)';
}

// Remove focus effect
function removeFocusEffect(field) {
    field.style.transform = 'scale(1)';
    field.style.boxShadow = '';
}

// Validate form
function validateForm(form) {
    const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!validateField(input)) {
            isValid = false;
        }
    });
    
    return isValid;
}

// Show form errors
function showFormErrors(form) {
    const invalidFields = form.querySelectorAll('.invalid');
    invalidFields.forEach(field => {
        field.style.animation = 'shake 0.5s ease';
    });
}

// Add submit animation
function addSubmitAnimation(form) {
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) {
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...';
        submitBtn.disabled = true;
    }
}

// Show tooltip
function showTooltip(element, text) {
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.textContent = text;
    document.body.appendChild(tooltip);
    
    const rect = element.getBoundingClientRect();
    tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
    tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + 'px';
    
    setTimeout(() => {
        tooltip.classList.add('show');
    }, 10);
}

// Hide tooltip
function hideTooltip() {
    const tooltip = document.querySelector('.tooltip');
    if (tooltip) {
        tooltip.remove();
    }
}

// Perform search
function performSearch(query) {
    const searchableElements = document.querySelectorAll('[data-search]');
    
    searchableElements.forEach(element => {
        const text = element.textContent.toLowerCase();
        const match = text.includes(query.toLowerCase());
        element.style.display = match ? '' : 'none';
    });
}

// Create particle effect
function createParticleEffect() {
    const header = document.querySelector('.admin-header');
    if (!header) return;
    
    for (let i = 0; i < 20; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.animationDelay = Math.random() * 3 + 's';
        particle.style.animationDuration = (Math.random() * 3 + 2) + 's';
        header.appendChild(particle);
    }
}

// Save form data
function saveFormData(form, formId) {
    const formData = new FormData(form);
    const data = {};
    
    for (let [key, value] of formData.entries()) {
        data[key] = value;
    }
    
    localStorage.setItem(`form_${formId}`, JSON.stringify(data));
}

// Restore form data
function restoreFormData(form, formId) {
    const savedData = localStorage.getItem(`form_${formId}`);
    if (savedData) {
        const data = JSON.parse(savedData);
        
        Object.keys(data).forEach(key => {
            const field = form.querySelector(`[name="${key}"]`);
            if (field) {
                field.value = data[key];
            }
        });
    }
}

// Debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// ===== ENHANCED STYLES =====
const enhancedStyles = `
    .ripple-enhanced {
        position: absolute;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255,255,255,0.6) 0%, rgba(255,255,255,0.1) 70%);
        transform: scale(0);
        animation: ripple-animation-enhanced 1s cubic-bezier(0.4, 0, 0.2, 1);
        pointer-events: none;
    }
    
    @keyframes ripple-animation-enhanced {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
    
    .animate-in {
        animation: fadeInEnhanced 0.8s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .animate-child {
        opacity: 0;
        transform: translateY(20px);
        transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .animate-child.animate-in {
        opacity: 1;
        transform: translateY(0);
    }
    
    @keyframes fadeInEnhanced {
        from {
            opacity: 0;
            transform: translateY(30px) scale(0.95);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
    
    .modal-show {
        opacity: 1 !important;
    }
    
    .sort-asc i, .sort-desc i {
        opacity: 1 !important;
    }
    
    .notification {
        backdrop-filter: blur(10px);
    }
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .table-search:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    .tooltip {
        position: absolute;
        background: rgba(0, 0, 0, 0.8);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-size: 0.875rem;
        z-index: 1000;
        opacity: 0;
        transform: translateY(10px);
        transition: all 0.3s ease;
        pointer-events: none;
    }
    
    .tooltip.show {
        opacity: 1;
        transform: translateY(0);
    }
    
    .particle {
        position: absolute;
        width: 4px;
        height: 4px;
        background: rgba(255, 255, 255, 0.3);
        border-radius: 50%;
        animation: float 3s infinite ease-in-out;
    }
    
    @keyframes float {
        0%, 100% {
            transform: translateY(0) rotate(0deg);
            opacity: 0;
        }
        50% {
            transform: translateY(-20px) rotate(180deg);
            opacity: 1;
        }
    }
    
    .highlightRow {
        animation: highlightRow 0.5s ease;
    }
    
    @keyframes highlightRow {
        0%, 100% { background-color: transparent; }
        50% { background-color: rgba(102, 126, 234, 0.1); }
    }
    
    .shake {
        animation: shake 0.5s ease;
    }
    
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-5px); }
        75% { transform: translateX(5px); }
    }
    
    .valid {
        border-color: #10b981 !important;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1) !important;
    }
    
    .invalid {
        border-color: #ef4444 !important;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
    }
    
    .selected {
        background-color: rgba(102, 126, 234, 0.1) !important;
        border-left: 4px solid #667eea;
    }
    
    .table-row {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
`;

// Inject enhanced styles
const styleSheet = document.createElement('style');
styleSheet.textContent = enhancedStyles;
document.head.appendChild(styleSheet);

// Export functions for global use
window.AdminPanel = {
    showNotification,
    showModal,
    hideModal,
    validateForm,
    saveFormData,
    restoreFormData,
    createEnhancedRippleEffect,
    addGlowEffect,
    removeGlowEffect,
    addCardGlow,
    removeCardGlow,
    slideOutNotification,
    sortTable,
    filterTable,
    closeModal,
    validateField,
    showTooltip,
    hideTooltip,
    performSearch,
    createParticleEffect
};
