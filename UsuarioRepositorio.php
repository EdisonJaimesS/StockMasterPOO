<?php
namespace StockMaster\Repositorios;

use StockMaster\Modelos\Usuario;

class UsuarioRepositorio extends RepositorioBase
{
    protected function tabla(): string { return 'usuario'; }
    protected function llave(): string { return 'id_us'; }
    protected function clase(): string { return Usuario::class; }

    public function buscarPorCorreo(string $correo): ?Usuario
    {
        return $this->uno('SELECT * FROM usuario WHERE correo_us = ?', [$correo]);
    }
}
