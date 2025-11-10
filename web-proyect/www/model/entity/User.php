<?php

require_once(__DIR__ ."/../../core/ValidationException.php");

/**
 * User.php
 * 
 * Entidad que representa a un usuario de la pagina web TaskGroup.
 * 
 * Dicho usuario podra iniciar sesion si ya tiene cuenta asociada o registrarse si no la tiene.
 * 
 * Si inicia sesión, podra tener una serie de proyectos a los que estará asociado y tareas a realizar dentro de los 
 * proyectos.
 * 
 * Las validaciones de los atributos se harán en el controlador correspondiente.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */

class User {

    /**
     * Identificador único del usuario
     * @var integer
     */
    private $id;

    /**
     * Alias del usuario
     * @var string
     */
    private $username;

    /**
     * Email del usuario. Cada usuario tendrá un unico email asociado
     * @var string
     */
    private $email;

    /**
     * Contraseña del usuario
     * @var string
     */
    private $password;

    /**
     * Constructor del usuario que recibira los 4 parametros
     * @param mixed $id ID autoincremental del usuario
     * @param mixed $username Alias del usuario
     * @param mixed $email Email del usuario
     * @param mixed $password Contraseña del usuario
     */
    public function __construct($username, $email = NULL, $password = NULL, $id = NULL) {
        $this->id = $id;
        $this->username = $username;
        $this->email = $email;
        $this->password = $password;
    }


    /**
     * Muestra el ID del usuario
     * @return int ID del User
     */
    public function getId() {
        return $this->id;
    }

    /**
     * Muestra el alias del usuario
     * @return string Alias del usuario
     */
    public function getUsername() {
        return $this->username;
    }

    /**
     * Muestra el email del usuario
     * @return string Email del usuario
     */
    public function getEmail() {
        return $this->email;
    }

    /**
     * Muestra la contraseña del usuario
     * @return string Contraseña del usuario
     */
    public function getPassword() {
        return $this->password;
    }

    /**
     * Cambia el alias del usuario
     * @param mixed $username Nuevo alias del usuario
     * @return void
     */
    public function setUsername($username) {
        $this->username = $username;
    }

    /**
     * Cambia el email del usaurio
     * @param mixed $email Nuevo email del usuario
     * @return void
     */
    public function setEmail($email) {
        $this->email = $email;
    }

    /**
     * Cambia la contraseña del usuario
     * @param mixed $password Nueva contraseña del usuario
     * @return void
     */
    public function setPassword($password) {
        $this->password = $password;
    }

    /**
     * Comprueba los atributos
     * @param mixed $username
     * @param mixed $email
     * @param mixed $password
     * @throws \ValidationException
     * @return void
     */
    public function checkAttributes() {
        $errors = array();
        $username = trim($this->username);
        if (strlen($username) <= 0 || strlen($username) > 50) {
            $errors["username"] = "username length not valid";
        } else if (strpos($username, ' ')!== false) {
            $errors["username"] = "username contains spaces";
        }

        if (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $errors["email"] = "email not valid";
        }

        if (strlen($this->password) <= 0 || strlen($this->password) > 254) {
            $errors["password"] = "password length not valid";
        }

        if (count($errors) > 0) {
            throw new ValidationException($errors, "User is not valid");
        }
    }
}
