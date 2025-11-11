<?php

require_once(__DIR__."/../../core/DBConnection.php");
require_once(__DIR__."/../entity/Project.php");


class ProjectDAO {

    /**
     * Instancia de la DB
     * @var PDO
     */
    private $db;

    /**
     * Constructor del Project DAO
     */
    public function __construct() {
        $this->db = DBConnection::getInstance();
    }

    public function create ($name, $description) {
        $prepared_statement = $this->db->prepare("INSERT INTO project (name, description) VALUES (?, ?)");
        $prepared_statement->execute(array($name, $description));
    }

    public function delete ($id) {
        $prepared_statement = $this->db->prepare("DELETE FROM project WHERE id = ?");
        $prepared_statement->execute(array($id));
    }

}


?>