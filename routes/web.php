<?php

use App\Http\Controllers\ClaveController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\SolicitudRolController;
use App\Http\Controllers\UsuarioController;
use App\Http\Middleware\AsegurarCuentaActiva;
use App\Http\Middleware\ExigirCambioClave;
use App\Models\Rol;
use App\Models\SolicitudRol;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel');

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

Route::middleware(['auth', 'auth.session', AsegurarCuentaActiva::class, ExigirCambioClave::class])->group(function () {
    Route::view('/panel', 'panel')->name('panel');

    Route::prefix('documentos/{documento}')->name('documentos.')->controller(DocumentoController::class)->group(function () {
        Route::get('/', 'show')->name('show')->can('view', 'documento');
        Route::delete('/', 'destroy')->name('destroy')->can('delete', 'documento');
        Route::get('/archivo', 'descargar')->name('archivo')->can('view', 'documento');
        Route::put('/archivo', 'adjuntar')->name('archivo.update')->can('update', 'documento');
    });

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
