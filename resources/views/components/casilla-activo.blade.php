@props(['valor'])
<div class="mb-5">
    <label class="flex min-h-11 items-center gap-3 font-semibold">
        <input type="hidden" name="activo" value="0">
        <input type="checkbox" name="activo" value="1" class="size-5" @checked(old('activo', $valor))
            aria-describedby="activo-ayuda @error('activo') activo-error @enderror" @error('activo') aria-invalid="true" @enderror>
        Ficha activa
    </label>
    <p id="activo-ayuda" class="text-sm text-ayuda">{{ $slot }}</p>
    @error('activo')
        <p id="activo-error" class="mt-1 text-sm font-semibold text-error">{{ $message }}</p>
    @enderror
</div>
