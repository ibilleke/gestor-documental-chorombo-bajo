<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Enums\ClaseCorrespondencia;
use App\Enums\SentidoCorrespondencia;
use App\Enums\TipoDocumento;
use App\Models\Correspondencia;
use App\Models\Documento;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Folios correlativos por clase y año (HU-02). La restricción única de la base de datos es la
 * última barrera cuando dos personas registran el mismo número al mismo tiempo.
 */
class CorrespondenciaService
{
    private const INTENTOS_RESERVA = 5;

    public function __construct(private DocumentoService $documentos, private BitacoraService $bitacora) {}

    /**
     * Cuenta también los números reservados y los de documentos eliminados: un folio no se reutiliza.
     */
    public function siguienteFolio(ClaseCorrespondencia $clase, int $anio): int
    {
        return (int) Correspondencia::where('clase', $clase)->where('anio_escolar', $anio)->max('folio') + 1;
    }

    /**
     * Explica por qué un folio no está disponible, o devuelve null si se puede usar.
     */
    public function motivoNoDisponible(ClaseCorrespondencia $clase, int $folio, int $anio, ?Correspondencia $ignorar = null): ?string
    {
        $ocupado = Correspondencia::where('clase', $clase)->where('folio', $folio)->where('anio_escolar', $anio)
            ->whereKeyNot($ignorar?->id)->first();

        return match (true) {
            $ocupado === null => null,
            $ocupado->estaReservada() => "El folio N° {$folio} está reservado. Para usarlo, regístrelo desde \"Números reservados\".",
            default => "El folio N° {$folio} ya existe para {$clase->plural()} de {$anio}. El siguiente disponible es el N° {$this->siguienteFolio($clase, $anio)}.",
        };
    }

    /**
     * Un documento recibido se identifica por quien lo envió, su número y el año. Los eliminados no cuentan.
     */
    public function yaFueRecibida(ClaseCorrespondencia $clase, string $numero, string $emisor, int $anio, ?Correspondencia $ignorar = null): bool
    {
        return Correspondencia::where('sentido', SentidoCorrespondencia::Recibida)
            ->where('clase', $clase)->where('numero_origen', $numero)->where('emisor', $emisor)->where('anio_escolar', $anio)
            ->whereKeyNot($ignorar?->id)->has('documento')->exists();
    }

    /**
     * @param  array{sentido: SentidoCorrespondencia, clase: ClaseCorrespondencia, folio: ?int, numero_origen: ?string, fecha: string, materia: string, emisor: string, destinatario: string, confidencial: bool}  $datos
     */
    public function registrar(User $autor, Rol $rolEmisor, array $datos, UploadedFile $archivo, ?Correspondencia $reserva = null): Documento
    {
        return $this->protegerFolio($datos, $reserva, fn () => $this->documentos->registrar(
            $autor, $rolEmisor, $this->datosDocumento($datos), $archivo,
            function (Documento $documento) use ($datos, $reserva) {
                // Se vuelve a leer con bloqueo: otra persona pudo usar la reserva mientras tanto
                $correspondencia = $reserva
                    ? Correspondencia::whereNull('documento_id')->lockForUpdate()->find($reserva->id)
                    : new Correspondencia;

                if (! $correspondencia) {
                    throw ValidationException::withMessages(['folio' => 'Este número reservado ya fue utilizado.']);
                }

                $correspondencia->fill([...$this->datosCorrespondencia($datos), 'documento_id' => $documento->id])->save();
            },
        ));
    }

    /**
     * @param  array<string, mixed>  $datos  Los mismos de registrar().
     */
    public function actualizar(User $autor, Documento $documento, array $datos): void
    {
        $correspondencia = $documento->correspondencia;

        $this->protegerFolio($datos, $correspondencia, fn () => DB::transaction(function () use ($autor, $documento, $correspondencia, $datos) {
            $anterior = $correspondencia->identificacion();
            $documento->fill($this->datosDocumento($datos));
            $correspondencia->fill($this->datosCorrespondencia($datos));
            $campos = array_diff(array_keys([...$documento->getDirty(), ...$correspondencia->getDirty()]), ['titulo', 'anio_escolar']);

            if ($campos === []) {
                return;
            }

            $documento->save();
            $correspondencia->save();

            $detalle = 'Campos: '.implode(', ', $campos);
            if ($anterior !== $correspondencia->identificacion()) {
                $detalle .= ". Antes: {$anterior}";
            }
            $this->bitacora->registrar(AccionBitacora::DocumentoEditado, $autor, documento: $documento, detalle: $detalle);
        }));
    }

    /**
     * Reserva el siguiente número del año en curso (BRIEF §15, D6).
     */
    public function reservar(User $autor, ClaseCorrespondencia $clase, string $motivo): Correspondencia
    {
        $anio = today()->year;

        // Si otra persona toma el número en el mismo instante, se intenta con el siguiente
        return retry(self::INTENTOS_RESERVA, fn () => DB::transaction(function () use ($autor, $clase, $anio, $motivo) {
            $reserva = Correspondencia::create([
                'clase' => $clase, 'folio' => $this->siguienteFolio($clase, $anio), 'anio_escolar' => $anio,
                'motivo_reserva' => $motivo, 'reservada_por' => $autor->id,
            ]);
            $this->bitacora->registrar(AccionBitacora::FolioReservado, $autor, detalle: $reserva->identificacion());

            return $reserva;
        }), when: fn ($e) => $e instanceof UniqueConstraintViolationException);
    }

    /**
     * Convierte el choque con la restricción única en el aviso de folio duplicado.
     *
     * @template T
     *
     * @param  array<string, mixed>  $datos
     * @param  callable(): T  $operacion
     * @return T
     */
    private function protegerFolio(array $datos, ?Correspondencia $propia, callable $operacion): mixed
    {
        try {
            return $operacion();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'folio' => $this->motivoNoDisponible($datos['clase'], $datos['folio'], Carbon::parse($datos['fecha'])->year, $propia)
                    ?? 'El folio ya no está disponible. Intente nuevamente.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function datosDocumento(array $datos): array
    {
        return [
            'tipo' => TipoDocumento::Correspondencia,
            'titulo' => (new Correspondencia($this->datosCorrespondencia($datos)))->identificacion(),
            'fecha' => $datos['fecha'],
            'confidencial' => $datos['confidencial'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function datosCorrespondencia(array $datos): array
    {
        return [
            'sentido' => $datos['sentido'],
            'clase' => $datos['clase'],
            'folio' => $datos['folio'],
            'numero_origen' => $datos['numero_origen'],
            // El año del folio es el año calendario de la fecha del documento
            'anio_escolar' => Carbon::parse($datos['fecha'])->year,
            'materia' => $datos['materia'],
            'emisor' => $datos['emisor'],
            'destinatario' => $datos['destinatario'],
        ];
    }
}
