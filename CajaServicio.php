<?php
namespace StockMaster\Servicios;

use StockMaster\Excepciones\ValidacionException;
use StockMaster\Modelos\Caja;
use StockMaster\Repositorios\CajaRepositorio;

/** Apertura y cierre del turno de caja. */
class CajaServicio extends Servicio
{
    private CajaRepositorio $cajas;

    public function __construct(?\PDO $db = null)
    {
        parent::__construct($db);
        $this->cajas = new CajaRepositorio($this->db);
    }

    public function abrir(int $idUsuario, float $monedas, float $billetes): Caja
    {
        return $this->enTransaccion(function () use ($idUsuario, $monedas, $billetes) {
            if ($this->cajas->cajaActiva(true)) {
                throw new ValidacionException('Ya hay una caja abierta. Ciérrela antes de abrir otra.');
            }
            $caja = Caja::abrir($idUsuario, $monedas, $billetes);
            $this->cajas->guardar($caja);
            return $caja;
        });
    }

    /** @return float diferencia entre lo contado y lo esperado */
    public function cerrar(float $monedas, float $billetes, ?string $observacion = null): float
    {
        return $this->enTransaccion(function () use ($monedas, $billetes, $observacion) {
            $caja = $this->cajaActiva(true);
            $diferencia = $caja->cerrar($monedas, $billetes, $observacion);
            $this->cajas->guardar($caja);
            return $diferencia;
        });
    }

    public function cajaActiva(bool $bloquear = false): Caja
    {
        return $this->cajas->cajaActiva($bloquear)
            ?? throw new ValidacionException('No hay una caja abierta.');
    }
}
