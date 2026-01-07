/**
 * DashboardComponent.js
 * 
 * Componente principal para el dashboard
 * Extiende Fronty.ModelComponent y usa DashboardModel
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

import DashboardModel from '../models/dashboardModel.js';

// Global guard to avoid duplicate document-level listeners across instances
let dashboardGlobalListenersRegistered = false;

class DashboardComponent extends Fronty.ModelComponent {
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

        // Event delegation: category filter
        this.addEventListener('click', '.category-chip', (e) => {
            const chip = e.target.closest('.category-chip');
            if (!chip) return;
            const category = chip.getAttribute('data-category');
            this.model.setFilterCategory(category);
            this._updateCategoryFiltering();
        });
        
        // Project card click - navigate to project when clicking anywhere on card
        this.addEventListener('click', '.project-card', (e) => {
            // Find the card, handling nested elements like icons and text spans
            const card = e.target.closest('.project-card');
            if (!card) return;
            
            // Don't navigate if clicking on buttons, inputs, or form elements
            if (e.target.closest('button, input, textarea, select, form')) return;
            
            // Find project link - traverse up from click target to find link or get from card
            let link = e.target.closest('.project-title-link');
            if (!link) {
                link = card.querySelector('.project-title-link');
            }
            
            if (link) {
                const projectId = link.getAttribute('data-project-id');
                window.location.hash = `#task?id=${projectId}`;
            }
        });

        // Project form submit
        this.addEventListener('submit', '#project-form', async (e) => {
            const form = e.target.closest('#project-form');
            if (!form) return;
            const name = (form.querySelector('#project-name') || { value: '' }).value.trim();
            const description = (form.querySelector('#project-description') || { value: '' }).value.trim();
            const categoryId = (form.querySelector('#project-category') || { value: '' }).value.trim();

            if (!name) {
                this._showProjectAlert('El nombre del proyecto es requerido', 'error');
                return;
            }

            this.model.setLoading(true);
            try {
                const result = await this._createProjectAPI(name, description, categoryId);
                if (result.success) {
                    const successMessage = result.message || 'Proyecto creado exitosamente';
                    this._showProjectAlert(successMessage, 'success');
                    form.reset();
                    // Esperar un momento para que se vea el mensaje, luego cerrar
                    setTimeout(() => {
                        this.model.toggleProjectModal(false);
                        // Esperar a que termine la animación del modal (300ms) antes de limpiar alerta y recargar
                        setTimeout(async () => {
                            this._hideProjectAlert();
                            // Reload projects DESPUÉS de cerrar el modal
                            await this._loadDashboardData();
                        }, 350);
                    }, 1500);
                } else {
                    // Extraer mensaje de error del servidor
                    let errorMessage = result.message;
                    if (!errorMessage && result.errors) {
                        // Si hay un array/objeto de errores, obtener el primer mensaje
                        const firstError = Object.values(result.errors)[0];
                        errorMessage = firstError || 'Error al crear proyecto';
                    }
                    if (!errorMessage) errorMessage = 'Error al crear proyecto';
                    this._showProjectAlert(errorMessage, 'error');
                }
            } catch (err) {
                console.error('Error creating project:', err);
                this._showProjectAlert('Error de conexión al crear el proyecto', 'error');
            } finally {
                this.model.setLoading(false);
            }
        });

        // Profile form submit
        this.addEventListener('submit', '#profile-form', async (e) => {
            e.preventDefault();
            const form = e.target.closest('#profile-form');
            if (!form) return;
            const username = (form.querySelector('#alias-input') || { value: '' }).value.trim();
            const email = (form.querySelector('#email-input') || { value: '' }).value.trim();
            const currentPassword = (form.querySelector('#current-password') || { value: '' }).value;
            const newPassword = (form.querySelector('#new-password') || { value: '' }).value;
            const confirmPassword = (form.querySelector('#confirm-password') || { value: '' }).value;

            const errs = {};
            if (!username) errs.username = 'El alias es requerido';
            if (!email) errs.email = 'El email es requerido';
            
            // Validar contraseñas
            if (currentPassword && !newPassword) {
                errs.password = 'Debes introducir una nueva contraseña';
            } else if (newPassword && !currentPassword) {
                errs.password = 'Debes introducir la contraseña actual';
            } else if (newPassword && newPassword !== confirmPassword) {
                errs.password = 'Las contraseñas no coinciden';
            }

            if (Object.keys(errs).length > 0) {
                this.model.setErrors(errs);
                // Mostrar el primer error en la alerta
                const firstError = Object.values(errs)[0];
                this._showProfileAlert(firstError, 'error');
                return;
            }

            this.model.setLoading(true);
            try {
                const result = await this._updateProfileAPI(username, email, currentPassword, newPassword);
                if (result.success) {
                    const successMessage = result.message || 'Perfil actualizado exitosamente';
                    this._showProfileAlert(successMessage, 'success');
                    if (result.data && result.data.user) {
                        this.model.setUserData(result.data.user);
                    }
                    
                    // Esperar un momento para que se vea el mensaje, luego cerrar
                    setTimeout(() => {
                        this.model.toggleProfileModal(false);
                        // Esperar a que termine la animación del modal (300ms) antes de limpiar
                        setTimeout(() => {
                            // Limpiar campos de contraseña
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
                    // Extraer mensaje de error del servidor
                    let errorMessage = result.message;
                    if (!errorMessage && result.errors) {
                        // Si hay un array/objeto de errores, obtener el primer mensaje
                        const firstError = Object.values(result.errors)[0];
                        errorMessage = firstError || 'Error al actualizar perfil';
                    }
                    if (!errorMessage) errorMessage = 'Error al actualizar perfil';
                    this._showProfileAlert(errorMessage, 'error');
                }
            } catch (err) {
                console.error('Error updating profile:', err);
                this._showProfileAlert('Error de conexión al actualizar el perfil', 'error');
            } finally {
                this.model.setLoading(false);
            }
        });

        // Language selector
        this.addEventListener('click', '.lang-btn-toggle', () => {
            const langSelector = document.querySelector('.language-selector');
            if (langSelector) langSelector.classList.toggle('active');
        });
        this.addEventListener('click', '.lang-option', (e) => {
            const opt = e.target.closest('.lang-option');
            if (!opt) return;
            const lang = opt.getAttribute('data-lang');
            this._changeLanguage(lang);
        });

        // Logout
        this.addEventListener('click', '#logout-btn', async () => {
            try {
                // Call logout endpoint to clear server session
                await fetch('index.php?controller=user&action=logout', {
                    method: 'GET',
                    credentials: 'include'
                });
            } catch (err) {
                console.error('Error during logout:', err);
            } finally {
                // Clear localStorage and sessionStorage
                localStorage.removeItem('currentUser');
                sessionStorage.clear();
                // Forzar recarga completa para limpiar contexto SPA y cookies
                window.location.replace(window.location.pathname + '#auth');
                window.location.reload();
            }
        });

        // Password visibility toggle
        this.addEventListener('click', '.password-toggle-profile', (e) => {
            const btn = e.target.closest('.password-toggle-profile');
            if (!btn) return;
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
        });

        // Project card click to navigate
        this.addEventListener('click', '.project-title-link', (e) => {
            e.preventDefault();
            const link = e.target.closest('.project-title-link');
            if (!link) return;
            const projectId = link.getAttribute('data-project-id');
            window.location.hash = `#task?id=${projectId}`;
        });

        // Auto-close language dropdown when clicking outside (register once globally)
        if (!dashboardGlobalListenersRegistered) {
            document.addEventListener('click', (e) => {
                const langSelector = document.querySelector('.language-selector');
                if (langSelector && !langSelector.contains(e.target)) {
                    langSelector.classList.remove('active');
                }
            });
            dashboardGlobalListenersRegistered = true;
        }
    }
    
    afterRender() {
        // Actualizar visibilidad de modales basándonos en el estado del modelo
        // (afterRender se llama automáticamente cada vez que el modelo cambia)
        this._updateModalVisibility();
        
        // Attach open modal button handlers
        const openProjectModalBtn = document.getElementById('open-new-project-modal');
        if (openProjectModalBtn) {
            openProjectModalBtn.onclick = (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.model.toggleProjectModal(true);
            };
        }
        
        const openProfileModalBtn = document.querySelector('.js-open-profile-modal');
        if (openProfileModalBtn) {
            openProfileModalBtn.onclick = (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.model.toggleProfileModal(true);
            };
        }
        
        // Attach modal close button handlers
        const closeModalBtn = document.getElementById('close-modal-btn');
        if (closeModalBtn) {
            closeModalBtn.onclick = (e) => {
                e.preventDefault();
                e.stopPropagation();
                this._hideProjectAlert();
                this.model.toggleProjectModal(false);
            };
        }
        
        const closeProfileModalBtn = document.getElementById('close-profile-modal-btn');
        if (closeProfileModalBtn) {
            closeProfileModalBtn.onclick = (e) => {
                e.preventDefault();
                e.stopPropagation();
                this._hideProfileAlert();
                this.model.toggleProfileModal(false);
            };
        }
        
        // Attach cancel button handlers
        const cancelBtn = document.getElementById('cancel-btn');
        if (cancelBtn) {
            cancelBtn.onclick = (e) => {
                e.preventDefault();
                e.stopPropagation();
                this._hideProjectAlert();
                this.model.toggleProjectModal(false);
            };
        }
        
        const cancelProfileBtn = document.getElementById('cancel-profile-btn');
        if (cancelProfileBtn) {
            cancelProfileBtn.onclick = (e) => {
                e.preventDefault();
                e.stopPropagation();
                this._hideProfileAlert();
                this.model.toggleProfileModal(false);
            };
        }
        
        // Close project modal when clicking overlay background
        const projectOverlay = document.getElementById('modal-overlay');
        if (projectOverlay) {
            projectOverlay.onclick = (e) => {
                if (e.target === projectOverlay) {
                    this.model.toggleProjectModal(false);
                }
            };
        }
        
        // Close profile modal when clicking overlay background
        const profileModal = document.getElementById('profile-modal');
        if (profileModal) {
            profileModal.onclick = (e) => {
                if (e.target === profileModal) {
                    this.model.toggleProfileModal(false);
                }
            };
        }
    }

    async onStart() {
        await this._loadTemplates();
        await this._loadDashboardData();
        this.render();
    }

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
            console.error('Error loading dashboard templates:', e);
        }
    }

    async _loadDashboardData() {
        try {
            console.log('[DashboardComponent] _loadDashboardData called');
            // Get current user from localStorage
            const currentUserData = localStorage.getItem('currentUser');
            if (!currentUserData) {
                console.error('No user data found, redirecting to login');
                window.location.hash = '#auth';
                return;
            }
            const currentUser = JSON.parse(currentUserData);
            const userId = currentUser.id;
            
            const response = await fetch(`rest/user/${userId}/dashboard`, {
                credentials: 'include'  // Include session cookies
            });
            if (!response.ok) {
                if (response.status === 403 || response.status === 401) {
                    // Session expired or unauthorized, clear localStorage and redirect
                    localStorage.removeItem('currentUser');
                    window.location.hash = '#auth';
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
            console.error('Error loading dashboard data:', e);
        }
    }

    _getI18nData() {
        const i18n = {
            es: {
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

        return {
            ...i18n[this.model.currentLanguage],
            languages,
            categoryColorMap,
            categoryCountMap,
            currentLanguageText: i18n[this.model.currentLanguage].language === 'Idioma' ? 'Español' : (this.model.currentLanguage === 'en' ? 'English' : 'Galego'),
            user: this.model.user,
            userInitials: this.model.user.username ? this.model.user.username.substring(0, 2).toUpperCase() : '??',
            projects: this.model.projects,
            categories: this.model.categories,
            totalProjects: this.model.projects.length
        };
    }

    _renderHTML() {
        const i18nData = this._getI18nData();
        const dashboardHTML = this.compiledTemplates.dashboard ? this.compiledTemplates.dashboard(i18nData) : '';
        const projectModalHTML = this.compiledTemplates.projectModal ? this.compiledTemplates.projectModal(i18nData) : '';
        const profileModalHTML = this.compiledTemplates.profileModal ? this.compiledTemplates.profileModal(i18nData) : '';

        // Wrap modals with display styles applied directly to the modal element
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

    _showProjectAlert(message, type) {
        const alert = document.getElementById('project-alert');
        if (alert) {
            alert.textContent = message;
            alert.className = `alert-message alert-${type}`;
            alert.style.display = 'block';
        }
    }

    _hideProjectAlert() {
        const alert = document.getElementById('project-alert');
        if (alert) {
            alert.style.display = 'none';
            alert.textContent = '';
        }
    }

    _showProfileAlert(message, type) {
        const alert = document.getElementById('profile-alert');
        if (alert) {
            alert.textContent = message;
            alert.classList.remove('alert-success', 'alert-error');
            alert.classList.add('show', `alert-${type}`);
        }
    }

    _hideProfileAlert() {
        const alert = document.getElementById('profile-alert');
        if (alert) {
            alert.classList.remove('show', 'alert-success', 'alert-error');
            alert.textContent = '';
        }
    }

    async _changeLanguage(lang) {
        try {
            // Close any open modals
            this.model.toggleProjectModal(false);
            this.model.toggleProfileModal(false);
            
            // Call the language change endpoint
            await fetch(`index.php?controller=language&action=change&lang=${lang}`, {
                method: 'GET',
                credentials: 'include'
            });
            
            // Update model language
            this.model.setLanguage(lang);
            
            // Reload dashboard data to refresh with new language
            await this._loadDashboardData();
            
            // Re-render with new language
            this.render();
        } catch (err) {
            console.error('Error changing language:', err);
        }
    }

    async _createProjectAPI(name, description, categoryId) {
        const response = await fetch('rest/project', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, description, category_id: categoryId })
        });
        return response.json();
    }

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
