<x-layouts.app titulo="Inicio">
    <h1 class="mb-2 text-2xl font-semibold text-marino">Inicio</h1>
    <p class="mb-6 text-ayuda">Sesión iniciada como {{ auth()->user()->name }}.</p>

    @if ($folios)
        <section class="mb-6 rounded-xl border border-borde bg-white p-6">
            <h2 class="mb-4 text-xl font-semibold text-marino">Próximo folio disponible en {{ today()->year }}</h2>
            <dl class="mb-4 flex flex-wrap gap-8">
                @foreach ($folios as $clase => $folio)
                    <div><dt class="text-ayuda">{{ $clase }}</dt><dd class="text-2xl font-semibold">N° {{ $folio }}</dd></div>
                @endforeach
            </dl>
            <div class="flex flex-wrap gap-3">
                <x-boton :href="route('correspondencia.create')">Registrar memo u oficio</x-boton>
                <x-boton variante="secundario" :href="route('correspondencia.create', ['recibida' => 1])">Registrar documento recibido</x-boton>
            </div>
        </section>
    @endif

    @includeWhen($citaciones, 'citaciones.tarjeta')
    @includeWhen($compromisos->isNotEmpty(), 'reuniones.tarjeta')
    @includeWhen($ultimos, 'documentos.tarjeta', $ultimos ?? [])

    @if ($saldo)
        <x-saldo-permisos :saldo="$saldo" titulo="Mis días de permiso en {{ today()->year }}" class="mb-6" />
    @endif

    {{-- Las tarjetas de cada módulo documental se agregan junto con su módulo (DESIGN §5.2) --}}
    <div class="flex flex-wrap gap-3">
        @can('viewAny', App\Models\Documento::class)
            <x-boton variante="secundario" :href="route('buscador.index')">Buscar documento</x-boton>
        @endcan
        @can('acuerdos.crear')
            <x-boton variante="secundario" :href="route('convivencia.create')">Registrar en Convivencia</x-boton>
        @endcan
        @can('reuniones.crear')
            <x-boton variante="secundario" :href="route('reuniones.create')">Registrar reunión comunal</x-boton>
        @endcan
        @can('create', App\Models\PermisoAdministrativo::class)
            <x-boton variante="secundario" :href="route('permisos-administrativos.create')">Solicitar permiso administrativo</x-boton>
        @endcan
        @can('create', App\Models\User::class)
            <x-boton :href="route('usuarios.create')">Crear usuario</x-boton>
        @endcan
        @can('viewAny', App\Models\SolicitudRol::class)
            <x-boton variante="secundario" :href="route('solicitudes-rol.index')">Revisar solicitudes de rol</x-boton>
        @endcan
    </div>
</x-layouts.app>
