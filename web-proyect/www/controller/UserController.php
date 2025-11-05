<?php
require_once __DIR__ . '/../config/db.php';

// Añadir usuario a un proyecto
function addUserToProject($userId, $projectId) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO PERTENECE_A (id_user, id_project) VALUES (?, ?)");
    return $stmt->execute([$userId, $projectId]);
}

// Eliminar usuario de un proyecto
function removeUserFromProject($userId, $projectId) {
    global $conn;
    $stmt = $conn->prepare("DELETE FROM PERTENECE_A WHERE id_user = ? AND id_project = ?");
    return $stmt->execute([$userId, $projectId]);
}

// Crear usuario
function createUser($username, $email, $password) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO usuario (username, email, passwd) VALUES (?, ?, ?)");
    return $stmt->execute([$username, $email, password_hash($password, PASSWORD_BCRYPT)]);
}

// Eliminar usuario
function deleteUser($userId) {
    global $conn;
    $stmt = $conn->prepare("DELETE FROM usuario WHERE id = ?");
    return $stmt->execute([$userId]);
}
?>
