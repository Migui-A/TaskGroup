<?php

require_once(__DIR__."/../../core/DBConnection.php");

/**
 * MembershipDAO.php
 * 
 * Clase que representa el nexo entre la relación N:M de usuario y project
 * Será una lista de dos claves, la del usuario y la del proyecto asociado, para tener una referencia a todos los
 * usuarios con proyectos
 * 
 * Las operaciones que se van a permitir sera:
 *      - Inserción de una nueva tupla a la tabla cuando creemos proyecto nuevo/ añadamos personas existentes al proyecto
 *      - Comprobación (get) de que un usuario está asociado a un proyecto.
 *      - Obtención de una lista de ID de proyecto dado un ID de usuario.
 *      - Obtención de una lista de usuarios asociados a un proyecto.
 *      - Borrado de una unica tupla del proyecto, a que un usuario se salio del proyecto.
 *      - Borrado en cascada de un proyecto entero, incuyendo las tuplas de usuarios que tengan ese proyecto asociado
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novoa
 */
class MembershipDAO {
    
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
     * Crea una nueva tupla en la tabla
     * @param mixed $id_user Identificador del usuario al que pertenece
     * @param mixed $id_project Identificador del proyecto al que pertenece
     * @return void
     */
    public function create ($id_user, $id_project, $role) {
        $prepared_statement = $this->db->prepare("INSERT INTO PERTENECE_A (id_user, id_project, role) VALUES (?, ?, ?)");
        $prepared_statement->execute(array($id_user, $id_project, $role));
    }

    /**
     * Obtiene una tupla de la tabla
     * @param mixed $id_user Identificador del usuario asociado
     * @param mixed $id_project Identificador del proyecto asociado
     * @return array|false Array asociativo con los datos de la tupla o false si no existe
     */
    public function get ($id_user, $id_project) {
        $prepared_statement = $this->db->prepare("SELECT * FROM PERTENECE_A WHERE id_user = ? AND id_project = ?");
        $prepared_statement->execute(array($id_user, $id_project));
        return $prepared_statement->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene el rol de un usuario en un proyecto específico.
     * @param mixed $id_user Identificador del usuario
     * @param mixed $id_project Identificador del proyecto
     * @return int|null El rol del usuario en el proyecto, o null si no está asociado
     */
    public function getRoleUser ($id_user, $id_project) {
        $prepared_statement = $this->db->prepare("SELECT role FROM PERTENECE_A WHERE id_user = ? AND id_project = ?");
        $prepared_statement->execute(array($id_user, $id_project));
        $row = $prepared_statement->fetch(PDO::FETCH_ASSOC);
        return $row ? (int) $row['role'] : null;
    }

    /**
     * Comprueba si un usuario pertenece a un proyecto
     * @param mixed $id_project Identificador del proyecto a revisar
     * @param mixed $id_user Identificador del usuario a encontrar 
     * @return bool True si el usuario está vinculado al proyecto, false en caso contrario
     */
    public function isUserInProject($id_project, $id_user) {
        $prepared_statement = $this->db->prepare("SELECT * FROM PERTENECE_A WHERE id_user = ? AND id_project = ?");
        $prepared_statement->execute(array($id_user, $id_project));
        return $prepared_statement->fetchColumn() !== false;
    }

    /**
     * Obtiene una lista de proyecto donde el usuario esta vinculado
     * @param mixed $id_user ID del usuario a buscar
     * @return int[] Array de enteros que son los identificadores de proyectos
     */
    public function getProjectsByIDUser($id_user) {
        $prepared_statement = $this->db->prepare("SELECT id_project FROM PERTENECE_A WHERE id_user = ?");
        $prepared_statement->execute(array($id_user));
        $projects = $prepared_statement->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn($projects) => (int)$projects['id_project'], $projects);     // Del array, obtenemos los atributos y los convertimos en enteros
    }    

    /**
     * Obtiene una lista de usuarios asociados a un proyecto concreto
     * @param mixed $id_project Identificador de proyecto
     * @return array Array de arrays asociativos con los IDs de usuario y su rol asignados
     */
    public function usersInProject ($id_project) {
        $prepared_statement = $this->db->prepare("SELECT id_user, role FROM PERTENECE_A WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
        $users = $prepared_statement->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn($user) => [
            'id_user' => (int) $user['id_user'],
            'role'    => $user['role']
        ], $users);    
    }

    /**
     * Modifica el rol de un usuario en un proyecto
     * @param mixed $id_user Identificador del usuario asociado
     * @param mixed $id_project Identificador del proyecto asociado
     * @param mixed $new_role Nuevo rol a asignar
     * @return void
     */
    public function modifyUserRole($id_user, $id_project, $new_role) {
        $prepared_statement = $this->db->prepare("UPDATE PERTENECE_A SET role = ? WHERE id_user = ? AND id_project = ?");
        $prepared_statement->execute(array($new_role, $id_user, $id_project));
    }

    /**
     * Borra una tupla de la tabla
     * @param mixed $id_user Identificador del usuario asociado
     * @param mixed $id_project Identificador del proyecto asociado
     * @return void
     */
    public function deleteMembership ($id_user, $id_project) {
        $prepared_statement = $this->db->prepare("DELETE FROM PERTENECE_A WHERE id_user = ? AND id_project = ?");
        $prepared_statement->execute(array($id_user, $id_project));
    }

    /**
     * Borra N tuplas relacionadas con un proyecto
     * @param mixed $id_project Identificador del proyecto que se desea borrar
     * @return void
     */
    public function deleteProject ($id_project) {
        $prepared_statement = $this->db->prepare("DELETE FROM PERTENECE_A WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
    }
}

?>