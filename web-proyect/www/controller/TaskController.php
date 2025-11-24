<?php

require_once(__DIR__."/BaseController.php");

require_once(__DIR__."/../model/dao/TaskDAO.php");
require_once(__DIR__."/../model/dao/UserDAO.php");
require_once(__DIR__."/../model/dao/MembershipDAO.php");
require_once(__DIR__."/../model/dao/StatsDAO.php");

require_once(__DIR__."/../model/entity/Task.php");

require_once(__DIR__."/../core/ValidationException.php");

/**
 * Controlador de tareas cuya función es la inserción, edición o borrado de tareas
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */
class TaskController extends BaseController {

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
     * Constructor del Task Controller
     */
    public function __construct() {
        parent::__construct();
        $this->taskDAO = new TaskDAO();
        $this->userDAO = new UserDAO();
        $this->membershipDAO = new MembershipDAO();
        $this->statsDAO = new StatsDAO();
    }

    /**
     * Añade una nueva tarea al proyecto vinculado si es un envio POST. Si es GET, muestra formulario para añadir tarea
     * @return void
     */
    public function add () {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("Not in session. Add a new task requires login");  
        }

        if (!isset($_SESSION["currentproject"])) {
            throw new Exception("An error ocurred in the project access");        
        }

        // Si es un POST con envio de información
        if (isset($_POST["task-name"]) && isset($_POST["task-user"])) {
            $task = new Task(NULL,$_SESSION["currentproject"]);
            $task->setName($_POST["task-name"]);
            $task->setId_user($this->userDAO->obtainFromUsername($_POST["task-user"]));     // Obtenemos ID del usuario
            if ($this->membershipDAO->isUserInProject($task->getId_project(), $task->getId_user())) {   // Comrpobamos si está el usuario en el proyecto
                try {
                    $task->checkAttributes();       // Comprobamos los atributos
                    $this->taskDAO->create($task->getId_project(), $task->getId_user(), $task->getName());  // Añadimos la tarea
                    $this->statsDAO->updateAddTaskPending($task->getId_project());      // Actualizamos estadísticas

                    // RENDERIZAR TASK
                    $this->view->redirect("project", "task");

                } catch (ValidationException $ve) {
                    $errors = $ve->getErrors();
                    $this->view->setVariable("errors", $errors);
                }
            } else {
                $this->view->setVariable("user_not_this_project", "This user not be in the project");
            }
        }

        // Mostrar formulario para añadir tarea o lo que sea necesario
        $this->view->render("layouts", "task");

    }

    /**
     * Editamos una tarea existente en un proyecto si es POST. Si es GET, mostramos formulario de edición
     * @return void
     */
    public function edit () {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("Not in session. Edit a task requires login");  
        }

        // Si no hay proyecto en sesión
        if (!isset($_SESSION["currentproject"])) {
            throw new Exception("An error ocurred in the project access");        
        }

        // En caso de que no haya una tarea dada o seleccionada
        if (!isset($_POST["id_task"])) {
            throw new Exception("ID task not bringed in session");        
        }


        // Si trae los datos necesarios del POST
        if($_POST["id_task"] && isset($_POST["edit-task-name"]) && isset($_POST["edit-task-user"]) && isset($_POST["edit-task-status"])) {
            try {
                $id_user = $this->userDAO->obtainFromUsername(isset($_POST["edit-task-user"]));     // Obtenemos ID del usuario
                if ($id_user !== null) {    // Comprobamos que no sea nuelo
                    $task = new Task($_POST["id_task"],$_SESSION["currentproject"], $id_user, $_POST["edit-task-name"],$_POST["edit-task-status"] === "resolved" ? true : false);
                    $task->checkAttributes();   // Comprobamos atributos

                    $taskToUpdate = $this->taskDAO->get($task->getId(), $task->getId_project());    // Obtenemos la tarea antes de modificarla
                    $stateBefore = $taskToUpdate["state"] === "0" ? false : true;   // Miramos su estado anterior

                    $this->taskDAO->edit($task->getId(), $task->getId_project(), $task->getId_user(), 
                    $task->getName(), $task->isState());    // Editamos la tarea

                    if ($stateBefore === true && $task->isState() === false) {  // Actualizamos estadísitcas en base al estado anterior y actual
                        $this->statsDAO->updateDeleteTaskComplete($task->getId_project());
                        $this->statsDAO->updateAddTaskPending($task->getId_project());
                    } else if ($stateBefore === false && $task->isState() === true) {
                        $this->statsDAO->updateDeleteTaskPending($task->getId_project());
                        $this->statsDAO->updateAddTaskComplete($task->getId_project());
                    }

                    // RENDERIZAR TASK
                    $this->view->redirect("project", "task");

                }
            } catch (ValidationException $ve) {
                $errors = $ve->getErrors();
                $this->view->setVariable("errors", $errors);                
            }
        }

        // Cargar formulario para editar tarea 
        $this->view->render("layouts", "task");

    }

    /**
     * Borramos una tarea del proyecto asociado si es POST. Si es GET, mostramos ormaulario para eliminar tarea
     * @return void
     */
    public function delete () {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("Not in session. Delete a task requires login");  
        }

        // Si no selecciono o no trae un identificador de proyecto
        if (!isset($_SESSION["currentproject"])) {
            throw new Exception("An error ocurred in the project access");        
        }

        // En caso de que no haya una tarea dada o seleccionada
        if (!isset($_POST["id_task"])) {
            throw new Exception("ID task not bringed in session");        
        }

        // Si trae datos del POST
        if ($_POST["id_task"] && isset($_POST["delete_task"])) {
            $task = $this->taskDAO->get($_POST["id_task"], $_SESSION["currentproject"]); // Obtenemos tarea
            $this->taskDAO->delete($_POST["id_task"]);   // Eliminamos la tarea
            if ($task["state"] == false) {       // Actualizamos las estadisticas 
                $this->statsDAO->updateDeleteTaskPending($_SESSION["currentproject"]);
            } else {
                $this->statsDAO->updateAddTaskComplete($_SESSION["currentproject"]);
            }

            // RENDERIZAR TASK
            $this->view->redirect("project", "task");

        }

    // Mostrar el formulario para borrar 
    $this->view->render("layouts", "task");
    
    }
}

?>