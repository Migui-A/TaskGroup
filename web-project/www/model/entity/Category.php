<?php

require_once(__DIR__."/../../core/ValidationException.php");
require_once(__DIR__."/../../core/I18n.php");

/**
 * Category.php
 * 
 * Entidad que representa las categorías de los proyectos.
 * 
 * Validaciones:
 *  - name: obligatoria, longitud > 0 y <= 100
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */

class Category {

    /**
     * Identificador único de la categoría
     * @var int
     */
    private $id;

    /**
     * Nombre de la categoría
     * @var string
     */
    private $name;

    /**
     * Constructor de Category
     * @param int|null $id Identificador de la categoría
     * @param string|null $name Nombre de la categoría
     */
    public function __construct($id = null, $name = null) {
        $this->id = $id;
        $this->name = $name;
    }

    /**
     * Devuelve el ID de la categoría
     * @return int|null
     */
    public function getId() {
        return $this->id;
    }

    /**
     * Devuelve el nombre de la categoría
     * @return string|null
     */
    public function getName() {
        return $this->name;
    }

    /**
     * Establece el nombre de la categoría
     * @param string $name
     */
    public function setName($name) {
        $this->name = $name;
    }

    /**
     * Valida los atributos de la categoría
     * @throws ValidationException
     */
    public function checkAttributes() {
        $errors = array();

        if ($this->name === null || strlen($this->name) === 0 || strlen($this->name) > 100) {
            $errors['name'] = i18n("category_name_length_invalid") ?? "El nombre de la categoría debe tener entre 1 y 100 caracteres.";
        }

        if (count($errors) > 0) {
            throw new ValidationException($errors, "Category is not valid");
        }
    }
}

?>
