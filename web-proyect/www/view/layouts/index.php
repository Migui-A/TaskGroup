<?php
// file: view/layouts/index.php (Antes view/users/login.php)

// Aseguramos que $view esté disponible (aunque debería venir del controller)
if (!isset($view)) {
    require_once(__DIR__ . "/../../core/ViewManager.php");
    $view = ViewManager::getInstance();
}

$view->setVariable("title", "TaskGroup - Iniciar Sesión");
$errors = $view->getVariable("errors");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $view->getVariable("title", "TaskGroup") ?></title>
    
    <!-- CSS Directo (Sin fragmentos) -->
    <link rel="stylesheet" href="css/styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
</head>
<body>

    <main class="container">

      <div class="logo">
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
        <p>Gestión colaborativa de tareas en equipo</p>
      </div>

      <div class="card">

        <h2>Bienvenido</h2>
        <p>Inicia sesión o crea una cuenta para comenzar</p>

        <div class="tabs">
          <button id="btn-login" class="tab active">Iniciar Sesión</button>
          <button id="btn-register" class="tab">Registrarse</button>
        </div>

        <!-- FORMULARIO LOGIN -->
        <form id="login-form" class="form active"
              action="index.php?controller=user&amp;action=login" method="POST">

          <label for="alias">Alias</label>
          <input type="text" id="alias" name="username" placeholder="Tu alias">

          <label for="password">Contraseña</label>
          <input type="password" id="password" name="password" placeholder="Tu contraseña">

          <?php if (isset($errors["loginFallido"])): ?>
            <p class="error"><?= $errors["loginFallido"] ?></p>
          <?php endif; ?>
          <?php if (isset($errors["general"])): ?>
            <p class="error"><?= $errors["general"] ?></p>
          <?php endif; ?>

          <button type="submit" class="btn btn-primary">Iniciar Sesión</button>
        </form>

        <!-- FORMULARIO REGISTRO -->
        <form id="register-form" class="form"
              action="index.php?controller=user&amp;action=register" method="POST">

          <label for="alias-reg">Alias</label>
          <input type="text" id="alias-reg" name="username" placeholder="Elige un alias">

          <label for="correo-reg">Correo electrónico</label>
          <input type="text" id="correo-reg" name="email" placeholder="Añade un correo electrónico">

          <label for="password-reg">Contraseña</label>
          <input type="password" id="password-reg" name="password" placeholder="Crea una contraseña">

          <button type="submit" class="btn btn-primary">Registrarse</button>
        </form>

      </div>

      <div class="help-icon">?</div>

    </main>

    <!-- JS Directo -->
    <script src="js/main.js"></script>

</body>
</html>