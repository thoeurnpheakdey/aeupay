import './bootstrap';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

const savedTheme = localStorage.getItem('admin_theme');
const applyTheme = (theme) => {
    const dark = theme === 'dark';
    document.documentElement.dataset.bsTheme = dark ? 'dark' : 'light';
    document.body?.classList.toggle('dark-mode', dark);
    const toggle = document.getElementById('theme-toggle');
    if (toggle) {
        toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
        toggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        toggle.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
    }
};

applyTheme(savedTheme === 'dark' ? 'dark' : 'light');

document.addEventListener('DOMContentLoaded', () => {
    applyTheme(localStorage.getItem('admin_theme') === 'dark' ? 'dark' : 'light');
    document.getElementById('theme-toggle')?.addEventListener('click', () => {
        const theme = document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark';
        localStorage.setItem('admin_theme', theme);
        applyTheme(theme);
    });
});
