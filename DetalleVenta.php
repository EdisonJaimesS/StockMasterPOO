<?php
namespace StockMaster\Modelos;

use StockMaster\Excepciones\ValidacionException;

/** Línea de una venta: un producto, su cantidad y el precio aplicado. */
class DetalleVenta extends Entidad
{
    private ?int $idVenta = null;

    public function __construct(
        private int $idProducto,
        private int $cantidad,
        private float $precioUnitario,
        private float $costoUnitario,
        ?int $id = null
    ) {
        if ($cantidad <= 0) {
            throw new ValidacionException('La cantidad debe ser mayor que cero.');
        }
        $this->id = $id;
    }

    /** Crea la línea tomando el precio al detal o al por mayor del producto. */
    public static function desdeProducto(Producto $producto, int $cantidad, bool $alPorMayor = false): self
    {
        $precio = $alPorMayor ? $producto->precioMayorista() : $producto->precioVenta();
        return new self($producto->getId(), $cantidad, $precio, $producto->getCosto());
    }

    public function total(): float { return $this->cantidad * $this->precioUnitario; }
    public function gananciaUnidad(): float { return $this->precioUnitario - $this->costoUnitario; }
    public function margenPorcentaje(): int
    {
        return (int) round($this->gananciaUnidad() / $this->precioUnitario * 100);
    }

    public function asignarVenta(int $idVenta): void { $this->idVenta = $idVenta; }
    public function getIdProducto(): int { return $this->idProducto; }
    public function getCantidad(): int { return $this->cantidad; }
    public function sumarCantidad(int $cantidad): void { $this->cantidad += $cantidad; }

    public function aFila(): array
    {
        return [
            'ganancia_VP' => (string) $this->margenPorcentaje(),
            'valorganancia_VP' => (int) $this->gananciaUnidad(),
            'precioventa_VP' => (string) $this->precioUnitario,
            'id_venVP' => $this->idVenta,
            'id_prodVP' => $this->idProducto,
            'cantidad_VP' => $this->cantidad,
            'total_VP' => (int) $this->total(),
        ];
    }

    public static function desdeFila(array $f): static
    {
        $precio = (float) $f['precioventa_VP'];
        $d = new static((int) $f['id_prodVP'], (int) $f['cantidad_VP'], $precio,
            $precio - (float) $f['valorganancia_VP'], (int) $f['id_VP']);
        $d->idVenta = (int) $f['id_venVP'];
        return $d;
    }
}
