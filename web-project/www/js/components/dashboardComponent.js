/**
 * DashboardComponent.js
 * 
 * Componente principal para el dashboard
 * Extiende Fronty.ModelComponent y usa DashboardModel
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

import DashboardModel from '../models/dashboardModel.js';

// Variable global para evitar registrar múltiples listeners de documento entre instancias
let dashboardGlobalListenersRegistered = false;


class DashboardComponent extends Fronty.ModelComponent {
    /**
     * Constructor del componente DashboardComponent.
     * Inicializa el modelo, los templates y los listeners globales.
     * @param {string} htmlNodeId - ID del nodo HTML donde se renderiza el componente.
     */
    constructor(htmlNodeId) {
        const model = new DashboardModel();
        let self;
        super(function (m) { return self._renderHTML(m); }, model, htmlNodeId);
        self = this;

        this.model = model;
        this.eventListenersRegistered = false;
        this.compiledTemplates = { 
            dashboard: null, 
            projectModal: null, 
            profileModal: null 
        };
        // Registra los listeners globales una sola vez
        this._registerEventListeners();
    }

    /**
     * Registra los listeners globales de eventos (click, submit, change) para el dashboard.
     * Solo se ejecuta una vez por instancia.
     */
    _registerEventListeners() {
        if (this.eventListenersRegistered) return;

        // Delegación global de eventos click
        document.addEventListener('click', (e) => this._handleDelegatedClick(e), true);
        // Delegación global de eventos submit
        document.addEventListener('submit', (e) => this._handleDelegatedSubmit(e), true);
        // Delegación global de eventos change (si es necesario)
        document.addEventListener('change', (e) => this._handleDelegatedChange(e), true);

        // Cierra el selector de idioma al hacer click fuera
        if (!dashboardGlobalListenersRegistered) {
            document.addEventListener('click', (e) => {
                const langSelector = document.querySelector('.language-selector');
                if (langSelector && !langSelector.contains(e.target)) {
                    langSelector.classList.remove('active');
                }
            });
            dashboardGlobalListenersRegistered = true;
        }

        this.eventListenersRegistered = true;
    }

    /**
     * Maneja los eventos click delegados en el documento para distintas acciones del dashboard.
     * @param {Event} e - Evento de click.
     */
    _handleDelegatedClick(e) {
        // Filtro por categoría
        const chip = e.target.closest('.category-chip');
        if (chip) {
            const category = chip.getAttribute('data-category');
            this.model.setFilterCategory(category);
            this._updateCategoryFiltering();
            return;
        }

        // Click en tarjeta de proyecto para navegar al proyecto
        const card = e.target.closest('.project-card');
        if (card && !e.target.closest('button, input, textarea, select, form')) {
            let link = e.target.closest('.project-title-link');
            if (!link) {
                link = card.querySelector('.project-title-link');
            }
            if (link) {
                const projectId = link.getAttribute('data-project-id');
                window.location.hash = `task?id=${projectId}`;
            }
            return;
        }

        // Enlace directo a proyecto
        const projectLink = e.target.closest('.project-title-link');
        if (projectLink) {
            e.preventDefault();
            const projectId = projectLink.getAttribute('data-project-id');
            window.location.hash = `task?id=${projectId}`;
            return;
        }

        // Selector de idioma
        if (e.target.closest('.lang-btn-toggle')) {
            const langSelector = document.querySelector('.language-selector');
            if (langSelector) langSelector.classList.toggle('active');
            return;
        }
        if (e.target.closest('.lang-option')) {
            const opt = e.target.closest('.lang-option');
            const lang = opt.getAttribute('data-lang');
            this._changeLanguage(lang);
            return;
        }

        // Logout de usuario
        if (e.target.closest('#logout-btn')) {
            (async () => {
                try {
                    await fetch('index.php?controller=user&action=logout', {
                        method: 'GET',
                        credentials: 'include'
                    });
                } catch (err) {
                    console.error('Error durante el logout:', err);
                } finally {
                    localStorage.removeItem('currentUser');
                    sessionStorage.clear();
                    window.location.replace(window.location.pathname + 'auth');
                    window.location.reload();
                }
            })();
            return;
        }

        // Alternar visibilidad de contraseña en perfil
        if (e.target.closest('.password-toggle-profile')) {
            const btn = e.target.closest('.password-toggle-profile');
            const input = btn.parentElement.querySelector('input');
            const eyeIcon = btn.querySelector('.eye-icon');
            const eyeOffIcon = btn.querySelector('.eye-off-icon');
            if (input && input.type === 'password') {
                input.type = 'text';
                if (eyeIcon) eyeIcon.style.display = 'none';
                if (eyeOffIcon) eyeOffIcon.style.display = 'block';
            } else if (input) {
                input.type = 'password';
                if (eyeIcon) eyeIcon.style.display = 'block';
                if (eyeOffIcon) eyeOffIcon.style.display = 'none';
            }
            return;
        }

        // Abrir/cerrar modal de proyecto
        if (e.target.closest('#open-new-project-modal')) {
            e.preventDefault();
            e.stopPropagation();
            this.model.toggleProjectModal(true);
            return;
        }
        if (e.target.closest('#close-modal-btn') || e.target.closest('#cancel-btn')) {
            e.preventDefault();
            e.stopPropagation();
            this._hideProjectAlert();
            this.model.toggleProjectModal(false);
            return;
        }
        // Cerrar modal de proyecto al hacer click en overlay
        if (e.target.id === 'modal-overlay') {
            this.model.toggleProjectModal(false);
            return;
        }

        // Abrir/cerrar modal de perfil
        if (e.target.closest('.js-open-profile-modal')) {
            e.preventDefault();
            e.stopPropagation();
            this.model.toggleProfileModal(true);
            return;
        }
        if (e.target.closest('#close-profile-modal-btn') || e.target.closest('#cancel-profile-btn')) {
            e.preventDefault();
            e.stopPropagation();
            this._hideProfileAlert();
            this.model.toggleProfileModal(false);
            return;
        }
        // Cerrar modal de perfil al hacer click en overlay
        if (e.target.id === 'profile-modal') {
            this.model.toggleProfileModal(false);
            return;
        }
    }

    /**
     * Maneja los envíos de formularios delegados (crear proyecto y actualizar perfil).
     * @param {Event} e - Evento de submit.
     */
    _handleDelegatedSubmit(e) {
        const form = e.target.closest('form');
        if (!form) return;
        const formId = form.id;

        // Crear nuevo proyecto
        if (formId === 'project-form') {
            e.preventDefault();
            const name = (form.querySelector('#project-name') || { value: '' }).value.trim();
            const description = (form.querySelector('#project-description') || { value: '' }).value.trim();
            const categoryId = (form.querySelector('#project-category') || { value: '' }).value.trim();

            if (!name) {
                this._showProjectAlert(this._getI18nData().project_name_required || 'El nombre del proyecto es requerido', 'error');
                return;
            }

            this.model.setLoading(true);
            (async () => {
                try {
                    const result = await this._createProjectAPI(name, description, categoryId);
                    if (result.success) {
                        const successMessage = result.message || this._getI18nData().project_created_success || 'Proyecto creado exitosamente';
                        this._showProjectAlert(successMessage, 'success');
                        form.reset();
                        // Espera antes de cerrar el modal y redirigir
                        setTimeout(() => {
                            this.model.toggleProjectModal(false);
                            if (result.data && result.data.project && result.data.project.id) {
                                window.location.hash = `task?id=${result.data.project.id}`;
                            }
                            setTimeout(async () => {
                                this._hideProjectAlert();
                                await this._loadDashboardData();
                            }, 350);
                        }, 2000);
                    } else {
                        let errorMessage = result.message;
                        if (!errorMessage && result.errors) {
                            const firstError = Object.values(result.errors)[0];
                            errorMessage = firstError || 'Error al crear proyecto';
                        }
                        if (!errorMessage) errorMessage = 'Error al crear proyecto';
                        this._showProjectAlert(errorMessage, 'error');
                    }
                } catch (err) {
                    this._showProjectAlert('Error de conexión al crear el proyecto', 'error');
                } finally {
                    this.model.setLoading(false);
                }
            })();

        } else if (formId === 'profile-form') {     // Actualizar perfil de usuario
            e.preventDefault();
            const username = (form.querySelector('#alias-input') || { value: '' }).value.trim();
            const email = (form.querySelector('#email-input') || { value: '' }).value.trim();
            const currentPassword = (form.querySelector('#current-password') || { value: '' }).value;
            const newPassword = (form.querySelector('#new-password') || { value: '' }).value;
            const confirmPassword = (form.querySelector('#confirm-password') || { value: '' }).value;

            const errs = {};
            if (!username) errs.username = 'El alias es requerido';
            if (!email) errs.email = this._getI18nData().email_required || 'El email es requerido';
            if (currentPassword && !newPassword) {
                errs.password = this._getI18nData().new_password_required || 'Debes introducir una nueva contraseña';
            } else if (newPassword && !currentPassword) {
                errs.password = this._getI18nData().current_password_required || 'Debes introducir la contraseña actual';
            } else if (newPassword && newPassword !== confirmPassword) {
                errs.password = this._getI18nData().passwords_do_not_match || 'Las contraseñas no coinciden';
            }

            if (Object.keys(errs).length > 0) {
                this.model.setErrors(errs);
                const firstError = Object.values(errs)[0];
                this._showProfileAlert(firstError, 'error');
                return;
            }

            this.model.setLoading(true);
            (async () => {
                try {
                    const result = await this._updateProfileAPI(username, email, currentPassword, newPassword);
                    if (result.success) {
                        const successMessage = result.message || this._getI18nData().profile_updated_success || 'Perfil actualizado exitosamente';
                        this._showProfileAlert(successMessage, 'success');
                        if (result.data && result.data.user) {
                            this.model.setUserData(result.data.user);
                        }
                        setTimeout(() => {
                            this.model.toggleProfileModal(false);
                            setTimeout(() => {
                                const currentPasswordInput = form.querySelector('#current-password');
                                const newPasswordInput = form.querySelector('#new-password');
                                const confirmPasswordInput = form.querySelector('#confirm-password');
                                if (currentPasswordInput) currentPasswordInput.value = '';
                                if (newPasswordInput) newPasswordInput.value = '';
                                if (confirmPasswordInput) confirmPasswordInput.value = '';
                                this._hideProfileAlert();
                            }, 350);
                        }, 1500);
                    } else {
                        let errorMessage = result.message;
                        if (!errorMessage && result.errors) {
                            const firstError = Object.values(result.errors)[0];
                            errorMessage = firstError || 'Error al actualizar perfil';
                        }
                        if (!errorMessage) errorMessage = 'Error al actualizar perfil';
                        this._showProfileAlert(errorMessage, 'error');
                    }
                } catch (err) {
                    this._showProfileAlert('Error de conexión al actualizar el perfil', 'error');
                } finally {
                    this.model.setLoading(false);
                }
            })();
        }
    }

    /**
     * Maneja los eventos change delegados 
     * @param {Event} e - Evento de change.
     */
    _handleDelegatedChange(e) {
    }
    
    /**
     * Se ejecuta después de renderizar el componente. Actualiza la visibilidad de los modales.
     */
    afterRender() {
        this._updateModalVisibility();
    }

    /**
     * Método que se ejecuta al iniciar el componente. Carga templates y datos del dashboard.
     */
    async onStart() {
        await this._loadTemplates();
        await this._loadDashboardData();
        this.render();
    }

    /**
     * Carga y compila los templates de dashboard y modales usando Handlebars.
     */
    async _loadTemplates() {
        try {
            // Registrar helper para obtener valor con default de 0
            Handlebars.registerHelper('defaultZero', function(value) {
                return value !== undefined && value !== null ? value : 0;
            });

            const dashboardHTML = await (await fetch('templates/dashboard.hbs')).text();
            const projectModalHTML = await (await fetch('templates/modals/project-modal.hbs')).text();
            const profileModalHTML = await (await fetch('templates/modals/profile-modal.hbs')).text();

            this.compiledTemplates.dashboard = Handlebars.compile(dashboardHTML);
            this.compiledTemplates.projectModal = Handlebars.compile(projectModalHTML);
            this.compiledTemplates.profileModal = Handlebars.compile(profileModalHTML);

            Handlebars.registerPartial('dashboard-header', await (await fetch('templates/partials/dashboard-header.hbs')).text());
        } catch (e) {
            console.error('Error cargando los templates del dashboard:', e);
        }
    }

    /**
     * Carga los datos del dashboard (usuario, proyectos, categorías) desde el backend.
     */
    async _loadDashboardData() {
        try {
            // Obtener usuario actual de localStorage
            const currentUserData = localStorage.getItem('currentUser');
            if (!currentUserData) {
                window.location.hash = 'auth';
                return;
            }
            const currentUser = JSON.parse(currentUserData);
            const userId = currentUser.id;
            
            const response = await fetch(`rest/user/${userId}/dashboard`, {
                credentials: 'include'  // Incluir cookies de sesión
            });
            if (!response.ok) {
                if (response.status === 403 || response.status === 401) {
                    // Sesión expirada o no autorizada, limpiar localStorage y redirigir
                    localStorage.removeItem('currentUser');
                    window.location.hash = 'auth';
                    return;
                }
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const result = await response.json();
            
            if (result.success && result.data) {
                const { user, projects, categories } = result.data;
                this.model.setUserData(user);
                this.model.setProjectsData(projects, categories);
            }
        } catch (e) {
            console.error('Error cargando datos del dashboard:', e);
        }
    }

    /**
     * Devuelve los textos internacionalizados y la información de usuario, proyectos y categorías.
     * @returns {Object} Datos de i18n y del dashboard.
     */
    _getI18nData() {
        const i18n = {
            es: {
                project_name_required: 'El nombre del proyecto es requerido',
                project_created_success: 'Proyecto creado exitosamente',
                email_required: 'El email es requerido',
                new_password_required: 'Debes introducir una nueva contraseña',
                current_password_required: 'Debes introducir la contraseña actual',
                passwords_do_not_match: 'Las contraseñas no coinciden',
                profile_updated_success: 'Perfil actualizado exitosamente',
                error_category_required: 'La categoría es obligatoria',
                project_category_invalid: 'La categoría seleccionada no es válida',
                category_development: 'Desarrollo',
                category_design: 'Diseño',
                category_marketing: 'Marketing',
                category_research: 'Investigación',
                category_documentation: 'Documentación',
                category_none: 'Sin categoría',
                my_projects: 'Mis Proyectos',
                your_projects: 'Tus Proyectos',
                manage_projects_with_team: 'Gestiona y colabora en proyectos con tu equipo',
                new_project: 'Nuevo Proyecto',
                all: 'Todas', 
                tasks: 'tareas',
                progress: 'Progreso',
                members: 'miembros',
                no_projects_yet: 'No tienes proyectos aún',
                create_first_project: 'Crea tu primer proyecto para empezar a colaborar con tu equipo.',
                language: 'Idioma',
                spanish: 'Español',
                english: 'English',
                galician: 'Galego',
                enter_project_name: 'Nombre del proyecto',
                project_placeholder: 'Mi nuevo proyecto',
                enter_project_description: 'Descripción del proyecto',
                description_placeholder: 'Descripción detallada del proyecto...',
                select_category: 'Selecciona categoría',
                filter_by_category: 'Filtrar por categoría:',
                cancel: 'Cancelar',
                profile: 'Perfil',
                manage_personal_info: 'Gestiona tu información personal',
                alias_no_spaces: 'Alias sin espacios',
                change_password_optional: 'Cambiar contraseña (opcional)',
                current_password: 'Contraseña actual',
                current_password_placeholder: 'Ingresa tu contraseña actual',
                new_password: 'Nueva contraseña',
                confirm_password: 'Confirmar contraseña',
                repeat_new_password: 'Repite la nueva contraseña',
                save_changes: 'Guardar cambios'
            },
            en: {
                project_name_required: 'Project name is required',
                project_created_success: 'Project created successfully',
                email_required: 'Email is required',
                new_password_required: 'You must enter a new password',
                current_password_required: 'You must enter your current password',
                passwords_do_not_match: 'Passwords do not match',
                profile_updated_success: 'Profile updated successfully',
                error_category_required: 'Category is required',
                project_category_invalid: 'The selected category is invalid',
                category_development: 'Development',
                category_design: 'Design',
                category_marketing: 'Marketing',
                category_research: 'Research',
                category_documentation: 'Documentation',
                category_none: 'No category',
                my_projects: 'My Projects',
                your_projects: 'Your Projects',
                manage_projects_with_team: 'Manage and collaborate on projects with your team',
                new_project: 'New Project',
                all: 'All', 
                tasks: 'tasks',
                progress: 'Progress',
                members: 'members',
                no_projects_yet: 'You have no projects yet',
                create_first_project: 'Create your first project to start collaborating with your team.',
                language: 'Language',
                spanish: 'Spanish',
                english: 'English',
                galician: 'Galego',
                enter_project_name: 'Project name',
                project_placeholder: 'My new project',
                enter_project_description: 'Project description',
                description_placeholder: 'Detailed project description...',
                select_category: 'Select category',
                filter_by_category: 'Filter by category:',
                cancel: 'Cancel',
                profile: 'Profile',
                manage_personal_info: 'Manage your personal information',
                alias_no_spaces: 'Alias without spaces',
                change_password_optional: 'Change password (optional)',
                current_password: 'Current password',
                current_password_placeholder: 'Enter your current password',
                new_password: 'New password',
                confirm_password: 'Confirm password',
                repeat_new_password: 'Repeat new password',
                save_changes: 'Save changes'
            },
            gl: {
                project_name_required: 'O nome do proxecto é obrigatorio',
                project_created_success: 'Proxecto creado correctamente',
                email_required: 'O correo é obrigatorio',
                new_password_required: 'Debes introducir un novo contrasinal',
                current_password_required: 'Debes introducir o contrasinal actual',
                passwords_do_not_match: 'Os contrasinais non coinciden',
                profile_updated_success: 'Perfil actualizado correctamente',
                error_category_required: 'A categoría é obrigatoria',
                project_category_invalid: 'A categoría seleccionada non é válida',
                category_development: 'Desenvolvemento',
                category_design: 'Deseño',
                category_marketing: 'Marketing',
                category_research: 'Investigación',
                category_documentation: 'Documentación',
                category_none: 'Sen categoría',
                my_projects: 'Os meus Proxectos',
                your_projects: 'Os teus Proxectos',
                manage_projects_with_team: 'Xestiona e colabora en proxectos co teu equipo',
                new_project: 'Novo Proxecto',
                all: 'Todos', 
                tasks: 'tarefas',
                progress: 'Progreso',
                members: 'membros',
                no_projects_yet: 'Ainda non tes proxectos',
                create_first_project: 'Crea o teu primeiro proxecto para comezar a colaborar co teu equipo.',
                language: 'Idioma',
                spanish: 'Español',
                english: 'English',
                galician: 'Galego',
                enter_project_name: 'Nome do proxecto',
                project_placeholder: 'O meu novo proxecto',
                enter_project_description: 'Descrición do proxecto',
                description_placeholder: 'Descrición detallada do proxecto...',
                select_category: 'Selecciona categoría',
                filter_by_category: 'Filtrar por categoría:',
                cancel: 'Cancelar',
                profile: 'Perfil',
                manage_personal_info: 'Xestiona a túa información persoal',
                alias_no_spaces: 'Alias sen espazos',
                change_password_optional: 'Cambiar contrasinal (opcional)',
                current_password: 'Contrasinal actual',
                current_password_placeholder: 'Ingresa o teu contrasinal actual',
                new_password: 'Novo contrasinal',
                confirm_password: 'Confirmar contrasinal',
                repeat_new_password: 'Repite o novo contrasinal',
                save_changes: 'Gardar cambios'
            }
        };

        const languages = [
            { code: 'es', name: 'Español', native: 'Español', active: this.model.currentLanguage === 'es' },
            { code: 'en', name: 'English', native: 'English', active: this.model.currentLanguage === 'en' },
            { code: 'gl', name: 'Galego', native: 'Galego', active: this.model.currentLanguage === 'gl' }
        ];

        const categoryColorMap = {
            'Desarrollo': '#3B82F6',
            'Diseño': '#EC4899',
            'Marketing': '#F59E0B',
            'Investigación': '#8B5CF6',
            'Documentación': '#10B981'
        };

        const categoryCountMap = {};
        // Inicializar todas las categorías con 0
        this.model.categories.forEach(cat => {
            categoryCountMap[cat] = 0;
        });
        // Contar proyectos por categoría
        this.model.projects.forEach(p => {
            const cat = p.category_name || 'Sin categoría';
            categoryCountMap[cat] = (categoryCountMap[cat] || 0) + 1;
        });

        // Traducción dinámica para 'All' según idioma
        const allLabel = i18n[this.model.currentLanguage].all || 'All';

        return {
            ...i18n[this.model.currentLanguage],
            all: allLabel,
            languages,
            categoryColorMap,
            categoryCountMap,
            currentLanguageText: i18n[this.model.currentLanguage][this.model.currentLanguage === 'es' ? 'spanish' : this.model.currentLanguage === 'en' ? 'english' : 'galician'],
            user: this.model.user,
            userInitials: this.model.user.username ? this.model.user.username.substring(0, 2).toUpperCase() : '??',
            projects: this.model.projects,
            categories: this.model.categories,
            totalProjects: this.model.projects.length,
            categoryTranslations: {
                'Desarrollo': i18n[this.model.currentLanguage].category_development || 'Desarrollo',
                'Diseño': i18n[this.model.currentLanguage].category_design || 'Diseño',
                'Marketing': i18n[this.model.currentLanguage].category_marketing || 'Marketing',
                'Investigación': i18n[this.model.currentLanguage].category_research || 'Investigación',
                'Documentación': i18n[this.model.currentLanguage].category_documentation || 'Documentación',
                'Sin categoría': i18n[this.model.currentLanguage].category_none || 'Sin categoría'
            },
            filter_by_category: i18n[this.model.currentLanguage].filter_by_category
        };
    }

    /**
     * Renderiza el HTML del dashboard y los modales según el estado actual.
     * @returns {string} HTML generado por los templates.
     */
    _renderHTML() {
        const i18nData = this._getI18nData();
        const dashboardHTML = this.compiledTemplates.dashboard ? this.compiledTemplates.dashboard(i18nData) : '';
        const projectModalHTML = this.compiledTemplates.projectModal ? this.compiledTemplates.projectModal(i18nData) : '';
        const profileModalHTML = this.compiledTemplates.profileModal ? this.compiledTemplates.profileModal(i18nData) : '';

        // Aplica estilos de visibilidad directamente a los modales
        const projectModalWithStyle = projectModalHTML.replace(
            '<div id="modal-overlay" class="modal-overlay">',
            `<div id="modal-overlay" class="modal-overlay" style="display: ${this.model.showProjectModal ? 'flex' : 'none'};">`
        );
        
        const profileModalWithStyle = profileModalHTML.replace(
            '<div id="profile-modal" class="modal-overlay profile-modal-overlay">',
            `<div id="profile-modal" class="modal-overlay profile-modal-overlay" style="display: ${this.model.showProfileModal ? 'flex' : 'none'};">`
        );

        return `<div class="dashboard-wrapper">
            ${dashboardHTML}
            ${projectModalWithStyle}
            ${profileModalWithStyle}
        </div>`;
    }

    /**
     * Actualiza la visibilidad de los modales de proyecto y perfil según el estado del modelo.
     */
    _updateModalVisibility() {
        // Actualizar visibilidad del modal de proyecto
        const projectOverlay = document.getElementById('modal-overlay');
        if (projectOverlay) {
            if (this.model.showProjectModal) {
                projectOverlay.classList.add('active');
            } else {
                projectOverlay.classList.remove('active');
            }
        }
        
        // Actualizar visibilidad del modal de perfil
        const profileModal = document.getElementById('profile-modal');
        if (profileModal) {
            if (this.model.showProfileModal) {
                profileModal.classList.add('active');
            } else {
                profileModal.classList.remove('active');
            }
        }
    }

    /**
     * Actualiza el filtrado visual de proyectos por categoría en la vista.
     */
    _updateCategoryFiltering() {
        const cards = document.querySelectorAll('.project-card');
        const category = this.model.filterCategory;
        const chips = document.querySelectorAll('.category-chip');

        chips.forEach(chip => {
            chip.classList.toggle('active', chip.getAttribute('data-category') === category);
        });

        cards.forEach(card => {
            const cardCategory = card.getAttribute('data-category');
            const show = category === 'all' || cardCategory === category;
            card.style.display = show ? '' : 'none';
        });
    }

    /**
     * Muestra un mensaje de alerta en el modal de proyecto.
     * @param {string} message - Mensaje a mostrar.
     * @param {string} type - Tipo de alerta ('success' o 'error').
     */
    _showProjectAlert(message, type) {
        const alert = document.getElementById('project-alert');
        if (alert) {
            alert.textContent = message;
            alert.className = `alert-message alert-${type}`;
            alert.style.display = 'block';
        }
    }

    /**
     * Oculta el mensaje de alerta del modal de proyecto.
     */
    _hideProjectAlert() {
        const alert = document.getElementById('project-alert');
        if (alert) {
            alert.style.display = 'none';
            alert.textContent = '';
        }
    }

    /**
     * Muestra un mensaje de alerta en el modal de perfil.
     * @param {string} message - Mensaje a mostrar.
     * @param {string} type - Tipo de alerta ('success' o 'error').
     */
    _showProfileAlert(message, type) {
        const alert = document.getElementById('profile-alert');
        if (alert) {
            alert.textContent = message;
            alert.classList.remove('alert-success', 'alert-error');
            alert.classList.add('show', `alert-${type}`);
        }
    }

    /**
     * Oculta el mensaje de alerta del modal de perfil.
     */
    _hideProfileAlert() {
        const alert = document.getElementById('profile-alert');
        if (alert) {
            alert.classList.remove('show', 'alert-success', 'alert-error');
            alert.textContent = '';
        }
    }

    /**
     * Cambia el idioma de la aplicación y recarga los datos del dashboard.
     * @param {string} lang - Código del idioma a seleccionar.
     */
    async _changeLanguage(lang) {
        try {
            // Cierra cualquier modal abierto
            this.model.toggleProjectModal(false);
            this.model.toggleProfileModal(false);
            
            // Llama al endpoint para cambiar el idioma
            await fetch(`index.php?controller=language&action=change&lang=${lang}`, {
                method: 'GET',
                credentials: 'include'
            });
            
            // Actualiza el idioma en el modelo
            this.model.setLanguage(lang);
            
            // Recarga los datos del dashboard para refrescar el idioma
            await this._loadDashboardData();
            
            // Vuelve a renderizar con el nuevo idioma
            this.render();
        } catch (err) {
            console.error('Error cambiando el idioma:', err);
        }
    }

    /**
     * Llama al API para crear un nuevo proyecto.
     * @param {string} name - Nombre del proyecto.
     * @param {string} description - Descripción del proyecto.
     * @param {string} categoryId - ID de la categoría.
     * @returns {Promise<Object>} Respuesta del servidor.
     */
    async _createProjectAPI(name, description, categoryId) {
        const response = await fetch('rest/project', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, description, category_id: categoryId })
        });
        return response.json();
    }

    /**
     * Llama al API para actualizar el perfil del usuario.
     * @param {string} username - Alias del usuario.
     * @param {string} email - Correo electrónico.
     * @param {string} currentPassword - Contraseña actual.
     * @param {string} newPassword - Nueva contraseña.
     * @returns {Promise<Object>} Respuesta del servidor.
     */
    async _updateProfileAPI(username, email, currentPassword, newPassword) {
        const data = { username, email };
        // Solo enviar contraseñas si se quiere cambiar (hay nueva contraseña)
        if (newPassword) {
            if (currentPassword) {
                data.current_password = currentPassword;
            }
            data.new_password = newPassword;
            data.confirm_password = newPassword; // El backend requiere confirm_password
        }

        const response = await fetch('rest/user/' + this.model.user.id, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify(data)
        });
        return response.json();
    }
}

export default DashboardComponent;
