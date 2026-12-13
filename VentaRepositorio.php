<?php
namespace StockMaster\Repositorios;

use StockMaster\Modelos\Venta;

class VentaRepositorio extends RepositorioBase
{
    protected function tabla(): string { return 'venta'; }
    protected function llave(): string { return 'id_ven'; }
    protected function clase(): string { return Venta::class; }

    /** Guarda la venta y sus líneas (se llama dentro de una transacción). */
    public function guardarConDetalles(Venta $venta): int
    {
        $idVenta = $this->guardar($venta);
        $detalles = new DetalleVentaRepositorio($this->db);
        foreach ($venta->getDetalles() as $detalle) {
            $detalle->asignarVenta($idVenta);
            $detalles->guardar($detalle);
        }
        return $idVenta;
    }

    /**
     * Ventas por producto en un rango de fechas, ordenadas de mayor a menor
     * rotación. Sirve para los reportes de ventas, ganancias y rotación.
     */
    public function resumenPorProducto(string $desde, string $hasta, ?int $idCategoria = null): array
    {
        $sql = 'SELECT p.id_prod, p.nombre_prod,
                       SUM(vp.cantidad_VP)                                 AS unidades,
                       SUM(vp.total_VP)                                    AS total_vendido,
                       SUM(vp.valorganancia_VP * vp.cantidad_VP)           AS ganancia,
                       SUM(vp.total_VP) - SUM(vp.valorganancia_VP * vp.cantidad_VP) AS total_invertido
                  FROM ventaprod vp
                  JOIN venta v    ON v.id_ven = vp.id_venVP
                  JOIN producto p ON p.id_prod = vp.id_prodVP
                 WHERE DATE(v.fecha_ven) BETWEEN ? AND ?';
        $parametros = [$desde, $hasta];
        if ($idCategoria) {
            $sql .= ' AND p.id_catProd = ?';
            $parametros[] = $idCategoria;
        }
        return $this->filas("$sql GROUP BY p.id_prod, p.nombre_prod ORDER BY unidades DESC", $parametros);
    }
}
