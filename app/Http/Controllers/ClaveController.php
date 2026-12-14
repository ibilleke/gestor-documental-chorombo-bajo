<?php

namespace App\Http\Controllers;

use App\Enums\AccionBitacora;
use App\Http\Requests\CambiarClaveRequest;
use App\Services\BitacoraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClaveController extends Controller
{
    public function edit(): View
    {
        return view('auth.cambiar-clave');
    }

    public function update(CambiarClaveRequest $request, BitacoraService $bitacora): RedirectResponse
    {
        $usuario = $request->user();

        DB::transaction(function () use ($request, $usuario, $bitacora) {
            $usuario->forceFill([
                'password' => $request->validated('password'),
                'debe_cambiar_clave' => false,
            ])->save();

            $bitacora->registrar(AccionBitacora::ClaveCambiada, $usuario, $usuario);
        });

        // Las demás sesiones de la cuenta se cierran con el middleware auth.session
        $request->session()->regenerate();

        return redirect()->route('panel')->with('exito', 'Su contraseña fue cambiada correctamente.');
    }
}
