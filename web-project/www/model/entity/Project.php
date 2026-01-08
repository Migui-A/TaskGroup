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
     * Creador del proyecto
     * @var integer
     */
    private $creator;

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
     * Categoría del proyecto
     * @var integer
     */
    private $category_id;

    /**
     * Contructor de proyecto
     * @param string $name Nombre del proyecto
     * @param string $description Descripcion del proyecto
     * @param integer $id Identificador del proyecto
     * @param integer $creator Creador del proyecto
     * @param integer $category_id Categoría del proyecto
     */
    public function __construct($id = NULL, $creator = NULL, $name = NULL, $description = NULL, $category_id = NULL) {
        $this->id = $id;
        $this->creator = $creator;
        $this->name = $name;
        $this->description = $description;
        $this->category_id = $category_id;
    }

    /**
     * Obtiene el ID del proyecto
     * @return int Identificador del proyecto
     */
    public function getId() {
        return $this->id;
    }

    /**
     * Obtiene el creador del proyecto
     * @return int Identificador del usuario que ha creado el proyecto
     */
    public function getCreator() {
        return $this->creator;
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
     * Obtiene la categoría del proyecto
     * @return int Identificador de la categoría
     */
    public function getCategoryId() {
        return $this->category_id;
    }

    /**
     * Cambia el creador del proyecto
     * @param mixed $creator Nuevo identificador del creador
     * @return void
     */
    public function setCreator($creator) {
        $this->creator = $creator;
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
     * Cambia la categoría del proyecto
     * @param int $category_id Nueva categoría
     * @return void
     */
    public function setCategoryId($category_id) {
        $this->category_id = $category_id;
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

        // VARCHAR(500)
        $this->setDescription(trim($this->getDescription()));
        if ($this->description !== NULL && strlen($this->description) > 500) {
            $errors["description"] = i18n("project_description_length_invalid");
        }

        // INTEGER NOT NULL
        if ($this->category_id === NULL || !is_int($this->category_id) || $this->category_id <= 1  || $this->category_id >= 5) {
            $errors["category_id"] = i18n("project_category_invalid");
        }

        if (count($errors) > 0) {       // Si hay errores, se lanza una excepción con ellos
            throw new ValidationException($errors, "Project is not valid");
        }
    }
}

?>