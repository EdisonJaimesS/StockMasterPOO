<?php
/**
 * Controlador frontal (API JSON) de StockMaster POO.
 * Las vistas del prototipo pueden llamar a estas acciones con fetch():
 *   POST api.php?accion=login            {correo, clave}
 *   GET  api.php?accion=productos        [&nombre=..&categoria=..]
 *   GET  api.php?accion=stockBajo
 *   POST api.php?accion=entrada          {id, cantidad}
 *   POST api.php?accion=abrirCaja        {monedas, billetes}
 *   POST api.php?accion=venta            {metodo, items:[{id, cantidad, mayorista}]}
 *   POST api.php?accion=gasto            {nombre, descripcion, metodo, total, tipo, factura}
 *   POST api.php?accion=cerrarCaja       {monedas, billetes, observacion}
 *   GET  api.php?accion=reporte&desde=YYYY-MM-DD&hasta=YYYY-MM-DD[&categoria=..]
 */
$config = require __DIR__ . '/../src/bootstrap.php';

use StockMaster\Enums\MetodoPago;
use StockMaster\Enums\TipoGasto;
use StockMaster\Excepciones\AutenticacionException;
use StockMaster\Excepciones\ValidacionException;
use StockMaster\Repositorios\ProductoRepositorio;
use StockMaster\Servicios\AutenticacionServicio;
use StockMaster\Servicios\CajaServicio;
use StockMaster\Servicios\GastoServicio;
use StockMaster\Servicios\InventarioServicio;
use StockMaster\Servicios\ReporteServicio;
use StockMaster\Servicios\VentaServicio;

session_start();
header('Content-Type: application/json; charset=utf-8');

$datos = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$accion = $_GET['accion'] ?? '';

/** Exige sesión iniciada; si $soloAdmin es true, exige rol Admin. */
function exigirSesion(bool $soloAdmin = false): void
{
    if (empty($_SESSION['usuario'])) {
        throw new AutenticacionException('Debe iniciar sesión.');
    }
    if ($soloAdmin && $_SESSION['usuario']['rol'] !== 'Admin') {
        throw new AutenticacionException('Solo el administrador puede realizar esta acción.');
    }
}

function responder(mixed $datos, int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function productoComoArreglo($p): array
{
    return [
        'id' => $p->getId(), 'nombre' => $p->getNombre(), 'stock' => $p->getStock(),
        'stockMinimo' => $p->getStockMinimo(), 'precio' => $p->precioVenta(),
        'precioMayor' => $p->precioMayorista(), 'stockBajo' => $p->tieneStockBajo(),
    ];
}

try {
    switch ($accion) {
        case 'login':
            $u = (new AutenticacionServicio())->iniciarSesion($datos['correo'] ?? '', $datos['clave'] ?? '');
            $_SESSION['usuario'] = ['id' => $u->getId(), 'nombre' => $u->getNombreCompleto(), 'rol' => $u->getRol()->value];
            responder(['ok' => true, 'usuario' => $_SESSION['usuario']]);

        case 'productos':
            exigirSesion();
            $lista = (new ProductoRepositorio())->buscar($_GET['nombre'] ?? null, isset($_GET['categoria']) ? (int) $_GET['categoria'] : null);
            responder(array_map('productoComoArreglo', $lista));

        case 'stockBajo':
            exigirSesion();
            responder(array_map('productoComoArreglo', (new InventarioServicio())->alertasStockBajo()));

        case 'entrada':
            exigirSesion(true);
            $p = (new InventarioServicio())->registrarEntrada((int) $datos['id'], (int) $datos['cantidad']);
            responder(['ok' => true, 'producto' => productoComoArreglo($p)]);

        case 'abrirCaja':
            exigirSesion();
            (new CajaServicio())->abrir($_SESSION['usuario']['id'], (float) $datos['monedas'], (float) $datos['billetes']);
            responder(['ok' => true]);

        case 'venta':
            exigirSesion();
            $venta = (new VentaServicio())->registrarVenta(MetodoPago::from($datos['metodo']), $datos['items'] ?? []);
            responder(['ok' => true, 'id' => $venta->getId(), 'total' => $venta->total()]);

        case 'gasto':
            exigirSesion();
            $g = (new GastoServicio($config['factura_sin_asignar']))->registrar($datos['nombre'], $datos['descripcion'] ?? '',
                MetodoPago::from($datos['metodo']), (float) $datos['total'], TipoGasto::from($datos['tipo']),
                isset($datos['factura']) ? (int) $datos['factura'] : null);
            responder(['ok' => true, 'id' => $g->getId()]);

        case 'cerrarCaja':
            exigirSesion();
            $diferencia = (new CajaServicio())->cerrar((float) $datos['monedas'], (float) $datos['billetes'], $datos['observacion'] ?? null);
            session_destroy();
            responder(['ok' => true, 'diferencia' => $diferencia]);

        case 'reporte':
            exigirSesion(true);
            responder((new ReporteServicio())->ventasPorProducto($_GET['desde'], $_GET['hasta'], isset($_GET['categoria']) ? (int) $_GET['categoria'] : null));

        default:
            responder(['ok' => false, 'error' => 'Acción no válida.'], 404);
    }
} catch (AutenticacionException $e) {
    responder(['ok' => false, 'error' => $e->getMessage()], 401);
} catch (ValidacionException | ValueError $e) {
    responder(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log($e);
    responder(['ok' => false, 'error' => 'Error interno del servidor.'], 500);
}
