<x-layouts.app titulo="Registrar citación" :migas="['Citaciones' => route('citaciones.index')]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Registrar citación</h1>

    <form method="POST" action="{{ route('citaciones.store') }}" enctype="multipart/form-data" data-pasos
        class="max-w-3xl rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf

        <x-paso numero="1" total="2" titulo="Datos de la citación">
            @if ($roles->count() > 1)
                <x-lista nombre="rol_id" etiqueta="Emitido como" vacio="Elija un rol" obligatorio :opciones="$roles->pluck('nombre', 'id')" />
            @endif
            <x-lista nombre="estudiante_id" etiqueta="Estudiante" vacio="Elija un estudiante" obligatorio
                :opciones="$estudiantes->mapWithKeys(fn ($e) => [$e->id => $e->nombre.' · '.$e->runFormateado().' · '.$e->curso.' · Apoderado: '.$e->apoderado->nombre])"
                ayuda="Se citará al apoderado registrado del estudiante." />
            <x-lista nombre="funcionario_id" etiqueta="Cita" vacio="Elija un funcionario" obligatorio :valor="$propio" :opciones="$funcionarios" />
            <x-lista nombre="motivo" etiqueta="Motivo" vacio="Elija una opción" obligatorio
                :opciones="collect(App\Enums\MotivoCitacion::cases())->mapWithKeys(fn ($m) => [$m->value => $m->value])" />
            <x-campo nombre="fecha_hora" etiqueta="Fecha y hora" tipo="datetime-local" obligatorio />
            <x-casilla-confidencial />
        </x-paso>

        <x-paso numero="2" total="2" titulo="Citación firmada">
            <p class="mb-4">Puede adjuntar la citación firmada o la colilla de recepción ahora o después, desde el detalle.</p>
            <x-adjuntar-archivo opcional />
        </x-paso>

        <div class="flex flex-wrap gap-3">
            <x-boton data-guardar>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('citaciones.index')">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
