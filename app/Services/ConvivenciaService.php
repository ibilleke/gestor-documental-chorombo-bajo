<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Enums\TipoAcuerdo;
use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Acuerdos, entrevistas, expedientes y activaciones de protocolo (HU-05; BRIEF §15, D7).
 * Son confidenciales por definición: el modelo Documento aplica la marca al guardar.
 */
class ConvivenciaService
{
    public function __construct(private DocumentoService $documentos, private BitacoraService $bitacora) {}

    /**
     * @param  array{tipo: TipoAcuerdo, estudiante_id: int, fecha: string, ambito: string, fecha_firma: ?string}  $datos
     */
    public function registrar(User $autor, Rol $rolEmisor, array $datos, UploadedFile $archivo): Documento
    {
        return $this->documentos->registrar($autor, $rolEmisor, [
            'tipo' => TipoDocumento::Convivencia,
            'titulo' => $this->titulo($datos),
            'fecha' => $datos['fecha'],
        ], $archivo, fn (Documento $documento) => $documento->acuerdoApoderado()->create($this->datosDetalle($datos)));
    }

    /**
     * @param  array{tipo: TipoAcuerdo, estudiante_id: int, fecha: string, ambito: string, fecha_firma: ?string}  $datos
     */
    public function actualizar(User $autor, Documento $documento, array $datos): void
    {
        DB::transaction(function () use ($autor, $documento, $datos) {
            $detalle = $documento->acuerdoApoderado;
            $anterior = $this->resumen($documento);

            $detalle->fill($this->datosDetalle($datos));
            $documento->fill(['fecha' => $datos['fecha'], 'titulo' => $this->titulo($datos)]);

            if (! $detalle->isDirty() && ! $documento->isDirty()) {
                return;
            }

            $detalle->save();
            $documento->save();
            $this->bitacora->registrar(AccionBitacora::DocumentoEditado, $autor, documento: $documento, detalle: "Antes: {$anterior}");
        });
    }

    /**
     * "Entrevista · Estudiante Ficticio A (14-12-2026)".
     *
     * @param  array{tipo: TipoAcuerdo, estudiante_id: int, fecha: string}  $datos
     */
    private function titulo(array $datos): string
    {
        $estudiante = Estudiante::findOrFail($datos['estudiante_id']);

        return "{$datos['tipo']->value} · {$estudiante->nombre} (".Carbon::parse($datos['fecha'])->format('d-m-Y').')';
    }

    /**
     * Datos anteriores para la bitácora. Sin el nombre del estudiante: la bitácora ya guarda su identificador.
     */
    private function resumen(Documento $documento): string
    {
        $detalle = $documento->acuerdoApoderado;

        return "{$detalle->tipo->value}, estudiante {$detalle->estudiante_id}, {$documento->fecha->format('d-m-Y')}, ámbito {$detalle->ambito}"
            .($detalle->fecha_firma ? ", firmado el {$detalle->fecha_firma->format('d-m-Y')}" : ', sin firma');
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function datosDetalle(array $datos): array
    {
        return [
            'tipo' => $datos['tipo'],
            'estudiante_id' => $datos['estudiante_id'],
            'ambito' => $datos['ambito'],
            'fecha_firma' => $datos['tipo']->seFirma() ? $datos['fecha_firma'] : null,
        ];
    }
}
