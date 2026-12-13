<?php
namespace StockMaster\Enums;

/** Roles de usuario existentes en la tabla usuario.rol_us */
enum Rol: string
{
    case ADMIN = 'Admin';
    case EMPLEADO = 'Empleado';
}
