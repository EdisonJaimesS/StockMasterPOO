<?php
namespace StockMaster\Modelos;

use DateTimeImmutable;
use StockMaster\Enums\EstadoCaja;
use StockMaster\Excepciones\ValidacionException;

/**
 * Turno de caja de un usuario. Lleva el efectivo esperado: lo que se contó
 * al abrir, más las ventas en efectivo, menos los gastos en efectivo.
 */
class Caja extends Entidad
{
    private float $monedas = 0;
    private float $billetes = 0;
    private float $total = 0;
    private ?string $novedad = null;
    private DateTimeImmutable $fecha;

    public function __construct(
        private int $idUsuario,
        private float $efectivoEsperado,
        private EstadoCaja $estado = EstadoCaja::ACTIVA,
        ?DateTimeImmutable $fecha = null,
        ?int $id = null
    ) {
        $this->fecha = $fecha ?? new DateTimeImmutable();
        $this->id = $id;
    }

    /** Abre la caja con el conteo inicial de monedas y billetes. */
    public static function abrir(int $idUsuario, float $monedas, float $billetes): self
    {
        self::noNegativo($monedas, 'monedas');
        self::noNegativo($billetes, 'billetes');
        $caja = new self($idUsuario, $monedas + $billetes);
        $caja->monedas = $monedas;
        $caja->billetes = $billetes;
        $caja->total = $monedas + $billetes;
        return $caja;
    }

    public function registrarIngresoEfectivo(float $valor): void
    {
        $this->exigirActiva();
        $this->efectivoEsperado += $valor;
    }

    public function registrarEgresoEfectivo(float $valor): void
    {
        $this->exigirActiva();
        if ($valor > $this->efectivoEsperado) {
            throw new ValidacionException('No hay suficiente efectivo en caja para este gasto.');
        }
        $this->efectivoEsperado -= $valor;
    }

    /**
     * Cierra la caja con el conteo final. Si el dinero contado no coincide con
     * el esperado, deja registrada la novedad automáticamente.
     * @return float diferencia (positiva = sobrante, negativa = faltante)
     */
    public function cerrar(float $monedas, float $billetes, ?string $observacion = null): float
    {
        $this->exigirActiva();
        $this->monedas = self::noNegativo($monedas, 'monedas');
        $this->billetes = self::noNegativo($billetes, 'billetes');
        $this->total = $monedas + $billetes;
        $this->estado = EstadoCaja::CERRADA;
        $this->fecha = new DateTimeImmutable();

        $diferencia = $this->total - $this->efectivoEsperado;
        if ($diferencia != 0) {
            $tipo = $diferencia > 0 ? 'Sobrante' : 'Faltante';
            $this->novedad = sprintf('%s de $%s. %s', $tipo, number_format(abs($diferencia), 0, ',', '.'), $observacion ?? '');
        } else {
            $this->novedad = $observacion ?: 'Ninguna novedad';
        }
        return $diferencia;
    }

    public function estaActiva(): bool { return $this->estado === EstadoCaja::ACTIVA; }
    public function getEfectivoEsperado(): float { return $this->efectivoEsperado; }
    public function getNovedad(): ?string { return $this->novedad; }
    public function getIdUsuario(): int { return $this->idUsuario; }

    private function exigirActiva(): void
    {
        if (!$this->estaActiva()) {
            throw new ValidacionException('La caja está cerrada.');
        }
    }

    public function aFila(): array
    {
        return [
            'efectivoesperado_caja' => (string) $this->efectivoEsperado,
            'monedas_caja' => (string) $this->monedas,
            'billetes_caja' => (string) $this->billetes,
            'total_caja' => (string) $this->total,
            'estado_caja' => $this->estado->value,
            'descreporte_caja' => $this->novedad,
            'fecha_caja' => $this->fecha->format('Y-m-d H:i:s'),
            'id_usCaja' => $this->idUsuario,
        ];
    }

    public static function desdeFila(array $f): static
    {
        $caja = new static((int) $f['id_usCaja'], (float) $f['efectivoesperado_caja'],
            EstadoCaja::tryFrom((string) $f['estado_caja']) ?? EstadoCaja::CERRADA,
            new DateTimeImmutable($f['fecha_caja']), (int) $f['id_caja']);
        $caja->monedas = (float) $f['monedas_caja'];
        $caja->billetes = (float) $f['billetes_caja'];
        $caja->total = (float) $f['total_caja'];
        $caja->novedad = $f['descreporte_caja'];
        return $caja;
    }
}
