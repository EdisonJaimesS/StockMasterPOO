<?php
namespace StockMaster\Repositorios;

use PDO;
use StockMaster\Config\Conexion;
use StockMaster\Modelos\Entidad;

/**
 * Implementa una sola vez el CRUD para todas las tablas (herencia).
 * Cada repositorio hijo solo indica su tabla, su llave y su clase.
 * Todas las consultas usan sentencias preparadas (evita inyección SQL).
 */
abstract class RepositorioBase implements Repositorio
{
    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Conexion::obtener();
    }

    abstract protected function tabla(): string;
    abstract protected function llave(): string;
    /** @return class-string<Entidad> */
    abstract protected function clase(): string;

    public function buscarPorId(int $id): ?Entidad
    {
        return $this->uno("SELECT * FROM {$this->tabla()} WHERE {$this->llave()} = ?", [$id]);
    }

    public function listar(): array
    {
        return $this->varios("SELECT * FROM {$this->tabla()} ORDER BY {$this->llave()} DESC");
    }

    /** Inserta si la entidad no tiene id; si lo tiene, actualiza. */
    public function guardar(Entidad $entidad): int
    {
        $fila = $entidad->aFila();
        $columnas = array_keys($fila);

        if ($entidad->getId() === null) {
            $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', $this->tabla(),
                implode(', ', $columnas), implode(', ', array_fill(0, count($columnas), '?')));
            $this->db->prepare($sql)->execute(array_values($fila));
            $entidad->setId((int) $this->db->lastInsertId());
        } else {
            $asignaciones = implode(', ', array_map(fn ($c) => "$c = ?", $columnas));
            $sql = "UPDATE {$this->tabla()} SET $asignaciones WHERE {$this->llave()} = ?";
            $this->db->prepare($sql)->execute([...array_values($fila), $entidad->getId()]);
        }
        return $entidad->getId();
    }

    public function eliminar(int $id): bool
    {
        $sentencia = $this->db->prepare("DELETE FROM {$this->tabla()} WHERE {$this->llave()} = ?");
        $sentencia->execute([$id]);
        return $sentencia->rowCount() > 0;
    }

    // ---- Ayudas para los repositorios hijos ----

    protected function uno(string $sql, array $parametros = []): ?Entidad
    {
        $sentencia = $this->db->prepare($sql);
        $sentencia->execute($parametros);
        $fila = $sentencia->fetch();
        return $fila ? ($this->clase())::desdeFila($fila) : null;
    }

    protected function varios(string $sql, array $parametros = []): array
    {
        $sentencia = $this->db->prepare($sql);
        $sentencia->execute($parametros);
        return array_map(fn ($f) => ($this->clase())::desdeFila($f), $sentencia->fetchAll());
    }

    protected function filas(string $sql, array $parametros = []): array
    {
        $sentencia = $this->db->prepare($sql);
        $sentencia->execute($parametros);
        return $sentencia->fetchAll();
    }
}
