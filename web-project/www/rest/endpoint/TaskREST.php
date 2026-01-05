<?php

require_once (__DIR__ . '/../URIDispatcher.php');
require_once (__DIR__ . '/../BaseREST.php');

require_once(__DIR__ . "/../../model/dao/TaskDAO.php");
require_once(__DIR__ . "/../../model/dao/UserDAO.php");
require_once(__DIR__ . "/../../model/dao/MembershipDAO.php");
require_once(__DIR__ . "/../../model/dao/StatsDAO.php");
require_once(__DIR__ . "/../../model/dao/CommentDAO.php");


require_once(__DIR__ . "/../../model/entity/Task.php");
require_once(__DIR__ . "/../../core/ValidationException.php");

/**
 * TaskREST.php
 * 
 * Representa el endpoint REST para la gestión de tareas dentro de un proyecto (~=TaskController.php)
 * 
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */
class TaskREST extends BaseREST {

    /**
     * DAO para task
     * @var TaskDAO
     */
    private $taskDAO;

    /**
     * DAO para user
     * @var UserDAO
     */
    private $userDAO;

    /**
     * DAO para membership
     * @var MembershipDAO
     */
    private $membershipDAO;

    /**
     * DAO para stats
     * @var StatsDAO
     */
    private $statsDAO;

    /**
     * DAO para comments
     * @var CommentDAO
     */
    private $commentDAO;

    /**
     * Constructor del endpoint para Task
     */
    public function __construct() {
        parent::__construct();

        $this->taskDAO = new TaskDAO();
        $this->userDAO = new UserDAO();
        $this->membershipDAO = new MembershipDAO();
        $this->statsDAO = new StatsDAO();
        $this->commentDAO = new CommentDAO();
    }

    /**
     * Crea una nueva tarea para el proyecto
     * @param mixed $projectID Identificador del proyecto asociado
     * @param mixed $data Cuerpo donde se envian los parametros de la nueva tarea
     * @return void
     */
    public function add ($projectID, $data) {

        $currentProject = $this->authenticateProject($projectID);   // Autentificamos el proyecto

        if ($currentProject->getId() != $projectID) {       // Si el proyecto no es el mismo lanzamos error
            $this->sendError(403, "You do not have access to this project");
        }

        // Comprobamos que se han enviado todos los parámetros necesarios
        if (isset($data->task_name) && isset($data->task_user) && isset($data->task_priority)) {

            // Creamos la nueva tarea
            $task = new Task(null, $projectID);
            $task->setName($data->task_name);
            $task->setId_user($this->userDAO->obtainFromUsername($data->task_user));
            $task->setPriority(intval($data->task_priority));
            
            try {
                $task->checkAttributes();   // Comprobamos los atributos

                // Si todo es correcto, creamos la tarea y actualizamos estadisticas
                $newTaskID = $this->taskDAO->create($task->getId_project(), $task->getId_user(), $task->getName(), $task->getPriority());
                $this->statsDAO->updateAddTaskPending($task->getId_project());

                parent::sendResponse(201, [
                    'task' => [
                        'id' => $newTaskID,
                        'name' => $task->getName(),
                        'state' => 0,
                        'priority' => $task->getPriority(),
                        'assigned_alias' => $data->task_user,
                        'id_user' => $task->getId_user(),
                        'comments' => []
                    ]
                ]);

            } catch (ValidationException $ve) {    // Si hay error de validación, lo enviamos
                $errors =  $ve->getErrors();
                $message = is_array($errors) ? implode('\n', $errors) : $errors;    // Convertimos el array en un string
                $this->sendError(400, $message);  

            } catch (Exception $e) {    // Si hay otro tipo de error, enviamos error 500
                $this->sendError(500, 'An error occurred while creating the task');
            }
        }

    }


    /**
     * Edita una tarea existente
     * @param mixed $projectID Identificador del proyecto asociado
     * @param mixed $taskID Identificador de la tarea a editar
     * @param mixed $data Cuerpo donde se envian los parametros de la tarea a editar
     * @return void
     */
    public function edit ($projectID, $taskID, $data) {
        
        $currentProject = $this->authenticateProject($projectID);       // Autentificamos el proyecto

        if ($currentProject->getId() != $projectID) {       // Si el proyecto no es el mismo lanzamos error
            $this->sendError(403, "You do not have access to this project");
        }

        // Comprobamos que se han enviado todos los parámetros necesarios
        if (isset($data->task_name) && isset($data->task_user) && isset($data->task_status) && isset($data->task_priority)) {

            if (($taskToUpdate = $this->taskDAO->get($taskID)) !== false) {  // Comprobamos que la tarea a editar existe
                
                // Guardamos los estados de edición para actualizar estadísticas si es necesario
                $stateBefore = intval($taskToUpdate["state"]);      
                $stateAfter = ($data->task_status == 1 ? 1 : 0);

                $task = new Task ($taskID, $projectID, $data->task_user,
                    $data->task_name, $stateAfter, $data->task_priority);
                
                try {
                    $task->checkAttributes();   // Comprobamos los atributos
                    
                    $this->taskDAO->edit($task->getId(), $task->getId_project(), $task->getId_user(),
                        $task->getName(), $task->isState(), $task->getPriority());

                    if ($stateBefore !== $stateAfter) { // Si el estado ha cambiado, actualizamos las estadísticas
                        if ($stateAfter === 1) {
                            $this->statsDAO->updateDeleteTaskPending($task->getId_project());
                            $this->statsDAO->updateAddTaskComplete($task->getId_project());
                        } else {
                            $this->statsDAO->updateDeleteTaskComplete($task->getId_project());
                            $this->statsDAO->updateAddTaskPending($task->getId_project());
                        }
                    }

                    // Si todo salio bien, devolvemos la tarea actualizada
                    $taskComments = $this->commentDAO->getCommentsByTask($taskID);
                    $comments = [];
                    foreach ($taskComments as $tc) {
                        $usernameUserComment = $this->userDAO->getUsername((int) $tc['id_user']);
                        $comments[] = [
                            'id' => (int) $tc['id'],
                            'id_task' => $taskID,
                            'user_alias' => $usernameUserComment,
                            'content' => $tc['content'],
                            'created_at' => $tc['created_at'],
                        ];
                    }

                    parent::sendResponse(200, [
                        'task' => [
                            'id' => $task->getId(),
                            'name' => $task->getName(),
                            'state' => $task->isState(),
                            'priority' => $task->getPriority(),
                            'assigned_alias' => $this->userDAO->getUsername($task->getId_user()),
                            'id_user' => $task->getId_user(),
                            'comments' => $comments
                        ]
                    ]);

                } catch (ValidationException $ve) {     // Si hay error de validación, lo enviamos
                    $errors =  $ve->getErrors();
                    $message = is_array($errors) ? implode('\n', $errors) : $errors;    // Convertimos el array en un string
                    $this->sendError(400, $message);
                } catch (Exception $e) {        // Si hay otro tipo de error, enviamos error 500
                    $this->sendError(500, 'Error: ' . $e->getMessage());
                }
            } else {    // Si la tarea no existe, enviamos error 404 Not Found
                $this->sendError(404, "Task not found");
            }
            
        }

    }

    /**
     * Borra una tarea de un proyecto
     * @param mixed $projectID Identificador del proyecto asociado
     * @param mixed $taskID Identificador de la tarea a borrar
     * @return void
     */
    public function delete ($projectID, $taskID) {

        $currentProject = $this->authenticateProject($projectID);   // Autentificamos el proyecto

        if ($currentProject->getId() != $projectID) {    // Si el proyecto no es el mismo lanzamos error
            $this->sendError(403, "You do not have access to this project");
        }

        if (($taskToDelete = $this->taskDAO->get($taskID)) !== false) {      // Comprobamos que la tarea a borrar existe

            try {
                // Borramos la tarea y los comentarios asociados
                $this->taskDAO->delete($taskID);
                $this->commentDAO->deleteCommentsByTask($taskID);

                // Actualizamos las estadísticas del proyecto
                if (intval($taskToDelete["state"]) === 1) {
                    $this->statsDAO->updateDeleteTaskComplete($projectID);
                } else {
                    $this->statsDAO->updateDeleteTaskPending($projectID);
                }

                parent::sendResponse(200, ['task_id' => $taskID], 'Task deleted successfully');

            } catch (Exception $e) {    // Si hay otro tipo de error, enviamos error 500
                $this->sendError(500, 'An error occurred while deleting the task');
            }

        } else {    // Si la tarea no existe, enviamos error 404 Not Found
            $this->sendError(404, "Task not found");
        }
    }

    /**
     * Cambia el estado de la tarea
     * @param mixed $projectID Identificador del proyecto asociado
     * @param mixed $taskID Identificador de la tarea a editar
     * @param mixed $data Cuerpo donde se envia el nuevo estado de la tarea
     * @return void
     */
    public function toggleState ($projectID, $taskID, $data) {

        $currentProject = $this->authenticateProject($projectID);   // Autentificamos el proyecto

        if ($currentProject->getId() != $projectID) {   // Si el proyecto no es el mismo lanzamos error
            $this->sendError(403, "You do not have access to this project");
        }

        // Comprobamos si la tarea existe
        if (($taskToToggle = $this->taskDAO->get($taskID)) !== false) {

            try {
                // Guardamos los estados antes y despues
                $stateBefore = intval($taskToToggle["state"]);
                $newStateInt = intval($data->new_state);

                // Actualizamos el estado de la tarea
                $this->taskDAO->toggleState($taskID, $newStateInt);

                if ($stateBefore !== $newStateInt) {    // Actualizamos estadisticsas si el estado ha cambiado
                    if ($newStateInt === 1) {
                        $this->statsDAO->updateDeleteTaskPending($projectID);
                        $this->statsDAO->updateAddTaskComplete($projectID);
                    } else {
                        $this->statsDAO->updateDeleteTaskComplete($projectID);
                        $this->statsDAO->updateAddTaskPending($projectID);
                    }
                }

                parent::sendResponse(200, [
                    'task' => [
                        'id' => $taskID,
                        'state' => $newStateInt
                    ]
                ]);
            
            } catch (Exception $e) {    // Si hay otro tipo de error, enviamos error 500
                $this->sendError(500, 'An error occurred while toggling the task state');
            }

        } else {    // Si la tarea no existe, enviamos error 404 Not Found
            $this->sendError(404, "Task not found");
        }
    }
}


$taskREST = new TaskREST();
URIDispatcher::getInstance()        // Creamos instancia del endpoint para usuario

// RUTAS DISPONIBLES task
// Sigue el siguiente formato:
//  (
//      metodo HTTP,
//      ruta que le asociamos, 
//      funcion dentro del endpoint a llamar, 
//      pasarle parametros JSON de la petición HTTP (opcional)
//  )
    ->map('POST', '/project/$1/task', array($taskREST, 'add'), true)
    ->map('PUT', '/project/$1/task/$2', array($taskREST, 'edit'), true)
    ->map('PUT', '/project/$1/task/$2/toggle', array($taskREST, 'toggleState'), true)
    ->map('DELETE', '/project/$1/task/$2', array($taskREST, 'delete'));
?>