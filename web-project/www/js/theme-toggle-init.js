/**
 * theme-toggle-init.js
 * 
 * Inicializa el módulo de cambio de tema (claro/oscuro) y reatacha listeners
 * si Fronty.js modifica el DOM en la SPA.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

import '../js/theme-toggle.js';

// Si Fronty.js destruye y vuelve a crear el DOM del botón, reatachamos listeners.
// Observamos cambios en el DOM para reatachar listeners si aparecen nuevos botones.
function reattachThemeToggleListeners() {
  if (window.themeToggle && typeof window.themeToggle.attachListeners === 'function') {
    window.themeToggle.attachListeners();
  }
}

// Observador de mutaciones para detectar cambios en el DOM
const observer = new MutationObserver(() => {
  reattachThemeToggleListeners();
});

observer.observe(document.body, { childList: true, subtree: true });

// Inicializamos al cargar el script
reattachThemeToggleListeners();

// Exponemos la función para uso externo si es necesario
window.reattachThemeToggleListeners = reattachThemeToggleListeners;
