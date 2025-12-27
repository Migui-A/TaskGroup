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
require_once (__DIR__.'/../model/dao/UserDAO.php');


class BaseREST {

    /**
     * DAO del usuario
     * @var UserDAO
     */
    private $userDao;

    /**
     * Constructor de la clase base
     */
    public function __construct() {
        $this->userDao = new UserDAO();
    }

    /**
     * Autentifica a un usuario que intenta acceder a TaskGroup sin estar logueado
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
                return new User($idUser);
            } else {    // En caso contrario, se vuelve a pedir autenticación
                header($_SERVER['SERVER_PROTOCOL'].' 401 Unauthorized');
                header('WWW-Authenticate: Basic realm="REST API of TaskGroup"');
                die('Invalid credentials');
            }
        }
    }
}


?>