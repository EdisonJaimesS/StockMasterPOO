<?php
namespace StockMaster\Config;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Conexión única a la base de datos (patrón Singleton).
 * Evita abrir una conexión nueva en cada consulta, como hacía el prototipo.
 */
final class Conexion
{
    private static ?PDO $instancia = null;
    private static array $configuracion = [];

    private function __construct()
    {
        // Constructor privado: no se permite "new Conexion()" desde fuera.
    }

    /** Define los datos de conexión (se llama una vez al iniciar la aplicación). */
    public static function configurar(array $db): void
    {
        self::$configuracion = $db;
        self::$instancia = null;
    }

    /** Devuelve la conexión PDO, creándola la primera vez. */
    public static function obtener(): PDO
    {
        if (self::$instancia === null) {
            $c = self::$configuracion;
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                $c['host'] ?? 'localhost',
                $c['nombre'] ?? 'inventory',
                $c['charset'] ?? 'utf8mb4'
            );
            try {
                self::$instancia = new PDO($dsn, $c['usuario'] ?? 'root', $c['clave'] ?? '', [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                throw new RuntimeException('No fue posible conectar con la base de datos: ' . $e->getMessage());
            }
        }
        return self::$instancia;
    }
}
