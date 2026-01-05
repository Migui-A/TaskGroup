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
     * Envia una respuesta en formato JSON
     * @param mixed $statusCode Codigo HTTP de la respuesta 
     * @param mixed $data Datos a enviar en la respuesta
     * @param mixed $message Mensaje a enviar en la respuesta
     * @return never
     */
    public function sendResponse($statusCode = 200, $data = null, $message = null) {
        http_response_code($statusCode);
        header('Content-Type: application/json');

        $payload = [
            'success' => ($statusCode >= 200 && $statusCode < 300),
        ];

        if ($data !== null) {
            $payload['data'] = $data;
        }

        if ($message !== null) {
            $payload['message'] = $message;
        }

        die(json_encode($payload));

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

        $payload = [
            'success' => false,
        ];

        if (is_array($message)) {
            // Permite pasar un array asociativo de errores de validación
            $payload['errors'] = $message;
        } else {
            // Para mensajes simples, lo exponemos en errors y message
            $payload['errors'] = ['message' => $message];
            $payload['message'] = $message;
        }

        die(json_encode($payload));
    }

    /**
     * Autentifica a un usuario que intenta acceder a TaskGroup
     * @return User Usuario autenticado
     */
    public function authenticateUser () {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Preferimos cabecera Authorization si llega
        if (isset($_SERVER['PHP_AUTH_USER'])) {
            if (($idUser = $this->userDao->checkLogin($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW'])) !== null) {
                return new User($idUser, $_SERVER['PHP_AUTH_USER']);
            }

            http_response_code(401);
            header('Content-Type: application/json');
            die(json_encode(['errors' => ['loginFallido' => i18n('loginFallido')]]));
        }

        // Fallback a sesión existente
        if (isset($_SESSION['currentuser'])) {
            $id = $_SESSION['currentuser'];
            $username = $this->userDao->getUsername($id);
            return new User($id, $username);
        }

        header($_SERVER['SERVER_PROTOCOL'].' 401 Unauthorized');
        header('WWW-Authenticate: Basic realm="REST API of TaskGroup"');
        die('This operation requires authentication');
    }

    /**
     * Autentifica que el usuaio logueado actualmente tiene acceso al proyecto seleccionado
     * @param int $projectID ID del proyecto a verificar
     * @return Project Devuelve el proyecto que se quiere acceder (solo su identificador)
     */
    public function authenticateProject($projectID) {

        $currentUser = $this->authenticateUser();      // Autentificamos el usuario 
        
        // Solo actualizar si no existe o es diferente al proyecto actual
        if (!isset($_SESSION["currentproject"]) || $_SESSION["currentproject"] != $projectID) {
            $_SESSION["currentproject"] = $projectID;
        }

        if ($currentUser->getId() != null && $this->membershipDAO->isUserInProject($projectID, 
            $currentUser->getId())) {       // Comprobamos que el usuario pertenece al proyecto actual
            return new Project($projectID);
        } else {
            header($_SERVER['SERVER_PROTOCOL'].' 403 FORBIDDEN');
            die('You are not allowed to access this project');
            
        }
    }
}


?>