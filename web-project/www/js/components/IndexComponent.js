/**
 * IndexComponent.js
 * 
 * Componente principal para la vista de autenticación
 * Extiende Fronty.ModelComponent y usa IndexModel
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

import IndexModel from '../models/indexModel.js';
// import DashboardComponent from './dashboardComponent.js';

// Global guard to avoid duplicate document-level listeners across instances
let indexGlobalListenersRegistered = false;

class IndexComponent extends Fronty.ModelComponent {
    constructor(htmlNodeId) {
        const model = new IndexModel();
        let self;
        super(function (m) { return self._renderHTML(m); }, model, htmlNodeId);
        self = this;
        this.dashboardComponent = null;

        this.model = model;
        this.eventListenersRegistered = false;
        this.compiledTemplates = { login: null, register: null };

        // Event wiring (delegated on the component root)
        this.addEventListener('click', '#btn-login', () => {
            this.model.setView('login');
        });
        this.addEventListener('click', '#btn-register', () => {
            this.model.setView('register');
        });

        this.addEventListener('submit', '#login-form', async (e) => {
            e.preventDefault();
            const form = e.target.closest('#login-form');
            if (!form) return;
            const username = (form.querySelector('#alias') || { value: '' }).value.trim();
            const password = (form.querySelector('#password') || { value: '' }).value.trim();
            const errorContainer = document.getElementById('login-errors');
            if (errorContainer) { errorContainer.textContent = ''; errorContainer.style.display = 'none'; }
            if (!username || !password) {
                this._showLoginError('Por favor, completa todos los campos.');
                return;
            }
            this.model.setLoading(true);
            try {
                const result = await this._loginAPI(username, password);
                if (result.success) {
                    // Store user data in localStorage
                    if (result.data && result.data.user) {
                        localStorage.setItem('currentUser', JSON.stringify(result.data.user));
                    }
                    // Navigate via router (hash)
                    window.location.hash = '#dashboard';
                } else {
                    const errorMsg = (result.errors && result.errors.loginFallido) || result.message || 'Error al iniciar sesión';
                    this._showLoginError(errorMsg);
                }
            } catch (err) {
                this._showLoginError('Error de conexión');
            } finally {
                this.model.setLoading(false);
            }
        });

        this.addEventListener('submit', '#register-form', async (e) => {
            e.preventDefault();
            const form = e.target.closest('#register-form');
            if (!form) return;
            const username = (form.querySelector('#alias-reg') || { value: '' }).value.trim();
            const email = (form.querySelector('#correo-reg') || { value: '' }).value.trim();
            const password = (form.querySelector('#password-reg') || { value: '' }).value.trim();
            const errs = { username: null, email: null, password: null };
            if (!username) errs.username = 'El alias es requerido';
            if (!email) errs.email = 'El email es requerido';
            if (!password) errs.password = 'La contraseña es requerida';
            if (errs.username || errs.email || errs.password) {
                this._showRegisterErrors(errs);
                return;
            }
            this.model.setLoading(true);
            try {
                const result = await this._registerAPI(username, email, password);
                if (result.success) {
                    this.model.setView('login');
                } else {
                    this._showRegisterErrors(result.errors || {});
                }
            } catch (err) {
                this._showRegisterErrors({ username: 'Error de conexión' });
            } finally {
                this.model.setLoading(false);
            }
        });

        // Password toggle
        this.addEventListener('click', '.password-toggle', (e) => {
            const btn = e.target.closest('.password-toggle');
            if (!btn) return;
            const input = btn.parentElement.querySelector('input');
            const eyeIcon = btn.querySelector('.eye-icon');
            const eyeOffIcon = btn.querySelector('.eye-off-icon');
            if (input && input.type === 'password') {
                input.type = 'text';
                if (eyeIcon) eyeIcon.style.display = 'none';
                if (eyeOffIcon) eyeOffIcon.style.display = 'block';
            } else if (input) {
                input.type = 'password';
                if (eyeIcon) eyeIcon.style.display = 'block';
                if (eyeOffIcon) eyeOffIcon.style.display = 'none';
            }
        });

        // Language selector open/close + selection
        this.addEventListener('click', '.lang-btn-toggle', () => {
            const langSelector = document.querySelector('.language-selector-index');
            if (langSelector) langSelector.classList.toggle('active');
        });
        this.addEventListener('click', '.lang-option', (e) => {
            const opt = e.target.closest('.lang-option');
            if (!opt) return;
            const lang = opt.getAttribute('data-lang');
            this._changeLanguage(lang);
        });
    }

    async onStart() {
        // Clear any login errors from previous session
        this.model.clearMessages();
        // Reset to login view when component starts
        this.model.setView('login');
        
        await this._loadTemplates();
        // Auto-close language dropdown when clicking outside (register once)
        if (!indexGlobalListenersRegistered) {
            document.addEventListener('click', (e) => {
                const langSelector = document.querySelector('.language-selector-index');
                if (langSelector && !langSelector.contains(e.target)) {
                    langSelector.classList.remove('active');
                }
            });
            indexGlobalListenersRegistered = true;
        }
        this.render();
    }
    
    onStop() {
        // Clean up any error messages when leaving auth
        const loginErrors = document.getElementById('login-errors');
        if (loginErrors) {
            loginErrors.textContent = '';
            loginErrors.style.display = 'none';
        }
    }

    _getI18nData() {
        const i18n = {
            es: { appSubtitle: 'Gestión colaborativa de tareas', welcomeTitle: 'Bienvenido', loginOrRegisterText: 'Inicia sesión o crea una cuenta', loginTab: 'Iniciar sesión', registerTab: 'Registrarse', aliasLabel: 'Alias', emailLabel: 'Correo electrónico', passwordLabel: 'Contraseña', loginAliasPlaceholder: 'Ingresa tu alias', loginPasswordPlaceholder: 'Ingresa tu contraseña', registerAliasPlaceholder: 'Elige un alias', registerEmailPlaceholder: 'Ingresa tu correo', registerPasswordPlaceholder: 'Elige una contraseña', loginButton: 'Iniciar sesión', registerButton: 'Registrarse', currentLanguageText: 'Español' },
            en: { appSubtitle: 'Collaborative task management', welcomeTitle: 'Welcome', loginOrRegisterText: 'Login or create an account', loginTab: 'Login', registerTab: 'Register', aliasLabel: 'Alias', emailLabel: 'Email', passwordLabel: 'Password', loginAliasPlaceholder: 'Enter your alias', loginPasswordPlaceholder: 'Enter your password', registerAliasPlaceholder: 'Choose an alias', registerEmailPlaceholder: 'Enter your email', registerPasswordPlaceholder: 'Choose a password', loginButton: 'Login', registerButton: 'Register', currentLanguageText: 'English' },
            gl: { appSubtitle: 'Xestión colaborativa de tarefas', welcomeTitle: 'Benvido', loginOrRegisterText: 'Inicia sesión ou crea unha conta', loginTab: 'Iniciar sesión', registerTab: 'Rexistrarse', aliasLabel: 'Alias', emailLabel: 'Correo electrónico', passwordLabel: 'Contrasinal', loginAliasPlaceholder: 'Ingresa o teu alias', loginPasswordPlaceholder: 'Ingresa o teu contrasinal', registerAliasPlaceholder: 'Elixe un alias', registerEmailPlaceholder: 'Ingresa o teu correo', registerPasswordPlaceholder: 'Elixe un contrasinal', loginButton: 'Iniciar sesión', registerButton: 'Rexistrarse', currentLanguageText: 'Galego' }
        };
        const languages = [
            { code: 'es', name: 'Español', native: 'Español', active: this.model.currentLanguage === 'es' },
            { code: 'en', name: 'English', native: 'English', active: this.model.currentLanguage === 'en' },
            { code: 'gl', name: 'Galego', native: 'Galego', active: this.model.currentLanguage === 'gl' }
        ];
        return { ...i18n[this.model.currentLanguage], languages };
    }

    async _loadTemplates() {
        try {
            const loginHTML = await (await fetch('templates/login.hbs')).text();
            const registerHTML = await (await fetch('templates/register.hbs')).text();
            this.compiledTemplates.login = Handlebars.compile(loginHTML);
            this.compiledTemplates.register = Handlebars.compile(registerHTML);
            Handlebars.registerPartial('header', await (await fetch('templates/partials/header.hbs')).text());
            Handlebars.registerPartial('footer', await (await fetch('templates/partials/footer.hbs')).text());
        } catch (e) {
            console.error('Error loading templates:', e);
        }
    }

    _renderHTML() {

        const tpl = this.compiledTemplates[this.model.currentView];
        if (!tpl) {
            return '<div class="app-loading" style="padding:24px;text-align:center;">Cargando…</div>';
        }
        return tpl(this._getI18nData());
    }

    afterRender() {
        // Removed dashboard component mounting logic
    }

    _showLoginError(message) {
        const errorContainer = document.getElementById('login-errors');
        if (errorContainer) {
            errorContainer.textContent = message;
            errorContainer.style.display = 'block';
        }
    }

    _showRegisterErrors(errors) {
        const usernameError = document.getElementById('error-register-username');
        const emailError = document.getElementById('error-register-email');
        const passwordError = document.getElementById('error-register-password');
        if (usernameError) {
            if (errors.username) { usernameError.textContent = errors.username; usernameError.style.display = 'block'; } else { usernameError.style.display = 'none'; }
        }
        if (emailError) {
            if (errors.email) { emailError.textContent = errors.email; emailError.style.display = 'block'; } else { emailError.style.display = 'none'; }
        }
        if (passwordError) {
            if (errors.password) { passwordError.textContent = errors.password; passwordError.style.display = 'block'; } else { passwordError.style.display = 'none'; }
        }
    }

    _changeLanguage(lang) {
        this.model.setLanguage(lang);
        window.location.href = 'index.php?controller=language&action=change&lang=' + lang;
    }

    async _loginAPI(username, password) {
        const credentials = btoa(username + ':' + password);
        const response = await fetch(`rest/user/${username}`, { 
            method: 'GET', 
            headers: { 'Authorization': 'Basic ' + credentials },
            credentials: 'include'  // Ensure session cookie is set
        });
        if (!response.ok && response.status !== 401) throw new Error('Network error');
        return response.json();
    }

    async _registerAPI(username, email, password) {
        const response = await fetch('rest/user', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ username, email, password }) });
        return response.json();
    }
}

export default IndexComponent;
