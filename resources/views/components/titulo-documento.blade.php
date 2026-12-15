@props(['documento'])
{{-- Título para la bitácora y la papelera: oculta el de los confidenciales a quien no puede verlos (BRIEF §15, D10) --}}
@cannot('verTitulo', $documento)
    Documento confidencial #{{ $documento->id }}
@elsecan('view', $documento)
    <a href="{{ route('documentos.show', $documento) }}" class="font-semibold text-primario underline">{{ $documento->titulo }}</a>
@else
    {{ $documento->titulo }}
@endcannot
