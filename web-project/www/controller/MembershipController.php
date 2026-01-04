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
    
    // Limpiar proyecto actual al entrar al dashboard
    if (isset($_SESSION['currentproject'])) {
      unset($_SESSION['currentproject']);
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
          'creator' => $project['creator'],   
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

    // Si es un envio POST con el email y el rol del usuario a insertar
    if (isset($_POST["email"]) && isset($_POST["role"])) {
      $errors = [];
      $id = $this->userDAO->obtainFromEmail($_POST["email"]);   // Obtenemos el ID a partir del email
      if ($id !== null) {   // Si ese id existe
        if (!$this->membershipDAO->isUserInProject($_SESSION["currentproject"], $id)) { // Si usuario no esta ya en el proyecto
          // Convertir el rol a número entero (1=Admin, 2=Creator, 3=Viewer)
          $role = (int)$_POST["role"];
          
          if ($role >= 1 && $role <= 3) {  // Si el rol es válido (1, 2 o 3)
            $this->membershipDAO->create($id, $_SESSION["currentproject"], $role);   // Añadimos relación
          
            if ($this->isAjax()) {
              $this->jsonResponse(true, i18n('user_added_successfully'));
              return;
            }
            
            $this->view->setFlash(i18n('user_added_successfully'));   // Mostramos mensaje de que se añadio
          
            // redirrecionamos a task
            $this->view->redirect("project", "task");
          } else {
            // Rol inválido
            $errorMsg = "Rol inválido";
            if ($this->isAjax()) {
              $this->jsonResponse(false, $errorMsg);
              return;
            }
            $errors["role_invalid"] = $errorMsg;
            $this->view->setVariable("errors", $errors, true);
          }
        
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

  /**
   * Actualiza el rol de un usuario en el proyecto actual
   * @throws Exception Excepción que se lanza si no hay usuario en sesión o no hay proyecto actual
   * @return void
   */
  public function editRoleUser () {
    if (!isset($_SESSION["currentuser"])) {
      throw new Exception("No user in session... please login to acces to TaskGroup");
    }

    if (!isset($_SESSION["currentproject"])) {
      throw new Exception("An error ocurred in the project access");
    }

    // Validar que solo el creador del proyecto puede editar roles
    $project = $this->projectDAO->get($_SESSION["currentproject"]);
    if (!$project || (int)$project['creator'] !== (int)$_SESSION["currentuser"]) {
      if ($this->isAjax()) {
        $this->jsonResponse(false, "Only project creator can edit user roles");
        return;
      }
      $this->view->setFlash("Only project creator can edit user roles");
      $this->view->redirect("project", "task");
      return;
    }

    if (isset($_POST['username_user']) && isset($_POST['rol_user'])) {  // Si vienen los datos por POST
          
      // Obtenemos el ID del usuario a modificar y comprobamos que pertenece al proyecto
      if (($idUser = $this->userDAO->obtainFromUsername($_POST['username_user'])) !== null && 
          ($this->membershipDAO->isUserInProject($_SESSION["currentproject"], $idUser))) {
              
            // Obtenemos el usuario actual y su rol
            $currentUser = $this->membershipDAO->get($_SESSION["currentuser"], $_SESSION["currentproject"]);
            // Obtenemos el rol del usuario a modificar
            $roleUserChange = $this->membershipDAO->getRoleUser($idUser, $_SESSION["currentproject"]);

            // Convertir el rol a número (1=admin, 2=creator, 3=lector)
            $newRole = $_POST['rol_user'] == 'admin' ? 1 : ($_POST['rol_user'] == 'creator' ? 2 : ($_POST['rol_user'] == 'lector' ? 3: -1));
            
            // El usuario actual debe tener poder suficiente (rol <= al usuario a cambiar) Y no puede asignar un rol superior al suyo
            if ($newRole != -1 && $currentUser['role'] <= $roleUserChange && $currentUser['role'] <= $newRole) {
                
                // Actualizamos el rol del usuario en el proyecto
                $this->membershipDAO->modifyUserRole($idUser, $_SESSION["currentproject"], $newRole);
                
                $successMsg = "User role updated successfully.";
                if ($this->isAjax()) {
                  $this->jsonResponse(true, $successMsg);
                  return;
                }
                $this->view->setFlash($successMsg);
                // redirrecionamos a task
                $this->view->redirect("project", "task");
            } else {
              $errorMsg = "You don't have permission to change this user's role.";
              if ($this->isAjax()) {
                $this->jsonResponse(false, $errorMsg);
                return;
              }
              $errors['not_authorized'] = $errorMsg;
              $this->view->setVariable("errors", $errors, true);
            }

      } else {
        $errorMsg = "User not found to edit role";
        if ($this->isAjax()) {
          $this->jsonResponse(false, $errorMsg);
          return;
        }
        $errors['user_not_found'] = $errorMsg;
        $this->view->setVariable("errors", $errors, true);
      }
    }

    if ($this->isAjax()) {
      $this->jsonResponse(false, "No username or role provided");
      return;
    }

    // Renderizamos task
    $this->view->render("layouts", "task");
      
  }

  /**
   * Permite abandonar un proyecto al que estas unido
   * @return void
   */
  public function exitProject() {
    if (!isset($_SESSION["currentuser"])) {
      throw new Exception("No user in session... please login to acces to TaskGroup");
    }

    if (!isset($_SESSION["currentproject"])) {
      throw new Exception("An error ocurred in the project access");
    }

    if ($this->membershipDAO->isUserInProject($_SESSION["currentproject"], $_SESSION["currentuser"])) {   // Si el usuario esta en el proyecto y quiere salir

      $this->membershipDAO->deleteMembership($_SESSION["currentuser"], $_SESSION["currentproject"]); // Sale del proyecto
 
      $this->view->setFlash(i18n('You left the project successfully.'));
      // Redirigimos al dashboard
      $this->view->redirect("membership", "dashboard");
    }

    $this->view->render("layouts", "task");
  }

  /**
   * Borra una serie de usuario del proyecto (UNICAMENTE para el CREADOR)
   * @return void
   */
  public function deleteUsersFromProject() {
    if (!isset($_SESSION["currentuser"])) {
      throw new Exception("No user in session... please login to acces to TaskGroup");
    }

    if (!isset($_SESSION["currentproject"])) {
      throw new Exception("An error ocurred in the project access");
    }

    // Validar que solo el creador del proyecto puede eliminar usuarios
    $project = $this->projectDAO->get($_SESSION["currentproject"]);
    if (!$project || (int)$project['creator'] !== (int)$_SESSION["currentuser"]) {
      if ($this->isAjax()) {
        $this->jsonResponse(false, "Only project creator can remove users");
        return;
      }
      $this->view->setFlash("Only project creator can remove users");
      $this->view->redirect("project", "task");
      return;
    }

    if (isset($_POST['users_to_delete'])) {  // Si vienen los datos por POST
      $usersToDelete = $_POST['users_to_delete'] ?? [];

      $usersToDelete = array_map('trim', $usersToDelete);   // Limpiamos espacios en blanco
      $usersToDelete = array_values(array_unique(array_filter($usersToDelete, fn($v) => $v !== '')));   // Eliminamos duplicados y vacíos
    
      if (count($usersToDelete) > 0) {
        $hasError = false;
        
        foreach ($usersToDelete as $userToDelete) {
          // Obtenemos el ID del usuario a eliminar y comprobamos que pertenece al proyecto
          if (($idUser = $this->userDAO->obtainFromUsername($userToDelete)) !== null && 
              ($this->membershipDAO->isUserInProject($_SESSION["currentproject"], $idUser))) {
                  
            $this->membershipDAO->deleteMembership($idUser, $_SESSION["currentproject"]); // Eliminamos al usuario del proyecto

          } else {
            $hasError = true;
            if ($this->isAjax()) {
              $this->jsonResponse(false, "User not found to delete from project: " . htmlspecialchars($userToDelete));
              return;
            }
          }
        }

        if (!$hasError) {
          $successMsg = i18n('user_removed_successfully');
          if ($this->isAjax()) {
            $this->jsonResponse(true, $successMsg);
            return;
          }
          $this->view->setFlash($successMsg);
          $this->view->redirect("project", "task");
        }
      }
    }

    if ($this->isAjax()) {
      $this->jsonResponse(false, "No users selected to delete");
      return;
    }

    $this->view->render("layouts", "task");
  }
}
?>