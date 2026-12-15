<?php

namespace App\Http\Controllers;

use App\Enums\AccionBitacora;
use App\Http\Requests\AdjuntarArchivoRequest;
use App\Http\Requests\EliminarDocumentoRequest;
use App\Models\Documento;
use App\Services\DocumentoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentoController extends Controller
{
    public function __construct(private DocumentoService $documentos) {}

    public function show(Request $request, Documento $documento): View
    {
        return view('documentos.detalle', [
            'documento' => $documento->load('user', 'rol', 'correspondencia', 'permisoAdministrativo.funcionario', 'acuerdoApoderado.estudiante.apoderado', 'citacion.estudiante', 'citacion.apoderado', 'citacion.funcionario', 'reunionComunal.compromisos'),
            // Las consultas se revisan en la bitácora: aquí desplazarían los cambios del documento
            'historial' => $request->user()->tienePermiso('bitacora.ver')
                ? $documento->bitacoras()->with('user')->where('accion', '!=', AccionBitacora::DocumentoConsultado)->latest('id')->limit(20)->get()
                : null,
        ]);
    }

    /**
     * Única vía para obtener un archivo: el disco es privado y no tiene URL.
     */
    public function descargar(Request $request, Documento $documento): StreamedResponse
    {
        $disco = Storage::disk(DocumentoService::DISCO);
        abort_unless($documento->archivo_ruta && $disco->exists($documento->archivo_ruta), 404);

        $this->documentos->registrarDescarga($request->user(), $documento);

        return $disco->download($documento->archivo_ruta, $documento->archivo_nombre, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function adjuntar(AdjuntarArchivoRequest $request, Documento $documento): RedirectResponse
    {
        $this->documentos->adjuntarArchivo($request->user(), $documento, $request->file('archivo'));

        return redirect()->route('documentos.show', $documento)->with('exito', 'El archivo fue adjuntado correctamente.');
    }

    public function destroy(EliminarDocumentoRequest $request, Documento $documento): RedirectResponse
    {
        $this->documentos->eliminar($request->user(), $documento, $request->validated('motivo'));

        return redirect()->route($documento->tipo->rutaListado())->with('exito', 'El documento fue eliminado y quedó en la papelera. Se puede recuperar.');
    }
}
