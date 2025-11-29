<?php

require_once(__DIR__."/../../core/ValidationException.php");
require_once(__DIR__."/../../core/I18n.php");


/**
 * Project.php
 * 
 * Entidad que representara un proyecto en la aplicacion.
 * 
 * En un proyecto se identifica a partir de un identificar unico de cada proyecto, junto una descripción y un nombre que tendra.
 * 
 * Al mismo tiempo, tendrá una serie de restricciones a comprobar antes de operar con los datos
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
     * Comprueba los atributos de proyecto
     * @throws ValidationException Excepcion que se lanza si alguno de los atributos no cumple con los requisitos
     * @return void
     */
    public function checkAttributes() {
        $errors = array();
        
        // VARCHAR(150) NOT NULL
        $this->setName(trim($this->name));
        if ($this->name === NULL || strlen($this->name) <= 0 || strlen($this->name) > 150) {
            $errors["name"] = i18n("project_name_length_invalid");
        }

        // VARCHAR(500) - OPTIONAL
        $this->setDescription(trim($this->getDescription()));
        if ($this->description !== NULL && strlen($this->description) > 500) {
            $errors["description"] = i18n("project_description_length_invalid");
        }

        if (count($errors) > 0) {       // Si hay errores, se lanza una excepción con ellos
            throw new ValidationException($errors, "Project is not valid");
        }
    }
}

?>