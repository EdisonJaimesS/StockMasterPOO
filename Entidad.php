<?php
namespace StockMaster\Modelos;

use StockMaster\Excepciones\ValidacionException;

/**
 * Clase base abstracta de todas las entidades del sistema.
 * Centraliza el identificador y las validaciones comunes (herencia).
 */
abstract class Entidad
{
    protected ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    /** Convierte el objeto en un arreglo columna => valor para guardarlo. */
    abstract public function aFila(): array;

    /** Crea el objeto a partir de una fila de la base de datos. */
    abstract public static function desdeFila(array $fila): static;

    protected static function texto(string $valor, string $campo, int $max = 60): string
    {
        $valor = trim($valor);
        if ($valor === '') {
            throw new ValidacionException("El campo $campo es obligatorio.");
        }
        if (mb_strlen($valor) > $max) {
            throw new ValidacionException("El campo $campo admite máximo $max caracteres.");
        }
        return $valor;
    }

    protected static function noNegativo(float|int $valor, string $campo): float|int
    {
        if ($valor < 0) {
            throw new ValidacionException("El campo $campo no puede ser negativo.");
        }
        return $valor;
    }
}
