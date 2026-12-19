(function () {
    'use strict';

    function applyAuthTheme(mode) {
        var isLight = mode === 'light';
        document.documentElement.classList.toggle('light-mode', isLight);

        var icon = document.getElementById('authThemeIcon');
        var text = document.getElementById('authThemeText');
        var button = document.getElementById('authThemeToggle');

        if (icon) {
            icon.className = isLight ? 'fas fa-moon' : 'fas fa-sun';
        }
        if (text) {
            text.textContent = isLight ? 'Dark' : 'Light';
        }
        if (button) {
            button.setAttribute('title', isLight ? 'Switch to dark theme' : 'Switch to light theme');
            button.setAttribute('aria-label', isLight ? 'Switch to dark theme' : 'Switch to light theme');
        }
    }

    window.toggleStaffAuthTheme = function () {
        var isLight = document.documentElement.classList.contains('light-mode');
        var mode = isLight ? 'dark' : 'light';
        try {
            localStorage.setItem('portal_theme', mode);
        } catch (e) {}
        applyAuthTheme(mode);
    };

    function initAuthTheme() {
        var saved = 'dark';
        try {
            saved = localStorage.getItem('portal_theme') || 'dark';
        } catch (e) {}
        applyAuthTheme(saved);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAuthTheme);
    } else {
        initAuthTheme();
    }
})();
