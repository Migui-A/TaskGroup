<?php
require_once __DIR__ . '/../config/db.php';

// Crear proyecto
function createProject($name, $description) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO project (name, description) VALUES (?, ?)");
    return $stmt->execute([$name, $description]);
}

// Editar proyecto
function editProject($id, $name, $description) {
    global $conn;
    $stmt = $conn->prepare("UPDATE project SET name = ?, description = ? WHERE id = ?");
    return $stmt->execute([$name, $description, $id]);
}

// Eliminar proyecto
function deleteProject($id) {
    global $conn;
    $stmt = $conn->prepare("DELETE FROM project WHERE id = ?");
    return $stmt->execute([$id]);
}

// Obtener proyectos de un usuario
function getProjectsByUser($userId) {
    global $conn;
    $stmt = $conn->prepare("
        SELECT p.* FROM project p
        INNER JOIN PERTENECE_A pa ON pa.id_project = p.id
        WHERE pa.id_user = ?
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
