<?php

/**
 * index.php
 * 
 * Punto de entrada de la API REST.
 * Carga dinámicamente todos los endpoints REST del directorio /endpoint,
 * configura el URIDispatcher y gestiona CORS y el enrutado de peticiones.
 * 
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

try{
	require_once(dirname(__FILE__)."/URIDispatcher.php");

	
	$files_in_script_dir = scandir(__DIR__."/endpoint");		// Obtiene los archivos php de la subcarpeta endpoint
	foreach($files_in_script_dir as $filename) {		// Para cada objeto encontrado

		if (preg_match('/.*REST\\.PHP/', strtoupper($filename))) {	// Si acaba en REST.PHP
			include_once(__DIR__ . "/endpoint/" . $filename);	// Incluimos el php
		}
	}

	
	$dispatcher = URIDispatcher::getInstance();
	
	// activamos la opción CORS
	$dispatcher->enableCORS('*','origin, content-type, accept, authorization');
	
	$dispatched = $dispatcher->dispatchRequest();		// Intentamos despachar la petición actual

	if (!$dispatched) {		// Si no despachamos, error 400
		header($_SERVER['SERVER_PROTOCOL'].' 400 Bad request');
		die("no dispatcher found for this request");
	}

} catch(Throwable $ex) {		// Cualquier otro error desconocido 500
	header($_SERVER['SERVER_PROTOCOL'].' 500 Internal server error');
	header("Content-Type: application/json");
	die(json_encode(array("error" => $ex->getMessage())));
}


?>