{{-- Tarjeta del inicio: lo último que se registró y el usuario puede ver (DESIGN §5.2) --}}
<section class="mb-6 rounded-xl border border-borde bg-white p-6">
    <h2 class="mb-4 text-xl font-semibold text-marino">{{ $titulo }}</h2>
    @forelse ($documentos as $documento)
        <div class="border-t border-borde py-3 first-of-type:border-t-0">
            <p class="flex flex-wrap items-center gap-2">
                <x-insignia>{{ $documento->tipo->value }}</x-insignia>
                <a href="{{ route('documentos.show', $documento) }}" class="font-semibold text-primario underline">{{ $documento->titulo }}</a>
                @if ($documento->confidencial)
                    <x-marca-confidencial />
                @endif
            </p>
            <p class="text-sm text-ayuda">
                @if ($detalle = $documento->resumen())
                    {{ $detalle }} ·
                @endif
                Registrado el {{ $documento->created_at->format('d-m-Y') }} por {{ $documento->user->name }}
            </p>
        </div>
    @empty
        <p class="text-ayuda">Todavía no hay documentos.</p>
    @endforelse
    @if ($documentos->isNotEmpty())
        <a href="{{ $enlace }}" class="mt-3 inline-block font-semibold text-primario underline">{{ $textoEnlace }}</a>
    @endif
</section>
