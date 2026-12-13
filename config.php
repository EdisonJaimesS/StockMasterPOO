<?php
/**
 * Configuración general de StockMaster (versión orientada a objetos).
 * Ajuste estos valores según su instalación de XAMPP.
 */
return [
    'db' => [
        'host'     => 'localhost',
        'nombre'   => 'inventory',
        'usuario'  => getenv('SM_DB_USUARIO') ?: 'root',
        'clave'    => getenv('SM_DB_CLAVE') ?: '',
        'charset'  => 'utf8mb4',
    ],
    // Factura "Sin Estado" usada por los gastos que no abonan a ninguna factura.
    'factura_sin_asignar' => 1,
    'zona_horaria' => 'America/Bogota',
];
