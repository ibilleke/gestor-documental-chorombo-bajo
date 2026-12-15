<?php

/*
| Datos de la página "Protección de datos personales" (art. 14 ter incorporado por la Ley 21.719).
| Los define el establecimiento con su sostenedor; mientras falte alguno, la página es un borrador
| y no se muestra en producción. Ver documentos/PROTECCION_DATOS.md.
*/
return [

    // Solo después de la revisión jurídica del texto
    'publicada' => (bool) env('DATOS_PUBLICADA', false),

    'version' => '1.0',
    'actualizada' => env('DATOS_FECHA'),

    'responsable' => env('DATOS_RESPONSABLE'),
    'representante' => env('DATOS_REPRESENTANTE'),
    'domicilio' => env('DATOS_DOMICILIO'),
    'correo' => env('DATOS_CORREO'),

    // Plazos de conservación y lugar donde se alojan los datos, redactados para el público
    'conservacion' => env('DATOS_CONSERVACION'),
    'alojamiento' => env('DATOS_ALOJAMIENTO'),

];
