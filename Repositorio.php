<?php
namespace StockMaster\Repositorios;

use StockMaster\Modelos\Entidad;

/** Contrato común para guardar y consultar entidades (interfaz). */
interface Repositorio
{
    public function buscarPorId(int $id): ?Entidad;
    /** @return Entidad[] */
    public function listar(): array;
    public function guardar(Entidad $entidad): int;
    public function eliminar(int $id): bool;
}
