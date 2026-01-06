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
 * Endpoint REST para gestionar las operaciones relacionadas con la pertenencia de usuarios a proyectos.
 * (~= MembershipController.php)
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */


class MembershipREST extends BaseREST {

    /**
     * DAO para la relación PERTENECE_A
     * @var MembershipDAO
     */
    private $membershipDAO;

    /**
     * DAO de categorías
     * @var CategoryDAO
     */
    private $categoryDAO;

    /**
     * DAO de usuarios
     * @var UserDAO
     */
    private $userDAO;

    /**
     * DAO de estadísticas
     * @var StatsDAO
     */
    private $statsDAO;

    /**
     * DAO de proyectos
     * @var ProjectDAO
     */
    private $projectDAO;

    /**
     * Contructor del endpoint para Membership
     */
    public function __construct() {
        parent::__construct();

        $this->membershipDAO = new MembershipDAO();
        $this->categoryDAO = new CategoryDAO();
        $this->userDAO = new UserDAO();
        $this->statsDAO = new StatsDAO();
        $this->projectDAO = new ProjectDAO();
    }


    /**
     * Obtiene la lista de proyectos de un usaurio para cargar en el dashboard
     * @param mixed $idUser Identificador del usuario
     * @return void
     */
    public function dashboard($idUser) {
        
        $currentUser = parent::authenticateUser();
        if ($currentUser->getId() != $idUser) {  // Use loose comparison for string/int match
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
            "id" => $idUser,
            "username" => $username,
            "email" => $email
        ];

        // ------------------------- Envio de categorias ----------------------------------

        $categories = $this->categoryDAO->getAll();

        parent::sendResponse(200, [
            'projects' => $projects,
            'user' => $user,
            'categories' => $categories
        ]);
    }

    /**
     * Añade un nuevo usuario existente al proyecto
     * @param mixed $idProject Identificador del proyecto asociado que no este dentro del proyecto
     * @param mixed $data Cuerpo que lleva los datos a añadir
     * @return void
     */
    public function addUserInProject($idProject, $data) {

        $currentProject = parent::authenticateProject($idProject);      // Autentificamos el proyecto

        if ($currentProject->getId() != $idProject) {       // Si el proyecto no es el mismo lanzamos error
            parent::sendError(403, 'You are not allowed to access this project');
        }
        
        // Si se han enviado los datos necesarios
        if (isset($data->email) && isset($data->role)) {
            
            // Obtenemos el ID del usuario desde el email
            $userId = $this->userDAO->obtainFromEmail($data->email);
            
            // Verificamos que el usuario existe y no está ya en el proyecto
            if ($userId !== null && !($this->membershipDAO->isUserInProject($idProject, $userId))) {
                
                if (!in_array($data->role, [1,2,3])) {  // Validamos que el rol pasado es correcto
                    parent::sendError(400, 'Role invalid');
                }
                
                $this->membershipDAO->create($userId, $idProject, $data->role);
                
                $userAdded = $this->userDAO->get($userId);
                parent::sendResponse(201, [
                    'member' => [
                        'id' => $userId,
                        'username' => $userAdded['username'],
                        'email' => $data->email,
                        'role' => $data->role
                    ]
                ]);
            
            } else {    // Si el usuario ya está en el proyecto o no existe
                parent::sendError(400, 'The user is already in the project or does not exist');
            }
        }
    }

    /**
     * Edita un rol de un usuario si es el creador
     * @param mixed $idProject Identificador del proyecto asociado
     * @param mixed $idUserEdit Identificador del usuario al que se le va a cambiar el rol
     * @param mixed $data Cuerpo que lleva los datos a modificar
     * @return void
     */
    public function editUserRoleInProject($idProject, $usernameUser, $data) {

        $currentProject = parent::authenticateProject($idProject);      // Autentificamos el proyecto

        if ($currentProject->getId() != $idProject) {   // Si el proyecto no es el mismo lanzamos error
            parent::sendError(403, 'You are not allowed to access this project');
        }

        $project = $this->projectDAO->get($idProject);
        if ($project['creator'] != $_SESSION['currentuser']) {      // Solo el creador puede cambiar roles
           parent::sendError(403, 'You cannot change the role of the project if not are the creator of project');     
        } 
        
        // Comprobamos que se han enviado los datos necesarios
        if (isset($data->role)) {

            // Obtenemos el ID del usuario desde el email
            $userId = $this->userDAO->obtainFromUsername($usernameUser);

            // Comprobamos que el usuario a editar existe y no pertenece al proyecto
            if ($userId !== null &&
             ($this->membershipDAO->isUserInProject($idProject, $userId))) {
                
                // Validamos que el rol pasado es correcto
                if (!in_array($data->role, [1,2,3])) {
                    parent::sendError(400, 'Role invalid');
                }

                // Obtener rol del usuario actual y del usuario a editar
                $currentUserRole = $this->membershipDAO->getRoleUser($_SESSION['currentuser'], $idProject);
                $roleUserChange = $this->membershipDAO->getRoleUser($userId, $idProject);

                // Validar jerarquía: el usuario actual debe tener poder suficiente (rol <= al usuario a cambiar) 
                // Y no puede asignar un rol superior al suyo
                if ($currentUserRole <= $roleUserChange && $currentUserRole <= $data->role) {

                    $this->membershipDAO->modifyUserRole($userId, $idProject, $data->role);
                    
                    parent::sendResponse(200, [
                        'member' => [
                            'id' => $userId,
                            'username' => $usernameUser,
                            'role' => $data->role
                        ]
                    ]);
                } else {    // En caso contrario, error de permisos
                    parent::sendError(403, 'You don\'t have permission to change this user\'s role');
                }
            
            } else {        // Si el usuario no existe o pertenece al proyecto
                parent::sendError(400, 'The user is in the project or does not exist');
            }
        }
    }

    /**
     * Sale del proyecto
     * @param mixed $idProject Identificador del proyecto asociado
     * @return void
     */
    public function exitProject($idProject) {

        $currentProject = parent::authenticateProject($idProject);   // Autentificamos el proyecto

        if ($currentProject->getId() != $idProject) {    // Si el proyecto no es el mismo lanzamos error
            parent::sendError(403, 'You are not allowed to access this project');
        }

        // Abandonamos el proyecto
        $this->membershipDAO->deleteMembership($_SESSION['currentuser'], $idProject);
        
        unset($_SESSION["currentproject"]);   // Limpiamos el proyecto actual de la sesión
        parent::sendResponse(200, null, 'Successfully left the project');
    }

    /**
     * Elimina una lista de usuarios del proyecto solo si eres el creador del proyecto
     * @param mixed $idProject Identificador del proyecto asociado
     * @param mixed $data Cuerpo que lleva los datos a modificar
     * @return void
     */
    public function removeUsersFromProject($idProject, $data) {

        $currentProject = parent::authenticateProject($idProject);    // Autentificamos el proyecto

        if ($currentProject->getId() != $idProject) {       // Si el proyecto no es el mismo lanzamos error
            parent::sendError(403, 'You are not allowed to access this project');
        }

        // Verificamos que el usuario es el creador del proyecto
        $project = $this->projectDAO->get($idProject);
        if ($project['creator'] != $_SESSION['currentuser']) {
           parent::sendError(400, 'You cannot remove users from the project if not are the creator of project');     
        } 

        if (isset($data->users_to_delete)) {    // Comprobamos que se han enviado los datos necesarios
            
            // Limpiamos y preparamos la lista de usuarios a eliminar
            $usersToDelete = array_map('trim', $data->users_to_delete);   // Limpiamos espacios en blanco
            $usersToDelete = array_values(array_unique(array_filter($usersToDelete, fn($v) => $v !== '')));   // Eliminamos duplicados y vacíos
    
            foreach ($usersToDelete as $username) {   // Para cada usuario a eliminar
                 
                 // Comprobamos que el usuario existe y pertenece al proyecto
                if (($idUserDelete = $this->userDAO->obtainFromUsername($username)) !== null &&
                 $this->membershipDAO->isUserInProject($idProject, $idUserDelete)) {
                    
                    $this->membershipDAO->deleteMembership($idUserDelete, $idProject);
                
                } else {    // Si el usuario no existe o no pertenece al proyecto
                    parent::sendError(400, 'The user '.$username.' is not in the project or does not exist');
                }
            }
            
            parent::sendResponse(200, [
                'removed_users' => $usersToDelete
            ], 'Users successfully removed from project');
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
    ->map('GET', '/user/$1/dashboard', array($membershipREST, 'dashboard'))
    ->map('POST', '/project/$1/member', array($membershipREST, 'addUserInProject'), true)
    ->map('PUT', '/project/$1/member/$2', array($membershipREST, 'editUserRoleInProject'), true)
    ->map('DELETE', '/project/$1/members', array($membershipREST, 'removeUsersFromProject'), true)
    ->map('DELETE', '/project/$1/member', array($membershipREST, 'exitProject'));

?>