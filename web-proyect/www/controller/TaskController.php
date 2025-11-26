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
 * * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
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
                    $task->checkAttributes();          // Comprobamos los atributos
                    $this->taskDAO->create($task->getId_project(), $task->getId_user(), $task->getName());  // Añadimos la tarea
                    $this->statsDAO->updateAddTaskPending($task->getId_project());        // Actualizamos estadísticas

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

        // Si trae los datos necesarios del POST
        if (isset($_POST["id_task"]) && isset($_POST["edit-task-name"]) && isset($_POST["edit-task-user"]) && isset($_POST["edit-task-status"])) {
            try {

                $id_task = $_POST["id_task"];
                $id_project = $_SESSION["currentproject"];

                // 1. OBTENER ESTADO ANTERIOR (antes de la modificación)
                $taskToUpdate = $this->taskDAO->get($id_task, $id_project);
                // El estado anterior se extrae de la base de datos (se asume que es un int/string '0' o '1')
                $stateBefore = intval($taskToUpdate["state"]) === 1; // true si estaba resuelta

                $id_user = intval($_POST["edit-task-user"]);
                $task_name = $_POST["edit-task-name"];
                // El nuevo estado se extrae del formulario POST
                $stateAfter = $_POST["edit-task-status"] == 1 ? true: false; // true si se resuelve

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
            $id_project = $_SESSION["currentproject"];
            $id_task = $_POST["id_task"];

            // Obtenemos tarea para conocer su estado ANTES de borrarla
            $task = $this->taskDAO->get($id_task, $id_project);
            $this->taskDAO->delete($id_task);  // Eliminamos la tarea

            // Actualizamos estadísticas
            if ($task) {
                // Comprobamos si la tarea estaba PENDIENTE (0)
                if (intval($task["state"]) === 0) {
                    $this->statsDAO->updateDeleteTaskPending($id_project); // Decrementa Pendientes
                } else {
                    // Si la tarea estaba RESUELTA (1)
                    $this->statsDAO->updateDeleteTaskComplete($id_project); // Decrementa Completadas
                }
            }

            // RENDERIZAR TASK
            $this->view->redirect("project", "task");

        }

        // Mostrar el formulario para borrar (si no es POST o falta delete_task)
        $this->view->render("layouts", "task");

    }

    /**
     * Alterna el estado de una tarea entre pendiente (0) y resuelta (1) (usado por el checkbox).
     * Devuelve una respuesta JSON al cliente (AJAX).
     * * @return void
     */
    public function toggleState()
    {
        // 1. Establece la cabecera para devolver JSON
        header('Content-Type: application/json');

        // Verificar que el usuario esté logueado
        if (!isset($_SESSION["currentuser"])) {
            echo json_encode(['success' => false, 'error' => 'Usuario no autenticado.']);
            return;
        }

        if (!isset($_SESSION["currentproject"])) {
            echo json_encode(['success' => false, 'error' => 'Proyecto no en sesión.']);
            return;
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

            // 2. Ejecutar la actualización en la base de datos
            $this->taskDAO->toggleState($taskId, $newStateInt);

            // 3. Actualizar estadísticas solo si el estado ha cambiado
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

            // 4. Devuelve JSON de éxito
            echo json_encode(['success' => true]);

        } catch (Exception $e) {
            // Devuelve el error real para debugging
            error_log("Error en toggleState: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Error de BBDD al actualizar: ' . $e->getMessage()]);
        }
    }
}

// Nota: Debes asegurarte de que tu TaskDAO tenga la función toggleState($id, $state) o que la función edit sea adecuada.
// Si no tienes toggleState, usa el método edit.

?>