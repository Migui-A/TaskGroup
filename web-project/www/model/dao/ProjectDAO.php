<?php

require_once(__DIR__ . "/../../core/DBConnection.php");
require_once(__DIR__ . "/../entity/Project.php");

/**
 * ProjectDAO.php
 * * Esta clase tiene la responsabilidad de nexo entre la entidad Project y la base de datos.
 * * Realizará operaciones de inserción, borrado o consultas en la base de datos, a traves de unos parametros que se le 
 * pasarán como argumentos.
 * * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */

class ProjectDAO
{

    private $db;

    public function __construct()
    {
        $this->db = DBConnection::getInstance();
    }

    /**
     * Añade un proyecto a la base de datos, ahora con categoría opcional
     * @param string $name Nombre del proyecto
     * @param string $description Descripción del proyecto
     * @param int|null $category_id ID de la categoría (opcional, puede ser NULL)
     * @return int ID del proyecto insertado
     */
    public function create($creator, $name, $description, $category_id = null)
    {
        $prepared_statement = $this->db->prepare(
            "INSERT INTO project (creator, name, description, category_id) VALUES (?, ?, ?, ?)"
        );
        $prepared_statement->execute(array(
            $creator,
            $name,
            $description,
            $category_id // Puede ser NULL
        ));
        return (int) $this->db->lastInsertId();
    }

    /**
     * Obtiene un proyecto por su ID
     * @param int $id
     * @return array|null
     */
    public function get($id)
    {
        $prepared_statement = $this->db->prepare("SELECT * FROM project WHERE id = ?");
        $prepared_statement->execute(array($id));
        return $prepared_statement->fetch(PDO::FETCH_ASSOC);
    }
    

    public function delete($id)
    {
        $prepared_statement = $this->db->prepare("DELETE FROM project WHERE id = ?");
        $prepared_statement->execute(array($id));
    }

}
?>