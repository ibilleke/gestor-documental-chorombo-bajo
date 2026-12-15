{{-- Sección del detalle de un documento (documentos.detalle) --}}
@php $detalle = $documento->acuerdoApoderado; $estudiante = $detalle->estudiante; @endphp
<x-franja-confidencial />
<section class="mb-6 rounded-xl border border-borde bg-white p-6">
    <h2 class="mb-4 text-xl font-semibold text-marino">{{ $detalle->tipo->value }}</h2>
    <dl class="grid gap-4 sm:grid-cols-2">
        <div>
            <dt class="text-sm text-ayuda">Estudiante</dt>
            <dd>{{ $estudiante->nombre }} · {{ $estudiante->runFormateado() }} · {{ $estudiante->curso }}</dd>
        </div>
        <div><dt class="text-sm text-ayuda">Apoderado</dt><dd>{{ $estudiante->apoderado?->nombre ?? 'Sin registrar' }}</dd></div>
        <div><dt class="text-sm text-ayuda">Ámbito</dt><dd>{{ $detalle->ambito }}</dd></div>
        @if ($detalle->tipo->seFirma())
            <div><dt class="text-sm text-ayuda">Firma</dt><dd>{{ $detalle->fecha_firma?->format('d-m-Y') ?? 'Pendiente' }}</dd></div>
        @endif
    </dl>
    <a href="{{ route('convivencia.index', ['estudiante_id' => $estudiante->id]) }}" class="mt-4 inline-block font-semibold text-primario underline">
        Ver todos los registros de este estudiante
    </a>
</section>
