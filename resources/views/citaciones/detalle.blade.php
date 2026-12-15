{{-- Sección del detalle de un documento (documentos.detalle) --}}
@php $citacion = $documento->citacion; @endphp
<section class="mb-6 rounded-xl border border-borde bg-white p-6">
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <h2 class="text-xl font-semibold text-marino">Citación</h2>
        <x-insignia-citacion :citacion="$citacion" />
    </div>
    <dl class="grid gap-4 sm:grid-cols-2">
        <div><dt class="text-sm text-ayuda">Fecha y hora</dt><dd class="font-semibold">{{ $citacion->fecha_hora->format('d-m-Y H:i') }}</dd></div>
        <div><dt class="text-sm text-ayuda">Motivo</dt><dd>{{ $citacion->motivo->value }}</dd></div>
        <div><dt class="text-sm text-ayuda">Estudiante</dt><dd>{{ $citacion->estudiante->nombre }} · {{ $citacion->estudiante->curso }}</dd></div>
        <div>
            <dt class="text-sm text-ayuda">Apoderado citado</dt>
            <dd>{{ $citacion->apoderado->nombre }}@if ($citacion->apoderado->telefono) · {{ $citacion->apoderado->telefono }}@endif</dd>
        </div>
        <div><dt class="text-sm text-ayuda">Cita</dt><dd>{{ $citacion->funcionario->nombre }} ({{ $citacion->funcionario->cargo }})</dd></div>
    </dl>

    @can('update', $documento)
        <form method="POST" action="{{ route('citaciones.estado', $documento) }}" class="mt-6 border-t border-borde pt-6" novalidate>
            @csrf
            @method('PUT')
            <h3 class="mb-4 text-lg font-semibold text-marino">Registrar resultado</h3>
            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-lista nombre="estado" etiqueta="Resultado" vacio="Elija una opción" obligatorio data-estado-citacion
                    :opciones="collect(App\Enums\EstadoCitacion::cases())->reject(fn ($e) => $e === App\Enums\EstadoCitacion::Programada)->mapWithKeys(fn ($e) => [$e->value => $e->value])" />
                <div data-nueva-fecha>
                    <x-campo nombre="nueva_fecha_hora" etiqueta="Nueva fecha y hora" tipo="datetime-local" obligatorio />
                </div>
            </div>
            <x-boton variante="secundario">Registrar resultado</x-boton>
        </form>
    @endcan
</section>
