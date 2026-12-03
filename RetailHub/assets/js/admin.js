/**
 * RetailHub - Admin Dashboard JavaScript
 */
document.addEventListener('DOMContentLoaded', () => {
    // Confirmation prompt for destructive actions
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (event) => {
            const message = el.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
});

/**
 * Format numeric values in Bangladeshi Taka (৳) for Chart.js ticks and tooltips.
 */
window.rhFormatBDT = function (value) {
    const num = Number(value || 0);
    return '৳' + num.toLocaleString('en-US', { maximumFractionDigits: 2 });
};

