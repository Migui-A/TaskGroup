<?php

require_once(__DIR__ . "/../BaseREST.php");
require_once(__DIR__ . "/../URIDispatcher.php");
require_once(__DIR__ . "/../../model/dao/CategoryDAO.php");

/**
 * CategoryREST.php
 * 
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

class CategoryREST extends BaseREST {

    private $categoryDAO;

    public function __construct() {
        parent::__construct();
        $this->categoryDAO = new CategoryDAO();
    }

    /**
     * Obtiene todas las categorías disponibles
     * @return void
     */
    public function getAll() {
        try {
            $categories = $this->categoryDAO->getAll();
            
            header('Content-Type: application/json');
            header($_SERVER['SERVER_PROTOCOL'].' 200 OK');
            echo json_encode(['categories' => $categories]);
        } catch (Exception $e) {
            parent::sendError(500, 'An error occurred while fetching categories');
        }
    }
}

$categoryREST = new CategoryREST();

// RUTAS DISPONIBLES para categorías
URIDispatcher::getInstance()
    ->map('GET', 'dashboard/categories', array($categoryREST, 'getAll'));

?>