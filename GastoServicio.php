<?php
namespace StockMaster\Servicios;

use StockMaster\Enums\MetodoPago;
use StockMaster\Enums\TipoGasto;
use StockMaster\Excepciones\ValidacionException;
use StockMaster\Modelos\Gasto;
use StockMaster\Repositorios\CajaRepositorio;
use StockMaster\Repositorios\FacturaRepositorio;
use StockMaster\Repositorios\GastoRepositorio;

/** Registro de gastos y abonos a facturas de proveedores. */
class GastoServicio extends Servicio
{
    private GastoRepositorio $gastos;
    private FacturaRepositorio $facturas;
    private CajaRepositorio $cajas;

    public function __construct(private int $facturaSinAsignar = 1, ?\PDO $db = null)
    {
        parent::__construct($db);
        $this->gastos = new GastoRepositorio($this->db);
        $this->facturas = new FacturaRepositorio($this->db);
        $this->cajas = new CajaRepositorio($this->db);
    }

    public function registrar(string $nombre, string $descripcion, MetodoPago $metodo, float $total,
                              TipoGasto $tipo, ?int $idFactura = null): Gasto
    {
        return $this->enTransaccion(function () use ($nombre, $descripcion, $metodo, $total, $tipo, $idFactura) {
            $caja = $this->cajas->cajaActiva(true)
                ?? throw new ValidacionException('Debe abrir la caja antes de registrar gastos.');

            if ($tipo === TipoGasto::FACTURA) {
                $factura = $this->facturas->buscarParaActualizar((int) $idFactura)
                    ?? throw new ValidacionException('Debe seleccionar una factura válida.');
                $factura->registrarAbono($total);
                $this->facturas->guardar($factura);
            } else {
                $idFactura = $this->facturaSinAsignar;
            }

            if ($metodo->afectaCaja()) {
                $caja->registrarEgresoEfectivo($total);
                $this->cajas->guardar($caja);
            }

            $gasto = new Gasto($nombre, $descripcion, $metodo, $total, $tipo, $caja->getId(),
                $idFactura, date('Y-m-d'));
            $this->gastos->guardar($gasto);
            return $gasto;
        });
    }
}
