<?php
namespace StockMaster\Repositorios;

use StockMaster\Modelos\DetalleVenta;

class DetalleVentaRepositorio extends RepositorioBase
{
    protected function tabla(): string { return 'ventaprod'; }
    protected function llave(): string { return 'id_VP'; }
    protected function clase(): string { return DetalleVenta::class; }

    /** @return DetalleVenta[] */
    public function deVenta(int $idVenta): array
    {
        return $this->varios('SELECT * FROM ventaprod WHERE id_venVP = ?', [$idVenta]);
    }
}
