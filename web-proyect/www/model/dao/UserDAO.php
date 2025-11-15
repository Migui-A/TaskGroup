<?php

require_once(__DIR__."/../../core/DBConnection.php");

/**
 * UserDAO.php
 * 
 * Clase encargada de la gestión de los usuarios en la base de datos.
 * 
 * Este DAO dispondrá de las siguientes responsabilidades:
 *      - Crea/Inserta un nuevo usuario en la base de datos (registro). Al mismo tiempo, comprueba si no existe un usaurio con
 *      el email o username repetido 
 *      - Disponemos de varias operaciones de busqueda. Desde obtener un usuario por su identificador, o bien obtener el alias o correo
 *      de un usuario, hasta encontrar un usuario a través de su alias único o su correo único.
 *      - Actualizar atributos del usuario logueado. Existirá ademas una función que compruebe si la contraseña de un usuario es
 *      correcta (actualizar datos de usuario).
 *      - Borrar un usuario existente de la aplicación.
 *      - Comrprueba credenciales para ver si existe un usaurio con username y passwd (login) 
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */


class UserDAO {

    /**
     * Instancia de la DB
     * @var PDO
     */
    private $db;

    /**
     * Constructor del User DAO
     */
    public function __construct() {
        $this->db = DBConnection::getInstance();
    }

    /**
     * Añade un nuevo usuario a la DB (accion de registrase)
     * @param mixed $username Alias del usuario
     * @param mixed $email Email del usuario
     * @param mixed $password Contraseña del usuario
     * @return void
     */
    public function create($username, $email, $password) {
        $prepared_statement = $this->db->prepare("INSERT INTO usuario (username, email, passwd) 
        VALUES (?, ?, ?)");
        $prepared_statement->execute(array($username, $email, $password));
    }

    //------------------------------------- GET -----------------------------------------------------------

    /**
     * Obtiene un usuario de la base de datos
     * @param mixed $id Identificador del usuario a buscar
     * @return mixed Array asociativo con los atributos del usuario buscado
     */
    public function get($id) {
        $prepared_statement = $this->db->prepare("SELECT * FROM usuario WHERE id = ?");
        $prepared_statement->execute(array($id));
        return $prepared_statement->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene un alias del usuario buscado
     * @param mixed $id ID del usuario a buscar
     * @return mixed El array asociado al User buscado o falso si no encontró
     */
    public function getUsername($id) {
        $prepared_statement = $this->db->prepare("SELECT username FROM usuario WHERE id = ?");
        $prepared_statement->execute(array($id));
        $row = $prepared_statement->fetch(PDO::FETCH_ASSOC);
        return $row["username"];
    }

    /**
     * Obtiene el email del usuario
     * @param mixed $id Identificador del usuario a buscar
     * @return mixed El array asociado al User buscado o falso si no encontró
     */
    public function getEmail($id) {
        $prepared_statement = $this->db->prepare("SELECT email FROM usuario WHERE id = ?");
        $prepared_statement->execute(array($id));
        $row = $prepared_statement->fetch(PDO::FETCH_ASSOC);
        return $row["email"];
    }

    /**
     * Obtiene el identificador de un usuario a partir de su alias
     * @param mixed $username Alias del usuario a buscar
     * @return int Identificador del usuario asociado al alias
     */
    public function obtainFromUsername($username) {
        $prepared_statement = $this->db->prepare("SELECT id FROM usuario WHERE username = ?");
        $prepared_statement->execute(array($username));
        $row = $prepared_statement->fetch(PDO::FETCH_ASSOC);
        return (integer) $row["id"];
    }

    /**
     * Obtiene el identificador de un usuario a partir de su correo
     * @param mixed $email Correo del usuario a buscar
     * @return int Identificador del usuario asociado al correo
     */
    public function obtainFromEmail($email) {
        $prepared_statement = $this->db->prepare("SELECT id FROM usuario WHERE email = ?");
        $prepared_statement->execute(array($email));
        $row = $prepared_statement->fetch(PDO::FETCH_ASSOC);
        return (integer) $row["id"];
    }

    //--------------------------------------------------- UPDATE ------------------------------------------------------

    /**
     * Actualiza un usuario existente en la DB (accion ajustes de usuario)
     * @param mixed $id ID del usuario a actualizar
     * @param mixed $username Nuevo alias del usuario
     * @param mixed $email Nuevo email del usuario
     * @param mixed $password Nueva contraseña del usuario
     * @return void
     */
    public function update($id, $username, $email, $password) {
        $prepared_statement = $this->db->prepare("UPDATE usuario SET username = ?, email = ?, passwd = ? WHERE id = ?");
        $prepared_statement->execute(array($username, $email, $password, $id));
    }

    /**
     * Comrprueba si la contraseña que se introdujo para actualizar usuario es la correcta
     * @param mixed $id Identificador del usuario a buscar
     * @param mixed $password Contraseña a comprobar
     * @return bool True si la contraseña es correcta, false en caso contrario
     */
    public function checkPasswordUpdate($id, $password) {
        $prepared_statement = $this->db->prepare("SELECT passwd FROM usuario WHERE id = ? AND passwd = ?");
        $prepared_statement->execute(array($id, $password));
        return $prepared_statement->fetchColumn() !== false;     // Como solo devuelve 1 elemento o falso, comprobamos
    }

    /**
     * Borra un usuario de la DB
     * @param mixed $id ID del usuario a borrar
     * @return void
     */
    public function delete($id) {
        $prepared_statement = $this->db->prepare("DELETE FROM usuario WHERE id = ?");
        $prepared_statement->execute(array($id));
    }

    //-------------------------------------------------- LOGIN -------------------------------------------------------------------

    /**
     * Comprueba las credenciales al loggearse
     * @param mixed $username Alias del usuario a comprobar
     * @param mixed $password Contraseña del usuario a comprobar
     * @return int Devuelve el ID pasado como cadena, o null si no encuetra coincidencia
     */
    public function checkLogin($username, $password) {
        $correct = false;
        $prepared_statement = $this->db->prepare("SELECT * FROM usuario WHERE username = ? AND passwd = ?");
        $prepared_statement->execute(array($username, $password));
        $row = $prepared_statement->fetch(PDO::FETCH_ASSOC);
        return (integer) $row["id"];
    }

    //---------------------------------------------------------- REGISTER -------------------------------------------

    /**
     * Comprueba si el email del nuevo usuario a insertar no está en la DB
     * @param mixed $email Email del usuario a comprobar
     * @return bool True si el email no existe, false en caso contrario
     */
    public function checkEmailRegister($email) {
        $prepared_statement = $this->db->prepare("SELECT email FROM usuario WHERE email = ?");
        $prepared_statement->execute(array($email));
        return $prepared_statement->fetchColumn() === false;     // Como solo devuelve 1 elemento o falso, comprobamos
    }

    /**
     * Comprueba si el alias/username del nuevo usuario a insertar no está en la DB
     * @param mixed $username Alias del usuario a comprobar
     * @return bool True si el alias no existe, false en caso contrario
     */
    public function checkUsernameRegister($username) {
        $prepared_statement = $this->db->prepare("SELECT username FROM usuario WHERE username = ?");
        $prepared_statement->execute(array($username));
        return $prepared_statement->fetchColumn() === false;     // Como solo devuelve 1 elemento o falso, comprobamos
    }
}

?>