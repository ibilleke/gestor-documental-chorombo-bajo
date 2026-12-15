<?php

namespace App\Http\Controllers;

use App\Models\Documento;
use App\Services\PapeleraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PapeleraController extends Controller
{
    public function index(): View
    {
        return view('papelera.index', [
            'documentos' => Documento::onlyTrashed()->with('eliminador')
                ->latest('eliminado_en')->latest('id')->paginate(20),
        ]);
    }

    public function restaurar(Request $request, int $id, PapeleraService $papelera): RedirectResponse
    {
        $papelera->restaurar($request->user(), $id);

        return redirect()->route('papelera.index')->with('exito', 'El documento fue restaurado y volvió a su módulo.');
    }
}
