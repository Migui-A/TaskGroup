<?php

require_once(__DIR__ . "/BaseController.php");

require_once __DIR__ . '/../model/dao/CategoryDAO.php';
require_once(__DIR__ . "/../model/dao/ProjectDAO.php");
require_once(__DIR__ . "/../model/dao/MembershipDAO.php");
require_once(__DIR__ . "/../model/dao/StatsDAO.php");
require_once(__DIR__ . "/../model/dao/TaskDAO.php");
require_once(__DIR__ . "/../model/dao/UserDAO.php");
// [NUEVO] DAO para los comentarios
require_once(__DIR__ . "/../model/dao/CommentDAO.php");

require_once(__DIR__ . "/../core/ValidationException.php");
require_once(__DIR__ . "/../core/I18n.php");

require_once(__DIR__ . "/../model/entity/User.php");
require_once(__DIR__ . "/../model/entity/Stats.php");
require_once(__DIR__ . "/../model/entity/Project.php");
require_once(__DIR__ . "/../model/entity/Comment.php"); // [AÑADIDO] Entidad Comentario


/**
 * ProjectController.php
 * * Controlador de que manejará la pagina dashboard para visualizar y añadira/borrará proyectos en base a las acciones que se 
 * tomen.
 * * Authors: Miguel Ángel Seara Losada & Dacid Simón Nóvoa (Modificado para incluir comentarios seguros)
 */
class ProjectController extends BaseController
{

    /**
     * Instancia del DAO para proyecto
     * @var ProjectDAO
     */
    private $projectDAO;

    /**
     * Instancia del DAO para la relacion membership
     * @var MembershipDAO
     */
    private $membershipDAO;

    /**
     * Instancia del DAO para las estadisticas
     * @var StatsDAO
     */
    private $statsDAO;

    /**
     * Instancia del DAO para las tareas
     * @var TaskDAO
     */
    private $taskDAO;

    /**
     * Instancia del DAO para usuarios
     * @var UserDAO
     */
    private $userDAO;

    /**
     * Instancia del DAO para categorías
     * @var CategoryDAO
     */
    private $categoryDAO;

    /**
     * Instancia del DAO para comentarios [NUEVO]
     * @var CommentDAO
     */
    private $commentDAO;


    /**
     * Constructor de ProjectController
     */
    public function __construct()
    {
        parent::__construct();

        $this->categoryDAO = new CategoryDAO();
        $this->projectDAO = new ProjectDAO();
        $this->membershipDAO = new MembershipDAO();
        $this->statsDAO = new StatsDAO();
        $this->taskDAO = new TaskDAO();
        $this->userDAO = new UserDAO();
        // [NUEVO] Inicialización del DAO de comentarios
        $this->commentDAO = new CommentDAO();
    }

    // Asumo que la función dashboard existe y funciona
    public function dashboard()
    {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("Not in session. To access of this poyect please login");
        }

        // Obtener proyectos, usuario y mensajes i18n
        $projects = $this->membershipDAO->getProjectsByUser($_SESSION["currentuser"]);
        $user = $this->userDAO->get($_SESSION["currentuser"]);
        $i18n = I18n::getInstance();
        $i18n_messages = $i18n->getAllMessages();

        // Obtener categorías para el modal
        $categories = $this->categoryDAO->getAll();

        // Establecer variables de la vista
        $this->view->setVariable("projects", $projects);
        $this->view->setVariable("user", $user);
        $this->view->setVariable("categories", $categories);

        // Renderizar la vista del dashboard (asumiendo que es layouts/dashboard)
        $this->view->render("layouts", "dashboard");
    }

    /**
     * Envia los elementos necesarios para task.php 
     * @return void
     */
    public function task()
    {
        // Si no hay sesión iniciada redirigimos al login
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception(message: "Not in session. To access of this poyect please login");
        }

        // Comprobamos si se ha enviado el ID del proyecto por GET o si ya está en sesión
        if (isset($_GET['currentproject'])) {
            $projectId = (int) $_GET['currentproject'];
            $_SESSION['currentproject'] = $projectId;
        } elseif (isset($_SESSION['currentproject'])) {
            $projectId = (int) $_SESSION['currentproject'];
        } else {
            throw new Exception("Project ID not specified");  // Si no es ninguno de los dos, error
        }

        if (!$this->membershipDAO->isUserInProject($projectId, $_SESSION["currentuser"])) {
            throw new Exception(message: "Not member of this project.");
        }


        // ------------------------ Envio de datos del proyecto seleccionado ------------------------------

        $projectDB = $this->projectDAO->get($projectId);
        $project = [
            'id' => $projectId,
            'name' => $projectDB['name'],
            'description' => $projectDB['description']
        ];

        $this->view->setVariable('project', $project);


        // ------------------------------- Envio de estadisticas del proyecto ----------------------------------


        $dbStats = $this->statsDAO->get($projectId);    // Obtenemos estadisticas
        $totalTasks = ((int) $dbStats['num_tasks_completed']) + ((int) $dbStats['num_tasks_pending']);
        $percent = $totalTasks > 0 ? round(((int) $dbStats['num_tasks_completed'] * 100) / $totalTasks) : 0;
        $stats = [
            'total_tasks' => $totalTasks,
            'num_tasks_pending' => (int) $dbStats['num_tasks_pending'],
            'num_tasks_completed' => (int) $dbStats['num_tasks_completed'],
            'percent' => $percent
        ];
        $this->view->setVariable('stats', $stats);


        // ------------------------------- Envio de tareas asignadas en el proyecto ------------------------------


        $tasksToView = [];
        $dbTasks = $this->taskDAO->getTasksProject($projectId);
        foreach ($dbTasks as $t) {
            $tasksToView[] = [
                'id' => $t['id'],
                'name' => $t['name'],
                'state' => $t['state'],
                'priority' => isset($t['priority']) ? (int) $t['priority'] : 2, // Aquí se agrega
                'assigned_alias' => $this->userDAO->getUsername((int) $t['id_user']),
                'id_user' => (int) $t['id_user']
            ];
        }
        $this->view->setVariable('tasks', $tasksToView);


        // ---------------------------------- Envio de miembros del proyecto -----------------------------------

        $members = [];
        $dbMembers = $this->membershipDAO->usersInProject($projectId);   // Obtenemos una lista de usuario vinculados
        foreach ($dbMembers as $m) {    // Para cada miembro
            $alias = $this->userDAO->getUsername($m);    // Obtenemos alias
            $completedCount = 0;
            $totalUserTasks = 0;

            foreach ($dbTasks as $t) {   // Recorremos las tareas para ver cuantas tiene asignadas este usuario
                if ($m == (int) $t['id_user']) {
                    $totalUserTasks++;
                    if ($t['state'] === 1) {    // Si la tarea está completada
                        $completedCount++;
                    }
                }
            }

            $memberPercent = $totalUserTasks > 0 ? round(($completedCount * 100) / $totalUserTasks) : 0;  // Calculamos porcentaje de tareas completadas por el usuario
            $members[] = [
                'id' => $m,
                'alias' => $alias,
                'percent' => $memberPercent,
                'tasks_completed' => $completedCount,
                'total_tasks' => $totalUserTasks
            ];
        }
        $this->view->setVariable('members', $members);


        // Renderizamos la vista de detalle (task)
        $this->view->render("layouts", "task");
    }

    /**
     * Abandona el proyecto actual y redirige al dashboard
     * @return void
     */
    public function leave()
    {
        if (isset($_SESSION['currentproject']))
            unset($_SESSION['currentproject']);   // Eliminamos el identificador del proyecto
        $this->view->redirect('membership', 'dashboard');  // Redirrecionamos al dashboard
    }

    /**
     * Añade un nuevo proyecto al usuario registrado en caso de que sea POST. Si es GET, muestra el formulario para añadir
     * @return void
     */
    public function add()
    {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            if ($this->isAjax()) {
                $this->jsonResponse(false, "Not in session. To access in TaskGroup please login");
            }
            throw new Exception("Not in session. To access in TaskGroup please login");
        }

        $project = new Project();
        $categoryDAO = new CategoryDAO(); // Creamos instancia del DAO de categorías

        // Obtenemos las categorías disponibles para mostrar en el formulario
        $categories = $categoryDAO->getAll();
        $this->view->setVariable('categories', $categories);

        // Si es POST y se enviaron los datos
        if (isset($_POST["project_name"]) && isset($_POST["project_description"])) {
            try {
                $project->setName($_POST["project_name"]);
                $project->setDescription($_POST["project_description"]);
                $project->checkAttributes();  // Comprobamos atributos

                // Obtenemos categoría seleccionada (si existe)
                $categoryId = isset($_POST['category_id']) && $_POST['category_id'] !== ''
                    ? (int) $_POST['category_id']
                    : null;

                // Creamos el proyecto con categoría
                $projectID = $this->projectDAO->create($project->getName(), $project->getDescription(), $categoryId);

                $this->statsDAO->create($projectID);  // Añadimos estadísticas iniciales
                $this->membershipDAO->create($this->currentUser->getId(), $projectID); // Vinculamos usuario al proyecto

                if ($this->isAjax()) {
                    $this->jsonResponse(true, i18n('project_created_successfully'), ['projectId' => $projectID]);
                }

                // Redirigimos al proyecto recién creado
                $this->view->redirect("project", "task", "currentproject=" . urlencode($projectID));

            } catch (ValidationException $ve) { // Validaciones
                $errors = $ve->getErrors();
                $errorMsg = implode(", ", array_values($errors));
                if ($this->isAjax()) {
                    $this->jsonResponse(false, $errorMsg);
                }
                $this->view->setVariable("errors", $errors, true);

            } catch (PDOException $pdoe) { // Error de DB
                $msg = $pdoe->errorInfo[2] ?? $pdoe->getMessage();
                if ($this->isAjax()) {
                    $this->jsonResponse(false, i18n('project_creation_error'));
                }
            }
        }

        // Mostrar formulario/muestra de creación de proyecto
        $this->view->render("layouts", "add_project");
    }

    /**
     * Obtiene y devuelve los comentarios de una tarea por AJAX.
     * URL: index.php?controller=project&action=get_comments&task_id=X
     * @return void
     */
    // En ProjectController.php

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

            // --- INICIO DEBUGGING VERBOSO ---
            error_log("DEBUG get_comments: User ID: $userId, Task ID: $taskId.");
            error_log("DEBUG get_comments: Task Found: " . ($task ? 'Yes' : 'No') . ", Project ID found: $project_id.");
            // --- FIN DEBUGGING VERBOSO ---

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

            // --- INICIO DEBUGGING VERBOSO ---
            error_log("DEBUG add_comment: User ID: $userId, Task ID: $taskId.");
            error_log("DEBUG add_comment: Task Found: " . ($task ? 'Yes' : 'No') . ", Project ID found: $project_id.");
            // --- FIN DEBUGGING VERBOSO ---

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
     * Borra un proyecto en caso de que sea una solucitud POST. Si es GET, muestra modal/formulario para eliminar
     * @return void
     */
    public function remove()
    {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("Not in session. To access of this poyect please login");
        }

        // Si no hay proyecto en sesión
        if (!isset($_SESSION["currentproject"])) {
            throw new Exception("An error ocurred in the project access");
        }

        // Si se presiono el boton de borrar
        if (isset($_POST["delete_project"])) {
            $projectId = $_SESSION["currentproject"];

            // [CORRECCIÓN] 1. Borrar Comentarios ASOCIADOS a este proyecto 
            // Esto asume que tienes el método deleteCommentsByProject en CommentDAO.php
            $this->commentDAO->deleteCommentsByProject($projectId);

            $this->taskDAO->deleteTasksProject($projectId);  // Borramos las tareas asociadas al proyecto
            $this->statsDAO->delete($projectId);    // Borramos las estadisticas del proyecto
            $this->membershipDAO->deleteProject($projectId);  // Borramos las relaciones de usuarios/proyecto
            $this->projectDAO->delete($projectId);   // Borramos el proyecto

            unset($_SESSION["currentproject"]);   // Eliminamos la variable del ID del proyecto
            $this->view->setVariable("delete_project", "Project delete succesfully", true);

            $this->view->redirect("membership", "dashboard");
        }

        // mostrar formulario para eliminar proyecto
        $this->view->render("layouts", "task");
    }

}

?>