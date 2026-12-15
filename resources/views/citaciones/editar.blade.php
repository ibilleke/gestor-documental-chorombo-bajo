@php $citacion = $documento->citacion; @endphp
<x-layouts.app titulo="Editar citación" :migas="['Citaciones' => route('citaciones.index'), $documento->titulo => route('documentos.show', $documento)]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Editar citación</h1>

    <form method="POST" action="{{ route('citaciones.update', $documento) }}" class="max-w-3xl rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf
        @method('PUT')
        <p class="mb-5">Estudiante: <strong>{{ $citacion->estudiante->nombre }}</strong> · Apoderado citado: <strong>{{ $citacion->apoderado->nombre }}</strong></p>
        <x-lista nombre="funcionario_id" etiqueta="Cita" obligatorio :valor="$citacion->funcionario_id" :opciones="$funcionarios" />
        <x-lista nombre="motivo" etiqueta="Motivo" obligatorio :valor="$citacion->motivo->value"
            :opciones="collect(App\Enums\MotivoCitacion::cases())->mapWithKeys(fn ($m) => [$m->value => $m->value])" />
        @if ($citacion->estado === App\Enums\EstadoCitacion::Programada)
            <x-campo nombre="fecha_hora" etiqueta="Fecha y hora" tipo="datetime-local" obligatorio :valor="$citacion->fecha_hora->format('Y-m-d\TH:i')"
                ayuda="Corríjala solo si se registró con un error. Si cambió la fecha acordada, use &quot;Reprogramada&quot; en el detalle." />
        @endif
        <x-casilla-confidencial :valor="$documento->confidencial" />
        <div class="flex flex-wrap gap-3">
            <x-boton>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('documentos.show', $documento)">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
