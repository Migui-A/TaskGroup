<?php

require_once(__DIR__ . "/../../core/DBConnection.php");

/**
 * TaskDAO.php
 * * DAO que se encargará de insertar objetos Task en la base de datos. 
 * * También será el detonador para actualizaciones de las estadisticas del proyecto al que esté asociado.
 * * Tendrá las siguientes responsabilidades:
 * - Añadir una nueva tarea al proyecto.
 * - Editar una tarea existente en la base de datos.
 * - Obtener una tarea a partir de sus identificadores de tarea y proyecto.
 * - Obtener las tareas de un proyecto concreto.
 * - Eliminar una única tarea. 
 * - Eliminar tareas que estén asociadas a un proyecto que se está eliminando.
 * */

class TaskDAO {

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
     * Añade una nueva tarea al proyecto
     * @param mixed $id_project Identificador del proyecto asociado
     * @param mixed $id_user Identificador del usuario asociado a la tarea perteneciente al proyecto
     * @param mixed $name Nombre de la tarea a añadir
     * @return void
     */
    public function create($id_project, $id_user, $name){
        $prepared_statement = $this->db->prepare("INSERT INTO task (id_project, id_user, name, state) 
        VALUES (?, ?, ?, 0)");
        $prepared_statement->execute(array($id_project, $id_user, $name));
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
    public function edit($id, $id_project, $id_user, $name, $state){
        $nState = $state == 1 ? 1 : 0;

        $prepared_statement = $this->db->prepare("UPDATE task SET id_project = ?, id_user = ?, name = ?, state = ? WHERE id = ?");

        // Añadimos los parametros necesarios para la consulta
        $prepared_statement->bindParam(1, $id_project, PDO::PARAM_INT);
        $prepared_statement->bindParam(2, $id_user, PDO::PARAM_INT);
        $prepared_statement->bindParam(4, $nState, PDO::PARAM_INT);
        $prepared_statement->bindParam(3, $name, PDO::PARAM_STR);
        $prepared_statement->bindParam(5, $id, PDO::PARAM_INT);

        $prepared_statement->execute();
    }


    // En TaskDAO.php

    /**
     * Alterna o establece el estado (state) de una tarea específica por ID.
     * @param mixed $id Identificador asociado a la tarea
     * @param mixed $state Nuevo estado de la tarea (0 para Pendiente, 1 para Resuelta)
     * @return void
     */
    public function toggleState($id, $state){
        $newState = $state == 1 ? 1 : 0;

        $prepared_statement = $this->db->prepare("UPDATE task SET state = ? WHERE id = ?");
        $prepared_statement->bindParam(1, $newState, PDO::PARAM_INT);
        $prepared_statement->bindParam(2, $id, PDO::PARAM_INT);
        $prepared_statement->execute();
    }

    // ... (El resto de TaskDAO se mantiene igual)

    /**
     * Obtiene una tarea concreta
     * @param mixed $id Identificador de la tarea a buscar
     * @param mixed $id_project Identificador del proyecto asociado a la tarea
     */
    public function get($id, $id_project){
        $prepared_statement = $this->db->prepare("SELECT * FROM task WHERE id = ? AND id_project = ?");
        $prepared_statement->execute(array($id, $id_project));
        return $prepared_statement->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene las tareas que están asociadas a un proyecto
     * @param mixed $id_project Identificador del proyecto asociado
     * @return array Array asociado con todas las tareas del proyecto
     */
    public function getTasksProject($id_project){
        $prepared_statement = $this->db->prepare("SELECT * FROM task WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
        return $prepared_statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Elimina una tarea de la base de datos
     * @param mixed $id Identificador de la tarea
     * @return void
     */
    public function delete($id){
        $prepared_statement = $this->db->prepare("DELETE FROM task WHERE id = ?");
        $prepared_statement->execute(array($id));
    }

    /**
     * Elimina tareas que esten asociadas a un proyecto
     * @param mixed $id_project Identificador del proyecto a eliminar
     * @return void
     */
    public function deleteTasksProject($id_project){
        $prepared_statement = $this->db->prepare("DELETE FROM task WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
    }
}

?>