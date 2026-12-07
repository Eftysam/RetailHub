/**
 * RetailHub - Customer Storefront JavaScript
 */
document.addEventListener('DOMContentLoaded', () => {
    // Auto-dismiss non-error flash alerts smoothly after 5 seconds
    document.querySelectorAll('.rh-flash-container .alert-success, .rh-flash-container .alert-info').forEach((alertEl) => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
            bsAlert.close();
        }, 5000);
    });
});
