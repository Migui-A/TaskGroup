<?php

require_once(__DIR__ ."/../core/ViewManager.php");

require_once(__DIR__ ."/../model/dao/UserDAO.php");
require_once(__DIR__ ."/../model/entity/User.php");

require_once(__DIR__ ."/BaseController.php");

/**
 * UserController.php
 * 
 * Este controlador es el nexo entre la entidad User y el DAO encargado de insertar User:-> (UserDAO).
 * 
 * Sus función principal es mostrar una pagina por defecto a cualquier usuario, poder loguaerse, regisgistrarse y desloguearse.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */

class UserController extends BaseController {

    /**
     * Instancia DAO al User
     * @var UserDAO
     */
    private $userDAO;

    /**
     * Constructor del controlador UserController
     */
    public function __construct() {
        parent::__construct();  // Obtiene los parametros del padre (super())
        $this->userDAO = new UserDAO();

        //$this->view->setLayout(""); //-------------------------------- COMPLETAR ----------------------------------

    }

    /**
     * Pagina inicial por defecto. Redirije a la pagina de login/register en caso de que se pase sin parámetros la URL
     * @return void
     */
    public function index() {
        $this->view->render("users", "index");
    }

    /**
     * Loggea un usuario
     * @return void
     */
    public function login() {
        // Si estamos enviando un POST con los datos (intentando loguear)
        if(isset($_POST["username"]) && isset($_POST["password"])) {
            if ($this->userDAO->checkLogin($_POST["username"], $_POST["password"])) {
                
                $_SESSION["currentuser"] = $_POST["username"]; // Guardamos el nuevo usuario en la sesion
                $this->view->redirect("memberships", "dashboard"); // Redirreciona a la página principal
            } else {
                $errors = array();
                $errors["loginFallido"] = "credentials not found";  // Vamos a crear un array de errores para pasarlo a las vistas para visualizar error
                $this->view->setVariable("errors", $errors);
            }
        }
        $this->view->render("users","index");   // Si estamos ante un GET visualizamos la pagina
    }

    /**
     * Registra un nuevo usuario 
     * @return void
     */
    public function register() {
        if(isset($_POST["username"]) && isset($_POST["email"]) &&isset($_POST["password"])) {
            try {
                $user = new User($_POST["username"], $_POST["email"], $_POST["password"]);
                $user->checkAttributes();
                
                if ($this->userDAO->checkUsernameRegister($user->getUsername())) {
                    if ($this->userDAO->checkEmailRegister($user->getEmail())) {
                        $this->userDAO->create($user->getUsername(), $user->getEmail(), $user->getPassword());
                        $this->view->setFlash("Username ".$user->getUsername()." successfully added. Please login now");
					    $this->view->redirect("users", "index");
                    } else {
					$errors = array();
					$errors["email"] = "Email already exists";

					$this->view->setVariable("errors", $errors);
				    }
                } else {
					$errors = array();
					$errors["username"] = "Username already exists";

					$this->view->setVariable("errors", $errors);
				}
            } catch (ValidationException $ve) {
				$errors = $ve->getErrors();
				$this->view->setVariable("errors", $errors);
            }
        }
        //$this->view->setVariable("user", $user);

		// render the view (/view/users/register.php)
		$this->view->render("users", "index");
    }

    /**
     * Cierra la sesion del usuario y vuelve a la pagina de login
     * @return void
     */
    public function logout() {
        session_destroy();  // Destruye la sesion, borrando todos los datos asociados a ella
        $this->view->redirect("users", "index");    // Redirije a la pagina de login
    }
}
