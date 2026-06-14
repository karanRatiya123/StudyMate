// theme.js - Handles theme switching and persistence
(function() {
    // Check for saved theme preference or use system preference
    const savedTheme = localStorage.getItem('theme');
    const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    // Apply theme on load
    if (savedTheme === 'dark' || (!savedTheme && systemPrefersDark)) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }

    // Export toggle function to window
    window.toggleTheme = function() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        
        // Update toggle button text/icon if it exists
        const btn = document.getElementById('themeToggle');
        if (btn) {
            // Using Unicode escapes for Sun (\u2600) and Moon (\uD83C\uDF19) emojis
            btn.innerHTML = isDark ? '\u2600\uFE0F' : '\uD83C\uDF19';
        }
    };

    // Update button icon on page load
    window.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('themeToggle');
        if (btn) {
            const isDark = document.documentElement.classList.contains('dark');
            btn.innerHTML = isDark ? '\u2600\uFE0F' : '\uD83C\uDF19';
            btn.addEventListener('click', window.toggleTheme);
        }

        // --- Mobile Drawer Toggle Logic ---
        const menuToggle = document.getElementById('menuToggle');
        const drawerClose = document.getElementById('drawerClose');
        const drawerBackdrop = document.getElementById('drawerBackdrop');
        const mobileDrawer = document.getElementById('mobileDrawer');

        if (menuToggle && mobileDrawer) {
            const closeDrawer = () => {
                mobileDrawer.classList.remove('active');
                document.body.style.overflow = ''; // restore scroll
            };

            menuToggle.addEventListener('click', () => {
                mobileDrawer.classList.add('active');
                document.body.style.overflow = 'hidden'; // disable background scroll
            });

            if (drawerClose) drawerClose.addEventListener('click', closeDrawer);
            if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeDrawer);
        }
    });
})();
