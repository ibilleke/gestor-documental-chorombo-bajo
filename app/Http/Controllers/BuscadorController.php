<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCitacion;
use App\Enums\EstadoPermisoAdministrativo;
use App\Enums\TipoDocumento;
use App\Http\Requests\BuscarDocumentosRequest;
use App\Models\Documento;
use App\Models\Rol;
use App\Models\User;
use Illuminate\View\View;

class BuscadorController extends Controller
{
    /**
     * Documentos de todos los módulos que el usuario puede abrir (HU-07).
     */
    public function __invoke(BuscarDocumentosRequest $request): View
    {
        $usuario = $request->user();
        $filtros = array_filter($request->validated(), filled(...));

        return view('buscador.index', [
            'documentos' => Documento::visiblesPara($usuario)->filtrar($filtros)
                ->with('rol', 'correspondencia', 'permisoAdministrativo', 'citacion.estudiante', 'acuerdoApoderado.estudiante', 'reunionComunal')
                ->latest('fecha')->latest('id')
                ->paginate(20)->withQueryString(),
            'filtros' => $filtros,
            'tipos' => $this->tiposVisibles($usuario),
            'estados' => $this->estadosVisibles($usuario),
            'roles' => Rol::whereIn('id', Documento::visiblesPara($usuario)->select('rol_id'))->orderBy('nombre')->pluck('nombre', 'id'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function tiposVisibles(User $usuario): array
    {
        $tipos = array_filter(TipoDocumento::cases(), fn (TipoDocumento $tipo) => $usuario->tienePermiso($tipo->permiso('ver'))
            || ($tipo === TipoDocumento::PermisoAdministrativo && $usuario->tienePermiso('permisos_administrativos.crear')));

        return array_column($tipos, 'value', 'value');
    }

    /**
     * Solo los permisos administrativos y las citaciones tienen estado.
     *
     * @return array<string, string>
     */
    private function estadosVisibles(User $usuario): array
    {
        $tipos = $this->tiposVisibles($usuario);

        return array_column([
            ...isset($tipos[TipoDocumento::PermisoAdministrativo->value]) ? EstadoPermisoAdministrativo::cases() : [],
            ...isset($tipos[TipoDocumento::Citacion->value]) ? EstadoCitacion::cases() : [],
        ], 'value', 'value');
    }
}
