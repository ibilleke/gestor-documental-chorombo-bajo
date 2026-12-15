<?php

namespace App\Http\Controllers;

use App\Enums\AccionBitacora;
use App\Http\Requests\FiltrarBitacoraRequest;
use App\Models\Bitacora;
use App\Models\User;
use Illuminate\View\View;

class BitacoraController extends Controller
{
    /**
     * Consulta de solo lectura (HU-08).
     */
    public function __invoke(FiltrarBitacoraRequest $request): View
    {
        $filtros = array_filter($request->validated(), filled(...));
        $veReservados = $request->user()->can('bitacora.ver_reservada');
        $acciones = array_filter(AccionBitacora::cases(), fn (AccionBitacora $accion) => $veReservados || ! $accion->esReservada());

        return view('bitacora.index', [
            'registros' => Bitacora::visiblesPara($request->user())->filtrar($filtros)
                ->with('user', 'afectado', 'rol', 'estudiante', 'documento')
                ->latest('id')->paginate(30)->withQueryString(),
            'filtros' => $filtros,
            'usuarios' => User::orderBy('name')->pluck('name', 'id'),
            'acciones' => collect($acciones)->mapWithKeys(fn (AccionBitacora $accion) => [$accion->value => $accion->etiqueta()])->sort(),
        ]);
    }
}
