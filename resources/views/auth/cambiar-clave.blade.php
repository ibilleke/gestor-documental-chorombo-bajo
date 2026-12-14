@php $obligatorio = auth()->user()->debe_cambiar_clave; @endphp
<x-layouts.guest titulo="Cambiar contraseña">
    <div class="w-full max-w-md rounded-xl border border-borde bg-white p-8">
        <h1 class="mb-2 text-center text-2xl font-semibold text-marino">Cambiar contraseña</h1>
        <p class="mb-6 text-center text-ayuda">
            @if ($obligatorio)
                Otra persona creó su contraseña actual. Para continuar, defina una nueva que solo usted conozca.
            @else
                Defina una contraseña nueva que solo usted conozca.
            @endif
        </p>

        <form method="POST" action="{{ route('clave.update') }}" novalidate>
            @csrf
            @method('PUT')
            <x-campo nombre="clave_actual" etiqueta="Contraseña actual" tipo="password" obligatorio autocomplete="current-password" />
            <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" obligatorio autocomplete="new-password"
                ayuda="Al menos 12 caracteres, con letras y números. Por ejemplo, varias palabras y un número." />
            <x-campo nombre="password_confirmation" etiqueta="Repetir contraseña nueva" tipo="password" obligatorio autocomplete="new-password" />
            <x-boton class="w-full">Guardar contraseña</x-boton>
        </form>

        @if ($obligatorio)
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <x-boton variante="secundario" class="w-full">Cerrar sesión</x-boton>
            </form>
        @else
            <x-boton variante="secundario" :href="route('panel')" class="mt-3 w-full">Cancelar</x-boton>
        @endif
    </div>
</x-layouts.guest>
