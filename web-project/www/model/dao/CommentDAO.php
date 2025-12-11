<?php

require_once(__DIR__ . "/../../core/DBConnection.php");

/**
 * CommentDAO.php
 * * Clase que gestiona las operaciones CRUD para la entidad Comment.
 * * Autores: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

class CommentDAO
{
    private $db;

    public function __construct()
    {
        $this->db = DBConnection::getInstance();
    }

    /**
     * Añade un nuevo comentario a la base de datos.
     * @param int $task_id ID de la tarea
     * @param int $user_id ID del usuario
     * @param string $content Contenido del comentario
     * @return int ID del comentario insertado
     */
    public function create($task_id, $user_id, $content)
    {
        // [CORREGIDO] Columnas: id_task, id_user
        $stmt = $this->db->prepare(
            "INSERT INTO comment (id_task, id_user, content) VALUES (?, ?, ?)"
        );
        $stmt->execute([$task_id, $user_id, $content]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Obtiene los comentarios de una tarea, incluyendo el alias del usuario.
     * @param int $task_id ID de la tarea
     * @return array Array de comentarios (id, task_id, user_id, content, created_at, user_alias)
     */
    public function getCommentsByTask($task_id)
    {
        $stmt = $this->db->prepare("
            SELECT 
                c.id, c.id_task, c.id_user, c.content, c.created_at, 
                u.username as user_alias 
            FROM comment c
            JOIN usuario u ON c.id_user = u.id -- [CORREGIDO]
            WHERE c.id_task = ? -- [CORREGIDO]
            ORDER BY c.created_at ASC
        ");
        $stmt->execute([$task_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Elimina todos los comentarios asociados a una tarea.
     * @param int $task_id ID de la tarea
     */
    public function deleteCommentsByTask($task_id)
    {
        $stmt = $this->db->prepare("DELETE FROM comment WHERE id_task = ?"); // [CORREGIDO]
        $stmt->execute([$task_id]);
    }

    /**
     * Obtiene un comentario por su ID.
     * @param int $id ID del comentario
     * @return array|false
     */
    public function get($id)
    {
        $stmt = $this->db->prepare("
            SELECT 
                c.id, c.id_task, c.id_user, c.content, c.created_at, -- [CORREGIDO]
                u.username as user_alias 
            FROM comment c
            JOIN usuario u ON c.id_user = u.id -- [CORREGIDO]
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Elimina todos los comentarios asociados a un proyecto.
     * Esto requiere un JOIN, ya que 'comment' se relaciona con 'project' a través de 'task'.
     * @param int $project_id ID del proyecto
     */
    public function deleteCommentsByProject($project_id)
    {
        $stmt = $this->db->prepare("
            DELETE c FROM comment c
            JOIN task t ON c.id_task = t.id
            WHERE t.id_project = ?
        ");
        $stmt->execute([$project_id]);
    }
}