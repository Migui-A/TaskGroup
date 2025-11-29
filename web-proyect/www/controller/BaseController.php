<?php

    require_once(__DIR__ ."/../core/ViewManager.php");
    require_once(__DIR__ ."/../model/entity/User.php");

    /**
     * BaseController.php
     * 
     * BaseController es la clase base que van a heredar todos los controladores.
     * 
     * Contendrá una instancia de ViewManager que será accesible a todos los controladores hijos, junto una 
     * instancia del usuario que se conecta.
     * 
     * Authors: Miguel Ángel Seara Losada & David Simón Novóa
     */

    class BaseController {

        /**
         * Instancia de View Manager para las clases heredadas 
         * @var ViewManager
         */
        protected $view;

        /**
         * Usuario que está en uso actualmente
         * @var User
         */
        protected $currentUser;

        public function __construct() {
            $this->view = ViewManager::getInstance();       // Crea la unica instancia que tendremos de ViewManager

            if (session_status() == PHP_SESSION_NONE) {
                session_start();        // Inicia una sesion si no esta activa
            }

            if(isset($_SESSION["currentuser"])) {
                // Asigna un nuevo usuario actual a partir del ID del usuario (clave)
                $this->currentUser = new User($_SESSION["currentuser"]);
            }
        }

        /**
         * Determina si la petición actual es una petición AJAX
         * @return bool True si es una petición AJAX, false en caso contrario
         */
        protected function isAjax() {
            return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        }

        /**
         * Crea una respuesta JSON a enviar
         * @param mixed $success Estado de exito o fracaso
         * @param mixed $message Mensaje acompañanante al estado
         * @param mixed $data Datos opcionales que se quieran enviar
         * @return never
         */
        protected function jsonResponse($success, $message, $data = null) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => $success,
                'message' => $message,
                'data' => $data
            ]);
            die();
        }
    }

?>