@php $titulo = $recibida ? 'Registrar documento recibido' : 'Registrar memo u oficio'; @endphp
<x-layouts.app :titulo="$titulo" :migas="['Correspondencia' => route('correspondencia.index')]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">{{ $titulo }}</h1>

    <form method="POST" action="{{ route('correspondencia.store') }}" enctype="multipart/form-data" data-pasos
        class="max-w-3xl rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf
        <input type="hidden" name="sentido" value="{{ $recibida ? 'Recibida' : 'Emitida' }}">

        <x-paso numero="1" total="3" titulo="Datos del documento">
            @if ($reserva)
                <input type="hidden" name="reserva" value="{{ $reserva->id }}">
                <p class="mb-5 rounded-md bg-suave px-4 py-3">Número reservado: <strong>{{ $reserva->identificacion() }}</strong></p>
                @error('folio')
                    <p class="mb-5 text-sm font-semibold text-error">{{ $message }}</p>
                @enderror
            @else
                <x-lista nombre="clase" etiqueta="Tipo de documento" vacio="Elija una opción" obligatorio :opciones="['Memo' => 'Memo', 'Oficio' => 'Oficio']" />
            @endif
            <x-campo nombre="fecha" etiqueta="Fecha del documento" tipo="date" obligatorio :valor="today()->format('Y-m-d')" :max="today()->format('Y-m-d')" />
            @if ($recibida)
                <x-campo nombre="numero_origen" etiqueta="Número del documento" maxlength="50" autocomplete="off"
                    ayuda="El que puso la institución que lo envió. Déjelo en blanco si no tiene. No usa los folios de la escuela." />
            @elseif (! $reserva)
                <x-campo nombre="folio" etiqueta="Número de folio" tipo="number" obligatorio min="1" max="99999" inputmode="numeric"
                    data-folios="{{ json_encode($folios) }}"
                    ayuda="Se sugiere el siguiente número del año. Cámbielo solo si el documento ya tiene otro." />
            @endif
            <x-campo nombre="materia" etiqueta="Asunto" obligatorio maxlength="255" autocomplete="off" />
            <x-casilla-confidencial />
        </x-paso>

        <x-paso numero="2" total="3" titulo="Emisor y destinatario">
            @if ($roles->count() > 1)
                <x-lista nombre="rol_id" etiqueta="Emitido como" vacio="Elija un rol" obligatorio :opciones="$roles->pluck('nombre', 'id')"
                    ayuda="Rol con el que se registra el documento." />
            @endif
            <x-campo nombre="emisor" etiqueta="Emisor" obligatorio maxlength="255" autocomplete="off" :ayuda="$recibida ? 'Institución o persona que lo envió.' : 'Persona o unidad de la escuela que firma. Ej.: Dirección'" />
            <x-campo nombre="destinatario" etiqueta="Destinatario" obligatorio maxlength="255" autocomplete="off" :ayuda="$recibida ? 'Persona o unidad de la escuela a la que está dirigido. Ej.: Dirección' : 'Institución o persona a la que se envía.'" />
        </x-paso>

        <x-paso numero="3" total="3" titulo="Adjuntar archivo">
            <p class="mb-4">Si el documento está en papel, escanéelo en PDF o tómele una foto nítida antes de continuar.</p>
            <x-adjuntar-archivo />
        </x-paso>

        <div class="flex flex-wrap gap-3">
            <x-boton data-guardar>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('correspondencia.index')">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
