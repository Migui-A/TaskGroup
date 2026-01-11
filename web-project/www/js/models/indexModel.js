/**
 * indexModel.js
 * 
 * Modelo para la vista de autenticación (login/register)
 * Extiende Fronty.Model y gestiona el estado de autenticación
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

class IndexModel extends Fronty.Model {
    constructor() {
        super('IndexModel');
        this.currentView = 'login';
        this.currentLanguage = this.detectLanguage();
        this.errors = {
            login: null,
            register: { username: null, email: null, password: null }
        };
        this.isLoading = false;
    }

    /**
     * Detecta el idioma actual desde sessionStorage, por defecto 'es'.
     * @returns {string} Idioma actual ('es', 'en', etc.)
     */
    detectLanguage() {
        return sessionStorage.getItem('language') || 'es';
    }
    /**
     * Cambia la vista actual (login, registro, etc.) y limpia los errores.
     * @param {string} view Vista a mostrar ('login', 'register', ...)
     */
    setView(view) {
        this.set(m => {
            m.currentView = view;
            m.errors.login = null;
            m.errors.register = { username: null, email: null, password: null };
        });
    }

    /**
     * Cambia el idioma actual y lo guarda en sessionStorage.
     * @param {string} lang Idioma a establecer ('es', 'en', ...)
     */
    setLanguage(lang) {
        this.set(m => {
            m.currentLanguage = lang;
            sessionStorage.setItem('language', lang);
        });
    }

    /**
     * Cambia el estado de carga del modelo.
     * @param {boolean} loading True si está cargando, false si no
     */
    setLoading(loading) {
        this.set(m => { m.isLoading = loading; });
    }

    /**
     * Establece el error de login en el modelo.
     * @param {string|null} error Mensaje de error de login
     */
    setLoginError(error) {
        this.set(m => { m.errors.login = error; });
    }

    /**
     * Establece los errores de registro en el modelo.
     * @param {Object} errors Errores de registro (username, email, password)
     */
    setRegisterErrors(errors) {
        this.set(m => {
            m.errors.register = {
                username: errors.username || null,
                email: errors.email || null,
                password: errors.password || null
            };
        });
    }

    /**
     * Limpia todos los errores de login y registro en el modelo.
     */
    clearErrors() {
        this.set(m => {
            m.errors.login = null;
            m.errors.register = { username: null, email: null, password: null };
        });
    }
    
    /**
     * Limpia todos los mensajes del modelo.
     */
    clearMessages() {
        this.clearErrors();
    }
}

export default IndexModel;
