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

    setProject(project) {
        this.set(m => { m.project = project; });
    }

    setTasks(tasks) {
        this.set(m => { m.tasks = tasks; });
    }

    setMembers(members) {
        this.set(m => { m.members = members; });
    }

    setAvailableUsers(users) {
        this.set(m => { m.availableUsers = users; });
    }

    setStats(stats) {
        this.set(m => { m.stats = stats; });
    }

    setCurrentLanguage(language) {
        this.set(m => { m.currentLanguage = language; });
        sessionStorage.setItem('language', language);
    }

    setCurrentUserId(userId) {
        this.set(m => { m.currentUserId = userId; });
    }

    setUserRole(role) {
        this.set(m => { m.userRole = role; });
    }

    setIsProjectCreator(isCreator) {
        this.set(m => { m.isProjectCreator = isCreator; });
    }

    toggleCreateTaskModal(show) {
        this.set(m => { m.showCreateTaskModal = show; });
    }

    toggleEditTaskModal(show, taskId = null) {
        this.set(m => { 
            m.showEditTaskModal = show;
            if (taskId) {
                m.editingTaskId = taskId;
            }
        });
    }

    toggleDeleteTaskModal(show, taskId = null) {
        this.set(m => { 
            m.showDeleteTaskModal = show;
            if (taskId) {
                m.deletingTaskId = taskId;
            }
        });
    }

    toggleDeleteProjectModal(show) {
        this.set(m => { m.showDeleteProjectModal = show; });
    }

    toggleAddUserModal(show) {
        this.set(m => { m.showAddUserModal = show; });
    }

    toggleRemoveUserModal(show) {
        this.set(m => { m.showRemoveUserModal = show; });
    }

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

    setComments(comments) {
        this.set(m => { m.comments = comments || []; });
    }

    setLoading(loading) {
        this.set(m => { m.isLoading = loading; });
    }

    setErrors(errors) {
        this.set(m => { m.errors = Array.isArray(errors) ? errors : [errors]; });
    }

    setSuccessMessage(message) {
        this.set(m => { m.successMessage = message; });
    }

    clearMessages() {
        this.set(m => { 
            m.errors = [];
            m.successMessage = '';
        });
    }

    addTask(task) {
        const tasks = [...this.state.tasks, task];
        this.setTasks(tasks);
    }

    updateTask(taskId, updatedTask) {
        const tasksSource = Array.isArray(this.state?.tasks) ? this.state.tasks : [];
        const tasks = tasksSource.map(t => t.id === taskId ? updatedTask : t);
        this.setTasks(tasks);
    }

    removeTask(taskId) {
        const tasks = this.state.tasks.filter(t => t.id !== taskId);
        this.setTasks(tasks);
    }

    updateMember(memberId, updatedMember) {
        const members = this.state.members.map(m => m.id === memberId ? updatedMember : m);
        this.setMembers(members);
    }

    removeMember(memberId) {
        const members = this.state.members.filter(m => m.id !== memberId);
        this.setMembers(members);
    }
}

export default TaskModel;
