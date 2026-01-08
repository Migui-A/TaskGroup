class ThemeToggle {
    constructor() {
        this.storageKey = '__taskgroup_theme__';
        this.init();
    }

    init() {
        const savedTheme = localStorage.getItem(this.storageKey);
        const systemPreference = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        const theme = savedTheme || systemPreference;
        
        this.setTheme(theme);
        this.attachListeners(); // Llamará a attachListeners para adjuntar los eventos
    }

    setTheme(theme) {
        const htmlElement = document.documentElement;
        htmlElement.setAttribute('data-theme', theme);
        localStorage.setItem(this.storageKey, theme);
        this.updateButtonState(theme);
    }

    toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        this.setTheme(newTheme);
    }

    updateButtonState(theme) {
        const buttons = document.querySelectorAll('.theme-toggle-btn');
        buttons.forEach(btn => {
            btn.setAttribute('data-theme', theme);
            // La lógica del ícono se maneja con CSS basado en [data-theme="dark"]
            
            // Actualizar el atributo title para accesibilidad
            if (theme === 'dark') {
                btn.title = 'Cambiar a modo claro';
            } else {
                btn.title = 'Cambiar a modo oscuro';
            }
        });
    }

    // ⭐ CORRECCIÓN: Eliminamos document.addEventListener('DOMContentLoaded')
    // para que los listeners se adjunten inmediatamente.
    attachListeners() {
        const buttons = document.querySelectorAll('.theme-toggle-btn');
        buttons.forEach(btn => {
            // Evita duplicar listeners usando un flag en el botón
            if (!btn._themeListenerAttached) {
                btn.addEventListener('click', () => this.toggleTheme());
                btn._themeListenerAttached = true;
            }
        });
    }
}

// Instancia global y protección contra listeners duplicados
if (!window.themeToggle) {
    window.themeToggle = new ThemeToggle();
} else {
    window.themeToggle.attachListeners();
}