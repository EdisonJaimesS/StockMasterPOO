<?php
namespace StockMaster\Excepciones;

use RuntimeException;

/** Se lanza cuando el correo o la contraseña no son válidos. */
class AutenticacionException extends RuntimeException
{
}
