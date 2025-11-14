<?php

require_once(__DIR__."/../../core/ValidationException.php");


/**
 * Project.php
 * 
 * Entidad que representara un proyecto en la aplicacion.
 * 
 * En un proyecto se identifica a partir de un identificar unico de cada proyecto, junto una descripción y un nombre que tendra.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

class Project {

    /**
     * Identificador único del proyecto
     * @var integer
     */
    private $id;

    /**
     * Nombre del proyecto
     * @var string
     */
    private $name;

    /**
     * Descripción del proyecto
     * @var string
     */
    private $description;

    /**
     * Contructor de proyecto
     * @param string $name Nombre del proyecto
     * @param string $description Descripcion del proyecto
     * @param integer $id Identificador del proyecto
     */
    public function __construct($id = NULL, $name = NULL, $description = NULL) {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
    }

    /**
     * Obtiene el ID del proyecto
     * @return int Identificador del proyecto
     */
    public function getId() {
        return $this->id;
    }

    /**
     * Muestra el nombre del proyecto
     * @return string Nombre del proyecto
     */
    public function getName() {
        return $this->name;
    }

    /**
     * Muestra la descripción del proyecto
     * @return string
     */
    public function getDescription() {
        return $this->description;
    }

    /**
     * Cambia el nombre del proyecto
     * @param mixed $name Nuevo nombre del proyecto
     * @return void
     */
    public function setName($name) {
        $this->name = $name;
    }

    /**
     * Cambia la descripcion del proyecto
     * @param mixed $description Nueva descripción
     * @return void
     */
    public function setDescription($description) {
        $this->description = $description;
    }


    /**
     * Comprueba los atributos de pproyecto
     * @throws \ValidationException Excepcion que se lanza si alguno de los atributos no cumple con los requisitos
     * @return void
     */
    public function checkAttributes() {
        $errors = array();
        
        if (strlen($this->name) <= 0 || strlen($this->name) > 150) {
            $errors["name"] = "name length not valid";
        }

        if (strlen($this->description) <= 0 || strlen($this->description) > 500) {
            $errors["description"] = "description length not valid";
        }

        if (count($errors) > 0) {
            throw new ValidationException($errors, "User is not valid");
        }
    }
}

?>