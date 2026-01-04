<?php
/***
 * index.php
 * 
 * Pagina de bienbenida donde dispondremos de un login de usuario, y un registro para nuevos usuarios
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */


require_once(__DIR__ . "/../../core/ViewManager.php");
require_once(__DIR__ . "/../../core/I18n.php");

$view = ViewManager::getInstance();   // Obtenemos la instancia de ViewManager
$i18n = I18n::getInstance();
$i18n_messages = $i18n->getAllMessages();

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$currentLanguage = $_SESSION['__currentlang__'] ?? 'es';

$errors = $view->getVariable("errors");   // Obtenemos array de errores
$isRegister = $view->getVariable("isRegister") ?? false;   // Comprobamos si debemos mostrar pestaña de registro
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskGroup</title>
    
    <!-- css -->
    <link rel="stylesheet" href="css/styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
</head>
<body>
    <main class="container">
      <div class="logo">
        <div class="language-selector-index">
          <button class="lang-btn-toggle" aria-label="<?= $i18n_messages['language'] ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10"></circle>
              <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
              <path d="M2 12h20"></path>
            </svg>
            <span id="lang-btn-text-index">
                <?php 
                    $langText = ['es' => $i18n_messages['spanish'], 'en' => $i18n_messages['english'], 'gl' => $i18n_messages['galician']];
                    echo $langText[$currentLanguage] ?? $i18n_messages['spanish'];
                ?>
            </span>
          </button>
          <div class="lang-dropdown">
            <div class="lang-label"><?= $i18n_messages['language'] ?? 'LANGUAGE' ?></div>
            <button type="button" class="lang-option" data-lang="es" <?= $currentLanguage === 'es' ? 'data-active="true"' : '' ?>>
              <span class="lang-name"><?= $i18n_messages['spanish'] ?></span>
              <span class="lang-native">Español</span>
              <?= $currentLanguage === 'es' ? '<svg class="lang-checkmark" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>' : '' ?>
            </button>
            <button type="button" class="lang-option" data-lang="en" <?= $currentLanguage === 'en' ? 'data-active="true"' : '' ?>>
              <span class="lang-name"><?= $i18n_messages['english'] ?></span>
              <span class="lang-native">English</span>
              <?= $currentLanguage === 'en' ? '<svg class="lang-checkmark" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>' : '' ?>
            </button>
            <button type="button" class="lang-option" data-lang="gl" <?= $currentLanguage === 'gl' ? 'data-active="true"' : '' ?>>
              <span class="lang-name"><?= $i18n_messages['galician'] ?></span>
              <span class="lang-native">Galego</span>
              <?= $currentLanguage === 'gl' ? '<svg class="lang-checkmark" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>' : '' ?>
            </button>
          </div>
        </div>
        <div class="icon-taskgroup">
          <!-- SVG ICON -->
          <svg xmlns="http://www.w3.org/2000/svg" width="800px" height="800px" viewBox="0 0 24 24" fill="none">
            <path d="M12.37 8.87988H17.62" stroke="#292D32" stroke-width="1.5" stroke-linecap="round"
              stroke-linejoin="round" />
            <path d="M6.38 8.87988L7.13 9.62988L9.38 7.37988" stroke="#292D32" stroke-width="1.5" stroke-linecap="round"
              stroke-linejoin="round" />
            <path d="M12.37 15.8799H17.62" stroke="#292D32" stroke-width="1.5" stroke-linecap="round"
              stroke-linejoin="round" />
            <path d="M6.38 15.8799L7.13 16.6299L9.38 14.3799" stroke="#292D32" stroke-width="1.5" stroke-linecap="round"
              stroke-linejoin="round" />
            <path d="M9 22H15C20 22 22 20 22 15V9C22 4 20 2 15 2H9C4 2 2 4 2 9V15C2 20 4 22 9 22Z" stroke="#292D32"
              stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </div>

        <h1>TaskGroup</h1>
        <p><?= $i18n_messages['collaborative_task_management'] ?></p>
      </div>

      <div class="card">

        <h2><?= $i18n_messages['welcome'] ?></h2>
        <p><?= $i18n_messages['login_or_register'] ?></p>

        <div class="tabs">
          <button id="btn-login" class="tab <?= !$isRegister ? 'active' : '' ?>"><?= $i18n_messages['login'] ?></button>
          <button id="btn-register" class="tab <?= $isRegister ? 'active' : '' ?>"><?= $i18n_messages['register'] ?></button>
        </div>

        <!-- FORMULARIO LOGIN -->
        <form id="login-form" class="form <?= !$isRegister ? 'active' : '' ?>"
              action="index.php?controller=user&amp;action=login" method="POST">

          <label for="alias"><?= $i18n_messages['alias'] ?></label>
          <input type="text" id="alias" name="username" placeholder="<?= $i18n_messages['login_alias_placeholder'] ?>">

          <label for="password"><?= $i18n_messages['password'] ?></label>
          <div class="password-input-group">
            <input type="password" id="password" name="password" placeholder="<?= $i18n_messages['login_password_placeholder'] ?>">
            <button type="button" class="password-toggle" onclick="togglePasswordVisibility(this)">
              <svg class="eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
              <svg class="eye-off-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                <line x1="1" y1="1" x2="23" y2="23"></line>
              </svg>
            </button>
          </div>

          <!-- Error de inicio de sesión -->
          <?php if (isset($errors["loginFallido"])): ?>
            <p class="error"><?= $errors["loginFallido"] ?></p>
          <?php else: ?>
            <p id="error-login" class="error" style="display: none;"></p>
          <?php endif; ?>

          <button type="submit" class="btn btn-primary"><?= $i18n_messages['login'] ?></button>
        </form>

        <!-- FORMULARIO REGISTRO -->
        <form id="register-form" class="form <?= $isRegister ? 'active' : '' ?>"
              action="index.php?controller=user&amp;action=register" method="POST">

          <label for="alias-reg"><?= $i18n_messages['alias'] ?></label>
          <input type="text" id="alias-reg" name="username" placeholder="<?= $i18n_messages['register_alias_placeholder'] ?>">
          
          <!-- Alias no valido -->
          <?php if (isset($errors["username"])): ?>
          <p class="errorRegister"><?= $errors["username"] ?></p>
          <?php else: ?>
          <p id="error-register-username" class="errorRegister" style="display: none;"></p>
          <?php endif; ?>

          <label for="correo-reg"><?= $i18n_messages['email'] ?></label>
          <input type="text" id="correo-reg" name="email" placeholder="<?= $i18n_messages['register_email_placeholder'] ?>">

          <!-- Email no valido -->
          <?php if (isset($errors["email"])): ?>
          <p class="errorRegister"><?= $errors["email"] ?></p>
          <?php else: ?>
          <p id="error-register-email" class="errorRegister" style="display: none;"></p>
          <?php endif; ?>

          <label for="password-reg"><?= $i18n_messages['password'] ?></label>
          <input type="password" id="password-reg" name="password" placeholder="<?= $i18n_messages['register_password_placeholder'] ?>">

          <!-- Contraseña no valida -->
          <?php if (isset($errors["password"])): ?>
          <p class="errorRegister"><?= $errors["password"] ?></p>
          <?php else: ?>
          <p id="error-register-password" class="errorRegister" style="display: none;"></p>
          <?php endif; ?>

          <button type="submit" class="btn btn-primary"><?= $i18n_messages['register'] ?></button>
        </form>

      </div>

      <button class="theme-toggle-btn" aria-label="Cambiar tema" title="Cambiar tema">
        <svg width="20" height="20" class="theme-icon sun-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
          stroke-width="2">
          <circle cx="12" cy="12" r="5"></circle>
          <line x1="12" y1="1" x2="12" y2="3"></line>
          <line x1="12" y1="21" x2="12" y2="23"></line>
          <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
          <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
          <line x1="1" y1="12" x2="3" y2="12"></line>
          <line x1="21" y1="12" x2="23" y2="12"></line>
          <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
          <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
        </svg>

        <svg class="theme-icon moon-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
          stroke-width="2">
          <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
        </svg>
      </button>

    </main>

    <script src="js/main.js"></script>
    <script src="js/theme-toggle.js"></script>

</body>
</html>