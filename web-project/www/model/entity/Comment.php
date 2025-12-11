<?php

require_once(__DIR__ . "/../../core/ValidationException.php");

/**
 * Comment.php
 * * Entidad que representa un comentario en una tarea.
 * * Autores: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

class Comment
{
    private $id;
    private $task_id;
    private $user_id;
    private $content;
    private $created_at;

    public function __construct($id = null, $task_id = null, $user_id = null, $content = null, $created_at = null)
    {
        $this->id = $id;
        $this->task_id = $task_id;
        $this->user_id = $user_id;
        $this->content = $content;
        $this->created_at = $created_at;
    }

    // Getters
    public function getId()
    {
        return $this->id;
    }

    public function getTaskId()
    {
        return $this->task_id;
    }

    public function getUserId()
    {
        return $this->user_id;
    }

    public function getContent()
    {
        return $this->content;
    }

    public function getCreatedAt()
    {
        return $this->created_at;
    }

    // Setters
    public function setContent($content)
    {
        $this->content = $content;
    }

    /**
     * Valida los atributos del comentario.
     */
    public function checkAttributes()
    {
        $errors = array();

        if (empty($this->task_id)) {
            $errors["task_id"] = "Task ID is required.";
        }
        if (empty($this->user_id)) {
            $errors["user_id"] = "User ID is required.";
        }
        // Asumiendo que el contenido no puede estar vacío y tiene una longitud máxima
        if (empty($this->content) || strlen($this->content) > 500) { 
            $errors["content"] = "Content is required and must be under 500 characters.";
        }

        if (!empty($errors)) {
            throw new ValidationException($errors, "Comment validation failed.");
        }
    }
}