<?php

require_once(__DIR__."/../../core/DBConnection.php");
require_once(__DIR__."/StatsDAO.php");

/**
 * TaskDAO.php
 * 
 * DAO que se encargará de insertar objetos Task en la base de datos. 
 * 
 * También será el detonador para actualizaciones de las estadisticas del proyecto al que esté asociado.
 * 
 * Tendrá las siguientes responsabilidades:
 *      - Añadir una nueva tarea al proyecto
 *      - Editar una tarea existente en la base de datos.
 *      - Eliminar una única tarea. 
 *      - Eliminar tareas que estén asociadas a un proyecto que se está eliminando
 * 
 */

class TaskDAO {

    /**
     * Instancia de la DB
     * @var PDO
     */
    private $db;

    /**
     * Instancia de StatsDAO
     * @var StatsDAO
     */
    private $statsDAO;

    /**
     * Constructor del User DAO
     */
    public function __construct() {
        $this->db = DBConnection::getInstance();
        $this->statsDAO = new StatsDAO();
    }

    /**
     * Añade una nueva tarea al proyecto
     * @param mixed $id_project Identificador del proyecto asociado
     * @param mixed $id_user Identificador del usuario asociado a la tarea perteneciente al proyecto
     * @param mixed $name Nombre de la tarea a añadir
     * @return void
     */
    public function createTask ($id_project, $id_user, $name) {
        $prepared_statement = $this->db->prepare("INSERT INTO task (id_project, id_user, name, state) 
        VALUES (?, ?, ?, ?)");
        $prepared_statement->execute(array($id_project, $id_user, $name, 0));
    }

    /**
     * Edita una tarea 
     * @param mixed $id Identificador asociado a la tarea
     * @param mixed $id_project Identificador asociado al proyecto
     * @param mixed $id_user Identificador del nuevo usuario asignado
     * @param mixed $name Nuevo nombre de la tarea
     * @param mixed $state Nuevo estado de la tarea
     * @return void
     */
    public function editTask($id, $id_project, $id_user, $name, $state) {
        $prepared_statement = $this->db->prepare("UPDATE task SET id_project = ?, id_user = ?, name = ?, state = ?
        WHERE id = ?");
        $prepared_statement->execute(array($id_project, $id_user, $name, $state, $id));
    }

    public function getTask ($id, $id_project) {
        $prepared_statement = $this->db->prepare("SELECT * FROM task WHERE id = ? AND id_project = ?");
        $prepared_statement->execute(array($id, $id_project,));
        return $prepared_statement->fetch(PDO::FETCH_ASSOC);
    }

    public function getTasksProject ($id_project) {
        $prepared_statement = $this->db->prepare("SELECT * FROM task WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
        return $prepared_statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Elimina una tarea de la base de datos
     * @param mixed $id Identificador de la tarea
     * @return void
     */
    public function deleteTask($id) {
        $prepared_statement = $this->db->prepare("DELETE FROM task WHERE id = ?");
        $prepared_statement->execute(array($id));
    }

    public function deleteTasksProject($id_project) {
        $prepared_statement = $this->db->prepare("DELETE FROM task WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
    }
}

?>