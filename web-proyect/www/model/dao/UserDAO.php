<?php

require_once(__DIR__."../../core/DBConnection.php");
require_once(__DIR__."../entity/User.php");

/**
 * UserDAO.php
 * 
 * Clase encargada de la gestión de los usuarios en la base de datos.
 * 
 * Esta clase realizará las operaciones CRUD (Create, Read, Update, Delete) sobre la tabla de usuarios.
 * 
 * Al mismo tiempo, se encargará de validar los datos antes de realizar cualquier operación.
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
     * Borra un usuario de la DB (accion tendra??)
     * @param mixed $id ID del usuario a borrar
     * @return void
     */
    public function delete($id) {
        $prepared_statement = $this->db->prepare("DELETE FROM usuarios WHERE id = ?");
        $prepared_statement->execute(array($id));
    }

    /**
     * Obtiene un usuario de la DB
     * @param mixed $id ID del usuario a buscar
     * @return bool|object El usuario encontrado o false si no encontró el usuario
     */
    public function get($id) {
        $toRet = null;
        $prepared_statement = $this->db->prepare("SELECT * FROM usuario WHERE id = ?");
        $prepared_statement->execute(array($id));
        $toRet = $prepared_statement->fetchObject(User::class);
        return $toRet;
    }

    /**
     * Comprueba las credenciales al loggearse
     * @param mixed $username Alias del usuario a comprobar
     * @param mixed $password Contraseña del usuario a comprobar
     * @return bool True si las credenciales son correctas, false en caso contrario
     */
    public function checkLogin($username, $password) {
        $correct = false;
        $prepared_statement = $this->db->prepare("SELECT * FROM usuario WHERE username = ? AND passwd = ?");
        $prepared_statement->execute(array($username, $password));
        if ($prepared_statement->rowCount() > 0) {
            $correct = true;
        }
        return $correct;
    }

    /**
     * Comprueba si el alias del nuevo usuario a insertar no esta en la DB
     * @param mixed $username Alias del usuario a comprobar
     * @return bool True si el alias no existe, false en caso contrario
     */
    public function checkUsernameRegister($username) {
        $exists = true;
        $prepared_statement = $this->db->prepare("SELECT count(username) FROM usuario WHERE username = ?");
        $prepared_statement->execute(array($username));
        if ($prepared_statement->rowCount() == 0) {
            $exists = false;
        }
        return $exists;
    }

    /**
     * Comprueba si el email del nuevo usuario a insertar no está en la DB
     * @param mixed $email Email del usuario a comprobar
     * @return bool True si el email no existe, false en caso contrario
     */
    public function checkEmailRegister($email) {
        $exists = true;
        $prepared_statement = $this->db->prepare("SELECT count(email) FROM usuario WHERE email = ?");
        $prepared_statement->execute(array($email));
        if ($prepared_statement->rowCount() == 0) {
            $exists = false;
        }
        return $exists;
    }

}

?>