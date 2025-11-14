<?php

require_once(__DIR__."/BaseController.php");

require_once(__DIR__."/../model/dao/TaskDAO.php");
require_once(__DIR__."/../model/dao/UserDAO.php");
require_once(__DIR__."/../model/dao/MembershipDAO.php");
require_once(__DIR__."/../model/dao/StatsDAO.php");

require_once(__DIR__."/../model/entity/Task.php");

require_once(__DIR__."/../core/ValidationException.php");


class TaskController extends BaseController {

    private $taskDAO;

    private $userDAO;

    private $membershipDAO;

    private $statsDAO;

    public function __construct() {
        parent::__construct();
        $this->taskDAO = new TaskDAO();
        $this->userDAO = new UserDAO();
        $this->membershipDAO = new MembershipDAO();
        $this->statsDAO = new StatsDAO();
    }

    public function add () {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            // redirrecionar a otra parte, ns...
        }

        if (!isset($_SESSION["currentproject"])) {
        
        }

        $task = new Task(NULL,$_SESSION["currentproject"]);
        if (isset($_POST["task-name"]) && isset($_POST["task-user"])) {
            $task->setName($_POST["task-name"]);
            $task->setId_user($this->userDAO->obtainFromUsername($_POST["task-user"]));
            if ($this->membershipDAO->isUserInProject($task->getId_project(), $task->getId_user())) {
                try {
                    $task->checkAttributes();
                    $this->taskDAO->createTask($task->getId_project(), $task->getId_user(), $task->getName());
                    $this->statsDAO->updateAddTaskPending($task->getId_project());
                } catch (ValidationException $ve) {
                    $errors = $ve->getErrors();
                    $this->view->setVariable("errors", $errors);
                }
            } else {
                $this->view->setVariable("user_not_this_project", "This user not be in the project");
            }
        }
    }

    public function edit () {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            // redirrecionar a otra parte, ns...
        }

        if (!isset($_SESSION["currentproject"])) {
        
        }

        if($_SESSION["id_task"] && isset($_POST["edit-task-name"]) && isset($_POST["edit-task-user"]) && isset($_POST["edit-task-status"])) {
            try {
                $id_user = $this->userDAO->obtainFromUsername(isset($_POST["edit-task-user"]));
                if ($id_user !== null) {
                    $task = new Task($_SESSION["id_task"],$_SESSION["currentproject"], $id_user, $_POST["edit-task-name"],$_POST["edit-task-status"]);
                    $task->checkAttributes();

                    $taskToUpdate = $this->taskDAO->getTask($task->getId(), $task->getId_project());
                    $stateBefore = $taskToUpdate["state"] === "0" ? false : true;

                    $this->taskDAO->editTask($task->getId(), $task->getId_project(), $task->getId_user(), 
                    $task->getName(), $task->isState());

                    if ($stateBefore === true && $task->isState() === false) {
                        $this->statsDAO->updateDeleteTaskComplete($task->getId_project());
                        $this->statsDAO->updateAddTaskPending($task->getId_project());
                    } else if ($stateBefore === false && $task->isState() === true) {
                        $this->statsDAO->updateDeleteTaskPending($task->getId_project());
                        $this->statsDAO->updateAddTaskComplete($task->getId_project());
                    }
                }
            } catch (ValidationException $ve) {
                $errors = $ve->getErrors();
                $this->view->setVariable("errors", $errors);
            }
            unset($_SESSION["id_task"]);
        }


    }

    public function delete () {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            // redirrecionar a otra parte, ns...
        }

        if (!isset($_SESSION["currentproject"])) {
        
        }

        if ($_SESSION["id_task"] && isset($_POST["delete_task"])) {
            $task = $this->taskDAO->getTask($_SESSION["id_task"], $_SESSION["currentproject"]);
            $this->taskDAO->deleteTask($_SESSION["id_task"]);
            if ($task["state"] === "0") {
                $this->statsDAO->updateDeleteTaskPending($_SESSION["currentproject"]);
            } else {
                $this->statsDAO->updateAddTaskComplete($_SESSION["currentproject"]);
            }
            unset($_SESSION["id_task"]);
        }

        
    }
}

?>