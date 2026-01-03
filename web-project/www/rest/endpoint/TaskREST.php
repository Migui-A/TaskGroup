<?php

require_once (__DIR__ . '/../URIDispatcher.php');
require_once (__DIR__ . '/../BaseREST.php');

require_once(__DIR__ . "/../model/dao/TaskDAO.php");
require_once(__DIR__ . "/../model/dao/UserDAO.php");
require_once(__DIR__ . "/../model/dao/MembershipDAO.php");
require_once(__DIR__ . "/../model/dao/StatsDAO.php");
require_once(__DIR__ . "/../model/dao/CommentDAO.php");


require_once(__DIR__ . "/../model/entity/Task.php");
require_once(__DIR__ . "/../core/ValidationException.php");

/**
 * TaskREST.php
 * 
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */
class TaskREST extends BaseREST {

    private $taskDAO;
    private $userDAO;
    private $membershipDAO;
    private $statsDAO;
    private $commentDAO;

    public function __construct() {
        parent::__construct();

        $this->taskDAO = new TaskDAO();
        $this->userDAO = new UserDAO();
        $this->membershipDAO = new MembershipDAO();
        $this->statsDAO = new StatsDAO();
        $this->commentDAO = new CommentDAO();
    }

    public function add ($projectID, $data) {

        $currentProject = $this->authenticateProject();

        if ($currentProject->getId() != $projectID) {
            $this->sendError(403, "You do not have access to this project");
        }

        if (isset($data->task_name) && isset($data->task_user) && isset($data->task_priority)) {

            $task = new Task(null, $projectID);
            $task->setName($data->task_name);
            $task->setId_user($this->userDAO->obtainFromUsername($data->task_user));
            $task->setPriority(intval($data->task_priority));
            try {
                $task->checkAttributes();
                $this->taskDAO->create($task->getId_project(), $task->getId_user(), $task->getName(), $task->getPriority());
                $this->statsDAO->updateAddTaskPending($task->getId_project());
                http_response_code(201);
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Task created successfully']);
            } catch (ValidationException $ve) {
                $this->sendError(400, $ve->getMessage());
            } catch (Exception $e) {
                $this->sendError(500, 'An error occurred while creating the task');
            }
        }

    }


    public function edit ($projectID, $taskID, $data) {
        
        $currentProject = $this->authenticateProject();

        if ($currentProject->getId() != $projectID) {
            $this->sendError(403, "You do not have access to this project");
        }

        if (isset($data->task_name) && isset($data->task_user) && isset($data->task_priority)) {

            if (($taskToUpdate = $this->taskDAO->get($projectID)) !== false) {
                
                $stateBefore = intval($taskToUpdate["state"]);
                $stateAfter = ($data->task_status == 1 ? 1 : 0);

                $task = new Task ($taskID, $projectID, $data->task_user,
                    $data->task_name, $stateAfter, $data->task_priority);
                
                try {
                    $task->checkAttributes();
                    $this->taskDAO->edit($task->getId(), $task->getId_project(), $task->getId_user(),
                        $task->getName(), $task->isState(), $task->getPriority());

                    if ($stateBefore !== $stateAfter) {
                        if ($stateAfter === 1) {
                            $this->statsDAO->updateDeleteTaskPending($task->getId_project());
                            $this->statsDAO->updateAddTaskComplete($task->getId_project());
                        } else {
                            $this->statsDAO->updateDeleteTaskComplete($task->getId_project());
                            $this->statsDAO->updateAddTaskPending($task->getId_project());
                        }
                    }

                    http_response_code(200);
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'message' => 'Task updated successfully']);
                } catch (ValidationException $ve) {
                    $this->sendError(400, $ve->getMessage());
                } catch (Exception $e) {
                    $this->sendError(500, 'An error occurred while updating the task');
                }
            } else {
                $this->sendError(404, "Task not found");
            }
            
        }

    }

    public function delete ($projectID, $taskID) {

        $currentProject = $this->authenticateProject();

        if ($currentProject->getId() != $projectID) {
            $this->sendError(403, "You do not have access to this project");
        }

        if (($taskToDelete = $this->taskDAO->get($projectID)) !== false) {

            try {
                $this->taskDAO->delete($taskID, $projectID);
                $this->commentDAO->deleteCommentsByTask($taskID);

                if (intval($taskToDelete["state"]) === 1) {
                    $this->statsDAO->updateDeleteTaskComplete($projectID);
                } else {
                    $this->statsDAO->updateDeleteTaskPending($projectID);
                }

                http_response_code(200);
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Task deleted successfully']);
            } catch (Exception $e) {
                $this->sendError(500, 'An error occurred while deleting the task');
            }

        } else {
            $this->sendError(404, "Task not found");
        }
    }

    public function toggleState ($projectID, $taskID, $data) {

        $currentProject = $this->authenticateProject();

        if ($currentProject->getId() != $projectID) {
            $this->sendError(403, "You do not have access to this project");
        }

        if (($taskToToggle = $this->taskDAO->get($projectID)) !== false) {

            try {
                $stateBefore = intval($taskToToggle["state"]);
                $newStateInt = intval($data->new_state);

                $this->taskDAO->toggleState($taskID, $newStateInt);

                if ($stateBefore !== $newStateInt) {
                    if ($newStateInt === 1) {
                        $this->statsDAO->updateDeleteTaskPending($projectID);
                        $this->statsDAO->updateAddTaskComplete($projectID);
                    } else {
                        $this->statsDAO->updateDeleteTaskComplete($projectID);
                        $this->statsDAO->updateAddTaskPending($projectID);
                    }
                }

                http_response_code(200);
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Task state toggled successfully']);
            } catch (Exception $e) {
                $this->sendError(500, 'An error occurred while toggling the task state');
            }

        } else {
            $this->sendError(404, "Task not found");
        }
    }
}


$taskREST = new TaskREST();
URIDispatcher::getInstance()
    ->map('POST', '/project/$1/task', array($taskREST, 'add'), true)
    ->map('PUT', '/project/$1/task/$2', array($taskREST, 'edit'), true)
    ->map('PUT', '/project/$1/task/$2/toggle', array($taskREST, 'toggleState'), true)
    ->map('DELETE', '/project/$1/task/$2', array($taskREST, 'delete'));
?>