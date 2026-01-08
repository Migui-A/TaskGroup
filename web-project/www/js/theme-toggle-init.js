// theme-toggle-init.js
// Este archivo asegura que ThemeToggle se inicialice correctamente en modo SPA
// y reatacha listeners tras cambios de vista si es necesario.

import '../js/theme-toggle.js';

// Si Fronty.js destruye y vuelve a crear el DOM del botón, reatachamos listeners.
// Observamos cambios en el DOM para reatachar listeners si aparecen nuevos botones.

function reattachThemeToggleListeners() {
  if (window.themeToggle && typeof window.themeToggle.attachListeners === 'function') {
    window.themeToggle.attachListeners();
  }
}

// Observador de mutaciones para detectar cambios en el DOM (SPA)
const observer = new MutationObserver(() => {
  reattachThemeToggleListeners();
});

observer.observe(document.body, { childList: true, subtree: true });

// Inicial attach (por si el botón ya está en el DOM al cargar)
reattachThemeToggleListeners();

// Exponemos para debug
window.reattachThemeToggleListeners = reattachThemeToggleListeners;
