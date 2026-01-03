<?php

require_once(__DIR__ . "/../BaseREST.php");

require_once(__DIR__ . "/../../core/ValidationException.php");

require_once(__DIR__ . "/../../model/dao/MembershipDAO.php");
require_once(__DIR__ . "/../../model/dao/CategoryDAO.php");
require_once(__DIR__ . "/../../model/dao/UserDAO.php");
require_once(__DIR__ . "/../../model/dao/StatsDAO.php");
require_once(__DIR__ . "/../../model/dao/ProjectDAO.php");




/**
 * MembershipREST.php
 * 
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */


class MembershipREST extends BaseREST {

    private $membershipDAO;
    private $categoryDAO;
    private $userDAO;
    private $statsDAO;
    private $projectDAO;

    public function __construct() {
        parent::__construct();

        $this->membershipDAO = new MembershipDAO();
        $this->categoryDAO = new CategoryDAO();
        $this->userDAO = new UserDAO();
        $this->statsDAO = new StatsDAO();
        $this->projectDAO = new ProjectDAO();
    }


    public function getUserProjects($idUser) {
        
        $currentUser = parent::authenticateUser();
        if ($currentUser->getId() !== $idUser) {
            parent::sendError(403, 'You are not allowed to access this resource');
        }

        // ---------------------- Envio de proyectos asociados al usuario ----------------------------
        
        $projects = [];

        // Utilizamos el método getProjectsByUser que obtiene proyectos asociados a un usuario
        $dbProjects = $this->membershipDAO->getProjectsByIDUser($idUser);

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

        // ------------------------- Envio de cuenta iniciada ----------------------------------

        $username = $this->userDAO->getUsername($idUser);
        $email = $this->userDAO->getEmail($idUser);
        $user = [
            "name"=> $username,
            "email"=> $email
        ];

        // ------------------------- Envio de categorias ----------------------------------

        $categories = $this->categoryDAO->getAll();

        
        header('Content-Type: application/json');
        echo json_encode([
            'projects' => $projects,
            'user' => $user,
            'categories' => $categories
        ]);
    }

    public function addUserInProject($idProject, $newIDUser, $data) {

        $currentProject = parent::authenticateProject();

        if ($currentProject->getId() != $idProject) {
            parent::sendError(403, 'You are not allowed to access this project');
        }
        
        if (isset($data->email) && isset($data->role)) {
            
            if($newIDUser == $this->userDAO->obtainFromEmail($data->email) && 
                !($this->membershipDAO->isUserInProject($idProject, $newIDUser))) {
                
                if (!in_array($data->role, [1,2,3])) {
                    parent::sendError(400, 'Role invalid');
                }
                
                $this->membershipDAO->create($newIDUser, $idProject, $data->role);
                header($_SERVER['SERVER_PROTOCOL'].' 201 Created');
            
            } else {
                parent::sendError(400, 'The user is already in the project or does not exist');
            }
        }
    }

    public function editUserRoleInProject($idProject, $idUserEdit, $data) {

        
        $currentProject = parent::authenticateProject();

        if ($currentProject->getId() != $idProject) {
            parent::sendError(403, 'You are not allowed to access this project');
        }

        $project = $this->projectDAO->get($idProject);
        if ($project['creator'] != $_SESSION['currentuser']) {
           parent::sendError(403, 'You cannot change the role of the project if not are the creator of project');     
        } 
        
        if (isset($data->username) && isset($data->role)) {
            if (($idUserEdit = $this->userDAO->obtainFromUsername($data->username)) !== null &&
             $this->membershipDAO->isUserInProject($idProject, $idUserEdit)) {
                
                if (!in_array($data->role, [0,1,2])) {
                    parent::sendError(400, 'Role invalid');
                }

                // Obtener rol del usuario actual y del usuario a editar
                $currentUserRole = $this->membershipDAO->getRoleUser($_SESSION['currentuser'], $idProject);
                $roleUserChange = $this->membershipDAO->getRoleUser($idUserEdit, $idProject);

                // Validar jerarquía: el usuario actual debe tener poder suficiente (rol <= al usuario a cambiar) 
                // Y no puede asignar un rol superior al suyo
                if ($currentUserRole <= $roleUserChange && $currentUserRole <= $data->role) {
                    $this->membershipDAO->modifyUserRole($idUserEdit, $idProject, $data->role);
                    header($_SERVER['SERVER_PROTOCOL'].' 200 OK');
                } else {
                    parent::sendError(403, 'You don\'t have permission to change this user\'s role');
                }
            
            } else {
                parent::sendError(400, 'The user is not in the project or does not exist');
            }
        }
    }

    public function exitProject($idProject) {

        $currentProject = parent::authenticateProject();

        if ($currentProject->getId() != $idProject) {
            parent::sendError(403, 'You are not allowed to access this project');
        }

        $this->membershipDAO->deleteMembership($_SESSION['currentuser'], $idProject);
        header($_SERVER['SERVER_PROTOCOL'].' 200 OK');
    }

    public function removeUsersFromProject($idProject, $data) {

        $currentProject = parent::authenticateProject();

        if ($currentProject->getId() != $idProject) {
            parent::sendError(403, 'You are not allowed to access this project');
        }

        $project = $this->projectDAO->get($idProject);
        if ($project['creator'] != $_SESSION['currentuser']) {
           parent::sendError(400, 'You cannot remove users from the project if not are the creator of project');     
        } 

        if (isset($data->users_to_delete)) {
            $usersToDelete = array_map('trim', $data->users_to_delete);   // Limpiamos espacios en blanco
            $usersToDelete = array_values(array_unique(array_filter($usersToDelete, fn($v) => $v !== '')));   // Eliminamos duplicados y vacíos
    
            foreach ($usersToDelete as $username) {
                if (($idUserDelete = $this->userDAO->obtainFromUsername($username)) !== null &&
                 $this->membershipDAO->isUserInProject($idProject, $idUserDelete)) {
                    
                    $this->membershipDAO->deleteMembership($idUserDelete, $idProject);
                
                } else {
                    parent::sendError(400, 'The user '.$username.' is not in the project or does not exist');
                }
            }
            header($_SERVER['SERVER_PROTOCOL'].' 200 OK');
        }
    }

}


$membershipREST = new MembershipREST();         // Creamos instancia del endpoint para usuario

// RUTAS DISPONIBLES PERTENECE_A
// Sigue el siguiente formato:
//  (
//      metodo HTTP,
//      ruta que le asociamos, 
//      funcion dentro del endpoint a llamar, 
//      pasarle parametros JSON de la petición HTTP (opcional)
//  )
URIDispatcher::getInstance()
    ->map('GET', '/user/$1/dashboard', array($membershipREST, 'getUserProjects'))
    ->map('POST', '/project/$1/member/$2', array($membershipREST, 'addUserInProject'), true)
    ->map('PUT', '/project/$1/member/$2', array($membershipREST, 'editUserRoleInProject'), true)
    ->map('DELETE', '/project/$1/members', array($membershipREST, 'removeUsersFromProject'), true)
    ->map('DELETE', '/project/$1/exit', array($membershipREST, 'exitProject'));

?>