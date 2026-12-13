<?php
namespace StockMaster\Enums;

/** Métodos de pago aceptados en ventas y gastos */
enum MetodoPago: string
{
    case EFECTIVO = 'Efectivo';
    case TRANSFERENCIA = 'Transferencia';
    case TARJETA = 'Tarjeta';

    /** Solo el efectivo modifica el dinero esperado en la caja. */
    public function afectaCaja(): bool
    {
        return $this === self::EFECTIVO;
    }
}
