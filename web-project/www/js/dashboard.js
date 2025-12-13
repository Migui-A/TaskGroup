// ====================================================================
// CONTROL DE MODALES Y EVENTOS
// ====================================================================

function changeLanguage(lang) {
    window.location.href = 'index.php?controller=language&action=change&lang=' + lang;
}

document.addEventListener('DOMContentLoaded', () => {
    // --- Selector de lenguaje ---
    const langSelector = document.querySelector('.language-selector');
    const langBtnToggle = document.querySelector('.language-selector .lang-btn-toggle');
    const langOptions = document.querySelectorAll('.language-selector .lang-option');
    const langBtnText = document.querySelector('#lang-btn-text');

    if (langBtnToggle) {
        langBtnToggle.addEventListener('click', () => {
            langSelector.classList.toggle('active');
        });
    }

    langOptions.forEach(option => {
        option.addEventListener('click', () => {
            const lang = option.getAttribute('data-lang');
            const langName = option.querySelector('.lang-name').textContent;
            
            if (langBtnText) {
                langBtnText.textContent = langName;
            }
            
            changeLanguage(lang);
        });
    });

    document.addEventListener('click', (e) => {
        if (langSelector && !langSelector.contains(e.target)) {
            langSelector.classList.remove('active');
        }
    });

    // --- Modal de "Nuevo Proyecto" (ID: modal-overlay) ---

    // Botones que abren el modal de "Nuevo Proyecto" 
    const openModalBtns = document.querySelectorAll('.open-new-project');

    const modalOverlay = document.getElementById('modal-overlay');

    const closeModalBtn = document.getElementById('close-modal-btn'); 
    const cancelBtn = document.getElementById('cancel-btn');


    function openModal() {
        // Si el modal está definido, lo activamos
        if (modalOverlay) {
            modalOverlay.classList.add('active');
        }
    }

    function closeModal() {
        if (modalOverlay) {
            modalOverlay.classList.remove('active');
        }
    }

    if (openModalBtns && openModalBtns.length) {
        openModalBtns.forEach(btn => btn.addEventListener('click', (e) => {
            e.preventDefault();
            openModal();
        }));
    }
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

    const profileModal = document.getElementById('profile-modal'); 

    const openProfileModalBtn = document.querySelector('.js-open-profile-modal');

    const closeProfileModalBtn = document.getElementById('close-profile-modal-btn');

    // Botón de cancelar en el modal de perfil
    const cancelProfileBtn = document.getElementById('cancel-profile-btn');


    const openProfileModal = () => {
        if (profileModal) {
            profileModal.classList.add('active');
        }
    };

    const closeProfileModal = () => {
        if (profileModal) {
            profileModal.classList.remove('active');
        }
    };

    if (openProfileModalBtn) openProfileModalBtn.addEventListener('click', openProfileModal);
    if (closeProfileModalBtn) closeProfileModalBtn.addEventListener('click', closeProfileModal);
    
    // Botón cancelar
    if (cancelProfileBtn) {
        cancelProfileBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            closeProfileModal();
        });
    }
    
    // Prevenir que el formulario se envíe cuando se hace clic en el botón cancelar
    const profileForm = document.getElementById('profile-form');
    if (profileForm) {
        profileForm.addEventListener('submit', function(e) {
            // Solo enviar si el botón pulsado es el submit, no el cancelar
            if (e.submitter && e.submitter.id === 'cancel-profile-btn') {
                e.preventDefault();
            }
        });
    }

    // Cerrar modal de perfil al hacer clic en el overlay
    if (profileModal) {
        profileModal.addEventListener('click', (event) => {
            // Solo cierra si el clic es directamente en el overlay (no en elementos hijos)
            if (event.target === profileModal) {
                closeProfileModal();
            }
        });
    }

    // --- Manejador del Formulario de Nuevo Proyecto ---
    setupFormHandler(
        'project-form',
        'project-alert',
        () => {
            closeModal();
            setTimeout(() => location.reload(), 1500);
        },
        'index.php?controller=project&action=add'
    );

    // --- Manejador del Formulario de Perfil ---
    setupFormHandler(
        'profile-form',
        'profile-alert',
        () => {
            closeProfileModal();
            setTimeout(() => location.reload(), 1500);
        },
        'index.php?controller=user&action=edit'
    );

    // --- Project Card Navigation ---
    const projectCards = document.querySelectorAll('.project-card');
    projectCards.forEach(card => {
        card.addEventListener('click', (e) => {
            const projectLink = card.querySelector('.project-title-link');
            if (projectLink && e.target !== projectLink && !e.target.closest('a')) {
                window.location.href = projectLink.href;
            }
        });
        card.style.cursor = 'pointer';
    });

    // --- Category filter chips ---
    const categoryChips = document.querySelectorAll('.category-chip');
    const projectsGrid = document.querySelectorAll('.project-card');

    function setActiveChip(clicked) {
        categoryChips.forEach(c => c.classList.remove('active'));
        clicked.classList.add('active');
    }

    categoryChips.forEach(chip => {
        chip.addEventListener('click', (e) => {
            e.stopPropagation();
            const selectedRaw = chip.getAttribute('data-category') || '';
            const selected = selectedRaw.trim().toLowerCase();
            setActiveChip(chip);

            // Re-obtenemos las tarjetas en tiempo real por si el DOM ha cambiado
            const currentCards = document.querySelectorAll('.project-card');

            currentCards.forEach(card => {
                const catRaw = card.getAttribute('data-category') || '';
                const cat = catRaw.trim().toLowerCase();
                if (selected === 'all' || selected === cat) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });
});

function togglePasswordVisibility(button) {
    const passwordInput = button.parentElement.querySelector('input[type="password"], input[type="text"]');
    const eyeIcon = button.querySelector('.eye-icon');
    const eyeOffIcon = button.querySelector('.eye-off-icon');

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        eyeIcon.style.display = 'none';
        eyeOffIcon.style.display = 'block';
    } else {
        passwordInput.type = 'password';
        eyeIcon.style.display = 'block';
        eyeOffIcon.style.display = 'none';
    }
}
