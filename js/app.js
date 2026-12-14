'use strict';
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('[data-toggle-sidebar]');
    const sidebar = document.querySelector('#sidebar');
    const close = () => {
        document.body.classList.remove('sidebar-open');
        toggle?.setAttribute('aria-expanded', 'false');
        toggle?.setAttribute('aria-label', 'Abrir menú');
        if (sidebar && window.matchMedia('(max-width: 960px)').matches) sidebar.inert = true;
    };
    if (sidebar && window.matchMedia('(max-width: 960px)').matches) sidebar.inert = true;
    toggle?.addEventListener('click', () => {
        const isOpen = document.body.classList.toggle('sidebar-open');
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Cerrar menú' : 'Abrir menú');
        if (sidebar) sidebar.inert = !isOpen;
        if (isOpen) sidebar?.querySelector('a')?.focus();
    });
    document.querySelector('[data-close-sidebar]')?.addEventListener('click', () => {
        close();
        toggle?.focus();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
            close();
            toggle?.focus();
        }
    });
    window.matchMedia('(max-width: 960px)').addEventListener('change', (event) => {
        close();
        if (sidebar) sidebar.inert = event.matches;
    });
});
