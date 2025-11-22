/**
 * Professional Toast Notification System for Laravel
 * Uses Bootstrap 4/5 and jQuery
 * Author: BLACKBOXAI
 */

class Toast {
    constructor() {
        this.container = null;
        this.init();
    }

    init() {
        // Create container if it doesn't exist
        if (!$('#toast-container').length) {
            $('body').append(`
                <div id="toast-container" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
                    <div id="toast-stack" class="toast-stack"></div>
                </div>
            `);
        }
        this.container = $('#toast-stack');
    }

    /**
     * Show a toast notification
     * @param {string} message - The message to display
     * @param {string} type - Type: 'success', 'error', 'warning', 'info'
     * @param {number} duration - Duration in milliseconds (default: 5000)
     * @param {string} title - Optional title
     */
    show(message, type = 'info', duration = 5000, title = null) {
        const toastId = 'toast-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
        const icon = this.getIcon(type);
        const bgClass = this.getBgClass(type);

        const toastHtml = `
            <div id="${toastId}" class="toast ${bgClass} text-white border-0" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="${duration}">
                <div class="toast-header ${bgClass} text-white">
                    <i class="${icon} me-2"></i>
                    <strong class="me-auto">${title || this.getDefaultTitle(type)}</strong>
                    <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">
                    ${message}
                </div>
            </div>
        `;

        this.container.append(toastHtml);

        const $toast = $(`#${toastId}`);

        // Initialize Bootstrap toast
        const bsToast = new bootstrap.Toast($toast[0], {
            autohide: duration > 0,
            delay: duration
        });

        // Show the toast
        bsToast.show();

        // Remove from DOM after hiding
        $toast.on('hidden.bs.toast', function() {
            $(this).remove();
        });

        return toastId;
    }

    /**
     * Show success toast
     */
    success(message, duration = 5000, title = null) {
        return this.show(message, 'success', duration, title);
    }

    /**
     * Show error toast
     */
    error(message, duration = 7000, title = null) {
        return this.show(message, 'error', duration, title);
    }

    /**
     * Show warning toast
     */
    warning(message, duration = 6000, title = null) {
        return this.show(message, 'warning', duration, title);
    }

    /**
     * Show info toast
     */
    info(message, duration = 5000, title = null) {
        return this.show(message, 'info', duration, title);
    }

    /**
     * Get icon class for toast type
     */
    getIcon(type) {
        const icons = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-triangle',
            warning: 'fas fa-exclamation-circle',
            info: 'fas fa-info-circle'
        };
        return icons[type] || icons.info;
    }

    /**
     * Get background class for toast type
     */
    getBgClass(type) {
        const classes = {
            success: 'bg-success',
            error: 'bg-danger',
            warning: 'bg-warning',
            info: 'bg-primary'
        };
        return classes[type] || classes.info;
    }

    /**
     * Get default title for toast type
     */
    getDefaultTitle(type) {
        const titles = {
            success: 'Success',
            error: 'Error',
            warning: 'Warning',
            info: 'Information'
        };
        return titles[type] || titles.info;
    }

    /**
     * Clear all toasts
     */
    clear() {
        this.container.find('.toast').each(function() {
            $(this).toast('hide');
        });
    }
}

// Global toast instance
const toast = new Toast();

// Make it globally available
window.toast = toast;

// jQuery integration for backward compatibility
$.toast = function(message, type, duration, title) {
    return toast.show(message, type, duration, title);
};

// Export for ES6 modules if needed
if (typeof module !== 'undefined' && module.exports) {
    module.exports = Toast;
}
