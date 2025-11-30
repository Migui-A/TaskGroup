<?php

require_once(__DIR__ . "/BaseController.php");

require_once(__DIR__ . "/../model/dao/TaskDAO.php");
require_once(__DIR__ . "/../model/dao/UserDAO.php");
require_once(__DIR__ . "/../model/dao/MembershipDAO.php");
require_once(__DIR__ . "/../model/dao/StatsDAO.php");

require_once(__DIR__ . "/../model/entity/Task.php");

require_once(__DIR__ . "/../core/ValidationException.php");
require_once(__DIR__ . "/../core/I18n.php");

/**
 * TaskController.php
 * 
 * Controlador de tareas cuya función es la inserción, edición o borrado de tareas
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */
class TaskController extends BaseController{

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
    public function __construct(){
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
    public function add(){
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            if ($this->isAjax()) {
                $this->jsonResponse(false, "Not in session. Add a new task requires login");
            }
            throw new Exception("Not in session. Add a new task requires login");
        }

        // Si no hay proyecto en sesión
        if (!isset($_SESSION["currentproject"])) {
            if ($this->isAjax()) {
                $this->jsonResponse(false, "An error ocurred in the project access");
            }
            throw new Exception("An error ocurred in the project access");
        }

        // Si es un POST con envio de información
        if (isset($_POST["task-name"]) && isset($_POST["task-user"])) {
            $task = new Task(NULL, $_SESSION["currentproject"]);
            $task->setName($_POST["task-name"]);
            $task->setId_user($this->userDAO->obtainFromUsername($_POST["task-user"]));     // Obtenemos ID del usuario
            if ($this->membershipDAO->isUserInProject($task->getId_project(), $task->getId_user())) {   // Comrpobamos si está el usuario en el proyecto
                try {
                    $task->checkAttributes();          // Comprobamos los atributos
                    $this->taskDAO->create($task->getId_project(), $task->getId_user(), $task->getName());  // Añadimos la tarea
                    $this->statsDAO->updateAddTaskPending($task->getId_project());        // Actualizamos estadísticas

                    if ($this->isAjax()) {
                        $this->jsonResponse(true, i18n('task_created_successfully'));
                    }

                    // redirrecionamos a task
                    $this->view->redirect("project", "task");

                } catch (ValidationException $ve) {     // Si hay errores de validación
                    $errors = $ve->getErrors();
                    $errorMsg = implode(", ", array_values($errors));
                    if ($this->isAjax()) {
                        $this->jsonResponse(false, $errorMsg);
                    }
                    $this->view->setVariable("errors", $errors, true);
                }
            } else {            // Si el usuario no está en el proyecto
                $errorMsg = i18n('user_not_in_project');
                if ($this->isAjax()) {
                    $this->jsonResponse(false, $errorMsg);
                }
                $this->view->setVariable("user_not_this_project", $errorMsg, true);
            }
        }

        // Mostrar formulario para añadir tarea
        if ($this->isAjax()) {
            $this->jsonResponse(false, "No se recibieron los datos del formulario");
        }
        $this->view->redirect("project", "task");

    }

    /**
     * Editamos una tarea existente en un proyecto si es POST. Si es GET, mostramos formulario de edición
     * @return void
     */
    public function edit() {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            if ($this->isAjax()) {
                $this->jsonResponse(false, "Not in session. Edit a task requires login");
            }
            throw new Exception("Not in session. Edit a task requires login");
        }

        // Si no hay proyecto en sesión
        if (!isset($_SESSION["currentproject"])) {
            if ($this->isAjax()) {
                $this->jsonResponse(false, "An error ocurred in the project access");
            }
            throw new Exception("An error ocurred in the project access");
        }

        // En caso de que no haya una tarea dada o seleccionada (ID de tarea)
        if (!isset($_POST["id_task"])) {
            if ($this->isAjax()) {
                $this->jsonResponse(false, "ID task not provided");
            }
            throw new Exception("ID task not bringed in session");
        }

        // Si trae los datos necesarios del POST
        if (isset($_POST["id_task"]) && isset($_POST["edit-task-name"]) && isset($_POST["edit-task-user"]) && isset($_POST["edit-task-status"])) {
            
            try {
                $taskToUpdate = $this->taskDAO->get($_POST["id_task"], $_SESSION["currentproject"]);    // Obtenemos la tarea a actualizar
                
                $stateBefore = intval($taskToUpdate["state"]) === 1 ? true : false; // obtenemos el estado anterior de la tarea

                $stateAfter = $_POST["edit-task-status"] == 1; // convertimos a bool es nuevo estado

                $task = new Task($_POST["id_task"], $_SESSION["currentproject"], 
                intval($_POST["edit-task-user"]), $_POST["edit-task-name"], $stateAfter);

                $task->checkAttributes();   // Comprobamos atributos

                $this->taskDAO->edit( $task->getId(), $task->getId_project(), $task->getId_user(),
                        $task->getName(), $task->isState() ? 1 : 0);        // Editamos la tarea

                    // Actualiamos estadisticas en el caso de que haya cambiado de estado
                    if ($stateBefore !== $stateAfter) {

                        if ($stateBefore === true && $stateAfter === false) {
                            // Transición: Resuelta (true) -> Pendiente (false)
                            $this->statsDAO->updateDeleteTaskComplete($task->getId_project()); // Decrementa completadas
                            $this->statsDAO->updateAddTaskPending($task->getId_project());    // Incrementa pendientes
                        } else {
                            // Transición: Pendiente (false) -> Resuelta (true)
                            $this->statsDAO->updateDeleteTaskPending($task->getId_project()); // Decrementa pendientes
                            $this->statsDAO->updateAddTaskComplete($task->getId_project());   // Incrementa completadas
                        }
                    }

                    if ($this->isAjax()) {
                        $this->jsonResponse(true, i18n('task_updated_successfully'));
                    }

                    // redirrecionamos a task
                    $this->view->redirect("project", "task");

            } catch (ValidationException $ve) {     // Si hay errores de validación
                $errors = $ve->getErrors();
                $errorMsg = implode(", ", array_values($errors));
                if ($this->isAjax()) {
                    $this->jsonResponse(false, $errorMsg);
                }
                $this->view->setVariable("errors", $errors, true);
            } catch (Exception $e) {
                if ($this->isAjax()) {
                    $this->jsonResponse(false, "Error: " . $e->getMessage());
                }
                $this->view->setVariable("errors", $e->getMessage(), true);
                throw new Exception($e->getMessage());
            }
        }

        // Mostramos formulario para editar tarea
        if ($this->isAjax()) {
            $this->jsonResponse(false, "No se recibieron todos los datos del formulario");
        }
        $this->view->redirect("project", "task");
    }

    /**
     * Borramos una tarea del proyecto asociado si es POST.
     * @return void
     */
    public function delete() {
        // 1. Comprobaciones básicas
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("Not in session. Delete a task requires login");
        }

        // Si no hay proyecto en sesión
        if (!isset($_SESSION["currentproject"])) {
            throw new Exception("An error ocurred in the project access");
        }

        // En caso de que no haya una tarea dada o seleccionada
        if (!isset($_POST["id_task"])) {
            throw new Exception("ID task not bringed in session");
        }

        // Si trae datos del POST y confirmación
        if (isset($_POST["id_task"]) && isset($_POST["delete_task"])) {
            $id_project = $_SESSION["currentproject"];
            $id_task = $_POST["id_task"];

            // Obtenemos tarea para conocer su estado ANTES de borrarla
            $task = $this->taskDAO->get($id_task, $id_project);
            $this->taskDAO->delete($id_task);  // Eliminamos la tarea

            // Actualizamos estadísticas
            if (intval($task["state"]) === 0) {
                $this->statsDAO->updateDeleteTaskPending($id_project); // Decrementa Pendientes
            } else {
                $this->statsDAO->updateDeleteTaskComplete($id_project); // Decrementa Completadas
            }
            
            // redirrecionamos a task
            $this->view->redirect("project", "task");

        }

        // Mostrar el formulario para borrar para el GET
        $this->view->render("layouts", "task");

    }

    /**
     * Alterna el estado de una tarea entre pendiente (0) y resuelta (1) (usado por el checkbox).
     * * @return void
     */
    public function toggleState(){
        // Establece la cabecera para devolver JSON
        header('Content-Type: application/json');

        // Verificar que el usuario esté logueado
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("Not in session. Delete a task requires login");
        }

        // Verificar que haya un proyecto en sesión
        if (!isset($_SESSION["currentproject"])) {
            throw new Exception("An error ocurred in the project access");
        }

        $taskId = $_POST['id_task'] ?? null;
        $newState = $_POST['state'] ?? null;
        $id_project = $_SESSION["currentproject"];

        // Verificaciones básicas y de sesión de proyecto
        if (empty($taskId) || !in_array($newState, ['0', '1'])) {
            echo json_encode(['success' => false, 'error' => 'Parámetros de entrada inválidos.']);
            return;
        }

        try {
            // Obtener estado anterior para actualizar estadísticas
            $taskBefore = $this->taskDAO->get($taskId, $id_project);
            
            if (!$taskBefore) {
                echo json_encode(['success' => false, 'error' => 'Tarea no encontrada.']);
                return;
            }
            
            $stateBefore = intval($taskBefore["state"]); // 0 o 1
            $newStateInt = intval($newState); // 0 o 1

            // Ejecutar la actualización en la base de datos
            $this->taskDAO->toggleState($taskId, $newStateInt);

            // Actualizar estadísticas solo si el estado ha cambiado
            if ($stateBefore !== $newStateInt) {
                if ($newStateInt === 1) {
                    // Transición: Pendiente (0) -> Resuelta (1)
                    $this->statsDAO->updateDeleteTaskPending($id_project); // Decrementa pendientes
                    $this->statsDAO->updateAddTaskComplete($id_project);   // Incrementa completadas
                } else {
                    // Transición: Resuelta (1) -> Pendiente (0)
                    $this->statsDAO->updateDeleteTaskComplete($id_project); // Decrementa completadas
                    $this->statsDAO->updateAddTaskPending($id_project);    // Incrementa pendientes
                }
            }

            // Devuelve JSON de éxito
            echo json_encode(['success' => true]);

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error de BBDD al actualizar: ' . $e->getMessage()]);
        }
    }
}
?>