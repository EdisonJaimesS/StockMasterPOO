<?php
/**
 * Pruebas de aceptación de StockMaster POO.
 * Crea una base de datos de pruebas (inventory_pruebas) a partir de
 * database/inventory.sql, así la base real no se modifica.
 *
 * Uso:  php tests/PruebasAceptacion.php
 */
require_once __DIR__ . '/../src/autoload.php';

use StockMaster\Config\Conexion;
use StockMaster\Enums\MetodoPago;
use StockMaster\Enums\TipoGasto;
use StockMaster\Excepciones\AutenticacionException;
use StockMaster\Excepciones\StockInsuficienteException;
use StockMaster\Excepciones\ValidacionException;
use StockMaster\Modelos\Factura;
use StockMaster\Modelos\Producto;
use StockMaster\Repositorios\CajaRepositorio;
use StockMaster\Repositorios\FacturaRepositorio;
use StockMaster\Repositorios\ProductoRepositorio;
use StockMaster\Repositorios\UsuarioRepositorio;
use StockMaster\Servicios\AutenticacionServicio;
use StockMaster\Servicios\CajaServicio;
use StockMaster\Servicios\GastoServicio;
use StockMaster\Servicios\InventarioServicio;
use StockMaster\Servicios\ReporteServicio;
use StockMaster\Servicios\VentaServicio;

$config = require __DIR__ . '/../config/config.php';
date_default_timezone_set($config['zona_horaria']);
$db = $config['db'];
$db['nombre'] = 'inventory_pruebas';

// 1. Preparar la base de datos de pruebas
$admin = new PDO("mysql:host={$db['host']};charset=utf8mb4", $db['usuario'], $db['clave'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$admin->exec('DROP DATABASE IF EXISTS inventory_pruebas; CREATE DATABASE inventory_pruebas');
$admin->exec('USE inventory_pruebas');
$admin->exec(file_get_contents(__DIR__ . '/../database/inventory.sql'));
Conexion::configurar($db);

// 2. Mini marco de pruebas
$resultados = [];
function prueba(string $codigo, string $descripcion, callable $fn): void
{
    global $resultados;
    try {
        $fn();
        $resultados[] = [$codigo, $descripcion, 'APROBADA', ''];
    } catch (Throwable $e) {
        $resultados[] = [$codigo, $descripcion, 'FALLIDA', $e->getMessage()];
    }
}
function afirmar(bool $condicion, string $mensaje = 'La condición no se cumplió'): void
{
    if (!$condicion) throw new RuntimeException($mensaje);
}
function esperarExcepcion(string $clase, callable $fn): void
{
    try { $fn(); } catch (Throwable $e) {
        afirmar($e instanceof $clase, 'Se esperaba ' . $clase . ' y llegó ' . $e::class);
        return;
    }
    throw new RuntimeException("Se esperaba la excepción $clase");
}

$auth = new AutenticacionServicio();
$inventario = new InventarioServicio();
$cajas = new CajaServicio();
$ventas = new VentaServicio();
$gastos = new GastoServicio($config['factura_sin_asignar']);
$reportes = new ReporteServicio();
$productos = new ProductoRepositorio();

// ---------- HU01 Iniciar sesión ----------
prueba('CA-01.1', 'Inicia sesión con correo y contraseña correctos', function () use ($auth) {
    $u = $auth->iniciarSesion('correoadmin@gmail.com', '1234');
    afirmar($u->esAdministrador(), 'El usuario debería ser administrador');
});
prueba('CA-01.2', 'Rechaza una contraseña incorrecta', function () use ($auth) {
    esperarExcepcion(AutenticacionException::class, fn () => $auth->iniciarSesion('correoadmin@gmail.com', '9999'));
});
prueba('CA-01.3', 'Cifra la contraseña antigua después del primer ingreso', function () {
    $u = (new UsuarioRepositorio())->buscarPorCorreo('correoadmin@gmail.com');
    afirmar(!$u->claveEnTextoPlano() && $u->verificarClave('1234'), 'La clave no quedó cifrada');
});

// ---------- HU02 Registrar productos ----------
$idCuaderno = 0;
prueba('CA-02.1', 'Registra un producto y calcula su precio de venta', function () use ($inventario, &$idCuaderno) {
    $p = new Producto('Cuaderno 100 hojas', 'Cuaderno cosido', 3000, 1500, 800, 10, 3, 13, 2);
    $idCuaderno = $inventario->registrarProducto($p);
    afirmar($idCuaderno > 0 && $inventario->obtener($idCuaderno)->precioVenta() == 4500, 'Precio esperado 4500');
});
prueba('CA-02.2', 'Rechaza un producto con costo cero', function () {
    esperarExcepcion(ValidacionException::class, fn () => new Producto('X', 'X', 0, 100, 50, 5, 1, 13, 2));
});
prueba('CA-02.3', 'Rechaza un producto con stock negativo', function () {
    esperarExcepcion(ValidacionException::class, fn () => new Producto('X', 'X', 100, 50, 20, -1, 1, 13, 2));
});

// ---------- HU03 Entrada de mercancía ----------
prueba('CA-03.1', 'Una entrada de 5 unidades aumenta el stock de 10 a 15', function () use ($inventario, &$idCuaderno) {
    afirmar($inventario->registrarEntrada($idCuaderno, 5)->getStock() === 15);
});

// ---------- HU05 Caja (antes de abrir) ----------
prueba('CA-05.3', 'No permite vender si la caja no está abierta', function () use ($ventas, &$idCuaderno) {
    esperarExcepcion(ValidacionException::class,
        fn () => $ventas->registrarVenta(MetodoPago::EFECTIVO, [['id' => $idCuaderno, 'cantidad' => 1]]));
});
prueba('CA-05.1', 'Abre la caja con el conteo inicial de $50.000', function () use ($cajas) {
    afirmar($cajas->abrir(1, 10000, 40000)->getEfectivoEsperado() == 50000);
});
prueba('CA-05.2', 'No permite abrir una segunda caja al mismo tiempo', function () use ($cajas) {
    esperarExcepcion(ValidacionException::class, fn () => $cajas->abrir(2, 0, 10000));
});

// ---------- HU06 Registrar ventas ----------
prueba('CA-06.1', 'Vender 3 cuadernos descuenta exactamente 3 unidades (15 -> 12)', function () use ($ventas, $productos, &$idCuaderno) {
    $ventas->registrarVenta(MetodoPago::EFECTIVO, [['id' => $idCuaderno, 'cantidad' => 3]]);
    afirmar($productos->buscarPorId($idCuaderno)->getStock() === 12);
});
prueba('CA-06.2', 'La venta en efectivo ($13.500) se suma a la caja', function () use ($cajas) {
    afirmar($cajas->cajaActiva()->getEfectivoEsperado() == 63500);
});
prueba('CA-06.3', 'Rechaza vender más unidades que el stock y no cambia nada', function () use ($ventas, $productos, &$idCuaderno) {
    esperarExcepcion(StockInsuficienteException::class, fn () => $ventas->registrarVenta(MetodoPago::EFECTIVO, [
        ['id' => 25, 'cantidad' => 2],              // globos: hay stock
        ['id' => $idCuaderno, 'cantidad' => 50],    // cuadernos: no hay stock
    ]));
    afirmar($productos->buscarPorId($idCuaderno)->getStock() === 12, 'El stock del cuaderno cambió');
    afirmar($productos->buscarPorId(25)->getStock() === 37, 'El stock de globos cambió (no hubo rollback)');
});
prueba('CA-06.4', 'Rechaza una venta sin productos', function () use ($ventas) {
    esperarExcepcion(ValidacionException::class, fn () => $ventas->registrarVenta(MetodoPago::EFECTIVO, []));
});
prueba('CA-06.5', 'Una venta por transferencia no modifica el efectivo de la caja', function () use ($ventas, $cajas) {
    $ventas->registrarVenta(MetodoPago::TRANSFERENCIA, [['id' => 25, 'cantidad' => 2, 'mayorista' => true]]);
    afirmar($cajas->cajaActiva()->getEfectivoEsperado() == 63500);
});

// ---------- HU04 Alertas de stock bajo ----------
prueba('CA-04.1', 'Un producto que llega a su stock mínimo aparece en las alertas', function () use ($ventas, $inventario, &$idCuaderno) {
    $ventas->registrarVenta(MetodoPago::EFECTIVO, [['id' => $idCuaderno, 'cantidad' => 9]]); // queda en 3 (mínimo 3)
    $ids = array_map(fn ($p) => $p->getId(), $inventario->alertasStockBajo());
    afirmar(in_array($idCuaderno, $ids), 'El cuaderno debería estar en alerta');
    afirmar(!in_array(25, $ids), 'Los globos no deberían estar en alerta');
});

// ---------- HU09 Stock mínimo sugerido ----------
prueba('CA-09.1', 'Calcula el stock mínimo: 12 vendidos en 30 días, reposición 7 días -> 4', function () use ($inventario, &$idCuaderno) {
    // 12 / 30 = 0,4 por día; 0,4 x 7 x 1,2 = 3,36 -> se redondea hacia arriba a 4
    afirmar($inventario->calcularStockMinimo($idCuaderno, 7) === 4);
});

// ---------- HU07 Gastos y abonos ----------
prueba('CA-07.1', 'Un abono de $75.000 salda la factura 7 y la marca como Pagado', function () use ($gastos) {
    $gastos->registrar('Abono factura 7', 'Pago final', MetodoPago::TRANSFERENCIA, 75000, TipoGasto::FACTURA, 7);
    afirmar((new FacturaRepositorio())->buscarPorId(7)->getEstado() === 'Pagado');
});
prueba('CA-07.2', 'Rechaza un abono mayor al saldo pendiente', function () use ($gastos) {
    esperarExcepcion(ValidacionException::class,
        fn () => $gastos->registrar('Abono', 'Exceso', MetodoPago::TRANSFERENCIA, 1000, TipoGasto::FACTURA, 7));
});
prueba('CA-07.3', 'Un gasto en efectivo de $3.500 se descuenta de la caja', function () use ($gastos, $cajas) {
    $antes = $cajas->cajaActiva()->getEfectivoEsperado();
    $gastos->registrar('Café', 'Café para empleados', MetodoPago::EFECTIVO, 3500, TipoGasto::OTRO);
    afirmar($cajas->cajaActiva()->getEfectivoEsperado() == $antes - 3500);
});

// ---------- HU08 Reportes ----------
prueba('CA-08.1', 'El reporte del día suma 12 cuadernos y ordena por rotación', function () use ($reportes, &$idCuaderno) {
    $hoy = date('Y-m-d');
    $r = $reportes->ventasPorProducto($hoy, $hoy);
    afirmar($r['productos'][0]['id_prod'] == $idCuaderno && (int) $r['productos'][0]['unidades'] === 12,
        'El primer producto debería ser el cuaderno con 12 unidades');
    afirmar((float) $r['total_vendido'] == 12 * 4500 + 2 * 5000, 'Total vendido incorrecto');
});
prueba('CA-08.2', 'Rechaza un rango de fechas invertido', function () use ($reportes) {
    esperarExcepcion(ValidacionException::class, fn () => $reportes->ventasPorProducto('2026-12-31', '2026-01-01'));
});

// ---------- HU10 Cierre de caja ----------
prueba('CA-10.1', 'Al cerrar con $2.000 menos de lo esperado registra el faltante', function () use ($cajas) {
    $esperado = $cajas->cajaActiva()->getEfectivoEsperado();
    $diferencia = $cajas->cerrar(0, $esperado - 2000);
    $caja = (new CajaRepositorio())->listar()[0];
    afirmar($diferencia == -2000 && str_starts_with($caja->getNovedad(), 'Faltante'));
});

// 3. Resultados
$aprobadas = count(array_filter($resultados, fn ($r) => $r[2] === 'APROBADA'));
foreach ($resultados as [$codigo, $descripcion, $estado, $detalle]) {
    printf("%-8s %-9s %s%s\n", $codigo, $estado, $descripcion, $detalle ? "  -> $detalle" : '');
}
printf("\nTotal: %d de %d pruebas aprobadas.\n", $aprobadas, count($resultados));
exit($aprobadas === count($resultados) ? 0 : 1);
