{{-- Sección del detalle de un documento (documentos.detalle) --}}
@php $reunion = $documento->reunionComunal; $edita = auth()->user()->can('update', $documento); @endphp
<section class="mb-6 rounded-xl border border-borde bg-white p-6">
    <h2 class="mb-4 text-xl font-semibold text-marino">Reunión</h2>
    <dl class="mb-6 grid gap-4 sm:grid-cols-2">
        <div><dt class="text-sm text-ayuda">Tipo de red</dt><dd>{{ $reunion->tipo_red->value }}</dd></div>
        <div><dt class="text-sm text-ayuda">Fecha</dt><dd>{{ $reunion->fecha->format('d-m-Y') }}</dd></div>
    </dl>

    <h3 class="mb-3 text-lg font-semibold text-marino">Compromisos</h3>
    @forelse ($reunion->compromisos as $compromiso)
        <div class="flex flex-wrap items-center gap-3 border-t border-borde py-3">
            <div class="min-w-60 flex-1">
                <p>{{ $compromiso->descripcion }}</p>
                <p class="text-sm text-ayuda">Fecha límite: {{ $compromiso->fecha_limite->format('d-m-Y') }}</p>
            </div>
            <x-insignia-compromiso :compromiso="$compromiso" />
            @if ($edita)
                <form method="POST" action="{{ route('reuniones.compromisos.estado', $compromiso) }}">
                    @csrf
                    @method('PUT')
                    @if ($compromiso->estado === App\Enums\EstadoCompromiso::Pendiente)
                        <input type="hidden" name="estado" value="Cumplido">
                        <x-boton variante="secundario">Marcar cumplido</x-boton>
                    @else
                        <input type="hidden" name="estado" value="Pendiente">
                        <x-boton variante="secundario">Marcar pendiente</x-boton>
                    @endif
                </form>
                <x-modal-confirmar id="eliminar-compromiso-{{ $compromiso->id }}" :accion="route('reuniones.compromisos.destroy', $compromiso)" metodo="DELETE"
                    boton="Eliminar" variante="peligro" titulo="¿Eliminar este compromiso?">
                    {{ $compromiso->descripcion }}. Quedará registrado en la bitácora.
                </x-modal-confirmar>
            @endif
        </div>
    @empty
        <p class="text-ayuda">Esta reunión no tiene compromisos registrados.</p>
    @endforelse

    @if ($edita)
        <form method="POST" action="{{ route('reuniones.compromisos.store', $documento) }}" class="mt-4 border-t border-borde pt-6" novalidate>
            @csrf
            <h4 class="mb-4 font-semibold">Agregar compromiso</h4>
            <div class="grid gap-x-4 sm:grid-cols-3">
                <div class="sm:col-span-2"><x-campo nombre="descripcion" etiqueta="Compromiso" obligatorio maxlength="255" autocomplete="off" /></div>
                <x-campo nombre="fecha_limite" etiqueta="Fecha límite" tipo="date" obligatorio :min="$reunion->fecha->format('Y-m-d')" />
            </div>
            <x-boton variante="secundario">Agregar compromiso</x-boton>
        </form>
    @endif
</section>
