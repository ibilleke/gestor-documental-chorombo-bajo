{{-- El navegador revisa el tipo y el tamaño para avisar antes; la validación real ocurre en el servidor --}}
@props(['nombre' => 'archivo', 'etiqueta' => 'Elegir archivo', 'opcional' => false])
@php use App\Rules\ArchivoPermitido; @endphp
<div class="mb-5">
    <label for="{{ $nombre }}" class="mb-1 block font-semibold">{{ $etiqueta }}</label>
    <input id="{{ $nombre }}" name="{{ $nombre }}" type="file" @required(! $opcional)
        accept="{{ collect(ArchivoPermitido::EXTENSIONES)->map(fn ($e) => ".{$e}")->join(',') }}"
        data-archivo data-maximo-mb="{{ ArchivoPermitido::MAXIMO_MB }}"
        aria-describedby="{{ $nombre }}-ayuda {{ $nombre }}-estado"
        @error($nombre) aria-invalid="true" @enderror
        class="w-full rounded-md border-[1.5px] border-[#9aaabb] bg-white p-2 file:mr-4 file:min-h-11 file:cursor-pointer file:rounded-md file:border-0 file:bg-primario file:px-5 file:font-semibold file:text-white focus:outline-3 focus:outline-primario/40 aria-invalid:border-error">
    <p id="{{ $nombre }}-ayuda" class="mt-1 text-sm text-ayuda">
        PDF, Word o foto (JPG o PNG), máximo {{ ArchivoPermitido::MAXIMO_MB }} MB. No adjunte certificados médicos ni otros datos de salud.
    </p>
    <p id="{{ $nombre }}-estado" class="mt-1 text-sm font-semibold" role="status" data-archivo-estado></p>
    @error($nombre)
        <p class="mt-1 text-sm font-semibold text-error">{{ $message }}</p>
    @enderror
</div>
