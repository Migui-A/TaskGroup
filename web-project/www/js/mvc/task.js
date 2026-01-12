function changeLanguage(lang) {
    window.location.href = 'index.php?controller=language&action=change&lang=' + lang;
}

document.addEventListener('DOMContentLoaded', () => {

    // --- Language Selector ---
    const langSelectors = document.querySelectorAll('.language-selector');
    langSelectors.forEach(langSelector => {
        const langBtnToggle = langSelector.querySelector('.lang-btn-toggle');
        const langOptions = langSelector.querySelectorAll('.lang-option');

        if (langBtnToggle) {
            langBtnToggle.addEventListener('click', () => {
                langSelector.classList.toggle('active');
            });
        }

        langOptions.forEach(option => {
            option.addEventListener('click', () => {
                const lang = option.getAttribute('data-lang');
                changeLanguage(lang);
            });
        });
    });

    document.addEventListener('click', (e) => {
        langSelectors.forEach(langSelector => {
            if (!langSelector.contains(e.target)) {
                langSelector.classList.remove('active');
            }
        });
    });

    const pendingTaskList = document.getElementById('pending-tasks-list');
    const resolvedTaskList = document.getElementById('resolved-tasks-list');

    // --- Lógica de Filtro de Tareas: Alternar entre Pendientes y Resueltas ---

    // Elementos de los botones (TABS)
    const btnFilterPending = document.getElementById('btn-filter-pending');
    const btnFilterResolved = document.getElementById('btn-filter-resolved');

    /**
     * Función genérica para alternar entre dos pestañas/filtros y sus contenidos.
     */
    const switchFilter = (tabToActivate, tabToDeactivate, listToShow, listToHide) => {
        // Manejo de las clases 'active' en los botones
        tabToDeactivate.classList.remove('active');
        tabToActivate.classList.add('active');

        // Manejo de la clase 'hidden' en las listas
        listToHide.classList.add('hidden');
        listToShow.classList.remove('hidden');
    };


    // Asignación de Eventos del Filtro
    if (btnFilterPending && btnFilterResolved && pendingTaskList && resolvedTaskList) {

        // Al hacer click en PENDIENTES
        btnFilterPending.addEventListener('click', () => {
            switchFilter(btnFilterPending, btnFilterResolved, pendingTaskList, resolvedTaskList);
        });

        // Al hacer click en RESUELTAS
        btnFilterResolved.addEventListener('click', () => {
            switchFilter(btnFilterResolved, btnFilterPending, resolvedTaskList, pendingTaskList);
        });
    }

    // ----------------------------------------------------------------------------------
    // --- LÓGICA DE CHECKBOX: MODIFICAR ESTADO DE LA TAREA (ASÍNCRONO) ---
    // ----------------------------------------------------------------------------------

    document.querySelectorAll('.task-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function () {
            const taskItemElement = this.closest('.task-item');
            const taskId = taskItemElement ? taskItemElement.getAttribute('data-task-id') : null;

            if (!taskId) {
                console.error("El ID de la tarea no está disponible en el elemento padre.");
                return;
            }

            // Determina el nuevo estado: 1 (Resuelta) si está marcado, 0 (Pendiente) si está desmarcado
            const newState = this.checked ? 1 : 0;

            // Llamada a la función asíncrona para actualizar
            updateTaskStatus(taskId, newState, this);
        });
    });

    /**
     * Envía la solicitud de actualización al servidor (FETCH) y maneja el movimiento visual.
     */
    async function updateTaskStatus(taskId, newState, checkboxElement) {
        const url = `index.php?controller=task&action=toggleState`;
        const taskItem = checkboxElement.closest('.task-item');

        // Deshabilita el checkbox mientras se procesa la solicitud
        checkboxElement.disabled = true;

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                // Asegúrate de que PHP reciba 'id_task' y 'state'
                body: `id_task=${taskId}&state=${newState}`,
            });

            if (!response.ok) {
                throw new Error(`Error HTTP: ${response.status}`);
            }

            const result = await response.json();

            if (result.success !== true) {
                throw new Error(result.message || 'La actualización falló en el servidor.');
            }

            // ÉXITO: Hacemos el movimiento visual
            if (newState === 1) { // Mover a Resueltas
                taskItem.classList.add('resolved-item');
                // Lo movemos a la lista de Resueltas
                resolvedTaskList.prepend(taskItem);
            } else { // Mover a Pendientes
                taskItem.classList.remove('resolved-item');
                // Lo movemos a la lista de Pendientes
                pendingTaskList.prepend(taskItem);
            }

            // Recargar la página después de 500ms para actualizar estadísticas
            setTimeout(() => {
                location.reload();
            }, 500);

        } catch (error) {
            console.error('Fallo al actualizar el estado de la tarea:', error.message);
            alert('No se pudo actualizar el estado de la tarea. Inténtalo de nuevo.');

            // FALLO: Revertir el estado del checkbox
            checkboxElement.checked = !checkboxElement.checked;

        } finally {
            // Vuelve a habilitar el checkbox
            checkboxElement.disabled = false;
        }
    }


    // ----------------------------------------------------------------------------------
    // --- LÓGICA DE MODALES ---
    // ----------------------------------------------------------------------------------

    // --- Modal: CREAR TAREA ---
    const createTaskModal = document.getElementById('create-task-modal');
    const closeModalBtn = document.getElementById('modal-close-btn');
    const cancelModalBtn = document.getElementById('modal-cancel-btn');
    const openModalBtn = document.querySelector('.js-open-create-task-modal');

    const openModal = () => createTaskModal.classList.remove('hidden');
    const closeModal = () => createTaskModal.classList.add('hidden');

    if (openModalBtn) openModalBtn.addEventListener('click', openModal);
    if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
    if (cancelModalBtn) cancelModalBtn.addEventListener('click', closeModal);
    
    // Cerrar modal al hacer clic en el overlay
    if (createTaskModal) {
        createTaskModal.addEventListener('click', (event) => {
            if (event.target === createTaskModal) closeModal();
        });
    }

    // --- Modal: AÑADIR USUARIO ---
    const addUserModal = document.getElementById('add-user-modal');
    const closeUserModalBtn = document.getElementById('user-modal-close-btn');
    const cancelUserModalBtn = document.getElementById('user-modal-cancel-btn');
    const openUserModalBtns = document.querySelectorAll('.js-open-add-user-modal');

    const openUserModal = () => addUserModal.classList.remove('hidden');
    const closeUserModal = () => addUserModal.classList.add('hidden');

    openUserModalBtns.forEach(btn => btn.addEventListener('click', openUserModal));
    if (closeUserModalBtn) closeUserModalBtn.addEventListener('click', closeUserModal);
    if (cancelUserModalBtn) cancelUserModalBtn.addEventListener('click', closeUserModal);
    
    // Cerrar modal al hacer clic en el overlay
    if (addUserModal) {
        addUserModal.addEventListener('click', (event) => {
            if (event.target === addUserModal) closeUserModal();
        });
    }

    // --- Modal: ELIMINAR USUARIOS DEL PROYECTO ---
    const removeUsersModal = document.getElementById('remove-users-modal');
    const closeRemoveUsersModalBtn = document.getElementById('remove-users-modal-close-btn');
    const cancelRemoveUsersModalBtn = document.getElementById('remove-users-modal-cancel-btn');
    const openRemoveUsersModalBtns = document.querySelectorAll('.js-open-remove-user-modal');

    const openRemoveUsersModal = () => removeUsersModal.classList.remove('hidden');
    const closeRemoveUsersModal = () => removeUsersModal.classList.add('hidden');

    openRemoveUsersModalBtns.forEach(btn => btn.addEventListener('click', openRemoveUsersModal));
    if (closeRemoveUsersModalBtn) closeRemoveUsersModalBtn.addEventListener('click', closeRemoveUsersModal);
    if (cancelRemoveUsersModalBtn) cancelRemoveUsersModalBtn.addEventListener('click', closeRemoveUsersModal);
    
    // Cerrar modal al hacer clic en el overlay
    if (removeUsersModal) {
        removeUsersModal.addEventListener('click', (event) => {
            if (event.target === removeUsersModal) closeRemoveUsersModal();
        });
    }

    // --- Modal: EDITAR ROL DE USUARIO ---
    const editRoleModal = document.getElementById('edit-role-modal');
    const closeEditRoleModalBtn = document.getElementById('edit-role-modal-close-btn');
    const cancelEditRoleModalBtn = document.getElementById('edit-role-modal-cancel-btn');
    const openEditRoleModalBtns = document.querySelectorAll('.js-open-edit-role-modal');
    const editRoleUsernameInput = document.getElementById('edit-role-username');
    const editRoleSelect = document.getElementById('edit-role-select');
    const editRoleSubtitle = document.getElementById('edit-role-subtitle');

    const openEditRoleModal = (e) => {
        const userAlias = e.currentTarget.getAttribute('data-user-alias');
        const userRole = e.currentTarget.getAttribute('data-user-role');
        
        editRoleUsernameInput.value = userAlias;
        editRoleSubtitle.textContent = `Cambiar rol de: ${userAlias}`;
        
        // Mapear el número de rol al valor del select
        const roleMap = {'1': 'admin', '2': 'creator', '3': 'lector'};
        editRoleSelect.value = roleMap[userRole] || '';
        
        editRoleModal.classList.remove('hidden');
    };
    const closeEditRoleModal = () => editRoleModal.classList.add('hidden');

    openEditRoleModalBtns.forEach(btn => btn.addEventListener('click', openEditRoleModal));
    if (closeEditRoleModalBtn) closeEditRoleModalBtn.addEventListener('click', closeEditRoleModal);
    if (cancelEditRoleModalBtn) cancelEditRoleModalBtn.addEventListener('click', closeEditRoleModal);
    
    // Cerrar modal al hacer clic en el overlay
    if (editRoleModal) {
        editRoleModal.addEventListener('click', (event) => {
            if (event.target === editRoleModal) closeEditRoleModal();
        });
    }

    // --- Modal: EDITAR TAREA ---
    const editTaskModal = document.getElementById('edit-task-modal');
    const openEditModalBtns = document.querySelectorAll('.js-open-edit-task-modal');
    const closeEditModalBtn = document.getElementById('edit-modal-close-btn');
    const cancelEditModalBtn = document.getElementById('edit-modal-cancel-btn');

    const editTaskIdInput = document.getElementById('edit-task-id');
    const editTaskNameInput = document.getElementById('edit-task-name');


    const closeEditModal = () => editTaskModal.classList.add('hidden');

    const openEditModal = (e) => {
        const taskItem = e.currentTarget.closest('.task-item');
        const taskId = taskItem.getAttribute('data-task-id');
        const taskTitle = taskItem.querySelector('.task-title').textContent;
        const taskState = taskItem.classList.contains('resolved-item') ? "1" : "0";

        if (editTaskIdInput) {
            editTaskIdInput.value = taskId;
        }
        if (editTaskNameInput) {
            editTaskNameInput.value = taskTitle;
        }

        // Rellenar estado correctamente
        const editTaskStatusInput = document.getElementById('edit-task-status');
        if (editTaskStatusInput) {
            editTaskStatusInput.value = taskState;
        }

        editTaskModal.classList.remove('hidden');
    };


    openEditModalBtns.forEach(btn => btn.addEventListener('click', openEditModal));
    if (closeEditModalBtn) closeEditModalBtn.addEventListener('click', closeEditModal);
    if (cancelEditModalBtn) cancelEditModalBtn.addEventListener('click', closeEditModal);
    
    // Cerrar modal al hacer clic en el overlay
    if (editTaskModal) {
        editTaskModal.addEventListener('click', (event) => {
            if (event.target === editTaskModal) closeEditModal();
        });
    }


    // --- Modal: ELIMINAR PROYECTO ---
    const deleteProjectModal = document.getElementById('delete-project-modal');
    const openDeleteModalBtn = document.querySelector('.js-open-delete-project-modal');
    const closeDeleteModalBtn = document.getElementById('delete-modal-close-btn');
    const cancelDeleteModalBtn = document.getElementById('delete-modal-cancel-btn');

    const openDeleteModal = () => deleteProjectModal.classList.remove('hidden');
    const closeDeleteModal = () => deleteProjectModal.classList.add('hidden');

    if (openDeleteModalBtn) openDeleteModalBtn.addEventListener('click', openDeleteModal);
    if (closeDeleteModalBtn) closeDeleteModalBtn.addEventListener('click', closeDeleteModal);
    if (cancelDeleteModalBtn) cancelDeleteModalBtn.addEventListener('click', closeDeleteModal);
    
    // Cerrar modal al hacer clic en el overlay
    if (deleteProjectModal) {
        deleteProjectModal.addEventListener('click', (event) => {
            if (event.target === deleteProjectModal) closeDeleteModal();
        });
    }


    // --- Modal: ELIMINAR TAREA ---
    const deleteTaskModal = document.getElementById('delete-task-modal');
    const openDeleteTaskModalBtns = document.querySelectorAll('.js-open-delete-task-modal');
    const deleteTaskCloseBtn = document.getElementById('delete-task-modal-close-btn');
    const deleteTaskCancelBtn = document.getElementById('delete-task-modal-cancel-btn');

    // Elementos necesarios para el envío del formulario
    const deleteTaskForm = document.getElementById('delete-task-form');
    const deleteTaskIDInput = document.getElementById('delete-task-id-input');
    const confirmTaskDeleteBtn = document.getElementById('confirm-task-delete-btn');


    // Abre el modal e inyecta el ID de la tarea
    const openDeleteTaskModal = (e) => {
        const taskItem = e.currentTarget.closest('.task-item');
        const taskId = taskItem.getAttribute('data-task-id');

        if (deleteTaskIDInput && taskId) {
            deleteTaskIDInput.value = taskId;
            deleteTaskModal.classList.remove('hidden');
        } else {
            console.error("No se pudo obtener el ID de la tarea o el input no existe.");
        }
    };

    // Cierra el modal
    const closeDeleteTaskModal = () => {
        deleteTaskModal.classList.add('hidden');
        if (deleteTaskIDInput) {
            deleteTaskIDInput.value = '';
        }
    };

    // Envía el formulario al controlador (Acción de Confirmar)
    const sendDeleteRequest = () => {
        if (deleteTaskIDInput.value && deleteTaskForm) {
            // Configuramos la acción del formulario y el método
            deleteTaskForm.method = 'POST';
            deleteTaskForm.action = 'index.php?controller=task&action=delete';

            // Enviamos el formulario
            deleteTaskForm.submit();
        } else {
            console.error("ID de tarea faltante o formulario no encontrado. No se puede eliminar.");
            closeDeleteTaskModal();
        }
    };


    // --- Asignación de Eventos del Modal de Borrado de Tarea ---

    // Abre modal (para cada ícono de papelera)
    openDeleteTaskModalBtns.forEach(btn => btn.addEventListener('click', openDeleteTaskModal));

    // Cierra modal
    if (deleteTaskCloseBtn) {
        deleteTaskCloseBtn.addEventListener('click', closeDeleteTaskModal);
    }
    if (deleteTaskCancelBtn) {
        deleteTaskCancelBtn.addEventListener('click', closeDeleteTaskModal);
    }

    // Confirma la eliminación
    if (confirmTaskDeleteBtn) {
        confirmTaskDeleteBtn.addEventListener('click', sendDeleteRequest);
    }
    
    // Cerrar modal al hacer clic en el overlay
    if (deleteTaskModal) {
        deleteTaskModal.addEventListener('click', (event) => {
            if (event.target === deleteTaskModal) closeDeleteTaskModal();
        });
    }

    // --- Manejador del Formulario de Crear Tarea ---
    setupFormHandler(
        'create-task-form',
        'create-task-alert',
        () => {
            closeModal();
            setTimeout(() => location.reload(), 1000);
        },
        'index.php?controller=task&action=add'
    );

    // --- Manejador del Formulario de Editar Tarea ---
    setupFormHandler(
        'edit-task-form',
        'edit-task-alert',
        () => {
            closeEditModal();
            setTimeout(() => location.reload(), 1000);
        },
        'index.php?controller=task&action=edit'
    );

    // --- Manejador del Formulario de Añadir Usuario ---
    setupFormHandler(
        'add-user-form',
        'add-user-alert',
        () => {
            closeUserModal();
            setTimeout(() => location.reload(), 1000);
        },
        'index.php?controller=membership&action=add'
    );

    // --- Manejador del Formulario de Eliminar Usuarios ---
    setupFormHandler(
        'remove-users-form',
        'remove-users-alert',
        () => {
            closeRemoveUsersModal();
            setTimeout(() => location.reload(), 1000);
        },
        'index.php?controller=membership&action=deleteUsersFromProject'
    );

    // --- Manejador del Modal de Salir del Proyecto ---
    const leaveProjectModal = document.getElementById('leave-project-modal');
    const openLeaveProjectModalBtns = document.querySelectorAll('.js-open-leave-project-modal');
    const closeLeaveProjectModalBtn = document.getElementById('leave-project-modal-close-btn');
    const cancelLeaveProjectModalBtn = document.getElementById('leave-project-modal-cancel-btn');

    const openLeaveProjectModal = () => leaveProjectModal.classList.remove('hidden');
    const closeLeaveProjectModal = () => leaveProjectModal.classList.add('hidden');

    openLeaveProjectModalBtns.forEach(btn => btn.addEventListener('click', openLeaveProjectModal));
    if (closeLeaveProjectModalBtn) closeLeaveProjectModalBtn.addEventListener('click', closeLeaveProjectModal);
    if (cancelLeaveProjectModalBtn) cancelLeaveProjectModalBtn.addEventListener('click', closeLeaveProjectModal);
    if (leaveProjectModal) {
        leaveProjectModal.addEventListener('click', (event) => {
            if (event.target === leaveProjectModal) closeLeaveProjectModal();
        });
    }

    // --- Manejador del Formulario de Editar Rol de Usuario ---
    setupFormHandler(
        'edit-role-form',
        'edit-role-alert',
        () => {
            closeEditRoleModal();
            setTimeout(() => location.reload(), 1000);
        },
        'index.php?controller=membership&action=editRoleUser'
    );

});