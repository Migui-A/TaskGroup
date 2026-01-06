<?php

require_once(__DIR__ . "/../BaseREST.php");
require_once(__DIR__ . "/../URIDispatcher.php");
require_once(__DIR__ . "/../../model/entity/User.php");
require_once(__DIR__ . "/../../model/dao/UserDAO.php");
require_once(__DIR__ . "/../../core/ValidationException.php");
require_once(__DIR__ . "/../../core/I18n.php");

/**
 * UserREST.php
 * 
 * Endpoint REST para la gestión de usuarios.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

class UserREST extends BaseREST {

    /**
     * DAO del usuario
     * @var 
     */
    private $userDAO;

    /**
     * Constructor del endpoint para usuario
     */
    public function __construct() {
        parent::__construct();
        $this->userDAO = new UserDAO();
    }

    /**
     * Loguea a un usuario
     * @param mixed $username Alias del usuario a loguear
     * @return void
     */
    public function login ($username) {

        $currentUser = parent::authenticateUser();      // Autentificamos al usuario (la sesión ya se inicia en BaseREST)

        if ($currentUser->getUsername() === $username) {    // Si el usuario autenticado es el mismo que el que se quiere loguear, damos permiso
            // Iniciamos sesión y guardamos el ID del usuario
            if (session_status() == PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['currentuser'] = $currentUser->getId();
            
            //Enviamos respuesta de éxito con datos del usuario
            parent::sendResponse(200, [
                'user' => [
                    'id' => $currentUser->getId(),
                    'username' => $currentUser->getUsername()
                ]
            ]);
        } else {
            parent::sendError(401, ['loginFallido' => i18n('login_error') ?? 'Usuario o contraseña incorrectos']);
        }
    }

    /**
     * Registra a un nuevo usuario
     * @param mixed $data Datos (username, email, password) del usuario a registrar
     * @return void
     */
    public function register ($data) {
        $user = new User(null, $data->username, $data->email, $data->password);
        try {
            $user->checkAttributes();       // Comprobamos los atributos
            
            $this->userDAO->create($user->getUsername(), $user->getEmail(), $user->getPassword());  // Registramos
            
            parent::sendResponse(201, null, i18n('register_success') ?? 'User created');
        
        } catch (ValidationException $ve) {
            $errors =  $ve->getErrors();
            parent::sendError(400, $errors);
        }
    }

    /**
     * Edita un usuario existente
     * @param mixed $id ID del usuario a editar
     * @param mixed $data Datos a actualizar del usuario
     * @return void
     */
    public function edit ($id, $data) {
        $currentUser = parent::authenticateUser();      // Autentificamos el usuario

        // Verificamos si es el usuario logueado el que intenta editar su perfil
        if ($currentUser->getId() != $id) {
            parent::sendError(403, 'You are not allowed to edit this profile');
        }

        $userDB = $this->userDAO->get($currentUser->getId());   // Obtenemos los datos actuales del usuario
        $userUpdate = new User($currentUser->getId());      // Creamos un nuevo usuario para actualizar sus datos
        
        // Si el username/email vienen definidos, se actualizan; si no, se mantienen los actuales
        $userUpdate->setUsername(isset($data->username) ? $data->username : $userDB['username']);
        $userUpdate->setEmail(isset($data->email) ? $data->email : $userDB['email']);
        
        if (isset($data->current_password)) {   // Si se quiere actualizar la contraseña
            
            // Comprobamos que la contraseña actual es correcta
            if ($this->userDAO->checkPasswordUpdate($currentUser->getId(), $data->current_password)) {
               
                // Y si las nuevas contraseñas coinciden se actualiza
                if(isset($data->new_password) && isset($data->confirm_password) && 
                    $data->new_password === $data->confirm_password) {
                        $userUpdate->setPassword($data->new_password);
                
                } else {    // Si no coinciden las nuevas contraseñas, error
                    parent::sendError(400, ['passwords_do_not_match' => i18n('passwords_do_not_match')]);
                }
            } else {    // Si la contraseña actual no es correcta, error
                parent::sendError(400, ['current_password_incorrect' => i18n('current_password_incorrect')]);
            }
        } else {        // Si no se quiere actualizar la contraseña, se mantiene la actual
            $userUpdate->setPassword($userDB['passwd']);
        }

        try {
            $userUpdate->checkAttributes();
            $this->userDAO->update($userUpdate->getId(), $userUpdate->getUsername(), 
                $userUpdate->getEmail(), $userUpdate->getPassword());
            
            // Enviamos respuesta de éxito con los datos actualizados
            parent::sendResponse(200, [
                'user' => [
                    'id' => $userUpdate->getId(),
                    'username' => $userUpdate->getUsername(),
                    'email' => $userUpdate->getEmail()
                ]
            ]);
        } catch(ValidationException $ve) {
            $errors =  $ve->getErrors();
            parent::sendError(400, $errors);
        }
    }

}

$userREST = new UserREST();     // Creamos instancia del endpoint para usuario

// RUTAS DISPONIBLES usuario
// Sigue el siguiente formato:
//  (
//      metodo HTTP,
//      ruta que le asociamos, 
//      funcion dentro del endpoint a llamar, 
//      pasarle parametros JSON de la petición HTTP (opcional)
//  )
URIDispatcher::getInstance()
    ->map("GET", "/user/$1", array($userREST, "login"))
    ->map("POST", "/user", array($userREST, "register"), true)
    ->map("PUT", "/user/$1", array($userREST, "edit"), true);
?>