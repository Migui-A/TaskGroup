<?php

require_once(__DIR__ . "/../../core/ValidationException.php");
require_once(__DIR__."/../../core/I18n.php");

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

    public function setTaskId($task_id)
    {
        $this->task_id = $task_id;
    }

    public function getUserId()
    {
        return $this->user_id;
    }

    public function setUserId($user_id)
    {
        $this->user_id = $user_id;
    }

    public function getContent()
    {
        return $this->content;
    }

    public function setContent($content)
    {
        $this->content = $content;
    }

    public function getCreatedAt()
    {
        return $this->created_at;
    }

    

    /**
     * Valida los atributos del comentario.
     */
    public function checkAttributes()
    {
        $errors = array();

        if (trim(empty($this->content))) { 
            $errors["comment_cannot_be_empty"] = i18n("comment_cannot_be_empty");
        } else if (trim(strlen($this->content) > 500)) {
            $errors["comment_too_long"] = i18n("comment_too_long");
        }

        if (!empty($errors)) {
            throw new ValidationException($errors, "Comment validation failed.");
        }
    }
}