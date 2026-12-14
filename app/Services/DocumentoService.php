<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Models\Documento;
use App\Models\Rol;
use App\Models\User;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Operaciones comunes a todos los módulos. Cada una queda en la bitácora.
 * Los permisos se revisan antes, con DocumentoPolicy.
 */
class DocumentoService
{
    public const DISCO = 'documentos';

    public function __construct(private BitacoraService $bitacora) {}

    /**
     * @param  array<string, mixed>  $datos  Tipo, título, fecha y marca de confidencial.
     * @param  Closure(Documento): mixed|null  $detalle  Guarda los datos propios del módulo en la misma transacción.
     */
    public function registrar(User $autor, Rol $rolEmisor, array $datos, ?UploadedFile $archivo = null, ?Closure $detalle = null): Documento
    {
        return $this->conArchivo($archivo, function (array $datosArchivo) use ($autor, $rolEmisor, $datos, $detalle) {
            $documento = Documento::create([
                ...$datos, ...$datosArchivo, 'user_id' => $autor->id, 'rol_id' => $rolEmisor->id,
            ]);
            $detalle?->__invoke($documento);
            $this->bitacora->registrar(AccionBitacora::DocumentoRegistrado, $autor, documento: $documento);

            return $documento;
        });
    }

    /**
     * Adjunta el archivo o reemplaza el vigente. El anterior se conserva en el disco y su ruta queda en
     * la bitácora, porque ningún archivo se elimina físicamente desde la interfaz (BRIEF §9.6).
     */
    public function adjuntarArchivo(User $autor, Documento $documento, UploadedFile $archivo): void
    {
        $this->conArchivo($archivo, function (array $datosArchivo) use ($autor, $documento) {
            $anterior = $documento->archivo_ruta;
            $documento->update($datosArchivo);
            $this->bitacora->registrar(
                AccionBitacora::DocumentoArchivoAdjuntado, $autor, documento: $documento,
                detalle: $anterior ? "Reemplaza a {$anterior}" : null,
            );
        });
    }

    public function registrarDescarga(User $autor, Documento $documento): void
    {
        $this->bitacora->registrar(AccionBitacora::DocumentoDescargado, $autor, documento: $documento);
    }

    public function eliminar(User $autor, Documento $documento, string $motivo): void
    {
        DB::transaction(function () use ($autor, $documento, $motivo) {
            $documento->forceFill(['eliminado_por' => $autor->id, 'motivo_eliminacion' => $motivo])->save();
            $documento->delete();
            $this->bitacora->registrar(AccionBitacora::DocumentoEliminado, $autor, documento: $documento);
        });
    }

    /**
     * Guarda el archivo con un nombre generado por el sistema y lo retira si la transacción falla.
     *
     * @template T
     *
     * @param  Closure(array<string, mixed>): T  $operacion
     * @return T
     */
    private function conArchivo(?UploadedFile $archivo, Closure $operacion): mixed
    {
        $datos = [];

        if ($archivo) {
            $extension = strtolower($archivo->getClientOriginalExtension());
            $nombre = pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME);
            $datos = [
                'archivo_ruta' => $archivo->storeAs(now()->format('Y/m'), Str::uuid().'.'.$extension, self::DISCO),
                'archivo_nombre' => Str::limit($nombre, 200, '').'.'.$extension,
                'tamano_kb' => (int) ceil($archivo->getSize() / 1024),
            ];
        }

        try {
            return DB::transaction(fn () => $operacion($datos));
        } catch (Throwable $e) {
            if ($archivo) {
                Storage::disk(self::DISCO)->delete($datos['archivo_ruta']);
            }

            throw $e;
        }
    }
}
