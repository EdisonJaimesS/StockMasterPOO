<?php
namespace StockMaster\Repositorios;

use StockMaster\Modelos\Categoria;

class CategoriaRepositorio extends RepositorioBase
{
    protected function tabla(): string { return 'categoria'; }
    protected function llave(): string { return 'id_cat'; }
    protected function clase(): string { return Categoria::class; }
}
