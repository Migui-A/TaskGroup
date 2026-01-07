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

    detectLanguage() {
        return sessionStorage.getItem('language') || 'es';
    }

    setView(view) {
        this.set(m => {
            m.currentView = view;
            m.errors.login = null;
            m.errors.register = { username: null, email: null, password: null };
        });
    }

    setLanguage(lang) {
        this.set(m => {
            m.currentLanguage = lang;
            sessionStorage.setItem('language', lang);
        });
    }

    setLoading(loading) {
        this.set(m => { m.isLoading = loading; });
    }

    // Mantengo estas por compatibilidad, aunque no forzamos re-render de errores en templates
    setLoginError(error) {
        this.set(m => { m.errors.login = error; });
    }
    setRegisterErrors(errors) {
        this.set(m => {
            m.errors.register = {
                username: errors.username || null,
                email: errors.email || null,
                password: errors.password || null
            };
        });
    }
    clearErrors() {
        this.set(m => {
            m.errors.login = null;
            m.errors.register = { username: null, email: null, password: null };
        });
    }
    
    clearMessages() {
        // Alias for clearErrors for consistency with other components
        this.clearErrors();
    }
}

export default IndexModel;
