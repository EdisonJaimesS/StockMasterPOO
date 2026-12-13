<?php
namespace StockMaster\Repositorios;

use StockMaster\Modelos\Gasto;

class GastoRepositorio extends RepositorioBase
{
    protected function tabla(): string { return 'gasto'; }
    protected function llave(): string { return 'id_gasto'; }
    protected function clase(): string { return Gasto::class; }
}
