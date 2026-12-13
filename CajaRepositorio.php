<?php
namespace StockMaster\Repositorios;

use StockMaster\Modelos\Caja;

class CajaRepositorio extends RepositorioBase
{
    protected function tabla(): string { return 'caja'; }
    protected function llave(): string { return 'id_caja'; }
    protected function clase(): string { return Caja::class; }

    /** Devuelve la caja abierta en este momento, si existe. */
    public function cajaActiva(bool $bloquear = false): ?Caja
    {
        $sql = "SELECT * FROM caja WHERE estado_caja = 'Activa' ORDER BY id_caja DESC LIMIT 1";
        return $this->uno($bloquear ? "$sql FOR UPDATE" : $sql);
    }
}
