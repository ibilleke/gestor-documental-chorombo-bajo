<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Enums\EstadoCompromiso;
use App\Enums\TipoDocumento;
use App\Enums\TipoRed;
use App\Models\Compromiso;
use App\Models\Documento;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Material de reuniones comunales y sus compromisos (HU-06). Cada cambio en los compromisos
 * queda en la bitácora como una edición de la reunión.
 */
class ReunionComunalService
{
    public function __construct(private DocumentoService $documentos, private BitacoraService $bitacora) {}

    /**
     * @param  array{titulo: string, tipo_red: TipoRed, fecha: string, confidencial: bool}  $datos
     */
    public function registrar(User $autor, Rol $rolEmisor, array $datos, UploadedFile $archivo): Documento
    {
        return $this->documentos->registrar($autor, $rolEmisor, [
            'tipo' => TipoDocumento::ReunionComunal,
            'titulo' => $datos['titulo'],
            'fecha' => $datos['fecha'],
            'confidencial' => $datos['confidencial'],
        ], $archivo, fn (Documento $documento) => $documento->reunionComunal()->create([
            'tipo_red' => $datos['tipo_red'],
            'fecha' => $datos['fecha'],
        ]));
    }

    /**
     * @param  array{titulo: string, tipo_red: TipoRed, fecha: string, confidencial: ?bool}  $datos
     */
    public function actualizar(User $autor, Documento $documento, array $datos): void
    {
        DB::transaction(function () use ($autor, $documento, $datos) {
            $reunion = $documento->reunionComunal;
            $anterior = "{$documento->titulo}, {$reunion->tipo_red->value}, {$reunion->fecha->format('d-m-Y')}";

            $reunion->fill(['tipo_red' => $datos['tipo_red'], 'fecha' => $datos['fecha']]);
            $documento->fill(array_filter([
                'titulo' => $datos['titulo'], 'fecha' => $datos['fecha'], 'confidencial' => $datos['confidencial'],
            ], fn ($valor) => $valor !== null));

            if (! $reunion->isDirty() && ! $documento->isDirty()) {
                return;
            }

            $reunion->save();
            $documento->save();
            $this->bitacora->registrar(AccionBitacora::DocumentoEditado, $autor, documento: $documento, detalle: "Antes: {$anterior}");
        });
    }

    public function agregarCompromiso(User $autor, Documento $documento, string $descripcion, string $fechaLimite): Compromiso
    {
        return DB::transaction(function () use ($autor, $documento, $descripcion, $fechaLimite) {
            $compromiso = $documento->reunionComunal->compromisos()->create([
                'descripcion' => $descripcion, 'fecha_limite' => $fechaLimite, 'estado' => EstadoCompromiso::Pendiente,
            ]);
            $this->registrarCambio($autor, $documento, "Compromiso agregado: {$descripcion}");

            return $compromiso;
        });
    }

    public function cambiarEstado(User $autor, Compromiso $compromiso, EstadoCompromiso $estado): void
    {
        DB::transaction(function () use ($autor, $compromiso, $estado) {
            $compromiso->update(['estado' => $estado]);
            $this->registrarCambio($autor, $compromiso->reunionComunal->documento, "Compromiso {$estado->value}: {$compromiso->descripcion}");
        });
    }

    public function eliminarCompromiso(User $autor, Compromiso $compromiso): void
    {
        DB::transaction(function () use ($autor, $compromiso) {
            $compromiso->delete();
            $this->registrarCambio($autor, $compromiso->reunionComunal->documento, "Compromiso eliminado: {$compromiso->descripcion}");
        });
    }

    private function registrarCambio(User $autor, Documento $documento, string $detalle): void
    {
        $this->bitacora->registrar(AccionBitacora::DocumentoEditado, $autor, documento: $documento, detalle: mb_strimwidth($detalle, 0, 255, '…'));
    }
}
