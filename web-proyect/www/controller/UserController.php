<?php

require_once(__DIR__ ."/../core/ViewManager.php");
require_once(__DIR__ ."/../core/ValidationException.php");
require_once(__DIR__ ."/../core/I18n.php");

require_once(__DIR__ ."/../model/dao/UserDAO.php");
require_once(__DIR__ ."/../model/entity/User.php");

require_once(__DIR__ ."/BaseController.php");

/**
 * UserController.php
 * 
 * Este controlador es el nexo entre la entidad User y el DAO encargado de insertar User:-> (UserDAO).
 * 
 * Sus función principal es mostrar una pagina por defecto a cualquier usuario, poder loguaerse, registrarse, desloguearse y 
 * editar el perfil (cumpliendo las restricciones de los atributos).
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
    }

    /**
     * Pagina inicial por defecto. Redirije a la pagina de login/register en caso de que se pase sin parámetros la URL
     * @return void
     */
    public function index() {
        $this->view->render("layouts", "index");    // Renderiza el index
    }

    /**
     * Loggea un usuario
     * @return void
     */
    public function login() {
        // Si estamos enviando un POST con los datos (intentando loguear)
        if(isset($_POST["username"]) && isset($_POST["password"])) {
            $id = $this->userDAO->checkLogin($_POST["username"], $_POST["password"]);   // Comprueba si existe credenciales
            
            if ($id !== null) {     // Si obtenemos el ID del usuario (credenciales correctas)
                $_SESSION["user_id"] = (int) $id; 
                $_SESSION["currentuser"] = (int) $id; 

                // Redirijimos al dashboard del usuario logueado
                $this->view->redirect("membership", "dashboard");

            } else {    // Si las credenciales son incorrectas
                $errors = array();
                $errors["loginFallido"] = "Credenciales incorrectas. Inténtalo de nuevo.";
                $this->view->setVariable("errors", $errors);
            }
        }

        // Si no hay POST o el login falló, mostramos el formulario de nuevo
        $this->view->render("layouts", "index");
    }

    /**
     * Registra un nuevo usuario 
     * @return void
     */
    public function register() {
        // Si estamos en POST y queremos registrar un nuevo usuario
        if(isset($_POST["username"]) && isset($_POST["email"]) &&isset($_POST["password"])) {
            try {
                $user = new User(NULL, $_POST["username"], $_POST["email"], $_POST["password"]);
                $user->checkAttributes();   // Comprobamos que sean validos los atributos a insertar
                
                $this->userDAO->create($user->getUsername(), $user->getEmail(), $user->getPassword());
                $this->view->setFlash("Username ".$user->getUsername()." successfully added. Please login now");    // Mensaje informativo de que se creo el usuario
					   
                // al crear el suaurio redirrecionamos al index para iniciar sesion
                $this->view->redirect("user", "index");


            } catch (ValidationException $ve) {         // En caso de que fallasen las validaciones de atributos
				$errors = $ve->getErrors();
				$this->view->setVariable("errors", $errors);
				$this->view->setVariable("isRegister", true);

            } catch (PDOException $pdoe) {      // En caso de que salte una excepcion por duplicamiento de alias o correo
                $msg = $pdoe->errorInfo[2] ?? $pdoe->getMessage();
                if (preg_match("/Duplicate entry '([^']*)' for key '([^']+)'/i", $msg, $m)) {   // Busca el fallo y quien lo causo
                    $duplicateValue = $m[1];    // 'p.e. juan'
                    $indexName      = $m[2];    // 'p.e. username_unique'

                    $atribute = "";
                    $regex = preg_replace('/_unique$/i', $indexName, $atribute);    // Obtenemos atributo fallo (username/email)
                    $this->view->setVariable($atribute, "Value to " . $atribute . " '" . $duplicateValue . "' is not disponible. Please choose other.");
                    $this->view->setVariable("isRegister", true);
                }
            }
        }

        // Volvemos a mostrar el formulario de registro
		$this->view->render("layouts", "index");      
    }

    /**
     * Edita a un usuario logueado 
     * @return void
     */
    public function edit () {
        // Si no hay cuenta iniciada
        if(!isset($_SESSION["currentuser"])) {
            if ($this->isAjax()) {
                $this->jsonResponse(false, "Not in session. Edit a profile requires login");
            }
            throw new Exception("Not in session. Edit a profile requires login");  
        }

        // Si se ha pulsado boton de enviar a editar o es una petición AJAX
        if (isset($_POST["button_change_User"]) || isset($_POST["username"]) || isset($_POST["email"])) {
            $userDB = $this->userDAO->get($_SESSION["currentuser"]);    // Obtenemos usuario a editar
            $userUpdate = new User($_SESSION["currentuser"]);           // Crearemos nuevo usuario con el ID de la sesion
            $passwordError = false;  // Flag para saber si hay error en contraseña

            if (strlen($_POST["username"] ?? '') > 0) {       // Si se editó el alias se cambia, si no se deja el que está
                $userUpdate->setUsername($_POST["username"]);
            } else {
                $userUpdate->setUsername($userDB["username"]);
            }

            if (strlen($_POST["email"] ?? '') > 0) {       // Si se editó el correo se cambia, si no se deja el que está
                $userUpdate->setEmail($_POST["email"]);
            } else {
                $userUpdate->setEmail($userDB["email"]);
            }

           if (strlen($_POST["current_password"] ?? '') > 0) {   // Si se quiere editar la contraseña
                if ($this->userDAO->checkPasswordUpdate($userUpdate->getId(), $_POST["current_password"])) {    // Comprobamos que introdujo correctamente la contraseña original
                    if ($_POST["new_password"] === $_POST["confirm_password"]) {    // Confirmación de nueva contraseña
                        $userUpdate->setPassword($_POST["new_password"]);
                    } else {    // Si la confirmación fallo
                        $errors["new_password_ver_failed"] = i18n('confirm_password_incorrect');
                        if (!$this->isAjax()) {
                            $this->view->setVariable("errors", $errors, true);
                        }
                       $passwordError = true;                                    
                    }
                } else {        // Si al comprobar la contraseña actual, se introduzco incorrectamente
                    $errors["current_password_incorrect"] = i18n('current_password_incorrect');
                    if (!$this->isAjax()) {
                        $this->view->setVariable("errors", $errors, true);
                    }
                    $passwordError = true;
                }
           } else {         // Si no se quiere cambiar contraseña se deja como está
                $userUpdate->setPassword($userDB["passwd"]);
           }

           // Solo actualizar si no hay errores de contraseña
           if (!$passwordError) {
               try {
                    $userUpdate->checkAttributes();     // Comprueba los atributos y actualiza usuario
                    $this->userDAO->update($userUpdate->getId(), $userUpdate->getUsername(), $userUpdate->getEmail(), $userUpdate->getPassword());
               
                    if ($this->isAjax()) {
                        $this->jsonResponse(true, i18n('operation_success'));
                    }
                    
                    // redirrecionamos a la pantalla de task
                    $this->view->redirect("membership", "dashboard");

                } catch (ValidationException $ve) {             // Si fallan las validaciones
                   $errors = $ve->getErrors();
                   $errorMsg = implode(", ", array_values($errors));
                   if ($this->isAjax()) {
                       $this->jsonResponse(false, $errorMsg);
                   }
                   $this->view->setVariable("errors", $errors, true);
               } catch (PDOException $pdoe) {                   // Si fallan el alias o/y correo por duplicados
                    $msg = $pdoe->errorInfo[2] ?? $pdoe->getMessage();
                    if ($this->isAjax()) {
                        $this->jsonResponse(false, i18n('profile_update_error'));
                    }
                    if (preg_match("/Duplicate entry '([^']*)' for key '([^']+)'/i", $msg, $m)) {
                        $duplicateValue = $m[1];    // 'juan'
                        $indexName      = $m[2];    // 'username_unique'

                        $atribute = "";
                        $regex = preg_replace('/_unique$/i', $indexName, $atribute);
                        $errors [$atribute] = i18n('duplicate_value_not_available');
                        $this->view->setVariable("errors", $errors, true);
                    }
                }
           } else {
               if ($this->isAjax()) {
                   $this->jsonResponse(false, $errors["new_password_ver_failed"] ?? $errors["current_password_incorrect"] ?? i18n('operation_error'));
               }
           }
             
        }

        // MOSTRAR FORMULARIO PARA CAMBIAR CREDENCIALES USUARIO
        if ($this->isAjax()) {
            $this->jsonResponse(false, "No se recibieron los datos del formulario");
        }
        $this->view->redirect("membership", "dashboard");
        
    }

    /**
     * Cierra la sesion del usuario y vuelve a la pagina de login
     * @return void
     */
    public function logout() {
        session_destroy();  // Destruye la sesion, borrando todos los datos asociados a ella

        // REDIRIGIRSE A LA PAGINA DE INICIO DE SESION
        $this->view->redirect("user", "index");

    }
}
