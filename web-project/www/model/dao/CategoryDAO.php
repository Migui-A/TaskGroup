<?php

require_once(__DIR__ . "/../../core/DBConnection.php");
require_once(__DIR__ . "/../entity/Category.php");

/**
 * CategoryDAO.php
 * 
 * Clase que sirve de nexo entre la entidad Category y la base de datos.
 * Permite crear, obtener y listar categorías.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */
class CategoryDAO {

    /**
     * Instancia de la DB
     * @var PDO
     */
    private $db;

    /**
     * Constructor
     */
    public function __construct() {
        $this->db = DBConnection::getInstance();
    }

    /**
     * Crea una nueva categoría
     * @param string $name Nombre de la categoría
     * @return int ID de la categoría creada
     */
    public function create($name) {
        $stmt = $this->db->prepare("INSERT INTO category (name) VALUES (?)");
        $stmt->execute([$name]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Obtiene una categoría por su ID
     * @param int $id
     * @return array|null
     */
    public function get($id) {
        $stmt = $this->db->prepare("SELECT * FROM category WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene todas las categorías
     * @return array
     */
    public function getAll() {
        $stmt = $this->db->prepare("SELECT id, name FROM category"); 
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

}

?>
