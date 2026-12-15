<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Enums\EstadoCitacion;
use App\Enums\MotivoCitacion;
use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Registro y seguimiento de las citaciones a apoderados (HU-04). No envía avisos (BRIEF §15, D9).
 */
class CitacionService
{
    public function __construct(private DocumentoService $documentos, private BitacoraService $bitacora) {}

    /**
     * El apoderado citado es el que el estudiante tiene al registrar: se conserva aunque después cambie.
     *
     * @param  array{estudiante_id: int, funcionario_id: int, fecha_hora: string, motivo: MotivoCitacion, confidencial: bool}  $datos
     */
    public function registrar(User $autor, Rol $rolEmisor, array $datos, ?UploadedFile $archivo = null): Documento
    {
        $estudiante = Estudiante::findOrFail($datos['estudiante_id']);

        return $this->documentos->registrar($autor, $rolEmisor, [
            'tipo' => TipoDocumento::Citacion,
            'titulo' => $this->titulo($estudiante, $datos['fecha_hora']),
            'fecha' => today(),
            'confidencial' => $datos['confidencial'],
        ], $archivo, fn (Documento $documento) => $documento->citacion()->create([
            'estudiante_id' => $estudiante->id,
            'apoderado_id' => $estudiante->apoderado_id,
            'funcionario_id' => $datos['funcionario_id'],
            'fecha_hora' => $datos['fecha_hora'],
            'motivo' => $datos['motivo'],
            'estado' => EstadoCitacion::Programada,
        ]));
    }

    /**
     * Corrige los datos. La fecha y hora se cambian aquí solo mientras la citación no se ha reprogramado ni resuelto.
     *
     * @param  array{funcionario_id: int, fecha_hora: ?string, motivo: MotivoCitacion, confidencial: ?bool}  $datos
     */
    public function actualizar(User $autor, Documento $documento, array $datos): void
    {
        DB::transaction(function () use ($autor, $documento, $datos) {
            $citacion = $documento->citacion;
            $anterior = "{$citacion->motivo->value}, funcionario {$citacion->funcionario_id}, {$citacion->fecha_hora->format('d-m-Y H:i')}";

            $citacion->fill([
                'funcionario_id' => $datos['funcionario_id'],
                'motivo' => $datos['motivo'],
                'fecha_hora' => $datos['fecha_hora'] ?? $citacion->fecha_hora,
            ]);
            $documento->fill(array_filter([
                'titulo' => $this->titulo($citacion->estudiante, $citacion->fecha_hora),
                'confidencial' => $datos['confidencial'],
            ], fn ($valor) => $valor !== null));

            if (! $citacion->isDirty() && ! $documento->isDirty()) {
                return;
            }

            $citacion->save();
            $documento->save();
            $this->bitacora->registrar(AccionBitacora::DocumentoEditado, $autor, documento: $documento, detalle: "Antes: {$anterior}");
        });
    }

    /**
     * Registra la asistencia o la nueva fecha. El estado anterior queda en la bitácora.
     */
    public function cambiarEstado(User $autor, Documento $documento, EstadoCitacion $estado, ?string $nuevaFecha = null): void
    {
        DB::transaction(function () use ($autor, $documento, $estado, $nuevaFecha) {
            $citacion = $documento->citacion;
            $detalle = "{$citacion->estado->value} → {$estado->value}";

            if ($estado === EstadoCitacion::Reprogramada) {
                $detalle .= ": del {$citacion->fecha_hora->format('d-m-Y H:i')} al ".Carbon::parse($nuevaFecha)->format('d-m-Y H:i');
                $citacion->fecha_hora = $nuevaFecha;
                $documento->update(['titulo' => $this->titulo($citacion->estudiante, $nuevaFecha)]);
            }

            $citacion->estado = $estado;
            $citacion->save();
            $this->bitacora->registrar(AccionBitacora::CitacionEstadoCambiado, $autor, documento: $documento, detalle: $detalle);
        });
    }

    /**
     * "Citación · Estudiante Ficticio A (18-12-2026 10:30)".
     */
    private function titulo(Estudiante $estudiante, Carbon|string $fechaHora): string
    {
        return "Citación · {$estudiante->nombre} (".Carbon::parse($fechaHora)->format('d-m-Y H:i').')';
    }
}
