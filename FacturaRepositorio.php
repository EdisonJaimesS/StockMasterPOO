<?php
namespace StockMaster\Repositorios;

use StockMaster\Modelos\Factura;

class FacturaRepositorio extends RepositorioBase
{
    protected function tabla(): string { return 'factura'; }
    protected function llave(): string { return 'id_fac'; }
    protected function clase(): string { return Factura::class; }

    /** Bloquea la fila mientras dura la transacción (evita abonos simultáneos). */
    public function buscarParaActualizar(int $id): ?Factura
    {
        return $this->uno('SELECT * FROM factura WHERE id_fac = ? FOR UPDATE', [$id]);
    }
}
