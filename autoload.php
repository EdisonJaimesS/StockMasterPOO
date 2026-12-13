<?php
/**
 * Cargador automático de clases (estilo PSR-4).
 * El espacio de nombres StockMaster\ corresponde a la carpeta src/.
 * Ejemplo: StockMaster\Modelos\Producto -> src/Modelos/Producto.php
 */
spl_autoload_register(function (string $clase): void {
    $prefijo = 'StockMaster\\';
    if (strncmp($clase, $prefijo, strlen($prefijo)) !== 0) {
        return;
    }
    $relativa = substr($clase, strlen($prefijo));
    $archivo = __DIR__ . '/' . str_replace('\\', '/', $relativa) . '.php';
    if (is_file($archivo)) {
        require_once $archivo;
    }
});
