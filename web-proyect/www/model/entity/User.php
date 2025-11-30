<?php

require_once(__DIR__ ."/../../core/ValidationException.php");
require_once(__DIR__ ."/../../core/I18n.php");

/**
 * User.php
 * 
 * Entidad que representa a un usuario de la pagina web TaskGroup.
 *
 * Constará de validaciones para comprobar que los datos a insertar sean correctos antes de meterlos en la base de datos.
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
     * @param integer $id ID autoincremental del usuario
     * @param string $username Alias del usuario
     * @param string $email Email del usuario
     * @param string $password Contraseña del usuario
     */
    public function __construct($id = NULL, $username = NULL, $email = NULL, $password = NULL) {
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
     * @throws ValidationException Lanza excepcion en caso de que alguna validación falle
     * @return void
     */
    public function checkAttributes() {
        $errors = array();
        
        // username - VARCHAR(50) NOT NULL
        $username = trim($this->username);      // Quita espacios entre inicio o final
        if ($this->username === NULL || ($username) <= 0 || strlen($username) > 50) {     // Primero compruaba que sea de longitud correcta
            $errors["username"] = i18n("username_length_invalid");
        } else if (strpos($username, ' ')!== false) {       // También comprueba que no haya espacios
            $errors["username"] = i18n("username_contains_spaces");
        }

        // email - VARCHAR(100) UNIQUE NOT NULL
        if ($this->email === NULL || !filter_var($this->email, FILTER_VALIDATE_EMAIL)) {     // Comprueba formato email
            $errors["email"] = i18n("email_not_valid");
        } else if (strlen($this->email) > 100) {
            $errors["email"] = i18n("email_length_invalid");
        }

        // passwd - VARCHAR(254) NOT NULL
        if ($this->password === NULL || ($this->password) <= 0 || strlen($this->password) > 254) {
            $errors["password"] = i18n("password_length_invalid");
        }

        if (count($errors) > 0) {       // En caso de que haya errores lanzamos excepción
            throw new ValidationException($errors, "User is not valid");
        }
    }
}
