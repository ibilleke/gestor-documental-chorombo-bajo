<x-layouts.app :titulo="$usuario->name">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-marino">{{ $usuario->name }}</h1>
        <x-boton variante="secundario" :href="route('usuarios.index')">Volver a Usuarios</x-boton>
    </div>

    <section class="mb-6 rounded-xl border border-borde bg-white p-6">
        <h2 class="mb-4 text-xl font-semibold text-marino">Datos de la cuenta</h2>
        @can('update', $usuario)
            <form method="POST" action="{{ route('usuarios.update', $usuario) }}" novalidate>
                @csrf
                @method('PUT')
                <x-campo nombre="name" etiqueta="Nombre completo" :valor="$usuario->name" obligatorio autocomplete="off" />
                <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" :valor="$usuario->email" obligatorio autocomplete="off" />
                @if (auth()->user()->is($usuario))
                    <p class="mb-5"><a href="{{ route('clave.edit') }}" class="font-semibold text-primario underline">Cambiar mi contraseña</a></p>
                @else
                <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" autocomplete="new-password"
                    ayuda="Se deja en blanco para conservar la actual. Al menos 12 caracteres, con letras y números. La persona deberá cambiarla al ingresar." />
                <x-campo nombre="password_confirmation" etiqueta="Repetir contraseña nueva" tipo="password" autocomplete="new-password" />
                @endif
                <x-boton>Guardar datos</x-boton>
            </form>
        @else
            <p>Correo electrónico: {{ $usuario->email }}</p>
            <p class="mt-2 text-sm text-ayuda">Esta cuenta tiene un rol delicado. Solo Dirección puede modificar sus datos.</p>
        @endcan
    </section>

    @can('cambiarRoles', $usuario)
        <section class="mb-6 rounded-xl border border-borde bg-white p-6">
            <h2 class="mb-4 text-xl font-semibold text-marino">Roles</h2>
            <form method="POST" action="{{ route('usuarios.roles.update', $usuario) }}">
                @csrf
                @method('PUT')
                <x-casillas-roles :roles="$roles" :seleccionados="$usuario->roles->modelKeys()" :pendientes="$pendientes" />
                @cannot('roles.asignar')
                    <p class="mb-4 text-sm text-ayuda">
                        Los cambios en roles marcados como "Delicado" y en los propios roles requieren la aprobación de Dirección.
                    </p>
                @endcannot
                <x-boton>Guardar roles</x-boton>
            </form>
        </section>
    @endcan

    @can('cambiarEstado', $usuario)
        <section class="rounded-xl border border-borde bg-white p-6">
            <h2 class="mb-4 text-xl font-semibold text-marino">Estado de la cuenta</h2>
            @if ($usuario->pendiente_aprobacion)
                <p>La cuenta está pendiente de aprobación por Dirección. Se activará cuando se resuelvan sus solicitudes de rol.</p>
            @elseif ($usuario->activo)
                <x-modal-confirmar id="desactivar" :accion="route('usuarios.estado.update', $usuario)" variante="peligro"
                    boton="Desactivar cuenta" titulo="¿Desactivar esta cuenta?">
                    <input type="hidden" name="activo" value="0">
                    {{ $usuario->name }} no podrá iniciar sesión. Sus registros se conservan y la cuenta se puede volver a activar.
                </x-modal-confirmar>
            @else
                <x-modal-confirmar id="activar" :accion="route('usuarios.estado.update', $usuario)"
                    boton="Activar cuenta" titulo="¿Activar esta cuenta?">
                    <input type="hidden" name="activo" value="1">
                    {{ $usuario->name }} podrá iniciar sesión con los roles que tiene asignados.
                </x-modal-confirmar>
            @endif
        </section>
    @endcan
</x-layouts.app>
