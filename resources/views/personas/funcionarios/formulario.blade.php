@php
    $titulo = $funcionario->exists ? 'Editar funcionario' : 'Registrar funcionario';
@endphp
<x-layouts.app :titulo="$titulo" :migas="['Funcionarios' => route('personas.funcionarios.index')]">
    <h1 class="mb-6 text-2xl font-semibold text-marino">{{ $titulo }}</h1>

    <form method="POST" action="{{ $funcionario->exists ? route('personas.funcionarios.update', $funcionario) : route('personas.funcionarios.store') }}" class="rounded-xl border border-borde bg-white p-6" novalidate>
        @csrf
        @if ($funcionario->exists)
            @method('PUT')
        @endif
        <x-campo nombre="run" etiqueta="RUN" :valor="$funcionario->exists ? $funcionario->runFormateado() : null" obligatorio maxlength="20" autocomplete="off" ayuda="Con dígito verificador. Ej.: 12.345.678-5" />
        <x-campo nombre="nombre" etiqueta="Nombre completo" :valor="$funcionario->nombre" obligatorio maxlength="255" autocomplete="off" />
        <x-campo nombre="cargo" etiqueta="Cargo" :valor="$funcionario->cargo" obligatorio maxlength="100" autocomplete="off" ayuda="Ej.: Docente, Asistente de la educación" />
        <x-campo nombre="dias_permiso_anuales" etiqueta="Días de permiso administrativo al año" tipo="number" min="0" max="30" step="0.5"
            :valor="$funcionario->dias_permiso_anuales ?? 6" obligatorio ayuda="6 días hábiles por año calendario, salvo que corresponda otro número." />
        @if ($esPropia)
            <input type="hidden" name="user_id" value="{{ $funcionario->user_id }}">
            <p class="mb-5">Cuenta de usuario: {{ $cuentas[$funcionario->user_id] }}. <span class="text-sm text-ayuda">El vínculo de su propia cuenta debe cambiarlo otra persona autorizada.</span></p>
        @else
            <x-lista nombre="user_id" etiqueta="Cuenta de usuario" vacio="Sin cuenta" :valor="$funcionario->user_id" :opciones="$cuentas"
                ayuda="Permite que la persona solicite sus permisos administrativos. Solo se muestran las cuentas sin funcionario asociado." />
        @endif

        @if ($funcionario->exists)
            <x-casilla-activo :valor="$funcionario->activo">Desmárquela si la persona dejó de trabajar en la escuela. No podrá elegirse en permisos ni citaciones nuevas, y su historial se conserva. Su cuenta de usuario se desactiva por separado, en Usuarios.</x-casilla-activo>
        @endif

        <div class="flex flex-wrap gap-3">
            <x-boton>Guardar</x-boton>
            <x-boton variante="secundario" :href="route('personas.funcionarios.index')">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
