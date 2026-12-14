@props(['tono' => 'neutro'])
@php
    $colores = [
        'neutro' => 'border-borde bg-suave text-marino',
        'exito' => 'border-exito bg-exito-fondo text-exito',
        'advertencia' => 'border-advertencia-borde bg-advertencia-fondo text-advertencia',
        'error' => 'border-error bg-error-fondo text-error',
    ][$tono];
@endphp
<span {{ $attributes->merge(['class' => "inline-block rounded-full border px-3 py-0.5 text-sm font-semibold {$colores}"]) }}>{{ $slot }}</span>
