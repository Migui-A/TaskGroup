<?php

require_once(__DIR__."/BaseController.php");

require_once(__DIR__."/../model/dao/ProjectDAO.php");
require_once(__DIR__."/../model/dao/MembershipDAO.php");
require_once(__DIR__."/../model/dao/StatsDAO.php");
require_once(__DIR__."/../model/dao/TaskDAO.php");
require_once(__DIR__."/../model/dao/UserDAO.php");

require_once(__DIR__."/../core/ValidationException.php");

require_once(__DIR__."/../model/entity/User.php");

class ProjectController extends BaseController {
    
    private $projectDAO;

    private $membershipDAO;

    private $statsDAO;

    private $taskDAO;

    private $userDAO;
    
    public function __construct() {
        parent::__construct();

        $this->projectDAO = new ProjectDAO();
        $this->membershipDAO = new MembershipDAO();
        $this->statsDAO = new StatsDAO();
        $this->taskDAO = new TaskDAO();
        $this->userDAO = new UserDAO();
    }

    public function view () {

    }

    public function task () {
        if (!isset($_SESSION["currentuser"])) {
            // redirrecionar a otra parte, ns...
        }

        // Si no tiene un ID de un proyecto asociado
        if (!isset($_SESSION["currentproject"])) {
        
        }

        $statsToRet = [];
        $stats = new Stats($_SESSION["currentproject"]);

        $dbStats = $this->statsDAO->get($stats->getIdProject());
        $stats->setNumTasksCompleted($dbStats["num_tasks_completed"]);
        $stats->setNumTasksPending($dbStats["num_tasks_pending"]);
        $statsToRet = [
            "total_tasks" => $stats->totalTasks(),
            "num_tasks_pending" => $stats->getNumTasksPending(),
            "num_tasks_completed" => $stats->getNumTasksCompleted(),
            "percent" => $stats->calculatePercent()
        ];
        $this->view->setVariable("stats", $statsToRet);

        $tasks = [];
        $dbTasks = $this->taskDAO->getTasksProject($_SESSION["currentproject"]);
        foreach ($dbTasks as $task) {
            $usernameUser = $this->userDAO->getUsername((int) $task["id_user"]);
            $tasks[] = [
                "ID" => $task["id"],        // ID para identificar la tarea 
                "name" => $task["name"],
                "username" => $usernameUser,
                "state" => $task["state"]
            ];
        }
        $this->view->setVariable("tasks", $tasks);

        $usersProject = [];


        $dbUsers = $this->membershipDAO->usersInProject($_SESSION["currentproject"]);

        foreach ($dbUsers as $user) {
            $usernameUser = $this->userDAO->getUsername($user);
            if ($user === $_SESSION["currentuser"]) {
                $usersProject [] = [
                    'username' => $usernameUser,
                    'currentUser' => "(You)"
                ];
            } else  {
                $usersProject [] = ['username' => $usernameUser];
            }
        }
        $this->view->setVariable('usersProject', $usersProject);
  
    }

    public function add () {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            // redirrecionar a otra parte, ns...
        }

        $project = new Project();

        if (isset($_POST["project_name"]) && isset($_POST["project_description"])) {
            try {
                $project->setName($_POST["project_name"]);
                $project->setDescription($_POST["project_description"]);
                $project->checkAttributes();

                $projectID = $this->projectDAO->create($project->getName(), $project->getDescription());
                $this->statsDAO->createStats($projectID);
                $this->membershipDAO->create($this->currentUser->getId(), $projectID);

            } catch (ValidationException $ve) {
                $errors = $ve->getErrors();
                $this->view->setVariable("errors", $errors);
            }
        }
    }

    public function remove () {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            // redirrecionar a otra parte, ns...
        }

        if (!isset($_SESSION["currentproject"])) {
        
        }

        if(isset($_POST["delete_project"])) {
            $this->taskDAO->deleteTasksProject($_SESSION["currentproject"]);
            $this->statsDAO->deleteStats($_SESSION["currentproject"]);
            $this->membershipDAO->deleteProyect($_SESSION["currentproject"]);
            $this->projectDAO->delete($_SESSION["currentproject"]);

            unset($_SESSION["currentproject"]);
            $this->view->setVariable("delete_project","Project delete succesfully");
            $this->view->redirect("membership", "dashboard");
        }

    }

}

?>