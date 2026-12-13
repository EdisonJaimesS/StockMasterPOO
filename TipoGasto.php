<?php
namespace StockMaster\Enums;

/** Un gasto puede ser un abono a una factura de proveedor u otro gasto. */
enum TipoGasto: string
{
    case FACTURA = 'Factura';
    case OTRO = 'Otro';
}
