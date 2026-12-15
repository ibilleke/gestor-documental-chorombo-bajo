<x-campo nombre="titulo" etiqueta="Título" obligatorio maxlength="255" autocomplete="off" :valor="$documento?->titulo"
    ayuda="Ej.: Minuta de la reunión de directores de diciembre" />
<x-lista nombre="tipo_red" etiqueta="Tipo de red" vacio="Elija una opción" obligatorio :valor="$documento?->reunionComunal->tipo_red->value"
    :opciones="collect(App\Enums\TipoRed::cases())->mapWithKeys(fn ($t) => [$t->value => $t->value])" />
<x-campo nombre="fecha" etiqueta="Fecha de la reunión" tipo="date" obligatorio :valor="($documento?->fecha ?? today())->format('Y-m-d')" :max="today()->format('Y-m-d')" />
<x-casilla-confidencial :valor="$documento?->confidencial" />
