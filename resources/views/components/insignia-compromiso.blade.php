{{-- Vencidos en rojo y los que vencen en menos de 7 días en dorado (DESIGN §6) --}}
@props(['compromiso'])
@switch($compromiso->situacion())
    @case('cumplido') <x-insignia tono="exito">Cumplido</x-insignia> @break
    @case('vencido') <x-insignia tono="error">Vencido</x-insignia> @break
    @case('proximo') <x-insignia tono="advertencia">Vence pronto</x-insignia> @break
    @default <x-insignia>Pendiente</x-insignia>
@endswitch
