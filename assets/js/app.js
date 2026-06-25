/*
 * Symphony Project - Main JavaScript
 * Modern ES6+ JavaScript for enhanced UX
 */

// Import styles
import '../styles/app.css';

// Import Bootstrap JS
import * as bootstrap from 'bootstrap';

// Import dashboard charts (Chart.js)
import './dashboard-charts.js';

// ==============================================
// Mobile Navigation Handler
// ==============================================
class MobileNavigation {
    constructor() {
        this.sidebar = document.querySelector('.sidebar');
        // Use the existing mobile toggle button from the template, with a fallback
        this.toggle = document.querySelector('.mobile-menu-toggle') || document.querySelector('.sidebar-toggle');
        this.overlay = document.querySelector('.sidebar-overlay');
        
        this.init();
    }
    
    init() {
        this.createToggleButton();
        this.createOverlay();
        this.bindEvents();
        this.handleResize();
    }
    
    createToggleButton() {
        if (!this.toggle && this.sidebar) {
            this.toggle = document.createElement('button');
            this.toggle.className = 'sidebar-toggle';
            this.toggle.innerHTML = '<i class="bi bi-list"></i>';
            this.toggle.setAttribute('aria-label', 'Toggle navigation');
            document.body.appendChild(this.toggle);
        }
    }
    
    createOverlay() {
        // Reuse the overlay already present in the template; only create one if missing
        if (!this.overlay) {
            this.overlay = document.createElement('div');
            this.overlay.className = 'sidebar-overlay';
            this.overlay.setAttribute('aria-hidden', 'true');
            document.body.appendChild(this.overlay);
        }
    }
    
    bindEvents() {
        if (this.toggle) {
            this.toggle.addEventListener('click', () => this.toggleSidebar());
        }
        
        if (this.overlay) {
            this.overlay.addEventListener('click', () => this.closeSidebar());
        }
        
        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeSidebar();
            }
        });
        
        // Handle window resize
        window.addEventListener('resize', () => this.handleResize());
    }
    
    toggleSidebar() {
        if (!this.sidebar) return;
        if (this.sidebar.classList.contains('show')) {
            this.closeSidebar();
        } else {
            this.openSidebar();
        }
    }
    
    openSidebar() {
        if (!this.sidebar) return;
        this.sidebar.classList.add('show');
        if (this.overlay) this.overlay.classList.add('show');
        document.body.style.overflow = 'hidden';
        
        // Focus management
        const firstLink = this.sidebar.querySelector('.sidebar-link');
        if (firstLink) firstLink.focus();
    }
    
    closeSidebar() {
        if (!this.sidebar) return;
        this.sidebar.classList.remove('show');
        if (this.overlay) this.overlay.classList.remove('show');
        document.body.style.overflow = '';
        
        // Return focus to toggle button
        if (this.toggle) this.toggle.focus();
    }
    
    handleResize() {
        if (window.innerWidth > 992) {
            this.closeSidebar();
        }
    }
}

// ==============================================
// Loading States Manager
// ==============================================
class LoadingManager {
    static show(element, text = 'Chargement...') {
        element.classList.add('loading');
        element.setAttribute('aria-busy', 'true');
        
        const loadingText = document.createElement('span');
        loadingText.className = 'sr-only';
        loadingText.textContent = text;
        element.appendChild(loadingText);
    }
    
    static hide(element) {
        element.classList.remove('loading');
        element.removeAttribute('aria-busy');
        
        const loadingText = element.querySelector('.sr-only');
        if (loadingText) loadingText.remove();
    }
}

// ==============================================
// Form Enhancement
// ==============================================
class FormEnhancer {
    constructor() {
        this.forms = document.querySelectorAll('form');
        this.init();
    }
    
    init() {
        this.forms.forEach(form => {
            this.enhanceForm(form);
        });
    }
    
    enhanceForm(form) {
        // Add loading state on submit
        form.addEventListener('submit', (e) => {
            const submitButton = form.querySelector('button[type="submit"]');
            if (submitButton) {
                LoadingManager.show(submitButton, 'Envoi en cours...');
                submitButton.disabled = true;
            }
        });
        
        // Real-time validation
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('blur', () => this.validateInput(input));
            input.addEventListener('input', () => this.clearErrors(input));
        });
    }
    
    validateInput(input) {
        const value = input.value.trim();
        const type = input.type;
        let isValid = true;
        let errorMessage = '';
        
        // Required validation
        if (input.hasAttribute('required') && !value) {
            isValid = false;
            errorMessage = 'Ce champ est requis';
        }
        
        // Email validation
        if (type === 'email' && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                isValid = false;
                errorMessage = 'Adresse email invalide';
            }
        }
        
        // Number validation
        if (type === 'number' && value) {
            const min = input.getAttribute('min');
            const max = input.getAttribute('max');
            const numValue = parseFloat(value);
            
            if (min && numValue < parseFloat(min)) {
                isValid = false;
                errorMessage = `La valeur doit être supérieure à ${min}`;
            }
            
            if (max && numValue > parseFloat(max)) {
                isValid = false;
                errorMessage = `La valeur doit être inférieure à ${max}`;
            }
        }
        
        this.displayValidation(input, isValid, errorMessage);
    }
    
    displayValidation(input, isValid, errorMessage) {
        const wrapper = input.closest('.mb-3') || input.parentElement;
        const existingError = wrapper.querySelector('.invalid-feedback');
        
        if (existingError) {
            existingError.remove();
        }
        
        if (!isValid) {
            input.classList.add('is-invalid');
            
            const errorDiv = document.createElement('div');
            errorDiv.className = 'invalid-feedback';
            errorDiv.textContent = errorMessage;
            wrapper.appendChild(errorDiv);
        } else {
            input.classList.remove('is-invalid');
            input.classList.add('is-valid');
        }
    }
    
    clearErrors(input) {
        input.classList.remove('is-invalid', 'is-valid');
        const wrapper = input.closest('.mb-3') || input.parentElement;
        const existingError = wrapper.querySelector('.invalid-feedback');
        if (existingError) {
            existingError.remove();
        }
    }
}

// ==============================================
// Toast Notifications
// ==============================================
class ToastManager {
    constructor() {
        this.container = this.createContainer();
    }
    
    createContainer() {
        let container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container position-fixed top-0 end-0 p-3';
            container.style.zIndex = '1055';
            document.body.appendChild(container);
        }
        return container;
    }
    
    show(message, type = 'success', duration = 5000) {
        // Map logical types to valid Bootstrap contextual classes
        const bgMap = {
            success: 'success',
            error: 'danger',
            warning: 'warning',
            info: 'info'
        };
        const bg = bgMap[type] || 'info';

        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-bg-${bg} border-0 fade-in`;
        toast.setAttribute('role', 'alert');
        
        const iconMap = {
            success: 'bi-check-circle',
            error: 'bi-exclamation-triangle',
            warning: 'bi-exclamation-circle',
            info: 'bi-info-circle'
        };
        
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center">
                    <i class="bi ${iconMap[type]} me-2"></i>
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" aria-label="Fermer"></button>
            </div>
        `;
        
        this.container.appendChild(toast);
        
        // Auto remove
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, duration);
        
        // Manual close
        const closeBtn = toast.querySelector('.btn-close');
        closeBtn.addEventListener('click', () => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        });
        
        return toast;
    }
}

// ==============================================
// Table Enhancements
// ==============================================
class TableEnhancer {
    constructor() {
        this.tables = document.querySelectorAll('.table');
        this.init();
    }
    
    init() {
        this.tables.forEach(table => {
            this.enhanceTable(table);
        });
    }
    
    enhanceTable(table) {
        // Add sorting capability
        const headers = table.querySelectorAll('thead th');
        headers.forEach((header, index) => {
            if (header.textContent.trim() && !header.classList.contains('no-sort')) {
                header.style.cursor = 'pointer';
                header.setAttribute('role', 'button');
                header.setAttribute('tabindex', '0');
                header.innerHTML += ' <i class="bi bi-arrow-down-up text-muted"></i>';
                
                header.addEventListener('click', () => this.sortTable(table, index));
                header.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        this.sortTable(table, index);
                    }
                });
            }
        });
        
        // Add row hover effects
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            row.addEventListener('mouseenter', () => {
                row.style.transform = 'scale(1.01)';
                row.style.boxShadow = '0 4px 8px rgba(0,0,0,0.1)';
            });
            
            row.addEventListener('mouseleave', () => {
                row.style.transform = '';
                row.style.boxShadow = '';
            });
        });
    }
    
    sortTable(table, column) {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const header = table.querySelectorAll('thead th')[column];
        const isAscending = !header.classList.contains('asc');
        
        // Clear previous sort indicators
        table.querySelectorAll('thead th').forEach(th => {
            th.classList.remove('asc', 'desc');
            const icon = th.querySelector('i');
            if (icon) icon.className = 'bi bi-arrow-down-up text-muted';
        });
        
        // Sort rows
        rows.sort((a, b) => {
            const aValue = a.children[column].textContent.trim();
            const bValue = b.children[column].textContent.trim();
            
            // Try to parse as numbers
            const aNum = parseFloat(aValue.replace(/[^0-9.-]/g, ''));
            const bNum = parseFloat(bValue.replace(/[^0-9.-]/g, ''));
            
            if (!isNaN(aNum) && !isNaN(bNum)) {
                return isAscending ? aNum - bNum : bNum - aNum;
            } else {
                return isAscending ? 
                    aValue.localeCompare(bValue) : 
                    bValue.localeCompare(aValue);
            }
        });
        
        // Update sort indicator
        header.classList.add(isAscending ? 'asc' : 'desc');
        const icon = header.querySelector('i');
        if (icon) {
            icon.className = `bi ${isAscending ? 'bi-arrow-up' : 'bi-arrow-down'}`;
        }
        
        // Reorder DOM
        rows.forEach(row => tbody.appendChild(row));
    }
}

// ==============================================
// Theme Manager (Dark Mode)
// ==============================================
class ThemeManager {
    constructor() {
        this.html = document.documentElement;
        this.toggleButton = document.getElementById('themeToggle');
        this.themeIcon = document.getElementById('themeIcon');
        this.currentTheme = localStorage.getItem('theme') || 'light';
        
        this.init();
    }
    
    init() {
        // Apply saved theme
        this.applyTheme(this.currentTheme);
        
        // Bind toggle button
        if (this.toggleButton) {
            this.toggleButton.addEventListener('click', () => this.toggleTheme());
        }
        
        // Listen for system theme changes
        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                if (!localStorage.getItem('theme')) {
                    this.applyTheme(e.matches ? 'dark' : 'light');
                }
            });
        }
    }
    
    toggleTheme() {
        const newTheme = this.currentTheme === 'light' ? 'dark' : 'light';
        this.applyTheme(newTheme);
        localStorage.setItem('theme', newTheme);
    }
    
    applyTheme(theme) {
        this.currentTheme = theme;
        this.html.setAttribute('data-theme', theme);
        
        // Update icon
        if (this.themeIcon) {
            this.themeIcon.className = theme === 'dark' ? 'bi bi-sun' : 'bi bi-moon';
        }
        
        // Add transition effect
        this.html.style.transition = 'background-color 0.3s ease, color 0.3s ease';
        setTimeout(() => {
            this.html.style.transition = '';
        }, 300);
    }
}

// ==============================================
// Keyboard Shortcuts
// ==============================================
class KeyboardShortcuts {
    constructor() {
        this.shortcuts = new Map();
        this.init();
    }
    
    init() {
        // Register default shortcuts
        this.register('ctrl+n', () => {
            const newButton = document.querySelector('a[href*="/new"]');
            if (newButton) newButton.click();
        });
        
        this.register('escape', () => {
            // Close modals
            const modals = document.querySelectorAll('.modal.show');
            modals.forEach(modal => {
                const closeBtn = modal.querySelector('.btn-close');
                if (closeBtn) closeBtn.click();
            });
        });
        
        this.register('/', () => {
            const searchInput = document.querySelector('input[type="search"]');
            if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        });
        
        document.addEventListener('keydown', (e) => this.handleKeydown(e));
    }
    
    register(shortcut, callback) {
        this.shortcuts.set(shortcut.toLowerCase(), callback);
    }
    
    handleKeydown(e) {
        const key = this.getKeyString(e);
        const callback = this.shortcuts.get(key);
        
        if (callback && !this.isTyping(e)) {
            e.preventDefault();
            callback(e);
        }
    }
    
    getKeyString(e) {
        const parts = [];
        if (e.ctrlKey) parts.push('ctrl');
        if (e.altKey) parts.push('alt');
        if (e.shiftKey) parts.push('shift');
        parts.push(e.key.toLowerCase());
        return parts.join('+');
    }
    
    isTyping(e) {
        const activeElement = document.activeElement;
        const typingElements = ['input', 'textarea', 'select'];
        const isEditable = activeElement.contentEditable === 'true';
        
        return typingElements.includes(activeElement.tagName.toLowerCase()) || isEditable;
    }
}

// ==============================================
// Application Initialization
// ==============================================
class App {
    constructor() {
        this.components = new Map();
        this.init();
    }
    
    init() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.initializeComponents());
        } else {
            this.initializeComponents();
        }
    }
    
    initializeComponents() {
        try {
            // Initialize core components
            this.components.set('navigation', new MobileNavigation());
            this.components.set('forms', new FormEnhancer());
            this.components.set('toasts', new ToastManager());
            this.components.set('tables', new TableEnhancer());
            this.components.set('shortcuts', new KeyboardShortcuts());
            this.components.set('theme', new ThemeManager());
            
            // Convert existing flash messages to toasts
            this.convertFlashMessages();
            
            // Add loading states to buttons
            this.enhanceButtons();
            
            // Initialize Bootstrap tooltips
            this.initTooltips();
            
            console.log('✅ Symphony Project initialized successfully');
            
        } catch (error) {
            console.error('❌ Error initializing Symphony Project:', error);
        }
    }
    
    convertFlashMessages() {
        const alerts = document.querySelectorAll('.alert');
        const toastManager = this.components.get('toasts');
        
        alerts.forEach(alert => {
            const messageEl = alert.querySelector('.alert-message');
            const message = (messageEl ? messageEl.textContent : alert.textContent).trim();
            let type = 'info';
            
            if (alert.classList.contains('alert-success')) type = 'success';
            else if (alert.classList.contains('alert-danger')) type = 'error';
            else if (alert.classList.contains('alert-warning')) type = 'warning';
            
            toastManager.show(message, type);
            alert.remove();
        });
    }
    
    initTooltips() {
        const tooltipTriggers = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        tooltipTriggers.forEach(el => new bootstrap.Tooltip(el));
    }
    
    enhanceButtons() {
        const buttons = document.querySelectorAll('.btn');
        buttons.forEach(button => {
            if (!button.classList.contains('btn-close')) {
                button.addEventListener('click', () => {
                    if (button.type === 'submit' || button.classList.contains('btn-danger')) {
                        LoadingManager.show(button);
                    }
                });
            }
        });
    }
    
    getComponent(name) {
        return this.components.get(name);
    }
}

// Initialize the application
const app = new App();

// Make components globally available
window.Symphony = {
    app,
    Toast: app.getComponent('toasts'),
    Loading: LoadingManager
};

// Export for modules
export default app;