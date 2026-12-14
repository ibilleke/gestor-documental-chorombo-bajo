<x-layouts.app titulo="Crear usuario">
    <h1 class="mb-6 text-2xl font-semibold text-marino">Crear usuario</h1>

    <form method="POST" action="{{ route('usuarios.store') }}" class="rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf
        <x-campo nombre="name" etiqueta="Nombre completo" obligatorio autocomplete="off" />
        <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" obligatorio autocomplete="off" ayuda="Ej.: nombre@ejemplo.cl" />
        <x-campo nombre="password" etiqueta="Contraseña inicial" tipo="password" obligatorio autocomplete="new-password"
            ayuda="Al menos 12 caracteres, con letras y números. La persona deberá cambiarla en su primer ingreso." />
        <x-campo nombre="password_confirmation" etiqueta="Repetir contraseña inicial" tipo="password" obligatorio autocomplete="new-password" />

        <x-casillas-roles :roles="$roles" />

        @cannot('roles.asignar')
            <p class="mb-6 text-sm text-ayuda">
                Los roles marcados como "Delicado" requieren la aprobación de Dirección. La cuenta quedará inactiva hasta que los apruebe.
            </p>
        @endcannot

        <div class="flex flex-wrap gap-3">
            <x-boton>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('usuarios.index')">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
