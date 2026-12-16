# PLAN — Gestor Documental Chorombo Bajo

> Plan de trabajo para construir la plataforma descrita en [BRIEF.md](BRIEF.md). El diseño del frontend está en [DESIGN.md](DESIGN.md).
> Stack: **Laravel + PHP + MySQL**.
> Las fechas van en semanas relativas; deben ajustarse al calendario acordado con el establecimiento **[A definir]**.
> Los responsables son una propuesta según el rol de cada integrante **[A confirmar con el equipo]**.

---

## 1. Hitos

| Hito | Contenido | Estado / fecha |
|---|---|---|
| H1 — Entorno listo | Proyecto Laravel funcionando con MySQL y Git | Fin semana 1 |
| H2 — Base del sistema | Inicio de sesión, roles configurables (7 roles base), base de datos completa, datos de prueba | Fin semana 2 |
| H3 — Núcleo documental | Carga, descarga protegida, bitácora y papelera funcionando | Fin semana 3 |
| H4 — Módulos completos | HU-02 a HU-06 implementadas, y HU-09 si alcanza el tiempo | Fin semana 6 |
| H5 — Búsqueda y auditoría | HU-07 y HU-08 implementadas | Fin semana 7 |
| H6 — Validación | Pruebas automáticas + prueba de usabilidad con la directora y los futuros usuarios | Fin semana 8 |
| H7 — Puesta en marcha | Plataforma desplegada, manuales y capacitación | **[A definir]** (propuesto: fin semana 9) |

## 2. Equipo y responsabilidades

| Integrante | Rol | Foco en el plan |
|---|---|---|
| Matías Martínez | Líder | Coordinación, contacto con la directora, cronograma |
| Ignacio Billeke | Desarrollador | Entorno, arquitectura, base de datos, implementación de módulos |
| Natalia Jaime | Analista | Validación de requerimientos, casos de prueba, trazabilidad HU ↔ funcionalidad, manual de usuario |

Todos programan módulos a partir de la Fase 4 para cumplir los plazos.

---

## 3. Fases

### Fase 0 — Preparación del entorno (semana 1)

**Situación detectada:** en este equipo no hay PHP, Composer, MySQL, Node ni Git instalados (revisado el 17-11-2026).

Toda instalación de esta fase y de las siguientes se rige por `CLAUDE.md`: se consulta antes al equipo y se lee la documentación oficial de la versión que se instalará.

- [x] Instalar PHP y Composer de forma manual (20-11-2026): PHP 8.5.12 x64 NTS y Composer 2.11.2 en `C:\Users\ignac\php`, con SHA-256 verificado; detalle en `descargas/LEEME.md`, fuera del repositorio.
- [x] Instalar **MySQL Community Server 8.4 LTS** (21-11-2026): versión 8.4.13 desde el ZIP oficial, sin instalador ni servicio de Windows, en `C:\Users\ignac\mysql` (PATH del usuario), con MD5 verificado. Escucha solo en `127.0.0.1:3306`, con `utf8mb4`. Se inicia con `mysqld --console`. Detalle en `descargas/LEEME.md`.
- [x] Instalar **Node.js LTS** (requisito de pnpm y Vite) (21-11-2026): Node.js 26.13.1 LTS "Lithium" con npm 11.20.0, instalación normal con el MSI oficial en `C:\Program Files\nodejs` (SHA-256 y firma digital verificados), sin las herramientas para módulos nativos. Detalle en `descargas/LEEME.md`.
- [x] Instalar **pnpm** como gestor de paquetes de JavaScript, previa lectura de su documentación oficial y aprobación (sección 5) (22-11-2026): pnpm 12.21.0 con `npm install -g pnpm@12.21.0`, método recomendado en Windows por [pnpm.io/installation](https://pnpm.io/installation); compatible con Node.js 26. `pnpm install` ejecutado el 22-11-2026 (88 paquetes: Vite 7.3.8, Tailwind CSS 4.3.5, `laravel-vite-plugin` 2.1.0) y `pnpm run build` sin errores. Se versionan `pnpm-lock.yaml` y `pnpm-workspace.yaml`; este último autoriza solo el script de instalación de `esbuild` (`allowBuilds`), que pnpm 12 bloquea por defecto ([pnpm.io/settings/build](https://pnpm.io/settings/build)).
- [x] Instalar Git 2.56.1 e inicializar el repositorio local en `gestor-documental/`, rama `main` (20-11-2026).
- [x] Crear el repositorio remoto privado en GitHub (`ibilleke/gestor-documental-chorombo-bajo`) y subir el proyecto, tras revisar dos veces que no contenga variables de entorno ni datos sensibles (20-11-2026).
- [x] Crear el proyecto con la **última versión estable de Laravel** (20-11-2026): Laravel Framework 13.43.0 (esqueleto `laravel/laravel` 13.x) sobre PHP 8.5.12, sin kit de inicio, con PHPUnit y `.env` configurado para MySQL (`gestor_documental`). Registrar versiones en el BRIEF.
- [x] Crear la base de datos `gestor_documental` en MySQL y configurar `.env` (21-11-2026): se crearon `gestor_documental` (desarrollo) y `gestor_documental_test` (pruebas), ambas `utf8mb4_0900_ai_ci`. Laravel conecta (`php artisan db:show`). Migraciones iniciales de Laravel ejecutadas el 22-11-2026 (`users`, `cache`, `jobs`, `sessions`).
- [x] Configurar idioma `es`, zona horaria `America/Santiago` y formato de fecha chileno (22-11-2026): `APP_LOCALE=es` (respaldo `en`), `APP_FAKER_LOCALE=es_ES` (Faker no tiene `es_CL`), `timezone` en `config/app.php` y traducciones propias en `lang/es/` (`validation`, `auth`, `passwords`, `pagination`), redactadas en forma impersonal hasta definir "tú" o "usted". Fechas en las vistas con `d-m-Y` y `H:i` (DESIGN §7). Cubierto por `tests/Feature/ConfiguracionRegionalTest.php`.
- [x] Estructura del repositorio: carpeta `gestor-documental/` (raíz del repositorio), con el código Laravel en su raíz y `documentos/` para la documentación (creada el 18-11-2026).
- [x] Tomar las decisiones técnicas de la sección 5 (última: autenticación, 22-11-2026).

- [x] Elegir el set de iconos (22-11-2026): ver sección 5.
- [x] Actualizar el MER con el modelo vigente (22-11-2026): `Evidencias técnicas/mer-v2.html`, fuera del repositorio.

**Criterio de término:** ~~los 3 integrantes pueden clonar el repositorio, ejecutar `php artisan serve` y ver la página de inicio conectada a MySQL.~~ **Cambio (22-11-2026):** el desarrollo queda a cargo de una sola persona, así que el criterio es que el proyecto se levante en el equipo de desarrollo con `php artisan serve`, conectado a MySQL, con toda la suite de pruebas aprobada y los pasos de instalación documentados en el `README.md`. **Cumplido el 22-11-2026.**

### Fase 1 — Validación con la directora (en paralelo, semanas 1 a 3)

> **Cerrada sin respuesta de la contraparte (14-12-2026).** El equipo resolvió los pendientes después de investigar la normativa y las buenas prácticas (BRIEF §15, D1 a D18). No equivale a una validación de la directora. Las tareas siguientes quedan como registro.
>
> **Respuestas recibidas (revisadas el 16-12-2026).** La directora respondió un cuestionario. Lo que no admite dudas ya se aplicó (BRIEF §15, R1 a R7): docentes sin acceso, cuentas a cargo de Dirección, papelera de Dirección y Administración, derivaciones externas, fotos JPG y PNG, y portal de apoderados fuera de alcance. Para reconocer las fotos se usa la extensión Fileinfo de PHP, que recomienda [su documentación](https://www.php.net/manual/en/function.getimagesize.php); no se instalaron paquetes. No se reescriben las imágenes, como sugiere [OWASP](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html), porque requiere la extensión GD, que no está habilitada: las fotos conservan sus metadatos, que pueden incluir la ubicación.
>
> - [ ] Aclarar con la directora los temas A1 a A5.
> - [ ] Confirmar el plazo de 5 años (R7) y decidir la eliminación definitiva.

Ya se hizo una entrevista (resultados en el Avance 1 del 08-11-2026 y en el BRIEF). Falta:

- [ ] Llevar a la reunión del miércoles las preguntas de la sección 15 del BRIEF, empezando por las 6 prioritarias (la 6 trata sobre docentes y apoderados).
- [ ] **Semana 1 (plazo máximo: fin de la semana 2):** cerrar la correspondencia entre perfiles y cargos reales (Inspectoría General, Coordinación Académica).
- [ ] Confirmar las 9 HU (incluida HU-09, portal de apoderados) y su prioridad, y si Convivencia (expedientes y protocolos) necesita historias de usuario nuevas.
- [ ] Completar la línea base: el tiempo de búsqueda ya se tiene (5–10 min); falta el volumen de documentos al mes.
- [ ] Actualizar el BRIEF con las respuestas y quitar los **[A validar]** resueltos.

**Criterio de término:** el BRIEF no tiene pendientes que bloqueen módulos (ver sección 6).

### Fase 2 — Base del sistema (semana 2) · HU-01

- [x] (14-12-2026, salvo `solicitudes_documento`, que pasa a la segunda versión con HU-09) Migraciones en este orden: `roles` → `permisos` → `permiso_rol` → `users` (columna `activo`) → `rol_user` → `solicitudes_rol` → `funcionarios` → `apoderados` (con `user_id` opcional) → `estudiantes` → `solicitudes_documento` → `documentos` → `correspondencias` → `permisos_administrativos` → `citaciones` → `acuerdos_apoderados` → `reuniones_comunales` → `compromisos` → `bitacoras`.
- [x] (14-12-2026) Restricción única en `correspondencias`: (`clase`, `folio`, `anio_escolar`).
- [x] (14-12-2026) Modelos Eloquent con sus relaciones según el MER.
- Avance del 14-12-2026 (módulos): 10 tablas, modelos, enums con los estados y tipos, factories y `PersonaPruebaSeeder`. Diferencias con el MER: `correspondencias` tiene `id` propio y `documento_id` opcional, para reservar folios; `funcionarios` agrega `dias_permiso_anuales` y `user_id`; `citaciones` guarda al apoderado citado y al funcionario que cita, en lugar de un usuario; `acuerdos_apoderados` agrega `tipo`; `documentos` agrega el nombre original del archivo, quién eliminó y el motivo, y admite registros sin archivo. Pruebas en `tests/Feature/ModeloDocumentalTest.php` y `tests/Unit/RunTest.php`.
- [x] (14-12-2026) Seeders: 7 roles base (5 del equipo directivo, Docente y Apoderado, con nombres editables, porque pueden cambiar a los cargos reales), los permisos de la matriz con su marca `sensible` y su asignación a cada rol, 1 usuario de prueba por rol, 1 usuario de prueba con dos roles, 1 apoderado de prueba con dos pupilos y datos **ficticios** de funcionarios, apoderados y estudiantes.
- [x] Inicio y cierre de sesión, y bloqueo de usuarios inactivos (22-11-2026): `SesionController` y `IniciarSesionRequest` (5 intentos por minuto por correo e IP), rutas `/iniciar-sesion`, `/cerrar-sesion` y `/panel`, plantillas `x-layouts.guest` y `x-layouts.app`. El mensaje de cuenta pendiente de aprobación se agregó el 14-12-2026.
- Avance del 22-11-2026: migraciones `roles`, `permisos`, `permiso_rol`, `rol_user` y columna `activo` en `users`; modelos `Rol`, `Permiso` y `User` con sus relaciones y `Rol::esDelicado()`; seeders `PermisoSeeder` (catálogo preliminar de 34 permisos), `RolSeeder` (7 roles base) y `UsuarioPruebaSeeder` (un usuario por rol y uno con dos roles, solo en `local` y `testing`). Pruebas en `tests/Feature/Auth/InicioSesionTest.php`, `tests/Feature/RolesYPermisosTest.php` y `tests/Unit/RolTest.php`.
- [x] (14-12-2026) Método `User::tienePermiso()` (suma de los permisos de todos los roles del usuario, guardada en caché durante la solicitud), Gates que lo consultan y `Policies` de Laravel por módulo. Las rutas se protegen con el middleware nativo `can`; no se crea un middleware de rol. `Gate::before` resuelve solo los permisos del catálogo (`modulo.accion`) y nunca reemplaza a las Policies, para no saltar sus condiciones ([Laravel 13: Authorization](https://laravel.com/docs/13.x/authorization)).
- [x] (14-12-2026) Documento [MATRIZ_PERMISOS.md](MATRIZ_PERMISOS.md): rol × módulo × acción (ver, crear, editar, descargar, eliminar, aprobar), con el nombre de cada permiso en formato `modulo.accion` (por ejemplo, `correspondencia.crear`). Partir de la matriz preliminar del BRIEF §5 (la misma de `simulacion.html`) y ajustarla con las respuestas de la directora.
- [x] (14-12-2026) Gestión de usuarios (Administración y Dirección): crear, editar, activar o desactivar, con uno o más roles (mínimo uno, validado con un Form Request).
- [x] (14-12-2026) Configuración de roles (solo Dirección, permiso `roles.configurar`): crear y modificar roles, elegir sus permisos y marcarlos como delicados. Un rol con un permiso sensible queda marcado como delicado siempre y no se puede desmarcar.
- [x] (14-12-2026) Asignación de roles (BRIEF §5): Dirección asigna y retira cualquier rol directamente. Administración asigna y retira directamente los roles no delicados; para los delicados genera una solicitud en `solicitudes_rol`, que se aplica solo cuando Dirección la aprueba. Todo cambio en los propios roles de quien no es Dirección requiere aprobación. Un usuario nuevo con un rol delicado queda inactivo hasta esa aprobación y no puede activarse antes. Nadie resuelve su propia solicitud. No se puede retirar el rol Dirección ni desactivar al último usuario activo con ese rol. Todo queda en la bitácora, en registros que solo ve Dirección. Pantalla de aprobación según DESIGN §5.6.
- [x] (14-12-2026) Menú y panel de inicio que muestran solo los módulos permitidos para cada rol. Las tarjetas de cada módulo se agregan con su módulo. Completado el 15-12-2026 con los últimos documentos registrados, los últimos registros de Convivencia y el botón "Buscar documento" (`tests/Feature/PanelTest.php`).
- Avance del 14-12-2026: tablas `solicitudes_rol` y `bitacoras` y columna `pendiente_aprobacion` en `users`; `GestionRolesService` y `BitacoraService`; pantallas de usuarios, roles y solicitudes; página 403. Se agregaron protecciones no previstas: Administración no puede editar cuentas con un rol delicado (evita tomar el control de la cuenta de Dirección), los permisos `usuarios.crear` y `usuarios.editar` pasan a ser sensibles, una cuenta desactivada pierde la sesión abierta y todo acceso denegado queda en la bitácora. Pruebas en `tests/Feature/GestionUsuariosTest.php` y `tests/Feature/ConfiguracionRolesTest.php`.
- [x] (14-12-2026) Cambio obligatorio de contraseña en el primer ingreso y después de que otra persona la restablezca: columna `debe_cambiar_clave` en `users`, middleware `ExigirCambioClave` y pantalla `/cambiar-contrasena`, que exige la contraseña actual ([OWASP, Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)) y está disponible para todos los usuarios. Pruebas en `tests/Feature/Auth/CambioClaveTest.php`. Riesgo restante: quien crea la cuenta podría ingresar antes que su titular; el cambio queda en la bitácora y el titular lo notaría al no poder entrar.
- [x] Bocetos de las pantallas principales (DESIGN.md §8), elaborados el 18-11-2026 (carpeta `Bocetos/`, fuera del repositorio).
- [ ] Validar los bocetos con futuros usuarios (la directora no respondió; se revisa en la Fase 6).

**Criterio de término:** cada uno de los usuarios de prueba entra y ve solo sus módulos; el usuario con dos roles ve la suma de los módulos de ambos; un rol sin permiso que intenta entrar por URL recibe un error 403; un usuario inactivo no puede iniciar sesión; un rol delicado solicitado por Administración no se aplica hasta que Dirección lo aprueba; un rol no delicado asignado por Administración se aplica de inmediato; los registros de gestión de roles solo los ve Dirección.

### Fase 3 — Núcleo documental (semana 3)

Lo que comparten todos los módulos se construye una sola vez:

- [x] (14-12-2026) Servicio de archivos: valida PDF/Word de hasta 15 MB y guarda en un **disco privado** (`storage/app/private`), con nombre generado por el sistema.
- [x] (14-12-2026) Descarga controlada: el archivo se entrega solo a través de un controlador que primero revisa la Policy; nunca por URL pública.
- [x] (14-12-2026) Servicio de bitácora: registra usuario, acción, documento y fecha/hora en cada subida, edición, descarga, eliminación y acceso denegado. La edición de datos se registra con cada módulo (Fase 4).
- [x] (14-12-2026) Borrado lógico con `SoftDeletes` usando la columna `eliminado_en` (`const DELETED_AT = 'eliminado_en'`), con motivo obligatorio.
- [x] (14-12-2026) Confirmación antes de eliminar.
- [x] (14-12-2026) Marca de **confidencial** en `documentos` y regla de visibilidad asociada (`DocumentoPolicy` y `Documento::visiblesPara()`).
- [x] (14-12-2026) Plantilla base en Blade: layout, mensajes de error y éxito en español, formularios reutilizables, según [DESIGN.md](DESIGN.md).
- Avance del 14-12-2026: `DocumentoService`, `DocumentoPolicy`, `DocumentoController` (detalle, descarga, adjuntar y eliminar), regla `ArchivoPermitido` y disco `documentos`, sin URL. La regla compara el contenido con la extensión, rechaza macros y archivos con contraseña, y no depende de cómo el servidor identifica los `.doc`. Al reemplazar un archivo, el anterior se conserva. Pruebas en `tests/Feature/DocumentosTest.php`.
- [ ] **Límite de PHP:** `php.ini` debe permitir el tamaño del BRIEF, con `upload_max_filesize = 15M` y `post_max_size = 20M`. Los valores por defecto (2M y 8M) rechazan archivos válidos. Aplicado en el equipo de desarrollo (14-12-2026); falta en el servidor de producción (Fase 6).
- Riesgo restante: no hay antivirus. [OWASP](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html) lo recomienda cuando está disponible; se evalúa al definir el servidor (Fase 6).

**Criterio de término:** se puede subir, descargar y eliminar un documento de prueba, y las tres acciones aparecen en la tabla `bitacoras`.

### Fase 4 — Módulos de negocio (semanas 4 a 6)

Cada módulo incluye listado, formulario de carga, detalle, edición, descarga y sus pruebas. El orden sigue la prioridad del BRIEF §7: primero lo de prioridad Alta y lo que la directora marcó como prioritario (Convivencia).

| Semana | Módulo | HU | Prioridad | Puntos críticos |
|---|---|---|---|---|
| 4 | Correspondencia oficial | HU-02 | Alta | Foliación automática correlativa anual (confirmada por la directora); números reservados; alerta de folio duplicado por clase y año escolar |
| 4 | Permisos administrativos | HU-03 | Alta | Flujo Pendiente de V°B° → Aprobado/Rechazado; aprueba Dirección (D4); 6 días hábiles por año calendario (D5); alerta de pendientes; días usados y **disponibles** por funcionario (incluye medias jornadas) |
| 5 | Acuerdos con apoderados / Convivencia | HU-05 | **Alta (prioridad de la directora)** | Siempre confidencial; solo Convivencia y Dirección; búsqueda por nombre o RUN; incluye entrevistas, expedientes y activación de protocolos (D7) |
| 5 | Citaciones a apoderados | HU-04 | Por determinar | Motivo y estado; adjuntar colilla firmada; cambio de estado con registro en bitácora |
| 6 | Reuniones comunales | HU-06 | Por determinar | Implementado (14-12-2026). Tipo de red; compromisos con fecha límite y estado; visible para los 5 roles del equipo directivo. Si falta tiempo, es candidato a recortar junto con HU-09 |
| — | Portal de apoderados (**fuera de alcance**, R6) | HU-09 | — | El apoderado ve solo a sus pupilos (Policy que verifica el vínculo apoderado ↔ estudiante, también por URL); datos del estudiante, citaciones, acuerdos firmados y solicitud de documentos con estado. Mensualidades fuera de alcance (D15). Revisar antes la posible duplicación con Lirmi Familia. |
| 6 | Mantenedores | — | — | Funcionarios, estudiantes y apoderados (los administra Administración; Secretaría consulta, D11). Implementado (14-12-2026) |

- [x] (14-12-2026) **Correspondencia (HU-02):** listado con filtros, registro en tres pasos, edición, números reservados y tarjeta de próximo folio en el inicio. El folio se sugiere (siguiente número por clase y año) y se puede cambiar, para continuar la numeración que la escuela ya usa en papel. Un folio reservado o de un documento eliminado no se reutiliza. El año es el año calendario de la fecha del documento. La restricción única de la base de datos evita duplicados cuando dos personas registran a la vez. Corregir un folio queda en la bitácora. Pruebas en `tests/Feature/CorrespondenciaTest.php`.
- [x] (14-12-2026) **Correspondencia recibida (decidido):** se registra en el mismo módulo, con la columna `sentido` (Emitida o Recibida). La recibida guarda el número de la institución de origen en `numero_origen` y no usa los folios de la escuela. Se avisa si el mismo documento (emisor, tipo, número y año) se registra dos veces.
- [x] (14-12-2026) **Permisos administrativos (HU-03):** solicitud, edición, V°B° de Dirección, listado con filtros, días por funcionario y aviso de pendientes en el encabezado. Pruebas en `tests/Feature/PermisosAdministrativosTest.php`. Criterios del equipo:
  - Las solicitudes pendientes también ocupan días: no se pueden pedir más de los disponibles. Dos permisos no coinciden en fechas, salvo dos medias jornadas en un mismo día.
  - El sistema cuenta los días de lunes a viernes. Los **feriados no se descuentan solos**: los resta quien registra. Cada solicitud corresponde a un solo año calendario.
  - Un permiso resuelto no se edita. El autor puede retirar una solicitud pendiente; uno ya resuelto solo lo elimina Dirección, y así se recuperan los días.
  - El rechazo exige un motivo, que ve el solicitante (columna nueva `motivo_rechazo`).
  - Solo Dirección y Administración registran permisos de otras personas o de fechas pasadas.
  - El permiso autorizado por el sostenedor solo se acepta para quien puede aprobar permisos, y exige adjuntar el respaldo.
- [x] (14-12-2026) **Convivencia (HU-05):** registro de acuerdos, entrevistas, expedientes y activaciones de protocolo (D7), siempre confidenciales y solo para Convivencia Escolar y Dirección (D8). Búsqueda por nombre o RUN del estudiante, con o sin puntos y guion, e historial de cada estudiante. Franja "CONFIDENCIAL" en todas sus pantallas. Pruebas en `tests/Feature/ConvivenciaTest.php`. Criterios del equipo:
  - Se guardan solo datos mínimos: tipo, estudiante, fecha, ámbito general y fecha de firma. Los detalles del caso van en el documento adjunto, que es obligatorio (Ley 21.719, minimización).
  - La fecha de firma solo existe en acuerdos y entrevistas, y puede quedar pendiente.
  - La bitácora guarda el estudiante de cada acción (registro, descarga, edición), para saber quién accedió a sus datos.
  - El estudiante se elige de una lista. Si la matrícula crece mucho, conviene cambiarla por un buscador.
- [x] (14-12-2026) **Citaciones (HU-04):** registro, seguimiento del estado, colilla firmada (al registrar o después), listado con filtros y tarjeta en el inicio con las citaciones de los próximos 7 días. Sin envío de avisos (D9). Pruebas en `tests/Feature/CitacionesTest.php`. Criterios del equipo:
  - El apoderado citado es el que el estudiante tiene al registrar, y se conserva aunque después cambie.
  - La asistencia (Asistió, No asistió / Justificada) se registra desde el día de la citación. Las citaciones vencidas sin resultado se muestran como "Falta registrar asistencia" en el listado y en el inicio.
  - Reprogramar exige una nueva fecha futura; la fecha anterior queda en la bitácora con la acción `citacion_estado_cambiado`. La edición corrige la fecha solo mientras la citación está programada, y no cambia el estudiante.
  - Las citaciones no son confidenciales por defecto; Dirección puede marcarlas.
- [x] (14-12-2026) **Reuniones comunales (HU-06):** registro del material (minuta, orientaciones o presentación convertida a PDF) con tipo de red y fecha; compromisos con fecha límite que se agregan, marcan como cumplidos o eliminan desde el detalle; pantalla "Compromisos pendientes" y tarjeta en el inicio con los vencidos y los que vencen en 7 días. Pruebas en `tests/Feature/ReunionesComunalesTest.php`. Criterios del equipo:
  - Registran y editan UTP y Dirección; consultan y descargan los cinco roles directivos (matriz de permisos).
  - Cada cambio en los compromisos queda en la bitácora como edición de la reunión.
  - La fecha límite no puede ser anterior a la reunión. Los compromisos de una reunión confidencial o eliminada no se muestran a quien no puede verla.
- [x] (14-12-2026) **Mantenedores de personas (D11):** listado con búsqueda por nombre o RUN, registro y edición de funcionarios, estudiantes y apoderados. Dirección y Administración gestionan; Secretaría consulta. Pruebas en `tests/Feature/PersonasTest.php`. Criterios del equipo:
  - Nadie vincula ni desvincula su propia cuenta de funcionario: ese vínculo es lo que impide aprobar los permisos propios.
  - El cambio de apoderado de un estudiante queda en la bitácora reservada a Dirección (BRIEF §5). El registro y la edición de fichas quedan en la bitácora general, con el número de la ficha y los campos cambiados, sin datos personales.
  - La cuenta de un apoderado no se vincula desde su ficha: se deja para HU-09 (D3 y D14).
  - Los días de permiso al año van de 0 a 30, en días o medios días, con 6 como valor inicial (D5).
  - El curso es texto libre, con sugerencias de Prekínder a 8° básico.
  - Las fichas no se eliminan, porque están asociadas a documentos y a la bitácora.
- [x] (15-12-2026) **Fichas activas e inactivas:** columna `activo` en funcionarios, estudiantes y apoderados, para que quien deja la escuela no aparezca en las listas de los formularios. Pruebas en `tests/Feature/FichasInactivasTest.php`. Criterios del equipo:
  - Dirección y Administración cambian el estado al editar la ficha; el cambio queda en la bitácora. Una ficha nueva siempre queda activa.
  - Una ficha inactiva conserva su historial y no se elige en citaciones, registros de Convivencia ni permisos nuevos. Al editar un registro anterior se mantiene la persona que ya tenía.
  - Un apoderado con estudiantes activos a su cargo no puede quedar inactivo, porque las citaciones se dirigen a él. Un estudiante activo requiere un apoderado activo.
  - El estado de la ficha no cambia la cuenta de usuario, que se desactiva por separado en Usuarios.
  - Los listados de Personas muestran las fichas activas, con un filtro para ver las inactivas o todas.
- [x] (14-12-2026) Validar el formato del RUN chileno (dígito verificador) en estudiantes, apoderados y funcionarios, con la regla `RunValido`. El RUN se normaliza antes de validar, para detectar duplicados escritos en otro formato.

**Criterio de término:** se cumplen todos los criterios de aceptación de HU-02 a HU-06 del BRIEF (HU-09 quedó fuera de alcance, R6).

### Fase 5 — Búsqueda y auditoría (semana 7) · HU-07, HU-08

- [x] (14-12-2026) Buscador general con filtros: tipo, rango de fechas, rol emisor, estado, remitente y estudiante.
- [x] (14-12-2026) Búsqueda de texto por título y asunto (cubre la búsqueda "por tema o referencia" que pidió la directora).
- [x] (14-12-2026) Los resultados respetan la matriz de permisos (nadie ve lo que no puede abrir).
- [x] (14-12-2026) Paginación de resultados.
- [x] (14-12-2026) Vista de bitácora para Administración y Dirección, con filtros por usuario, acción y fecha. Los registros de gestión de roles solo se muestran a Dirección.
- [x] (14-12-2026) Papelera: listar y restaurar documentos eliminados (Administración y Dirección). La directora pidió poder recuperar documentos eliminados por error. La restauración también queda registrada en la bitácora.
- Avance del 14-12-2026: `BuscadorController`, `BitacoraController`, `PapeleraController` y `PapeleraService`. Pruebas en `tests/Feature/BuscadorTest.php`, `BitacoraTest.php` y `PapeleraTest.php`. Criterios del equipo:
  - El buscador es para quien consulta al menos un módulo: docentes y apoderados no lo usan.
  - Cada palabra buscada debe aparecer en el título o en los datos del documento (asunto, emisor, destinatario, número, ámbito, motivo de la citación o red de la reunión), en cualquier orden y sin importar tildes ni mayúsculas.
  - "Remitente" abarca al emisor de un memo u oficio, al funcionario que solicita un permiso y al que cita.
  - Se busca con `LIKE` y no con el [índice de texto completo de MySQL](https://dev.mysql.com/doc/refman/8.4/en/fulltext-search.html): encuentra partes de palabras y números cortos. Con 10.000 documentos ficticios, la consulta más lenta tardó 0,12 segundos en el equipo de desarrollo.
  - De un documento confidencial, Administración no ve el título ni tampoco el detalle de la bitácora o el motivo de eliminación, porque podrían identificar a un estudiante.
  - Un permiso administrativo pendiente o aprobado no se restaura si sus fechas o sus días ya se ocuparon con otro. Uno rechazado se restaura siempre.
  - Al restaurar, el motivo de la eliminación pasa a la bitácora.

**Criterio de término:** un documento de prueba se encuentra en menos de 1 minuto (hoy toma 5–10) y cada acción realizada aparece en la bitácora. **Cumplido en lo técnico el 14-12-2026**; el tiempo de búsqueda de los usuarios se mide en la prueba de usabilidad (Fase 6).

### Fase 6 — Pruebas y validación (semana 8)

- [x] (16-12-2026) Pruebas unitarias de la lógica aislada: enums, reglas de archivo y RUN, modelos, Policies según la matriz, días hábiles y middleware. Son 112 casos, sin usar la base de datos. Se introdujeron 25 errores a propósito y todos fueron detectados. La lógica que depende de MySQL (folios, saldos, restauración, gestión de roles) se prueba en `tests/Feature`, según la [documentación de Laravel](https://laravel.com/docs/13.x/testing). No se midió el porcentaje de cobertura: requiere Xdebug o PCOV, que no están instalados.
- [x] (14-12-2026) Revisión final de las pruebas automáticas (PHPUnit). Las pruebas se escriben en cada fase junto con su funcionalidad (regla 12 de `CLAUDE.md`); aquí se verifica que exista al menos una por criterio de aceptación y que toda la suite pase.
- [x] (14-12-2026) Reutilizar como casos de prueba las reglas de negocio de `simulacion.html` (carpeta `Evidencias técnicas/`, fuera del repositorio). Los casos se reproducen sobre la aplicación en `tests/Feature/SimulacionReglasTest.php`.
- [x] (14-12-2026) Pruebas de seguridad:
  - Acceso por URL directa sin permiso.
  - Escalamiento de privilegios: un usuario que intenta asignarse roles o permisos que no le corresponden, aplicar un rol sin aprobación de Dirección, aprobar su propia solicitud o activar un usuario sin rol aprobado.
  - Último usuario de Dirección: no se le puede retirar el rol ni desactivar.
  - Apoderado: no puede ver datos de un estudiante que no es su pupilo, ni por el menú ni por URL.
  - Administración: no puede asignar un rol delicado sin aprobación, configurar roles, vincular su propia cuenta como apoderado ni ver los registros de gestión de roles.
  - Configuración de roles: un rol con un permiso sensible no se puede desmarcar como delicado.
  - Usuario desactivado: no inicia sesión.
  - Usuario sin roles: el formulario lo rechaza; si existiera por otra vía (por ejemplo, directo en la base de datos), no accede a ningún módulo.
  - Descarga de archivos ajenos.
  - Subida de archivos con extensión falsa.
  - Protección CSRF.
  - Inyección SQL y XSS en formularios.
- Avance del 15-12-2026: 347 pruebas aprobadas. `tests/Feature/SeguridadTest.php` agrega las pruebas transversales: recorre todas las rutas sin sesión y con usuarios sin permisos, reactiva la verificación CSRF (Laravel [la omite en las pruebas](https://laravel.com/docs/13.x/http-tests)) e intenta inyección SQL y XSS. Los demás puntos ya estaban cubiertos en las pruebas de cada módulo. `composer audit` y `pnpm audit` no informan vulnerabilidades.
- [x] (14-12-2026) Cabeceras contra la inserción de la plataforma en otra página (*clickjacking*): el middleware `ImpedirInsercionEnMarcos` agrega `X-Frame-Options: DENY` y `Content-Security-Policy: frame-ancestors 'none'` a todas las respuestas, incluidas las de error, según [OWASP](https://cheatsheetseries.owasp.org/cheatsheets/HTTP_Headers_Cheat_Sheet.html). Sin dependencias nuevas.
- [ ] Revisión de cumplimiento en protección de datos personales: Ley 19.628 y **Ley 21.719**. La Ley 21.719 entra en vigencia el **15 de octubre de 2027**, según la [Ley 21.855](https://actualidadjuridica.doe.cl/ley-21-855-posterga-vigencia-de-nueva-ley-de-datos-personales/) (publicada el 23-11-2026). Fecha confirmada el 14-12-2026 en el [texto oficial de LeyChile](https://www.leychile.cl/Consulta/obtxml?opt=7&idLey=21855). Revisión técnica realizada el 14-12-2026 en [PROTECCION_DATOS.md](PROTECCION_DATOS.md): 7 brechas (B1 a B7). B1 resuelta el 14-12-2026 con el middleware `RegistrarConsultaConfidencial`; B2 a B7 tienen una propuesta, **[A definir]**. Preparados el 14-12-2026 la página de protección de datos (B3, en borrador y oculta en producción hasta completar sus datos) y los [procedimientos](PROCEDIMIENTOS_DATOS.md) para solicitudes e incidentes (B4 y B5), **[A validar]**. Faltan la revisión jurídica y resolver las brechas.
- [ ] Prueba de usabilidad con la directora **y los futuros usuarios**, usando datos ficticios y las tareas definidas en DESIGN §8 (sin ayuda); registrar dónde dudan. Pauta, hoja de registro y datos ficticios preparados el 14-12-2026 en [PRUEBA_USABILIDAD.md](PRUEBA_USABILIDAD.md) (`PruebaUsabilidadSeeder`); faltan las sesiones. Ensayo del equipo el 15-12-2026: el buscador no encontraba una citación por su motivo ni una reunión por su red ("mesa comunal"). Corregido; además, los resultados muestran ambos datos bajo el título. También se agregó al inicio el botón "Registrar reunión comunal", que faltaba para UTP y Dirección.
- [ ] Corregir las observaciones.
- [ ] Actualizar los criterios de éxito (sección 13 del BRIEF).

**Criterio de término:** todas las pruebas automáticas pasan y la directora aprueba el recorrido de prueba.

### Fase 7 — Despliegue y entrega (semana 9)

- [ ] Definir el hosting con la directora o la Corporación Municipal (bajo costo, con HTTPS). Opciones, precios y preguntas preparados el 15-12-2026 en [ALOJAMIENTO.md](ALOJAMIENTO.md); falta decidir.
- [ ] Desplegar en producción: `.env` de producción, `APP_DEBUG=false` y almacenamiento privado.
- [ ] Respaldos automáticos de la base de datos y de los archivos, con una prueba de restauración. El programa `scripts/respaldar.sh` se escribió y se ensayó el 15-12-2026 en el equipo de desarrollo; falta programarlo y probarlo en el servidor.
- [ ] Crear los usuarios reales del equipo directivo (las contraseñas las definen ellos). No se crean cuentas para docentes ni apoderados (R1 y R6).
- [ ] Entregar:
  - Manual de usuario por rol: breve, con capturas paso a paso y en lenguaje claro. Versión preliminar del 15-12-2026 en [MANUAL_USUARIO.md](MANUAL_USUARIO.md); se actualiza después de la prueba de usabilidad.
  - [x] (15-12-2026) Manual técnico (instalación, respaldo y restauración): [MANUAL_TECNICO.md](MANUAL_TECNICO.md). Se ensayaron la instalación en modo producción y el respaldo con su restauración en el equipo de desarrollo; falta comprobarlo en el servidor definitivo (sección 9 del manual). Incluye el comando `usuarios:crear-direccion`, que crea la primera cuenta de una instalación nueva. La política de respaldo (diaria, 30 días, cifrada) queda **[A validar]**.
  - Capacitación práctica por rol: cada persona registra y busca sus propios documentos de ejemplo. Sesiones y ejercicios propuestos en [CAPACITACION.md](CAPACITACION.md), sin realizar.
  - Acompañamiento durante las primeras semanas de uso (canal de consultas y una visita de seguimiento) **[A definir con el equipo]**.
**Criterio de término:** el equipo directivo usa la plataforma con sus propias cuentas.

---

## 4. Estructura técnica propuesta

```
app/
  Models/            Rol, Permiso, User, Documento, Correspondencia, PermisoAdministrativo,
                     Funcionario, Estudiante, Apoderado, Citacion, AcuerdoApoderado,
                     ReunionComunal, Compromiso, Bitacora, SolicitudRol, SolicitudDocumento
  Policies/          Una Policy por módulo (reglas de la matriz de permisos)
  Http/Controllers/  Un controlador por módulo + DescargaController + BuscadorController
  Http/Requests/     Validaciones de formularios (archivo, folio, RUN, fechas)
  Services/          ArchivoService, BitacoraService, FolioService
database/
  migrations/  seeders/  factories/
resources/views/     Vistas Blade por módulo + layout base
routes/web.php       Rutas agrupadas por módulo, protegidas con el middleware nativo `can`
tests/Unit/          Pruebas de lógica aislada (permisos, reglas de negocio)
tests/Feature/       Pruebas por HU (rutas, permisos por rol, bitácora, archivos)
```

## 5. Decisiones técnicas a tomar en la Fase 0

| Decisión | Opciones | Recomendación |
|---|---|---|
| Entorno local | (a) Laravel Herd gratuito + MySQL Community Server + Git; (b) `php.new` (Herd Lite) + MySQL Community Server + Node.js LTS + Git; (c) XAMPP; (d) Laragon | Opciones válidas: **(a)** y **(b)**, ambas de la [documentación oficial de Laravel 13](https://laravel.com/docs/installation) y gratuitas. Herd gratuito incluye PHP, Composer, Laravel y Node, pero **no MySQL** (solo en Herd Pro, de pago), así que MySQL se instala aparte. **Descartadas:** XAMPP (trae MariaDB, no MySQL) y Laragon 7 o superior (ya no es completamente gratuito, [laragon.org/docs/faq](https://laragon.org/docs/faq)). Revisado el 18-11-2026. ~~Decidido (18-11-2026): opción (a)~~. **Cambio de decisión (20-11-2026): instalación manual** de PHP 8.5.12 (zip oficial de php.net) y Composer 2.11.2 (`composer.phar` oficial), sin Herd: no requiere permisos de administrador, no instala servicios ni modifica archivos del sistema, y se desinstala borrando una carpeta. Se completa con MySQL Community Server 8.4 LTS, Node.js LTS, pnpm y Git, cada uno con su aprobación. **MySQL (21-11-2026): ZIP manual** de 8.4.13 en lugar del MSI, por el mismo criterio (sin administrador ni servicio de Windows); a cambio, el servidor no arranca con Windows y se inicia con `mysqld --console`. No se usó PHP 8.6.0 (publicado el 19-11-2026) por estar fuera de la política de soporte de Laravel 13 |
| Tabla de usuarios | `users` (Laravel) / `usuarios` (MER) | **Decidido (21-11-2026): `users`** con la columna `activo` agregada y los roles en la tabla `rol_user`. Mantiene la compatibilidad con la autenticación nativa de Laravel (proveedor, restablecimiento de contraseñas y sesiones), según la [documentación de autenticación](https://laravel.com/docs/13.x/authentication). BRIEF actualizado; MER actualizado el 22-11-2026 en `mer-v2.html` (el `mer.html` del Avance 1 se conserva como evidencia entregada) |
| Iconos | SVG de Heroicons copiados como componentes Blade propios / paquete `blade-ui-kit/blade-heroicons` 2.7.0 / sin iconos | **Decidido (22-11-2026): SVG propios.** Se copian desde [heroicons.com](https://heroicons.com) (Heroicons v2.2.0, licencia MIT, [repositorio](https://github.com/tailwindlabs/heroicons)) solo los iconos que se usen, dentro de un componente Blade propio, a medida que se necesiten, conservando el aviso de licencia MIT. No agrega dependencias. Se descartó `blade-heroicons` (declara Laravel 13, pero suma 2 paquetes de Composer y una caché de iconos) |
| Autenticación | Kit de inicio oficial de Laravel / Laravel Fortify / inicio de sesión propio | **Decidido (22-11-2026): inicio de sesión propio** con `Auth::attempt` y vistas Blade, según [Laravel 13: Authentication](https://laravel.com/docs/13.x/authentication) (sección "Manually Authenticating Users"): regenerar la sesión al iniciar, invalidarla y regenerar el token CSRF al cerrar, middleware `auth`/`guest`, límite de 5 intentos por minuto con `RateLimiter` y rechazo de usuarios con `activo = false`. Sin autorregistro: las cuentas las crea Administración (HU-01). El restablecimiento de contraseña lo hace Administración mientras no haya correo configurado. Descartados: los [kits de inicio de Laravel 13](https://laravel.com/docs/13.x/starter-kits) (solo React, Vue, Svelte y Livewire con Flux UI, para proyectos nuevos y con registro público) y [Fortify](https://laravel.com/docs/13.x/fortify) (agrega una dependencia y funciones que no se usan; queda como opción si se necesita 2FA o restablecimiento por correo) |
| Largo mínimo de la contraseña | 12 / 15 caracteres | **Decidido (14-12-2026): 12**, con letras y números (`Password::defaults` en `AppServiceProvider`). [OWASP](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html) recomienda 15 cuando no hay verificación en dos pasos; se acepta la diferencia para evitar olvidos en usuarios sin experiencia digital, con el ingreso limitado a 5 intentos por minuto. Conviene revisarlo antes de usar datos reales |
| Frontend | Blade + Tailwind (Vite) / Blade + Bootstrap | **Decidido (21-11-2026): Blade + Tailwind CSS 4.** Viene configurado en el proyecto creado con Laravel 13 (`tailwindcss` y `@tailwindcss/vite` ^4.0.0 en `package.json`, plugin en `vite.config.js` e `@import 'tailwindcss'` en `resources/css/app.css`), por lo que no agrega dependencias nuevas. Se descartó Bootstrap. Falta instalar Node.js LTS y pnpm y ejecutar `pnpm install`, cada paso con su aprobación |
| Gestor de paquetes de JavaScript | npm (incluido con Node) / pnpm | **Decidido (18-11-2026): pnpm.** Se usa en lugar de npm para instalar las dependencias del frontend y ejecutar Vite (`pnpm install`, `pnpm run dev`, `pnpm run build`). Su instalación se rige por las reglas 2 y 3 de `CLAUDE.md`: antes de instalarlo se lee la [documentación oficial de pnpm](https://pnpm.io/installation) y se confirma el método compatible con la versión de Node.js LTS que se instale. Se versiona `pnpm-lock.yaml` y no se versiona `package-lock.json` |
| Roles | Tabla propia + Policies / paquete externo | **Decidido (21-11-2026): RBAC nativo** con tablas `roles`, `permisos`, `permiso_rol` y `rol_user` (varios roles por usuario), más Policies que revisan condiciones del documento. El código verifica permisos, no roles, y se niega por defecto ([OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html), [Laravel 13: Authorization](https://laravel.com/docs/13.x/authorization)). Se descartó `spatie/laravel-permission` 8.5.0 (compatible con Laravel 13, licencia MIT) porque agrega una dependencia y funciones que no se necesitan; queda como opción si la plataforma llega a atender varias escuelas |
| Pruebas | PHPUnit / Pest | **PHPUnit** (incluido en el proyecto). **Decidido (21-11-2026):** las pruebas usan una base MySQL separada, `gestor_documental_test`, para comportarse igual que la producción. Base creada el 21-11-2026 y configurada en `phpunit.xml` el 22-11-2026 (en reemplazo de SQLite en memoria) |
| Zona horaria de almacenamiento | `America/Santiago` / UTC con conversión al mostrar | **Decidido (22-11-2026): `America/Santiago`** en `config/app.php`. Una sola escuela en Chile: se guarda y muestra en hora local sin conversiones. Riesgo aceptado: en el cambio de hora de abril una hora se repite, lo que solo afecta el orden de la bitácora en esa hora |
| Traducción al español | Archivos propios / paquete Laravel-Lang | **Decidido (22-11-2026): archivos propios** publicados con `php artisan lang:publish` y traducidos en `lang/es/` ([Laravel 13: Localization](https://laravel.com/docs/13.x/localization)). Sin dependencias y con control del tono formal |
| Rol emisor de un documento | Guardar el rol con que se registró / derivarlo del usuario | **Decidido (21-11-2026): guardarlo** en `documentos` (columna `rol_id`, junto a `user_id` de quien lo registró). Se asigna solo si el usuario tiene un único rol habilitado para ese tipo; si tiene varios, elige en el formulario. El Form Request valida que el rol elegido pertenezca al usuario y pueda cargar ese tipo |
| Actualización de dependencias de PHP | Actualizar / posponer | **Decidido (14-12-2026): actualizar** con `composer update`. `composer audit` informaba 26 avisos de seguridad en 7 paquetes; después de actualizar no queda ninguno. Laravel 13.43.0 → 13.46.0 y Symfony 8.1 → 8.2, sin cambios de versión mayor. El 16-12-2026 se actualizaron 11 paquetes de Symfony, 8.2.1 → 8.2.2, por 27 avisos publicados ese día (entre ellos [CVE-2026-149603](https://symfony.com/cve-2026-149603), sobre la carga de archivos); después no queda ninguno y las 454 pruebas se aprueban. Se repite `composer audit` antes del despliegue (Fase 7) |

## 6. Pendientes de validación y qué bloquean

> **Resueltos por decisión del equipo el 14-12-2026** (BRIEF §15), salvo hosting, equipos y volumen mensual, que siguen abiertos. La tabla se conserva como registro.

Ninguno impide empezar: las Fases 0, 2 y 3 se pueden hacer sin respuestas de la directora.

| Pendiente (BRIEF §15) | Bloquea | Plazo para tener la respuesta |
|---|---|---|
| Perfiles vs. cargos reales (Inspectoría General, Coordinación Académica) | Nombres de roles y matriz de permisos | Antes de terminar la semana 2 (mientras tanto, roles editables en tabla) |
| Quién da el V°B°, flujo completo o solo registro, visibilidad del solicitante | Diseño de HU-03 | Antes de la semana 4 |
| Reserva de números de oficio | Foliación de HU-02 | Antes de la semana 4 |
| Alcance de Convivencia (expedientes, protocolos) | HU-05 y posibles HU nuevas | Antes de la semana 5 |
| Quién puede eliminar documentos | Policy de eliminación | Antes de la semana 3 |
| ¿Quién, además de Administración, puede solicitar asignaciones de rol (por ejemplo, Recursos Humanos)? | Permiso `roles.solicitar` (HU-01) | Antes de terminar la semana 2 (mientras tanto, solo Administración) |
| ¿Vincular una cuenta con un apoderado requiere aprobación de Dirección? | Gestión de apoderados (HU-09) | Antes de la semana 6 (mientras tanto, sin aprobación y con registro reservado) |
| Citaciones: solo almacenar o emitir y hacer seguimiento | Alcance de HU-04 | Antes de la semana 5 |
| ¿Se aceptan `.ppt`/`.pptx`? | Regla de archivos en HU-06 | Antes de la semana 6 |
| ¿Quién mantiene funcionarios, estudiantes y apoderados? | Mantenedores y permisos (HU-03 a HU-05) | Antes de la semana 4 |
| ¿UTP ve acuerdos pedagógicos? | Policy de HU-05 | Antes de la semana 5 |
| Docentes y apoderados: permisos del docente, qué ve el apoderado, solicitudes de documentos, mensualidades, duplicación con Lirmi Familia y entrega de cuentas (BRIEF §15, pregunta 6) | Rol Docente y HU-09 | Antes de la semana 6 (el rol Docente existe sin permisos mientras tanto) |
| Días de permiso por funcionario | Resumen de HU-03 | Antes de la semana 4 |
| ¿Incluir paso de lista? | Alcance (hoy fuera) | Antes de la semana 3 |
| Tratamiento de "tú" o "usted" en la interfaz (DESIGN §7) | Textos de la plantilla base | Antes de la semana 3 |
| Escáner disponible, fotos de celular y archivo histórico (BRIEF §15, pregunta 19) | Formatos aceptados y capacitación | Antes de la semana 4 |
| Hosting y equipos | Fase 7 | Antes de la semana 7 |
| Línea base: volumen mensual (el tiempo de búsqueda ya se tiene) | Metas de los criterios de éxito | Antes de la semana 8 |

## 7. Riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Entorno no instalado en los equipos | Retrasa el inicio | **Resuelto (22-11-2026):** entorno instalado y verificado; pasos en el `README.md` |
| Desarrollo a cargo de una sola persona (desde el 22-11-2026) | Menos capacidad para cumplir el cronograma | Priorizar las HU de prioridad alta (HU-01, HU-02, HU-03, HU-05 y HU-07) y dejar para el final las de prioridad media o por determinar |
| Herramientas que pasan a ser de pago (ej.: Laragon 7 o superior) | Costos no previstos o incumplimiento de licencias | Revisar la licencia en la documentación oficial antes de instalar (CLAUDE.md, reglas 2 y 3); usar solo software libre y gratuito |
| La directora respondió en parte: cinco temas admiten más de una lectura (A1 a A5) | Posibles cambios en permisos administrativos, folios y acceso a Convivencia | Decisiones investigadas y registradas como propias del equipo (BRIEF §15); roles y días de permiso configurables. El uso con datos reales requiere autorización |
| Traspaso de la escuela al SLEP Melipilla | Cambio de sostenedor y de hosting | Nombre del sostenedor configurable (D18); no depender de un servidor de la Corporación |
| Sin hosting definido | No se puede entregar en producción | Plantear opciones de bajo costo desde la semana 3; respaldo: demo local |
| Datos sensibles de menores | Riesgo legal y ético | Solo datos ficticios en desarrollo; archivos privados; pruebas de acceso |
| Apoderados (usuarios externos) acceden a datos de menores | Exposición de datos de otros estudiantes; mayor exigencia de la Ley 21.719 | Policy que verifica el vínculo apoderado ↔ estudiante; pruebas de acceso por URL; registro de cada consulta en la bitácora; revisión legal en la Fase 6 |
| El cambio de alcance (docentes y apoderados) no alcanza en 9 semanas | Retrasa los módulos de prioridad alta | HU-09 va al final de la Fase 4 y puede pasar a una segunda versión; el RBAC de la Fase 2 ya deja preparados los roles y el vínculo |
| Crecimiento del alcance (paso de lista, etc.) | Atraso de módulos | Todo lo nuevo entra como "fuera de alcance" salvo acuerdo explícito |
| Equipo pequeño y plazos académicos | Módulos incompletos | Orden por prioridad: núcleo, HU-01/02/03 y Convivencia (HU-05) primero; HU-06 es lo primero que se recorta |
| Los perfiles de la ficha no coinciden con los cargos reales | Rehacer permisos | Roles en tabla editable y permisos centralizados en Policies; cerrar la correspondencia en la semana 1 (plazo máximo: semana 2) |
| Usuarios sin experiencia digital (todo era en papel) | No adoptan la plataforma y vuelven a las carpetas | Diseño simple (DESIGN.md), bocetos y pruebas con los usuarios reales, capacitación práctica y acompañamiento inicial |

## 8. Forma de trabajo

- **Git:** rama `main` estable; una rama por módulo (`hu-02-correspondencia`, etc.); se integra con pull request revisado por otro integrante.
- **Reunión de equipo semanal:** avance, bloqueos y tareas de la semana siguiente.
- **Reunión con la directora:** miércoles 17:00–19:00, con una agenda corta enviada antes.
- **Definición de terminado (para cada módulo):**
  1. Cumple los criterios de aceptación de su HU.
  2. Respeta la matriz de permisos.
  3. Registra en bitácora.
  4. Tiene pruebas automáticas que pasan.
  5. Fue revisado por otro integrante.
