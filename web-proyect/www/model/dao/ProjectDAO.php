<?php

require_once(__DIR__."/../../core/DBConnection.php");
require_once(__DIR__."/../entity/Project.php");
require_once(__DIR__."/MembershipDAO.php");

/**
 * ProjectDAO.php
 * 
 * Esta clase tiene la responsabilidad de nexo entre la entidad Project y la base de datos.
 * 
 * Realizará operaciones de inserción, borrradp o consultas en la base de datos, a traves de unos parametros que se le 
 * pasarán como argumentos.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */

class ProjectDAO {

    /**
     * Instancia de la DB
     * @var PDO
     */
    private $db;

    private $membershipDAO;

    /**
     * Constructor del Project DAO
     */
    public function __construct() {
        $this->db = DBConnection::getInstance();
        $this->membershipDAO = new MembershipDAO();
    }

    /**
     * Añade una fila Project nueva a la base de datos
     * @param mixed $name Nombre del proyecto a insertar.
     * @param mixed $description Descripción del proyecto a insertar
     * @return int El Identificador que se asignó a dicho proyecto
     */
    public function create ($name, $description) {
        $prepared_statement = $this->db->prepare("INSERT INTO project (name, description) VALUES (?, ?)");
        $prepared_statement->execute(array($name, $description));
        return (int) $this->db->lastInsertId();
    }

    /**
     * Obtiene un proyecto de la base de datos.
     * @param mixed $id Identificador del proyecto
     * @return mixed Array asociativo que contendrá la tupla obtenida
     */
    public function get ($id) {
        $prepared_statement = $this->db->prepare("SELECT * FROM project WHERE id = ?");
        $prepared_statement->execute(array($id));
        return $prepared_statement->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Borra un proyecto de la base de datos
     * @param mixed $id Identifiador asociado al proyecto
     * @return void
     */
    public function delete ($id) {
        $prepared_statement = $this->db->prepare("DELETE FROM project WHERE id = ?");
        $prepared_statement->execute(array($id));
        $this->membershipDAO->deleteProyect($id);
    }

}


?>