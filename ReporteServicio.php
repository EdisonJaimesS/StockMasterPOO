<?php
namespace StockMaster\Servicios;

use StockMaster\Excepciones\ValidacionException;
use StockMaster\Repositorios\ProductoRepositorio;
use StockMaster\Repositorios\VentaRepositorio;

/** Reportes de ventas, ganancias y rotación de productos. */
class ReporteServicio extends Servicio
{
    private VentaRepositorio $ventas;
    private ProductoRepositorio $productos;

    public function __construct(?\PDO $db = null)
    {
        parent::__construct($db);
        $this->ventas = new VentaRepositorio($this->db);
        $this->productos = new ProductoRepositorio($this->db);
    }

    /**
     * Reporte de ventas y ganancias por producto entre dos fechas.
     * Los productos aparecen de mayor a menor rotación (unidades vendidas).
     */
    public function ventasPorProducto(string $desde, string $hasta, ?int $idCategoria = null): array
    {
        if ($desde > $hasta) {
            throw new ValidacionException('La fecha inicial no puede ser mayor que la final.');
        }
        $filas = $this->ventas->resumenPorProducto($desde, $hasta, $idCategoria);
        return [
            'desde' => $desde,
            'hasta' => $hasta,
            'productos' => $filas,
            'unidades' => array_sum(array_column($filas, 'unidades')),
            'total_vendido' => array_sum(array_column($filas, 'total_vendido')),
            'ganancia' => array_sum(array_column($filas, 'ganancia')),
        ];
    }

    /** Productos que no tuvieron ninguna venta en el período (baja rotación). */
    public function productosSinMovimiento(string $desde, string $hasta): array
    {
        $vendidos = array_column($this->ventas->resumenPorProducto($desde, $hasta), 'id_prod');
        return array_values(array_filter(
            $this->productos->listar(),
            fn ($p) => !in_array($p->getId(), $vendidos)
        ));
    }
}
