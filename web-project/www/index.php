<?php
/**
 * index.php
 * 
 * Punto de entrada unico para la aplicacion web TaskGroup.
 * 
 * Cada ve que queramos realizar una acción (p.e. autentificarse, ver proyecto, ver tareas, añadir tareas,...)
 * pasaremos por este archivo que se encargará de redirigir la petición al controlador adecuado.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */


// Acciones por defecto si no se reciven parámetros
define("DEFAULT_CONTROLLER", "user");
define("DEFAULT_ACTION", "index");

/**
 * Punto de entrada de la aplicación
 * Se encargará de realizar el ruteo de las peticiones a los controladores adecuados.
 * @return void
 */
function run () {
    try {

        $controllerName = isset($_GET["controller"]) ? $_GET["controller"] : DEFAULT_CONTROLLER;
        $action = isset($_GET["action"]) ? $_GET["action"] : DEFAULT_ACTION;

        $controller = loadController($controllerName);

        $controller->$action();
    } catch (Exception $e) {
        die("An exception ocurred during the action procesing...".$e->getMessage());
    }

}

/**
 * Carga el controlador solicitado
 * @param mixed $controllerName El nombre del controlado a cargar
 * @return object El controlador deseado
 */
function loadController ($controllerName) {

    // Obtener el nombre de la clase del controlador
    $controllerClassName = getControllerClassName($controllerName);

    // importamos la clase del controlador deseado (p.e. /controller/UserController.php)
    require_once(__DIR__ ."/controller/".$controllerClassName.".php");

    return new $controllerClassName();  // Creamos instancia
}

/**
 * Obtiene el nombre de la clase del controlador
 * @param mixed $controllerName Nombre incompleto del controlador (p.e. user)
 * @return string Nombre del controlador (p.e. UserController)
 */
function getControllerClassName ($controllerName) {
    return strtoupper(substr($controllerName, 0, 1)).substr($controllerName, 1)."Controller";
}

run();

?>