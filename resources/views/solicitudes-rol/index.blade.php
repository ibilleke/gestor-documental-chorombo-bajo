<x-layouts.app titulo="Solicitudes de rol">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Solicitudes de rol</h1>

    @forelse ($solicitudes as $solicitud)
        <article class="mb-4 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-borde bg-white p-5">
            <div>
                <h2 class="text-lg font-semibold">
                    {{ $solicitud->accion->value }} el rol {{ $solicitud->rol->nombre }}
                </h2>
                <p>Usuario: <strong>{{ $solicitud->user->name }}</strong> ({{ $solicitud->user->email }})</p>
                <p class="text-sm text-ayuda">
                    Solicitado por {{ $solicitud->solicitante->name }} el {{ $solicitud->created_at->format('d-m-Y H:i') }}
                </p>
            </div>
            @can('resolver', $solicitud)
                <div class="flex flex-wrap gap-3">
                    <x-modal-confirmar id="aprobar-{{ $solicitud->id }}" :accion="route('solicitudes-rol.aprobar', $solicitud)"
                        boton="Aprobar" titulo="¿Aprobar esta solicitud?">
                        Se aplicará de inmediato: {{ $solicitud->accion->value }} el rol {{ $solicitud->rol->nombre }} · {{ $solicitud->user->name }}.
                    </x-modal-confirmar>
                    <x-modal-confirmar id="rechazar-{{ $solicitud->id }}" :accion="route('solicitudes-rol.rechazar', $solicitud)"
                        variante="peligro" boton="Rechazar" titulo="¿Rechazar esta solicitud?">
                        Los roles de {{ $solicitud->user->name }} no cambiarán.
                    </x-modal-confirmar>
                </div>
            @else
                <p class="text-sm text-ayuda">Otra persona de Dirección debe resolver esta solicitud.</p>
            @endcan
        </article>
    @empty
        <p class="rounded-xl border border-borde bg-white p-6">No hay solicitudes pendientes.</p>
    @endforelse
</x-layouts.app>
