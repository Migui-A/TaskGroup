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

    // --- NUEVAS FUNCIONES PARA ASIGNACIÓN MÚLTIPLE ---

    /**
     * Asigna múltiples usuarios a una tarea (NUEVO)
     * @param mixed $id_task Identificador de la tarea
     * @param array $id_users Array de identificadores de usuario
     * @return void
     */
    public function assignUsers($id_task, array $id_users){
        $sql = "INSERT INTO TASK_ASSIGNED_TO (id_task, id_user) VALUES (?, ?)";
        $prepared_statement = $this->db->prepare($sql);
        
        foreach ($id_users as $id_user) {
            // Aseguramos que solo se asignen IDs numéricos y válidos
            if (is_numeric($id_user) && $id_user > 0) {
                 $prepared_statement->execute(array($id_task, $id_user));
            }
        }
    }
    
    /**
     * Obtiene los IDs de los usuarios asignados a una tarea (NUEVO)
     * @param mixed $id_task Identificador de la tarea
     * @return array IDs de los usuarios asignados
     */
    public function getAssignedUsersId($id_task){
        $prepared_statement = $this->db->prepare("SELECT id_user FROM TASK_ASSIGNED_TO WHERE id_task = ?");
        $prepared_statement->execute(array($id_task));
        // PDO::FETCH_COLUMN devuelve un array plano de los IDs
        return $prepared_statement->fetchAll(PDO::FETCH_COLUMN, 0); 
    }

    // --- FUNCIONES MODIFICADAS ---

    /**
     * Añade una nueva tarea al proyecto (MODIFICADO: ya no recibe $id_user y devuelve el nuevo ID)
     * @param mixed $id_project Identificador del proyecto asociado
     * @param mixed $name Nombre de la tarea a añadir
     * @return int ID de la tarea recién creada
     */
    public function create($id_project, $name){
        // MODIFICADO: id_user ELIMINADO de la consulta
        $prepared_statement = $this->db->prepare("INSERT INTO task (id_project, name, state) 
        VALUES (?, ?, 0)");
        
        $prepared_statement->execute(array($id_project, $name));

        // Devolvemos el ID de la tarea recién insertada para usarlo en assignUsers
        return $this->db->lastInsertId(); 
    }

    /**
     * Edita una tarea (MODIFICADO: ya no recibe $id_user y maneja el array de nuevos usuarios)
     * @param mixed $id Identificador asociado a la tarea
     * @param mixed $id_project Identificador asociado al proyecto
     * @param mixed $name Nuevo nombre de la tarea
     * @param mixed $state Nuevo estado de la tarea
     * @param array $id_users Array de IDs de los nuevos usuarios asignados (¡NUEVO PARÁMETRO!)
     * @return void
     */
    public function edit($id, $id_project, $name, $state, array $id_users){
        $nState = $state == 1 ? 1 : 0;

        // 1. Actualizar la tarea (ya no incluye id_user)
        $prepared_statement = $this->db->prepare("UPDATE task SET id_project = ?, name = ?, state = ? WHERE id = ?");

        $prepared_statement->bindParam(1, $id_project, PDO::PARAM_INT);
        $prepared_statement->bindParam(2, $name, PDO::PARAM_STR);
        $prepared_statement->bindParam(3, $nState, PDO::PARAM_INT);
        $prepared_statement->bindParam(4, $id, PDO::PARAM_INT);

        $prepared_statement->execute();

        // 2. Eliminar todas las asignaciones anteriores
        $this->db->prepare("DELETE FROM TASK_ASSIGNED_TO WHERE id_task = ?")
                 ->execute(array($id));

        // 3. Asignar los nuevos usuarios
        if (!empty($id_users)) {
            $this->assignUsers($id, $id_users);
        }
    }


    // --- EL RESTO DE FUNCIONES SE ADAPTAN LIGERAMENTE O SE MANTIENEN ---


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
        // Para obtener todas las tareas con sus usuarios:
        // Se usaría una consulta más compleja que incluye LEFT JOIN con TASK_ASSIGNED_TO
        // Sin embargo, para no romper la estructura de retorno (solo datos de la tabla task),
        // mantenemos la consulta simple y se usa getAssignedUsersId() para obtener los usuarios asignados
        
        $prepared_statement = $this->db->prepare("SELECT * FROM task WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
        return $prepared_statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Elimina una tarea de la base de datos (La eliminación en cascada se encarga de TASK_ASSIGNED_TO)
     * @param mixed $id Identificador de la tarea
     * @return void
     */
    public function delete($id){
        // No es necesario borrar TASK_ASSIGNED_TO si la FK está con ON DELETE CASCADE
        $prepared_statement = $this->db->prepare("DELETE FROM task WHERE id = ?");
        $prepared_statement->execute(array($id));
    }

    /**
     * Elimina tareas que esten asociadas a un proyecto (La eliminación en cascada se encarga de TASK_ASSIGNED_TO)
     * @param mixed $id_project Identificador del proyecto a eliminar
     * @return void
     */
    public function deleteTasksProject($id_project){
        // No es necesario borrar TASK_ASSIGNED_TO si la FK está con ON DELETE CASCADE
        $prepared_statement = $this->db->prepare("DELETE FROM task WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
    }
}

?>