/**
 * OPTIMIZED JAVASCRIPT BUNDLE - Grazuri Loan System
 * Performance-focused, Modern, Efficient
 */

(function() {
    'use strict';

    // ========================================
    // PERFORMANCE UTILITIES
    // ========================================

    /**
     * Debounce function for performance
     */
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

    /**
     * Lazy load images
     */
    function lazyLoadImages() {
        const images = document.querySelectorAll('img[data-src]');
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    imageObserver.unobserve(img);
                }
            });
        });

        images.forEach(img => imageObserver.observe(img));
    }

    /**
     * Show loading spinner
     */
    function showLoading(element) {
        const spinner = document.createElement('div');
        spinner.className = 'spinner';
        spinner.id = 'loading-spinner';
        element.appendChild(spinner);
    }

    /**
     * Hide loading spinner
     */
    function hideLoading() {
        const spinner = document.getElementById('loading-spinner');
        if (spinner) {
            spinner.remove();
        }
    }

    // ========================================
    // DATATABLE OPTIMIZATION
    // ========================================

    /**
     * Initialize DataTables with server-side processing
     */
    window.initOptimizedDataTable = function(tableId, ajaxUrl) {
        if (typeof $.fn.DataTable === 'undefined') {
            console.warn('DataTables not loaded');
            return;
        }

        return $('#' + tableId).DataTable({
            processing: true,
            serverSide: true,
            ajax: ajaxUrl || null,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            language: {
                processing: '<div class="spinner"></div>',
                search: '_INPUT_',
                searchPlaceholder: 'Search records...',
                lengthMenu: 'Show _MENU_ entries',
                info: 'Showing _START_ to _END_ of _TOTAL_ entries',
                infoEmpty: 'No entries available',
                infoFiltered: '(filtered from _MAX_ total entries)',
                paginate: {
                    first: '«',
                    previous: '‹',
                    next: '›',
                    last: '»'
                }
            },
            dom: '<"row"<"col-sm-6"l><"col-sm-6"f>>rtip',
            responsive: true,
            autoWidth: false,
            deferRender: true,
            order: [[0, 'desc']]
        });
    };

    /**
     * Initialize client-side DataTable (for small datasets)
     */
    window.initClientDataTable = function(tableId) {
        if (typeof $.fn.DataTable === 'undefined') {
            console.warn('DataTables not loaded');
            return;
        }

        return $('#' + tableId).DataTable({
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            language: {
                search: '_INPUT_',
                searchPlaceholder: 'Search records...',
                lengthMenu: 'Show _MENU_ entries'
            },
            responsive: true,
            autoWidth: false,
            order: [[0, 'desc']]
        });
    };

    // ========================================
    // FORM ENHANCEMENTS
    // ========================================

    /**
     * Form validation helper
     */
    window.validateForm = function(formId) {
        const form = document.getElementById(formId);
        if (!form) return false;

        const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
        let isValid = true;

        inputs.forEach(input => {
            if (!input.value.trim()) {
                input.classList.add('is-invalid');
                isValid = false;
            } else {
                input.classList.remove('is-invalid');
            }
        });

        return isValid;
    };

    /**
     * Auto-save form data to localStorage
     */
    window.enableAutoSave = function(formId) {
        const form = document.getElementById(formId);
        if (!form) return;

        // Load saved data
        const savedData = localStorage.getItem('form_' + formId);
        if (savedData) {
            const data = JSON.parse(savedData);
            Object.keys(data).forEach(key => {
                const input = form.querySelector('[name="' + key + '"]');
                if (input) input.value = data[key];
            });
        }

        // Save on change
        const saveForm = debounce(() => {
            const formData = new FormData(form);
            const data = {};
            formData.forEach((value, key) => {
                data[key] = value;
            });
            localStorage.setItem('form_' + formId, JSON.stringify(data));
        }, 1000);

        form.addEventListener('input', saveForm);
    };

    // ========================================
    // AJAX UTILITIES
    // ========================================

    /**
     * Modern fetch wrapper with error handling
     */
    window.fetchData = async function(url, options = {}) {
        try {
            showLoading(document.body);
            const response = await fetch(url, {
                ...options,
                headers: {
                    'Content-Type': 'application/json',
                    ...options.headers
                }
            });

            if (!response.ok) {
                throw new Error('Network response was not ok');
            }

            const data = await response.json();
            hideLoading();
            return data;
        } catch (error) {
            hideLoading();
            console.error('Fetch error:', error);
            showNotification('Error loading data. Please try again.', 'danger');
            throw error;
        }
    };

    // ========================================
    // NOTIFICATION SYSTEM
    // ========================================

    /**
     * Show toast notification
     */
    window.showNotification = function(message, type = 'info', duration = 3000) {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} notification-toast`;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            animation: slideIn 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        `;
        notification.innerHTML = `
            <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
            ${message}
        `;

        document.body.appendChild(notification);

        setTimeout(() => {
            notification.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => notification.remove(), 300);
        }, duration);
    };

    // Add animation styles
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(400px); opacity: 0; }
        }
    `;
    document.head.appendChild(style);

    // ========================================
    // CHART OPTIMIZATION
    // ========================================

    /**
     * Lazy load charts when visible
     */
    window.lazyLoadChart = function(chartId, chartConfig) {
        const chartElement = document.getElementById(chartId);
        if (!chartElement) return;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    if (typeof AmCharts !== 'undefined') {
                        AmCharts.makeChart(chartId, chartConfig);
                    }
                    observer.unobserve(entry.target);
                }
            });
        });

        observer.observe(chartElement);
    };

    // ========================================
    // PERFORMANCE MONITORING
    // ========================================

    /**
     * Log page load performance
     */
    function logPerformance() {
        if (window.performance && window.performance.timing) {
            const timing = window.performance.timing;
            const loadTime = timing.loadEventEnd - timing.navigationStart;
            const domReady = timing.domContentLoadedEventEnd - timing.navigationStart;
            
            console.log('Page Performance:');
            console.log('- DOM Ready:', domReady + 'ms');
            console.log('- Full Load:', loadTime + 'ms');
        }
    }

    // ========================================
    // INITIALIZATION
    // ========================================

    document.addEventListener('DOMContentLoaded', function() {
        // Initialize lazy loading
        lazyLoadImages();

        // Log performance
        window.addEventListener('load', logPerformance);

        // Initialize tooltips if Bootstrap is loaded
        if (typeof $().tooltip === 'function') {
            $('[data-toggle="tooltip"]').tooltip();
        }

        // Initialize popovers if Bootstrap is loaded
        if (typeof $().popover === 'function') {
            $('[data-toggle="popover"]').popover();
        }

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });

        // Auto-hide alerts after 5 seconds
        document.querySelectorAll('.alert:not(.alert-permanent)').forEach(alert => {
            setTimeout(() => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        });

        // Add loading state to forms
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Processing...';
                }
            });
        });

        // Optimize select2 if loaded
        if (typeof $.fn.select2 === 'function') {
            $('.select2').select2({
                theme: 'bootstrap',
                width: '100%'
            });
        }

        console.log('✓ Optimized bundle loaded successfully');
    });

    // ========================================
    // CACHE MANAGEMENT
    // ========================================

    /**
     * Simple cache implementation
     */
    window.CacheManager = {
        set: function(key, value, ttl = 300000) { // 5 minutes default
            const item = {
                value: value,
                expiry: Date.now() + ttl
            };
            localStorage.setItem('cache_' + key, JSON.stringify(item));
        },

        get: function(key) {
            const itemStr = localStorage.getItem('cache_' + key);
            if (!itemStr) return null;

            const item = JSON.parse(itemStr);
            if (Date.now() > item.expiry) {
                localStorage.removeItem('cache_' + key);
                return null;
            }
            return item.value;
        },

        clear: function() {
            Object.keys(localStorage).forEach(key => {
                if (key.startsWith('cache_')) {
                    localStorage.removeItem(key);
                }
            });
        }
    };

})();
