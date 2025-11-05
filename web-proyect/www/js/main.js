document.addEventListener('DOMContentLoaded', () => {
    // 1. Obtención de Elementos
    const btnLogin = document.getElementById('btn-login');
    const btnRegister = document.getElementById('btn-register');
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');
    // Nota: Eliminado loginBtn ya que usaremos el evento 'submit' del formulario

    // 2. Función de utilidad para cambiar pestañas/formularios
    const switchTab = (tabToActivate, tabToDeactivate, formToShow, formToHide) => {
        // Manejo de clases para las pestañas
        tabToDeactivate.classList.remove('active');
        tabToActivate.classList.add('active');
        
        // Manejo de clases para los formularios
        formToHide.classList.remove('active');
        formToShow.classList.add('active');
    };

    // 3. --- Event Listeners para el cambio de pestañas ---
    btnLogin.addEventListener('click', () => {
        switchTab(btnLogin, btnRegister, loginForm, registerForm);
    });

    btnRegister.addEventListener('click', () => {
        switchTab(btnRegister, btnLogin, registerForm, loginForm);
    });

    // 4. --- Lógica de Inicio de Sesión (Usando 'submit' en el formulario) ---
    loginForm.addEventListener('submit', (e) => {
        e.preventDefault(); // Previene el envío por defecto

        const alias = document.getElementById('alias').value.trim();
        const password = document.getElementById('password').value.trim();

        if (alias === '' || password === '') {
            alert('Por favor, completa todos los campos.');
            return;
        }

        console.log("Simulando inicio de sesión...");
        window.location.href = 'dashboard.html';
    });

    // 5. --- Lógica de Registro ---
    registerForm.addEventListener('submit', (e) => {
        e.preventDefault(); // Previene el envío por defecto

        const aliasReg = document.getElementById('alias-reg').value.trim();
        const passwordReg = document.getElementById('password-reg').value.trim();

        if (aliasReg === '' || passwordReg === '') {
            alert('Por favor, completa todos los campos para registrarte.');
            return;
        }

        // 🚨 Simulación de registro (reemplazar con lógica de backend real)
        console.log("Simulando registro...");
        alert('Registro exitoso. Ahora puedes iniciar sesión.');
        
        // Cambiar de nuevo a la pestaña de inicio de sesión
        btnLogin.click();
    });
});