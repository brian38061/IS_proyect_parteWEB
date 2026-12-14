'use strict';
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('[data-toggle-password]');
    const input = document.getElementById('password');
    toggle?.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(visible));
        toggle.setAttribute('aria-label', visible ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });
});
