@props(['nombre', 'etiqueta', 'tipo' => 'text', 'valor' => null, 'obligatorio' => false, 'ayuda' => null])
<div class="mb-5">
    <label for="{{ $nombre }}" class="mb-1 block font-semibold">
        {{ $etiqueta }}
        @if ($obligatorio)
            <span class="text-sm font-normal text-error">* (obligatorio)</span>
        @endif
    </label>
    <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipo }}"
        @if ($tipo !== 'password') value="{{ old($nombre, $valor) }}" @endif
        @required($obligatorio)
        @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror
        {{ $attributes->merge(['class' => 'min-h-11 w-full rounded-md border-[1.5px] border-[#9aaabb] bg-white px-3 py-2 focus:border-primario focus:outline-3 focus:outline-primario/40 aria-invalid:border-error']) }}>
    @if ($ayuda)
        <p class="mt-1 text-sm text-ayuda">{{ $ayuda }}</p>
    @endif
    @error($nombre)
        <p id="{{ $nombre }}-error" class="mt-1 text-sm font-semibold text-error">{{ $message }}</p>
    @enderror
</div>
