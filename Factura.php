<?php
namespace StockMaster\Modelos;

use StockMaster\Excepciones\ValidacionException;

/** Factura de compra a un proveedor, que se paga con uno o varios abonos. */
class Factura extends Entidad
{
    public function __construct(
        private string $fecha,
        private float $total,
        private float $abonado,
        private string $estado,
        private int $idProveedor,
        ?int $id = null
    ) {
        $this->id = $id;
    }

    public function saldoPendiente(): float
    {
        return $this->total - $this->abonado;
    }

    /** Registra un abono; la factura pasa a "Pagado" cuando el saldo llega a cero. */
    public function registrarAbono(float $valor): void
    {
        if ($valor <= 0) {
            throw new ValidacionException('El abono debe ser mayor que cero.');
        }
        if ($valor > $this->saldoPendiente()) {
            throw new ValidacionException(sprintf(
                'El abono ($%s) supera el saldo pendiente de la factura ($%s).',
                number_format($valor, 0, ',', '.'),
                number_format($this->saldoPendiente(), 0, ',', '.')
            ));
        }
        $this->abonado += $valor;
        $this->estado = $this->saldoPendiente() == 0 ? 'Pagado' : 'Pendiente';
    }

    public function getEstado(): string { return $this->estado; }

    public function aFila(): array
    {
        return [
            'fecha_fac' => $this->fecha,
            'total_fac' => (string) $this->total,
            'estado_fac' => $this->estado,
            'abono_fac' => (string) $this->abonado,
            'id_provFac' => $this->idProveedor,
        ];
    }

    public static function desdeFila(array $f): static
    {
        return new static($f['fecha_fac'], (float) $f['total_fac'], (float) $f['abono_fac'],
            $f['estado_fac'], (int) $f['id_provFac'], (int) $f['id_fac']);
    }
}
