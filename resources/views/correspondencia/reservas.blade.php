<x-layouts.app titulo="Números reservados" :migas="['Correspondencia' => route('correspondencia.index')]">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-marino">Números reservados</h1>
        <x-modal-confirmar id="reservar-numero" :accion="route('correspondencia.reservas.store')" metodo="POST"
            boton="Reservar número" titulo="Reservar el siguiente número" :abierto="$errors->any()">
            <p class="mb-4">Se reserva el siguiente número de {{ today()->year }}. Después podrá registrar el documento con ese número.</p>
            <x-lista nombre="clase" etiqueta="Tipo de documento" vacio="Elija una opción" obligatorio :opciones="['Memo' => 'Memo', 'Oficio' => 'Oficio']" />
            <x-campo nombre="motivo" etiqueta="Motivo" obligatorio maxlength="255" autocomplete="off" ayuda="No incluya nombres ni datos personales." />
        </x-modal-confirmar>
    </div>

    @if ($reservas->isEmpty())
        <p class="rounded-xl border border-borde bg-white p-6">No hay números reservados.</p>
    @else
        <div class="overflow-x-auto rounded-xl border border-borde bg-white">
            <table class="w-full text-left">
                <thead class="bg-suave text-marino">
                    <tr>
                        <th scope="col" class="px-4 py-3">Número</th>
                        <th scope="col" class="px-4 py-3">Motivo</th>
                        <th scope="col" class="px-4 py-3">Reservado por</th>
                        <th scope="col" class="px-4 py-3">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reservas as $reserva)
                        <tr class="border-t border-borde">
                            <td class="px-4 py-3 font-semibold whitespace-nowrap">{{ $reserva->identificacion() }}</td>
                            <td class="px-4 py-3">{{ $reserva->motivo_reserva }}</td>
                            <td class="px-4 py-3">{{ $reserva->reservante?->name }}, {{ $reserva->created_at->format('d-m-Y') }}</td>
                            <td class="px-4 py-3">
                                @can('correspondencia.crear')
                                    <a href="{{ route('correspondencia.create', ['reserva' => $reserva->id]) }}" class="font-semibold text-primario underline">Registrar documento<span class="sr-only"> {{ $reserva->identificacion() }}</span></a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $reservas->links() }}</div>
    @endif
</x-layouts.app>
