<?php
namespace StockMaster\Servicios;

use StockMaster\Enums\MetodoPago;
use StockMaster\Excepciones\ValidacionException;
use StockMaster\Modelos\Venta;
use StockMaster\Repositorios\CajaRepositorio;
use StockMaster\Repositorios\ProductoRepositorio;
use StockMaster\Repositorios\VentaRepositorio;

/**
 * Registro de ventas. Todo ocurre en una sola transacción:
 * se valida el stock, se guarda la venta, se descuenta el inventario
 * y se suma el efectivo a la caja. Si algo falla, no se guarda nada.
 */
class VentaServicio extends Servicio
{
    private ProductoRepositorio $productos;
    private VentaRepositorio $ventas;
    private CajaRepositorio $cajas;

    public function __construct(?\PDO $db = null)
    {
        parent::__construct($db);
        $this->productos = new ProductoRepositorio($this->db);
        $this->ventas = new VentaRepositorio($this->db);
        $this->cajas = new CajaRepositorio($this->db);
    }

    /**
     * @param array<int, array{id: int, cantidad: int, mayorista?: bool}> $items
     */
    public function registrarVenta(MetodoPago $metodoPago, array $items): Venta
    {
        return $this->enTransaccion(function () use ($metodoPago, $items) {
            $caja = $this->cajas->cajaActiva(true)
                ?? throw new ValidacionException('Debe abrir la caja antes de vender.');

            $venta = new Venta($metodoPago, $caja->getId());
            $productos = [];

            foreach ($items as $item) {
                $id = (int) $item['id'];
                // FOR UPDATE: otro empleado no puede vender el mismo producto al mismo tiempo.
                $productos[$id] ??= $this->productos->buscarParaActualizar($id)
                    ?? throw new ValidacionException("No existe el producto con id $id.");
                $venta->agregarProducto($productos[$id], (int) $item['cantidad'], (bool) ($item['mayorista'] ?? false));
            }
            $venta->validarParaRegistrar();

            foreach ($venta->getDetalles() as $detalle) {
                $producto = $productos[$detalle->getIdProducto()];
                $producto->descontarStock($detalle->getCantidad());
                $this->productos->guardar($producto);
            }
            $this->ventas->guardarConDetalles($venta);

            if ($metodoPago->afectaCaja()) {
                $caja->registrarIngresoEfectivo($venta->total());
                $this->cajas->guardar($caja);
            }
            return $venta;
        });
    }
}
