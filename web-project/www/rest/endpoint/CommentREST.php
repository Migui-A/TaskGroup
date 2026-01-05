<?php

require_once(__DIR__ . "/../BaseREST.php");
require_once(__DIR__ . "/../URIDispatcher.php");

require_once(__DIR__ . "/../../model/entity/Comment.php");

require_once (__DIR__ . "/../../model/dao/MembershipDAO.php");
require_once (__DIR__ . "/../../model/dao/CommentDAO.php");
require_once (__DIR__ . "/../../model/dao/TaskDAO.php");
require_once (__DIR__ . "/../../model/dao/UserDAO.php");
/**
 * CommentREST.php
 * 
 * Endpoint REST para la gestión de comentarios (~=CommentsController.php).
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */


class CommentREST extends BaseREST {

    /**
     * DAO para comentarios
     * @var CommentDAO
     */
    private $commentDAO;

    /**
     * DAO para tareas
     * @var TaskDAO
     */
    private $taskDAO;

    /**
     * DAO del usuario
     * @var UserDAO
     */
    private $userDAO;

    /**
     * DAO de membresías
     * @var MembershipDAO
     */
    private $membershipDAO;

    /**
     * Constructor para el endpoint de comment
     */
    public function __construct() {
        parent::__construct();

        $this->commentDAO = new CommentDAO();
        $this->taskDAO = new TaskDAO();
        $this->userDAO = new UserDAO();
        $this->membershipDAO = new MembershipDAO();
    }

    /**
     * Edita un comentario de una tarea
     * @param mixed $idProject Identificador del proyecto
     * @param mixed $idTask Identificador de la tarea
     * @param mixed $idComment Identificador del comentario
     * @param mixed $data Datos del comentario a editar
     * @return void
     */
    public function edit($idProject, $idTask, $idComment, $data) {
        
        $currentProject = parent::authenticateProject($idProject);      // Autentificamos el proyecto

        if ($currentProject->getId() != $idProject) {       // Si el proyecto no es el mismo lanzamos error
            parent::sendError(403, 'You are not allowed to access this project');
        }

        // Si nos llega contenido para editar
        if (isset($data->content)) {
            
            $comment = new Comment($idComment, $idTask, $_SESSION['currentuser'], $data->content, null);
            $commentDB = $this->commentDAO->get($idComment);
            
            // Si el comentario existe
            if ($commentDB !== false) {
                // Y si el usuario es el dueño del comentario
                if ($commentDB['id_user'] === $comment->getUserId()) {
                    
                    try {
                        $comment->checkAttributes();    // Validamos los atributos
                        
                        $this->commentDAO->update($comment->getId(), $comment->getContent());

                        $commentDB = $this->commentDAO->get($idComment);
                        $userAlias = $this->userDAO->getUsername($commentDB['id_user']);
                        
                        parent::sendResponse(200, [
                            'comment' => [
                                'id' => (int) $commentDB['id'],
                                'id_task' => (int) $commentDB['id_task'],
                                'id_user' => (int) $commentDB['id_user'],
                                'user_alias' => $userAlias,
                                'content' => $commentDB['content'],
                                'created_at' => $commentDB['created_at']
                            ]
                        ]);

                    } catch (ValidationException $ve) {     // Si hay error de validación
                        $errors =  $ve->getErrors();
                        $message = is_array($errors) ? implode('\n', $errors) : $errors;    // Convertimos el array en un string
                        $this->sendError(400, $message);
                    }
                } else {        // Si no es el dueño, error 403
                    parent::sendError(403, 'You are not allowed to edit this comment');
                }
            } else {        // Si no existe, error 404
                parent::sendError(404, 'Comment not found');
            }
        }
    }

    /**
     * Añadimos un nuevo comentario a una tarea de un proyecto
     * @param mixed $idProject Identificador del proyecto
     * @param mixed $idTask Identificador de la tarea
     * @param mixed $data Datos del comentario a añadir
     * @return void
     */
    public function add ($idProject, $idTask, $data) {
        
        $currentProject = parent::authenticateProject($idProject);    // Autentificamos el proyecto

        if ($currentProject->getId() != $idProject) {       // Si el proyecto no es el mismo lanzamos error
            parent::sendError(403, 'You are not allowed to access this project');
        }

        // Si nos llega contenido para el comentario
        if (isset($data->content)) {

            $comment = new Comment(null, $idTask, $_SESSION['currentuser'], $data->content, null);
            
            try {
                $comment->checkAttributes();    // Validamos los atributos
                $newId = $this->commentDAO->create($comment->getTaskId(), $comment->getUserId(), $comment->getContent());
        
                $userAlias = $this->userDAO->getUsername($comment->getUserId());        // Obtenemos el alias del usuario
                $commentCreated = $this->commentDAO->get($newId);
                
                parent::sendResponse(201, [
                    'comment' => [
                        'id' => $newId,
                        'id_task' => $comment->getTaskId(),
                        'id_user' => $comment->getUserId(),
                        'user_alias' => $userAlias,
                        'content' => $comment->getContent(),
                        'created_at' => $commentCreated['created_at']
                    ]
                ]);

            } catch (ValidationException $ve) {    // Si hay error de validación
                $errors =  $ve->getErrors();
                $message = is_array($errors) ? implode('\n', $errors) : $errors;    // Convertimos el array en un string
                $this->sendError(400, $message);
            }
        }

    }


    /**
     * Obtiene todos los comentarios de la tarea
     * @param mixed $idProject
     * @param mixed $idTask
     * @return void
     */
    public function getAll($idProject, $idTask) {
        
        $currentProject = parent::authenticateProject($idProject);      // Autentificamos el proyecto

        if ($currentProject->getId() != $idProject) {       // Si el proyecto no es el mismo lanzamos error
            parent::sendError(403, 'You are not allowed to access this project');
        }

        try {
            // Obtenemos los comentarios de la tarea
            $comments = $this->commentDAO->getCommentsByTask($idTask);

            $commentsToRet = [];
            foreach ($comments as &$comment) {
                $userAlias = $this->userDAO->getUsername($comment['id_user']);        // Obtenemos el alias del usuario
                $commentsToRet [] = [
                    'id' => $comment['id'],
                    'id_task' => $comment['id_task'],
                    'id_user' => $comment['id_user'],
                    'user_alias' => $userAlias,
                    'content' => $comment['content'],
                    'created_at' => $comment['created_at'],
                ];
            }   
            
            parent::sendResponse(200, ['comments' => $commentsToRet]);
        
        } catch (Exception $e) {    // Cualquier otro error desconocido 500
            parent::sendError(500, $e->getMessage());
        }
    }

    /**
     * Eliminamos un comentario de una tarea
     * @param mixed $idProject Identificador del proyecto
     * @param mixed $idTask  Identificador de la tarea
     * @param mixed $idComment Identificador del comentario
     * @return void
     */
    public function remove($idProject, $idTask, $idComment) {
        
        $currentProject = parent::authenticateProject($idProject);      // Autentificamos el proyecto

        if ($currentProject->getId() != $idProject) {       // Si el proyecto no es el mismo lanzamos error
            parent::sendError(403, 'You are not allowed to access this project');
        }

        $commentDB = $this->commentDAO->get($idComment);    // Obtenemos el comentario a eliminar
        
        if ($commentDB !== false) { // Si el comentario existe
            
            // Y si el usuario es el dueño del comentario
            if ($commentDB['id_user'] === $_SESSION['currentuser']) {
                
                try {
                    $this->commentDAO->delete($idComment);
                    parent::sendResponse(200, ['comment_id' => $idComment], 'Comment deleted successfully');

                } catch (Exception $e) {    // Cualquier otro error desconocido 500
                    parent::sendError(500, $e->getMessage());
                }
            } else {    // Si no es el dueño, error 403
                parent::sendError(403, 'You are not allowed to delete this comment');
            }
        } else {        // Si no existe, error 404
            parent::sendError(404, 'Comment not found');
        }
    }
}


$comentREST = new CommentREST();    // Creamos instancia del endpoint para usuario

// RUTAS DISPONIBLES comment
// Sigue el siguiente formato:
//  (
//      metodo HTTP,
//      ruta que le asociamos, 
//      funcion dentro del endpoint a llamar, 
//      pasarle parametros JSON de la petición HTTP (opcional)
//  )
URIDispatcher::getInstance()
    ->map('GET', '/project/$1/task/$2/comments', array($comentREST, 'getAll'))
    ->map('POST', '/project/$1/task/$2/comment', array($comentREST, 'add'), true)
    ->map('PUT', '/project/$1/task/$2/comment/$3', array($comentREST, 'edit'), true)
    ->map('DELETE', '/project/$1/task/$2/comment/$3', array($comentREST, 'remove'));

?>