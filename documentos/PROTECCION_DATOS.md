# PROTECCIÓN DE DATOS — Revisión de cumplimiento

Revisión del 14-12-2026 (PLAN, Fase 6). Compara la plataforma con la Ley 19.628, vigente, y con las modificaciones de la Ley 21.719, que rigen desde el **15 de octubre de 2027**.

> Es una revisión técnica del equipo de desarrollo y **no reemplaza una revisión jurídica**. Los puntos de la sección 5 los debe resolver un abogado o el sostenedor antes de usar datos reales.

## 1. Fuentes

- [Ley 19.628](https://www.leychile.cl/Consulta/obtxml?opt=7&idLey=19628), artículos 1 a 22, texto oficial.
- [Ley 21.719](https://www.leychile.cl/Consulta/obtxml?opt=7&idNorma=1209272), texto oficial. Los artículos citados con "bis", "ter", etc. son los que esta ley incorpora a la Ley 19.628.
- [Ley 21.855](https://www.leychile.cl/Consulta/obtxml?opt=7&idLey=21855), texto oficial: fija la nueva fecha de vigencia.

## 2. Datos personales que trata la plataforma

| Titulares | Datos | Quién accede |
|---|---|---|
| Estudiantes (en su mayoría, menores de 14 años) | RUN, nombre, curso, apoderado, citaciones y documentos de convivencia | Dirección y Administración gestionan las fichas; Secretaría las consulta. Convivencia: solo Convivencia Escolar y Dirección |
| Apoderados | RUN, nombre, teléfono y citaciones | Igual que las fichas de estudiantes |
| Funcionarios | RUN, nombre, cargo, días de permiso y solicitudes | Dirección y Administración; cada persona ve sus propias solicitudes |
| Usuarios | Nombre, correo, contraseña cifrada con *hash*, roles y acciones en la bitácora | Dirección; Administración consulta la bitácora |

Los archivos adjuntos pueden contener otros datos personales que la plataforma no controla.

## 3. Cumplimiento

| Exigencia | Norma | Estado | Situación en la plataforma |
|---|---|---|---|
| Minimización | Art. 3 c) y 14 quáter | Cumple | Solo campos necesarios. El detalle de un caso de convivencia va en el archivo, no en campos (BRIEF, D7) |
| Confidencialidad | Art. 3 h); Ley 19.628, art. 7 | Cumple en lo técnico | Permisos por rol, documentos confidenciales restringidos y discos privados. Falta que cada usuario conozca por escrito su deber de secreto |
| Protección por defecto | Art. 14 quáter | Cumple | Lo no autorizado se niega; un rol nuevo parte sin permisos |
| Calidad y rectificación | Art. 3 d) y 6; Ley 19.628, art. 6 | Cumple | Las fichas se corrigen y el cambio queda en la bitácora |
| Datos de salud | Art. 16 bis | Cumple en lo técnico | No hay campos de salud y los formularios advierten que no se adjunten certificados. La plataforma no revisa el contenido de los archivos |
| Seguridad | Art. 14 quinquies; Ley 19.628, art. 11 | Parcial | Hay control de acceso, bitácora y pruebas de seguridad. Faltan HTTPS, respaldos con prueba de restauración y cifrado del disco del servidor (Fase 7) |
| Trazabilidad del acceso a datos de menores | Arts. 14 quinquies y 16 quáter | Cumple | **B1, resuelta el 14-12-2026.** La bitácora registra cada descarga y cada consulta en pantalla de un documento confidencial, con el usuario y el estudiante. Los listados y el buscador, que muestran títulos, no se registran |
| Plazo de conservación y supresión | Art. 3 c) y 7; Ley 19.628, art. 6 | No cumple | **B2.** La directora indicó 5 años (BRIEF §15, R7), sin confirmar en la revisión jurídica. No hay forma de suprimir o anonimizar: las fichas y la papelera se conservan sin límite |
| Información al titular | Art. 3 g) y 14 ter | En preparación | **B3.** Página desarrollada el 14-12-2026, en borrador. Faltan los datos del establecimiento y la revisión jurídica; hasta entonces no se muestra en producción |
| Atención de derechos | Arts. 4 a 11 y 23; Ley 19.628, arts. 12 y 16 | En preparación | **B4.** Procedimiento propuesto en [PROCEDIMIENTOS_DATOS.md](PROCEDIMIENTOS_DATOS.md). Faltan el responsable y el correo. Reunir los datos de una persona se hace módulo por módulo |
| Aviso de vulneraciones | Art. 14 sexies | En preparación | **B5.** Procedimiento propuesto en [PROCEDIMIENTOS_DATOS.md](PROCEDIMIENTOS_DATOS.md). Falta designar a los responsables. El aviso a los titulares es obligatorio si hay datos sensibles o de menores de 14 años |
| Contrato con el proveedor de alojamiento | Art. 15 bis; Ley 19.628, art. 8 | Pendiente | **B6.** Depende del hosting (Fase 7) |
| Registro de bancos de datos de organismos públicos | Ley 19.628, art. 22 | Pendiente | **B7.** Si el sostenedor es un organismo público, debe inscribir el banco de datos en el Registro Civil. La Ley 21.719 elimina este registro antes de entrar en vigencia |

La Ley 21.719 no obliga a llevar un registro de actividades de tratamiento, y designar un delegado de protección de datos es voluntario (art. 50).

## 4. Propuestas

Ninguna está decidida: **[A definir]**. B3, B4 y B5 tienen una propuesta preparada, que el establecimiento debe validar.

| Brecha | Propuesta | Tipo | Cuándo |
|---|---|---|---|
| B2 | Confirmar en la revisión jurídica el plazo de 5 años indicado por la directora (R7) y si algún tipo de documento exige otro. Después, desarrollar la anonimización de fichas y la eliminación definitiva al cumplirse el plazo | Decisión y desarrollo | Plazos: antes de usar datos reales. Desarrollo: antes del 15-10-2027 |
| B3 | Página "Protección de datos personales", accesible sin iniciar sesión, con el contenido del art. 14 ter | Desarrollo y texto validado | Antes de usar datos reales |
| B4 | Correo o formulario de contacto, un responsable y un registro de solicitudes. Plazo de respuesta: 2 días hábiles hoy (Ley 19.628, art. 16) y 30 días corridos desde el 15-10-2027, o 2 días hábiles para un bloqueo temporal (art. 11) | Procedimiento | Antes de usar datos reales |
| B5 | Procedimiento de una página: quién evalúa, a quién se avisa y qué se registra. La ley no fija horas: exige avisar sin dilaciones indebidas | Procedimiento | Con el manual técnico (Fase 7) |
| B6 | Contrato que indique objeto, duración, finalidad, tipos de datos, titulares, subcontratación y devolución o supresión de los datos. Preferir servidores en Chile, para no depender de las reglas de transferencia internacional (arts. 27 a 29) | Contrato | Al elegir el hosting |
| B7 | Consultar al sostenedor si corresponde la inscripción | Trámite | Antes de usar datos reales |

### Cómo publicar la página (B3)

La página está en `/proteccion-de-datos`. Después de la revisión jurídica del texto:

1. Completar en el archivo `.env` del servidor `DATOS_FECHA`, `DATOS_RESPONSABLE`, `DATOS_REPRESENTANTE`, `DATOS_DOMICILIO`, `DATOS_CORREO`, `DATOS_CONSERVACION` y `DATOS_ALOJAMIENTO`.
2. Definir `DATOS_PUBLICADA=true` y ejecutar `php artisan config:cache`.

Si falta un dato, la página no se publica. Si cambia el texto, se actualizan la versión en `config/proteccion_datos.php` y la fecha.

## 5. Puntos que requieren revisión jurídica

1. **Quién es el responsable de los datos** (la Corporación, la Municipalidad o, después del traspaso, el SLEP) y si se considera órgano público. De eso dependen la base legal, las sanciones y B7.
2. **Base legal.** Un órgano público puede tratar datos sin consentimiento para cumplir sus funciones legales y dentro de su competencia (art. 20). Hay que confirmar que cubre cada módulo, en especial Convivencia.
3. **Menores de 14 años.** El art. 16 quáter exige el consentimiento de los padres o representantes, salvo que la ley autorice o mande el tratamiento. Confirmar si se necesita una autorización en la matrícula.
4. **Datos sensibles** en los expedientes de Convivencia y las condiciones para tratarlos (art. 16).
5. **Evaluación de impacto** (art. 15 ter). El art. 21 no la menciona entre las normas aplicables a los órganos públicos, pero conviene hacerla porque hay datos de menores.
6. **Traspaso al SLEP:** condiciones para entregar los datos al nuevo sostenedor (art. 22).
7. **Plazos de conservación** que exijan las normas de educación, laborales o de archivo.
