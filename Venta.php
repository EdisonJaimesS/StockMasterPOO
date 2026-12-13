<?php
namespace StockMaster\Modelos;

use DateTimeImmutable;
use StockMaster\Enums\MetodoPago;
use StockMaster\Excepciones\ValidacionException;

/** Venta (factura de venta) compuesta por varias líneas DetalleVenta. */
class Venta extends Entidad
{
    /** @var DetalleVenta[] */
    private array $detalles = [];
    private DateTimeImmutable $fecha;

    public function __construct(
        private MetodoPago $metodoPago,
        private int $idCaja,
        ?DateTimeImmutable $fecha = null,
        ?int $id = null
    ) {
        $this->fecha = $fecha ?? new DateTimeImmutable();
        $this->id = $id;
    }

    /**
     * Agrega un producto a la venta. Si ya estaba, suma la cantidad.
     * Valida que la cantidad total no supere el stock disponible.
     */
    public function agregarProducto(Producto $producto, int $cantidad, bool $alPorMayor = false): void
    {
        $yaAgregado = $this->detalles[$producto->getId()] ?? null;
        $cantidadTotal = $cantidad + ($yaAgregado?->getCantidad() ?? 0);
        if ($cantidadTotal > $producto->getStock()) {
            throw new \StockMaster\Excepciones\StockInsuficienteException(
                $producto->getNombre(), $cantidadTotal, $producto->getStock());
        }
        if ($yaAgregado) {
            $yaAgregado->sumarCantidad($cantidad);
        } else {
            $this->detalles[$producto->getId()] = DetalleVenta::desdeProducto($producto, $cantidad, $alPorMayor);
        }
    }

    public function total(): float
    {
        return array_sum(array_map(fn (DetalleVenta $d) => $d->total(), $this->detalles));
    }

    public function cantidadProductos(): int
    {
        return array_sum(array_map(fn (DetalleVenta $d) => $d->getCantidad(), $this->detalles));
    }

    public function validarParaRegistrar(): void
    {
        if (count($this->detalles) === 0) {
            throw new ValidacionException('La venta no tiene productos.');
        }
    }

    /** @return DetalleVenta[] */
    public function getDetalles(): array { return array_values($this->detalles); }
    public function getMetodoPago(): MetodoPago { return $this->metodoPago; }
    public function getIdCaja(): int { return $this->idCaja; }

    public function aFila(): array
    {
        return [
            'fecha_ven' => $this->fecha->format('Y-m-d H:i:s'),
            'metodopago_ven' => $this->metodoPago->value,
            'valortotal_ven' => (string) $this->total(),
            'id_cajaVenta' => $this->idCaja,
        ];
    }

    public static function desdeFila(array $f): static
    {
        return new static(MetodoPago::from($f['metodopago_ven']), (int) $f['id_cajaVenta'],
            new DateTimeImmutable($f['fecha_ven']), (int) $f['id_ven']);
    }
}
