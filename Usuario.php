<?php
namespace StockMaster\Modelos;

use StockMaster\Enums\Rol;
use StockMaster\Excepciones\ValidacionException;

/** Persona que usa el sistema: administrador o empleado. */
class Usuario extends Entidad
{
    public function __construct(
        private string $nombre,
        private string $apellido,
        private string $jornada,
        private string $telefono,
        private string $correo,
        private string $estado,
        private Rol $rol,
        private string $clave,
        ?int $id = null
    ) {
        $this->nombre = self::texto($nombre, 'nombre');
        $this->apellido = self::texto($apellido, 'apellido');
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new ValidacionException('El correo no tiene un formato válido.');
        }
        if (!preg_match('/^\d{7,10}$/', $telefono)) {
            throw new ValidacionException('El teléfono debe tener entre 7 y 10 dígitos.');
        }
        $this->id = $id;
    }

    /** Crea un usuario nuevo guardando la contraseña cifrada (bcrypt). */
    public static function nuevo(string $nombre, string $apellido, string $jornada, string $telefono,
                                 string $correo, Rol $rol, string $clavePlana): self
    {
        if (strlen($clavePlana) < 4) {
            throw new ValidacionException('La contraseña debe tener al menos 4 caracteres.');
        }
        return new self($nombre, $apellido, $jornada, $telefono, $correo, 'Activo', $rol,
                        password_hash($clavePlana, PASSWORD_BCRYPT));
    }

    /**
     * Verifica la contraseña. Acepta el formato antiguo del prototipo (texto plano)
     * para no bloquear a los usuarios existentes; el servicio lo cifra después.
     */
    public function verificarClave(string $claveIngresada): bool
    {
        if ($this->claveEnTextoPlano()) {
            return hash_equals($this->clave, $claveIngresada);
        }
        return password_verify($claveIngresada, $this->clave);
    }

    public function claveEnTextoPlano(): bool
    {
        return password_get_info($this->clave)['algo'] === null;
    }

    public function cambiarClave(string $claveNueva): void
    {
        $this->clave = password_hash($claveNueva, PASSWORD_BCRYPT);
    }

    public function estaActivo(): bool { return $this->estado === 'Activo'; }
    public function esAdministrador(): bool { return $this->rol === Rol::ADMIN; }
    public function getNombreCompleto(): string { return "$this->nombre $this->apellido"; }
    public function getCorreo(): string { return $this->correo; }
    public function getRol(): Rol { return $this->rol; }

    public function aFila(): array
    {
        return [
            'nombre_us' => $this->nombre,
            'apellido_us' => $this->apellido,
            'jornada_us' => $this->jornada,
            'telefono_us' => $this->telefono,
            'correo_us' => $this->correo,
            'estado_us' => $this->estado,
            'rol_us' => $this->rol->value,
            'password' => $this->clave,
        ];
    }

    public static function desdeFila(array $f): static
    {
        return new static($f['nombre_us'], $f['apellido_us'], $f['jornada_us'], $f['telefono_us'],
            $f['correo_us'], $f['estado_us'], Rol::from($f['rol_us']), $f['password'], (int) $f['id_us']);
    }
}
