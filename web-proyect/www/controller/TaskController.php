<?php
require_once __DIR__ . '/../config/db.php';

// Crear tarea
function createTask($projectId, $userId, $name) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO task (id_project, id_user, name, state) VALUES (?, ?, ?, 0)");
    return $stmt->execute([$projectId, $userId, $name]);
}

// Editar tarea
function editTask($taskId, $name, $state) {
    global $conn;
    $stmt = $conn->prepare("UPDATE task SET name = ?, state = ? WHERE id = ?");
    return $stmt->execute([$name, $state, $taskId]);
}

// Eliminar tarea
function deleteTask($taskId) {
    global $conn;
    $stmt = $conn->prepare("DELETE FROM task WHERE id = ?");
    return $stmt->execute([$taskId]);
}

// Obtener tareas de un proyecto
function getTasksByProject($projectId) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM task WHERE id_project = ?");
    $stmt->execute([$projectId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
