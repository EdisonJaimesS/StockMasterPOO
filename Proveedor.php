<?php
namespace StockMaster\Modelos;

/** Persona o empresa que surte productos a la tienda. */
class Proveedor extends Entidad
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
        $this->nombre = self::texto($nombre, 'nombre del proveedor');
    }

    public function aFila(): array
    {
        return ['nombre_prov' => $this->nombre];
    }

    public static function desdeFila(array $fila): static
    {
        return new static($fila['nombre_prov'], (int) $fila['id_prov']);
    }
}
