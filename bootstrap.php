<?php
/**
 * Punto de arranque: carga la configuración, el autoload y la conexión.
 */
require_once __DIR__ . '/autoload.php';

use StockMaster\Config\Conexion;

$config = require __DIR__ . '/../config/config.php';
date_default_timezone_set($config['zona_horaria']);
Conexion::configurar($config['db']);

return $config;
