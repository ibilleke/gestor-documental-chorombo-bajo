# Gestor Documental Chorombo Bajo

Plataforma web de gestión documental para el equipo directivo de la **Escuela Básica G733 Chorombo Bajo** (María Pinto). Permite registrar, consultar y resguardar de forma ordenada los documentos que hoy se administran en papel: memos, oficios, permisos administrativos, citaciones y acuerdos con apoderados, y documentos de reuniones comunales.

Además, se contempla un acceso acotado para docentes. El portal de apoderados queda para una segunda versión.

Proyecto desarrollado en el marco de la asignatura Clínicas Tecnológicas del Instituto Profesional San Sebastián.

> **Estado (14-12-2026):** fases 0 a 5 implementadas y Fase 6 (pruebas y validación) en curso. Están disponibles las historias HU-01 a HU-08; el portal de apoderados (HU-09) queda para una segunda versión.
>
> De la Fase 6 faltan la prueba de usabilidad con la directora y los futuros usuarios, la revisión jurídica de protección de datos y resolver sus brechas. **La plataforma todavía no debe usarse con datos reales.** El avance detallado está en [documentos/PLAN.md](documentos/PLAN.md).

## Módulos

| Historia de usuario | Módulo |
|---|---|
| HU-01 | Usuarios, roles configurables y permisos |
| — | Fichas de funcionarios, estudiantes y apoderados |
| HU-02 | Correspondencia (memos y oficios) |
| HU-03 | Permisos administrativos |
| HU-04 | Citaciones |
| HU-05 | Acuerdos con apoderados (confidencial) |
| HU-06 | Reuniones comunales |
| HU-07 | Buscador |
| HU-08 | Bitácora y papelera |
| HU-09 | Portal de apoderados (segunda versión) |

El detalle de cada historia, sus criterios de aceptación y las reglas de negocio está en [documentos/BRIEF.md](documentos/BRIEF.md).

## Tecnologías

| Componente | Versión |
|---|---|
| PHP | 8.5 |
| Laravel | 13 |
| MySQL | 8.4 LTS |
| Vistas | Blade + Tailwind CSS 4 |
| Node.js | 26 LTS |
| Gestor de paquetes de JavaScript | pnpm 12 |
| Pruebas | PHPUnit |

## Justificación del stack

La elección responde a las necesidades del establecimiento: una sola escuela, un equipo pequeño que hoy trabaja en papel, información sensible de menores, presupuesto sin licencias pagadas y un desarrollo a cargo de una sola persona que debe dejar una plataforma fácil de mantener.

| Tecnología | Por qué se eligió | Alternativas descartadas |
|---|---|---|
| **Laravel 13 (PHP 8.5)** | Incluye de forma nativa lo que exige el proyecto: autenticación, autorización con Gates y Policies (control de acceso por roles), validación con Form Requests, almacenamiento de archivos en disco privado, migraciones, seeders y pruebas automáticas. Esto evita depender de paquetes externos en funciones de seguridad. Tiene documentación oficial extensa, una comunidad amplia y una estructura estándar que facilita que otra persona continúe el proyecto. PHP 8.5 está dentro de la política de soporte de Laravel 13. | Otros frameworks y lenguajes de backend quedan fuera por decisión del proyecto; Laravel cubre el alcance completo sin herramientas adicionales. |
| **MySQL 8.4 LTS** | Motor relacional, de código abierto y sin costo, adecuado para un modelo de datos con relaciones y restricciones (folio único por clase y año escolar, RUN único, claves foráneas). La versión LTS recibe soporte prolongado, lo que reduce las actualizaciones obligatorias. Es el motor más disponible en servidores de bajo costo, lo que facilita el despliegue. | MariaDB (incluida en XAMPP): se prefirió MySQL oficial para que el desarrollo, las pruebas y la producción usen el mismo motor. SQLite: no se usa ni en pruebas, que ocupan una base MySQL separada para comportarse igual que la producción. |
| **Blade** | Motor de plantillas de Laravel: las pantallas se generan en el servidor, con protección CSRF y escape de salida por defecto, y sin una segunda aplicación que mantener. Suficiente para una interfaz de formularios, listados y buscador. | Frameworks de JavaScript (React, Vue, Svelte): agregan complejidad y otra capa que mantener sin aportar valor a este alcance. |
| **Tailwind CSS 4** | Viene configurado en los proyectos nuevos de Laravel 13 (con Vite), por lo que no agrega dependencias. Permite construir componentes Blade propios, simples y accesibles, según DESIGN.md. | Bootstrap: agrega una dependencia y un estilo predefinido menos ajustado al diseño. |
| **pnpm 12 (Node.js 26 LTS)** | Solo se usa para compilar los estilos. Instala las dependencias de forma más rápida y ordenada que npm y deja un archivo de bloqueo versionado (`pnpm-lock.yaml`). | npm y yarn. |
| **PHPUnit** | Incluido en Laravel; cubre pruebas unitarias y de funcionalidad (rutas, permisos por rol, bitácora y archivos) sin instalar nada más. | Pest: requiere un paquete adicional sin una ventaja relevante para el proyecto. |

Criterios comunes: todas las herramientas son de código abierto y sin costo de licencias, se privilegian las funciones nativas de Laravel antes que paquetes externos (por ejemplo, el control de acceso por roles es propio y no usa `spatie/laravel-permission`) y cada instalación se aprueba y se verifica contra su documentación oficial. El detalle de cada decisión, con fechas y fuentes, está en [documentos/PLAN.md](documentos/PLAN.md) (§5).

## Modelo entidad-relación

Modelo de datos vigente (versión 2, actualizada el 22-11-2026 con la tabla `users` de Laravel, los permisos y las tablas pivote). Todas las tablas están implementadas, salvo `solicitudes_documento`, que corresponde a la segunda versión (HU-09). No se incluyen las tablas internas de Laravel (`sessions`, `password_reset_tokens`, `cache` y `jobs`) ni las columnas `created_at` y `updated_at`, presentes en todas las tablas.

```mermaid
erDiagram
  USERS ||--o{ ROL_USER : "tiene"
  ROLES ||--o{ ROL_USER : "se asigna en"
  ROLES ||--o{ PERMISO_ROL : "agrupa"
  PERMISOS ||--o{ PERMISO_ROL : "se otorga en"
  USERS ||--o{ SOLICITUDES_ROL : "es afectado por"
  ROLES ||--o{ SOLICITUDES_ROL : "se solicita en"
  USERS ||--o{ DOCUMENTOS : "registra"
  ROLES ||--o{ DOCUMENTOS : "emite"
  USERS ||--o{ BITACORAS : "genera"
  DOCUMENTOS ||--o{ BITACORAS : "registra"
  DOCUMENTOS |o--o| CORRESPONDENCIAS : "detalla"
  DOCUMENTOS ||--o| PERMISOS_ADMINISTRATIVOS : "respalda"
  FUNCIONARIOS ||--o{ PERMISOS_ADMINISTRATIVOS : "solicita"
  DOCUMENTOS ||--o| CITACIONES : "respalda"
  FUNCIONARIOS ||--o{ CITACIONES : "emite"
  APODERADOS ||--o{ CITACIONES : "es citado en"
  USERS |o--o| FUNCIONARIOS : "accede como"
  ESTUDIANTES ||--o{ CITACIONES : "motiva"
  DOCUMENTOS ||--o| ACUERDOS_APODERADOS : "respalda"
  ESTUDIANTES ||--o{ ACUERDOS_APODERADOS : "involucra"
  APODERADOS ||--o{ ESTUDIANTES : "representa"
  USERS |o--o| APODERADOS : "accede como"
  APODERADOS ||--o{ SOLICITUDES_DOCUMENTO : "solicita"
  ESTUDIANTES ||--o{ SOLICITUDES_DOCUMENTO : "se refiere a"
  DOCUMENTOS ||--o| REUNIONES_COMUNALES : "respalda"
  REUNIONES_COMUNALES ||--o{ COMPROMISOS : "genera"

  USERS {
    bigint id PK
    string name
    string email UK
    datetime email_verified_at
    string password "hash"
    bool activo
    bool pendiente_aprobacion
    bool debe_cambiar_clave
    string remember_token
  }
  ROLES {
    bigint id PK
    string nombre UK
    string descripcion
    bool delicado "marca manual"
  }
  PERMISOS {
    bigint id PK
    string nombre UK "modulo.accion"
    string descripcion
    bool sensible
  }
  PERMISO_ROL {
    bigint permiso_id PK, FK
    bigint rol_id PK, FK
  }
  ROL_USER {
    bigint rol_id PK, FK
    bigint user_id PK, FK
  }
  SOLICITUDES_ROL {
    bigint id PK
    bigint user_id FK "usuario afectado"
    bigint rol_id FK
    string accion "asignar o retirar"
    bigint solicitada_por FK
    string estado
    bigint resuelta_por FK
    datetime resuelta_en
  }
  DOCUMENTOS {
    bigint id PK
    bigint user_id FK "quien registra"
    bigint rol_id FK "rol emisor"
    string tipo
    string titulo
    date fecha
    string archivo_ruta "opcional"
    string archivo_nombre "opcional"
    int tamano_kb "opcional"
    bool confidencial
    datetime eliminado_en
    bigint eliminado_por FK "opcional"
    string motivo_eliminacion "opcional"
  }
  BITACORAS {
    bigint id PK
    bigint user_id FK
    string accion
    bigint documento_id FK "opcional"
    bigint user_afectado_id FK "opcional"
    bigint rol_id FK "opcional"
    bigint estudiante_id FK "opcional"
    bool reservado "solo Direccion"
    datetime created_at
  }
  CORRESPONDENCIAS {
    bigint id PK
    bigint documento_id FK "vacio si esta reservado"
    string sentido "emitida o recibida"
    string clase UK "memo u oficio"
    int folio UK "vacio si es recibida"
    string numero_origen "opcional"
    int anio_escolar UK
    string emisor
    string destinatario
    string materia
    string motivo_reserva "opcional"
    bigint reservada_por FK "opcional"
  }
  FUNCIONARIOS {
    bigint id PK
    string run UK
    string nombre
    string cargo
    decimal dias_permiso_anuales
    bigint user_id FK "opcional"
  }
  PERMISOS_ADMINISTRATIVOS {
    bigint id PK
    bigint funcionario_id FK
    bigint documento_id FK
    date fecha_inicio
    date fecha_termino
    decimal dias
    string estado
    string motivo_rechazo "opcional"
    bool autorizado_por_sostenedor
    bigint resuelto_por FK "opcional"
    datetime resuelto_en
  }
  ESTUDIANTES {
    bigint id PK
    bigint apoderado_id FK
    string run UK
    string nombre
    string curso
  }
  APODERADOS {
    bigint id PK
    bigint user_id FK "opcional"
    string run UK
    string nombre
    string telefono
  }
  SOLICITUDES_DOCUMENTO {
    bigint id PK
    bigint apoderado_id FK
    bigint estudiante_id FK
    string tipo_documento
    string estado
    bigint atendido_por_id FK
  }
  CITACIONES {
    bigint id PK
    bigint documento_id FK
    bigint estudiante_id FK
    bigint apoderado_id FK "apoderado citado"
    bigint funcionario_id FK "quien cita"
    datetime fecha_hora
    string motivo
    string estado
  }
  ACUERDOS_APODERADOS {
    bigint id PK
    bigint documento_id FK
    bigint estudiante_id FK
    string tipo
    string ambito
    date fecha_firma
  }
  REUNIONES_COMUNALES {
    bigint id PK
    bigint documento_id FK
    string tipo_red
    date fecha
  }
  COMPROMISOS {
    bigint id PK
    bigint reunion_comunal_id FK
    string descripcion
    date fecha_limite
    string estado
  }
```

Notas del modelo:

- `SOLICITUDES_DOCUMENTO` corresponde a la segunda versión (HU-09) y aún no existe en la base de datos.
- `CORRESPONDENCIAS`: la combinación `clase` + `folio` + `anio_escolar` es única (no se repite un folio de memo u oficio en el mismo año escolar).
- `PERMISO_ROL` y `ROL_USER` son tablas pivote de muchos a muchos: un usuario puede tener varios roles y sus permisos son la suma de los de todos sus roles.
- No se puede eliminar un rol mientras tenga usuarios asignados (`ROL_USER.rol_id` con restricción `restrict`).
- La eliminación de documentos es lógica (`DOCUMENTOS.eliminado_en`) y permite restaurarlos desde la papelera.
- `BITACORAS.reservado` marca los registros de gestión de roles y de vínculos con apoderados, visibles solo para Dirección.

El propósito de cada tabla se describe en [documentos/BRIEF.md](documentos/BRIEF.md) (§10).

## Requisitos

- PHP 8.5 con las extensiones `curl`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql` y `zip` activadas, además de las que PHP incluye por defecto.
- En `php.ini`: `upload_max_filesize = 15M` y `post_max_size = 20M`, para recibir archivos de hasta 15 MB.
- Composer 2.
- MySQL Community Server 8.4 LTS.
- Node.js LTS y pnpm (para compilar los estilos del frontend).
- Git.

## Instalación local

1. Clonar el repositorio y entrar en la carpeta del proyecto.
2. Instalar las dependencias de PHP:

   ```powershell
   composer install
   ```

3. Crear el archivo de configuración local a partir del ejemplo y generar la clave de la aplicación:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

4. Iniciar MySQL (si no está instalado como servicio, en una terminal aparte que debe quedar abierta):

   ```powershell
   mysqld --console
   ```

5. Crear las bases de datos de desarrollo y de pruebas, y completar en `.env` el usuario y la contraseña de MySQL (`DB_USERNAME` y `DB_PASSWORD`):

   ```sql
   CREATE DATABASE gestor_documental CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
   CREATE DATABASE gestor_documental_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
   ```

6. Ejecutar las migraciones y cargar los datos base (roles y permisos) y los usuarios ficticios de prueba. La contraseña de esos usuarios está en `database/seeders/UsuarioPruebaSeeder.php`; nunca se cargan en producción:

   ```powershell
   php artisan migrate --seed
   ```

7. Instalar las dependencias del frontend y compilarlas (durante el desarrollo, `pnpm run dev` las recompila al guardar cambios):

   ```powershell
   pnpm install
   pnpm run build
   ```

8. Iniciar el servidor de desarrollo y abrir `http://localhost:8000`, que lleva a la pantalla de inicio de sesión:

   ```powershell
   php artisan serve
   ```

## Pruebas

```powershell
php artisan test
```

Cada funcionalidad incluye pruebas unitarias (`tests/Unit`) y de funcionalidad (`tests/Feature`) asociadas a los criterios de aceptación de su historia de usuario. Las pruebas usan una base de datos MySQL separada, `gestor_documental_test` (configurada en `phpunit.xml`), y nunca la base de desarrollo. MySQL debe estar iniciado para ejecutarlas.

Para la prueba de usabilidad con personas, `PruebaUsabilidadSeeder` carga documentos ficticios con archivo en la base de desarrollo. Los pasos están en [documentos/PRUEBA_USABILIDAD.md](documentos/PRUEBA_USABILIDAD.md).

## Documentación

| Documento | Contenido |
|---|---|
| [documentos/BRIEF.md](documentos/BRIEF.md) | Contexto, roles, alcance, historias de usuario, reglas de negocio y modelo de datos |
| [documentos/MATRIZ_PERMISOS.md](documentos/MATRIZ_PERMISOS.md) | Permisos iniciales de cada rol y condiciones adicionales |
| [documentos/PLAN.md](documentos/PLAN.md) | Fases, cronograma, decisiones técnicas, pendientes y riesgos |
| [documentos/DESIGN.md](documentos/DESIGN.md) | Diseño de la interfaz: usuarios, pantallas, componentes, estilo y textos |
| [documentos/PROTECCION_DATOS.md](documentos/PROTECCION_DATOS.md) | Revisión de cumplimiento de las leyes de protección de datos, brechas y puntos por consultar |
| [documentos/PROCEDIMIENTOS_DATOS.md](documentos/PROCEDIMIENTOS_DATOS.md) | Propuesta de procedimientos para solicitudes de titulares e incidentes de seguridad |
| [documentos/MANUAL_TECNICO.md](documentos/MANUAL_TECNICO.md) | Instalación en producción, actualización, respaldo, restauración y problemas frecuentes |
| [documentos/MANUAL_USUARIO.md](documentos/MANUAL_USUARIO.md) | Uso de la plataforma por rol, con capturas (versión preliminar) |
| [documentos/CAPACITACION.md](documentos/CAPACITACION.md) | Sesiones de capacitación por rol y acompañamiento inicial |
| [documentos/ALOJAMIENTO.md](documentos/ALOJAMIENTO.md) | Opciones de alojamiento, costos y preguntas al sostenedor y a los proveedores |
| [documentos/PRUEBA_USABILIDAD.md](documentos/PRUEBA_USABILIDAD.md) | Pauta, tareas y hoja de registro de la prueba de usabilidad |

## Seguridad y protección de datos

- Durante el desarrollo se utilizan **exclusivamente datos ficticios**. No se cargan datos reales de estudiantes, apoderados ni funcionarios.
- El archivo `.env` y cualquier credencial quedan fuera del repositorio.
- El acceso se controla por roles y permisos (RBAC) con las funciones nativas de Laravel: todo lo que no está autorizado se niega. Los roles delicados solo se asignan con aprobación de Dirección, y un apoderado solo accede a la información de sus propios pupilos.
- Los archivos adjuntos se almacenan en un disco privado y solo se entregan a través de un controlador que verifica los permisos del usuario.
- Toda acción sobre un documento queda registrada en la bitácora, incluida cada consulta en pantalla de un documento confidencial. La eliminación es lógica, con posibilidad de restauración.
- Todas las respuestas impiden que otro sitio muestre la plataforma dentro de un marco (*clickjacking*).
- La información de estudiantes y apoderados se trata como sensible, conforme a la Ley 19.628 y la Ley 21.719, que entra en vigencia el 15 de octubre de 2027. Las brechas pendientes están en [documentos/PROTECCION_DATOS.md](documentos/PROTECCION_DATOS.md).

## Licencia

Pendiente de definir con la institución.
