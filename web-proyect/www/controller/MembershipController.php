<?php

require_once(__DIR__."/BaseController.php");

require_once(__DIR__."/../model/dao/MembershipDAO.php");
require_once(__DIR__."/../model/dao/StatsDAO.php");
require_once(__DIR__."/../model/dao/ProjectDAO.php");
require_once(__DIR__."/../model/dao/UserDAO.php");

require_once(__DIR__."/../model/entity/Project.php");
require_once(__DIR__."/../model/entity/Stats.php");

class MembershipController extends BaseController {

    private $membershipDAO;

    private $statsDAO;

    private $projectDAO;

    private $userDAO;

    public function __construct() {
        parent::__construct();

        $this->membershipDAO = new MembershipDAO();
        $this->statsDAO = new StatsDAO();
        $this->projectDAO = new ProjectDAO();
        $this->userDAO = new UserDAO();
    }

    public function dashboard() {
        // Si esta usuario logueado
        if (!isset($_SESSION["currentuser"])) {
            // HACER ALGO EXCEPCION O REDIRIGIR A LOGIN
        } 

        $projects = [];

        $projectsID = $this->membershipDAO->getProjectsByIDUser($_SESSION["currentuser"]);
        if (sizeof($projectsID) > 0) {
            foreach ($projectsID as $projectID) {
                $project = $this->projectDAO->get($projectID);
                $tasks = $this->statsDAO->get($projectID);
                $usersInProject = $this->membershipDAO->usersInProject($projectID);

                $totalTasks = (int) $tasks["num_tasks_completed"] + (int) $tasks["num_tasks_pending"];
                $percent = ((int) $tasks["num_tasks_completed"] * 100)/$totalTasks;
                $projects [] = [
                    'ID' => $projectID,         // NO MOSTRAR EN PHPs
                    'name' => $project["name"],
                    'description' => $project['description'],
                    'numUsers' => sizeof($usersInProject), 
                    'num_tasks_completed' => (int) $tasks["num_tasks_completed"],
                    'totalTasks' => $totalTasks,
                    'percent' => $percent
                ];
            }

        }

        $username = $this->userDAO->getUsername($_SESSION["currentuser"]);
        $email = $this->userDAO->getEmail($_SESSION["currentuser"]);
        $user = [
            "name"=> $username,
            "email"=> $email
        ];

        // CARGAR LO NECESARIO DE LAS VISTAS

        $this->view->setVariable("user", $user);
        $this->view->setVariable("project", $projects);
    }

    public function view () {
        // No se si se usará, seria para ver?? ns 
    }

    public function add () {
        if (!isset($_SESSION["currentuser"])) {
            // redirrecionar a otra parte, ns...
        }

        if (!isset($_SESSION["currentproject"])) {
        
        }

        if (isset($_POST["email"])) {
            $id = $this->userDAO->obtainFromEmail($_POST["email"]);
            if ($id !== null) {
                if (!$this->membershipDAO->isUserInProject($_SESSION["currentproject"], $id)) {
                    $this->membershipDAO->create($id, $_SESSION["currentproject"]);
                    $this->view->setVariable("UsserAdded", "User with email " + $_POST["email"] + " added succesfully");
                } else {
                    $this->view->setVariable("user_already_project", "The user " + $_POST["email"] + " is already in the project");
                }
            } else {
                $this->view->setVariable("user_not_found","The email " + $_POST["email"] + " is not associated with an user");
            }
        }
    }

}
?>