function changeLanguage(lang) {
    window.location.href = 'index.php?controller=language&action=change&lang=' + lang;
}

document.addEventListener('DOMContentLoaded', () => {
    const btnLogin = document.getElementById('btn-login');
    const btnRegister = document.getElementById('btn-register');
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');

    const switchTab = (tabToActivate, tabToDeactivate, formToShow, formToHide) => {
        tabToDeactivate.classList.remove('active');
        tabToActivate.classList.add('active');
        formToHide.classList.remove('active');
        formToShow.classList.add('active');
    };

    // Cambio de pestañas
    btnLogin.addEventListener('click', () => {
        switchTab(btnLogin, btnRegister, loginForm, registerForm);
    });

    btnRegister.addEventListener('click', () => {
        switchTab(btnRegister, btnLogin, registerForm, loginForm);
    });

    // --- Login ---
    // Solo validamos campos vacíos antes de enviar, no hacemos redirección manual
    loginForm.addEventListener('submit', (e) => {
        const alias = document.getElementById('alias').value.trim();
        const password = document.getElementById('password').value.trim();

        if (alias === '' || password === '') {
            e.preventDefault(); // Evita el envío si hay campos vacíos
            alert('Por favor, completa todos los campos.');
        }
        // Si todo está bien, dejamos que se envíe el formulario al PHP
    });

    // --- Registro ---
    registerForm.addEventListener('submit', (e) => {
        const aliasReg = document.getElementById('alias-reg').value.trim();
        const passwordReg = document.getElementById('password-reg').value.trim();

        if (aliasReg === '' || passwordReg === '') {
            e.preventDefault(); // Evita envío si faltan campos
            alert('Por favor, completa todos los campos para registrarte.');
        }
    });

    // --- Selector de lenguaje ---
    const langSelector = document.querySelector('.language-selector-index');
    const langBtnToggle = document.querySelector('.language-selector-index .lang-btn-toggle');
    const langOptions = document.querySelectorAll('.language-selector-index .lang-option');
    const langBtnText = document.querySelector('#lang-btn-text-index');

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
