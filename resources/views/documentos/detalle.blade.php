<x-layouts.app :titulo="$documento->titulo">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-semibold text-marino">{{ $documento->titulo }}</h1>
        @if ($documento->confidencial)
            <x-marca-confidencial />
        @endif
    </div>

    <section class="mb-6 rounded-xl border border-borde bg-white p-6">
        <h2 class="mb-4 text-xl font-semibold text-marino">Datos del documento</h2>
        <dl class="grid gap-4 sm:grid-cols-2">
            <div><dt class="text-sm text-ayuda">Tipo</dt><dd>{{ $documento->tipo->value }}</dd></div>
            <div><dt class="text-sm text-ayuda">Fecha</dt><dd>{{ $documento->fecha->format('d-m-Y') }}</dd></div>
            <div><dt class="text-sm text-ayuda">Rol emisor</dt><dd>{{ $documento->rol->nombre }}</dd></div>
            <div>
                <dt class="text-sm text-ayuda">Registrado por</dt>
                <dd>{{ $documento->user->name }}, {{ $documento->created_at->format('d-m-Y H:i') }}</dd>
            </div>
        </dl>
    </section>

    <section class="mb-6 rounded-xl border border-borde bg-white p-6">
        <h2 class="mb-4 text-xl font-semibold text-marino">Archivo</h2>
        @if ($documento->archivo_ruta)
            <p class="mb-4 break-words">{{ $documento->archivo_nombre }} ({{ $documento->tamanoLegible() }})</p>
            <x-boton :href="route('documentos.archivo', $documento)">Descargar</x-boton>
        @else
            <p class="text-ayuda">Este documento todavía no tiene un archivo adjunto.</p>
        @endif

        @can('update', $documento)
            <form method="POST" action="{{ route('documentos.archivo.update', $documento) }}" enctype="multipart/form-data" class="mt-6 border-t border-borde pt-6">
                @csrf
                @method('PUT')
                <x-adjuntar-archivo :etiqueta="$documento->archivo_ruta ? 'Reemplazar el archivo' : 'Elegir archivo'" />
                <x-boton variante="secundario">Adjuntar archivo</x-boton>
            </form>
        @endcan
    </section>

    @can('delete', $documento)
        <section class="mb-6 rounded-xl border border-borde bg-white p-6">
            <h2 class="mb-2 text-xl font-semibold text-marino">Eliminar documento</h2>
            <p class="mb-4">El documento irá a la papelera y se podrá recuperar.</p>
            <x-modal-confirmar id="eliminar-documento" :accion="route('documentos.destroy', $documento)" metodo="DELETE"
                boton="Eliminar" variante="peligro" titulo="¿Eliminar este documento?" :abierto="$errors->has('motivo')">
                <p class="mb-4">Irá a la papelera y Administración podrá restaurarlo.</p>
                <x-campo nombre="motivo" etiqueta="Motivo" obligatorio maxlength="255" autocomplete="off"
                    ayuda="No incluya nombres ni datos personales." />
            </x-modal-confirmar>
        </section>
    @endcan

    @if ($historial)
        <section class="rounded-xl border border-borde bg-white p-6">
            <h2 class="mb-4 text-xl font-semibold text-marino">Historial</h2>
            <ul class="divide-y divide-borde">
                @forelse ($historial as $registro)
                    <li class="py-2">
                        <span class="text-ayuda">{{ $registro->created_at->format('d-m-Y H:i') }}</span>
                        · {{ $registro->accion->etiqueta() }} · {{ $registro->user?->name ?? 'Sin usuario' }}
                    </li>
                @empty
                    <li class="text-ayuda">Sin registros.</li>
                @endforelse
            </ul>
        </section>
    @endif
</x-layouts.app>
