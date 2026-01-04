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
     * Evento para actualizar estado de la tarea (ToggleState)
     */
    async function updateTaskStatus(taskId, newState, checkboxElement) {
        const projectId = document.querySelector('input[name="project_id"]')?.value || '';
        
        if (!projectId) {
            console.error("Project ID no disponible");
            checkboxElement.checked = !checkboxElement.checked;
            return;
        }

        const taskItem = checkboxElement.closest('.task-item');

        // Deshabilita el checkbox mientras se procesa la solicitud
        checkboxElement.disabled = true;

        try {
            const res = await fetch(`/rest/project/${encodeURIComponent(projectId)}/task/${encodeURIComponent(taskId)}/toggle`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    new_state: newState
                })
            });

            if (res.ok) {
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
                return;
            }

            const payload = await res.json().catch(() => ({}));
            const msg = Array.isArray(payload.errors) ? payload.errors.join(', ') : payload.errors || payload.message || `Error ${res.status}`;
            console.error('Fallo al actualizar el estado de la tarea:', msg);
            alert('No se pudo actualizar el estado de la tarea. Inténtalo de nuevo.');

            // FALLO: Revertir el estado del checkbox
            checkboxElement.checked = !checkboxElement.checked;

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

    // Envía la solicitud DELETE al REST (Acción de Confirmar)
    const sendDeleteRequest = async () => {
        const taskId = deleteTaskIDInput?.value || '';
        const projectId = document.querySelector('input[name="project_id"]')?.value || '';
        
        if (!taskId || !projectId) {
            console.error("ID de tarea o proyecto faltante. No se puede eliminar.");
            closeDeleteTaskModal();
            return;
        }

        try {
            const res = await fetch(`/rest/project/${encodeURIComponent(projectId)}/task/${encodeURIComponent(taskId)}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            });

            if (res.ok) {
                closeDeleteTaskModal();
                setTimeout(() => location.reload(), 800);
                return;
            }

            const payload = await res.json().catch(() => ({}));
            const msg = Array.isArray(payload.errors) ? payload.errors.join(', ') : payload.errors || payload.message || `Error ${res.status}`;
            alert(msg);
        } catch (err) {
            console.error(err);
            alert('No se pudo eliminar la tarea. Inténtalo de nuevo.');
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

    // --- Manejador del Formulario de Crear Tarea (REST) ---
    const createTaskForm = document.getElementById('create-task-form');
    const createTaskAlert = document.getElementById('create-task-alert');

    if (createTaskForm) {
        createTaskForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const projectId = createTaskForm.querySelector('input[name="project_id"]')?.value || '';
            const taskName = (document.getElementById('task-name')?.value || '').trim();
            const taskUser = (document.getElementById('task-user')?.value || '').trim();
            const taskPriority = (document.getElementById('task-priority')?.value || '2');

            if (!taskName || !taskUser) {
                showAlert(createTaskAlert, window.i18nAlerts?.field_required || 'Campo requerido', 'error');
                return;
            }

            try {
                const res = await fetch(`/rest/project/${encodeURIComponent(projectId)}/task`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        task_name: taskName,
                        task_user: taskUser,
                        task_priority: parseInt(taskPriority, 10)
                    })
                });

                if (res.status === 201) {
                    showAlert(createTaskAlert, window.i18nAlerts?.task_created_successfully || 'Tarea creada exitosamente', 'success');
                    setTimeout(() => {
                        createTaskForm.reset();
                        closeModal();
                        location.reload();
                    }, 1200);
                    return;
                }

                const payload = await res.json().catch(() => ({}));
                const msg = Array.isArray(payload.errors) ? payload.errors.join(', ') : payload.errors || payload.message || `Error ${res.status}`;
                showAlert(createTaskAlert, msg, 'error');
            } catch (err) {
                console.error(err);
                showAlert(createTaskAlert, 'No se pudo crear la tarea. Inténtalo de nuevo.', 'error');
            }
        });
    }

    // --- Manejador del Formulario de Editar Tarea (REST) ---
    const editTaskForm = document.getElementById('edit-task-form');
    const editTaskAlert = document.getElementById('edit-task-alert');

    if (editTaskForm) {
        editTaskForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const taskId = (document.getElementById('edit-task-id')?.value || '').trim();
            const taskName = (document.getElementById('edit-task-name')?.value || '').trim();
            const taskUserID = document.getElementById('edit-task-user').value;
            const taskStatus = (document.getElementById('edit-task-status')?.value || 0);
            const taskPriority = (document.getElementById('edit-task-priority')?.value || 2);
            
            // Obtener projectId desde el atributo data o desde un hidden input
            const projectId = editTaskForm.getAttribute('data-project-id') || 
                            document.querySelector('input[name="project_id"]')?.value || '';

            if (!taskId || !taskName) {
                showAlert(editTaskAlert, window.i18nAlerts?.field_required || 'Campo requerido', 'error');
                return;
            }

            //alert(taskId + ' ' + taskName + ' ' + taskUserID + ' ' + taskStatus + ' ' + taskPriority + ' ' + projectId);
            try {
                const res = await fetch(`/rest/project/${encodeURIComponent(projectId)}/task/${encodeURIComponent(taskId)}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        task_name: taskName,
                        task_user: taskUserID,
                        task_status: parseInt(taskStatus, 10),
                        task_priority: parseInt(taskPriority, 10)
                    })
                });

                if (res.ok) {
                    showAlert(editTaskAlert, window.i18nAlerts?.task_updated_successfully || 'Tarea actualizada exitosamente', 'success');
                    setTimeout(() => {
                        editTaskForm.reset();
                        closeEditModal();
                        location.reload();
                    }, 1200);
                    return;
                }

                const payload = await res.json().catch(() => ({}));
                const msg = Array.isArray(payload.errors) ? payload.errors.join(', ') : payload.errors || payload.message || `Error ${rest.status}`;
                showAlert(editTaskAlert, msg, 'error');
            } catch (err) {
                console.error(err);
                showAlert(editTaskAlert, 'No se pudo actualizar la tarea. Inténtalo de nuevo.', 'error');
            }
        });
    }

    // --- Manejador del Formulario de Añadir Usuario (REST) ---
    const addUserForm = document.getElementById('add-user-form');
    const addUserAlert = document.getElementById('add-user-alert');

    if (addUserForm) {
        addUserForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const projectId = document.querySelector('input[name="project_id"]')?.value || '';
            const email = document.getElementById('user-email')?.value || '';
            const userRole = document.getElementById('user-role')?.value || '3'; // Por defecto lector

            if (!email || !userRole) {
                showAlert(addUserAlert, window.i18nAlerts?.field_required || 'Campo requerido', 'error');
                return;
            }
            
            try {
                const res = await fetch(`/rest/project/${encodeURIComponent(projectId)}/member`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        email: email,
                        role: parseInt(userRole)
                    })
                });

                if (res.ok || res.status === 201) {
                    showAlert(addUserAlert, window.i18nAlerts?.operation_success || 'Usuario añadido exitosamente', 'success');
                    setTimeout(() => {
                        addUserForm.reset();
                        closeUserModal();
                        location.reload();
                    }, 1200);
                    return;
                }

                const payload = await res.json().catch(() => ({}));
                const msg = Array.isArray(payload.errors) ? payload.errors.join(', ') : payload.errors || payload.message || `Error ${res.status}`;
                showAlert(addUserAlert, msg, 'error');
            } catch (err) {
                console.error(err);
                showAlert(addUserAlert, 'No se pudo añadir el usuario. Inténtalo de nuevo.', 'error');
            }
        });
    }

    // --- Manejador del Formulario de Eliminar Usuarios (REST) ---
    const removeUsersForm = document.getElementById('remove-users-form');
    const removeUsersAlert = document.getElementById('remove-users-alert');

    if (removeUsersForm) {
        removeUsersForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const projectId = document.querySelector('input[name="project_id"]')?.value || '';
            const selectedCheckboxes = document.querySelectorAll('input[name="users_to_delete[]"]:checked');

            if (selectedCheckboxes.length === 0) {
                showAlert(removeUsersAlert, window.i18nAlerts?.select_at_least_one || 'Selecciona al menos un usuario', 'error');
                return;
            }

            // Obtener los alias de usuarios seleccionados
            const usersToDelete = Array.from(selectedCheckboxes).map(cb => cb.value);

            try {
                const res = await fetch(`/rest/project/${encodeURIComponent(projectId)}/members`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        users_to_delete: usersToDelete
                    })
                });

                if (res.ok) {
                    showAlert(removeUsersAlert, window.i18nAlerts?.operation_success || 'Usuarios eliminados exitosamente', 'success');
                    setTimeout(() => {
                        removeUsersForm.reset();
                        closeRemoveUsersModal();
                        location.reload();
                    }, 1200);
                    return;
                }

                const payload = await res.json().catch(() => ({}));
                const msg = Array.isArray(payload.errors) ? payload.errors.join(', ') : payload.errors || payload.message || `Error ${res.status}`;
                showAlert(removeUsersAlert, msg, 'error');
            } catch (err) {
                console.error(err);
                showAlert(removeUsersAlert, 'No se pudieron eliminar los usuarios. Inténtalo de nuevo.', 'error');
            }
        });
    }

    // --- Manejador del Formulario de Eliminar Proyecto (REST) ---
    const deleteProjectForm = document.getElementById('delete-project-form');
    const deleteProjectAlert = document.getElementById('delete-project-alert');

    if (deleteProjectForm) {
        deleteProjectForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const projectId = document.querySelector('input[name="project_id"]')?.value || '';

            if (!projectId) {
                showAlert(deleteProjectAlert, window.i18nAlerts?.field_required || 'Campo requerido', 'error');
                return;
            }

            try {
                const res = await fetch(`/rest/project/${encodeURIComponent(projectId)}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                });

                if (res.ok) {
                    showAlert(deleteProjectAlert, window.i18nAlerts?.operation_success || 'Proyecto eliminado exitosamente', 'success');
                    setTimeout(() => {
                        window.location.href = 'index.php?controller=membership&action=dashboard';
                    }, 1200);
                    return;
                }

                const payload = await res.json().catch(() => ({}));
                const msg = Array.isArray(payload.errors) ? payload.errors.join(', ') : payload.errors || payload.message || `Error ${res.status}`;
                showAlert(deleteProjectAlert, msg, 'error');
            } catch (err) {
                console.error(err);
                showAlert(deleteProjectAlert, 'No se pudo eliminar el proyecto. Inténtalo de nuevo.', 'error');
            }
        });
    }

    // --- Manejador del Formulario de Editar Rol de Usuario (REST) ---
    const editRoleForm = document.getElementById('edit-role-form');
    const editRoleAlert = document.getElementById('edit-role-alert');

    if (editRoleForm) {
        editRoleForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const projectId = document.querySelector('input[name="project_id"]')?.value || '';
            const username = document.getElementById('edit-role-username')?.value || '';
            const newRole = document.getElementById('edit-role-select')?.value || 1;

            if (!username || !newRole) {
                showAlert(editRoleAlert, window.i18nAlerts?.field_required || 'Campo requerido', 'error');
                return;
            }

            try {
                // Ahora hacemos la actualización del rol enviando el username en la ruta
                const roleRes = await fetch(`/rest/project/${encodeURIComponent(projectId)}/member/${encodeURIComponent(username)}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        role: parseInt(newRole, 10),
                        username: username
                    })
                });

                if (roleRes.ok) {
                    showAlert(editRoleAlert, window.i18nAlerts?.operation_success || 'Rol actualizado exitosamente', 'success');
                    setTimeout(() => {
                        editRoleForm.reset();
                        closeEditRoleModal();
                        location.reload();
                    }, 1200);
                    return;
                }

                const payload = await roleRes.json().catch(() => ({}));
                const msg = Array.isArray(payload.errors) ? payload.errors.join(', ') : payload.errors || payload.message || `Error ${roleRes.status}`;
                showAlert(editRoleAlert, msg, 'error');
            } catch (err) {
                console.error(err);
                showAlert(editRoleAlert, 'No se pudo actualizar el rol. Inténtalo de nuevo.', 'error');
            }
        });
    }

});