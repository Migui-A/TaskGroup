<?php

/**
 * Stats.php
 * 
 * Muestra las estadisticas relacionadas con un proyecto.
 * 
 * Dichas estadísticas cuentan con el numero de tareas asociadas a un proyecto, completadas o pendientes, 
 * junto el progreso que lleva para completar todas
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novoa
 */

class Stats {

    /**
     * Identificador del proyecto asociado
     * @var integer
     */
    private $id_project;

    /**
     * Numero de tareas completadas del proyecto
     * @var integer
     */
    private $num_tasks_completed;

    /**
     * Numero de tareas pendientes del proyecto
     * @var integer
     */
    private $num_tasks_pending;

    /**
     * Constructor de Stats
     * @param integer $id_project Identificador asociado al proyectp
     */
    public function __construct($id_project) {
        $this->id_project = $id_project;;
        $this->num_tasks_completed = 0;
        $this->num_tasks_pending = 0;    
    }

    /**
     * Muestra el identificador del proyecto
     * @return int Identificador del proyecto asociado a las estadisticas
     */
    public function getIdProject() {
        return $this->id_project;
    }

    /**
     * Muestra el numero de tareas completadas del proyecto
     * @return int Numero de tareas completadas del proyecto
     */
    public function getNumTasksCompleted() {
        return $this->num_tasks_completed;
    }

    /**
     * Muestra el numero de tareas pendientes/sin completar del proyecto
     * @return int Numero de tareas sin completar del proyecto
     */    
    public function getNumTasksPending() {
        return $this->num_tasks_pending;
    }

    /**
     * Incrementa el numero de tareas completadas del proyecto
     * @return void 
     */
    public function incrementNumTasksCompleted() {
        $this->num_tasks_completed += 1;
    }

    
    /**
     * Incrementa el numero de tareas pendientes del proyecto
     * @return void 
     */
    public function incrementNumTasksPending() {
        $this->num_tasks_pending += 1;
    }

    
    /**
     * Decrementa el numero de tareas completadas del proyecto
     * @return void 
     */
    public function decrementNumTasksCompleted() {
        $this->num_tasks_completed -= 1;
    }

    
    /**
     * Decrementa el numero de tareas pendientes del proyecto
     * @return void 
     */
    public function decrementNumTasksPending() {
        $this->num_tasks_pending -= 1;
    }

    /**
     * Obtiene el numero total de tareas del proyecto
     * @return int Numero total de tareas que tiene el proyecto
     */
    public function totalTasks () {
        return ($this->num_tasks_completed + $this->num_tasks_pending);
    }

    /**
     * Calcula el procentaje de tareas completadas del proyecto
     * @return int Valor entre 0-100% que representa el porcentaje de tareas completadas
     */
    public function calculatePercent () {
        return (integer)(($this->num_tasks_completed * 100)/$this->totalTasks());
    }
}

?>