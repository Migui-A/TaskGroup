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

    detectLanguage() {
        return sessionStorage.getItem('language') || 'es';
    }

    setProjectsData(projects, categories) {
        this.set(m => {
            m.projects = projects;
            m.categories = categories;
        });
    }

    setUserData(user) {
        this.set(m => {
            m.user = user;
        });
    }

    setLoading(loading) {
        this.set(m => { m.isLoading = loading; });
    }

    setFilterCategory(category) {
        this.set(m => { m.filterCategory = category; });
    }

    setLanguage(lang) {
        this.set(m => {
            m.currentLanguage = lang;
            sessionStorage.setItem('language', lang);
        });
    }

    toggleProjectModal(show) {
        this.set(m => { m.showProjectModal = show; });
    }

    toggleProfileModal(show) {
        this.set(m => { m.showProfileModal = show; });
    }

    setErrors(errors) {
        this.set(m => { m.errors = errors; });
    }
}

export default DashboardModel;
