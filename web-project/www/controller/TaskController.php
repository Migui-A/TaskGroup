<?php

require_once(__DIR__ . "/BaseController.php");

require_once(__DIR__ . "/../model/dao/TaskDAO.php");
require_once(__DIR__ . "/../model/dao/UserDAO.php");
require_once(__DIR__ . "/../model/dao/MembershipDAO.php");
require_once(__DIR__ . "/../model/dao/StatsDAO.php");
require_once(__DIR__ . "/../model/dao/CommentDAO.php");


require_once(__DIR__ . "/../model/entity/Task.php");
require_once(__DIR__ . "/../core/ValidationException.php");
require_once(__DIR__ . "/../core/I18n.php");

class TaskController extends BaseController
{
    private $taskDAO;
    private $userDAO;
    private $membershipDAO;
    private $statsDAO;
    private $commentDAO;

    public function __construct()
    {
        parent::__construct();
        $this->taskDAO = new TaskDAO();
        $this->userDAO = new UserDAO();
        $this->membershipDAO = new MembershipDAO();
        $this->statsDAO = new StatsDAO();
        $this->commentDAO = new CommentDAO();
    }

    /**
     * Añadir nueva tarea
     */
    public function add()
    {
        header('Content-Type: application/json');

        if (!isset($_SESSION["currentuser"])) {
            echo json_encode(['success' => false, 'message' => 'Not in session. Add a new task requires login']);
            return;
        }

        if (!isset($_SESSION["currentproject"])) {
            echo json_encode(['success' => false, 'message' => 'An error ocurred in the project access']);
            return;
        }

        if (!isset($_POST["task-name"]) || !isset($_POST["task-user"])) {
            echo json_encode(['success' => false, 'message' => 'No se recibieron los datos del formulario']);
            return;
        }

        $task = new Task(NULL, $_SESSION["currentproject"]);
        $task->setName($_POST["task-name"]);
        $task->setId_user($this->userDAO->obtainFromUsername($_POST["task-user"]));

        // Obtener prioridad si viene del formulario, default = 2 (media)
        $priority = isset($_POST["task-priority"]) ? intval($_POST["task-priority"]) : 2;
        $task->setPriority($priority);

        if (!$this->membershipDAO->isUserInProject($task->getId_project(), $task->getId_user())) {
            echo json_encode(['success' => false, 'message' => i18n('user_not_in_project')]);
            return;
        }

        try {
            $task->checkAttributes();
            $this->taskDAO->create($task->getId_project(), $task->getId_user(), $task->getName(), $task->getPriority());
            $this->statsDAO->updateAddTaskPending($task->getId_project());

            echo json_encode(['success' => true, 'message' => i18n('task_created_successfully')]);

        } catch (ValidationException $ve) {
            $errors = $ve->getErrors();
            echo json_encode(['success' => false, 'message' => implode(", ", array_values($errors))]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Editar tarea existente
     */
    public function edit()
    {
        header('Content-Type: application/json');

        if (!isset($_SESSION["currentuser"]) || !isset($_SESSION["currentproject"])) {
            echo json_encode(['success' => false, 'message' => 'Not in session or project not selected']);
            return;
        }

        if (!isset($_POST["id_task"]) || !isset($_POST["edit-task-name"]) || !isset($_POST["edit-task-user"]) || !isset($_POST["edit-task-status"])) {
            echo json_encode(['success' => false, 'message' => 'No se recibieron todos los datos del formulario']);
            return;
        }

        try {
            $taskToUpdate = $this->taskDAO->get($_POST["id_task"], $_SESSION["currentproject"]);
            if (!$taskToUpdate) {
                echo json_encode(['success' => false, 'message' => 'Tarea no encontrada']);
                return;
            }

            $stateBefore = intval($taskToUpdate["state"]);
            $stateAfter = ($_POST["edit-task-status"] == 1 ? 1 : 0);

            $task = new Task(
                $_POST["id_task"],
                $_SESSION["currentproject"],
                intval($_POST["edit-task-user"]),
                $_POST["edit-task-name"],
                $stateAfter
            );

            // prioridad
            $priority = isset($_POST["edit-task-priority"]) ? intval($_POST["edit-task-priority"]) : intval($taskToUpdate["priority"]);
            $task->setPriority($priority);

            $task->checkAttributes();
            $this->taskDAO->edit(
                $task->getId(),
                $task->getId_project(),
                $task->getId_user(),
                $task->getName(),
                $task->isState() ? 1 : 0,
                $task->getPriority()
            );

            if ($stateBefore !== $stateAfter) {
                if ($stateAfter === 1) {
                    $this->statsDAO->updateDeleteTaskPending($task->getId_project());
                    $this->statsDAO->updateAddTaskComplete($task->getId_project());
                } else {
                    $this->statsDAO->updateDeleteTaskComplete($task->getId_project());
                    $this->statsDAO->updateAddTaskPending($task->getId_project());
                }
            }

            echo json_encode(['success' => true, 'message' => i18n('task_updated_successfully')]);

        } catch (ValidationException $ve) {
            $errors = $ve->getErrors();
            echo json_encode(['success' => false, 'message' => implode(", ", array_values($errors))]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Eliminar tarea
     */
    public function delete()
    {
        if (!isset($_SESSION["currentuser"]) || !isset($_SESSION["currentproject"])) {
            throw new Exception("Not in session or project not selected");
        }

        if (!isset($_POST["id_task"]) || !isset($_POST["delete_task"])) {
            return $this->view->redirect("project", "task");
        }

        $id_project = $_SESSION["currentproject"];
        $id_task = $_POST["id_task"];

        $task = $this->taskDAO->get($id_task, $id_project);
        if (!$task) return $this->view->redirect("project", "task");

        $this->taskDAO->delete($id_task);

        $this->commentDAO->deleteCommentsByTask($id_task);

        if (intval($task["state"]) === 0) {
            $this->statsDAO->updateDeleteTaskPending($id_project);
        } else {
            $this->statsDAO->updateDeleteTaskComplete($id_project);
        }

        return $this->view->redirect("project", "task");
    }

    /**
     * Alternar estado de tarea
     */
    public function toggleState()
    {
        header('Content-Type: application/json');

        if (!isset($_SESSION["currentuser"]) || !isset($_SESSION["currentproject"])) {
            echo json_encode(['success' => false, 'message' => 'Not in session or project not selected']);
            return;
        }

        $taskId = $_POST['id_task'] ?? null;
        $newState = $_POST['state'] ?? null;
        $id_project = $_SESSION["currentproject"];

        if (empty($taskId) || !in_array($newState, ['0', '1'])) {
            echo json_encode(['success' => false, 'message' => 'Parámetros de entrada inválidos']);
            return;
        }

        try {
            $taskBefore = $this->taskDAO->get($taskId, $id_project);
            if (!$taskBefore) {
                echo json_encode(['success' => false, 'message' => 'Tarea no encontrada']);
                return;
            }

            $stateBefore = intval($taskBefore["state"]);
            $newStateInt = intval($newState);

            $this->taskDAO->toggleState($taskId, $newStateInt);

            if ($stateBefore !== $newStateInt) {
                if ($newStateInt === 1) {
                    $this->statsDAO->updateDeleteTaskPending($id_project);
                    $this->statsDAO->updateAddTaskComplete($id_project);
                } else {
                    $this->statsDAO->updateDeleteTaskComplete($id_project);
                    $this->statsDAO->updateAddTaskPending($id_project);
                }
            }

            echo json_encode(['success' => true, 'message' => 'Estado actualizado correctamente']);

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error de BBDD: ' . $e->getMessage()]);
        }
    }
}
?>
