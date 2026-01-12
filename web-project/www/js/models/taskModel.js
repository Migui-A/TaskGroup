class TaskModel extends Fronty.Model {
    constructor() {
        super('TaskModel');
        this.project = {};
        this.tasks = [];
        this.members = [];
        this.availableUsers = [];
        this.stats = {
            total_tasks: 0,
            num_tasks_pending: 0,
            num_tasks_completed: 0,
            percent: 0
        };
        this.currentLanguage = sessionStorage.getItem('language') || 'es';
        this.currentUserId = null;
        this.userRole = null;
        this.isProjectCreator = false;
        this.showCreateTaskModal = false;
        this.showEditTaskModal = false;
        this.showDeleteTaskModal = false;
        this.showDeleteProjectModal = false;
        this.showAddUserModal = false;
        this.showRemoveUserModal = false;
        this.showEditRoleModal = false;
        this.showCommentsModal = false;
        this.editingTaskId = null;
        this.deletingTaskId = null;
        this.commentingTaskId = null;
        this.editingUserId = null;
        this.editingUserAlias = null;
        this.editingUserRole = null;
        this.isLoading = false;
        this.errors = [];
        this.successMessage = '';
        this.comments = [];
        this.commentingTaskName = '';
    }

    /**
     * Establece el proyecto actual en el modelo.
     * @param {Object} project Objeto del proyecto
     */
    setProject(project) {
        this.set(m => { m.project = project; });
    }

    /**
     * Establece la lista de tareas en el modelo.
     * @param {Array} tasks Array de tareas
     */
    setTasks(tasks) {
        this.set(m => { m.tasks = tasks; });
    }

    /**
     * Establece la lista de miembros del proyecto.
     * @param {Array} members Array de miembros
     */
    setMembers(members) {
        this.set(m => { m.members = members; });
    }

    /**
     * Establece los usuarios disponibles para añadir al proyecto.
     * @param {Array} users Array de usuarios
     */
    setAvailableUsers(users) {
        this.set(m => { m.availableUsers = users; });
    }

    /**
     * Establece las estadísticas del proyecto.
     * @param {Object} stats Objeto de estadísticas
     */
    setStats(stats) {
        this.set(m => { m.stats = stats; });
    }

    /**
     * Establece el idioma actual del modelo.
     * @param {string} language Idioma ('es', 'en', ...)
     */
    setCurrentLanguage(language) {
        this.set(m => { m.currentLanguage = language; });
        sessionStorage.setItem('language', language);
    }

    /**
     * Establece el ID del usuario actual.
     * @param {number} userId ID de usuario
     */
    setCurrentUserId(userId) {
        this.set(m => { m.currentUserId = userId; });
    }

    /**
     * Establece el rol del usuario actual.
     * @param {number} role Rol de usuario
     */
    setUserRole(role) {
        this.set(m => { m.userRole = role; });
    }

    /**
     * Indica si el usuario es el creador del proyecto.
     * @param {boolean} isCreator Booleano
     */
    setIsProjectCreator(isCreator) {
        this.set(m => { m.isProjectCreator = isCreator; });
    }

    /**
     * Muestra u oculta el modal de crear tarea.
     * @param {boolean} show Booleano
     */
    toggleCreateTaskModal(show) {
        this.set(m => { m.showCreateTaskModal = show; });
    }

    /**
     * Muestra u oculta el modal de editar tarea y establece el ID de la tarea a editar.
     * @param {boolean} show Booleano
     * @param {number|null} taskId ID de la tarea
     */
    toggleEditTaskModal(show, taskId = null) {
        this.set(m => { 
            m.showEditTaskModal = show;
            if (taskId) {
                m.editingTaskId = taskId;
            }
        });
    }

    /**
     * Muestra u oculta el modal de eliminar tarea y establece el ID de la tarea a eliminar.
     * @param {boolean} show Booleano
     * @param {number|null} taskId ID de la tarea
     */
    toggleDeleteTaskModal(show, taskId = null) {
        this.set(m => { 
            m.showDeleteTaskModal = show;
            if (taskId) {
                m.deletingTaskId = taskId;
            }
        });
    }

    /**
     * Muestra u oculta el modal de eliminar proyecto.
     * @param {boolean} show Booleano
     */
    toggleDeleteProjectModal(show) {
        this.set(m => { m.showDeleteProjectModal = show; });
    }

    /**
     * Muestra u oculta el modal de añadir usuario.
     * @param {boolean} show Booleano
     */
    toggleAddUserModal(show) {
        this.set(m => { m.showAddUserModal = show; });
    }

    /**
     * Muestra u oculta el modal de eliminar usuario.
     * @param {boolean} show Booleano
     */
    toggleRemoveUserModal(show) {
        this.set(m => { m.showRemoveUserModal = show; });
    }

    /**
     * Muestra u oculta el modal de editar rol y establece los datos del usuario a editar.
     * @param {boolean} show Booleano
     * @param {number|null} userId ID de usuario
     * @param {string|null} userAlias Alias de usuario
     * @param {number|null} userRole Rol de usuario
     */
    toggleEditRoleModal(show, userId = null, userAlias = null, userRole = null) {
        this.set(m => { 
            m.showEditRoleModal = show;
            if (userId) {
                m.editingUserId = userId;
                m.editingUserAlias = userAlias;
                m.editingUserRole = userRole;
            }
        });
    }

    /**
     * Muestra u oculta el modal de comentarios y establece la tarea asociada.
     * @param {boolean} show Booleano
     * @param {number|null} taskId ID de la tarea
     * @param {string} taskName Nombre de la tarea
     */
    toggleCommentsModal(show, taskId = null, taskName = '') {
        this.set(m => {
            m.showCommentsModal = show;
            if (taskId) {
                m.commentingTaskId = taskId;
                m.commentingTaskName = taskName || '';
            }
            if (!show) {
                m.commentingTaskName = '';
            }
        });
    }

    /**
     * Establece la lista de comentarios de la tarea.
     * @param {Array} comments Array de comentarios
     */
    setComments(comments) {
        this.set(m => { m.comments = comments || []; });
    }

    /**
     * Cambia el estado de carga del modelo.
     * @param {boolean} loading Booleano
     */
    setLoading(loading) {
        this.set(m => { m.isLoading = loading; });
    }

    /**
     * Establece los errores en el modelo.
     * @param {Array|Object|string} errors Array de errores o error único
     */
    setErrors(errors) {
        this.set(m => { m.errors = Array.isArray(errors) ? errors : [errors]; });
    }

    /**
     * Establece el mensaje de éxito en el modelo.
     * @param {string} message Mensaje de éxito
     */
    setSuccessMessage(message) {
        this.set(m => { m.successMessage = message; });
    }

    /**
     * Limpia los mensajes de error y éxito en el modelo.
     */
    clearMessages() {
        this.set(m => { 
            m.errors = [];
            m.successMessage = '';
        });
    }

    /**
     * Añade una tarea al modelo.
     * @param {Object} task Objeto de la tarea
     */
    addTask(task) {
        const tasks = [...this.state.tasks, task];
        this.setTasks(tasks);
    }

    /**
     * Actualiza una tarea existente en el modelo.
     * @param {number} taskId ID de la tarea
     * @param {Object} updatedTask Objeto de la tarea actualizada
     */
    updateTask(taskId, updatedTask) {
        const tasksSource = Array.isArray(this.state?.tasks) ? this.state.tasks : [];
        const tasks = tasksSource.map(t => t.id === taskId ? updatedTask : t);
        this.setTasks(tasks);
    }

    /**
     * Elimina una tarea del modelo.
     * @param {number} taskId ID de la tarea
     */
    removeTask(taskId) {
        const tasks = this.state.tasks.filter(t => t.id !== taskId);
        this.setTasks(tasks);
    }

    /**
     * Actualiza un miembro del proyecto en el modelo.
     * @param {number} memberId ID del miembro
     * @param {Object} updatedMember Objeto del miembro actualizado
     */
    updateMember(memberId, updatedMember) {
        const members = this.state.members.map(m => m.id === memberId ? updatedMember : m);
        this.setMembers(members);
    }

    /**
     * Elimina un miembro del proyecto en el modelo.
     * @param {number} memberId ID del miembro
     */
    removeMember(memberId) {
        const members = this.state.members.filter(m => m.id !== memberId);
        this.setMembers(members);
    }
}

export default TaskModel;
