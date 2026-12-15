<x-layouts.app titulo="Compromisos pendientes" :migas="['Reuniones comunales' => route('reuniones.index')]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Compromisos pendientes</h1>

    @if ($compromisos->isEmpty())
        <p class="rounded-xl border border-borde bg-white p-6">No hay compromisos pendientes.</p>
    @else
        <div class="overflow-x-auto rounded-xl border border-borde bg-white">
            <table class="w-full text-left">
                <thead class="bg-suave text-marino">
                    <tr>
                        <th scope="col" class="px-4 py-3">Fecha límite</th>
                        <th scope="col" class="px-4 py-3">Compromiso</th>
                        <th scope="col" class="px-4 py-3">Reunión</th>
                        <th scope="col" class="px-4 py-3">Situación</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($compromisos as $compromiso)
                        <tr class="border-t border-borde">
                            <td class="px-4 py-3 whitespace-nowrap font-semibold">{{ $compromiso->fecha_limite->format('d-m-Y') }}</td>
                            <td class="px-4 py-3">{{ $compromiso->descripcion }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('documentos.show', $compromiso->reunionComunal->documento) }}" class="font-semibold text-primario underline">{{ $compromiso->reunionComunal->documento->titulo }}</a>
                            </td>
                            <td class="px-4 py-3"><x-insignia-compromiso :compromiso="$compromiso" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $compromisos->links() }}</div>
    @endif
</x-layouts.app>
