// --- Modal de "Nuevo Proyecto" ---
const openModalBtn = document.getElementById('open-modal-btn');
const modalOverlay = document.getElementById('modal-overlay');
const closeModalBtn = document.getElementById('close-modal-btn');
const cancelBtn = document.getElementById('cancel-btn');

function openModal() {
    modalOverlay.classList.add('active');
}

function closeModal() {
    modalOverlay.classList.remove('active');
}

openModalBtn.addEventListener('click', openModal);
closeModalBtn.addEventListener('click', closeModal);
cancelBtn.addEventListener('click', closeModal);

modalOverlay.addEventListener('click', (event) => {
    if (event.target === modalOverlay) closeModal();
});

// --- Modal de "Perfil" ---
const profileModal = document.getElementById('profile-modal');
const openProfileModalBtn = document.querySelector('.js-open-profile-modal');
const closeProfileModalBtn = document.getElementById('close-profile-modal-btn');

const openProfileModal = () => {
    profileModal.classList.remove('hidden');
    profileModal.classList.add('active');
};

const closeProfileModal = () => {
    profileModal.classList.add('hidden');
    profileModal.classList.remove('active');
};

if (openProfileModalBtn) openProfileModalBtn.addEventListener('click', openProfileModal);
if (closeProfileModalBtn) closeProfileModalBtn.addEventListener('click', closeProfileModal);

profileModal.addEventListener('click', (event) => {
    if (event.target === profileModal) closeProfileModal();
});

const profileForm = document.getElementById('profile-form');
if (profileForm) {
    profileForm.addEventListener('submit', (event) => {
        event.preventDefault();
        alert('Configuración de perfil guardada (simulación).');
        closeProfileModal();
    });
}

const proyectoTSW = document.getElementById('proyecto-ui');
proyectoTSW.addEventListener('click', () => {
    window.location.href = 'task.html';
});

const logoutBtn = document.querySelector('.logout-btn');
logoutBtn.addEventListener('click', () => {
    // Para prototipo: redirigir a la página de losgin
    window.location.href = 'index.html';
});