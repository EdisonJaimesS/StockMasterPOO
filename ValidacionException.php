<?php
namespace StockMaster\Excepciones;

use DomainException;

/** Se lanza cuando un dato no cumple una regla del negocio. */
class ValidacionException extends DomainException
{
}
