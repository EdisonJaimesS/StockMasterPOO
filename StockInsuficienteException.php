<?php
namespace StockMaster\Excepciones;

/** Se lanza cuando se intenta vender más unidades de las que hay en inventario. */
class StockInsuficienteException extends ValidacionException
{
    public function __construct(string $producto, int $solicitado, int $disponible)
    {
        parent::__construct(sprintf(
            'Stock insuficiente para "%s": se solicitaron %d y solo hay %d.',
            $producto,
            $solicitado,
            $disponible
        ));
    }
}
