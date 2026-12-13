<?php
namespace StockMaster\Repositorios;

use StockMaster\Modelos\Producto;

class ProductoRepositorio extends RepositorioBase
{
    protected function tabla(): string { return 'producto'; }
    protected function llave(): string { return 'id_prod'; }
    protected function clase(): string { return Producto::class; }

    /** Busca por parte del nombre y/o por categoría. */
    public function buscar(?string $nombre = null, ?int $idCategoria = null): array
    {
        $sql = 'SELECT * FROM producto WHERE 1 = 1';
        $parametros = [];
        if ($nombre) {
            $sql .= ' AND nombre_prod LIKE ?';
            $parametros[] = "%$nombre%";
        }
        if ($idCategoria) {
            $sql .= ' AND id_catProd = ?';
            $parametros[] = $idCategoria;
        }
        return $this->varios("$sql ORDER BY nombre_prod", $parametros);
    }

    /** Productos cuyo stock es menor o igual al stock mínimo. */
    public function conStockBajo(): array
    {
        return $this->varios('SELECT * FROM producto WHERE stock_prod <= stockMin_prod ORDER BY stock_prod');
    }

    /** Lee el producto y bloquea su fila hasta terminar la transacción. */
    public function buscarParaActualizar(int $id): ?Producto
    {
        return $this->uno('SELECT * FROM producto WHERE id_prod = ? FOR UPDATE', [$id]);
    }

    /** Unidades vendidas de un producto en los últimos N días. */
    public function unidadesVendidas(int $idProducto, int $dias): int
    {
        $fila = $this->filas(
            'SELECT COALESCE(SUM(vp.cantidad_VP), 0) AS unidades
               FROM ventaprod vp JOIN venta v ON v.id_ven = vp.id_venVP
              WHERE vp.id_prodVP = ? AND v.fecha_ven >= DATE_SUB(NOW(), INTERVAL ? DAY)',
            [$idProducto, $dias]
        );
        return (int) $fila[0]['unidades'];
    }
}
