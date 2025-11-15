<?php

require_once(__DIR__."/BaseController.php");

require_once(__DIR__."/../model/dao/ProjectDAO.php");
require_once(__DIR__."/../model/dao/MembershipDAO.php");
require_once(__DIR__."/../model/dao/StatsDAO.php");
require_once(__DIR__."/../model/dao/TaskDAO.php");
require_once(__DIR__."/../model/dao/UserDAO.php");

require_once(__DIR__."/../core/ValidationException.php");

require_once(__DIR__."/../model/entity/User.php");


/**
 * Controlador de que manejará la pagina dashboard para visualizar y añadira/borrará proyectos en base a las acciones que se tomen.
 * 
 *  Authors: Miguel Ángel Seara Losada & Dacid Simón Nóvoa
 */
class ProjectController extends BaseController {
    
    /**
     * Instancia del DAO para proyecto
     * @var ProjectDAO
     */
    private $projectDAO;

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
     * Constructor de ProjectController
     */
    public function __construct() {
        parent::__construct();

        $this->projectDAO = new ProjectDAO();
        $this->membershipDAO = new MembershipDAO();
        $this->statsDAO = new StatsDAO();
        $this->taskDAO = new TaskDAO();
        $this->userDAO = new UserDAO();
    }

    /**
     * Ns si se usara, deberia mostrar la dashboard?? ns
     * @return void
     */
    public function view () {
        // ns si se usará
    }

    /**
     * Envia los elementos necesarios para task.php (el HTML+PHP)
     * @return void
     */
    public function task () {
        // Si no hay sesion iniciada
        if (!isset($_SESSION["currentuser"])) {
            // redirrecionar a otra parte, ns...
        }

        // Si no tiene un ID de un proyecto asociado
        if (!isset($_SESSION["currentproject"])) {
            // redirrecionar al dashboard??
        }

        // ------------ Envio de estadísticas del proyecto asociado ------------------
        $statsToRet = [];
        $stats = new Stats($_SESSION["currentproject"]);

        $dbStats = $this->statsDAO->get($stats->getIdProject());        // Obtenemos estadisticas del proyecto
        $stats->setNumTasksCompleted($dbStats["num_tasks_completed"]);
        $stats->setNumTasksPending($dbStats["num_tasks_pending"]);
        // Las almacenamos en un array
        $statsToRet = [
            "total_tasks" => $stats->totalTasks(),
            "num_tasks_pending" => $stats->getNumTasksPending(),
            "num_tasks_completed" => $stats->getNumTasksCompleted(),
            "percent" => $stats->calculatePercent()
        ];
        $this->view->setVariable("stats", $statsToRet);     // Las guardamos en una variable para su uso

        // ----------------- Envio de Tareas del Proyecto ---------------------------

        $tasks = [];
        $dbTasks = $this->taskDAO->getTasksProject($_SESSION["currentproject"]);        // Obtenemos las tareas del proyecto
        foreach ($dbTasks as $task) {       // Para cada tarea
            $usernameUser = $this->userDAO->getUsername((int) $task["id_user"]);        // Obtenemos el usuario a partir del alias
        
            // Montamos una sublista dentro almacenando la información de cada tarea
            $tasks[] = [    
                "ID" => $task["id"],        // ID para identificar la tarea 
                "name" => $task["name"],
                "username" => $usernameUser,
                "state" => $task["state"]
            ];
        }
        $this->view->setVariable("tasks", $tasks);      // Guardamos las tareas en una variable

        // ---------------------- Envio de usuarios del proyecto

        $usersProject = [];

        $dbUsers = $this->membershipDAO->usersInProject($_SESSION["currentproject"]);       // Obtenemos los usuarios

        foreach ($dbUsers as $user) {       // Para cada usuario
            $usernameUser = $this->userDAO->getUsername($user);     // Obtenemos su ID
            if ($user === $_SESSION["currentuser"]) {       // Si el usuario escogido es el actual, lo marcamos para diferenciar
                $usersProject [] = [
                    'username' => $usernameUser,
                    'currentUser' => "(You)"
                ];
            } else  {       // En otro caso, lo guardamos
                $usersProject [] = ['username' => $usernameUser];
            }
        }
        $this->view->setVariable('usersProject', $usersProject);        // Guardamos la lista en una variable
  
        // RENDERIZAR EL DASHBOARD
    }

    /**
     * Añade un nuevo proyecto al usuario registrado en caso de que sea POST. Si es GET, muestra el formulario para añadir
     * @return void
     */
    public function add () {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            // redirrecionar a otra parte, ns...
        }

        $project = new Project();

        // Si es POST y se enviaron los datos
        if (isset($_POST["project_name"]) && isset($_POST["project_description"])) {
            try {
                $project->setName($_POST["project_name"]);
                $project->setDescription($_POST["project_description"]);
                $project->checkAttributes();    // Comprobamos atributos

                // Creamos el proyecto
                $projectID = $this->projectDAO->create($project->getName(), $project->getDescription());
                $this->statsDAO->create($projectID);    // Añadimos unas estadisticas iniciales
                $this->membershipDAO->create($this->currentUser->getId(), $projectID);  // Para el usuario lo linkamos al proyecto creado

                // REDIRRECIONAR AL NUEVO PROYECTO CREADO

            } catch (ValidationException $ve) {     // Si saltan las validaciones
                $errors = $ve->getErrors();
                $this->view->setVariable("errors", $errors);

                // renderizar el formulario de añadir pero con los errores

            }
        }

        // MOSTRAR FORMULARIO/MODAL... PARA CREAR PROYECTO
    }

    /**
     * Borra un proyecto en caso de que sea una solucitud POST. Si es GET, muestra modal/formulario para eliminar
     * @return void
     */
    public function remove () {
        // Si no está logueado
        if (!isset($_SESSION["currentuser"])) {
            // redirrecionar a otra parte, ns...
        }

        if (!isset($_SESSION["currentproject"])) {
            // redirrecionar al sahboard??
        }

        // Si se presiono el boton de borrar
        if(isset($_POST["delete_project"])) {
            $this->taskDAO->deleteTasksProject($_SESSION["currentproject"]);    //Borramos las tareas asociadas al proyecto
            $this->statsDAO->delete($_SESSION["currentproject"]);       // Borramos las estadisticas del proyecto
            $this->membershipDAO->deleteProject($_SESSION["currentproject"]);   // Borramos las relaciones de usuarios/proyecto
            $this->projectDAO->delete($_SESSION["currentproject"]);     // Borramos el proyecto

            unset($_SESSION["currentproject"]);     // Eliminamos la variable del ID del proyecto (solo la pusimos al entrar en el formulario)
            $this->view->setVariable("delete_project","Project delete succesfully");
            $this->view->redirect("membership", "dashboard");
            
            // redirrecionar al dashboard
        }

        // mostrar formulario para eliminar proyecto
    }

}

?>