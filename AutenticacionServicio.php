<?php
namespace StockMaster\Servicios;

use StockMaster\Excepciones\AutenticacionException;
use StockMaster\Modelos\Usuario;
use StockMaster\Repositorios\UsuarioRepositorio;

/** Inicio de sesión de administradores y empleados. */
class AutenticacionServicio extends Servicio
{
    private UsuarioRepositorio $usuarios;

    public function __construct(?\PDO $db = null)
    {
        parent::__construct($db);
        $this->usuarios = new UsuarioRepositorio($this->db);
    }

    public function iniciarSesion(string $correo, string $clave): Usuario
    {
        $usuario = $this->usuarios->buscarPorCorreo(trim($correo));

        // Mismo mensaje en todos los casos para no revelar qué dato falló.
        if (!$usuario || !$usuario->estaActivo() || !$usuario->verificarClave($clave)) {
            throw new AutenticacionException('Correo o contraseña incorrectos.');
        }

        // Migración segura: si la clave estaba en texto plano, se guarda cifrada.
        if ($usuario->claveEnTextoPlano()) {
            $usuario->cambiarClave($clave);
            $this->usuarios->guardar($usuario);
        }
        return $usuario;
    }
}
