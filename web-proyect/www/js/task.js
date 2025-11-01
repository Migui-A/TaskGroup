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

createTaskModal.addEventListener('click', (event) => {
    if (event.target === createTaskModal) closeModal();
});

document.getElementById('create-task-form').addEventListener('submit', (event) => {
    event.preventDefault();
    alert('Tarea creada (simulación).');
    closeModal();
});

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

addUserModal.addEventListener('click', (event) => {
    if (event.target === addUserModal) closeUserModal();
});

document.getElementById('add-user-form').addEventListener('submit', (event) => {
    event.preventDefault();
    alert('Usuario añadido (simulación).');
    closeUserModal();
});

// --- Modal: EDITAR TAREA ---
const editTaskModal = document.getElementById('edit-task-modal');
const openEditModalBtns = document.querySelectorAll('.js-open-edit-task-modal');
const closeEditModalBtn = document.getElementById('edit-modal-close-btn');
const cancelEditModalBtn = document.getElementById('edit-modal-cancel-btn');

const openEditModal = () => editTaskModal.classList.remove('hidden');
const closeEditModal = () => editTaskModal.classList.add('hidden');

openEditModalBtns.forEach(btn => btn.addEventListener('click', openEditModal));
closeEditModalBtn.addEventListener('click', closeEditModal);
cancelEditModalBtn.addEventListener('click', closeEditModal);

editTaskModal.addEventListener('click', (event) => {
    if (event.target === editTaskModal) closeEditModal();
});

document.getElementById('edit-task-form').addEventListener('submit', (event) => {
    event.preventDefault();
    alert('Cambios guardados (simulación).');
    closeEditModal();
});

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

deleteProjectModal.addEventListener('click', (event) => {
    if (event.target === deleteProjectModal) closeDeleteModal();
});

if (confirmDeleteBtn) {
    confirmDeleteBtn.addEventListener('click', () => {
        alert('Proyecto eliminado permanentemente (simulación).');
        closeDeleteModal();
    });
}

// --- Modal: ELIMINAR TAREA ---
const deleteTaskModal = document.getElementById('delete-task-modal');
const openDeleteTaskModalBtns = document.querySelectorAll('.js-open-delete-task-modal');
const closeTaskDeleteModalBtn = document.getElementById('task-delete-modal-close-btn');
const cancelTaskDeleteModalBtn = document.getElementById('task-delete-modal-cancel-btn');
const confirmTaskDeleteBtn = document.getElementById('confirm-task-delete-btn');

const openDeleteTaskModal = () => deleteTaskModal.classList.remove('hidden');
const closeDeleteTaskModal = () => deleteTaskModal.classList.add('hidden');

openDeleteTaskModalBtns.forEach(btn => btn.addEventListener('click', openDeleteTaskModal));

if (closeTaskDeleteModalBtn) closeTaskDeleteModalBtn.addEventListener('click', closeDeleteTaskModal);
if (cancelTaskDeleteModalBtn) cancelTaskDeleteModalBtn.addEventListener('click', closeDeleteTaskModal);

deleteTaskModal.addEventListener('click', (event) => {
    if (event.target === deleteTaskModal) closeDeleteTaskModal();
});

if (confirmTaskDeleteBtn) {
    confirmTaskDeleteBtn.addEventListener('click', () => {
        alert('Tarea eliminada permanentemente (simulación).');
        closeDeleteTaskModal();
    });
}



const logoutBtn = document.querySelector('.back-link');
logoutBtn.addEventListener('click', () => {
    // Para prototipo: redirigir a la página de losgin
    window.location.href = 'dashboard.html';
});
