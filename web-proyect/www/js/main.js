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
        // El PHP se encargará de registrar y redirigir si es exitoso
    });
});
