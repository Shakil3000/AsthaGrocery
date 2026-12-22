/**
 * Astha Grocery - Admin Panel UI Helpers
 */
(function () {
    'use strict';

    document.addEventListener('click', (event) => {
        const closeBtn = event.target.closest('.alert-close');
        if (closeBtn) {
            const alert = closeBtn.closest('.alert');
            if (alert) alert.remove();
        }

        const confirmBtn = event.target.closest('[data-confirm]');
        if (confirmBtn && !window.confirm(confirmBtn.getAttribute('data-confirm') || 'Confirm action?')) {
            event.preventDefault();
        }
    });
})();
