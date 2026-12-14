<?php

namespace App\Http\Controllers;

use App\Models\SolicitudRol;
use App\Services\GestionRolesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SolicitudRolController extends Controller
{
    public function __construct(private readonly GestionRolesService $gestionRoles) {}

    public function index(): View
    {
        return view('solicitudes-rol.index', [
            'solicitudes' => SolicitudRol::pendientes()->with(['user', 'rol', 'solicitante'])->oldest('id')->get(),
        ]);
    }

    public function aprobar(Request $request, SolicitudRol $solicitud): RedirectResponse
    {
        $this->gestionRoles->resolver($request->user(), $solicitud, aprobar: true);

        return redirect()->route('solicitudes-rol.index')->with('exito', 'La solicitud fue aprobada y el cambio ya está aplicado.');
    }

    public function rechazar(Request $request, SolicitudRol $solicitud): RedirectResponse
    {
        $this->gestionRoles->resolver($request->user(), $solicitud, aprobar: false);

        return redirect()->route('solicitudes-rol.index')->with('exito', 'La solicitud fue rechazada. Los roles del usuario no cambiaron.');
    }
}
