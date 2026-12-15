<?php

use App\Http\Controllers\ApoderadoController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\BuscadorController;
use App\Http\Controllers\CitacionController;
use App\Http\Controllers\ClaveController;
use App\Http\Controllers\ConvivenciaController;
use App\Http\Controllers\CorrespondenciaController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\EstudianteController;
use App\Http\Controllers\FuncionarioController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PapeleraController;
use App\Http\Controllers\PermisoAdministrativoController;
use App\Http\Controllers\ProteccionDatosController;
use App\Http\Controllers\ReunionComunalController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\SolicitudRolController;
use App\Http\Controllers\UsuarioController;
use App\Http\Middleware\AsegurarCuentaActiva;
use App\Http\Middleware\ExigirCambioClave;
use App\Http\Middleware\RegistrarConsultaConfidencial;
use App\Models\Documento;
use App\Models\PermisoAdministrativo;
use App\Models\Rol;
use App\Models\SolicitudRol;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel');

Route::get('/proteccion-de-datos', ProteccionDatosController::class)->name('proteccion-datos');

Route::middleware('guest')->group(function () {
    Route::get('/iniciar-sesion', [SesionController::class, 'create'])->name('login');
    Route::post('/iniciar-sesion', [SesionController::class, 'store'])->name('login.store');
});

// auth.session cierra las sesiones abiertas cuando cambia la contraseña de la cuenta
Route::middleware(['auth', 'auth.session', AsegurarCuentaActiva::class])->group(function () {
    Route::post('/cerrar-sesion', [SesionController::class, 'destroy'])->name('logout');
    Route::get('/cambiar-contrasena', [ClaveController::class, 'edit'])->name('clave.edit');
    Route::put('/cambiar-contrasena', [ClaveController::class, 'update'])->name('clave.update')->middleware('throttle:10,1');
});

Route::middleware(['auth', 'auth.session', AsegurarCuentaActiva::class, ExigirCambioClave::class, RegistrarConsultaConfidencial::class])->group(function () {
    Route::get('/panel', PanelController::class)->name('panel');

    Route::get('/buscador', BuscadorController::class)->name('buscador.index')->can('viewAny', Documento::class);
    Route::get('/bitacora', BitacoraController::class)->name('bitacora.index')->can('bitacora.ver');

    Route::prefix('papelera')->name('papelera.')->controller(PapeleraController::class)->group(function () {
        Route::get('/', 'index')->name('index')->can('papelera.ver');
        Route::put('/{id}/restaurar', 'restaurar')->name('restaurar')->can('papelera.restaurar')->whereNumber('id');
    });

    Route::prefix('documentos/{documento}')->name('documentos.')->controller(DocumentoController::class)->group(function () {
        Route::get('/', 'show')->name('show')->can('view', 'documento');
        Route::delete('/', 'destroy')->name('destroy')->can('delete', 'documento');
        Route::get('/archivo', 'descargar')->name('archivo')->can('view', 'documento');
        Route::put('/archivo', 'adjuntar')->name('archivo.update')->can('adjuntar', 'documento');
    });

    Route::prefix('correspondencia')->name('correspondencia.')->controller(CorrespondenciaController::class)->group(function () {
        Route::get('/', 'index')->name('index')->can('correspondencia.ver');
        Route::get('/registrar', 'create')->name('create')->can('correspondencia.crear');
        Route::post('/', 'store')->name('store')->can('correspondencia.crear');
        Route::get('/reservas', 'reservas')->name('reservas')->can('correspondencia.reservar_folio');
        Route::post('/reservas', 'reservar')->name('reservas.store')->can('correspondencia.reservar_folio');
        Route::get('/{documento}/editar', 'edit')->name('edit')->can('update', 'documento');
        Route::put('/{documento}', 'update')->name('update')->can('update', 'documento');
    });

    Route::prefix('permisos-administrativos')->name('permisos-administrativos.')->controller(PermisoAdministrativoController::class)->group(function () {
        Route::get('/', 'index')->name('index')->can('viewAny', PermisoAdministrativo::class);
        Route::get('/solicitar', 'create')->name('create')->can('create', PermisoAdministrativo::class);
        Route::post('/', 'store')->name('store')->can('create', PermisoAdministrativo::class);
        Route::get('/resumen', 'resumen')->name('resumen')->can('permisos_administrativos.ver');
        Route::get('/{documento}/editar', 'edit')->name('edit')->can('update', 'documento');
        Route::put('/{documento}', 'update')->name('update')->can('update', 'documento');
        Route::put('/{documento}/aprobar', 'aprobar')->name('aprobar')->can('resolver', 'documento');
        Route::put('/{documento}/rechazar', 'rechazar')->name('rechazar')->can('resolver', 'documento');
    });

    Route::prefix('citaciones')->name('citaciones.')->controller(CitacionController::class)->group(function () {
        Route::get('/', 'index')->name('index')->can('citaciones.ver');
        Route::get('/registrar', 'create')->name('create')->can('citaciones.crear');
        Route::post('/', 'store')->name('store')->can('citaciones.crear');
        Route::get('/{documento}/editar', 'edit')->name('edit')->can('update', 'documento');
        Route::put('/{documento}', 'update')->name('update')->can('update', 'documento');
        Route::put('/{documento}/estado', 'estado')->name('estado')->can('update', 'documento');
    });

    Route::prefix('reuniones')->name('reuniones.')->controller(ReunionComunalController::class)->group(function () {
        Route::get('/', 'index')->name('index')->can('reuniones.ver');
        Route::get('/compromisos', 'compromisos')->name('compromisos')->can('reuniones.ver');
        Route::get('/registrar', 'create')->name('create')->can('reuniones.crear');
        Route::post('/', 'store')->name('store')->can('reuniones.crear');
        Route::get('/{documento}/editar', 'edit')->name('edit')->can('update', 'documento');
        Route::put('/{documento}', 'update')->name('update')->can('update', 'documento');
        Route::post('/{documento}/compromisos', 'agregarCompromiso')->name('compromisos.store')->can('update', 'documento');
        Route::put('/compromisos/{compromiso}/estado', 'estadoCompromiso')->name('compromisos.estado');
        Route::delete('/compromisos/{compromiso}', 'eliminarCompromiso')->name('compromisos.destroy');
    });

    Route::prefix('convivencia')->name('convivencia.')->controller(ConvivenciaController::class)->group(function () {
        Route::get('/', 'index')->name('index')->can('acuerdos.ver');
        Route::get('/registrar', 'create')->name('create')->can('acuerdos.crear');
        Route::post('/', 'store')->name('store')->can('acuerdos.crear');
        Route::get('/{documento}/editar', 'edit')->name('edit')->can('update', 'documento');
        Route::put('/{documento}', 'update')->name('update')->can('update', 'documento');
    });

    // Sin eliminación: las fichas están asociadas a documentos y a la bitácora
    foreach ([
        'funcionarios' => ['funcionario', FuncionarioController::class],
        'estudiantes' => ['estudiante', EstudianteController::class],
        'apoderados' => ['apoderado', ApoderadoController::class],
    ] as $personas => [$persona, $controlador]) {
        Route::prefix($personas)->name("personas.{$personas}.")->controller($controlador)->group(function () use ($persona) {
            Route::get('/', 'index')->name('index')->can('personas.ver');
            Route::get('/registrar', 'create')->name('create')->can('personas.gestionar');
            Route::post('/', 'store')->name('store')->can('personas.gestionar');
            Route::get('/{'.$persona.'}/editar', 'edit')->name('edit')->can('personas.gestionar');
            Route::put('/{'.$persona.'}', 'update')->name('update')->can('personas.gestionar');
        });
    }

    Route::prefix('usuarios')->name('usuarios.')->controller(UsuarioController::class)->group(function () {
        Route::get('/', 'index')->name('index')->can('viewAny', User::class);
        Route::get('/crear', 'create')->name('create')->can('create', User::class);
        Route::post('/', 'store')->name('store')->can('create', User::class);
        Route::get('/{usuario}/editar', 'edit')->name('edit')->can('viewAny', User::class);
        Route::put('/{usuario}', 'update')->name('update')->can('update', 'usuario');
        Route::put('/{usuario}/roles', 'updateRoles')->name('roles.update')->can('cambiarRoles', 'usuario');
        Route::put('/{usuario}/estado', 'updateEstado')->name('estado.update')->can('cambiarEstado', 'usuario');
    });

    Route::prefix('roles')->name('roles.')->controller(RolController::class)->group(function () {
        Route::get('/', 'index')->name('index')->can('viewAny', Rol::class);
        Route::get('/crear', 'create')->name('create')->can('create', Rol::class);
        Route::post('/', 'store')->name('store')->can('create', Rol::class);
        Route::get('/{rol}/editar', 'edit')->name('edit')->can('update', 'rol');
        Route::put('/{rol}', 'update')->name('update')->can('update', 'rol');
    });

    Route::prefix('solicitudes-rol')->name('solicitudes-rol.')->controller(SolicitudRolController::class)->group(function () {
        Route::get('/', 'index')->name('index')->can('viewAny', SolicitudRol::class);
        Route::put('/{solicitud}/aprobar', 'aprobar')->name('aprobar')->can('resolver', 'solicitud');
        Route::put('/{solicitud}/rechazar', 'rechazar')->name('rechazar')->can('resolver', 'solicitud');
    });
});
