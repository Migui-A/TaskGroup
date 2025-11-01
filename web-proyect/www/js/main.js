// js/main.js

document.addEventListener('DOMContentLoaded', () => {
  const btnLogin = document.getElementById('btn-login');
  const btnRegister = document.getElementById('btn-register');
  const loginForm = document.getElementById('login-form');
  const registerForm = document.getElementById('register-form');
  const loginBtn = document.getElementById('login-btn');

  // --- Cambiar entre login y registro ---
  btnLogin.addEventListener('click', () => {
    btnLogin.classList.add('active');
    btnRegister.classList.remove('active');
    loginForm.classList.add('active');
    registerForm.classList.remove('active');
  });

  btnRegister.addEventListener('click', () => {
    btnRegister.classList.add('active');
    btnLogin.classList.remove('active');
    registerForm.classList.add('active');
    loginForm.classList.remove('active');
  });

  // --- Iniciar sesión ---
  loginBtn.addEventListener('click', () => {
    const alias = document.getElementById('alias').value.trim();
    const password = document.getElementById('password').value.trim();

    if (alias === '' || password === '') {
      alert('Por favor, completa todos los campos.');
      return;
    }

    // Simulación de login (sin backend)
    window.location.href = 'dashboard.html';
  });

  // --- (Opcional) Validación básica del registro ---
  registerForm.addEventListener('submit', (e) => {
    e.preventDefault();

    const aliasReg = document.getElementById('alias-reg').value.trim();
    const passwordReg = document.getElementById('password-reg').value.trim();

    if (aliasReg === '' || passwordReg === '') {
      alert('Por favor, completa todos los campos para registrarte.');
      return;
    }

    alert('Registro exitoso. Ahora puedes iniciar sesión.');
    // Cambiar de nuevo a la pestaña de inicio de sesión
    btnLogin.click();
  });
});
