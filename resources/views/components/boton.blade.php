@props(['variante' => 'primario', 'href' => null])
@php
    $colores = [
        'primario' => 'border-primario bg-primario text-white hover:border-marino hover:bg-marino',
        'secundario' => 'border-primario bg-white text-primario hover:bg-suave',
        'peligro' => 'border-error bg-error text-white hover:bg-white hover:text-error',
    ][$variante];
    $clases = "inline-flex min-h-11 items-center justify-center rounded-md border-2 px-5 py-2 font-semibold focus:outline-3 focus:outline-offset-2 focus:outline-primario {$colores}";
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $clases]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $clases]) }}>{{ $slot }}</button>
@endif
