/**
 * E-LIBRARY ADMIN PANEL - MAIN JAVASCRIPT
 * Handles layout interactions, sidebar toggle, modal popups, and DOM manipulation.
 */

document.addEventListener('DOMContentLoaded', () => {
    initSidebarToggle();
    initMobileResponsiveNav();
});

/**
 * Handles sidebar collapse and expand toggle functionality
 */
function initSidebarToggle() {
    const toggleBtn = document.getElementById('toggleSidebarBtn');
    const sidebar = document.querySelector('.sidebar');
    
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            if (window.innerWidth <= 992) {
                sidebar.classList.toggle('mobile-open');
            } else {
                sidebar.classList.toggle('collapsed');
            }
        });
    }
}

/**
 * Closes mobile sidebar when clicking outside on smaller screens
 */
function initMobileResponsiveNav() {
    document.addEventListener('click', (e) => {
        const sidebar = document.querySelector('.sidebar');
        const toggleBtn = document.getElementById('toggleSidebarBtn');

        if (window.innerWidth <= 992 && sidebar && sidebar.classList.contains('mobile-open')) {
            if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                sidebar.classList.remove('mobile-open');
            }
        }
    });
}
