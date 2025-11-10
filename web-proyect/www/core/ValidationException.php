<?php
/**
 * ValidationException.php
 * 
 * Excepción de validación donde se lanzará si antes de insertar una nueva enttidad (User, Poryect, Task,...) no supera las
 * validaciones establecidas.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */


class ValidationException extends Exception {
    /**
     * Array donde estarán los errores
     * @var mixed
     */
    private $errors = array();

    /**
     * Constructor de la excepción
     * @param array $errors Array de errores a pasar
     * @param mixed $msg Mensaje que se visualizará. Si no se le pasa tendrá valor por defecto nulo
     */
    public function __construct(array $errors, $msg=NULL) {
        parent::__construct($msg);
        $this->errors = $errors;
    }

    /**
     * Obtiene lista de errores
     * @return array Lista de erorres
     */
    public function getErrors() {
        return $this->errors;
    }
}
?>