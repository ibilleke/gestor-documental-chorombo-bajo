@php $detalle = $documento->correspondencia; @endphp
<x-layouts.app titulo="Editar {{ $documento->titulo }}"
    :migas="['Correspondencia' => route('correspondencia.index'), $documento->titulo => route('documentos.show', $documento)]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Editar {{ $documento->titulo }}</h1>

    <form method="POST" action="{{ route('correspondencia.update', $documento) }}" class="max-w-3xl rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf
        @method('PUT')
        <x-lista nombre="clase" etiqueta="Tipo de documento" obligatorio :valor="$detalle->clase->value" :opciones="['Memo' => 'Memo', 'Oficio' => 'Oficio']" />
        @if ($detalle->esRecibida())
            <x-campo nombre="numero_origen" etiqueta="Número del documento" maxlength="50" autocomplete="off" :valor="$detalle->numero_origen"
                ayuda="El que puso la institución que lo envió. Déjelo en blanco si no tiene." />
        @else
        <x-campo nombre="folio" etiqueta="Número de folio" tipo="number" obligatorio min="1" max="99999" inputmode="numeric" :valor="$detalle->folio"
            ayuda="Corríjalo solo si se registró con un error. El cambio queda en la bitácora." />
        @endif
        <x-campo nombre="fecha" etiqueta="Fecha del documento" tipo="date" obligatorio :valor="$documento->fecha->format('Y-m-d')" :max="today()->format('Y-m-d')" />
        <x-campo nombre="materia" etiqueta="Asunto" obligatorio maxlength="255" autocomplete="off" :valor="$detalle->materia" />
        <x-campo nombre="emisor" etiqueta="Emisor" obligatorio maxlength="255" autocomplete="off" :valor="$detalle->emisor" />
        <x-campo nombre="destinatario" etiqueta="Destinatario" obligatorio maxlength="255" autocomplete="off" :valor="$detalle->destinatario" />
        <x-casilla-confidencial :valor="$documento->confidencial" />

        <div class="flex flex-wrap gap-3">
            <x-boton>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('documentos.show', $documento)">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
