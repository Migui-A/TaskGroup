<?php

require_once(__DIR__ . "/../../core/DBConnection.php");


/**
 * StatsDAO.php
 * 
 * Clase nexo que introduce las estadisticas de un proyecto en la base de datos, junto sus operaciones que se podrán
 * realizar en ella.
 * 
 * Dichas operaciones constarán:
 *      - Creación de las estadisticas iniciales de un proyecto a la hora de construir el proyecto.
 *      - Consultar las estadísticas de un proyecto
 *      - Actualizar las estadisticas en base a las operaciones que se realizen en las tareas. Hay:
 *          · En caso de que se cree/modfique o elimine una tarea pendiente :-> updateAdd/DeleteTaskPending
 *          · En caso de que se modifique o elimine una tarea completada :-> updateAdd/DeleteTaskComplete
 *      - Elimina las estadisticas de un proyecto que se esté borrando
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */

class StatsDAO
{

    /**
     * Instancia de la DB
     * @var PDO
     */
    private $db;

    /**
     * Constructor del User DAO
     */
    public function __construct()
    {
        $this->db = DBConnection::getInstance();
    }

    /**
     * Crea unas estadisticas para un nuevo proyecto
     * @param mixed $id_proyect Identificador asociado al proyecto
     * @return void
     */
    public function create($id_proyect)
    {
        $prepared_statement = $this->db->prepare("INSERT INTO stats (id_project, num_tasks_completed, num_tasks_pending)
        VALUES (?, 0, 0)");
        $prepared_statement->execute(array($id_proyect));
    }

    /**
     * Obtiene estadisticas de un proyecto
     * @param mixed $id_project Identificador del proyecto a buscar las estadisitcas
     * @return mixed Array asociado a la consulta con los pares 'clave':'valor' encontrados
     */
    public function get($id_project)
    {
        $prepared_statement = $this->db->prepare("SELECT * FROM stats WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
        return $prepared_statement->fetch(PDO::FETCH_ASSOC);
    }

    // En StatsDAO.php

    // --- FUNCIÓN A CORREGIR ---
    /**
     * Añade a las estadisticas una tarea pendiente
     */
    public function updateAddTaskPending($id_project)
    {
        // 💡 SOLUCIÓN: Consulta limpia en una sola línea lógica
        $prepared_statement = $this->db->prepare("UPDATE stats SET num_tasks_pending = num_tasks_pending + 1 WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
    }

    // --- FUNCIÓN A CORREGIR ---
    /**
     * Añade a las estadisticas una tarea completada
     */
    public function updateAddTaskComplete($id_project)
    {
        // 💡 SOLUCIÓN: Consulta limpia en una sola línea lógica
        $prepared_statement = $this->db->prepare("UPDATE stats SET num_tasks_completed = num_tasks_completed + 1 WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
    }


    /**
     * Elimina a las estadisticas una tarea pendiente
     * @param mixed $id_project Identificador del proyecto asignado
     * @return void
     */
    public function updateDeleteTaskPending($id_project)
    {
        $prepared_statement = $this->db->prepare("UPDATE stats SET num_tasks_pending = GREATEST(num_tasks_pending - 1, 0) 
        WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
    }

    /**
     * Elimina a las estadisticas una tarea pendiente
     * @param mixed $id_project Identificador del proyecto asignado
     * @return void
     */
    public function updateDeleteTaskComplete($id_project)
    {
        $prepared_statement = $this->db->prepare("UPDATE stats SET num_tasks_completed = GREATEST(num_tasks_completed - 1, 0) 
        WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
    }

    /**
     * Borra las estadisticas del proyecto
     * @param mixed $id_project Identificador del proyecto asociado
     * @return void
     */
    public function delete($id_project)
    {
        $prepared_statement = $this->db->prepare("DELETE FROM stats WHERE id_project = ?");
        $prepared_statement->execute(array($id_project));
    }
}

?>