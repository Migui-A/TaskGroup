<?php

/**
 * DBConnection.php
 * 
 * Clase encargada de gestionar la conexión a la base de datos.
 * 
 * Será una clase singleton para asegurar que solo existe una única conexión a la base de datos en toda la aplicación.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */

class DBConnection {

    /**
     * Host a alojar la DB (localhost)
     * @var string
     */
    private static $dbhost = "127.0.0.1"; 

    /**
     * Nombre de la DB
     * @var string
     */
    private static $dbname = "taskgroup";

    /**
     * Usuario creado para acceder a la DB
     * @var string
     */
    private static $dbuser = "admin";

    /**
     * Password asignada al usaurio para el acceso a la DB
     * @var string
     */
    private static $dbpass = "adminpass";

    /**
     * Instancia singleton de la conexión a la DB
     * @var PDO
     */
    private static $dbsingleton = null;

    /**
     * Obtiene la instancia de la DB
     * @return PDO Instancia de la conexión a la DB
     */
    public static function getInstance() {
        // Si no existe la instancia, la creamos
        if (self::$dbsingleton == null) {
            self::$dbsingleton = new PDO(
                "mysql:host=".self::$dbhost.";dbname=".self::$dbname.";charset=utf8",   
                self::$dbuser,
                self::$dbpass,
                array(
                    PDO::ATTR_EMULATE_PREPARES => false,            
				    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION     // Lanzar excepciones en errores
                )
            );
        }
        return self::$dbsingleton;
    }
}

?>