<?php
/**
 * index.php
 * 
 * Página de inicio de sesión y registro usando UserController
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../controller/UserController.php';
require_once __DIR__ . '/../messages/messages_es.php';

// Crear instancia del controlador
$userController = new UserController();

// Detectar si es POST y qué acción
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'login') {
        $userController->login();
        exit; // login() se encargará de renderizar la vista o redirigir
    } elseif ($_POST['action'] === 'register') {
        $userController->register();
        exit; // register() se encargará de renderizar la vista o redirigir
    }
}

// Si ya hay sesión activa, redirigir al dashboard
if (isset($_SESSION['currentuser'])) {
    header("Location: /view/dashboard.php"); // ajustar la ruta a tu dashboard
    exit;
}

// Renderizar la vista de login/registro
$userController->index();
