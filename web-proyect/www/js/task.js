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

// --- Modal: AÑADIR USUARIO ---
const addUserModal = document.getElementById('add-user-modal');
const closeUserModalBtn = document.getElementById('user-modal-close-btn');
const cancelUserModalBtn = document.getElementById('user-modal-cancel-btn');
const openUserModalBtns = document.querySelectorAll('.js-open-add-user-modal');

const openUserModal = () => addUserModal.classList.remove('hidden');
const closeUserModal = () => addUserModal.classList.add('hidden');

openUserModalBtns.forEach(btn => btn.addEventListener('click', openUserModal));
closeUserModalBtn.addEventListener('click', closeUserModal);
cancelUserModalBtn.addEventListener('click', closeUserModal);

// modificar estado
// task.js

// ... (todo el código JavaScript que ya tengas para modales y demás) ...

// --- Lógica para el Checkbox de Alternar Estado (toggleState) ---

document.querySelectorAll('.task-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        // En tu estructura HTML, el ID de la tarea está en el contenedor padre (task-item)
        // Buscamos el elemento padre con la clase 'task-item' y obtenemos su data-task-id
        const taskItemElement = this.closest('.task-item');
        
        if (!taskItemElement) {
            console.error("No se encontró el elemento padre .task-item.");
            return;
        }

        const taskId = taskItemElement.getAttribute('data-task-id');
        
        if (!taskId) {
            console.error("El ID de la tarea no está disponible.");
            return;
        }

        // 1. Crear un formulario dinámico para enviar la solicitud POST
        const form = document.createElement('form');
        form.method = 'POST';
        // 2. Apuntar a la nueva acción del controlador
        form.action = 'index.php?controller=task&action=toggleState';
        
        // 3. Crear el campo oculto con el ID de la tarea
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id_task';
        idInput.value = taskId;
        
        // 4. Añadir input y enviar
        form.appendChild(idInput);
        document.body.appendChild(form); // Necesario para que .submit() funcione en algunos navegadores
        
        // Opcional: Deshabilitar el checkbox mientras se envía para evitar clics múltiples
        this.disabled = true; 
        
        form.submit(); // Disparar la acción que llama al TaskController::toggleState()
    });
});



// --- Modal: EDITAR TAREA ---
const editTaskModal = document.getElementById('edit-task-modal');
const openEditModalBtns = document.querySelectorAll('.js-open-edit-task-modal');
const closeEditModalBtn = document.getElementById('edit-modal-close-btn');
const cancelEditModalBtn = document.getElementById('edit-modal-cancel-btn');

// Elemento oculto que debe recibir el ID
const editTaskIdInput = document.getElementById('edit-task-id'); 
// Campos a precargar (opcional, pero útil para la UX)
const editTaskNameInput = document.getElementById('edit-task-name');
const editTaskUserInput = document.getElementById('edit-task-user');
const editTaskStatusInput = document.getElementById('edit-task-status');


const closeEditModal = () => editTaskModal.classList.add('hidden');

// Modificamos la función para que reciba el evento del click (e)
const openEditModal = (e) => {
    // 1. Obtener el elemento contenedor de la tarea (task-item)
    // El icono de edición está dentro de task-actions, que a su vez está dentro de task-item
    const taskItem = e.currentTarget.closest('.task-item');
    
    // 2. Obtener el ID de la tarea desde el atributo data-task-id
    const taskId = taskItem.getAttribute('data-task-id');
    
    // 3. Obtener los datos actuales de la tarea para precargar el modal (mejora UX)
    const taskTitle = taskItem.querySelector('.task-title').textContent;
    
    // Nota: Para precargar usuario y estado, necesitarías tener esos datos disponibles 
    // en atributos data-user y data-state en el elemento .task-item, 
    // o hacer una petición AJAX al servidor para obtenerlos.
    
    // 4. INYECTAR el ID en el campo oculto del formulario
    if (editTaskIdInput) {
        editTaskIdInput.value = taskId;
    }

    // 5. Precargar el nombre (si se necesita)
    if (editTaskNameInput) {
        editTaskNameInput.value = taskTitle;
    }
    
    // 6. Mostrar el modal
    editTaskModal.classList.remove('hidden');
};

// Asignamos la nueva función 'openEditModal' a los botones
openEditModalBtns.forEach(btn => btn.addEventListener('click', openEditModal));
closeEditModalBtn.addEventListener('click', closeEditModal);
cancelEditModalBtn.addEventListener('click', closeEditModal);



// --- Modal: ELIMINAR PROYECTO ---
const deleteProjectModal = document.getElementById('delete-project-modal');
const openDeleteModalBtn = document.querySelector('.js-open-delete-project-modal');
const closeDeleteModalBtn = document.getElementById('delete-modal-close-btn');
const cancelDeleteModalBtn = document.getElementById('delete-modal-cancel-btn');
const confirmDeleteBtn = document.getElementById('confirm-delete-btn');

const openDeleteModal = () => deleteProjectModal.classList.remove('hidden');
const closeDeleteModal = () => deleteProjectModal.classList.add('hidden');

if (openDeleteModalBtn) openDeleteModalBtn.addEventListener('click', openDeleteModal);
if (closeDeleteModalBtn) closeDeleteModalBtn.addEventListener('click', closeDeleteModal);
if (cancelDeleteModalBtn) cancelDeleteModalBtn.addEventListener('click', closeDeleteModal);


// task.js

// --- Variables y Selectores ---
const deleteTaskModal = document.getElementById('delete-task-modal');
const openDeleteTaskModalBtns = document.querySelectorAll('.js-open-delete-task-modal');
const deleteTaskCloseBtn = document.getElementById('delete-task-modal-close-btn');
const deleteTaskCancelBtn = document.getElementById('delete-task-modal-cancel-btn');

// Elementos necesarios para el envío del formulario
const deleteTaskForm = document.getElementById('delete-task-form');
const deleteTaskIDInput = document.getElementById('delete-task-id-input');
const confirmTaskDeleteBtn = document.getElementById('confirm-task-delete-btn');


// --- Funciones del Modal de Borrado ---

// 1. Abre el modal e inyecta el ID de la tarea
const openDeleteTaskModal = (e) => {
    // Busca el contenedor de la tarea para obtener el data-task-id
    const taskItem = e.currentTarget.closest('.task-item');
    const taskId = taskItem.getAttribute('data-task-id');
    
    // Inyecta el ID en el input oculto del modal
    if (deleteTaskIDInput && taskId) {
        deleteTaskIDInput.value = taskId;
        deleteTaskModal.classList.remove('hidden');
    } else {
        console.error("No se pudo obtener el ID de la tarea o el input no existe.");
    }
};

// 2. Cierra el modal
const closeDeleteTaskModal = () => {
    deleteTaskModal.classList.add('hidden');
    // Limpiamos el ID por seguridad
    if (deleteTaskIDInput) {
        deleteTaskIDInput.value = '';
    }
};

// 3. Envía el formulario al controlador (Acción de Confirmar)
const sendDeleteRequest = () => {
    if (deleteTaskIDInput.value) {
        // Configuramos la acción del formulario y el método
        deleteTaskForm.method = 'POST';
        deleteTaskForm.action = 'index.php?controller=task&action=delete';
        
        // Enviamos el formulario
        deleteTaskForm.submit();
    } else {
        console.error("ID de tarea faltante. No se puede eliminar.");
        closeDeleteTaskModal();
    }
};


// --- Asignación de Eventos ---

// Abre modal (para cada ícono de papelera)
openDeleteTaskModalBtns.forEach(btn => btn.addEventListener('click', openDeleteTaskModal));

// Cierra modal
if (deleteTaskCloseBtn) {
    deleteTaskCloseBtn.addEventListener('click', closeDeleteTaskModal);
}
if (deleteTaskCancelBtn) {
    deleteTaskCancelBtn.addEventListener('click', closeDeleteTaskModal);
}
// Cierre al hacer clic fuera del modal (opcional, si tienes un listener para overlay)
deleteTaskModal.addEventListener('click', (e) => {
    if (e.target.id === 'delete-task-modal') {
        closeDeleteTaskModal();
    }
});

// Confirma la eliminación
if (confirmTaskDeleteBtn) {
    confirmTaskDeleteBtn.addEventListener('click', sendDeleteRequest);
}


