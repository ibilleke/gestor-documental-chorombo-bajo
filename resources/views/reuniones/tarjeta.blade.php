{{-- Tarjeta del inicio: compromisos vencidos o que vencen en los próximos 7 días (DESIGN §5.2) --}}
<section class="mb-6 rounded-xl border border-borde bg-white p-6">
    <h2 class="mb-4 text-xl font-semibold text-marino">Compromisos de reuniones comunales</h2>
    @foreach ($compromisos as $compromiso)
        <p class="flex flex-wrap items-center gap-2 border-t border-borde py-2 first-of-type:border-t-0">
            <x-insignia-compromiso :compromiso="$compromiso" />
            <span class="font-semibold">{{ $compromiso->fecha_limite->format('d-m-Y') }}</span> · {{ $compromiso->descripcion }}
        </p>
    @endforeach
    <x-boton variante="secundario" class="mt-4" :href="route('reuniones.compromisos')">Ver compromisos pendientes</x-boton>
</section>
