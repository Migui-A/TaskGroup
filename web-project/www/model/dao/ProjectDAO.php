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
    public function create($name, $description, $category_id = null)
    {
        $prepared_statement = $this->db->prepare(
            "INSERT INTO project (name, description, category_id) VALUES (?, ?, ?)"
        );
        $prepared_statement->execute(array(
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
    
    /**
     * Obtiene todos los proyectos en los que participa un usuario, incluyendo el nombre de la categoría.
     * * NOTA: Este método es nuevo y está diseñado para alimentar el dashboard.
     *
     * @param int $userId ID del usuario actual
     * @return array Lista de proyectos (incluyendo el campo 'category_name')
     */
    public function getProjectsByUser($userId)
    {
        $prepared_statement = $this->db->prepare("
            SELECT
                p.*,
                c.name AS category_name
            FROM
                project p
            LEFT JOIN 
                category c ON p.category_id = c.id
            JOIN
                PERTENECE_A pa ON p.id = pa.id_project
            WHERE
                pa.id_user = ?
            ORDER BY 
                p.id DESC
        ");
        $prepared_statement->execute(array($userId));
        return $prepared_statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete($id)
    {
        $prepared_statement = $this->db->prepare("DELETE FROM project WHERE id = ?");
        $prepared_statement->execute(array($id));
    }

}
?>