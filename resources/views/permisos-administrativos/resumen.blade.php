@php $formato = App\Services\PermisoAdministrativoService::formatear(...); @endphp
<x-layouts.app titulo="Días por funcionario" :migas="['Permisos administrativos' => route('permisos-administrativos.index')]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Días por funcionario en {{ $anio }}</h1>

    <form method="GET" action="{{ route('permisos-administrativos.resumen') }}" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-borde bg-white p-4">
        <div class="-mb-5"><x-lista nombre="anio" etiqueta="Año" :valor="$anio" :opciones="array_combine($anios, $anios)" /></div>
        <x-boton>Ver</x-boton>
    </form>

    <div class="overflow-x-auto rounded-xl border border-borde bg-white">
        <table class="w-full text-left">
            <thead class="bg-suave text-marino">
                <tr>
                    <th scope="col" class="px-4 py-3">Funcionario</th>
                    <th scope="col" class="px-4 py-3">Cargo</th>
                    <th scope="col" class="px-4 py-3">Anuales</th>
                    <th scope="col" class="px-4 py-3">Usados</th>
                    <th scope="col" class="px-4 py-3">Pendientes</th>
                    <th scope="col" class="px-4 py-3">Disponibles</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($funcionarios as $funcionario)
                    <tr class="border-t border-borde">
                        <td class="px-4 py-3 font-semibold">{{ $funcionario->nombre }} <x-insignia-ficha :activo="$funcionario->activo" /></td>
                        <td class="px-4 py-3">{{ $funcionario->cargo }}</td>
                        <td class="px-4 py-3">{{ $formato($funcionario->dias_permiso_anuales) }}</td>
                        <td class="px-4 py-3">{{ $formato($funcionario->dias_aprobados) }}</td>
                        <td class="px-4 py-3">{{ $formato($funcionario->dias_pendientes) }}</td>
                        <td class="px-4 py-3 font-semibold">{{ $formato($funcionario->diasDisponibles()) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $funcionarios->links() }}</div>
</x-layouts.app>
