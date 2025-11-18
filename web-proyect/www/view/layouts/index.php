<?php

/**
 * index.php
 * 
 * Página de inicio de sesión y registro
 */

session_start();
require_once __DIR__ . '/../messages/messages_es.php';
require_once __DIR__ . '/../core/User.php';

// Si ya hay sesión, redirigir al dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$login_error = '';
$register_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'login') {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $user = User::login($username, $password);
        if ($user) {
            $_SESSION['user_id'] = $user->id;
            header("Location: dashboard.php");
            exit;
        } else {
            $login_error = $i18n_messages['invalid_credentials'] ?? 'Usuario o contraseña incorrectos';
        }
    } elseif ($_POST['action'] === 'register') {
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $user = User::register($username, $email, $password);
        if ($user) {
            $_SESSION['user_id'] = $user->id;
            header("Location: dashboard.php");
            exit;
        } else {
            $register_error = $i18n_messages['registration_failed'] ?? 'No se pudo registrar el usuario';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>TaskGroup - <?= $i18n_messages['login_title'] ?? 'Iniciar Sesión' ?></title>
    <link rel="stylesheet" href="../../css/styles.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
</head>
<body>
    <main class="container">
        <div class="logo">
            <h1>TaskGroup</h1>
            <p><?= $i18n_messages['project_collaboration'] ?? 'Gestión colaborativa de tareas en equipo' ?></p>
        </div>

        <div class="card">
            <h2><?= $i18n_messages['welcome'] ?? 'Bienvenido' ?></h2>
            <p><?= $i18n_messages['login_or_register'] ?? 'Inicia sesión o crea una cuenta para comenzar' ?></p>

            <div class="tabs">
                <button id="btn-login" class="tab active"><?= $i18n_messages['login'] ?? 'Iniciar Sesión' ?></button>
                <button id="btn-register" class="tab"><?= $i18n_messages['register'] ?? 'Registrarse' ?></button>
            </div>

            <!-- FORM LOGIN -->
            <form id="login-form" class="form active" method="POST">
                <?php if ($login_error): ?>
                    <div class="error-msg"><?= htmlspecialchars($login_error) ?></div>
                <?php endif; ?>
                <input type="hidden" name="action" value="login">
                <label for="alias"><?= $i18n_messages['alias'] ?? 'Alias' ?></label>
                <input type="text" id="alias" name="username" placeholder="<?= $i18n_messages['your_alias'] ?? 'Tu alias' ?>" required>

                <label for="password"><?= $i18n_messages['password'] ?? 'Contraseña' ?></label>
                <input type="password" id="password" name="password" placeholder="<?= $i18n_messages['your_password'] ?? 'Tu contraseña' ?>" required>

                <button type="submit" class="btn btn-primary"><?= $i18n_messages['login'] ?? 'Iniciar Sesión' ?></button>
            </form>

            <!-- FORM REGISTER -->
            <form id="register-form" class="form" method="POST">
                <?php if ($register_error): ?>
                    <div class="error-msg"><?= htmlspecialchars($register_error) ?></div>
                <?php endif; ?>
                <input type="hidden" name="action" value="register">
                <label for="alias-reg"><?= $i18n_messages['alias'] ?? 'Alias' ?></label>
                <input type="text" id="alias-reg" name="username" placeholder="<?= $i18n_messages['choose_alias'] ?? 'Elige un alias' ?>" required>

                <label for="correo-reg"><?= $i18n_messages['email'] ?? 'Correo electrónico' ?></label>
                <input type="email" id="correo-reg" name="email" placeholder="<?= $i18n_messages['add_email'] ?? 'Añade un correo electrónico' ?>" required>

                <label for="password-reg"><?= $i18n_messages['password'] ?? 'Contraseña' ?></label>
                <input type="password" id="password-reg" name="password" placeholder="<?= $i18n_messages['create_password'] ?? 'Crea una contraseña' ?>" required>

                <button type="submit" class="btn btn-primary"><?= $i18n_messages['register'] ?? 'Registrarse' ?></button>
            </form>
        </div>
    </main>

    <script src="../../js/main.js"></script>
</body>
</html>
