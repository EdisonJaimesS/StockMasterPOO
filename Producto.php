<?php
namespace StockMaster\Modelos;

use StockMaster\Excepciones\StockInsuficienteException;
use StockMaster\Excepciones\ValidacionException;

/**
 * Producto del inventario. Encapsula el stock: solo se modifica
 * mediante descontarStock() y agregarStock(), que validan las cantidades.
 */
class Producto extends Entidad
{
    private string $nombre;
    private string $descripcion;
    private float $costo;
    private int $gananciaUnidad;       // valor que se suma al costo (precio al detal)
    private int $gananciaMayorista;    // valor que se suma al costo (precio al por mayor)
    private int $stock;
    private int $stockMinimo;
    private bool $importante = false;
    private int $idCategoria;
    private int $idProveedor;
    private ?string $imagen = null;

    public function __construct(string $nombre, string $descripcion, float $costo, int $gananciaUnidad,
                                int $gananciaMayorista, int $stock, int $stockMinimo,
                                int $idCategoria, int $idProveedor, ?string $imagen = null, ?int $id = null)
    {
        $this->nombre = self::texto($nombre, 'nombre del producto');
        $this->descripcion = self::texto($descripcion, 'descripción del producto');
        if ($costo <= 0) {
            throw new ValidacionException('El costo del producto debe ser mayor que cero.');
        }
        $this->costo = $costo;
        $this->gananciaUnidad = self::noNegativo($gananciaUnidad, 'ganancia');
        $this->gananciaMayorista = self::noNegativo($gananciaMayorista, 'ganancia al por mayor');
        if ($gananciaMayorista > $gananciaUnidad) {
            throw new ValidacionException('La ganancia al por mayor no puede superar la ganancia al detal.');
        }
        $this->stock = self::noNegativo($stock, 'stock');
        $this->stockMinimo = self::noNegativo($stockMinimo, 'stock mínimo');
        $this->idCategoria = $idCategoria;
        $this->idProveedor = $idProveedor;
        $this->imagen = $imagen;
        $this->id = $id;
    }

    // ---- Reglas de negocio ----

    public function precioVenta(): float { return $this->costo + $this->gananciaUnidad; }
    public function precioMayorista(): float { return $this->costo + $this->gananciaMayorista; }

    /** Margen sobre el precio de venta, igual a la fórmula del prototipo. */
    public function margenPorcentaje(bool $mayorista = false): float
    {
        $ganancia = $mayorista ? $this->gananciaMayorista : $this->gananciaUnidad;
        return round($ganancia / ($ganancia + $this->costo) * 100, 2);
    }

    /** Un producto está en alerta cuando su stock llega al mínimo o baja de él. */
    public function tieneStockBajo(): bool
    {
        return $this->stock <= $this->stockMinimo;
    }

    public function descontarStock(int $cantidad): void
    {
        if ($cantidad <= 0) {
            throw new ValidacionException('La cantidad vendida debe ser mayor que cero.');
        }
        if ($cantidad > $this->stock) {
            throw new StockInsuficienteException($this->nombre, $cantidad, $this->stock);
        }
        $this->stock -= $cantidad;
    }

    public function agregarStock(int $cantidad): void
    {
        if ($cantidad <= 0) {
            throw new ValidacionException('La cantidad que ingresa debe ser mayor que cero.');
        }
        $this->stock += $cantidad;
    }

    public function definirStockMinimo(int $minimo): void
    {
        $this->stockMinimo = self::noNegativo($minimo, 'stock mínimo');
    }

    public function marcarImportante(bool $valor = true): void { $this->importante = $valor; }

    // ---- Accesores ----
    public function getNombre(): string { return $this->nombre; }
    public function getCosto(): float { return $this->costo; }
    public function getStock(): int { return $this->stock; }
    public function getStockMinimo(): int { return $this->stockMinimo; }
    public function getIdCategoria(): int { return $this->idCategoria; }
    public function esImportante(): bool { return $this->importante; }

    public function aFila(): array
    {
        return [
            'nombre_prod' => $this->nombre,
            'descripcion_prod' => $this->descripcion,
            'costo_prod' => (string) $this->costo,
            'gananciainicial_prod' => (string) $this->margenPorcentaje(),
            'gananciainicialmay_prod' => (int) round($this->margenPorcentaje(true)),
            'valorganancia_prod' => $this->gananciaUnidad,
            'valorgananciamay_prod' => $this->gananciaMayorista,
            'stock_prod' => $this->stock,
            'stockMin_prod' => $this->stockMinimo,
            'importancia_prod' => $this->importante ? 'Si' : 'No',
            'id_catProd' => $this->idCategoria,
            'id_provProd' => $this->idProveedor,
            'imagen' => $this->imagen,
        ];
    }

    public static function desdeFila(array $f): static
    {
        $p = new static($f['nombre_prod'], $f['descripcion_prod'], (float) $f['costo_prod'],
            (int) $f['valorganancia_prod'], (int) $f['valorgananciamay_prod'], (int) $f['stock_prod'],
            (int) $f['stockMin_prod'], (int) $f['id_catProd'], (int) $f['id_provProd'],
            $f['imagen'] ?? null, (int) $f['id_prod']);
        $p->importante = ($f['importancia_prod'] ?? 'No') === 'Si';
        return $p;
    }
}
