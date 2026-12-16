# BRIEF — Gestor Documental Chorombo Bajo

> Documento base para el desarrollo. Resume qué se construye, para quién, con qué reglas y con qué tecnología.
> Fuentes: Ficha VcM Actor Externo, Ficha A.I. Requerimientos (HU-01 a HU-08), Informe de Avance (19-10-2026), Informe formal del taller — Avance 1 (versión final, 08-11-2026, **incluye la entrevista con la directora**) y evidencias técnicas (MER, diagrama de flujo y simulación).
> Cuando la entrevista contradice o precisa a las fichas, prevalece la entrevista.
> Los puntos que estaban pendientes con la directora se resolvieron por decisión del equipo el 14-12-2026 (sección 15, D1 a D18). La directora respondió después un cuestionario: sus respuestas (R1 a R7, revisadas el 16-12-2026) prevalecen, y cinco temas siguen por aclarar (A1 a A5).

---

## 1. Resumen del proyecto

| Campo | Detalle |
|---|---|
| Nombre | Gestor Documental Chorombo Bajo |
| Cliente | Escuela Básica G733 Chorombo Bajo (María Pinto, Región Metropolitana) |
| Contraparte | Directora del establecimiento |
| Tipo de solución | Plataforma web de gestión documental con acceso por roles (RBAC) |
| Usuarios | Equipo directivo: 5 perfiles; en la primera implementación, unas 6 personas (5 del equipo de gestión + 1 de Secretaría) |
| Contexto académico | Clínicas Tecnológicas / Taller de Integración — Técnico Analista Programador, IP San Sebastián |
| Docente | Stephania Videla Mendoza (en el Informe de Avance aparece "Sthephania": confirmar ortografía) |
| Equipo | Matías Martínez (Líder), Ignacio Billeke (Desarrollador), Natalia Jaime (Analista) |
| Reuniones con contraparte | Miércoles, 17:00 – 19:00 |

## 2. Contexto

La escuela es un establecimiento público pequeño (208 estudiantes según la ficha VcM; la directora mencionó 209 en la entrevista, sin confirmar; prekínder a 8° básico), administrado por la Corporación Municipal de María Pinto. El equipo directivo gestiona documentación interna y externa (DAEM/SLEP, redes comunales, Mesa Comunal de Convivencia, Superintendencia de Educación).

Situación actual (confirmada en la entrevista):
- Gran parte de la documentación administrativa es **física**, en carpetas y archivadores; los antecedentes de años anteriores se guardan en archivos separados.
- Como todo se ha llevado en papel, los usuarios **no tienen experiencia con programas de gestión documental** (antecedente aportado por el equipo del proyecto). La plataforma debe ser muy amigable y fácil de entender (ver [DESIGN.md](DESIGN.md), "Punto de partida").
- La escuela usa **Lirmi Familia** para matrícula, calificaciones y accidentes escolares, pero no tiene un sistema integral de gestión documental. La plataforma es "una idea nueva".
- La documentación se reparte entre Dirección, Inspectoría General, Coordinación Académica, Secretaría y Convivencia Escolar.
- Procesos manuales (ej.: paso de lista).
- No hay sistemas ni servidores a los que dar acceso, no hay protocolos de seguridad de la información y no hay credenciales de administración para entregar al proyecto. Equipos computacionales y conectividad disponibles: sin confirmar.
- Restricción presupuestaria: no hay presupuesto para adquirir software, por lo que la solución debe ser de **bajo costo y sin licencias pagadas**.

## 3. Problema

El equipo directivo no tiene un lugar común para almacenar y consultar su documentación oficial.

Confirmado en la entrevista:
- Ha habido **extravío y duplicación** de documentos.
- Buscar un documento importante toma hoy entre **5 y 10 minutos** (estimación de la directora; es la línea base).
- La necesidad **prioritaria** es sistematizar la documentación de **Convivencia Escolar**: expedientes, entrevistas y protocolos, algunos de los cuales pueden requerir intervención de organismos externos.
- Pendiente: el volumen documental mensual (sin confirmar).

Problemas detectados:

1. **Información dispersa**: cuesta encontrar un documento cuando se necesita.
2. **Sin trazabilidad**: no se sabe quién creó, modificó o eliminó un documento.
3. **Riesgo de confidencialidad**: acuerdos y casos de convivencia con datos sensibles de estudiantes y apoderados sin control de acceso.
4. **Permisos administrativos sin control**: no hay estado de cada solicitud ni días acumulados por funcionario.
5. **Correspondencia sin control de folio**: posibles folios duplicados o perdidos en memos y oficios.
6. **Seguimiento débil de citaciones**: no se registra si el apoderado asistió, faltó o fue reprogramado.

## 4. Objetivo

Desarrollar una plataforma web que centralice la documentación del equipo directivo, permitiendo **cargar, clasificar, buscar y auditar** documentos según el rol de cada integrante, protegiendo la información sensible y sin costos de licencias. Docentes y apoderados no tienen acceso (R1 y R6).

## 5. Usuarios y roles (RBAC)

| Rol | Responsabilidad | Permisos principales |
|---|---|---|
| **Dirección** | Supervisión transversal y aprobación institucional (directora y subdirector) | Carga, lectura, descarga, aprobación y supervisión de **todos** los módulos. Aprueba/rechaza permisos administrativos. **Administra las cuentas** (R2), **crea y configura roles**, asigna y retira cualquier rol, y aprueba o rechaza las solicitudes de roles delicados. |
| **Administración** | Gestión operativa y técnica de la plataforma | Configuración, respaldos, papelera/auditoría y fichas de personas. Gestiona permisos administrativos. No administra cuentas ni roles (R2). |
| **Secretaría** | Correspondencia oficial y citaciones | Carga, edición y foliación de memos, oficios y citaciones. |
| **Jefatura de UTP** | Gestión técnico-pedagógica | Documentos pedagógicos, reuniones comunales técnicas, memos/oficios generales. |
| **Convivencia Escolar** | Casos de convivencia y apoderados | Carga y lectura de acuerdos con apoderados, citaciones y casos de convivencia (confidencial). |
| **Docente** (rol no delicado) | Profesores que no integran el equipo directivo | Sin acceso: el rol existe sin permisos (R1). |
| **Apoderado** (rol no delicado) | Padres, madres o tutores | Sin pantallas: el portal de apoderados no es necesario (R6). |

Cambio de alcance (21-11-2026): docentes y apoderados pasan a ser usuarios de la plataforma (antes estaban fuera). **Revertido el 16-12-2026** por las respuestas de la directora (R1 y R6). Los estudiantes siguen fuera del alcance como usuarios.

**Modelo de control de acceso (decidido el 21-11-2026):**

> Desde el 16-12-2026, Administración no tiene al instalar los permisos de cuentas y roles que se describen a continuación (R2). Las reglas siguen vigentes para cualquier rol al que Dirección se los otorgue.

- **Un usuario puede tener uno o más roles**, porque en una escuela pequeña es probable que una misma persona cumpla varias funciones (por ejemplo, UTP y Convivencia). Sus permisos son la **suma** de los permisos de todos sus roles.
- Los roles agrupan **permisos con nombre** (por ejemplo, `correspondencia.crear`, `acuerdos.ver`, `permisos.aprobar`). El código verifica siempre el permiso y nunca el nombre del rol, de modo que crear o renombrar roles (por ejemplo, Inspectoría General) no requiere cambiar el código.
- Además del rol, las Policies revisan condiciones del documento: confidencialidad, autor y eliminación.
- Se niega todo acceso que no esté autorizado de forma explícita; ningún rol tiene acceso total por excepción.
- Se implementa con funciones nativas de Laravel (Gates, Policies, Eloquent), sin paquetes externos.
- **Roles configurables (decidido el 21-11-2026):** los roles base (los de la tabla anterior) se cargan al instalar la plataforma. Solo Dirección (permiso `roles.configurar`) puede crear roles, modificarlos, elegir sus permisos y marcarlos como **delicados**.
- **Roles delicados, clasificación híbrida:** algunos permisos están marcados como **sensibles** (por ejemplo, ver documentos confidenciales, configurar o asignar roles, ver la bitácora o aprobar permisos administrativos). Un rol con al menos un permiso sensible es delicado siempre, sin que nadie pueda desmarcarlo. Además, Dirección puede marcar como delicado cualquier otro rol. Con los roles base, son delicados Dirección, Administración y Convivencia Escolar.
- **Asignación de roles (decidido el 21-11-2026):**
  - El subdirector recibe el rol **Dirección**, con los mismos permisos que la directora (incluido el acceso a documentos confidenciales). Quien tiene el rol Dirección puede asignar y configurar roles sin aprobación.
  - Permisos de asignación: `roles.asignar` (cualquier rol, sin aprobación; solo Dirección), `roles.asignar_no_delicados` (Administración) y `roles.solicitar` (Administración). Los tres son permisos sensibles.
  - **Roles no delicados** (por ejemplo, Docente y Apoderado): Administración los asigna y retira directamente, sin aprobación.
  - **Roles delicados:** Administración (permiso `roles.solicitar`, D2) solo puede **solicitarlos**. El cambio se aplica cuando Dirección lo aprueba.
  - Todo cambio en los **propios roles** de quien no es Dirección requiere la aprobación de Dirección, aunque el rol no sea delicado. Nadie aprueba su propia solicitud.
  - Un usuario nuevo con un rol delicado queda **inactivo** hasta que Dirección lo apruebe, y no puede activarse antes. Con un rol no delicado queda activo de inmediato.
  - No se puede retirar el rol Dirección ni desactivar al último usuario activo con ese rol, para que la plataforma nunca quede sin nadie que apruebe.
  - **Registro reservado:** cada creación o modificación de rol, solicitud, aprobación, rechazo, asignación y retiro queda en la bitácora con quién lo hizo y cuándo. Estos registros **solo los ve Dirección**; Administración no los ve, aunque tenga acceso al resto de la bitácora.
  - La aprobación debe ser rápida y simple para Dirección (aviso de pendientes y botones Aprobar/Rechazar), sin perder seguridad. Su diseño detallado se define más adelante (DESIGN §5).
- **Acceso de apoderados:** además del rol, las Policies verifican el vínculo entre el apoderado y el estudiante. Un apoderado ve **únicamente** a los estudiantes registrados como sus pupilos. Cada estudiante tiene un apoderado, y un apoderado puede tener varios pupilos, a quienes ve en la misma cuenta.
- **Vínculo entre cuenta y apoderado:** el rol Apoderado es no delicado, pero vincular una cuenta con un apoderado da acceso a datos de menores. Por eso cada vínculo, y cada cambio de apoderado de un estudiante, queda en la bitácora reservada a Dirección, y nadie puede vincular su propia cuenta como apoderado. Tampoco se puede vincular ni desvincular la propia cuenta en una ficha de funcionario, porque ese vínculo impide aprobar los permisos propios. Estos vínculos requieren la aprobación de Dirección (D3).

Nota: los "documentos pedagógicos" de UTP y los "casos de convivencia" vienen de la ficha, pero no están entre los 6 tipos de documento del alcance. Los casos de convivencia se incluyen como tipos de HU-05 (D7); los documentos pedagógicos quedan fuera de esta versión.

> **Importante: los perfiles no coinciden con los cargos reales (resuelto en D1).** En la entrevista aparecieron **Inspectoría General** y **Coordinación Académica**, que no existen en la ficha. Según la directora, Dirección, Inspectoría General y Coordinación Académica tienen acceso amplio a la documentación. Por eso los roles se guardarán en una tabla editable y no en el código.

### Matriz preliminar de carga y consulta

Es una propuesta del equipo (Avance 1, probada en la simulación), no una definición de la escuela. El detalle vigente por permiso está en [MATRIZ_PERMISOS.md](MATRIZ_PERMISOS.md).

| Rol | Puede cargar | Puede consultar |
|---|---|---|
| Dirección | Todos los tipos | Todos los tipos, incluidos los confidenciales |
| Administración | Permisos administrativos (además, fichas de personas, configuración y respaldos) | Permisos, reuniones comunales y papelera |
| Secretaría | Memos, oficios, citaciones y permisos | Memos, oficios, citaciones y reuniones comunales |
| Jefatura de UTP | Reuniones comunales y permisos | Memos, oficios y reuniones comunales |
| Convivencia Escolar | Citaciones, acuerdos y permisos | Citaciones, acuerdos (confidenciales) y reuniones comunales |
| Docente | — | — (R1) |
| Apoderado | — | — (R6) |

Reglas de esta matriz (decididas el 14-12-2026):
- Dirección otorga el V°B° de los permisos; Administración los registra y controla.
- Cualquier integrante puede solicitar un permiso y ver el estado de sus propias solicitudes (D4).
- Un documento lo pueden eliminar Dirección y, en los módulos que consulta, Administración (R4).
- UTP **no** ve acuerdos en esta versión.

## 6. Alcance

### Incluye (primera versión)
- Autenticación y control de acceso por roles configurables (5 roles del equipo directivo; Docente y Apoderado existen sin acceso a módulos).
- Carga, registro, clasificación, consulta y descarga de **6 tipos de documento**:
  memos, oficios, citaciones, acuerdos con apoderados, documentos de reuniones comunales y permisos administrativos.
- Buscador con filtros.
- Bitácora de auditoría y papelera de documentos eliminados.

### No incluye (por ahora)
- Acceso para estudiantes.
- Portal de apoderados (HU-09): la directora indicó que no es necesario (R6).
- Acceso para docentes (R1).
- Pagos o mensualidades (D15).
- Firma electrónica avanzada.
- Integración con sistemas del Mineduc u otras plataformas.
- Registro de asistencia / paso de lista (D15).
- Digitalización del archivo histórico en papel (escanear y cargar los documentos de años anteriores). La plataforma permitirá hacerlo, pero el escaneo masivo no es parte del proyecto (D15).

## 7. Módulos e historias de usuario

La prioridad viene de la matriz de necesidades del Avance 1, actualizada después de la entrevista. Es provisional.

| # | Módulo | Qué resuelve | HU | Prioridad |
|---|---|---|---|---|
| 1 | Usuarios y roles | Cada integrante accede solo a lo que corresponde a su función | HU-01 | Alta |
| 2 | Correspondencia oficial | Memos y oficios con folio correlativo anual y alerta de folio duplicado | HU-02 | Alta |
| 3 | Permisos administrativos | Solicitudes con estado y días usados/disponibles por funcionario | HU-03 | Alta |
| 4 | Citaciones a apoderados | Registro con motivo, estudiante y estado de asistencia | HU-04 | Por determinar |
| 5 | Acuerdos con apoderados / Convivencia | Actas confidenciales (Convivencia y Dirección) | HU-05 | **Alta (prioridad de la directora)** |
| 6 | Reuniones comunales | Minutas y orientaciones por tipo de red, con compromisos y plazos | HU-06 | Por determinar (la directora prioriza los procesos internos) |
| 7 | Búsqueda y auditoría | Filtros multinivel y bitácora de quién hizo qué y cuándo | HU-07, HU-08 | Búsqueda: Alta · Bitácora: por determinar |
| 8 | Portal de apoderados | Cada apoderado consulta la información de sus propios pupilos y solicita documentos | HU-09 | Fuera de alcance (R6) |

### Detalle de criterios por HU

**HU-01 — Perfiles y permisos**
- Crear usuarios y asignarles uno o más roles (los 7 roles base o los que cree Dirección).
- Un usuario con varios roles accede a la suma de los módulos y acciones de sus roles.
- Un usuario desactivado no puede iniciar sesión.
- Todo usuario debe tener al menos un rol: el formulario de alta y edición no se guarda sin un rol seleccionado (decidido el 21-11-2026).
- Dirección crea y configura roles, y asigna o retira cualquier rol directamente. Desde el 16-12-2026, Administración no asigna ni solicita roles (R2).
- Los registros de gestión de roles solo los ve Dirección.
- Permisos según la tabla de la sección 5.

**HU-02 — Memos y oficios**
- Campos: folio/N° correlativo, clase (Memo/Oficio), fecha, emisor, destinatario, materia/asunto + archivo adjunto.
- El documento queda almacenado, indexado y visible para los roles con lectura.
- **Alerta si se repite el folio en el mismo año escolar**. Según el MER, la unicidad es por clase + folio + año escolar (un memo y un oficio pueden tener el mismo número).
- **Correspondencia recibida (decidido el 14-12-2026):** se registra en el mismo módulo con el número que puso quien la envió, sin usar los folios de la escuela.
- Entrevista: se confirmó la **foliación automática y correlativa anual** de los oficios, con tratamiento de **números reservados** (por ejemplo, para documentación confidencial). La reserva funciona según D6.

**HU-03 — Permisos administrativos**
- Campos: funcionario, fecha inicio, fecha término, días o medias jornadas, respaldo firmado.
- Estados: `Pendiente de V°B°` → `Aprobado` | `Rechazado`.
- Alerta visual / notificación interna a Dirección y Administración por solicitudes pendientes.
- Resumen acumulado de días tomados por funcionario en el año.
- Entrevista: se confirmó la necesidad de ver los **días disponibles** por funcionario, lo que requiere conocer los días que corresponden a cada uno al año. Se solicitan y aprueban en la plataforma (D4), con 6 días hábiles por año calendario, editables por funcionario (D5).

**HU-04 — Citaciones**
- Campos: RUN/nombre del estudiante, apoderado, funcionario que cita, fecha/hora, motivo (`Conductual`, `Pedagógico`, `Administrativo`).
- Adjuntar citación firmada o colilla de recepción.
- Estados: `Programada`, `Asistió`, `No asistió / Justificada`, `Reprogramada`.
- Se registran y se les hace seguimiento de estado, sin envío de avisos (D9).

**HU-05 — Acuerdos con apoderados**
- Siempre categorizados como **Confidencial**.
- Lectura restringida a Convivencia Escolar y Dirección (UTP no los ve, D8).
- Búsqueda rápida por nombre o RUN del estudiante.
- Entrevista: Convivencia maneja también **expedientes, entrevistas y protocolos**, y su sistematización es la prioridad de la directora. HU-05 los cubre con un campo de tipo: acuerdo, entrevista, expediente, activación de protocolo o derivación a organismo externo (D7 y R3).

**HU-06 — Reuniones comunales**
- Material: minutas, orientaciones técnicas y presentaciones de reuniones comunales o de microcentro.
- Tipo de red: `Red de UTP`, `Reunión de Directores`, `Mesa Comunal de Convivencia`, `DAEM/SLEP General`.
- Registro de compromisos con fecha límite y estado.
- Todos los roles directivos pueden consultar y descargar.

**HU-07 — Buscador**
- Filtros: tipo de documento, rango de fechas, rol emisor, estado.
- Búsqueda de texto por título o palabras clave del asunto.
- La historia también pide buscar por remitente y por estudiante (nombre o RUN).
- Entrevista: se confirmó la búsqueda por **fecha, tema o referencia**.
- Los resultados respetan la matriz de roles: nadie ve en el buscador documentos que no puede abrir.
- Filtro "rol emisor" (decidido el 21-11-2026): cada documento guarda el rol con que se emitió. Si quien lo registra tiene un solo rol habilitado para cargar ese tipo, se asigna automáticamente; si tiene varios, el formulario le pide elegir con cuál lo emite. El rol emisor no cambia aunque la persona deje ese rol después.

**HU-08 — Bitácora**
- Registro automático de: usuario, acción (subir, editar, descargar, eliminar), documento y fecha/hora. El diagrama de flujo agrega también los accesos denegados. De los documentos confidenciales se registra además cada consulta en pantalla (14-12-2026).
- Pueden ver la bitácora: Administración y Dirección. Para Administración, los documentos confidenciales aparecen sin título, detalle ni motivo de eliminación (D10, ver DESIGN §5.6). Los registros de gestión de roles solo los ve Dirección (§5).
- Eliminación con confirmación; los documentos van a una **papelera** (borrado lógico) accesible para Administración y, por su supervisión transversal, para Dirección.
- Entrevista: se identificó la necesidad de **recuperar documentos eliminados por error**, así que la papelera debe permitir restaurarlos. La restauración también queda en la bitácora (propuesta del equipo).

**HU-09 — Portal de apoderados** (agregada el 21-11-2026; **fuera de alcance** desde el 16-12-2026, R6; se conserva como registro)
- Los puntos siguientes quedan como referencia para esa versión y deben validarse antes de construirla.
- **Posible duplicación con Lirmi Familia:** la escuela ya usa Lirmi Familia (matrícula, calificaciones y accidentes escolares; ver DESIGN §1), que tiene un portal para apoderados. Hay que confirmar con la directora qué cubre ya Lirmi y qué aportaría este portal, para no duplicar funciones ni datos.
- El apoderado inicia sesión y ve solo a sus pupilos. Si tiene varios, elige a cuál consultar.
- Por cada pupilo puede ver:
  - **Datos del estudiante:** nombre, curso y datos de contacto registrados.
  - **Citaciones:** fecha, motivo y estado.
  - **Acuerdos firmados:** solo los acuerdos de su pupilo. Hoy son confidenciales (Dirección y Convivencia), así que esta excepción debe confirmarse con Convivencia Escolar.
- **Solicitar un documento adicional** (por ejemplo, un certificado): la solicitud queda con estado `Pendiente`, `En proceso`, `Entregada` o `Rechazada`, y el apoderado ve en qué estado va. Qué documentos se pueden solicitar y quién los atiende está por definir.
- **Mensualidades y pagos (fuera de alcance, D15):** la escuela es municipal y en Chile la educación municipal es gratuita, por lo que normalmente no cobra mensualidades. Hay que confirmar con la directora a qué se refiere (por ejemplo, cuotas voluntarias del Centro de Padres). Además, un módulo de pagos va más allá de la gestión documental y requiere tratar datos financieros. No se diseña hasta tener esa respuesta.
- Un apoderado nunca ve datos de otros estudiantes, ni por el menú ni escribiendo la URL. Todo acceso a datos de un pupilo queda en la bitácora.

## 8. Reglas de negocio clave

1. **Archivos permitidos**: PDF, Word o foto (`.pdf`, `.doc`, `.docx`, `.jpg`, `.jpeg`, `.png`), máximo **15 MB** (R5). Se revisan la extensión y el contenido. Las presentaciones de HU-06 se convierten antes a PDF (D12).
2. **Folio único** por clase (memo/oficio), folio y año escolar.
3. **Confidencialidad**: los acuerdos con apoderados (y, si se incorporan, los expedientes de Convivencia) solo son visibles para Dirección y Convivencia Escolar. Las citaciones no son confidenciales: también las ve Secretaría, según la matriz de la sección 5. No se registran datos de salud (D17).
4. **Permiso administrativo aprobado** suma días al acumulado anual del funcionario; uno rechazado no. Los días de las solicitudes pendientes se descuentan al validar una nueva solicitud.
5. **Toda acción** sobre un documento queda en bitácora, incluidos los intentos de acceso denegado.
6. **Borrado lógico** (`eliminado_en`); no se eliminan archivos físicamente desde la interfaz de usuario. Pueden eliminar Dirección y, en los módulos que consulta, Administración, con un motivo obligatorio (D10 y R4).
7. La visibilidad de cada documento se determina por la **matriz de roles** (sección 5).

## 9. Flujo principal (registro y consulta de un documento)

1. **Acceso**: el usuario inicia sesión → se cargan sus roles, sus permisos y los módulos permitidos → elige tipo de documento → si ninguno de sus roles puede cargar ese tipo: acceso denegado + bitácora.
2. **Validación**: completa metadatos y adjunta archivo → valida formato/tamaño → si es memo u oficio, valida folio duplicado → define visibilidad (confidencial o según matriz de roles).
3. **Registro**: guarda e indexa → registra en bitácora → si es permiso administrativo, queda pendiente de V°B° y alerta a Dirección/Administración → Dirección aprueba o rechaza (D4) → queda disponible en el buscador.

Diagrama completo: `flujo.html` (carpeta `Evidencias técnicas/`, fuera del repositorio).

## 10. Modelo de datos (preliminar)

Entidades del MER (`mer-v2.html`, actualizado el 22-11-2026 con `users`, permisos y tablas pivote; el `mer.html` del Avance 1 se conserva como evidencia; ambos en la carpeta `Evidencias técnicas/`, fuera del repositorio). El MER usa nombres en singular (`DOCUMENTO`, `BITACORA`…); aquí se muestran como tablas en plural, según la convención de Laravel:

| Entidad | Propósito |
|---|---|
| `roles` | Roles del sistema: los 7 roles base (5 del equipo directivo, Docente y Apoderado) y los que cree Dirección. Nombre editable y marca `delicado` |
| `permisos` | Acciones con nombre, por ejemplo `correspondencia.crear`, con la marca `sensible` (un rol con un permiso sensible es delicado) |
| `permiso_rol` | Permisos asignados a cada rol (muchos a muchos) |
| `users` | Usuarios de la plataforma: equipo directivo (docentes y apoderados no tienen cuenta, R1 y R6) (email único, contraseña hasheada, activo, pendiente de aprobación, debe cambiar la contraseña). Decidido el 21-11-2026: se usa la tabla `users` de Laravel en lugar de `usuarios` del MER (ver PLAN §5) |
| `rol_user` | Roles asignados a cada usuario (muchos a muchos: un usuario puede tener varios roles) |
| `solicitudes_rol` | Solicitudes de asignación o retiro de rol: usuario afectado, rol, acción, quién solicita, estado (`Pendiente`, `Aprobada`, `Rechazada`), quién resuelve y fechas |
| `documentos` | Tabla base: tipo, título, fecha, ruta, nombre original y tamaño del archivo (opcional), confidencial, usuario que lo registró, rol emisor, eliminado_en, quién lo eliminó y el motivo |
| `bitacoras` | Usuario, acción, fecha/hora y el registro afectado: un documento; en la gestión de usuarios y roles, el usuario y el rol involucrados; en el portal de apoderados, el estudiante consultado (por eso el documento es opcional). Marca de registro reservado (solo visible para Dirección) |
| `correspondencias` | Detalle de memo/oficio (1:1 con documento). Único: clase + folio + año escolar. Un folio reservado todavía no tiene documento. La correspondencia recibida no usa folio: guarda el número de origen |
| `funcionarios` | Personal que solicita permisos (RUN único, días de permiso por año, cuenta de usuario opcional y si la ficha está activa) |
| `permisos_administrativos` | Documento, funcionario, fechas, días, estado, motivo del rechazo, autorización del sostenedor, quién resuelve y cuándo |
| `estudiantes` | RUN único, nombre, curso, apoderado y si la ficha está activa |
| `apoderados` | RUN único, nombre, teléfono y la cuenta de usuario con que entra al portal (opcional: un apoderado puede no tener cuenta), y si la ficha está activa |
| `solicitudes_documento` | **Segunda versión.** Solicitudes de documentos de un apoderado: apoderado, estudiante, tipo de documento, estado (`Pendiente`, `En proceso`, `Entregada`, `Rechazada`), quién la atiende y fechas (HU-09) |
| `citaciones` | Documento, estudiante, apoderado citado, funcionario que cita, fecha/hora, motivo, estado |
| `acuerdos_apoderados` | Documento, estudiante, tipo (acuerdo, entrevista, expediente, activación de protocolo), ámbito, fecha de firma |
| `reuniones_comunales` | Documento, tipo de red, fecha |
| `compromisos` | Reunión, descripción, fecha límite, estado |

## 11. Stack tecnológico

**Stack confirmado: Laravel + PHP + MySQL.** No se usarán otros frameworks ni motores de base de datos.
| Capa | Tecnología |
|---|---|
| Framework | **Laravel** |
| Lenguaje | **PHP** |
| Base de datos | **MySQL** |
| Autenticación | Sistema de autenticación de Laravel (contraseñas con hash) |
| Almacenamiento de archivos | Sistema de archivos de Laravel (`storage/`, disco privado, sin URLs públicas) |
| Licencias | Solo herramientas de código abierto (costo $0 en licencias) |

Frontend: Blade (confirmado) + Tailwind CSS 4 (decidido el 21-11-2026, PLAN §5). Gestor de paquetes de JavaScript: pnpm (decidido). El diseño de pantallas y componentes está en [DESIGN.md](DESIGN.md).

Entorno de desarrollo (completado el 22-11-2026, PLAN §5): instalación manual de PHP, Composer y MySQL, sin Herd. Versiones instaladas: **Laravel Framework 13.46.0** (actualizado desde 13.43.0 el 14-12-2026), **PHP 8.5.12**, Composer 2.11.2, **MySQL Community Server 8.4.13 LTS**, Node.js 26.13.1 LTS, pnpm 12.21.0, Tailwind CSS 4.3.5 y Git 2.56.1. Iconos: Heroicons v2.2.0, copiados como SVG sin instalar paquetes.

Pendiente de definir: hosting (servidor de la Corporación Municipal u otro), estrategia de respaldos.

## 12. Requisitos no funcionales

- **Seguridad**: RBAC en cada ruta y acción; archivos servidos solo a través de la aplicación tras verificar permisos; protección CSRF; validación de entradas.
- **Privacidad**: datos de estudiantes y apoderados tratados como sensibles.
- **Usabilidad**: interfaz muy simple en español, pensada para personas que hasta hoy trabajan solo en papel: lenguaje profesional y claro (sin jerga informática), pasos guiados, botones grandes con texto y ayuda en cada pantalla (detalle en DESIGN.md).
- **Rendimiento**: encontrar un documento con el buscador en menos de 1 minuto, frente a los 5–10 minutos de hoy (meta propuesta por el equipo).
- **Costo**: sin licencias pagadas; despliegue de bajo costo.
- **Mantenibilidad**: código ordenado según convenciones de Laravel, migraciones y seeders versionados.

## 13. Criterios de éxito

Las metas numéricas son una propuesta del equipo y se ajustarán con la directora a partir de una línea base real.

- [ ] Todos los roles inician sesión y solo ven los módulos que les corresponden; un apoderado solo ve a sus propios pupilos.
- [ ] Los 6 tipos de documento se pueden cargar, clasificar y descargar.
- [ ] Un documento se encuentra con el buscador en menos de 1 minuto.
- [ ] El sistema impide repetir un folio dentro del mismo año escolar.
- [ ] Toda acción de subir, editar, descargar o eliminar queda en bitácora con usuario, fecha y hora.
- [ ] Los acuerdos con apoderados no son visibles para roles sin autorización.
- [ ] La solución no requiere pago de licencias.
- [ ] Después de la capacitación, cada usuario puede registrar y encontrar un documento **sin ayuda** (propuesta del equipo).
- [ ] La directora valida la plataforma y el equipo directivo la usa en su trabajo diario.

## 14. Restricciones y supuestos

- Sin presupuesto para adquirir software.
- La escuela no tiene infraestructura ni credenciales que entregar: el equipo de desarrollo define el entorno.
- Las pruebas iniciales se harán con **datos ficticios**; no se cargarán datos reales de estudiantes durante el desarrollo.
- Disponibilidad de la contraparte limitada a los miércoles.

## 15. Decisiones del equipo (14-12-2026)

La directora no respondió las preguntas pendientes. Para no detener el desarrollo, el equipo las resolvió el 14-12-2026, después de revisar la normativa y las buenas prácticas. Son **decisiones del equipo, sin validar por la directora**: donde ella respondió después, prevalece su respuesta (ver "Respuestas de la directora", más abajo).

| N° | Tema | Decisión | Fundamento |
|---|---|---|---|
| D1 | Cargos reales | Se mantienen los 7 roles base. Coordinación Académica usa Jefatura de UTP. Inspectoría General recibe un rol que Dirección crea si lo necesita. La directora mencionó un acceso más amplio para ambos cargos: Dirección puede ampliarlo | [OWASP, menor privilegio](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) |
| D2 | Solicitar roles delicados | Solo Administración | Menor privilegio |
| D3 | Vincular una cuenta con un apoderado | Requiere aprobación de Dirección. Se aplica con HU-09 (D14) | Da acceso a datos de menores |
| D4 | Permisos administrativos | Flujo completo en la plataforma. Aprueba Dirección. Cada solicitante ve solo sus solicitudes y nadie aprueba la propia. El permiso de la directora lo autoriza el sostenedor: la plataforma solo lo registra con su respaldo | Art. 40 del Estatuto Docente y reglamento, citados en [DT, Ord. 2515](https://www.dt.gob.cl/legislacion/1624/w3-article-112172.html) |
| D5 | Días de permiso | 6 días hábiles por **año calendario**, en días o medios días, con un valor editable por funcionario | El mismo dictamen para docentes; [DT, Ord. 5585/330 de 1999](https://www.dt.gob.cl/legislacion/1624/w3-article-85079.html) para asistentes de la educación |
| D6 | Folios reservados | Dirección o Secretaría reservan el siguiente número con un motivo y después le asocian el documento | Criterio del equipo: no se encontró una norma |
| D7 | Alcance de Convivencia | HU-05 se amplía con un tipo: acuerdo, entrevista, expediente o activación de protocolo. Todo es confidencial. Los protocolos generales no se registran aquí, porque no son reservados | Prioridad de la directora; confidencialidad exigida por la [Ley 21.809](https://actualidadjuridica.doe.cl/ley-sobre-convivencia-buen-trato-y-bienestar-escolar/) |
| D8 | UTP y acuerdos | UTP no los ve | Confidencialidad |
| D9 | Citaciones | Registro y seguimiento del estado, sin envío de avisos | Lirmi ya ofrece [comunicación con las familias](https://www.lirmi.com/es-cl/comunicacion_cl) |
| D10 | Eliminar y restaurar | Elimina el autor o Dirección, con un motivo obligatorio. Administración restaura, sin abrir los confidenciales ni ver sus títulos. Un permiso administrativo no se restaura si sus fechas o días ya se ocuparon con otro. No hay borrado definitivo desde la interfaz | Trazabilidad. Una fuente secundaria indica conservar los registros al menos 5 años |
| D11 | Funcionarios, estudiantes y apoderados | Los mantiene Administración (y Dirección, por su supervisión transversal). Secretaría consulta. Las fichas no se eliminan: se marcan como inactivas cuando la persona deja la escuela | Un solo responsable de los datos |
| D12 | Archivos | Solo PDF y Word (máximo 15 MB), revisando extensión y contenido. Las presentaciones y fotos se convierten antes a PDF | [OWASP, subida de archivos](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html) y [Laravel, validación](https://laravel.com/docs/13.x/validation) |
| D13 | Docente | Solicita sus permisos administrativos y ve los propios. Los de los asistentes sin cuenta los registra Administración | Acceso mínimo |
| D14 | Portal de apoderados (HU-09) | Pasa a una **segunda versión**. Se conservan el rol y el modelo de datos previsto | Una sola persona desarrolla, hay datos de menores y Lirmi cubre parte de la función |
| D15 | Paso de lista, mensualidades y archivo histórico | Fuera de alcance | Evitar el crecimiento del proyecto |
| D16 | Tratamiento en la interfaz | "Usted" | Criterio del equipo: tono institucional |
| D17 | Datos de salud | No hay campos de salud y los formularios advierten que no se adjunten certificados médicos | Art. 16 bis incorporado por la [Ley 21.719](https://www.diariooficial.interior.gob.cl/publicaciones/2024/12/13/44023/01/2583630.pdf) |
| D18 | Sostenedor | Su nombre es configurable y no va fijo en el código | María Pinto integra el [SLEP Melipilla](https://www.bcn.cl/leychile/navegar?idNorma=1184373), con inicio de funciones previsto para el 01-03-2027; el calendario de traspaso puede cambiar |

**Marco legal (revisado el 14-12-2026):**
- La **Ley 21.719** entra en vigencia el **15 de octubre de 2027**, según la [Ley 21.855](https://www.leychile.cl/Consulta/obtxml?opt=7&idLey=21855) (Diario Oficial del 23-11-2026). Hasta entonces se aplica la Ley 19.628. La plataforma se diseña para cumplir ambas.
- Su art. 16 quáter exige el consentimiento de los padres o representantes para tratar datos de menores de 14 años, salvo que la ley lo autorice o mande, y fija una obligación especial de protección para los establecimientos educacionales.
- La **Ley 21.809**, de convivencia educativa, rige desde el 01-07-2026.

**Por confirmar antes de usar datos reales:**
- El texto oficial de las leyes 21.809 y 21.109 y la fecha de traspaso al SLEP: solo se consultaron fuentes secundarias. Las leyes 19.628, 21.719 y 21.855 ya se revisaron en su texto oficial (ver [PROTECCION_DATOS.md](PROTECCION_DATOS.md)).
- Quién autoriza los permisos de los asistentes de la educación. Mientras tanto, aprueba Dirección.
- La autorización del establecimiento o del sostenedor, y una revisión legal.
- El hosting, los equipos disponibles y el volumen mensual de documentos.

### Respuestas de la directora (revisadas el 16-12-2026)

La directora devolvió el cuestionario con sus opciones marcadas. Estas respuestas **prevalecen** sobre las decisiones D1 a D18 que contradicen.

| N° | Tema | Respuesta | Efecto en la plataforma | Reemplaza |
|---|---|---|---|---|
| R1 | Docentes | No necesitan acceso, en esta etapa "ni nunca" | El rol Docente queda sin permisos y no se crean cuentas para docentes | D13 |
| R2 | Cuentas y permisos de acceso | Los administra Dirección | Administración ya no ve, crea ni edita usuarios, ni asigna o solicita roles. El mecanismo de solicitud se conserva, por si Dirección otorga esos permisos a otro rol | D2 |
| R3 | Documentos de Convivencia | Expedientes, entrevistas, protocolos y denuncias, acuerdos y derivaciones | Se agrega el tipo "Derivación a organismo externo". Las denuncias se registran como activación de protocolo | Amplía D7 |
| R4 | Papelera | Eliminan y recuperan Dirección y Administración | El autor ya no elimina por haber registrado el documento. Administración elimina solo en los módulos que consulta: reuniones comunales y permisos administrativos. Nadie elimina su propio permiso resuelto, salvo quien aprueba | D10, en parte |
| R5 | Digitalización | Escáner, fotos de celular, Word y PDF | Se aceptan también fotos JPG y PNG, con el mismo máximo de 15 MB y la revisión de su contenido | D12, en parte |
| R6 | Portal de apoderados | No es necesario | HU-09 sale del alcance. El rol Apoderado no tiene pantallas | D14 |
| R7 | Conservación | 5 años | Plazo definido por la escuela. Falta confirmarlo en la revisión jurídica antes de aplicarlo | — |

**Confirman lo construido:** aprueba los permisos solo Dirección, se permiten medias jornadas, hay una vista general de días usados y disponibles, no existe un plazo fijo de anticipación y Convivencia es prioritaria. Los documentos de años anteriores se evaluarán después (D15).

**Respuestas por aclarar con la directora** (mientras tanto, la plataforma no cambia):

| N° | Tema | Qué falta aclarar | Comportamiento actual |
|---|---|---|---|
| A1 | Numeración | Marcó numeraciones independientes y común a la vez | Independiente para memos y oficios |
| A2 | Acceso a Convivencia | Marcó las cuatro opciones, incluida "Depende del tipo de documento". Falta saber qué tipos ven Inspectoría General y UTP | Solo Dirección y Convivencia Escolar (D8) |
| A3 | Permisos administrativos | Pide solo registrar permisos ya autorizados y que los funcionarios no consulten su estado, pero también avisos de nuevas solicitudes en la plataforma y por correo | Solicitud y aprobación en la plataforma (D4), sin correos |
| A4 | Reserva de folios | Respondió que no se necesita, pero en la entrevista se mencionaron números reservados | Dirección y Secretaría reservan (D6) |
| A5 | Cargos que administran documentos | Marcó las opciones con y sin Secretaría. Falta definir el alcance de Inspectoría General y Coordinación Académica | Matriz vigente (D1) |

**Pendiente de decisión:** la directora acepta la eliminación definitiva con autorización de Dirección. No se implementa hasta confirmar el plazo de R7 en la revisión jurídica, porque es irreversible.

**Sin respuesta:** la entidad sostenedora. El alojamiento y los respaldos deben consultarse con el sostenedor. A cargo de la plataforma quedaría Dirección.

### Preguntas originales para la directora (historial)

Ya respondidas en la entrevista: cómo se guardan hoy los documentos (archivadores físicos) y cuánto se demora una búsqueda (5–10 min).

**Prioritarias (afectan el diseño de roles y de los primeros módulos):**

1. ¿Cómo se relacionan Inspectoría General y Coordinación Académica con los perfiles Administración y UTP? ¿Qué puede ver y hacer cada cargo? ¿Qué personas cumplen más de una función (la plataforma ya permite asignarles varios roles)? ¿Quién, además de Administración, puede solicitar asignaciones de rol (por ejemplo, Recursos Humanos)?
2. ¿Quién otorga el V°B° de los permisos? ¿Solo se registran permisos ya autorizados o también se solicitan y aprueban en la plataforma? ¿El solicitante ve el estado de su solicitud?
3. ¿Cómo funciona la reserva de números de oficio?
4. Convivencia Escolar: ¿qué contienen los expedientes, entrevistas y protocolos, quién los consulta y basta HU-05 para cubrirlos?
5. ¿Quién puede eliminar documentos?
6. Docentes y apoderados como usuarios (cambio de alcance del 21-11-2026):
   - ¿Qué puede ver y hacer un docente en la plataforma?
   - ¿Qué ofrece hoy Lirmi Familia a los apoderados? ¿El portal de esta plataforma lo complementa o lo duplica?
   - ¿El apoderado puede ver los acuerdos firmados de su pupilo? (Confirmar también con Convivencia Escolar.)
   - ¿Qué documentos puede solicitar un apoderado y quién atiende esas solicitudes?
   - ¿A qué se refieren las "mensualidades"? La escuela es municipal y gratuita: ¿se trata de cuotas del Centro de Padres u otro cobro?
   - ¿Cómo se entregan las cuentas a los apoderados (por ejemplo, con un correo electrónico)? ¿Todos tienen correo y acceso a internet?

**Otras:**

7. ¿Cuántos memos, oficios y citaciones se generan al mes?
8. ¿Qué equipos computacionales y conexión a internet hay disponibles?
9. ¿Dónde se alojará la plataforma (servidor de la Corporación Municipal u otro)?
10. ¿El paso de lista debe incluirse en la plataforma?
11. ¿UTP debe ver acuerdos con apoderados cuando son de carácter pedagógico?
12. ¿Cuántos funcionarios hay (docentes y asistentes) para el módulo de permisos?
13. ¿Cuántos días de permiso administrativo corresponden por funcionario al año?
14. ¿Se deben aceptar presentaciones (`.ppt`/`.pptx`) en reuniones comunales, o solo PDF y Word?
15. ¿Quién mantiene el listado de funcionarios, estudiantes y apoderados en la plataforma?
16. ¿Las nueve historias de usuario y su prioridad están aprobadas (HU-09, portal de apoderados, se agregó el 21-11-2026)?
17. Citaciones: ¿solo se almacenan o también se emiten y se les hace seguimiento?
18. ¿La matrícula oficial es de 208 o 209 estudiantes?
19. ¿Hay escáner disponible para digitalizar documentos en papel? ¿Se cargarán documentos de años anteriores?

## 16. Próximos pasos

El detalle por fases, el cronograma, los riesgos y las decisiones técnicas están en [PLAN.md](PLAN.md). En resumen:

1. Crear el proyecto Laravel y configurar la conexión a MySQL.
2. Implementar migraciones y seeders según el modelo de datos (roles y usuarios de prueba).
3. Implementar autenticación, roles y permisos con Gates y Policies (HU-01).
4. Desarrollar los módulos por prioridad: Correspondencia (HU-02) y Permisos (HU-03) → Acuerdos/Convivencia (HU-05) → Citaciones (HU-04) → Reuniones (HU-06) → Buscador y Bitácora (HU-07, HU-08).
5. Pruebas con datos ficticios y validación con la directora.
