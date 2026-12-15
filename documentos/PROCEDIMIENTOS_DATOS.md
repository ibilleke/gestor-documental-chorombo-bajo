# PROCEDIMIENTOS DE PROTECCIÓN DE DATOS

Propuesta del 14-12-2026 para las brechas B4 y B5 de [PROTECCION_DATOS.md](PROTECCION_DATOS.md). **[A validar]** por la directora y el sostenedor, con revisión jurídica, antes de usar datos reales.

Antes de aplicarlos, el establecimiento debe designar:

| Función | Persona y contacto |
|---|---|
| Encargado de datos: recibe las solicitudes y los avisos de incidentes | [Por definir] |
| Reemplazante | [Por definir] |
| Quien decide y firma las respuestas (dirección del establecimiento o sostenedor) | [Por definir] |
| Soporte técnico de la plataforma | [Por definir] |

Los formularios y las respuestas contienen datos personales: se guardan en una carpeta de acceso restringido, **fuera del repositorio**. El plazo de conservación se define junto con los demás (B2).

## 1. Solicitudes de los titulares (B4)

Aplica cuando una persona pide conocer, corregir, eliminar o bloquear sus datos, u oponerse a su uso.

### Plazos

| | Hoy (Ley 19.628) | Desde el 15-10-2027 (Ley 21.719) |
|---|---|---|
| Respuesta | 2 días hábiles (art. 16) | 30 días corridos, prorrogables una vez por hasta 30 más (art. 11) |
| Bloqueo temporal | 2 días hábiles (art. 16) | 2 días hábiles (art. 11) |
| Reclamo del titular | Juez de letras en lo civil (art. 16) | Agencia de Protección de Datos Personales, dentro de 30 días hábiles si se rechaza (art. 11) |

### Pasos

1. **Recibir.** Anotar la fecha, completar el formulario 1 y enviar un acuse de recibo el mismo día. La ley exige el acuse desde el 15-10-2027.
2. **Verificar la identidad.** Revisar la cédula, sin guardar copia salvo que sea indispensable. Si la persona actúa por un estudiante, comprobar que lo representa: figurar como apoderado en la ficha no basta por sí solo. Ante la duda, consultar al sostenedor antes de entregar datos.
3. **Reunir los datos** con una cuenta de Dirección:

   | Titular | Dónde buscar |
   |---|---|
   | Estudiante | Personas → Estudiantes; Buscador, filtro "Estudiante"; Papelera |
   | Apoderado | Personas → Apoderados; registros de sus pupilos en el Buscador; Papelera |
   | Funcionario | Personas → Funcionarios; Buscador, filtro de remitente; Permisos administrativos; Papelera |
   | Usuario | Usuarios; Bitácora, filtro por usuario |

   Los archivos adjuntos se revisan uno por uno. La plataforma no busca dentro de ellos.
4. **Decidir:**
   - **Conocer:** entregar los datos del titular y ocultar los de otras personas.
   - **Corregir:** editar la ficha. El cambio queda en la bitácora.
   - **Eliminar:** no confirmar la eliminación sin revisión jurídica. Puede haber una obligación legal de conservar. Enviar un documento a la papelera **no elimina los datos**.
   - **Bloquear:** la plataforma no tiene bloqueo de fichas. Un documento puede enviarse a la papelera mientras se resuelve, porque se puede restaurar; para una ficha, se instruye por escrito al personal que no la use.
   - **Oponerse** (desde el 15-10-2027): derivar a revisión jurídica.
5. **Responder por escrito** al medio que indicó la persona. Si se rechaza, total o parcialmente, explicar el motivo y dónde reclamar.
6. **Avisar** de la corrección o eliminación a las instituciones que hayan recibido esos datos.
7. **Cerrar.** Guardar el formulario, la respuesta completa y la prueba de su envío.

### Formulario 1 — Solicitud sobre datos personales

| Campo | Respuesta |
|---|---|
| N° y fecha de recepción | |
| Nombre del titular | |
| Nombre de quien lo representa y cómo lo acredita | |
| Correo o domicilio para la respuesta | |
| Solicitud | ☐ Conocer ☐ Corregir ☐ Eliminar ☐ Bloquear ☐ Oponerse |
| Datos de que se trata y motivo | |
| **Uso interno** | |
| Identidad verificada por, y fecha | |
| Fecha límite de respuesta | |
| Decisión y fundamento | |
| Fecha y medio de la respuesta | |
| Instituciones avisadas | |

## 2. Incidentes de seguridad (B5)

Aplica cuando los datos se pierden, se alteran, se divulgan o alguien accede a ellos sin autorización. Ejemplos: una clave compartida o robada, un archivo enviado a la persona equivocada, un equipo extraviado con documentos descargados o un servidor comprometido.

La obligación legal de avisar rige desde el 15-10-2027 (art. 14 sexies). La Ley 19.628 actual no la contiene, pero se propone aplicar el procedimiento desde el primer uso con datos reales.

### Pasos

1. **Informar de inmediato.** Quien detecta el incidente avisa al encargado de datos. No borra nada ni intenta ocultarlo.
2. **Contener:**
   - Cuenta comprometida: desactivarla o restablecer su contraseña en Usuarios.
   - Plataforma comprometida: el soporte la pone en mantenimiento (`php artisan down`) y conserva los registros del servidor y una copia de la base de datos.
   - Archivo enviado por error: pedir por escrito a quien lo recibió que lo elimine y lo confirme.
3. **Evaluar el mismo día.** En la Bitácora, filtrar por usuario, acción y fechas para saber qué documentos se consultaron o descargaron. Anotar qué datos, cuántas personas y si hay menores de 14 años o datos sensibles. La bitácora no registra las vistas de listados ni de documentos no confidenciales.
4. **Decidir si se avisa.** Desde el 15-10-2027:

   | A quién | Cuándo |
   |---|---|
   | Agencia de Protección de Datos Personales | Si existe un riesgo razonable para los derechos de las personas |
   | Cada persona afectada, o quien la represente | Además, si hay datos sensibles o de menores de 14 años |

   La ley no fija un plazo en horas: exige avisar por el medio más expedito y sin dilaciones indebidas. Si no es posible avisar a cada persona, se publica un aviso en un medio de comunicación masivo de alcance nacional. Como la mayoría de los estudiantes son menores de 14 años, **un incidente con sus datos normalmente exigirá avisar a sus representantes**.
5. **Avisar en lenguaje claro:** qué ocurrió, qué datos se vieron afectados, qué consecuencias puede tener, qué se hizo y a quién contactar. No incluir datos de otras personas.
6. **Corregir la causa** y comprobar la corrección antes de reanudar el servicio.
7. **Registrar.** Completar el formulario 2, también cuando se decida no avisar, con el motivo.

Evaluar también si corresponde una denuncia u otro aviso legal, por ejemplo ante un posible delito. Lo determina el sostenedor con asesoría jurídica.

### Formulario 2 — Registro de incidente

| Campo | Respuesta |
|---|---|
| N°, fecha y hora de detección | |
| Quién lo detectó | |
| Qué ocurrió y sus efectos | |
| Tipos de datos afectados | |
| Número aproximado de personas | |
| ¿Menores de 14 años? ¿Datos sensibles? | |
| Medidas de contención y hora | |
| Aviso a la Agencia: fecha, medio o motivo para no avisar | |
| Aviso a los afectados: fecha, medio o motivo para no avisar | |
| Causa y corrección | |
| Responsable del cierre y fecha | |

## 3. Fuentes

- [Ley 19.628](https://www.leychile.cl/Consulta/obtxml?opt=7&idLey=19628), artículos 12 a 16.
- [Ley 21.719](https://www.leychile.cl/Consulta/obtxml?opt=7&idNorma=1209272), artículos 10, 11, 14 sexies y 23 que incorpora a la Ley 19.628. Ante un órgano público, la solicitud se dirige al jefe superior del servicio y no procede la portabilidad (arts. 21 y 23).
