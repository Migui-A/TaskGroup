<?php

require_once(__DIR__."/BaseController.php");

require_once(__DIR__."/../model/dao/MembershipDAO.php");
require_once(__DIR__."/../model/dao/StatsDAO.php");
require_once(__DIR__."/../model/dao/ProjectDAO.php");
require_once(__DIR__."/../model/dao/UserDAO.php");

require_once(__DIR__."/../model/entity/Project.php");
require_once(__DIR__."/../model/entity/Stats.php");

/**
 * Controlador de memberships, cuya función será la el envio de datos necesarios al dashboard, junto añadir usuarios a un proyecto
 * a través de su correo
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */
class MembershipController extends BaseController {

    /**
     * Instancia del DAO para la relacion membership
     * @var MembershipDAO
     */
    private $membershipDAO;

    /**
     * Instancia del DAO para las estadísticas
     * @var StatsDAO
     */
    private $statsDAO;

    /**
     * Instancia del DAO para proyecto
     * @var ProjectDAO
     */
    private $projectDAO;

    /**
     * Instancia del DAO para usuarios
     * @var UserDAO
     */
    private $userDAO;

    /**
     * Constructor de Membership Controller
     */
    public function __construct() {
        parent::__construct();

        $this->membershipDAO = new MembershipDAO();
        $this->statsDAO = new StatsDAO();
        $this->projectDAO = new ProjectDAO();
        $this->userDAO = new UserDAO();
    }


    /**
     * Envia los datos necesarios para dashboard
     * @return void
     */
    public function dashboard() {
        // Si esta usuario logueado
        if (!isset($_SESSION["currentuser"])) {
            throw new Exception("Not in session. Please login to access to TaskGroup");  
        } 

        // ---------------------- Envio de proyectos asociados al usuario ----------------------------

        $projects = [];

        // Obtenemos los IDs de los proyectos asociados al usuario
        $projectsID = $this->membershipDAO->getProjectsByIDUser($_SESSION["currentuser"]); 

        if (sizeof($projectsID) > 0) {      //En caso de que la cuenta cuente con proyectos vinculados
            foreach ($projectsID as $projectID) {       // Para cada proyecto
                $project = $this->projectDAO->get($projectID);      // Obtenemos el proyecto completo
                $tasks = $this->statsDAO->get($projectID);  // Junto sus estadisticas
                $usersInProject = $this->membershipDAO->usersInProject($projectID);     // Y los miembros del proyecto

                $totalTasks = (int) $tasks["num_tasks_completed"] + (int) $tasks["num_tasks_pending"];      // Obtenemos el total de tareas
                $percent = 0;
                if ($totalTasks != 0) {
                    $percent = ((int) $tasks["num_tasks_completed"] * 100)/$totalTasks;         // Calculamos porcentaje de tareas completadas
                }

                // Creamos una sublista con los datos del proyecto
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

        // Enviamos en la variable `projects` (dashboard espera esta variable)
        $this->view->setVariable("projects", $projects);

        // ------------------------- Envio de cuenta iniciada ----------------------------------

        $username = $this->userDAO->getUsername($_SESSION["currentuser"]);
        $email = $this->userDAO->getEmail($_SESSION["currentuser"]);
        $user = [
            "name"=> $username,
            "email"=> $email
        ];

        $this->view->setVariable("user", $user);        // Enviamos información usuario

        // Renderizamos el dashboard usando la vista de layouts
        $this->view->render("layouts", "dashboard");

    }

    /**
     * Añade un usuario al proyecto si es un POST. Si es GET, muestra el formulario/modal para añadir miembros
     * @return void
     */
    public function add () {
        // Si no inicio sesion
        if (!isset($_SESSION["currentuser"])) {
            if ($this->isAjax()) {
                $this->jsonResponse(false, "Not in session. Add a new project requires login");
            }
            throw new Exception("Not in session. Add a new project requires login");
        }

        // Si no viene el ID del proyecto
        if (!isset($_SESSION["currentproject"])) {
            if ($this->isAjax()) {
                $this->jsonResponse(false, "An error ocurred accesing a project");
            }
            throw new Exception("An error ocurred accesing an a proyect.");
        }

        // Si es un envio POST con el email
        if (isset($_POST["email"])) {
            $errors = [];
            $id = $this->userDAO->obtainFromEmail($_POST["email"]);     // Obtenemos el ID a partir del email
            if ($id !== null) {     // Si ese id existe
                if (!$this->membershipDAO->isUserInProject($_SESSION["currentproject"], $id)) { // Si usuario no esta ya en el proyecto
                    $this->membershipDAO->create($id, $_SESSION["currentproject"]);     // Añadimos relación
                    
                    if ($this->isAjax()) {
                        $this->jsonResponse(true, "User with email ". $_POST["email"] . " added successfully");
                    }
                    
                    $this->view->setFlash("User with email ". $_POST["email"] . " added succesfully");     // Mostramos mensaje de que se añadio
                
                    // REDIRRECIONAR A TASK
                    $this->view->redirect("project", "task");
                
                } else {        // Si ya está dentro del proyecto
                    $errorMsg = "The user " . $_POST["email"] . " is already in the project";
                    if ($this->isAjax()) {
                        $this->jsonResponse(false, $errorMsg);
                    }
                    $errors["user_already_project"] = $errorMsg;
                    $this->view->setVariable("errors", $errors, true);
                }
            } else {        // Si no se encontró al usuario con el email
                $errorMsg = "The email " . $_POST["email"] . " is not associated with an user";
                if ($this->isAjax()) {
                    $this->jsonResponse(false, $errorMsg);
                }
                $errors["user_not_found"] = $errorMsg;
                $this->view->setVariable("errors",$errors, true);
            }
        }

        // Mostrar formulario para añadir usuario
        if ($this->isAjax()) {
            $this->jsonResponse(false, "No se recibió el email del usuario");
        }
        $this->view->redirect("project", "task");

    }

}
?>