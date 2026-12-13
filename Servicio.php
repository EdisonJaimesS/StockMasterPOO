<?php
namespace StockMaster\Servicios;

use PDO;
use StockMaster\Config\Conexion;
use Throwable;

/**
 * Clase base de los servicios. Ofrece transacciones: si cualquier paso
 * falla, se deshacen todos los cambios (todo o nada).
 */
abstract class Servicio
{
    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Conexion::obtener();
    }

    protected function enTransaccion(callable $operacion): mixed
    {
        $this->db->beginTransaction();
        try {
            $resultado = $operacion();
            $this->db->commit();
            return $resultado;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
