<?php

require_once(__DIR__ . "/BaseController.php");

require_once(__DIR__ . "/../model/dao/TaskDAO.php");
require_once(__DIR__ . "/../model/dao/UserDAO.php");
require_once(__DIR__ . "/../model/dao/MembershipDAO.php");
require_once(__DIR__ . "/../model/dao/StatsDAO.php");

require_once(__DIR__ . "/../model/entity/Task.php");

require_once(__DIR__ . "/../core/ValidationException.php");

/**
 * Controlador de tareas cuya función es la inserción, edición o borrado de tareas
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */
class TaskController extends BaseController
{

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
    public function __construct()
    {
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
    public function add()
    {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("Not in session. Add a new task requires login");
        }

        if (!isset($_SESSION["currentproject"])) {
            throw new Exception("An error ocurred in the project access");
        }

        // Si es un POST con envio de información
        if (isset($_POST["task-name"]) && isset($_POST["task-user"])) {
            $task = new Task(NULL, $_SESSION["currentproject"]);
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
    // TaskController.php: Función edit() (VERSIÓN FINAL Y COMPLETA)

    public function edit()
    {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("Not in session. Edit a task requires login");
        }

        // Si no hay proyecto en sesión
        if (!isset($_SESSION["currentproject"])) {
            throw new Exception("An error ocurred in the project access");
        }

        // En caso de que no haya una tarea dada o seleccionada (ID de tarea)
        if (!isset($_POST["id_task"])) {
            throw new Exception("ID task not bringed in session");
        }

        //throw new Exception($_POST["id_task"] . " - nombre task edit " . $_POST["edit-task-name"] . " - usuario edit" . $_POST["edit-task-user"] . " - estado" . $_POST["edit-task-status"]);

        // Si trae los datos necesarios del POST
        if (isset($_POST["id_task"]) && isset($_POST["edit-task-name"]) && isset($_POST["edit-task-user"]) && isset($_POST["edit-task-status"])) {
            try {

                $id_task = $_POST["id_task"];
                $id_project = $_SESSION["currentproject"];

                // 1. OBTENER ESTADO ANTERIOR (antes de la modificación)
                $taskToUpdate = $this->taskDAO->get($id_task, $id_project);
                // El estado anterior se extrae de la base de datos
                $stateBefore = $taskToUpdate["state"] == "0" ? false : true;

                $id_user = intval($_POST["edit-task-user"]);
                $task_name = $_POST["edit-task-name"];
                // El nuevo estado se extrae del formulario POST
                $stateAfter = $_POST["edit-task-status"] === "resolved" ? true : false;

                if ($id_user > 0) {
                    // 2. CREAR EL OBJETO TASK con los nuevos valores
                    $task = new Task(
                        $id_task,
                        $id_project,
                        $id_user,
                        $task_name,
                        $stateAfter
                    );

                    $task->checkAttributes();

                    // 3. EJECUTAR LA EDICIÓN EN LA BASE DE DATOS
                    $this->taskDAO->edit(
                        $task->getId(),
                        $task->getId_project(),
                        $task->getId_user(),
                        $task->getName(),
                        $task->isState()
                    );

                    // 4. ACTUALIZAR ESTADÍSTICAS SÓLO SI EL ESTADO HA CAMBIADO

                    // 🔑 CORRECCIÓN CLAVE: Solo si el estado booleano anterior es diferente al nuevo, actualizamos.
                    if ($stateBefore !== $stateAfter) {

                        if ($stateBefore === true && $stateAfter === false) {
                            // Transición: Resuelta (true) -> Pendiente (false)
                            $this->statsDAO->updateDeleteTaskComplete($id_project); // Decrementa completadas
                            $this->statsDAO->updateAddTaskPending($id_project);    // Incrementa pendientes
                        } else {
                            // Transición: Pendiente (false) -> Resuelta (true)
                            $this->statsDAO->updateDeleteTaskPending($id_project); // Decrementa pendientes
                            $this->statsDAO->updateAddTaskComplete($id_project);   // Incrementa completadas
                        }
                    }

                    $this->view->redirect("project", "task");

                } else {
                    throw new Exception("Invalid user ID received for task assignment.");
                }
            } catch (ValidationException $ve) {
                $errors = $ve->getErrors();
                $this->view->setVariable("errors", $errors);
                $this->view->render("layouts", "task");
                return;
            } catch (Exception $e) {
                $this->view->setVariable("errors", ["general" => $e->getMessage()]);
                $this->view->render("layouts", "task");
                return;
            }
        }

        $this->view->render("layouts", "task");
    }

    /**
     * Borramos una tarea del proyecto asociado si es POST. Si es GET, mostramos ormaulario para eliminar tarea
     * @return void
     */
    // TaskController.php

    // TaskController.php

    /**
     * Borramos una tarea del proyecto asociado si es POST.
     * @return void
     */
    public function delete()
    {
        // 1. Comprobaciones básicas
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("Not in session. Delete a task requires login");
        }
        if (!isset($_SESSION["currentproject"])) {
            throw new Exception("An error ocurred in the project access");
        }
        if (!isset($_POST["id_task"])) {
            throw new Exception("ID task not bringed in session");
        }

        // Si trae datos del POST y confirmación
        if (isset($_POST["id_task"]) && isset($_POST["delete_task"])) {

            // Obtenemos tarea para conocer su estado ANTES de borrarla
            $task = $this->taskDAO->get($_POST["id_task"], $_SESSION["currentproject"]);
            $this->taskDAO->delete($_POST["id_task"]);  // Eliminamos la tarea

            // 🚨 CORRECCIÓN 3: Uso de intval() y el método correcto para actualizar estadísticas
            if ($task) {
                // Comprobamos si la tarea estaba PENDIENTE (0)
                if (intval($task["state"]) === 0) {
                    $this->statsDAO->updateDeleteTaskPending($_SESSION["currentproject"]); // Decrementa Pendientes
                } else {
                    // Si la tarea estaba RESUELTA (1)
                    $this->statsDAO->updateDeleteTaskComplete($_SESSION["currentproject"]); // Decrementa Completadas (CORREGIDO)
                }
            }

            // RENDERIZAR TASK
            $this->view->redirect("project", "task");

        }

        // Mostrar el formulario para borrar (si no es POST o falta delete_task)
        $this->view->render("layouts", "task");

    }


    // TaskController.php

    /**
     * Alterna el estado de una tarea entre pendiente y resuelta (usado por el checkbox)
     * Realiza el cambio en la base de datos y actualiza las estadísticas del proyecto.
     * @return void
     */
    // TaskController.php

    /**
     * Alterna el estado de una tarea entre pendiente y resuelta (usado por el checkbox)
     * Realiza el cambio en la base de datos y actualiza las estadísticas del proyecto.
     * @return void
     */
    public function toggleState()
    {
        // 1. Comprobaciones básicas de sesión y POST
        if (!isset($_SESSION["currentuser"]) || !isset($_SESSION["currentproject"]) || !isset($_POST["id_task"])) {
            $this->view->redirect("project", "task");
            return;
        }

        $id_task = $_POST["id_task"];
        $id_project = $_SESSION["currentproject"];

        try {
            // 2. Obtener la tarea actual de la BD
            $taskData = $this->taskDAO->get($id_task, $id_project);

            // 🚨 CORRECCIÓN 1: Manejar caso en que la tarea no existe (evita que "pete")
            if (!$taskData) {
                $this->view->redirect("project", "task");
                return;
            }

            // 3. Determinar el estado ANTERIOR y el NUEVO estado

            // 🚨 CORRECCIÓN 2: LECTURA SEGURA DEL TIPO BIT usando intval()
            // Convertimos el valor de la BD (BIT) a un entero para compararlo con 0 o 1.
            $stateBeforeInt = intval($taskData["state"]);
            $stateBefore = $stateBeforeInt === 0 ? false : true;

            $stateAfter = !$stateBefore; // El nuevo estado (booleano)

            // 🚨 ESCRITURA SEGURA: Convertir el booleano a 1 o 0 para la columna BIT/TINYINT
            $stateToDB = $stateAfter ? 1 : 0;

            // 4. Actualizar el estado en la base de datos
            $this->taskDAO->edit(
                $id_task,
                $id_project,
                $taskData["id_user"],
                $taskData["name"],
                $stateToDB            // Usamos el entero 1 o 0
            );

            // 5. Actualizar estadísticas (Lógica de transición net-zero)
            if ($stateBefore === false && $stateAfter === true) {
                // Transición: Pendiente (0) -> Resuelta (1)
                $this->statsDAO->updateDeleteTaskPending($id_project); // Decrementa pendientes
                $this->statsDAO->updateAddTaskComplete($id_project);   // Incrementa completadas
            } else { // $stateBefore === true && $stateAfter === false
                // Transición: Resuelta (1) -> Pendiente (0)
                $this->statsDAO->updateDeleteTaskComplete($id_project); // Decrementa completadas
                $this->statsDAO->updateAddTaskPending($id_project);    // Incrementa pendientes
            }

            // 6. Redirigir para recargar la página
            $this->view->redirect("project", "task");

        } catch (Exception $e) {
            // Manejamos el error sin que la aplicación "pete" y redirigimos a la vista principal
            error_log("TaskController::toggleState error: " . $e->getMessage());
            $this->view->setVariable("errors", ["general" => "Error al cambiar el estado de la tarea."]);
            $this->view->render("layouts", "task");
        }
    }
}



?>