<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Enums\EstadoPermisoAdministrativo;
use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Models\Funcionario;
use App\Models\PermisoAdministrativo;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Solicitud y V°B° de los permisos administrativos (HU-03; BRIEF §15, D4 y D5).
 * La ficha del funcionario se bloquea en cada operación, para que dos solicitudes simultáneas
 * no superen sus días disponibles.
 */
class PermisoAdministrativoService
{
    public function __construct(private DocumentoService $documentos, private BitacoraService $bitacora) {}

    /**
     * Días de lunes a viernes, ambas fechas incluidas. Los feriados los descuenta quien registra.
     */
    public static function diasHabiles(Carbon $inicio, Carbon $termino): int
    {
        return (int) $inicio->copy()->startOfDay()->diffInWeekdays($termino->copy()->startOfDay()->addDay());
    }

    /**
     * @param  array{fecha_inicio: string, fecha_termino: string, dias: float}  $datos
     * @param  bool  $autorizadoPorSostenedor  Permiso de quien dirige la escuela: se registra ya aprobado.
     */
    public function registrar(
        User $autor, Rol $rolEmisor, Funcionario $funcionario, array $datos, ?UploadedFile $archivo = null, bool $autorizadoPorSostenedor = false,
    ): Documento {
        return $this->documentos->registrar($autor, $rolEmisor, [
            'tipo' => TipoDocumento::PermisoAdministrativo,
            'titulo' => $this->titulo($funcionario, $datos),
            'fecha' => today(),
        ], $archivo, function (Documento $documento) use ($autor, $funcionario, $datos, $autorizadoPorSostenedor) {
            $this->validarDisponibilidad($funcionario, $datos);

            $documento->permisoAdministrativo()->create([
                ...$datos,
                'funcionario_id' => $funcionario->id,
                'estado' => $autorizadoPorSostenedor ? EstadoPermisoAdministrativo::Aprobado : EstadoPermisoAdministrativo::Pendiente,
                'autorizado_por_sostenedor' => $autorizadoPorSostenedor,
                'resuelto_en' => $autorizadoPorSostenedor ? now() : null,
            ]);

            if ($autorizadoPorSostenedor) {
                $this->bitacora->registrar(AccionBitacora::PermisoAprobado, $autor, documento: $documento, detalle: 'Autorizado por el sostenedor');
            }
        });
    }

    /**
     * @param  array{fecha_inicio: string, fecha_termino: string, dias: float}  $datos
     */
    public function actualizar(User $autor, Documento $documento, array $datos): void
    {
        DB::transaction(function () use ($autor, $documento, $datos) {
            $permiso = $this->bloquearPendiente($documento);
            $this->validarDisponibilidad($permiso->funcionario, $datos, $permiso);

            $anterior = $permiso->resumen();
            $permiso->fill($datos);

            if (! $permiso->isDirty()) {
                return;
            }

            $permiso->save();
            $documento->update(['titulo' => $this->titulo($permiso->funcionario, $datos)]);
            $this->bitacora->registrar(AccionBitacora::DocumentoEditado, $autor, documento: $documento, detalle: "Antes: {$anterior}");
        });
    }

    public function aprobar(User $autor, Documento $documento): void
    {
        DB::transaction(function () use ($autor, $documento) {
            $permiso = $this->bloquearPendiente($documento);
            $saldo = Funcionario::conDiasPermiso($permiso->fecha_inicio->year)->find($permiso->funcionario_id);

            // Los días anuales pudieron cambiar después de la solicitud
            if ($permiso->dias > $saldo->diasDisponibles()) {
                throw ValidationException::withMessages([
                    'estado' => 'No se puede aprobar: el funcionario tiene '.self::formatear($saldo->diasDisponibles()).' días disponibles.',
                ]);
            }

            $this->resolver($autor, $permiso, EstadoPermisoAdministrativo::Aprobado);
            $this->bitacora->registrar(AccionBitacora::PermisoAprobado, $autor, documento: $documento);
        });
    }

    public function rechazar(User $autor, Documento $documento, string $motivo): void
    {
        DB::transaction(function () use ($autor, $documento, $motivo) {
            $this->resolver($autor, $this->bloquearPendiente($documento), EstadoPermisoAdministrativo::Rechazado, $motivo);
            $this->bitacora->registrar(AccionBitacora::PermisoRechazado, $autor, documento: $documento);
        });
    }

    /**
     * Un permiso rechazado no ocupa días ni fechas. Los demás deben tener cupo, igual que al solicitarlos.
     */
    public function validarRestauracion(PermisoAdministrativo $permiso): void
    {
        if ($permiso->estado !== EstadoPermisoAdministrativo::Rechazado) {
            $this->validarDisponibilidad($permiso->funcionario, [
                'fecha_inicio' => $permiso->fecha_inicio->toDateString(),
                'fecha_termino' => $permiso->fecha_termino->toDateString(),
                'dias' => $permiso->dias,
            ]);
        }
    }

    /**
     * Número de días con coma decimal y sin ceros sobrantes: 1, 0,5.
     */
    public static function formatear(float $dias): string
    {
        return str_replace('.', ',', (string) $dias);
    }

    private function resolver(User $autor, PermisoAdministrativo $permiso, EstadoPermisoAdministrativo $estado, ?string $motivo = null): void
    {
        $permiso->update([
            'estado' => $estado, 'motivo_rechazo' => $motivo, 'resuelto_por' => $autor->id, 'resuelto_en' => now(),
        ]);
    }

    private function bloquearPendiente(Documento $documento): PermisoAdministrativo
    {
        Funcionario::lockForUpdate()->find($documento->permisoAdministrativo->funcionario_id);
        $permiso = $documento->permisoAdministrativo()->lockForUpdate()->first();

        if ($permiso->estado !== EstadoPermisoAdministrativo::Pendiente) {
            throw ValidationException::withMessages(['estado' => 'Otra persona ya resolvió esta solicitud.']);
        }

        return $permiso;
    }

    /**
     * Las solicitudes pendientes también ocupan días: de otro modo se podrían pedir más de los que corresponden.
     *
     * @param  array{fecha_inicio: string, fecha_termino: string, dias: float}  $datos
     */
    private function validarDisponibilidad(Funcionario $funcionario, array $datos, ?PermisoAdministrativo $propio = null): void
    {
        Funcionario::lockForUpdate()->find($funcionario->id);

        $anio = Carbon::parse($datos['fecha_inicio'])->year;
        $saldo = Funcionario::conDiasPermiso($anio)->find($funcionario->id);
        $libres = $saldo->diasDisponibles() - $saldo->dias_pendientes + ($propio?->fecha_inicio->year === $anio ? $propio->dias : 0);

        if ($datos['dias'] > $libres) {
            throw ValidationException::withMessages([
                'dias' => 'Quedan '.self::formatear(max(0, $libres))." días disponibles en {$anio}, descontando las solicitudes pendientes.",
            ]);
        }

        $simultaneos = $funcionario->permisosAdministrativos()->vigentes()->whereKeyNot($propio?->id)
            ->where('fecha_inicio', '<=', $datos['fecha_termino'])->where('fecha_termino', '>=', $datos['fecha_inicio'])
            ->pluck('dias');

        // Dos medias jornadas pueden coincidir en un mismo día
        $mediasJornadas = $simultaneos->count() === 1 && $simultaneos->first() === 0.5
            && $datos['dias'] === 0.5 && $datos['fecha_inicio'] === $datos['fecha_termino'];

        if ($simultaneos->isNotEmpty() && ! $mediasJornadas) {
            throw ValidationException::withMessages(['fecha_inicio' => 'Ya existe otro permiso, aprobado o pendiente, en esas fechas.']);
        }
    }

    private function titulo(Funcionario $funcionario, array $datos): string
    {
        return 'Permiso administrativo de '.Str::limit($funcionario->nombre, 200).' ('.Carbon::parse($datos['fecha_inicio'])->format('d-m-Y').')';
    }
}
