@props(['titulo'])
@php
    // Solo se muestran los módulos construidos y permitidos para el usuario (DESIGN §4)
    $puedeResolver = auth()->user()->can('viewAny', App\Models\SolicitudRol::class);
    $solicitudesPendientes = $puedeResolver ? App\Models\SolicitudRol::pendientes()->count() : 0;

    $menu = array_filter([
        ['Inicio', 'panel', 'panel', true],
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
                @if (session('exito'))
                    <div class="mb-6 rounded-md border-l-4 border-exito bg-exito-fondo px-4 py-3 text-exito" role="status">
                        {{ session('exito') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-6 rounded-md border-l-4 border-error bg-error-fondo px-4 py-3 text-error" role="alert">
                        <p class="font-semibold">No se guardaron los cambios. Revise lo siguiente:</p>
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
