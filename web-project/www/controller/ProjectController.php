<?php

require_once(__DIR__ . "/BaseController.php");

require_once __DIR__ . '/../model/dao/CategoryDAO.php';
require_once(__DIR__ . "/../model/dao/ProjectDAO.php");
require_once(__DIR__ . "/../model/dao/MembershipDAO.php");
require_once(__DIR__ . "/../model/dao/StatsDAO.php");
require_once(__DIR__ . "/../model/dao/TaskDAO.php");
require_once(__DIR__ . "/../model/dao/UserDAO.php");
require_once(__DIR__ . "/../model/dao/CommentDAO.php");

require_once(__DIR__ . "/../core/ValidationException.php");
require_once(__DIR__ . "/../core/I18n.php");

require_once(__DIR__ . "/../model/entity/User.php");
require_once(__DIR__ . "/../model/entity/Stats.php");
require_once(__DIR__ . "/../model/entity/Project.php");
require_once(__DIR__ . "/../model/entity/Comment.php"); 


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
        $this->commentDAO = new CommentDAO();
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

        // Obtener el rol del usuario actual en el proyecto
        $userRole = $this->membershipDAO->getRoleUser($_SESSION["currentuser"], $projectId);


        // ------------------------ Envio de datos del proyecto seleccionado ------------------------------

        $projectDB = $this->projectDAO->get($projectId);
        $project = [
            'id' => $projectId,
            'creator' => $projectDB['creator'],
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


        // ------------------------------- Envio de tareas + comentarios asignadas en el proyecto ------------------------------


        $tasksToView = [];
        
        $dbTasks = $this->taskDAO->getTasksProject($projectId);
        foreach ($dbTasks as $t) {
            $taskID = (int) $t['id'];
            $comments = [];

            $taskComments = $this->commentDAO->getCommentsByTask($taskID);

            if (count($taskComments) !== 0) {
                foreach ($taskComments as $tc) {
                    $usernameUserComment = $this->userDAO->getUsername((int) $tc['id_user']);
                    $comments [] = [
                        'id' => (int) $tc['id'],
                        'id_task' => $taskID,
                        'user_alias' => $usernameUserComment,
                        'content' => $tc['content'],
                        'created_at' => $tc['created_at'],
                    ];            
                }
            }

            $tasksToView[] = [
                'id' => $taskID,
                'name' => $t['name'],
                'state' => $t['state'],
                'priority' => isset($t['priority']) ? (int) $t['priority'] : 2, // Aquí se agrega
                'assigned_alias' => $this->userDAO->getUsername((int) $t['id_user']),
                'id_user' => (int) $t['id_user'],
                'comments' => $comments
            ];
        }
        $this->view->setVariable('tasks', $tasksToView);

        // ---------------------------------- Envio de miembros del proyecto -----------------------------------

        $members = [];
        $dbMembers = $this->membershipDAO->usersInProject($projectId);   // Obtenemos una lista de usuario vinculados
        foreach ($dbMembers as $m) {    // Para cada miembro
            $alias = $this->userDAO->getUsername($m['id_user']);    // Obtenemos alias
            $completedCount = 0;
            $totalUserTasks = 0;

            foreach ($dbTasks as $t) {   // Recorremos las tareas para ver cuantas tiene asignadas este usuario
                if ($m['id_user'] == (int) $t['id_user']) {
                    $totalUserTasks++;
                    if ($t['state'] === 1) {    // Si la tarea está completada
                        $completedCount++;
                    }
                }
            }

            $memberPercent = $totalUserTasks > 0 ? round(($completedCount * 100) / $totalUserTasks) : 0;  // Calculamos porcentaje de tareas completadas por el usuario
            $members[] = [
                'id' => $m['id_user'],
                'role' => $m['role'],
                'alias' => $alias,
                'percent' => $memberPercent,
                'tasks_completed' => $completedCount,
                'total_tasks' => $totalUserTasks
            ];
        }
        $this->view->setVariable('members', $members);

        // Obtenemos el rol del usuario actual en el proyecto
        $userRole = $this->membershipDAO->getRoleUser($_SESSION["currentuser"], $projectId);
        $this->view->setVariable('userRole', $userRole);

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
        

        // Obtenemos las categorías disponibles para mostrar en el formulario
        $categories = $this->categoryDAO->getAll();
        $this->view->setVariable('categories', $categories);

        // Si es POST y se enviaron los datos
        if (isset($_POST["project_name"]) && isset($_POST["project_description"])) {
            try {
                $project->setCreator($_SESSION["currentuser"]);
                $project->setName($_POST["project_name"]);
                $project->setDescription($_POST["project_description"]);
                $project->checkAttributes();  // Comprobamos atributos

                // Obtenemos categoría seleccionada (si existe)
                $categoryId = isset($_POST['category_id']) && $_POST['category_id'] !== ''
                    ? (int) $_POST['category_id']
                    : null;

                // Creamos el proyecto con categoría
                $projectID = $this->projectDAO->create($project->getCreator(), $project->getName(), $project->getDescription(), $categoryId);

                $this->statsDAO->create($projectID);  // Añadimos estadísticas iniciales
                $this->membershipDAO->create($this->currentUser->getId(), $projectID, 1); // Vinculamos usuario al proyecto como administrador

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