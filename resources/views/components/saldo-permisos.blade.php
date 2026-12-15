{{-- Recibe un funcionario cargado con Funcionario::conDiasPermiso() --}}
@props(['saldo', 'titulo'])
@php $formato = App\Services\PermisoAdministrativoService::formatear(...); @endphp
<section {{ $attributes->merge(['class' => 'rounded-xl border border-borde bg-white p-6']) }}>
    <h2 class="mb-4 text-xl font-semibold text-marino">{{ $titulo }}</h2>
    <dl class="flex flex-wrap gap-8">
        <div><dt class="text-ayuda">Disponibles</dt><dd class="text-2xl font-semibold">{{ $formato($saldo->diasDisponibles()) }} de {{ $formato($saldo->dias_permiso_anuales) }}</dd></div>
        <div><dt class="text-ayuda">Usados</dt><dd class="text-2xl font-semibold">{{ $formato($saldo->dias_aprobados) }}</dd></div>
        <div><dt class="text-ayuda">En solicitudes pendientes</dt><dd class="text-2xl font-semibold">{{ $formato($saldo->dias_pendientes) }}</dd></div>
    </dl>
</section>
