<?php
namespace StockMaster\Modelos;

/** Agrupa los productos (Papelería, Piñatería, Cacharrería...). */
class Categoria extends Entidad
{
    private string $nombre;

    public function __construct(string $nombre, ?int $id = null)
    {
        $this->setNombre($nombre);
        $this->id = $id;
    }

    public function getNombre(): string { return $this->nombre; }

    public function setNombre(string $nombre): void
    {
        $this->nombre = self::texto($nombre, 'nombre de la categoría');
    }

    public function aFila(): array
    {
        return ['nombre_cat' => $this->nombre];
    }

    public static function desdeFila(array $fila): static
    {
        return new static($fila['nombre_cat'], (int) $fila['id_cat']);
    }
}
