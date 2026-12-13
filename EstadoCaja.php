<?php
namespace StockMaster\Enums;

/** Estados posibles de un turno de caja (caja.estado_caja) */
enum EstadoCaja: string
{
    case ACTIVA = 'Activa';
    case CERRADA = 'Cerrada';
}
