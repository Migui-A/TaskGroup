/**
 * DashboardModel.js
 * 
 * Modelo para la vista de dashboard
 * Extiende Fronty.Model y gestiona estado de proyectos, usuario, categorías
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

class DashboardModel extends Fronty.Model {
    constructor() {
        super('DashboardModel');
        this.projects = [];
        this.user = { id: null, username: '', email: '' };
        this.categories = [];
        this.currentLanguage = this.detectLanguage();
        this.filterCategory = 'all';
        this.isLoading = false;
        this.errors = {};
        this.showProjectModal = false;
        this.showProfileModal = false;
    }

    /**
     * Detecta el idioma actual desde sessionStorage, por defecto 'es'
     * @returns {string} Idioma actual
     */
    detectLanguage() {
        return sessionStorage.getItem('language') || 'es';
    }

    /**
     * Establece los datos de proyectos y categorías en el modelo
     * @param {Array} projects - Lista de proyectos
     * @param {Array} categories - Lista de categorías
     */
    setProjectsData(projects, categories) {
        this.set(m => {
            m.projects = projects;
            m.categories = categories;
        });
    }

    /**
     * Establece los datos del usuario en el modelo
     * @param {Object} user - Datos del usuario
     */
    setUserData(user) {
        this.set(m => {
            m.user = user;
        });
    }

    /**
     * Cambia el estado de carga del modelo
     * @param {boolean} loading - True si está cargando, false si no
     */
    setLoading(loading) {
        this.set(m => { m.isLoading = loading; });
    }

    /**
     * Establece la categoría de filtro actual
     * @param {string} category - Categoría seleccionada
     */
    setFilterCategory(category) {
        this.set(m => { m.filterCategory = category; });
    }

    /**
     * Cambia el idioma actual del modelo y lo guarda en sessionStorage
     * @param {string} lang - Idioma a establecer
     */
    setLanguage(lang) {
        this.set(m => {
            m.currentLanguage = lang;
            sessionStorage.setItem('language', lang);
        });
    }

    /**
     * Muestra u oculta el modal de proyecto
     * @param {boolean} show - True para mostrar, false para ocultar
     */
    toggleProjectModal(show) {
        this.set(m => { m.showProjectModal = show; });
    }

    /**
     * Muestra u oculta el modal de perfil
     * @param {boolean} show - True para mostrar, false para ocultar
     */
    toggleProfileModal(show) {
        this.set(m => { m.showProfileModal = show; });
    }

    /**
     * Establece los errores en el modelo
     * @param {Object} errors - Objeto con los errores
     */
    setErrors(errors) {
        this.set(m => { m.errors = errors; });
    }
}

export default DashboardModel;
