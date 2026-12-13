<?php
namespace StockMaster\Repositorios;

use StockMaster\Modelos\Proveedor;

class ProveedorRepositorio extends RepositorioBase
{
    protected function tabla(): string { return 'proveedor'; }
    protected function llave(): string { return 'id_prov'; }
    protected function clase(): string { return Proveedor::class; }
}
