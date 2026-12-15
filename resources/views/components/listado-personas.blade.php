@props(['tipo', 'registrar', 'personas', 'buscar' => null, 'estado' => 'activas'])
{{-- Encabezado, pestañas y búsqueda comunes a funcionarios, estudiantes y apoderados --}}
@php
    $tipos = ['estudiantes' => 'Estudiantes', 'apoderados' => 'Apoderados', 'funcionarios' => 'Funcionarios'];
@endphp
<x-layouts.app :titulo="$tipos[$tipo]">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-marino">{{ $tipos[$tipo] }}</h1>
        @can('personas.gestionar')
            <x-boton :href="route('personas.'.$tipo.'.create')">{{ $registrar }}</x-boton>
        @endcan
    </div>

    <nav aria-label="Tipos de personas" class="mb-6 flex flex-wrap gap-2 border-b border-borde">
        @foreach ($tipos as $clave => $texto)
            <a href="{{ route('personas.'.$clave.'.index') }}" @if ($clave === $tipo) aria-current="page" @endif
                class="flex min-h-11 items-center border-b-4 border-transparent px-4 font-semibold text-primario hover:bg-suave focus:outline-3 focus:outline-primario aria-[current=page]:border-primario">
                {{ $texto }}
            </a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('personas.'.$tipo.'.index') }}" class="mb-6 rounded-xl border border-borde bg-white p-4">
        <div class="grid gap-x-4 sm:grid-cols-[2fr_1fr]">
            <x-campo nombre="buscar" etiqueta="Nombre o RUN" :valor="$buscar" maxlength="100" autocomplete="off" />
            <x-lista nombre="estado" etiqueta="Fichas" :valor="$estado" :opciones="App\Http\Requests\FiltrarPersonasRequest::ESTADOS" />
        </div>
        <div class="flex flex-wrap gap-3">
            <x-boton>Buscar</x-boton>
            @if ($buscar || $estado !== 'activas')
                <x-boton variante="secundario" :href="route('personas.'.$tipo.'.index')">Limpiar búsqueda</x-boton>
            @endif
        </div>
    </form>

    @if ($personas->isEmpty())
        <p class="rounded-xl border border-borde bg-white p-6">
            @if ($estado === 'inactivas' && ! $buscar)
                No hay fichas inactivas.
            @elseif ($buscar)
                No hay registros que coincidan con la búsqueda.
                @if ($estado !== 'todas')
                    <a href="{{ route('personas.'.$tipo.'.index', ['buscar' => $buscar, 'estado' => 'todas']) }}" class="font-semibold text-primario underline">Buscar en todas las fichas</a>
                @endif
            @else
                Todavía no hay registros.
            @endif
        </p>
    @else
        <div class="overflow-x-auto rounded-xl border border-borde bg-white">
            <table class="w-full text-left">{{ $slot }}</table>
        </div>
        <div class="mt-4">{{ $personas->links() }}</div>
    @endif
</x-layouts.app>
