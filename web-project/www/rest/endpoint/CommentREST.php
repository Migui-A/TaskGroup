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
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */


class CommentREST extends BaseREST {

    private $commentDAO;
    private $taskDAO;
    private $userDAO;
    private $membershipDAO;

    public function __construct() {
        parent::__construct();
        $this->commentDAO = new CommentDAO();
        $this->taskDAO = new TaskDAO();
        $this->userDAO = new UserDAO();
        $this->membershipDAO = new MembershipDAO();
    }

    public function edit($idProject, $idTask, $idComment, $data) {
        
        $currentProject = parent::authenticateProject($idProject);

        if ($currentProject->getId() != $idProject) {
            parent::sendError(403, 'You are not allowed to access this project');
        }

        if (isset($data->content)) {
            $comment = new Comment($idComment, $idTask, $_SESSION['currentuser'], $data->content, null);
            $commentDB = $this->commentDAO->get($idComment);
            if ($commentDB !== false) {
                if ($commentDB['id_user'] === $comment->getUserId()) {
                    try {
                        $comment->checkAttributes();
                        $this->commentDAO->update($comment->getId(), $comment->getContent());
                        header($_SERVER['SERVER_PROTOCOL'].' 200 OK');

                        $commentDB = $this->commentDAO->get($idComment);
                        echo json_encode(['comment' => $commentDB]);

                    } catch (ValidationException $ve) {
                        $errors =  $ve->getErrors();
                        $message = is_array($errors) ? implode('\n', $errors) : $errors;    // Convertimos el array en un string
                        $this->sendError(400, $message);
                    }
                } else {
                    parent::sendError(403, 'You are not allowed to edit this comment');
                }
            } else {
                parent::sendError(404, 'Comment not found');
            }
        }
    }

    public function add ($idProject, $idTask, $data) {
        
        $currentProject = parent::authenticateProject($idProject);

        if ($currentProject->getId() != $idProject) {
            parent::sendError(403, 'You are not allowed to access this project');
        }

        if (isset($data->content)) {

            $comment = new Comment(null, $idTask, $_SESSION['currentuser'], $data->content, null);
            try {
                $comment->checkAttributes();
                $newId = $this->commentDAO->create($comment->getTaskId(), $comment->getUserId(), $comment->getContent());
        
                $userAlias = $this->userDAO->getUsername($comment->getUserId());        // Obtenemos el alias del usuario
                $commentAdded = [
                    'id' => $newId,
                    'id_task' => $comment->getTaskId(),
                    'id_user' => $comment->getUserId(),
                    'user_alias' => $userAlias,
                    'content' => $comment->getContent(),
                    'created_at' => $comment->getCreatedAt(),
                ];

                header($_SERVER['SERVER_PROTOCOL'].' 201 Created');
                echo json_encode(['comment' => $commentAdded]);

            } catch (ValidationException $ve) {
                $errors =  $ve->getErrors();
                $message = is_array($errors) ? implode('\n', $errors) : $errors;    // Convertimos el array en un string
                $this->sendError(400, $message);
            }
        }

    }


    public function getAll($idProject, $idTask) {
        
        $currentProject = parent::authenticateProject($idProject);

        if ($currentProject->getId() != $idProject) {
            parent::sendError(403, 'You are not allowed to access this project');
        }

        try {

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
            header($_SERVER['SERVER_PROTOCOL'].' 200 OK');
            echo json_encode(['comments' => $commentsToRet]);
        } catch (Exception $e) {
            parent::sendError(500, $e->getMessage());
        }
    }

    public function remove($idProject, $idTask, $idComment) {
        
        $currentProject = parent::authenticateProject($idProject);

        if ($currentProject->getId() != $idProject) {
            parent::sendError(403, 'You are not allowed to access this project');
        }

        $commentDB = $this->commentDAO->get($idComment);
        if ($commentDB !== false) {
            if ($commentDB['id_user'] === $_SESSION['currentuser']) {
                try {
                    $this->commentDAO->delete($idComment);
                    header($_SERVER['SERVER_PROTOCOL'].' 200 OK');
                } catch (Exception $e) {
                    parent::sendError(500, $e->getMessage());
                }
            } else {
                parent::sendError(403, 'You are not allowed to delete this comment');
            }
        } else {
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