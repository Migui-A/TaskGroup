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
        $stmt = $this->db->prepare("INSERT INTO comment (id_task, id_user, content) VALUES (?, ?, ?)");
        $stmt->execute(array($task_id, $user_id, $content));
        return (int) $this->db->lastInsertId();
    }

    public function update ($id, $content) {
        $stmt = $this->db->prepare("UPDATE comment SET content = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute(array($content, $id));
    }

    /**
     * Obtiene los comentarios de una tarea
     * @param int $task_id ID de la tarea
     * @return array Array de comentarios de la tarea
     */
    public function getCommentsByTask($task_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM comment WHERE id_task = ? ORDER BY created_at ASC");
        $stmt->execute([$task_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    

    /**
     * Obtiene un comentario por su ID.
     * @param int $id ID del comentario
     * @return array|false
     */
    public function get($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM comment WHERE id = ?");
        $stmt->execute(array($id));
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function delete($id){
        $stmt = $this->db->prepare("DELETE FROM comment WHERE id = ?");
        $stmt->execute(array($id));
    }

    /**
     * Elimina todos los comentarios asociados a una tarea.
     * @param int $task_id ID de la tarea
     */
    public function deleteCommentsByTask($task_id)
    {
        $stmt = $this->db->prepare("DELETE FROM comment WHERE id_task = ?"); 
        $stmt->execute(array($task_id));
    }
    
    /**
     * Elimina todos los comentarios asociados a un proyecto.
     * @param int $project_id ID del proyecto
     * @return void
     */
    public function deleteCommentsByProject($project_id)
    {
        $stmt = $this->db->prepare("
            DELETE c FROM comment c
            JOIN task t ON c.id_task = t.id
            WHERE t.id_project = ?
        ");
        $stmt->execute(array($project_id));
    }
}