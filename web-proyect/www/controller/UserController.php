<?php

require_once(__DIR__ ."/../core/ViewManager.php");
require_once(__DIR__ ."/../core/ValidationException.php");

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
            $id = $this->userDAO->checkLogin($_POST["username"], $_POST["password"]);
            if ($id !== null) { 
                $_SESSION["currentuser"] = (int) $id; // Guardamos el nuevo usuario en la sesion
                $this->view->redirect("layouts", "dashboard"); // Redirreciona a la página principal
            } else {
                $errors = array();
                $errors["loginFallido"] = "Credentials not found. Please try again";  // Vamos a crear un array de errores para pasarlo a las vistas para visualizar error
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
                $user = new User(NULL, $_POST["username"], $_POST["email"], $_POST["password"]);
                $user->checkAttributes();
                
                if (!$this->userDAO->checkEmailRegister($user->getEmail())) {
                    if (!$this->userDAO->checkUsernameRegister($user->getUsername())) {
                        $this->userDAO->create($user->getUsername(), $user->getEmail(), $user->getPassword());
                        $this->view->setFlash("Username ".$user->getUsername()." successfully added. Please login now");
					    $this->view->redirect("users", "index");
                    } else {
                        $errors = array();
					    $errors["username"] = "Username already exists";
					    $this->view->setVariable("errors", $errors);
                    }
                } else {
					$errors = array();
					$errors["email"] = "Email already exists";
					$this->view->setVariable("errors", $errors);
				}   
            } catch (ValidationException $ve) {
				$errors = $ve->getErrors();
				$this->view->setVariable("errors", $errors);
            } catch (PDOException $pdoe) {
                $msg = $pdoe->errorInfo[2] ?? $pdoe->getMessage();
                if (preg_match("/Duplicate entry '([^']*)' for key '([^']+)'/i", $msg, $m)) {
                    $duplicateValue = $m[1];    // 'juan'
                    $indexName      = $m[2];    // 'username_unique'

                    $atribute = "";
                    $regex = preg_replace('/_unique$/i', $indexName, $atribute);
                    $this->view->setVariable($atribute, "Value to " + $atribute + " '" + $duplicateValue + "' is not disponible. Please choose other.");
                }
            }
        }
        //$this->view->setVariable("user", $user);

		// render the view (/view/users/register.php)
		$this->view->render("users", "index");      // VOLVER A LA PAGINA DE LOGIN
    }

    public function edit () {
        if(!isset($_SESSION["currentuser"])) {

        }

        if($_POST["button_change_User"]) {
            $userDB = $this->userDAO->get($_SESSION["currentuser"]);
            $userUpdate = new User($_SESSION["currentuser"]);

            if (strlen($_POST["username"]) > 0) {
                $userUpdate->setUsername($_POST["username"]);
            } else {
                $userUpdate->setUsername($userDB["username"]);
            }

            if (strlen($_POST["email"]) > 0) {
                $userUpdate->setEmail($_POST["email"]);
            } else {
                $userUpdate->setEmail($userDB["email"]);
            }

           if (strlen($_POST["current_password"]) > 0) {
                if ($this->userDAO->checkPasswordUpdate($userUpdate->getId(), $_POST["current_password"])) {
                    if ($_POST["new_password"] === $_POST["confirm_password"]) {
                        $userUpdate->setPassword($_POST["new_password"]);
                    } else {
                       $this->view->setVariable("new_password_ver_failed", "The password to confirm is incorrect");                                    
                    }
                } else {
                    $this->view->setVariable("current_password_incorrect", "The password is incorrect");
                }
           } else {
                $userUpdate->setPassword($userDB["passwd"]);
           }

           try {
                $userUpdate->checkAttributes();
                $this->userDAO->update($userUpdate->getId(), $userUpdate->getUsername(), $userUpdate->getEmail(), $userUpdate->getPassword());
           } catch (ValidationException $ve) {
               $errors = $ve->getErrors();
               $this->view->setVariable("errors", $errors);
           } catch (PDOException $pdoe) {
                $msg = $pdoe->errorInfo[2] ?? $pdoe->getMessage();
                if (preg_match("/Duplicate entry '([^']*)' for key '([^']+)'/i", $msg, $m)) {
                    $duplicateValue = $m[1];    // 'juan'
                    $indexName      = $m[2];    // 'username_unique'

                    $atribute = "";
                    $regex = preg_replace('/_unique$/i', $indexName, $atribute);
                    $this->view->setVariable($atribute, "Value to " + $atribute + " '" + $duplicateValue + "' is not disponible. Please choose other.");
                }
            }
             
        }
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
