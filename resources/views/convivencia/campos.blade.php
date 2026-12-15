{{-- Campos comunes al registro y la edición --}}
<x-lista nombre="tipo" etiqueta="Tipo de registro" vacio="Elija una opción" obligatorio :valor="$detalle?->tipo->value"
    :opciones="collect(App\Enums\TipoAcuerdo::cases())->mapWithKeys(fn ($t) => [$t->value => $t->value])" data-tipo-convivencia />
<x-lista nombre="estudiante_id" etiqueta="Estudiante" vacio="Elija un estudiante" obligatorio :valor="$detalle?->estudiante_id ?? $elegido ?? null" :opciones="$estudiantes"
    ayuda="Si no aparece, Administración debe registrarlo." />
<x-campo nombre="fecha" etiqueta="Fecha" tipo="date" obligatorio :valor="($documento?->fecha ?? today())->format('Y-m-d')" :max="today()->format('Y-m-d')"
    ayuda="Día de la entrevista, del acuerdo o de la apertura." />
<x-campo nombre="ambito" etiqueta="Ámbito" obligatorio maxlength="100" autocomplete="off" :valor="$detalle?->ambito"
    ayuda="Tema general, sin detalles del caso. Ej.: Convivencia en el aula, Asistencia. Los detalles van en el documento adjunto." />
<div data-firma>
    <x-campo nombre="fecha_firma" etiqueta="Fecha de firma" tipo="date" :valor="$detalle?->fecha_firma?->format('Y-m-d')" :max="today()->format('Y-m-d')"
        ayuda="Solo acuerdos y entrevistas. Déjela en blanco si aún no está firmado." />
</div>
