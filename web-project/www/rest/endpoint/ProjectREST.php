<?php


require_once(__DIR__ . "/../BaseREST.php");
require_once(__DIR__ . "/../URIDispatcher.php");

require_once(__DIR__ . "/../../model/entity/User.php");
require_once(__DIR__ . "/../../model/entity/Project.php");
require_once(__DIR__ . "/../../core/ValidationException.php");

require_once __DIR__ . '/../../model/dao/CategoryDAO.php';
require_once(__DIR__ . "/../../model/dao/ProjectDAO.php");
require_once(__DIR__ . "/../../model/dao/MembershipDAO.php");
require_once(__DIR__ . "/../../model/dao/StatsDAO.php");
require_once(__DIR__ . "/../../model/dao/TaskDAO.php");
require_once(__DIR__ . "/../../model/dao/UserDAO.php");
require_once(__DIR__ . "/../../model/dao/CommentDAO.php");

/**
 * ProjectREST.php
 * 
 * Endpoint REST para la gestión de proyectos
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */
class ProjectREST extends BaseREST {

    /**
     * DAO para proyectos
     * @var ProjectDAO
     */
    private $projectDAO;

    /**
     * DAO para las relaciones usuario-proyecto
     * @var MembershipDAO
     */
    private $membershipDAO;

    /**
     * DAO para categorías
     * @var CategoryDAO
     */
    private $categoryDAO;

    /**
     * DAO para estadísticas
     * @var StatsDAO
     */
    private $statsDAO;

    /**
     * DAO para tareas
     * @var TaskDAO
     */
    private $taskDAO;

    /**
     * DAO para usuarios
     * @var UserDAO
     */
    private $userDAO;

    /**
     * DAO para comentarios
     * @var CommentDAO
     */
    private $commentDAO;

    /**
     * Constructor del endpoint ProjectREST
     */
    public function __construct() {
        parent::__construct();

        $this->projectDAO = new ProjectDAO();
        $this->membershipDAO = new MembershipDAO();
        $this->categoryDAO = new CategoryDAO();
        $this->statsDAO = new StatsDAO();
        $this->taskDAO = new TaskDAO();
        $this->userDAO = new UserDAO();
        $this->commentDAO = new CommentDAO();
    }

    /**
     * Obtiene la información completa de un proyecto
     * @param mixed $idProject Identificador del proyecto a obtener
     * @return void
     */
    public function task($idProject) {
        $currentProject = parent::authenticateProject($idProject);

        if ($currentProject->getId() != $idProject) {
            parent::sendError(403, 'You are not allowed to access this resource');
        }


        // ------------------------ Envio de datos del proyecto seleccionado ------------------------------

        $projectDB = $this->projectDAO->get($idProject);
        $project = [
            'id' => $idProject,
            'creator' => $projectDB['creator'],
            'name' => $projectDB['name'],
            'description' => $projectDB['description']
        ];


        // ------------------------------- Envio de estadisticas del proyecto ----------------------------------

        $dbStats = $this->statsDAO->get($idProject);    // Obtenemos estadisticas
        $totalTasks = ((int) $dbStats['num_tasks_completed']) + ((int) $dbStats['num_tasks_pending']);
        $percent = $totalTasks > 0 ? round(((int) $dbStats['num_tasks_completed'] * 100) / $totalTasks) : 0;
        $stats = [
            'total_tasks' => $totalTasks,
            'num_tasks_pending' => (int) $dbStats['num_tasks_pending'],
            'num_tasks_completed' => (int) $dbStats['num_tasks_completed'],
            'percent' => $percent
        ];



        // ------------------------------- Envio de tareas + comentarios asignadas en el proyecto ------------------------------

        $tasksToView = [];
        
        $dbTasks = $this->taskDAO->getTasksProject($idProject);
        foreach ($dbTasks as $t) {
            $taskID = (int) $t['id'];
            $comments = [];

            $taskComments = $this->commentDAO->getCommentsByTask($taskID);

            if (count($taskComments) !== 0) {
                foreach ($taskComments as $tc) {
                    $usernameUserComment = $this->userDAO->getUsername((int) $tc['id_user']);
                    $comments [] = [
                        'id' => (int) $tc['id'],
                        'id_task' => $taskID,
                        'user_alias' => $usernameUserComment,
                        'content' => $tc['content'],
                        'created_at' => $tc['created_at'],
                    ];            
                }
            }

            $tasksToView[] = [
                'id' => $taskID,
                'name' => $t['name'],
                'state' => $t['state'],
                'priority' => isset($t['priority']) ? (int) $t['priority'] : 2, // Aquí se agrega
                'assigned_alias' => $this->userDAO->getUsername((int) $t['id_user']),
                'id_user' => (int) $t['id_user'],
                'comments' => $comments
            ];
        }


        // ---------------------------------- Envio de miembros del proyecto -----------------------------------

        $members = [];
        $dbMembers = $this->membershipDAO->usersInProject($idProject);   // Obtenemos una lista de usuario vinculados
        foreach ($dbMembers as $m) {    // Para cada miembro
            $alias = $this->userDAO->getUsername($m['id_user']);    // Obtenemos alias
            $completedCount = 0;
            $totalUserTasks = 0;

            foreach ($dbTasks as $t) {   // Recorremos las tareas para ver cuantas tiene asignadas este usuario
                if ($m['id_user'] == (int) $t['id_user']) {
                    $totalUserTasks++;
                    if ($t['state'] === 1) {    // Si la tarea está completada
                        $completedCount++;
                    }
                }
            }

            $memberPercent = $totalUserTasks > 0 ? round(($completedCount * 100) / $totalUserTasks) : 0;  // Calculamos porcentaje de tareas completadas por el usuario
            $members[] = [
                'id' => $m['id_user'],
                'role' => $m['role'],
                'alias' => $alias,
                'percent' => $memberPercent,
                'tasks_completed' => $completedCount,
                'total_tasks' => $totalUserTasks
            ];
        }

        $userRole = $this->membershipDAO->getRoleUser($_SESSION["currentuser"], 
        $idProject);


        parent::sendResponse(200, [
            'project' => $project,
            'stats' => $stats,
            'tasks' => $tasksToView,
            'members' => $members,
            'user_role' => $userRole
        ]);

    }

    /**
     * Añade un nuevo proyecto
     * @param mixed $data Datos del proyecto a crear
     * @return void
     */
    public function add($data) {
        $user = parent::authenticateUser();     // Autentificamos el usuario

         // Comprobamos que el usuario está en sesión
        if ($_SESSION['currentuser'] != $user->getId()) {
            parent::sendError(403, 'Not in a session. Cannot create project');
        }

        // Vereficamos que se han enviado todos los datos necesarios
        if (isset($data->name) && isset($data->description) && isset($data->category_id)) {
            
            // Convertir category_id a entero para que pase la validación
            $categoryId = intval($data->category_id);
            
            $project = new Project(null, $user->getId(), $data->name, $data->description, 
                $categoryId);
            
            try {
                $project->checkAttributes();    // Validamos atributos

                $newProjectID = $this->projectDAO->create($project->getCreator(), 
                $project->getName(), $project->getDescription(), 
                $project->getCategoryId());     // Creamos proyecto

                $this->statsDAO->create($newProjectID);  // Añadimos estadísticas iniciales
                $this->membershipDAO->create($project->getCreator(), 
                $newProjectID, 1);

                $creatorUser = $this->userDAO->get($project->getCreator());
                
                // Enviamos respuesta con los datos del nuevo proyecto
                parent::sendResponse(201, [
                    'project' => [
                        'id' => $newProjectID,
                        'creator' => $project->getCreator(),
                        'name' => $project->getName(),
                        'description' => $project->getDescription()
                    ],
                    'stats' => [
                        'total_tasks' => 0,
                        'num_tasks_pending' => 0,
                        'num_tasks_completed' => 0,
                        'percent' => 0
                    ],
                    'tasks' => [],
                    'members' => [
                        [
                            'id' => $project->getCreator(),
                            'role' => 1,
                            'alias' => $creatorUser['username'],
                            'percent' => 0,
                            'tasks_completed' => 0,
                            'total_tasks' => 0
                        ]
                    ],
                    'user_role' => 1
                ]);

            } catch (ValidationException $ve) {     // Si hay error de validación
                $errors =  $ve->getErrors();
                // Enviar solo el primer error, no concatenar todos
                $firstError = is_array($errors) ? array_values($errors)[0] : $errors;
                parent::sendError(400, ['project_error' => $firstError]);
            }
        } 
    }


    /**
     * Eliminamos un proyecto
     * @param mixed $idProject Identificador del proyecto a eliminar
     * @return void
     */
    public function remove($idProject) {

        $currentProject = parent::authenticateProject($idProject);      // Autentificamos el proyecto

        if ($currentProject->getId() != $idProject) {       // Si el proyecto no es el mismo lanzamos error
            parent::sendError(403, 'You are not allowed to access this resource');
        }


        $this->commentDAO->deleteCommentsByProject($idProject); // Borramos los comentarios asociados al proyecto

        $this->taskDAO->deleteTasksProject($idProject);  // Borramos las tareas asociadas al proyecto
        $this->statsDAO->delete($idProject);    // Borramos las estadisticas del proyecto
        $this->membershipDAO->deleteProject($idProject);  // Borramos las relaciones de usuarios/proyecto
        $this->projectDAO->delete($idProject);   // Borramos el proyecto

        unset($_SESSION["currentproject"]);   // Eliminamos la variable del ID del proyecto

        parent::sendResponse(200, ['project_id' => $idProject], 'Project successfully deleted');

    }
}


$projectREST = new ProjectREST();       // Creamos instancia del endpoint para usuario

// RUTAS DISPONIBLES project
// Sigue el siguiente formato:
//  (
//      metodo HTTP,
//      ruta que le asociamos, 
//      funcion dentro del endpoint a llamar, 
//      pasarle parametros JSON de la petición HTTP (opcional)
//  )
URIDispatcher::getInstance()
    ->map('GET', '/project/$1', array($projectREST, 'task'))
    ->map('POST', '/project',  array($projectREST, 'add'), true)
    ->map('DELETE', '/project/$1', array($projectREST, 'remove'));

?>