@props(['titulo', 'migas' => []])
@php
    // Solo se muestran los módulos construidos y permitidos para el usuario (DESIGN §4)
    $puedeResolver = auth()->user()->can('viewAny', App\Models\SolicitudRol::class);
    $solicitudesPendientes = $puedeResolver ? App\Models\SolicitudRol::pendientes()->count() : 0;

    $permisosPendientes = auth()->user()->can('permisos_administrativos.ver')
        ? App\Models\PermisoAdministrativo::vigentes()->where('estado', App\Enums\EstadoPermisoAdministrativo::Pendiente)->count() : 0;

    $menu = array_filter([
        ['Inicio', 'panel', 'panel', true],
        ['Buscador', 'buscador.index', 'buscador.*', auth()->user()->can('viewAny', App\Models\Documento::class)],
        ['Correspondencia', 'correspondencia.index', 'correspondencia.*', auth()->user()->can('correspondencia.ver')],
        ['Citaciones', 'citaciones.index', 'citaciones.*', auth()->user()->can('citaciones.ver')],
        ['Convivencia', 'convivencia.index', 'convivencia.*', auth()->user()->can('acuerdos.ver')],
        ['Reuniones comunales', 'reuniones.index', 'reuniones.*', auth()->user()->can('reuniones.ver')],
        ['Permisos administrativos', 'permisos-administrativos.index', 'permisos-administrativos.*', auth()->user()->can('viewAny', App\Models\PermisoAdministrativo::class)],
        ['Personas', 'personas.estudiantes.index', 'personas.*', auth()->user()->can('personas.ver')],
        ['Bitácora', 'bitacora.index', 'bitacora.*', auth()->user()->can('bitacora.ver')],
        ['Papelera', 'papelera.index', 'papelera.*', auth()->user()->can('papelera.ver')],
        ['Usuarios', 'usuarios.index', 'usuarios.*', auth()->user()->can('viewAny', App\Models\User::class)],
        ['Roles', 'roles.index', 'roles.*', auth()->user()->can('viewAny', App\Models\Rol::class)],
        ['Solicitudes de rol', 'solicitudes-rol.index', 'solicitudes-rol.*', $puedeResolver],
    ], fn (array $opcion) => $opcion[3]);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-fondo font-sans text-base text-texto">
    <header class="bg-marino text-white">
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-3">
            <span class="font-semibold">Gestor Documental · Escuela Básica G733 Chorombo Bajo</span>

            <div class="flex flex-wrap items-center gap-4 text-sm">
                @can('viewAny', App\Models\Documento::class)
                    <form method="GET" action="{{ route('buscador.index') }}" role="search" class="flex">
                        <label for="busqueda-rapida" class="sr-only">Buscar documentos</label>
                        <input id="busqueda-rapida" name="texto" type="search" maxlength="100" placeholder="Buscar documentos" autocomplete="off"
                            class="min-h-9 w-44 rounded-l-md bg-white px-3 text-texto focus:outline-3 focus:outline-offset-2 focus:outline-white">
                        <button type="submit" class="min-h-9 rounded-r-md border-2 border-white px-3 font-semibold hover:bg-white hover:text-marino focus:outline-3 focus:outline-offset-2 focus:outline-white">Buscar</button>
                    </form>
                @endcan
                @if ($permisosPendientes > 0)
                    <a href="{{ route('permisos-administrativos.index', ['estado' => App\Enums\EstadoPermisoAdministrativo::Pendiente->value]) }}" class="rounded-md bg-advertencia-fondo px-3 py-1.5 font-semibold text-advertencia hover:underline">
                        Permisos pendientes de V°B°: {{ $permisosPendientes }}
                    </a>
                @endif
                @if ($solicitudesPendientes > 0)
                    <a href="{{ route('solicitudes-rol.index') }}" class="rounded-md bg-advertencia-fondo px-3 py-1.5 font-semibold text-advertencia hover:underline">
                        Solicitudes de rol pendientes: {{ $solicitudesPendientes }}
                    </a>
                @endif
                <span>
                    {{ auth()->user()->name }}
                    <span class="text-white/80">({{ auth()->user()->roles->pluck('nombre')->join(', ') }})</span>
                </span>
                <a href="{{ route('clave.edit') }}" class="font-semibold underline focus:outline-3 focus:outline-offset-2 focus:outline-white">Cambiar contraseña</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="min-h-9 rounded-md border-2 border-white px-3 font-semibold hover:bg-white hover:text-marino focus:outline-3 focus:outline-offset-2 focus:outline-white">
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </div>
    </header>

    <div class="md:flex">
        <nav aria-label="Menú principal" class="border-b border-borde bg-white md:min-h-screen md:w-60 md:shrink-0 md:border-r md:border-b-0">
            <button type="button" data-menu aria-expanded="false" aria-controls="menu-principal"
                class="m-3 min-h-11 rounded-md border-2 border-primario px-5 font-semibold text-primario focus:outline-3 focus:outline-offset-2 focus:outline-primario md:hidden">
                Menú
            </button>
            <ul id="menu-principal" class="hidden flex-col gap-1 p-3 pt-0 md:flex md:pt-3">
                @foreach ($menu as [$texto, $ruta, $patron])
                    <li>
                        <a href="{{ route($ruta) }}" @if (request()->routeIs($patron)) aria-current="page" @endif
                            class="flex min-h-11 items-center rounded-md px-4 font-semibold text-primario hover:bg-suave focus:outline-3 focus:outline-primario aria-[current=page]:bg-primario aria-[current=page]:text-white">
                            {{ $texto }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <main class="min-w-0 flex-1 px-6 py-8">
            <div class="mx-auto max-w-6xl">
                @if ($migas)
                    <nav aria-label="Ubicación" class="mb-4 text-sm">
                        @foreach (['Inicio' => route('panel'), ...$migas] as $texto => $enlace)
                            <a href="{{ $enlace }}" class="text-primario underline">{{ $texto }}</a> <span aria-hidden="true">›</span>
                        @endforeach
                        <span aria-current="page">{{ $titulo }}</span>
                    </nav>
                @endif
                @if (session('exito'))
                    <div class="mb-6 rounded-md border-l-4 border-exito bg-exito-fondo px-4 py-3 text-exito" role="status">
                        {{ session('exito') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-6 rounded-md border-l-4 border-error bg-error-fondo px-4 py-3 text-error" role="alert">
                        <p class="font-semibold">Revise lo siguiente:</p>
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}

                @if (App\Support\ProteccionDatos::visible())
                    <footer class="mt-10 border-t border-borde pt-4 text-sm">
                        <a href="{{ route('proteccion-datos') }}" class="text-primario underline">Protección de datos personales</a>
                    </footer>
                @endif
            </div>
        </main>
    </div>
</body>
</html>
