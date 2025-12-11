<?php

require_once(__DIR__."/BaseController.php");

require_once(__DIR__."/../model/dao/MembershipDAO.php");
require_once(__DIR__."/../model/dao/StatsDAO.php");
require_once(__DIR__."/../model/dao/ProjectDAO.php");
require_once(__DIR__."/../model/dao/UserDAO.php");
// ¡IMPORTANTE! Asegúrate de requerir también CategoryDAO si es necesario en otras funciones, aunque para dashboard ya no lo sea directamente
require_once __DIR__ . '/../model/dao/CategoryDAO.php'; 


require_once(__DIR__."/../core/I18n.php");

require_once(__DIR__."/../model/entity/Project.php");
require_once(__DIR__."/../model/entity/Stats.php");

/**
* MembershipController.php
* * Controlador de memberships, cuya función será la el envio de datos necesarios al dashboard, junto añadir usuarios a un proyecto
* a través de su correo
* * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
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
  * Instancia del DAO para categorías
  * @var CategoryDAO
  */
    private $categoryDAO;


  /**
  * Constructor de Membership Controller
  */
  public function __construct() {
    parent::__construct();

    $this->membershipDAO = new MembershipDAO();
    $this->statsDAO = new StatsDAO();
    $this->projectDAO = new ProjectDAO();
    $this->userDAO = new UserDAO();
        $this->categoryDAO = new CategoryDAO(); // Inicializar DAO de Categoría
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
        
    $userId = $_SESSION["currentuser"];

    // ---------------------- Envio de proyectos asociados al usuario ----------------------------

    $projects = [];

    // Utilizamos el nuevo método getProjectsByUser que obtiene proyectos Y el nombre de la categoría (category_name).
    $dbProjects = $this->membershipDAO->getProjectsByIDUser($userId);

    if (sizeof($dbProjects) > 0) {   //En caso de que la cuenta cuente con proyectos vinculados
      foreach ($dbProjects as $projectID) {    // Para cada proyecto
        $project = $this->projectDAO->get($projectID);      // Obtenemos el proyecto completo
        $tasks = $this->statsDAO->get($projectID); // Obtenemos sus estadisticas
        $usersInProject = $this->membershipDAO->usersInProject($projectID);   // Y los miembros del proyecto

        $totalTasks = (int) $tasks["num_tasks_completed"] + (int) $tasks["num_tasks_pending"];   // Obtenemos el total de tareas
        $percent = 0;
        if ($totalTasks != 0) {
          $percent = round(((int) $tasks["num_tasks_completed"] * 100)/$totalTasks);     // Calculamos porcentaje de tareas completadas
        }

        $category = $this->categoryDAO->get($project['category_id']);

        // Creamos una sublista con los datos del proyecto
        $projects [] = [
          'ID' => $projectID,     
          'name' => $project["name"],
          'description' => $project['description'],
          'category_name' => $category['name'], 
          'numUsers' => sizeof($usersInProject), 
          'num_tasks_completed' => (int) $tasks["num_tasks_completed"],
          'totalTasks' => $totalTasks,
          'percent' => $percent
        ];
      }

    }

    // Enviamos la lista de proyectos
    $this->view->setVariable("projects", $projects);

    // ------------------------- Envio de cuenta iniciada ----------------------------------

    $username = $this->userDAO->getUsername($userId);
    $email = $this->userDAO->getEmail($userId);
    $user = [
      "name"=> $username,
      "email"=> $email
    ];

    $this->view->setVariable("user", $user);    // Enviamos información usuario
        
        // Cargar categorías para el modal de añadir proyecto
        $categories = $this->categoryDAO->getAll();
        $this->view->setVariable('categories', $categories);


    // Renderizamos el dashboard 
    $this->view->render("layouts", "dashboard");

  }
    
    // ... El resto de las funciones (add, etc.) quedan igual que el archivo original.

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
      $id = $this->userDAO->obtainFromEmail($_POST["email"]);   // Obtenemos el ID a partir del email
      if ($id !== null) {   // Si ese id existe
        if (!$this->membershipDAO->isUserInProject($_SESSION["currentproject"], $id)) { // Si usuario no esta ya en el proyecto
          $this->membershipDAO->create($id, $_SESSION["currentproject"]);   // Añadimos relación
          
          if ($this->isAjax()) {
            $this->jsonResponse(true, i18n('user_added_successfully'));
          }
          
          $this->view->setFlash(i18n('user_added_successfully'));   // Mostramos mensaje de que se añadio
        
          // redirrecionamos a task
          $this->view->redirect("project", "task");
        
        } else {    // Si ya está dentro del proyecto
          $errorMsg = i18n('user_already_in_project');
          if ($this->isAjax()) {
            $this->jsonResponse(false, $errorMsg);
          }
          $errors["user_already_project"] = $errorMsg;
          $this->view->setVariable("errors", $errors, true);
        }
      } else {    // Si no se encontró al usuario con el email
        $errorMsg = i18n('user_email_not_found');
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