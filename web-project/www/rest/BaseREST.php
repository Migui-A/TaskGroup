<?php
/**
 * BaseRest.php
 * 
 * Clase base que heredarán el resto de endpoints de la aplicación, cuya misión será proporcionar
 * métodos comunes a todos ellos, como la autenticación de usuarios.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

require_once (__DIR__.'/../model/entity/User.php');
require_once (__DIR__.'/../model/entity/Project.php');

require_once (__DIR__.'/../model/dao/UserDAO.php');
require_once (__DIR__.'/../model/dao/MembershipDAO.php');




class BaseREST {

    /**
     * DAO del usuario
     * @var UserDAO
     */
    private $userDao;

    private $membershipDAO;

    /**
     * Constructor de la clase base
     */
    public function __construct() {
        $this->userDao = new UserDAO();
        $this->membershipDAO = new MembershipDAO();
    }

    /**
     * Envía un error de respuesta en formato JSON y termina la ejecución
     * @param int $statusCode Código HTTP de error (400, 403, 404, etc.)
     * @param string $message Mensaje de error
     * @return void
     */
    public function sendError($statusCode, $message) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        die(json_encode(['errors' => $message]));
    }

    /**
     * Autentifica a un usuario que intenta acceder a TaskGroup
     * @return User
     */
    public function authenticateUser () {
        if (!isset($_SERVER['PHP_AUTH_USER'])) {    // Si no hay credenciales, se pide autenticación
            
            header($_SERVER['SERVER_PROTOCOL'].' 401 Unauthorized');
            header('WWW-Authenticate: Basic realm="REST API of TaskGroup"');
            
            die('This operation requires authentication');
        } else {    // En caso contratio, si se han proporcionado credenciales, se validan
            
            // Y si son correctas, se devuelve el usuario autenticado
            if (($idUser = $this->userDao->checkLogin($_SERVER['PHP_AUTH_USER'], 
            $_SERVER['PHP_AUTH_PW'])) !== null){
                
                return new User($idUser, $_SERVER['PHP_AUTH_USER']);
            
            } else {    // En caso contrario, error
                
                http_response_code(400);                
                die(json_encode(['errors' => 'Invalid credentials']));
            }
        }
    }

    /**
     * Autentifica que el usuaio logueado actualmente tiene acceso al proyecto seleccionado
     * @return Project Devuelve el proyecto que se quiere acceder (solo su identificador)
     */
    public function authenticateProject() {

        $currentUser = $this->authenticateUser();      // Autentificamos el usuario 

        if ($currentUser->getId() != null && $this->membershipDAO->isUserInProject($_SESSION["currentproject"], 
            $currentUser->getId())) {       // Comprobamos que el usuario pertenece al proyecto actual
            return new Project($_SESSION["currentproject"]);
        } else {
            header($_SERVER['SERVER_PROTOCOL'].' 403 FORBIDDEN');
            die('You are not allowed to access this project');
            
        }
    }
}


?>