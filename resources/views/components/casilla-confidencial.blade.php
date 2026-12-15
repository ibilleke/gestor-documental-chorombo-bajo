{{-- Solo la ve quien puede abrir documentos confidenciales: de otro modo, perdería el acceso al suyo --}}
@props(['valor' => false])
@can('documentos.ver_confidenciales')
    <div class="mb-5">
        <label class="flex min-h-11 items-center gap-3 font-semibold">
            <input type="hidden" name="confidencial" value="0">
            <input type="checkbox" name="confidencial" value="1" class="size-5" @checked(old('confidencial', $valor))>
            Documento confidencial
        </label>
        <p class="text-sm text-ayuda">Solo lo verán las personas autorizadas a consultar documentos confidenciales.</p>
    </div>
@endcan
