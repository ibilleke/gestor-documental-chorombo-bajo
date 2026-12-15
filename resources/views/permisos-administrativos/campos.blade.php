{{-- Fechas y días. El navegador sugiere los días hábiles; el servidor aplica el máximo --}}
<div class="grid gap-x-4 sm:grid-cols-2">
    <x-campo nombre="fecha_inicio" etiqueta="Primer día" tipo="date" obligatorio :valor="$permiso?->fecha_inicio->format('Y-m-d')" />
    <x-campo nombre="fecha_termino" etiqueta="Último día" tipo="date" obligatorio :valor="$permiso?->fecha_termino->format('Y-m-d')" />
</div>
<x-campo nombre="dias" etiqueta="Días hábiles" tipo="number" obligatorio min="0.5" step="0.5" inputmode="decimal" data-dias-habiles :valor="$permiso?->dias"
    ayuda="Se calculan de lunes a viernes. Descuente los feriados. Media jornada: 0,5." />
