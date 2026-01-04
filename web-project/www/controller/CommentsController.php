<?php

require_once (__DIR__ . "/BaseController.php");
require_once (__DIR__ . "/../model/dao/MembershipDAO.php");
require_once (__DIR__ . "/../model/dao/CommentDAO.php");
require_once (__DIR__ . "/../model/dao/TaskDAO.php");
require_once (__DIR__ . "/../model/dao/UserDAO.php");



class CommentsController extends BaseController {

    private $membershipDAO;
    private $commentDAO;
    private $taskDAO;
    private $userDAO;


    public function __construct() {
        parent::__construct();

        $this->membershipDAO = new MembershipDAO();
        $this->commentDAO = new CommentDAO();
        $this->taskDAO = new TaskDAO();
        $this->userDAO = new UserDAO();
    }

    /**
     * Edita un comentario por AJAX.
     * URL: index.php?controller=comments&action=edit_comment (POST)
     * @return void
     */
    public function edit_comment() {
        if (!$this->isAjax() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(403);
            die("Access denied.");
        }

        if (!isset($_SESSION["currentuser"]) || !isset($_POST['comment_id']) || !isset($_POST['content'])) {
            http_response_code(400);
            $this->jsonResponse(false, i18n('error_missing_data') ?? 'Datos incompletos.');
            return;
        }

        $commentId = (int) $_POST['comment_id'];
        $userId = (int) $_SESSION["currentuser"];
        $content = trim($_POST['content']);

        // Validación de contenido
        if (empty($content)) {
            http_response_code(422);
            $this->jsonResponse(false, i18n('comment_cannot_be_empty') ?? 'El comentario no puede estar vacío.');
            return;
        }

        if (strlen($content) > 500) {
            http_response_code(422);
            $this->jsonResponse(false, i18n('comment_too_long') ?? 'El comentario es demasiado largo (máx. 500).');
            return;
        }

        try {
            // 1. Obtener comentario
            $comment = $this->commentDAO->get($commentId);

            if (!$comment) {
                http_response_code(404);
                $this->jsonResponse(false, i18n('comment_not_found') ?? 'Comentario no encontrado.');
                return;
            }

            // 2. Verificar que el usuario es el dueño del comentario
            if ((int)$comment['id_user'] !== $userId) {
                http_response_code(403);
                $this->jsonResponse(false, i18n('permission_denied_comment') ?? 'No tienes permiso para editar este comentario.');
                return;
            }

            // 3. Obtener tarea para verificar membresía
            $task = $this->taskDAO->get($comment['id_task']);
            if (!$task || !$this->membershipDAO->isUserInProject($task['id_project'], $userId)) {
                http_response_code(403);
                $this->jsonResponse(false, i18n('permission_denied_comment') ?? 'No tienes permiso para editar este comentario.');
                return;
            }

            // 4. Actualizar comentario
            $this->commentDAO->update($commentId, $content);

            // 5. Obtener comentario actualizado
            $updatedComment = $this->commentDAO->get($commentId);

            $successMsg = i18n('comment_updated_successfully') ?? 'Comentario actualizado correctamente';
            $this->jsonResponse(true, $successMsg, ['comment' => $updatedComment]);

        } catch (Exception $e) {
            http_response_code(500);
            $errorMsg = "Error al editar el comentario: " . $e->getMessage();
            error_log("Error interno al editar comentario (CommentID: $commentId, UserID: $userId): " . $e->getMessage() . "\nStack: " . $e->getTraceAsString());
            $this->jsonResponse(false, $errorMsg);
        }
    }

     /**
     * Agrega un nuevo comentario a una tarea por AJAX.
     * URL: index.php?controller=project&action=add_comment (POST)
     * @return void
     */
    public function add_comment()
    {
        // Solo permitir POST y AJAX
        if (!$this->isAjax() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(403);
            die("Access denied.");
        }

        if (!isset($_SESSION["currentuser"]) || !isset($_POST['task_id']) || !isset($_POST['content'])) {
            http_response_code(400); // Bad Request
            $this->jsonResponse(false, i18n('error_missing_data') ?? 'Datos incompletos.');
            return;
        }

        $taskId = (int) $_POST['task_id'];
        $userId = (int) $_SESSION["currentuser"];
        $content = trim($_POST['content']);

        // Validación de contenido
        if (empty($content)) {
            http_response_code(422); // Unprocessable Entity
            $this->jsonResponse(false, i18n('comment_cannot_be_empty') ?? 'El comentario no puede estar vacío.');
            return;
        }

        if (strlen($content) > 500) {
            http_response_code(422); // Unprocessable Entity
            $this->jsonResponse(false, i18n('comment_too_long') ?? 'El comentario es demasiado largo (máx. 500).');
            return;
        }


        try {
            // 1. Obtener tarea
            $task = $this->taskDAO->get($taskId);

            $project_id = $task['id_project'] ?? 'N/A';

            // 2. Comprobar membresía antes de crear el comentario
            $isMember = $task && isset($task['id_project']) && $this->membershipDAO->isUserInProject($task['id_project'], $userId);

            if (!$isMember) {
                // Este log te dirá si el DAO falló en el chequeo
                error_log("SECURITY CHECK FAILED (403): User $userId is NOT a member of Project $project_id (Task $taskId).");

                http_response_code(403);
                $this->jsonResponse(false, i18n('permission_denied_comment') ?? 'No tienes permiso para comentar en esta tarea.');
                return;
            }

            // 3. Crear comentario en la DB
            $commentId = $this->commentDAO->create($taskId, $userId, $content);

            // 4. Obtener el comentario recién creado (con datos de DB)
            $newComment = $this->commentDAO->get($commentId);
            
            // 5. Enriquecer con alias del usuario
            $userAlias = $this->userDAO->getUsername($newComment['id_user']);
            $enrichedComment = [
                'id' => $newComment['id'],
                'id_task' => $newComment['id_task'],
                'id_user' => $newComment['id_user'],
                'user_alias' => $userAlias,
                'content' => $newComment['content'],
                'created_at' => $newComment['created_at'],
                'updated_at' => $newComment['updated_at'] ?? null
            ];

            $successMsg = i18n('comment_added_successfully') ?? 'Comentario añadido correctamente';
            $this->jsonResponse(true, $successMsg, ['comment' => $enrichedComment]);

        } catch (Exception $e) {
            http_response_code(500);
            error_log("Error interno al añadir comentario (TaskID: $taskId, UserID: $userId): " . $e->getMessage());
            $errorMsg = i18n('error_adding_comment') ?? 'Error al añadir el comentario';
            $this->jsonResponse(false, $errorMsg);
        }
    }

    /**
     * Obtiene y devuelve los comentarios de una tarea por AJAX.
     * URL: index.php?controller=project&action=get_comments&task_id=X
     * @return void
     */
    public function get_comments()
    {
        if (!$this->isAjax()) {
            http_response_code(403);
            die("Access denied.");
        }

        if (!isset($_SESSION["currentuser"]) || !isset($_GET['task_id'])) {
            http_response_code(400); // Bad Request
            $this->jsonResponse(false, i18n('error_session_or_task_id') ?? 'Not in session or missing Task ID.');
            return;
        }

        $taskId = (int) $_GET['task_id'];
        $userId = (int) $_SESSION["currentuser"];

        try {
            // 1. Obtener tarea (TaskDAO::get() ya fue corregido para tomar 1 parámetro)
            $task = $this->taskDAO->get($taskId);

            $project_id = $task['id_project'] ?? 'N/A';

            // 2. Comprobar seguridad: ¿el usuario es miembro del proyecto de la tarea?
            $isMember = $task && isset($task['id_project']) && $this->membershipDAO->isUserInProject($task['id_project'], $userId);

            if (!$isMember) {
                // Este log te dirá si el DAO falló en el chequeo
                error_log("SECURITY CHECK FAILED (403): User $userId is NOT a member of Project $project_id (Task $taskId).");

                http_response_code(403);
                $this->jsonResponse(false, i18n('permission_denied_task') ?? 'No tienes permiso para ver comentarios de esta tarea.');
                return;
            }

            // 3. Obtener comentarios con información del usuario
            $comments = $this->commentDAO->getCommentsByTask($taskId);
            
            // 4. Enriquecer comentarios con información del usuario
            $enrichedComments = [];
            foreach ($comments as $comment) {
                $userAlias = $this->userDAO->getUsername($comment['id_user']);
                $enrichedComments[] = [
                    'id' => $comment['id'],
                    'id_task' => $comment['id_task'],
                    'id_user' => $comment['id_user'],
                    'user_alias' => $userAlias,
                    'content' => $comment['content'],
                    'created_at' => $comment['created_at'],
                    'updated_at' => $comment['updated_at'] ?? null
                ];
            }

            $successMsg = i18n('comments_fetched_successfully') ?? 'Comentarios obtenidos correctamente';
            $this->jsonResponse(true, $successMsg, ['comments' => $enrichedComments]);

        } catch (Exception $e) {
            http_response_code(500);
            error_log("Error interno al obtener comentarios (TaskID: $taskId, UserID: $userId): " . $e->getMessage());
            $errorMsg = i18n('error_fetching_comments') ?? 'Error al obtener comentarios';
            $this->jsonResponse(false, $errorMsg);
        }
    }

    /**
     * Borra un comentario por AJAX.
     * URL: index.php?controller=comments&action=delete_comment (POST)
     * @return void
     */
    public function delete_comment() {
        if (!$this->isAjax() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(403);
            die("Access denied.");
        }

        if (!isset($_SESSION["currentuser"]) || !isset($_POST['comment_id'])) {
            http_response_code(400);
            $this->jsonResponse(false, i18n('error_missing_data') ?? 'Datos incompletos.');
            return;
        }

        $commentId = (int) $_POST['comment_id'];
        $userId = (int) $_SESSION["currentuser"];

        try {
            // 1. Obtener comentario
            $comment = $this->commentDAO->get($commentId);

            if (!$comment) {
                http_response_code(404);
                $this->jsonResponse(false, i18n('comment_not_found') ?? 'Comentario no encontrado.');
                return;
            }

            // 2. Verificar que el usuario es el dueño del comentario
            if ((int)$comment['id_user'] !== $userId) {
                http_response_code(403);
                $this->jsonResponse(false, i18n('permission_denied_comment') ?? 'No tienes permiso para eliminar este comentario.');
                return;
            }

            // 3. Obtener tarea para verificar membresía
            $task = $this->taskDAO->get($comment['id_task']);
            if (!$task || !$this->membershipDAO->isUserInProject($task['id_project'], $userId)) {
                http_response_code(403);
                $this->jsonResponse(false, i18n('permission_denied_comment') ?? 'No tienes permiso para eliminar este comentario.');
                return;
            }

            // 4. Eliminar comentario
            $this->commentDAO->delete($commentId);

            $successMsg = i18n('comment_deleted_successfully') ?? 'Comentario eliminado correctamente';
            $this->jsonResponse(true, $successMsg, ['comment_id' => $commentId]);

        } catch (Exception $e) {
            http_response_code(500);
            error_log("Error interno al eliminar comentario (CommentID: $commentId, UserID: $userId): " . $e->getMessage());
            $errorMsg = i18n('error_deleting_comment') ?? 'Error al eliminar el comentario';
            $this->jsonResponse(false, $errorMsg);
        }
    }

}
?>