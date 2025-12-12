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
     * Agrega un nuevo comentario a una tarea por AJAX.
     * URL: index.php?controller=project&action=add_comment (POST)
     * @return void
     */
    public function add()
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

        if (isset($_POST['task_id']) && isset($_POST['content'])) {
            try {
                $comment = new Comment();
                $comment->setContent($_POST['content']);
                $comment->setTaskId((int) $_POST['task_id']);
                $comment->setUserId((int)$_SESSION["currentuser"]);

                $comment->checkAttributes();
                // 1. Obtener tarea
                $task = $this->taskDAO->get($comment->getTaskId());

                $project_id = $task['id_project'] ?? 'N/A';

                if ($this->membershipDAO->isUserInProject($project_id, $comment->getUserId())) {
                    $commentId = $this->commentDAO->create($comment->getTaskId(), $comment->getUserId(), $comment->getContent());

                    // 4. Obtener el comentario recién creado (con datos de DB)
                    $newComment = $this->commentDAO->get($commentId);

                    $this->userDAO->getUsername($comment->getUserId());

                    $commentToRet [] = [
                        'id' => $newComment['id'],
                        'id_task' => $newComment['id_task'],
                        'user_alias' => $this->userDAO->getUsername($newComment['id_user']),
                        'content' => $newComment['content'],
                        'created_at' => $newComment['created_at']
                    ];

                    $successMsg = i18n('comment_added_successfully') ?? 'Comentario añadido correctamente';
                    $this->jsonResponse(true, $successMsg, ['comment' => $commentToRet]);
                    $this->view->redirect("project", "task");
                }
           
            } catch(ValidationException $ve) {
                $errors = $ve->getErrors();
                http_response_code(400);
                $this->view->setVariable("errors", $errors, true);
            } catch (Exception $e) {
                http_response_code(500);
                $errorMsg = i18n('error_adding_comment') ?? 'Error al añadir el comentario';
                $this->jsonResponse(false, $errorMsg);
            }
        }
        $this->view->render("layouts", "task");
    }

    public function edit() {
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("No user in session... please login to acces to TaskGroup");
        }

        if (!isset($_SESSION["currentproject"])) {
            throw new Exception("An error ocurred in the project access");
        }

        if (!isset($_POST['comment_id'])) {
            throw new Exception("Comment ID is missing");

        }

        if (!isset($_POST['task_id'])) {
            throw new Exception("Task ID is missing");
        }

        if (strlen(trim($_POST['content'])) > 0 || strlen(trim($_POST['content'])) <= 500) {
            $this->commentDAO->update($_POST['comment_id'], $_POST['content']);
            $this->view->redirect("project", "task");
        } else {
            $errors ['content_invalid_comment'] = "Content is required and must be under 500 characters.";
            $this->view->setVariable("errors", $errors, true);
        }

        $this->view->render("layouts", "task");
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

            $successMsg = i18n('comment_added_successfully') ?? 'Comentario añadido correctamente';
            $this->jsonResponse(true, $successMsg, ['comment' => $newComment]);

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

            // 3. Obtener comentarios
            $comments = $this->commentDAO->getCommentsByTask($taskId);

            $successMsg = i18n('comments_fetched_successfully') ?? 'Comentarios obtenidos correctamente';
            $this->jsonResponse(true, $successMsg, ['comments' => $comments]);

        } catch (Exception $e) {
            http_response_code(500);
            error_log("Error interno al obtener comentarios (TaskID: $taskId, UserID: $userId): " . $e->getMessage());
            $errorMsg = i18n('error_fetching_comments') ?? 'Error al obtener comentarios';
            $this->jsonResponse(false, $errorMsg);
        }
    }

    public function delete() {
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("No user in session... please login to acces to TaskGroup");
        }

        if (!isset($_SESSION["currentproject"])) {
            throw new Exception("An error ocurred in the project access");
        }

        if (!isset($_POST['comment_id'])) {
            throw new Exception("Comment ID is missing");

        }

        if (!isset($_POST['task_id'])) {
            throw new Exception("Task ID is missing");
        }

        $this->commentDAO->delete($_POST['comment_id']);
        $this->view->setFlash("Comment deleted successfully.");
        $this->view->redirect("project", "task");
    }

}
?>