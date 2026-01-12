/**
 * taskComponent.js
 * 
 * Componente para la gestión de tareas dentro de un proyecto.
 * Utiliza Fronty.ModelComponent y Handlebars para renderizar la UI.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novoa
 */

import TaskModel from '../models/taskModel.js';

class TaskComponent extends Fronty.ModelComponent {
    
    constructor(htmlNodeId) {
        const model = new TaskModel();
        let self;
        super(function (m) { 
            return self._renderHTML(m); 
        }, model, htmlNodeId);
        self = this;
        
        this.model = model;
        this.projectId = null;
        this.isLoadingData = false;
        this.currentEditingTask = null;
        this.currentDeletingTaskId = null;
        this.currentEditingUserId = null;
        this.eventListenersRegistered = false;
        this.compiledTemplates = {
            main: null,
            header: null,
            createTaskModal: null,
            editTaskModal: null,
            deleteTaskModal: null,
            deleteProjectModal: null,
            addUserModal: null,
            removeUserModal: null,
            editRoleModal: null,
            commentsModal: null,
            deleteCommentModal: null,
            exitProjectModal: null
        };
    }

    async _loadTemplates() {
        
        // Registramos los helpers de Handlebars
        Handlebars.registerHelper('isPending', (state) => {
            return parseInt(state) === 0;
        });

        Handlebars.registerHelper('isResolved', (state) => {
            return parseInt(state) === 1;
        });

        Handlebars.registerHelper('initials', (alias) => {
            if (!alias) return '??';
            return alias.substring(0, 2).toUpperCase();
        });

        Handlebars.registerHelper('getPriorityLabel', (priority) => {
            const priorityMap = {
                1: 'Baja',
                2: 'Media',
                3: 'Alta'
            };
            return priorityMap[priority] || 'Media';
        });

        Handlebars.registerHelper('getRoleLabel', function(role, options) {
            const i18n = (options && options.data && options.data.root) || {};
            if (role === 'you' || role === 0 || role === '0') {
                return i18n.you || 'Tú';
            }
            const labels = {
                1: i18n.role_admin || 'Admin',
                2: i18n.role_creator || 'Creator',
                3: i18n.role_viewer || 'Viewer'
            };
            return labels[role] || labels[3] || 'Viewer';
        });

        Handlebars.registerHelper('canDeleteProject', (userRole) => {
            return userRole === 1;
        });

        Handlebars.registerHelper('canAddUser', (userRole) => {
            return userRole === 1;
        });

        Handlebars.registerHelper('canCreateTask', (userRole) => {
            return userRole === 1 || userRole === 2;
        });

        Handlebars.registerHelper('canEditTask', (userRole) => {
            return userRole === 1 || userRole === 2;
        });

        Handlebars.registerHelper('canEditRole', (isProjectCreator, memberId, currentUserId) => {
            return isProjectCreator && memberId !== currentUserId;
        });

        Handlebars.registerHelper('isCurrentUser', (userId, currentUserId) => {
            return userId === currentUserId;
        });

        Handlebars.registerHelper('unless', function(condition, options) {
            if (!condition) {
                return options.fn(this);
            }
            return options.inverse(this);
        });

        // Registramos los partials primero
        const partials = [
            { name: 'task-item', path: './templates/partials/task-item.hbs' },
            { name: 'member-item', path: './templates/partials/member-item.hbs' },
            { name: 'stats-row', path: './templates/partials/stats-row.hbs' }
        ];

        for (const p of partials) {
            const res = await fetch(p.path);
            if (!res.ok) {
                throw new Error(`Failed to load partial ${p.name}`);
            }
            const text = await res.text();
            Handlebars.registerPartial(p.name, text);
        }

        // Cargamos todos los templates
        const templates = [
            { name: 'main', path: './templates/task.hbs' },
            { name: 'header', path: './templates/partials/task-header.hbs' },
            { name: 'createTaskModal', path: './templates/modals/create-task-modal.hbs' },
            { name: 'editTaskModal', path: './templates/modals/edit-task-modal.hbs' },
            { name: 'deleteTaskModal', path: './templates/modals/delete-task-modal.hbs' },
            { name: 'deleteProjectModal', path: './templates/modals/delete-project-modal.hbs' },
            { name: 'addUserModal', path: './templates/modals/add-user-modal.hbs' },
            { name: 'removeUserModal', path: './templates/modals/remove-user-modal.hbs' },
            { name: 'editRoleModal', path: './templates/modals/edit-role-modal.hbs' },
            { name: 'commentsModal', path: './templates/modals/comments-modal.hbs' },
            { name: 'deleteCommentModal', path: './templates/modals/delete-comment-modal.hbs' },
            { name: 'exitProjectModal', path: './templates/modals/exit-project-modal.hbs' }
        ];

        for (const template of templates) {
            const response = await fetch(template.path);
            if (!response.ok) {
                throw new Error(`Failed to load template ${template.name}`);
            }
            const templateText = await response.text();
            this.compiledTemplates[template.name] = Handlebars.compile(templateText);
        }
    }


        // Establece el ID del nodo HTML donde se renderiza el componente
        setHtmlNodeId(id) {
            if (super.setHtmlNodeId) {
                super.setHtmlNodeId(id);
            }
        }

    // Método que se ejecuta al iniciar el componente, inicializa idioma, carga datos y listeners
    async onStart(routeParams) {
        // Asegura que el idioma del modelo esté inicializado desde sessionStorage
        const storedLang = sessionStorage.getItem('language') || 'es';
        if (!this.model.currentLanguage || this.model.currentLanguage !== storedLang) {
            this.model.setCurrentLanguage(storedLang);
        }

        // Extrae el ID del proyecto de la URL (formato: #task?id=5)
        const params = new URLSearchParams(window.location.hash.split('?')[1]);
        const projectId = parseInt(params.get('id'));

        if (!projectId) {
            console.error('No se encontró el ID del proyecto en la URL');
            return;
        }

        // Solo carga los templates una vez
        if (!this.compiledTemplates.main) {
            await this._loadTemplates();
        }

        // Carga los datos del proyecto
        this.projectId = projectId;
        await this._loadTaskData(this.projectId);

        // Registra los listeners globales solo una vez
        this._registerEventListeners();

        this.render();
    }

    // Registra los listeners globales de delegación de eventos solo una vez
    _registerEventListeners() {
        // Registrar los listeners de delegación de eventos solo una vez (fase de captura)
        if (this.eventListenersRegistered) {
            return; // Ya registrado, omitir
        }

        document.addEventListener('click', (e) => this._handleDelegatedClick(e), true);
        document.addEventListener('change', (e) => this._handleDelegatedChange(e), true);
        document.addEventListener('submit', (e) => this._handleDelegatedSubmit(e), true);

        // Listener para cerrar el modal de salir del proyecto
        document.addEventListener('click', (e) => {
            const modal = document.getElementById('exit-project-modal');
            if (!modal || modal.classList.contains('hidden')) return;
            // Cerrar si se hace clic fuera del modal (fondo)
            if (e.target === modal) {
                this._toggleModal(modal, false);
                this.model.toggleExitProjectModal?.(false);
            }
            // Cerrar si se hace clic en la X
            if (e.target.classList?.contains('close-exit-project-modal')) {
                this._toggleModal(modal, false);
                this.model.toggleExitProjectModal?.(false);
            }
        }, true);

        this.eventListenersRegistered = true;
    }

    // Renderiza el HTML principal del componente usando los datos y plantillas cargadas
    _renderHTML(model) {
        // Si los templates no están cargados aún, mostrar mensaje de carga
        if (!this.compiledTemplates.main) {
            return '<div style="padding: 20px; text-align: center;">Cargando...</div>';
        }

        // Si los datos no están cargados aún, mostrar mensaje de carga
        if (!this.model.project || !this.model.project.id) {
            return '<div style="padding: 20px; text-align: center;">Cargando proyecto...</div>';
        }

        const i18nData = this._getI18nData();
        const data = {
            ...i18nData,
            roleLabels: {
                1: i18nData.role_admin || 'Admin',
                2: i18nData.role_creator || 'Creator',
                3: i18nData.role_viewer || 'Viewer'
            },
            project: this.model.project,
            tasks: this.model.tasks,
            members: this.model.members,
            availableUsers: this.model.availableUsers,
            stats: this.model.stats,
            currentLanguage: this.model.currentLanguage,
            currentUserId: this.model.currentUserId,
            userRole: this.model.userRole,
            isProjectCreator: this.model.isProjectCreator,
            comments: this.model.comments,
            commentingTaskName: this.model.commentingTaskName
        };

        // Renderiza todos los templates y modales
        const headerHTML = this.compiledTemplates.header ? this.compiledTemplates.header(data) : '';
        const mainHTML = this.compiledTemplates.main ? this.compiledTemplates.main(data) : '';
        const createTaskModalHTML = this.compiledTemplates.createTaskModal ? this.compiledTemplates.createTaskModal(data) : '';
        const editTaskModalHTML = this.compiledTemplates.editTaskModal ? this.compiledTemplates.editTaskModal(data) : '';
        const deleteTaskModalHTML = this.compiledTemplates.deleteTaskModal ? this.compiledTemplates.deleteTaskModal(data) : '';
        const deleteProjectModalHTML = this.compiledTemplates.deleteProjectModal ? this.compiledTemplates.deleteProjectModal(data) : '';
        const addUserModalHTML = this.compiledTemplates.addUserModal ? this.compiledTemplates.addUserModal(data) : '';
        const removeUserModalHTML = this.compiledTemplates.removeUserModal ? this.compiledTemplates.removeUserModal(data) : '';
        const editRoleModalHTML = this.compiledTemplates.editRoleModal ? this.compiledTemplates.editRoleModal(data) : '';
        const exitProjectModalHTML = this.compiledTemplates.exitProjectModal ? this.compiledTemplates.exitProjectModal({
            ...data,
            leave_project_title: i18nData.leave_project_title || 'Salir del Proyecto',
            leave_project_warning: i18nData.leave_project_warning || '¿Estás seguro de que quieres salir del proyecto? Esta acción no se puede deshacer.',
            leave_project: i18nData.leave_project || 'Salir',
            cancel: i18nData.cancel || 'Cancelar',
            close: i18nData.close || 'Cerrar',
            projId: data.project?.id,
            currentuser: data.currentUserId
        }) : '';

        // Combina todo el HTML y lo envuelve en un único elemento raíz (requerido por Fronty)
        const commentsModalHTML = this.compiledTemplates.commentsModal ? this.compiledTemplates.commentsModal(data) : '';
        const deleteCommentModalHTML = this.compiledTemplates.deleteCommentModal ? this.compiledTemplates.deleteCommentModal(data) : '';

        const combinedHTML = headerHTML + mainHTML + createTaskModalHTML + editTaskModalHTML + deleteTaskModalHTML +
            deleteProjectModalHTML + addUserModalHTML + removeUserModalHTML + editRoleModalHTML + exitProjectModalHTML + commentsModalHTML + deleteCommentModalHTML;

        return `<div class="task-page-wrapper">${combinedHTML}</div>`;
    }

    _getI18nData() {
        const i18n = {
            es: {
                comments_for: 'Comentarios de',
                delete_comment_title: 'Eliminar Comentario',
                delete_comment_confirmation: '¿Estás seguro de que quieres eliminar este comentario?',
                comments_title: 'Comentarios de la Tarea',
                comments_subtitle: 'Visualiza y añade comentarios a esta tarea',
                add_comment: 'Añadir Comentario',
                comment_placeholder: 'Escribe tu comentario...',
                no_comments: 'No hay comentarios todavía',
                back_to_projects: 'Volver a Proyectos',
                delete_project: 'Eliminar Proyecto',
                add_user: 'Añadir Usuario',
                create_new_task: 'Nueva Tarea',
                project_summary: 'Resumen del Proyecto',
                total_tasks: 'Tareas Totales',
                pending: 'Pendientes',
                resolved: 'Resueltas',
                progress: 'Progreso',
                task_name: 'Nombre de la Tarea',
                task_placeholder: 'Ej: Diseñar interfaz de usuario',
                task_user: 'Usuario Asignado',
                task_status: 'Estado',
                task_priority: 'Prioridad',
                pending_status: 'Pendiente',
                resolved_status: 'Resuelto',
                priority_low: 'Baja',
                priority_medium: 'Media',
                priority_high: 'Alta',
                cancel: 'Cancelar',
                create_task: 'Crear Tarea',
                save_changes: 'Guardar Cambios',
                delete: 'Eliminar',
                create_new_task_title: 'Crear Nueva Tarea',
                add_new_task: 'Añade una nueva tarea a este proyecto',
                task_created_successfully: 'Tarea creada correctamente',
                task_updated_successfully: 'Tarea actualizada correctamente',
                task_update_error: 'Error al actualizar la tarea',
                edit_task_title: 'Editar Tarea',
                modify_task_fields: 'Modifica los campos de la tarea',
                delete_task_title: 'Eliminar Tarea',
                delete_task_confirmation: '¿Estás seguro de que quieres eliminar esta tarea?',
                delete_project_title: 'Eliminar Proyecto',
                delete_project_warning: 'Esta acción no se puede deshacer. El proyecto y todas sus tareas serán eliminados permanentemente.',
                team_members: 'Miembros del Equipo',
                members_label: 'miembros',
                statistics_per_member: 'Estadísticas por Miembro',
                add_user_subtitle: 'Introduce el email del usuario que quieres añadir',
                user_email: 'Email del usuario',
                user_added_successfully: 'Usuario añadido al proyecto correctamente',
                user_not_found_or_already_in_project: 'El usuario no existe o ya está en el proyecto',
                role_invalid: 'El rol seleccionado no es válido',
                not_allowed_access_project: 'No tienes permiso para acceder a este proyecto',
                role_admin_desc: 'Administrador (Control total del proyecto)',
                role_creator_desc: 'Creador (Crear y editar tareas)',
                role_viewer_desc: 'Observador (Solo lectura)',
                role_administrator: 'Administrador',
                role_admin: 'Administrador',
                role_creator: 'Creador',
                role_viewer: 'Lector',
                you: 'Tú',
                add_user_to_project: 'Añadir Usuario al Proyecto',
                select_user_to_add: 'Selecciona un usuario para añadir',
                select_user: 'Selecciona usuario',
                user: 'Usuario',
                add: 'Añadir',
                remove_users: 'Eliminar Usuarios',
                remove_users_from_project: 'Eliminar Usuarios del Proyecto',
                remove_user_from_project: 'Eliminar Usuario del Proyecto',
                select_user_to_remove: 'Selecciona un usuario para eliminar',
                select_users_to_remove: 'Selecciona los usuarios que quieres eliminar del proyecto',
                users_removed_successfully: 'Usuarios eliminados correctamente',
                remove: 'Eliminar',
                edit_user_role: 'Editar Rol de Usuario',
                change_user_role: 'Cambia el rol del usuario',
                change_role_of: 'Cambiar rol de:',
                role: 'Rol',
                leave_project_title: 'Salir del Proyecto',
                leave_project_warning: '¿Estás seguro de que quieres salir del proyecto? Esta acción no se puede deshacer.',
                leave_project: 'Salir',
                close: 'Cerrar'
            },
            en: {
                comments_for: 'Comments for',
                delete_comment_title: 'Delete Comment',
                delete_comment_confirmation: 'Are you sure you want to delete this comment?',
                comments_title: 'Task Comments',
                comments_subtitle: 'View and add comments to this task',
                add_comment: 'Add Comment',
                comment_placeholder: 'Write your comment...',
                no_comments: 'No comments yet',
                back_to_projects: 'Back to Projects',
                delete_project: 'Delete Project',
                add_user: 'Add User',
                create_new_task: 'New Task',
                project_summary: 'Project Summary',
                total_tasks: 'Total Tasks',
                pending: 'Pending',
                resolved: 'Resolved',
                progress: 'Progress',
                you: 'Ti',
                task_name: 'Task Name',
                task_placeholder: 'E.g.: Design user interface',
                task_user: 'Assigned User',
                task_status: 'Status',
                task_priority: 'Priority',
                pending_status: 'Pending',
                resolved_status: 'Resolved',
                priority_low: 'Low',
                priority_medium: 'Medium',
                priority_high: 'High',
                cancel: 'Cancel',
                create_task: 'Create Task',
                save_changes: 'Save Changes',
                delete: 'Delete',
                create_new_task_title: 'Create New Task',
                add_new_task: 'Add a new task to this project',
                task_created_successfully: 'Task created successfully',
                task_updated_successfully: 'Task updated successfully',
                task_update_error: 'Error updating task',
                edit_task_title: 'Edit Task',
                modify_task_fields: 'Modify the task fields',
                delete_task_title: 'Delete Task',
                delete_task_confirmation: 'Are you sure you want to delete this task?',
                delete_project_title: 'Delete Project',
                delete_project_warning: 'This action cannot be undone. The project and all its tasks will be permanently deleted.',
                team_members: 'Team Members',
                members_label: 'members',
                statistics_per_member: 'Statistics per Member',
                add_user_subtitle: 'Enter the email of the user you want to add',
                user_email: 'User email',
                user_added_successfully: 'User added to project successfully',
                user_not_found_or_already_in_project: 'The user does not exist or is already in the project',
                role_invalid: 'The selected role is not valid',
                not_allowed_access_project: 'You do not have permission to access this project',
                role_admin_desc: 'Administrator (Full project control)',
                role_creator_desc: 'Creator (Create and edit tasks)',
                role_viewer_desc: 'Viewer (Read only)',
                role_administrator: 'Administrator',
                role_admin: 'Administrator',
                role_creator: 'Creator',
                role_viewer: 'Viewer',
                you: 'you',
                add_user_to_project: 'Add User to Project',
                select_user_to_add: 'Select a user to add',
                select_user: 'Select user',
                user: 'User',
                add: 'Add',
                remove_users: 'Remove Users',
                remove_users_from_project: 'Remove Users from Project',
                remove_user_from_project: 'Remove User from Project',
                select_user_to_remove: 'Select a user to remove',
                select_users_to_remove: 'Select the users you want to remove from the project',
                users_removed_successfully: 'Users removed successfully',
                remove: 'Remove',
                edit_user_role: 'Edit User Role',
                change_user_role: 'Change the user role',
                change_role_of: 'Change role of:',
                role: 'Role',
                leave_project_title: 'Leave Project',
                leave_project_warning: 'Are you sure you want to leave the project? This action cannot be undone.',
                leave_project: 'Leave',
                close: 'Close'
            },
            gl: {
                comments_title: 'Comentarios da Tarefa',
                comments_subtitle: 'Visualiza e engade comentarios a esta tarefa',
                add_comment: 'Engadir Comentario',
                comment_placeholder: 'Escribe o teu comentario...',
                no_comments: 'Aínda non hai comentarios',
                comments_for: 'Comentarios de:',
                delete_comment_title: 'Eliminar Comentario',
                delete_comment_confirmation: 'Estás seguro de que queres eliminar este comentario?',
                comment_load_error: 'Erro ao cargar os comentarios',
                comment_add_error: 'Erro ao engadir comentario',
                back_to_projects: 'Volver aos Proxectos',
                delete_project: 'Eliminar Proxecto',
                add_user: 'Engadir Usuario',
                create_new_task: 'Nova Tarefa',
                project_summary: 'Resumo do Proxecto',
                total_tasks: 'Total de Tarefas',
                pending: 'Pendentes',
                resolved: 'Resoltas',
                progress: 'Progreso',
                task_name: 'Nome da Tarefa',
                task_placeholder: 'Ex: Deseñar interface de usuario',
                task_user: 'Usuario Asignado',
                task_status: 'Estado',
                task_priority: 'Prioridade',
                pending_status: 'Pendente',
                resolved_status: 'Resolto',
                priority_low: 'Baixa',
                priority_medium: 'Media',
                priority_high: 'Alta',
                cancel: 'Cancelar',
                create_task: 'Crear Tarefa',
                save_changes: 'Gardar Cambios',
                delete: 'Eliminar',
                create_new_task_title: 'Crear Nova Tarefa',
                add_new_task: 'Engade unha nova tarefa a este proxecto',
                task_created_successfully: 'Tarefa creada correctamente',
                task_updated_successfully: 'Tarefa actualizada correctamente',
                task_update_error: 'Erro ao actualizar a tarefa',
                edit_task_title: 'Editar Tarefa',
                modify_task_fields: 'Modifica os campos da tarefa',
                delete_task_title: 'Eliminar Tarefa',
                delete_task_confirmation: '¿Estás seguro de que queres eliminar esta tarefa?',
                delete_project_title: 'Eliminar Proxecto',
                delete_project_warning: 'Esta acción non se pode desfacer. O proxecto e todas as súas tarefas serán eliminadas permanentemente.',
                team_members: 'Membros do Equipo',
                members_label: 'membros',
                statistics_per_member: 'Estatísticas por Membro',
                add_user_subtitle: 'Introduce o email do usuario que queres engadir',
                user_email: 'Email do usuario',
                user_added_successfully: 'Usuario engadido ao proxecto correctamente',
                user_not_found_or_already_in_project: 'O usuario non existe ou xa está no proxecto',
                role_invalid: 'O rol seleccionado non é válido',
                not_allowed_access_project: 'Non tes permiso para acceder a este proxecto',
                role_admin_desc: 'Administrador (Control total do proxecto)',
                role_creator_desc: 'Creador (Crear e editar tarefas)',
                role_viewer_desc: 'Observador (Só lectura)',
                role_administrator: 'Administrador',
                role_admin: 'Administrador',
                role_creator: 'Creador',
                role_viewer: 'Lector',
                you: 'ti',
                add_user_to_project: 'Engadir Usuario ao Proxecto',
                select_user_to_add: 'Selecciona un usuario para engadir',
                select_user: 'Selecciona usuario',
                user: 'Usuario',
                add: 'Engadir',
                remove_users: 'Eliminar Usuarios',
                remove_users_from_project: 'Eliminar Usuarios do Proxecto',
                remove_user_from_project: 'Eliminar Usuario do Proxecto',
                select_user_to_remove: 'Selecciona un usuario para eliminar',
                select_users_to_remove: 'Selecciona os usuarios que queres eliminar do proxecto',
                users_removed_successfully: 'Usuarios eliminados correctamente',
                remove: 'Eliminar',
                edit_user_role: 'Editar Rol de Usuario',
                change_user_role: 'Cambia o rol do usuario',
                change_role_of: 'Cambiar rol de:',
                role: 'Rol',
                leave_project_title: 'Sair do Proxecto',
                leave_project_warning: 'Estás seguro de que queres saír do proxecto? Esta acción non se pode deshacer.',
                leave_project: 'Sair',
                close: 'Fechar'
            }
        };

        
        const language = this.model.currentLanguage || sessionStorage.getItem('language') || 'es';
        return i18n[language] || i18n['es'];
    }

    async _loadTaskData(projectId) {
        try {
            this.model.setLoading(true);
            this.model.clearMessages();

            // Obtiene el usuario actual desde localStorage
            const currentUserData = localStorage.getItem('currentUser');
            if (!currentUserData) {
                window.location.hash = '#auth';
                return;
            }
            const currentUser = JSON.parse(currentUserData);
            this.model.setCurrentUserId(currentUser.id);

            // Carga los datos del proyecto (incluye tareas, miembros, estadísticas)
            const projectRes = await fetch(`rest/project/${projectId}`, {
                credentials: 'include'
            });

            if (!projectRes.ok) {
                if (projectRes.status === 403 || projectRes.status === 401) {
                    localStorage.removeItem('currentUser');
                    window.location.hash = '#auth';
                    return;
                }
                throw new Error(`Failed to load project: ${projectRes.status}`);
            }

            const projectData = await projectRes.json();

            // Extrae los datos de la respuesta
            const data = projectData.data || projectData;
            
            const project = {
                id: data.project.id,
                name: data.project.name,
                description: data.project.description,
                id_creator: data.project.id_creator || data.project.creator
            };


            const tasks = data.tasks || [];
            const members = data.members || [];
            const stats = data.stats || {};
            const userRole = data.user_role || 3;

            this.model.setProject(project);
            this.model.setTasks(tasks);
            this.model.setMembers(members);
            this.model.setStats(stats);
            this.model.setUserRole(userRole);
            this.model.setIsProjectCreator(parseInt(project.id_creator) === currentUser.id);

            this.model.setLoading(false);
        } catch (error) {
            this.model.setErrors(error.message);
            this.model.setLoading(false);
        }
    }

    /**
     * 
     * @param {*} modalEl 
     * @param {*} show 
     * @returns 
     */
    _toggleModal(modalEl, show = false) {
        if (!modalEl) return;
        if (show) {
            modalEl.classList.remove('hidden');
            modalEl.classList.add('active');
        } else {
            modalEl.classList.remove('active');
            modalEl.classList.add('hidden');
        }
    }

    afterRender() {
        if (!this.projectId) {
            return;
        }
    }

    /**
     * 
     * @param {*} e 
     * @returns 
     */
    _handleDelegatedClick(e) {
        // Obtenemos el elemento objetivo del evento
        let target = e.target;
        
        // Si se hizo clic en un span u otro elemento hijo, busca el botón padre
        if (target.tagName !== 'BUTTON' && target.tagName !== 'A') {
            target = target.closest('button, a, [role="button"], [data-task-id], [data-user-id]');
        }
        
        if (!target) return;

        const id = target.id;
        const classes = target.className || '';

        // Botones de filtro
        if (id === 'btn-filter-pending') {
            document.getElementById('btn-filter-pending')?.classList.add('active');
            document.getElementById('btn-filter-resolved')?.classList.remove('active');
            document.getElementById('pending-tasks-list')?.classList.remove('hidden');
            document.getElementById('resolved-tasks-list')?.classList.add('hidden');
        } else if (id === 'btn-filter-resolved') {
            document.getElementById('btn-filter-resolved')?.classList.add('active');
            document.getElementById('btn-filter-pending')?.classList.remove('active');
            document.getElementById('resolved-tasks-list')?.classList.remove('hidden');
            document.getElementById('pending-tasks-list')?.classList.add('hidden');
        }

        // Botones para abrir modales
        else if (id === 'new-task-btn' || classes.includes('js-open-create-task-modal')) {  // Abrir modal de crear tarea
            this.model.toggleCreateTaskModal(true);
            this._toggleModal(document.getElementById('create-task-modal'), true);
        } else if (classes.includes('js-open-edit-task-modal')) {       // Abrir modal de editar tarea
            const taskId = target.getAttribute('data-task-id');
            const taskName = target.getAttribute('data-task-name');
            const taskUser = target.getAttribute('data-task-user');
            const taskState = target.getAttribute('data-task-state');
            const taskPriority = target.getAttribute('data-task-priority');

            this.currentEditingTask = { id: taskId, name: taskName, user: taskUser, state: taskState, priority: taskPriority };
            this._populateEditTaskForm();
            this.model.toggleEditTaskModal(true, taskId);
            this._toggleModal(document.getElementById('edit-task-modal'), true);
        } else if (classes.includes('js-open-delete-task-modal')) {
            const taskId = target.getAttribute('data-task-id');
            this.currentDeletingTaskId = taskId;
            this.model.toggleDeleteTaskModal(true, taskId);
            this._toggleModal(document.getElementById('delete-task-modal'), true);
        } else if (id === 'delete-project-btn') {           // Abrir modal de eliminar proyecto
            this.model.toggleDeleteProjectModal(true);
            this._toggleModal(document.getElementById('delete-project-modal'), true);
        } else if (id === 'add-user-btn') {      // Abrir modal de añadir usuario
            this.model.toggleAddUserModal(true);
            this._toggleModal(document.getElementById('add-user-modal'), true);
        } else if (classes.includes('js-open-remove-user-modal')) {     // Abrir modal de eliminar usuario
            this.model.toggleRemoveUserModal(true);
            this._toggleModal(document.getElementById('remove-users-modal'), true);
        } else if (classes.includes('js-open-edit-role-modal')) {       // Abrir modal de editar rol de usuario
            const userId = target.getAttribute('data-user-id');
            const userAlias = target.getAttribute('data-user-alias');
            const userRole = target.getAttribute('data-user-role');

            this.currentEditingUserId = userId;
            this.currentEditingUserAlias = userAlias;
            document.getElementById('edit-role-user-id').value = userId;
            document.getElementById('edit-role-username-display').textContent = userAlias;
            document.getElementById('edit-role-select').value = userRole;

            this.model.toggleEditRoleModal(true, userId, userAlias, userRole);
            this._toggleModal(document.getElementById('edit-role-modal'), true);
        } else if (classes.includes('js-open-comments-modal')) {        // Abrir modal de comentarios
            const taskId = target.getAttribute('data-task-id');
            const taskName = target.getAttribute('data-task-name') || '';
            document.getElementById('comment-task-id').value = taskId;
            const header = document.getElementById('comments-task-name');
            const i18nData = this._getI18nData();
            if (header) {
                header.textContent = `${i18nData.comments_for}: ${taskName}`;
            }
            this.model.toggleCommentsModal(true, taskId, taskName);
            this._toggleModal(document.getElementById('comments-modal'), true);
            this._loadComments(taskId);
        } else if (classes.includes('js-delete-comment')) {     // Abrir modal de eliminar comentario
            const commentId = target.getAttribute('data-comment-id');
            const taskId = target.getAttribute('data-task-id');
            document.getElementById('delete-comment-id').value = commentId;
            document.getElementById('delete-comment-task-id').value = taskId;
            this._toggleModal(document.getElementById('delete-comment-modal'), true);
        } else if (classes.includes('js-edit-comment')) {           // Iniciar edición de comentario inline
            const commentId = target.getAttribute('data-comment-id');
            const taskId = target.getAttribute('data-task-id');
            const li = target.closest('li.comment-item');
            if (!li) return;
            const contentP = li.querySelector('.comment-content');
            const currentText = contentP ? contentP.textContent : '';
            const i18nData = this._getI18nData();
            if (contentP) {           // Crear contenedor de edición inline 
                const editContainer = document.createElement('div');
                editContainer.className = 'comment-edit-container';
                editContainer.innerHTML = `
                    <textarea class="comment-edit-text" rows="3">${currentText}</textarea>
                    <div class="alert-message comment-edit-alert"></div>
                    <div class="comment-edit-actions">
                        <button class="modal-btn btn-primary js-save-comment" data-comment-id="${commentId}" data-task-id="${taskId}">${i18nData.save_changes || 'Guardar Cambios'}</button>
                        <button class="modal-btn btn-secondary js-cancel-edit-comment">${i18nData.cancel || 'Cancelar'}</button>
                    </div>
                `;
                contentP.replaceWith(editContainer);
            }
        } else if (target.classList && target.classList.contains('js-save-comment')) {      // Guardar edición de comentario inline
            const commentId = target.getAttribute('data-comment-id');
            const taskId = target.getAttribute('data-task-id');
            const li = target.closest('li.comment-item');
            const textarea = li ? li.querySelector('.comment-edit-text') : null;
            const newContent = textarea ? textarea.value.trim() : '';
            // Clear any previous inline alert before submitting
            if (li) {
                const alertEl = li.querySelector('.comment-edit-alert');
                if (alertEl) {
                    alertEl.textContent = '';
                    alertEl.classList.remove('show', 'alert-error', 'alert-success');
                }
            }
            this._handleEditComment(taskId, commentId, newContent, li);
        } else if (target.classList && target.classList.contains('js-cancel-edit-comment')) {       // Cancelar edición de comentario inline
            const li = target.closest('li.comment-item');
            const original = li ? li.getAttribute('data-original-content') : '';
            const editContainer = li ? li.querySelector('.comment-edit-container') : null;
            // Clear inline alert on cancel
            const alertEl = li ? li.querySelector('.comment-edit-alert') : null;
            if (alertEl) {
                alertEl.textContent = '';
                alertEl.classList.remove('show', 'alert-error', 'alert-success');
            }
            if (li && editContainer) {
                const p = document.createElement('p');
                p.className = 'comment-content';
                p.textContent = original || '';
                editContainer.replaceWith(p);
            }
        } else if (id === 'leave-project-btn' || classes.includes('js-open-exit-project-modal')) {      // Abrir modal de salir del proyecto
            this.model.toggleExitProjectModal?.(true);
            this._toggleModal(document.getElementById('leave-project-modal'), true);
        } else if (id === 'leave-project-modal-close-btn' || id === 'leave-project-modal-cancel-btn') {     // Cerrar modal de salir del proyecto
            this._toggleModal(document.getElementById('leave-project-modal'), false);
            this.model.toggleExitProjectModal?.(false);
        }

        // Botones para cerrar modales
        else if (id === 'modal-close-btn' || id === 'modal-cancel-btn') {           // Cerrar modal de crear tarea
            // Limpiar alerta y formulario al cerrar modal
            const alertEl = document.getElementById('create-task-alert');
            if (alertEl) {
                alertEl.textContent = '';
                alertEl.classList.remove('show', 'alert-error', 'alert-success');
            }
            const formEl = document.getElementById('create-task-form');
            if (formEl) {
                formEl.reset();
            }
            this.model.toggleCreateTaskModal(false);
            this._toggleModal(document.getElementById('create-task-modal'), false);
            this.model.clearMessages();
        } else if (id === 'edit-modal-close-btn' || id === 'edit-modal-cancel-btn') {           // Cerrar modal de editar tarea
            const alertEl = document.getElementById('edit-task-alert');
            if (alertEl) {
                alertEl.textContent = '';
                alertEl.classList.remove('show', 'alert-error', 'alert-success');
            }
            const formEl = document.getElementById('edit-task-form');
            if (formEl) {
                formEl.reset();
            }
            this.model.toggleEditTaskModal(false);
            this._toggleModal(document.getElementById('edit-task-modal'), false);
            this.model.clearMessages();
        } else if (id === 'delete-modal-close-btn' || id === 'delete-modal-cancel-btn') {       // Cerrar modal de eliminar tarea
            this.model.toggleDeleteTaskModal(false);
            this._toggleModal(document.getElementById('delete-task-modal'), false);
        } else if (id === 'delete-project-modal-close-btn' || id === 'delete-project-cancel-btn') {     // Cerrar modal de eliminar proyecto
            this.model.toggleDeleteProjectModal(false);
            this._toggleModal(document.getElementById('delete-project-modal'), false);
        } else if (id === 'add-user-modal-close-btn' || id === 'add-user-cancel-btn') {         // Cerrar modal de añadir usuario
            // Limpiar alerta y formulario al cerrar modal
            const alertEl = document.getElementById('add-user-alert');
            if (alertEl) {
                alertEl.textContent = '';
                alertEl.classList.remove('show', 'alert-error', 'alert-success');
            }
            const formEl = document.getElementById('add-user-form');
            if (formEl) {
                formEl.reset();
            }
            this.model.toggleAddUserModal(false);
            this._toggleModal(document.getElementById('add-user-modal'), false);
            this.model.clearMessages();
        } else if (id === 'remove-users-modal-close-btn' || id === 'remove-users-modal-cancel-btn') {       // Cerrar modal de eliminar usuario
            const alertEl = document.getElementById('remove-users-alert');
            if (alertEl) {
                alertEl.textContent = '';
                alertEl.classList.remove('show', 'alert-error', 'alert-success');
            }
            const formEl = document.getElementById('remove-users-form');
            if (formEl) {
                formEl.reset();
            }
            this.model.toggleRemoveUserModal(false);
            this._toggleModal(document.getElementById('remove-users-modal'), false);
            this.model.clearMessages();
        } else if (id === 'edit-role-modal-close-btn' || id === 'edit-role-cancel-btn') {       // Cerrar modal de editar rol de usuario
            const alertEl = document.getElementById('edit-role-alert');
            if (alertEl) {
                alertEl.textContent = '';
                alertEl.classList.remove('show', 'alert-error', 'alert-success');
            }
            const formEl = document.getElementById('edit-role-form');
            if (formEl) {
                formEl.reset();
            }
            this.model.toggleEditRoleModal(false);
            this._toggleModal(document.getElementById('edit-role-modal'), false);
            this.model.clearMessages();
        } else if (id === 'comments-modal-close-btn' || id === 'comments-cancel-btn') {     // Cerrar modal de comentarios
            this.model.toggleCommentsModal(false);
            this._toggleModal(document.getElementById('comments-modal'), false);
            this.model.clearMessages();
            const alertEl = document.getElementById('comments-alert');
            if (alertEl) {
                alertEl.textContent = '';
                alertEl.classList.remove('show', 'alert-error', 'alert-success');
            }
            const commentInput = document.getElementById('comment-content');
            if (commentInput) commentInput.value = '';
        } else if (id === 'delete-comment-modal-close-btn' || id === 'delete-comment-cancel-btn') {     // Cerrar modal de eliminar comentario
            this._toggleModal(document.getElementById('delete-comment-modal'), false);
        } else if (id === 'confirm-delete-comment-btn') {               // Confirmar eliminación de comentario
            const commentId = document.getElementById('delete-comment-id')?.value;
            const taskId = document.getElementById('delete-comment-task-id')?.value;
            if (commentId && taskId) {
                this._handleDeleteComment(taskId, commentId);
            }
        }

        else if (id === 'confirm-delete-task-btn') {               // Confirmar eliminación de tarea
            this._handleDeleteTask();
        }

        else if (id === 'confirm-delete-project-btn') {         // Confirmar eliminación de proyecto
            this._handleDeleteProject();
        }
    }

    /**
     * 
     * @param {*} e 
     */
    _handleDelegatedChange(e) {
        const target = e.target;

        // Cambio en checkbox de tarea
        if (target.classList.contains('task-checkbox')) {
            this._handleTaskCheckboxChange(e);
        }
    }

    /**
     * 
     * @param {*} e 
     */
    _handleDelegatedSubmit(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const form = e.target;
        const formId = form.id;

        if (formId === 'create-task-form') {
            this._handleCreateTask(e);
        } else if (formId === 'edit-task-form') {
            this._handleEditTask(e);
        } else if (formId === 'add-user-form') {
            this._handleAddUser(e);
        } else if (formId === 'remove-users-form') {
            this._handleRemoveUser(e);
        } else if (formId === 'edit-role-form') {
            this._handleEditRole(e);
        } else if (formId === 'comments-form') {
            this._handleAddComment(e);
        } else if (formId === 'leave-project-form') {
            const projId = this.model.project.id;
            const userId = this.model.currentUserId;
            this.exitProject(projId, userId);
            // Cerrar modal tras confirmar
            this._toggleModal(document.getElementById('leave-project-modal'), false);
            this.model.toggleExitProjectModal?.(false);
        }
    }

    /**
     * 
     * @returns 
     */
    _populateEditTaskForm() {
        if (!this.currentEditingTask) return;

        document.getElementById('edit-task-id').value = this.currentEditingTask.id;
        document.getElementById('edit-task-name').value = this.currentEditingTask.name;
        document.getElementById('edit-task-user').value = this.currentEditingTask.user;
        document.getElementById('edit-task-status').value = this.currentEditingTask.state;
        document.getElementById('edit-task-priority').value = this.currentEditingTask.priority;
    }

    /**
     * 
     * @param {*} e 
     * @returns 
     */
    async _handleTaskCheckboxChange(e) {
        const checkbox = e.target;
        const taskId = checkbox.getAttribute('data-task-id');
        const isChecked = checkbox.checked;
        const newState = isChecked ? 1 : 0;

        try {
            const response = await fetch(`rest/project/${this.projectId}/task/${taskId}/toggle`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({
                    new_state: newState
                })
            });

            let result;
            try {
                result = await response.json();
            } catch (parseErr) {
                result = null; 
            }

            const hasSuccess = result && result.success;
            if (!response.ok || !hasSuccess) {
                checkbox.checked = !isChecked;
                return;
            }

            // Actualizar el estado de la tarea en el modelo
            const state = this.model && this.model.state ? this.model.state : {};
            const tasksList = Array.isArray(state.tasks) ? state.tasks : [];
            if (tasksList.length === 0 && this.projectId) {
                // Si no hay tareas cargadas, recargar desde backend
                await this._loadTaskData(this.projectId);
                this.render();
                return;
            }

            const task = tasksList.find(t => t.id === parseInt(taskId));
            if (task) {
                const prevState = task.state;
                const backendState = result && result.data && result.data.task ? result.data.task.state : newState;
                task.state = backendState;
                this.model.updateTask(parseInt(taskId), task);

                if (prevState !== backendState) {
                    const statsSource = (this.model.state && this.model.state.stats) ? this.model.state.stats : (this.model && this.model.stats ? this.model.stats : {});
                    const stats = { ...statsSource };
                    if (backendState === 1) {
                        stats.num_tasks_pending = Math.max(0, (stats.num_tasks_pending || 0) - 1);
                        stats.num_tasks_completed = (stats.num_tasks_completed || 0) + 1;
                    } else {
                        stats.num_tasks_completed = Math.max(0, (stats.num_tasks_completed || 0) - 1);
                        stats.num_tasks_pending = (stats.num_tasks_pending || 0) + 1;
                    }
                    const total = stats.total_tasks || 0;
                    stats.percent = total > 0 ? Math.round((stats.num_tasks_completed / total) * 100) : 0;
                    this.model.setStats(stats);
                }
            }

            // Refrescar la vista
            await this._loadTaskData(this.projectId);
            this.render();
        } catch (error) {
            checkbox.checked = !isChecked;
        }
    }

    async _handleCreateTask(e) {
        this.model.clearMessages();

        const formData = new FormData(e.target);
        const data = Object.fromEntries(formData);

        try {
            const response = await fetch(`rest/project/${this.projectId}/task`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({
                    task_name: data['task-name'],
                    task_user: data['task-user'],
                    task_priority: parseInt(data['task-priority']) || 2
                })
            });

            const result = await response.json();

            if (!response.ok) {
                const errorMsg = result.message || 'Error creating task';
                
                const alertEl = document.getElementById('create-task-alert');
                if (alertEl) {
                    alertEl.textContent = errorMsg;
                    alertEl.classList.remove('alert-success');
                    alertEl.classList.add('show', 'alert-error');
                }
                this.model.setErrors(errorMsg);
                return;
            }

            // Éxito
            const i18nData = this._getI18nData();
            const successMsg = i18nData.task_created_successfully || 'Task created successfully';
            
            const alertEl = document.getElementById('create-task-alert');
            if (alertEl) {
                alertEl.textContent = successMsg;
                alertEl.classList.remove('alert-error');
                alertEl.classList.add('show', 'alert-success');
            }
            this.model.setSuccessMessage(successMsg);
            document.getElementById('create-task-form').reset();
            
            // Cerrar modal y recargar datos tras un breve retraso
            setTimeout(() => {
                const alertEl = document.getElementById('create-task-alert');
                if (alertEl) {
                    alertEl.textContent = '';
                    alertEl.classList.remove('show', 'alert-error', 'alert-success');
                }
                this.model.clearMessages();
                this._toggleModal(document.getElementById('create-task-modal'), false);
                this.model.toggleCreateTaskModal(false);
                this._loadTaskData(this.projectId);
            }, 1500);
        } catch (error) {
            const alertEl = document.getElementById('create-task-alert');
            if (alertEl) {
                alertEl.textContent = error.message;
                alertEl.classList.remove('alert-success');
                alertEl.classList.add('show', 'alert-error');
            }
            this.model.setErrors(error.message);
        }
    }

    async _handleEditTask(e) {
        this.model.clearMessages();

        const formData = new FormData(e.target);
        const data = Object.fromEntries(formData);

        try {
            const taskId = data['id_task'];
            const response = await fetch(`rest/project/${this.projectId}/task/${taskId}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({
                    task_name: data['edit-task-name'],
                    task_user: parseInt(data['edit-task-user']) || 0,
                    task_status: parseInt(data['edit-task-status']) || 0,
                    task_priority: parseInt(data['edit-task-priority']) || 2
                })
            });

            const result = await response.json();
            const i18nData = this._getI18nData();
            const successMsg = i18nData.task_updated_successfully || 'Task updated successfully';
            const errorFallback = i18nData.task_update_error || 'Error updating task';

            const hasSuccess = result && result.success;
            if (!response.ok || !hasSuccess) {
                const statusMsg = response.statusText || '';
                let errorMsg = errorFallback;

                if (result && result.errors) {
                    if (Array.isArray(result.errors)) {
                        errorMsg = result.errors.join(' ');
                    } else if (typeof result.errors === 'object') {
                        errorMsg = Object.values(result.errors).flat().join(' ');
                    } else {
                        errorMsg = String(result.errors);
                    }
                } else if (result && result.message) {
                    errorMsg = result.message;
                } else if (statusMsg) {
                    errorMsg = statusMsg;
                }

                const localizedMsg = errorMsg || errorFallback;
                this.model.setErrors(localizedMsg);
                const alertEl = document.getElementById('edit-task-alert');
                if (alertEl) {
                    alertEl.textContent = localizedMsg;
                    alertEl.classList.remove('alert-success');
                    alertEl.classList.add('show', 'alert-error');
                }
                return;
            }

            this.model.setSuccessMessage(successMsg);
            const alertEl = document.getElementById('edit-task-alert');
            if (alertEl) {
                alertEl.textContent = successMsg;
                alertEl.classList.remove('alert-error');
                alertEl.classList.add('show', 'alert-success');
            }
            
            // Cerrar modal y recargar datos tras un breve retraso
            setTimeout(async () => {
                this._toggleModal(document.getElementById('edit-task-modal'), false);
                this.model.toggleEditTaskModal(false);
                this.model.clearMessages();
                const alertToClear = document.getElementById('edit-task-alert');
                if (alertToClear) {
                    alertToClear.textContent = '';
                    alertToClear.classList.remove('show', 'alert-error', 'alert-success');
                }
                await this._loadTaskData(this.projectId);
            }, 1500);
        } catch (error) {
            const localizedMsg = error.message || errorFallback;
            this.model.setErrors(localizedMsg);
            const alertEl = document.getElementById('edit-task-alert');
            if (alertEl) {
                alertEl.textContent = localizedMsg;
                alertEl.classList.remove('alert-success');
                alertEl.classList.add('show', 'alert-error');
            }
        }
    }

    async _handleDeleteTask() {
        if (!this.currentDeletingTaskId) return;

        try {
            const response = await fetch(`rest/project/${this.projectId}/task/${this.currentDeletingTaskId}`, {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include'
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                this.model.setErrors(result.message || 'Error deleting task');
                return;
            }

            this.model.setSuccessMessage('Task deleted successfully');
            
            // Cerrar modal y recargar datos tras un breve retraso
            this._toggleModal(document.getElementById('delete-task-modal'), false);
            this.model.toggleDeleteTaskModal(false);
            
            await this._loadTaskData(this.projectId);
        } catch (error) {
            this.model.setErrors(error.message);
        }
    }

    async _handleDeleteProject() {
        try {
            const response = await fetch(`rest/project/${this.projectId}`, {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include'
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                this.model.setErrors(result.message || 'Error deleting project');
                return;
            }

            // Redirigir al dashboard
            window.location.hash = '#dashboard';
        } catch (error) {
            this.model.setErrors(error.message);
        }
    }

    async exitProject(projectId, userId) {
            try {
                const response = await fetch(`rest/project/${projectId}/member`, {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({ user_id: userId })
                });
                const result = await response.json();
                if (response.ok && result.success) {
                    window.location.hash = '#dashboard';
                } else {
                    alert(result.message || 'Error al salir del proyecto');
                }
            } catch (err) {
                alert('Error de conexión');
            }
        }


    async _handleAddUser(e) {
        this.model.clearMessages();

        const formData = new FormData(e.target);
        const data = Object.fromEntries(formData);

        try {
            const response = await fetch(`rest/project/${this.projectId}/member`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({
                    email: data['email'] || '',
                    role: parseInt(data['role']) || 3
                })
            });

            const result = await response.json();

            // Comprobar si la respuesta es exitosa
            if (!response.ok && !result.success) {
                // Devuelve el mensaje de error directamente o en el campo message
                const errorMsg = result.message || result.error || 'Error adding user';
                const translatedMsg = this._translateServerMessage(errorMsg);
                
                const alertEl = document.getElementById('add-user-alert');
                if (alertEl) {
                    alertEl.textContent = translatedMsg;
                    alertEl.classList.remove('alert-success');
                    alertEl.classList.add('show', 'alert-error');
                }
                this.model.setErrors(translatedMsg);
                return;
            }

            // Éxito
            const i18nData = this._getI18nData();
            const successMsg = i18nData.user_added_successfully || 'User added successfully';
            
            const alertEl = document.getElementById('add-user-alert');
            if (alertEl) {
                alertEl.textContent = successMsg;
                alertEl.classList.remove('alert-error');
                alertEl.classList.add('show', 'alert-success');
            }
            this.model.setSuccessMessage(successMsg);
            document.getElementById('add-user-form').reset();
            
            // Cerrar modal y recargar datos tras un breve retraso
            setTimeout(() => {
                const alertEl = document.getElementById('add-user-alert');
                if (alertEl) {
                    alertEl.textContent = '';
                    alertEl.classList.remove('show', 'alert-error', 'alert-success');
                }
                // Clear messages from model to prevent re-rendering with message
                this.model.clearMessages();
                this._toggleModal(document.getElementById('add-user-modal'), false);
                this.model.toggleAddUserModal(false);
                // Reload data after cleanup
                this._loadTaskData(this.projectId);
            }, 2000);
        } catch (error) {
            const alertEl = document.getElementById('add-user-alert');
            if (alertEl) {
                alertEl.textContent = error.message;
                alertEl.classList.remove('alert-success');
                alertEl.classList.add('show', 'alert-error');
            }
            this.model.setErrors(error.message);
        }
    }

    _translateServerMessage(msg) {
        const i18n = this._getI18nData();
        
        // Mapear mensajes del servidor a claves i18n
        const messageMap = {
            'The user is already in the project or does not exist': i18n.user_not_found_or_already_in_project,
            'Role invalid': i18n.role_invalid,
            'You are not allowed to access this project': i18n.not_allowed_access_project
        };
        
        return messageMap[msg] || msg;
    }

    async _handleRemoveUser(e) {
        this.model.clearMessages();

        const formData = new FormData(e.target);
        const usersToDelete = formData.getAll('users_to_delete[]');

        // Validar que al menos un usuario esté seleccionado
        if (!usersToDelete || usersToDelete.length === 0) {
            const alertEl = document.getElementById('remove-users-alert');
            const i18n = this._getI18nData();
            alertEl.textContent = i18n.select_users_to_remove || 'Please select at least one user to remove';
            alertEl.classList.remove('alert-success');
            alertEl.classList.add('show', 'alert-error');
            return;
        }

        try {
            const response = await fetch(`rest/project/${this.projectId}/members`, {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ users_to_delete: usersToDelete })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                const errorMsg = result.errors ? result.errors[0] : result.message || 'Error removing users';
                this.model.setErrors(errorMsg);
                const alertEl = document.getElementById('remove-users-alert');
                alertEl.textContent = errorMsg;
                alertEl.classList.remove('alert-success');
                alertEl.classList.add('show', 'alert-error');
                return;
            }

            const i18n = this._getI18nData();
            const alertEl = document.getElementById('remove-users-alert');
            alertEl.textContent = i18n.users_removed_successfully || 'Users removed successfully';
            alertEl.classList.remove('alert-error');
            alertEl.classList.add('show', 'alert-success');
            
            this.model.setSuccessMessage('Users removed successfully');
            document.getElementById('remove-users-form').reset();
            
            // Cerrar modal tras un breve retraso para mostrar el mensaje de éxito
            setTimeout(async () => {
                // Cerrar modal y recargar datos primero
                this._toggleModal(document.getElementById('remove-users-modal'), false);
                this.model.toggleRemoveUserModal(false);
                await this._loadTaskData(this.projectId);
                
                // Limpiar alerta DESPUÉS de recargar para asegurar un estado limpio
                const currentAlertEl = document.getElementById('remove-users-alert');
                if (currentAlertEl) {
                    currentAlertEl.textContent = '';
                    currentAlertEl.classList.remove('show', 'alert-error', 'alert-success');
                }
            }, 1500);
        } catch (error) {
            const alertEl = document.getElementById('remove-users-alert');
            if (alertEl) {
                alertEl.textContent = error.message;
                alertEl.classList.remove('alert-success');
                alertEl.classList.add('show', 'alert-error');
            }
            this.model.setErrors(error.message);
        }
    }

    async _handleEditRole(e) {
        this.model.clearMessages();

        const formData = new FormData(e.target);
        const data = Object.fromEntries(formData);

        try {
            const response = await fetch(`rest/project/${this.projectId}/member/${this.currentEditingUserAlias}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({
                    role: parseInt(data['role']) || 3
                })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                const errorMsg = result.errors ? result.errors[0] : result.message || 'Error updating role';
                this.model.setErrors(errorMsg);
                document.getElementById('edit-role-alert').textContent = errorMsg;
                document.getElementById('edit-role-alert').classList.remove('alert-success');
                document.getElementById('edit-role-alert').classList.add('show', 'alert-error');
                return;
            }

            this.model.setSuccessMessage('Role updated successfully');
            const alertEl = document.getElementById('edit-role-alert');
            alertEl.textContent = 'Role updated successfully';
            alertEl.classList.remove('alert-error');
            alertEl.classList.add('show', 'alert-success');
            
            // Cerrar modal y recargar datos tras un breve retraso
            setTimeout(async () => {
                this._toggleModal(document.getElementById('edit-role-modal'), false);
                this.model.toggleEditRoleModal(false);
                alertEl.textContent = '';
                alertEl.classList.remove('show', 'alert-error', 'alert-success');
                
                await this._loadTaskData(this.projectId);
            }, 1500);
        } catch (error) {
            this.model.setErrors(error.message);
            const alertEl = document.getElementById('edit-role-alert');
            alertEl.textContent = error.message;
            alertEl.classList.remove('alert-success');
            alertEl.classList.add('show', 'alert-error');
        }
    }

    async _loadComments(taskId) {
        try {
            const response = await fetch(`rest/project/${this.projectId}/task/${taskId}/comments`, {
                credentials: 'include'
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                const errorMsg = result.errors ? result.errors[0] : result.message || 'Error loading comments';
                this.model.setErrors(errorMsg);
                const alertEl = document.getElementById('comments-alert');
                if (alertEl) {
                    alertEl.textContent = errorMsg;
                    alertEl.classList.remove('alert-success');
                    alertEl.classList.add('show', 'alert-error');
                }
                return;
            }
            const commentsRaw = result.data?.comments || result.comments || [];
            const comments = commentsRaw.map(c => ({
                id: c.id,
                id_task: c.id_task,
                id_user: c.id_user,
                user_alias: c.user_alias || c.alias,
                content: c.content,
                created_at: c.created_at
            }));
            this.model.setComments(comments);
            // Re-render para actualizar la plantilla y mantener el modal abierto
            this.render();
            this._toggleModal(document.getElementById('comments-modal'), true);
        } catch (error) {
            this.model.setErrors(error.message);
            const alert = document.getElementById('comments-alert');
            if (alert) {
                alert.textContent = error.message;
                alert.classList.remove('alert-success');
                alert.classList.add('show', 'alert-error');
            }
        }
    }

    async _handleAddComment(e) {
        this.model.clearMessages();

        const formData = new FormData(e.target);
        const data = Object.fromEntries(formData);
        const taskId = data['task_id'];
        const content = data['comment-content'];

        try {
            const response = await fetch(`rest/project/${this.projectId}/task/${taskId}/comment`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ content })
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                const errorMsg = result.errors ? result.errors[0] : result.message || 'Error adding comment';
                this.model.setErrors(errorMsg);
                const alertEl = document.getElementById('comments-alert');
                if (alertEl) {
                    alertEl.textContent = errorMsg;
                    alertEl.classList.remove('alert-success');
                    alertEl.classList.add('show', 'alert-error');
                }
                return;
            }
            // Refrescar lista de comentarios
            await this._loadComments(taskId);
            // Resetear formulario
            const commentInput = document.getElementById('comment-content');
            if (commentInput) commentInput.value = '';
            this.model.setSuccessMessage('Comment added successfully');
        } catch (error) {
            this.model.setErrors(error.message);
            const alertEl = document.getElementById('comments-alert');
            if (alertEl) {
                alertEl.textContent = error.message;
                alertEl.classList.remove('alert-success');
                alertEl.classList.add('show', 'alert-error');
            }
        }
    }

    async _handleDeleteComment(taskId, commentId) {
        try {
            const response = await fetch(`rest/project/${this.projectId}/task/${taskId}/comment/${commentId}`, {
                method: 'DELETE',
                credentials: 'include'
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                return; 
            }
            await this._loadComments(taskId);
            this._toggleModal(document.getElementById('delete-comment-modal'), false);
        } catch (error) {
            // Error silencioso en modal 
        }
    }

    async _handleEditComment(taskId, commentId, newContent, liEl = null) {
        try {
            const response = await fetch(`rest/project/${this.projectId}/task/${taskId}/comment/${commentId}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ content: newContent })
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                // Mostrar error de validación en línea
                if (liEl) {
                    const alertEl = liEl.querySelector('.comment-edit-alert');
                    if (alertEl) {
                        const errs = result?.errors;
                        let msg = '';
                        if (Array.isArray(errs)) {
                            msg = errs[0] || (result.message || 'Error editing comment');
                        } else if (errs && typeof errs === 'object') {
                            const firstKey = Object.keys(errs)[0];
                            msg = errs[firstKey] || (result.message || 'Error editing comment');
                        } else {
                            msg = result.message || response.statusText || 'Error editing comment';
                        }
                        alertEl.textContent = msg;
                        alertEl.classList.remove('alert-success');
                        alertEl.classList.add('show', 'alert-error');
                    }
                }
                return;
            }
            // Cerrar editor en línea inmediatamente tras el éxito
            if (liEl) {
                // Limpiar alerta en línea tras el éxito
                const alertEl = liEl.querySelector('.comment-edit-alert');
                if (alertEl) {
                    alertEl.textContent = '';
                    alertEl.classList.remove('show', 'alert-error', 'alert-success');
                }
                const editContainer = liEl.querySelector('.comment-edit-container');
                if (editContainer) {
                    const p = document.createElement('p');
                    p.className = 'comment-content';
                    p.textContent = newContent || '';
                    editContainer.replaceWith(p);
                    liEl.setAttribute('data-original-content', newContent || '');
                }
            }
            await this._loadComments(taskId);
        } catch (error) {
        }
    }

    
}
export default TaskComponent;
