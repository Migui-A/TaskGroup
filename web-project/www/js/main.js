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
    loginForm.addEventListener('submit', (e) => {
        e.preventDefault();
        
        const alias = document.getElementById('alias').value.trim();
        const password = document.getElementById('password').value.trim();
        const errorElement = loginForm.querySelector('.error');

        // Limpiar error previo
        if (errorElement) {
            errorElement.textContent = '';
            errorElement.style.display = 'none';
        }

        if (alias === '' || password === '') {
            if (errorElement) {
                errorElement.textContent = 'Por favor, completa todos los campos.';
                errorElement.style.display = 'block';
            }
            return;
        }

        // Crear credenciales Basic Auth
        const credentials = btoa(alias + ':' + password);

        fetch(`rest/user/${alias}`, {
            method: 'GET',
            headers: {
                'Authorization': 'Basic ' + credentials
            }
        })
        .then(async response => {
            if (response.ok) {
                window.location.href = 'index.php?controller=membership&action=dashboard';
            } else if (response.status === 401 || response.status === 403) {
                const data = await response.json();
                if (data && data.errors && data.errors.loginFallido) {
                    if (errorElement) {
                        errorElement.textContent = data.errors.loginFallido;
                        errorElement.style.display = 'block';
                    }
                } else {
                    if (errorElement) {
                        errorElement.textContent = 'Error al iniciar sesión';
                        errorElement.style.display = 'block';
                    }
                }
            } else {
                if (errorElement) {
                    errorElement.textContent = 'Error al iniciar sesión';
                    errorElement.style.display = 'block';
                }
            }
        })
        .catch(error => {
            if (errorElement) {
                errorElement.textContent = 'Error de conexión';
                errorElement.style.display = 'block';
            }
        });
    });

    // --- Registro ---
    registerForm.addEventListener('submit', (e) => {
        e.preventDefault();
        
        const aliasReg = document.getElementById('alias-reg').value.trim();
        const emailReg = document.getElementById('correo-reg').value.trim();
        const passwordReg = document.getElementById('password-reg').value.trim();
        
        // Buscar elementos de error por ID
        const usernameError = document.getElementById('error-register-username');
        const emailError = document.getElementById('error-register-email');
        const passwordError = document.getElementById('error-register-password');

        // Limpiar errores previos
        [usernameError, emailError, passwordError].forEach(el => {
            if (el) {
                el.textContent = '';
                el.style.display = 'none';
            }
        });

        if (aliasReg === '' || emailReg === '' || passwordReg === '') {
            if (usernameError && aliasReg === '') {
                usernameError.textContent = 'El alias es requerido';
                usernameError.style.display = 'block';
            }
            if (emailError && emailReg === '') {
                emailError.textContent = 'El email es requerido';
                emailError.style.display = 'block';
            }
            if (passwordError && passwordReg === '') {
                passwordError.textContent = 'La contraseña es requerida';
                passwordError.style.display = 'block';
            }
            return;
        }

        const data = {
            username: aliasReg,
            email: emailReg,
            password: passwordReg
        };

        fetch('rest/user', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        })
        .then(response => {
            if (response.ok) {
                window.location.href = 'index.php?controller=user&action=index';
            } else if (response.status === 400) {
                return response.json();
            } else {
                throw new Error('Error en el registro');
            }
        })
        .then(data => {
            if (data && data.errors) {
                // Los errores vienen como objeto con claves específicas
                if (data.errors.username && usernameError) {
                    usernameError.textContent = data.errors.username;
                    usernameError.style.display = 'block';
                }
                if (data.errors.email && emailError) {
                    emailError.textContent = data.errors.email;
                    emailError.style.display = 'block';
                }
                if (data.errors.password && passwordError) {
                    passwordError.textContent = data.errors.password;
                    passwordError.style.display = 'block';
                }
            }
        })
        .catch(error => {
            if (usernameError) {
                usernameError.textContent = 'Error de conexión';
                usernameError.style.display = 'block';
            }
        });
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
