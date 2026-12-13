<?php
namespace StockMaster\Servicios;

use StockMaster\Excepciones\ValidacionException;
use StockMaster\Modelos\Producto;
use StockMaster\Repositorios\ProductoRepositorio;

/** Registro de productos, entradas de mercancía, alertas y stock mínimo. */
class InventarioServicio extends Servicio
{
    /** Margen de seguridad aplicado al cálculo del stock mínimo (20 %). */
    public const MARGEN_SEGURIDAD = 1.2;

    private ProductoRepositorio $productos;

    public function __construct(?\PDO $db = null)
    {
        parent::__construct($db);
        $this->productos = new ProductoRepositorio($this->db);
    }

    public function registrarProducto(Producto $producto): int
    {
        return $this->productos->guardar($producto);
    }

    public function obtener(int $idProducto): Producto
    {
        return $this->productos->buscarPorId($idProducto)
            ?? throw new ValidacionException("No existe el producto con id $idProducto.");
    }

    /** Entrada de mercancía (compra al proveedor): aumenta el stock. */
    public function registrarEntrada(int $idProducto, int $cantidad): Producto
    {
        return $this->enTransaccion(function () use ($idProducto, $cantidad) {
            $producto = $this->productos->buscarParaActualizar($idProducto)
                ?? throw new ValidacionException("No existe el producto con id $idProducto.");
            $producto->agregarStock($cantidad);
            $this->productos->guardar($producto);
            return $producto;
        });
    }

    /** @return Producto[] productos que llegaron al stock mínimo */
    public function alertasStockBajo(): array
    {
        return $this->productos->conStockBajo();
    }

    /**
     * Stock mínimo sugerido = ventas diarias promedio × días que tarda
     * el proveedor en reponer × margen de seguridad (redondeado hacia arriba).
     */
    public function calcularStockMinimo(int $idProducto, int $diasReposicion = 7, int $diasHistorial = 30): int
    {
        if ($diasReposicion <= 0 || $diasHistorial <= 0) {
            throw new ValidacionException('Los días deben ser mayores que cero.');
        }
        $promedioDiario = $this->productos->unidadesVendidas($idProducto, $diasHistorial) / $diasHistorial;
        return max(1, (int) ceil($promedioDiario * $diasReposicion * self::MARGEN_SEGURIDAD));
    }

    /** Calcula y guarda el stock mínimo sugerido. */
    public function actualizarStockMinimo(int $idProducto, int $diasReposicion = 7): int
    {
        $producto = $this->obtener($idProducto);
        $minimo = $this->calcularStockMinimo($idProducto, $diasReposicion);
        $producto->definirStockMinimo($minimo);
        $this->productos->guardar($producto);
        return $minimo;
    }
}
