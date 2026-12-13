<?php
namespace StockMaster\Modelos;

use StockMaster\Enums\MetodoPago;
use StockMaster\Enums\TipoGasto;
use StockMaster\Excepciones\ValidacionException;

/** Salida de dinero: abono a factura de proveedor u otro gasto del negocio. */
class Gasto extends Entidad
{
    public function __construct(
        private string $nombre,
        private string $descripcion,
        private MetodoPago $metodoPago,
        private float $total,
        private TipoGasto $tipo,
        private int $idCaja,
        private int $idFactura,
        private string $fecha,
        ?int $id = null
    ) {
        $this->nombre = self::texto($nombre, 'nombre del gasto');
        if ($total <= 0) {
            throw new ValidacionException('El valor del gasto debe ser mayor que cero.');
        }
        $this->id = $id;
    }

    public function getTotal(): float { return $this->total; }
    public function getTipo(): TipoGasto { return $this->tipo; }
    public function getMetodoPago(): MetodoPago { return $this->metodoPago; }
    public function getIdFactura(): int { return $this->idFactura; }

    public function aFila(): array
    {
        return [
            'nombre_gasto' => $this->nombre,
            'desc_gasto' => $this->descripcion,
            'metodopago_gasto' => $this->metodoPago->value,
            'total_gasto' => (string) $this->total,
            'tipo_gasto' => $this->tipo->value,
            'id_cajaGasto' => $this->idCaja,
            'id_facturaGasto' => $this->idFactura,
            'fecha_gasto' => $this->fecha,
        ];
    }

    public static function desdeFila(array $f): static
    {
        return new static($f['nombre_gasto'], $f['desc_gasto'], MetodoPago::from($f['metodopago_gasto']),
            (float) $f['total_gasto'], TipoGasto::from($f['tipo_gasto']), (int) $f['id_cajaGasto'],
            (int) $f['id_facturaGasto'], $f['fecha_gasto'], (int) $f['id_gasto']);
    }
}
