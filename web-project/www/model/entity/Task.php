<?php

require_once(__DIR__."/../../core/ValidationException.php");
require_once(__DIR__."/../../core/I18n.php");

/**
 * Task.php
 * 
 * Entidad que representa las tareas que hay dentro de un proyecto.
 * 
 * Contará con un id referencia al proyecto asociado, junto al usuario del proyecto que debe realizar la tarea, 
 * el nombre, estado de la tarea y prioridad.
 * 
 * Validaciones:
 *  - name: obligatoria, longitud > 0 y <= 150
 *  - priority: entero entre 1 y 3 (1=baja,2=media,3=alta)
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novoa
 */

class Task {

    /**
     * Identificador único de la tarea
     * @var integer
     */
    private $id;

    /**
     * Identificador asociado al proyecto al que pertenece
     * @var integer
     */
    private $id_project;

    /**
     * Identificador único asociado al usuario que perteneciente al proyecto que realiza la tarea
     * @var integer
     */
    private $id_user;

    /**
     * Nombre de la tarea
     * @var string
     */
    private $name;

    /**
     * Estado de la tarea (0 = pendiente, 1 = resuelta)
     * @var bool|int
     */
    private $state;

    /**
     * Prioridad de la tarea (1 = baja, 2 = media, 3 = alta)
     * @var int
     */
    private $priority;

    /**
     * Constructor de Task
     * @param integer $id Identificador de la tarea
     * @param integer $id_project Identificador del proyecto
     * @param integer $id_user Identificador del usuario
     * @param string $name Nombre de la tarea
     * @param bool|int $state Estado de la tarea (0/1). Por defecto 0 (pendiente)
     * @param int $priority Prioridad (1..3). Por defecto 2 (media)
     */
    public function __construct($id = NULL, $id_project = NULL, $id_user = NULL, $name = NULL, $state = 0, $priority = 2) {
        $this->id = $id;
        $this->id_project = $id_project;
        $this->id_user = $id_user;
        $this->name = $name;
        $this->state = $state;
        $this->priority = (int)$priority;
    }

    /**
     * Muestra el ID de la tarea
     * @return int ID de la tarea
     */
    public function getId() {
        return $this->id;
    }

    /**
     * Muestra el ID del proyecto asociado
     * @return int ID del proyecto al que está asociado
     */
    public function getId_project() {
        return $this->id_project;
    }

    /**
     * Muestra el ID del usuario
     * @return int ID del usuario que está asociado a la tarea
     */
    public function getId_user() {
        return $this->id_user;
    }

    /**
     * Modifica el usuario asignado de la tarea
     * @return void
     */
    public function setId_user($id_user) {
        $this->id_user = $id_user;
    }

    /**
     * Muestra el nombre de la tarea
     * @return string Nombre de la tarea
     */    
    public function getName() {
        return $this->name;
    }

    /**
     * Modifica el nombre de la tarea
     * @return void
     */
    public function setName($name) {
        $this->name = $name;
    }

    /**
     * Muestra el estado de la tarea
     * @return int estado de la tarea (0 o 1)
     */
    public function isState() {
        return $this->state;
    }

    /**
     * Modifica el estado de la tarea
     * @param bool|int $state Estado de la tarea 
     * @return void
     */
    public function setState ($state) {
        $this->state = $state;
    }

    /**
     * Devuelve la prioridad
     * @return int Prioridad (1..3)
     */
    public function getPriority() {
        return $this->priority;
    }

    /**
     * Establece la prioridad
     * @param int $priority Prioridad (1..3)
     * @return void
     */
    public function setPriority($priority) {
        $this->priority = (int)$priority;
    }

    /**
     * Función para comprobar los atributos de Task
     * @throws ValidationException Excepción que se lanza si hay algún atributo que no cumple las validaciones
     * @return void
     */
    public function checkAttributes() {
        $errors = array();
     
        // VARCHAR(150) NOT NULL
        if ($this->name === NULL || strlen($this->name) <= 0 || strlen($this->name) > 150) {
            $errors["name"] = i18n("task_name_length_invalid");
        }

        // PRIORIDAD: 1..3
        if (!is_int($this->priority) && !ctype_digit((string)$this->priority)) {
            $errors["priority"] = i18n("task_priority_invalid");
        } else {
            $p = (int)$this->priority;
            if ($p < 1 || $p > 3) {
                $errors["priority"] = i18n("task_priority_invalid_range") ?? "La prioridad debe ser 1 (baja), 2 (media) o 3 (alta).";
            }
        }

        if (count($errors) > 0) {
            throw new ValidationException($errors, "Task is not valid");
        }
    }
}

?>
