<x-layouts.app titulo="Papelera">
    <h1 class="mb-2 text-2xl font-semibold text-marino">Papelera</h1>
    <p class="mb-6 text-ayuda">Documentos eliminados. Al restaurar uno, vuelve a su módulo con sus datos y su archivo.</p>

    @if ($documentos->isEmpty())
        <p class="rounded-xl border border-borde bg-white p-6">La papelera está vacía.</p>
    @else
        <div class="overflow-x-auto rounded-xl border border-borde bg-white">
            <table class="w-full text-left">
                <thead class="bg-suave text-marino">
                    <tr>
                        <th scope="col" class="px-4 py-3">Documento</th>
                        <th scope="col" class="px-4 py-3">Eliminado</th>
                        <th scope="col" class="px-4 py-3">Motivo</th>
                        @can('papelera.restaurar')
                            <th scope="col" class="px-4 py-3">Acción</th>
                        @endcan
                    </tr>
                </thead>
                <tbody>
                    @foreach ($documentos as $documento)
                        <tr class="border-t border-borde align-top">
                            <td class="px-4 py-3 font-semibold">
                                <x-titulo-documento :documento="$documento" />
                                @can('verTitulo', $documento)
                                    <span class="block text-sm font-normal text-ayuda">{{ $documento->tipo->value }}</span>
                                @endcan
                            </td>
                            <td class="px-4 py-3">
                                {{ $documento->eliminado_en->format('d-m-Y H:i') }}
                                <span class="block text-sm text-ayuda">{{ $documento->eliminador?->name }}</span>
                            </td>
                            <td class="px-4 py-3 break-words">
                                @can('verTitulo', $documento)
                                    {{ $documento->motivo_eliminacion }}
                                @else
                                    <span class="text-ayuda">Reservado</span>
                                @endcan
                            </td>
                            @can('papelera.restaurar')
                                <td class="px-4 py-3">
                                    <x-modal-confirmar id="restaurar-{{ $documento->id }}" :accion="route('papelera.restaurar', $documento->id)"
                                        boton="Restaurar" titulo="¿Restaurar este documento?">
                                        <x-titulo-documento :documento="$documento" /> volverá a estar disponible para quienes podían consultarlo.
                                    </x-modal-confirmar>
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $documentos->links() }}</div>
    @endif
</x-layouts.app>
