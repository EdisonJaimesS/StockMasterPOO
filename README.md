# StockMaster POO

Transcripción a Programación Orientada a Objetos (PHP 8.3) del prototipo StockMaster,
sistema de inventario, ventas y caja para La Tienda de Juancho (Los Pinos, Cúcuta).

## Requisitos
- XAMPP con PHP 8.1 o superior (probado con PHP 8.3) y MariaDB/MySQL.
- Base de datos `inventory` importada desde `database/inventory.sql`.

## Instalación
1. Copiar la carpeta `stockmaster-poo` en `C:\xampp\htdocs\`.
2. Encender Apache y MySQL en el panel de XAMPP.
3. Importar `database/inventory.sql` en phpMyAdmin dentro de la base `inventory`
   (si ya existe por el prototipo, no es necesario).
4. Revisar usuario y contraseña de la base en `config/config.php`.
5. Probar la API: `http://localhost/stockmaster-poo/public/api.php?accion=productos`
   (requiere iniciar sesión con `accion=login`).

## Pruebas de aceptación
Desde la carpeta del proyecto:

    C:\xampp\php\php.exe tests\PruebasAceptacion.php

Las pruebas crean una base temporal `inventory_pruebas`, así que no modifican los datos reales.

## Estructura
- `src/Modelos`: entidades (Producto, Venta, DetalleVenta, Caja, Usuario, Factura, Gasto, Categoria, Proveedor).
- `src/Repositorios`: acceso a datos con sentencias preparadas.
- `src/Servicios`: reglas de negocio y transacciones.
- `src/Enums`, `src/Excepciones`, `src/Config`: tipos, errores y conexión.
- `public/api.php`: controlador frontal (JSON).
- `tests/PruebasAceptacion.php`: 23 pruebas de los criterios de aceptación.
