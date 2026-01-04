<?php

/**
 * URIDispatcher.php
 * 
 * Clase que implementa un despachador de URIs para una API REST,
 * permitiendo mapear rutas y métodos HTTP a callbacks y endpoints específicos,
 * así como gestionar peticiones CORS.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */


class URIDispatcher {

    private static $uri_dispatcher = null;

    /**
     * Opción CORS
     * @var bool
     */
    private $cors;

    /**
     * Origen permitido para peticiones CORS
     * @var string
     */
    private $allowedOrigin;

    /**
     * Cabeceras HTTP permitidas en la solicitud CORS
     * @var string
     */
    private $allowedRequestHeaders;

    /**
     * Mapa de patrones y rutas asociadas con callbacks
     * @var array
     */
    private $mapper;

    /**
     * Obtiene la instancia del mapeador de URIs
     * @return URIDispatcher
     */
    public static function getInstance() {
        if (self::$uri_dispatcher == null) {        // Crea una nueva instancia si no existe
            self::$uri_dispatcher = new URIDispatcher();
        }
        return self::$uri_dispatcher;   // Devuelve la instancia
    }

    /**
     * Constructor del URIDispatcher
     */
    private function __construct() {
        $this->cors = false;
        $this->mapper = array();
    }


    /**
     * Activa la opción CORS (Cross-Origin Resource Sharing)
     * @param mixed $allowedOrigin Origen permitido por el servidor
     * @param mixed $allowedRequestHeaders Cabeceras permitidas en la solicitud
     * @return void
     */
    public function enableCORS($allowedOrigin, $allowedRequestHeaders) {
        $this->cors = true;
        $this->allowedOrigin = $allowedOrigin;
        $this->allowedRequestHeaders = $allowedRequestHeaders;
    }

    /**
     * Añade al mapa una request HTTP para invocar al callback
     * @param mixed $http_method Método HTTP (GET, POST, PUT, DELETE,...)
     * @param mixed $url_pattern Patrón de la URL a mapear (Ej: /user/$2/posts/$1)
     * @param mixed $callback Función callback que se ejecutará cuando se asocie el patrón
     * @param mixed $parse_json_input Indica si se debe parsear el input JSON y pasarlo como parámetro al callback
     * @return static True si se ha añadido correctamente, false en caso contrario
     */
    public function map ($http_method, $url_pattern, $callback,
        $parse_json_input = true) {

        array_push($this->mapper, array(
            'http_method' => $http_method,
            'url_pattern' => $url_pattern,
            'callback' => $callback,
            'parse_json_input' => $parse_json_input
        ));    
        return $this;
    }

    /**
     * Despacha una petición HTTP
     * @return bool True si ha conseguido hacer match y despachar(atendió) la petición, false en caso contrario
     */
    public function dispatchRequest() {
        $dispatchAsCORS = false;
        $allowedMethods = array();      // 

        foreach ($this->mapper as $mapping) {       // Para cada mapeo
            $parameters = array();
            if ($this->matchRequest($mapping['http_method'], $mapping['url_pattern'],
             $parameters)) {        // Si se ha asociado la petición al patrón

                if ($this->cors === true && $_SERVER['REQUEST_METHOD'] == 'OPTIONS') {      // Si es petición CORS 
                    $dispatchAsCORS = true;
                    array_push($allowedMethods, strtoupper($mapping['http_method']));   // Añadimos OPTIONS a los métodos permitidos
                } else {        // Si no es con OPTIONS

                    if ($mapping["parse_json_input"] && isset($_SERVER['CONTENT_TYPE']) &&
					strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {

						array_push($parameters, json_decode(file_get_contents("php://input")));
					}
					
					if ($this->cors == true) {      // Si CORS esta activo pero no es con OPTIONS, añadimos la cabecera
						header('Access-Control-Allow-Origin: '.$this->allowedOrigin);
					}
					
					call_user_func_array($mapping["callback"], $parameters);    // Invocamos el callback asociado, pasando los parámetros asociados
					return true;
                }
            }
        }

        // Si es petición CORS con OPTIONS, devolvemos las cabeceras correspondientes
        if ($dispatchAsCORS) {
			header('Access-Control-Allow-Origin: '.$this->allowedOrigin);
			header('Access-Control-Allow-Headers:'.$this->allowedRequestHeaders);
			header('Access-Control-Allow-Methods: '.implode(',', $allowedMethods).',OPTIONS');
			return true;
		}
		
		return false;   // En otro caso, no se ha podido despachar la petición
    
    }

    /**
     * Extrae de la petición los valores de una solicitud HTTP 
     * @param mixed $http_method Método HTTP (GET, POST, PUT, DELETE,...)
     * @param mixed $url_pattern Patrón de la URL a mapear (Ej: /user/$2/posts/$1)
     * @param mixed $matched_parameters Parámetros asociados a la petición, reemplazando los placelholders
     * @return bool True si se consiguio asociar la petición al patrón, false en caso contrario
     */
    private function matchRequest($http_method, $url_pattern, &$matched_parameters = array()) {
        /**
         * Extrae la parte de la URL que corresponde con la ruta
         * Por ejemplo:
		 * $_SERVER['REQUEST_URI']: /rest/post/1
		 * $_SERVER['PHP_SELF']: /rest/index.php
		 * basename($_SERVER['PHP_SELF']): index.php
		 */
		$path = substr($_SERVER['REQUEST_URI'],
		strlen($_SERVER['PHP_SELF']) - strlen(basename($_SERVER['PHP_SELF'])) - 1);
		$path = parse_url($path)['path'];

        // Si el método no coincide, o no estamos en CORS, no asociamos
		if ($_SERVER['REQUEST_METHOD'] != strtoupper($http_method) &&       
				($this->cors == false || $_SERVER['REQUEST_METHOD'] != 'OPTIONS')) {
			return false;
		}


		$pathTokens = explode("/", $path);      // Divide la ruta en tokens Ej: /post/1 -> ["", "post", "1"]
		$patternTokens = explode("/", $url_pattern); // Divide el patrón en tokens Ej: /post/$1 -> ["", "post", "$1"]

        // Si el número de tokens no coincide, no asociamos
		if (sizeof($pathTokens) != sizeof($patternTokens)) {
			return false;
		}


		$i = 0;
		$matched_parameters = array();
		for ($i = 0; $i < sizeof($pathTokens); $i++) {      // Para cada token
			// Si no se asocia directamente, miramos si es un placeholder e intentamos asociar (eg: post/$1 -> post/3)
			if ($pathTokens[$i] != $patternTokens[$i]) {
				if (preg_match('/\$([0-9]+?)/', $patternTokens[$i], $matches)==1) {
					$matched_parameters[$matches[1]] = $pathTokens[$i];   // Asociamos el valor del path al placeholder
				} else {
					return false;       // Si no coincide, no asociamos mas
				}
			}
		}

		// Si se han asociado parámetros, los ordenamos por su índice
		if (sizeof($matched_parameters) > 0) {
			ksort($matched_parameters);
		}
		return true;
    }

}

?>