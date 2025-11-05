// ====================================================================
// CONTROL DE MODALES Y EVENTOS
// ====================================================================

// --- Modal de "Nuevo Proyecto" (ID: modal-overlay) ---

// CORREGIDO: Usamos el ID del botón que tienes en el HTML principal
const openModalBtn = document.getElementById('open-new-project-modal'); 

// CORRECTO: Usamos el ID 'modal-overlay' que acabas de proporcionar
const modalOverlay = document.getElementById('modal-overlay');

// CORRECTO: Usamos los IDs que están DENTRO del modal
const closeModalBtn = document.getElementById('close-modal-btn'); 
const cancelBtn = document.getElementById('cancel-btn');


function openModal() {
    // Si el modal está definido, lo activamos
    if (modalOverlay) {
        modalOverlay.classList.remove('hidden'); // Necesario si le pones 'hidden' por defecto
        modalOverlay.classList.add('active');
    }
}

function closeModal() {
    if (modalOverlay) {
        modalOverlay.classList.remove('active');
        modalOverlay.classList.add('hidden'); // Ocultar el modal al cerrar
    }
}

// Añadiendo verificación robusta
if (openModalBtn) openModalBtn.addEventListener('click', openModal);
if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

// Cerrar al hacer clic fuera del modal (en el overlay)
if (modalOverlay) {
    modalOverlay.addEventListener('click', (event) => {
        // Asegura que solo cierra si el clic es en el propio fondo (overlay)
        if (event.target === modalOverlay) closeModal();
    });
}


// --- Modal de "Perfil" (ID: profile-modal) ---

// CORRECTO: Usamos el ID 'profile-modal' que acabas de proporcionar
const profileModal = document.getElementById('profile-modal'); 

// CORRECTO: Usamos el selector de la cabecera (header)
const openProfileModalBtn = document.querySelector('.js-open-profile-modal');

// CORRECTO: Usamos el ID del botón de cierre DENTRO del modal
const closeProfileModalBtn = document.getElementById('close-profile-modal-btn');


const openProfileModal = () => {
    if (profileModal) {
        profileModal.classList.remove('hidden');
        profileModal.classList.add('active');
    }
};

const closeProfileModal = () => {
    if (profileModal) {
        profileModal.classList.add('hidden');
        profileModal.classList.remove('active');
    }
};

// ✅ Verificaciones robustas
if (openProfileModalBtn) openProfileModalBtn.addEventListener('click', openProfileModal);
if (closeProfileModalBtn) closeProfileModalBtn.addEventListener('click', closeProfileModal);

// Cerrar al hacer clic fuera del modal (en el overlay)
if (profileModal) {
    profileModal.addEventListener('click', (event) => {
        if (event.target === profileModal) closeProfileModal();
    });
}

// --- Control del Formulario de Perfil ---
const profileForm = document.getElementById('profile-form');
if (profileForm) {
    profileForm.addEventListener('submit', (event) => {
        event.preventDefault();
        alert('Configuración de perfil guardada (simulación).');
        closeProfileModal();
    });
}

// --- Evento de Click en Tarjeta de Proyecto 'Diseño UI/UX' ---
const proyectoUI = document.getElementById('proyecto-ui'); 
if (proyectoUI) { 
    proyectoUI.addEventListener('click', () => {
        window.location.href = 'task.html';
    });
}

// --- Botón de Cerrar Sesión ---
const logoutBtn = document.querySelector('.logout-btn');
if (logoutBtn) { 
    logoutBtn.addEventListener('click', () => {
        window.location.href = 'index.html';
    });
}