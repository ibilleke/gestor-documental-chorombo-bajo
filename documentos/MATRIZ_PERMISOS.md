# Matriz de permisos

> Asignación inicial de permisos por rol, decidida por el equipo el 14-12-2026 y ajustada el 16-12-2026 con las respuestas de la directora ([BRIEF.md](BRIEF.md) §15, R1 a R7). El acceso a Convivencia y el alcance de Inspectoría General y Coordinación Académica siguen por aclarar (A2 y A5).
> Refleja `PermisoSeeder` y `RolSeeder`. Dirección puede cambiarla desde la pantalla "Roles"; este documento describe solo los valores de instalación.

Un permiso **sensible** (S) convierte en delicado a todo rol que lo incluya.

| Permiso | Acción | S | Dirección | Administración | Secretaría | Jefatura de UTP | Convivencia Escolar | Docente | Apoderado |
|---|---|:-:|:-:|:-:|:-:|:-:|:-:|:-:|:-:|
| `usuarios.ver` | Ver usuarios |  | ✔ | — | — | — | — | — | — |
| `usuarios.crear` | Crear usuarios | S | ✔ | — | — | — | — | — | — |
| `usuarios.editar` | Editar, activar y desactivar usuarios | S | ✔ | — | — | — | — | — | — |
| `roles.configurar` | Crear y configurar roles y sus permisos | S | ✔ | — | — | — | — | — | — |
| `roles.asignar` | Asignar y retirar cualquier rol sin aprobación | S | ✔ | — | — | — | — | — | — |
| `roles.asignar_no_delicados` | Asignar y retirar roles no delicados | S | ✔ | — | — | — | — | — | — |
| `roles.solicitar` | Solicitar la asignación o el retiro de roles delicados | S | ✔ | — | — | — | — | — | — |
| `correspondencia.ver` | Consultar memos y oficios |  | ✔ | — | ✔ | ✔ | — | — | — |
| `correspondencia.crear` | Registrar memos y oficios |  | ✔ | — | ✔ | — | — | — | — |
| `correspondencia.editar` | Editar memos y oficios |  | ✔ | — | ✔ | — | — | — | — |
| `correspondencia.eliminar` | Eliminar memos y oficios |  | ✔ | — | — | — | — | — | — |
| `correspondencia.reservar_folio` | Reservar números de folio |  | ✔ | — | ✔ | — | — | — | — |
| `permisos_administrativos.ver` | Consultar los permisos administrativos de todo el personal |  | ✔ | ✔ | — | — | — | — | — |
| `permisos_administrativos.crear` | Solicitar permisos administrativos y ver los propios |  | ✔ | ✔ | ✔ | ✔ | ✔ | — | — |
| `permisos_administrativos.editar` | Editar permisos administrativos |  | ✔ | ✔ | — | — | — | — | — |
| `permisos_administrativos.eliminar` | Eliminar permisos administrativos |  | ✔ | ✔ | — | — | — | — | — |
| `permisos_administrativos.aprobar` | Aprobar o rechazar permisos administrativos | S | ✔ | — | — | — | — | — | — |
| `citaciones.ver` | Consultar citaciones |  | ✔ | — | ✔ | — | ✔ | — | — |
| `citaciones.crear` | Registrar citaciones |  | ✔ | — | ✔ | — | ✔ | — | — |
| `citaciones.editar` | Editar citaciones |  | ✔ | — | ✔ | — | ✔ | — | — |
| `citaciones.eliminar` | Eliminar citaciones |  | ✔ | — | — | — | — | — | — |
| `acuerdos.ver` | Consultar acuerdos con apoderados (confidenciales) | S | ✔ | — | — | — | ✔ | — | — |
| `acuerdos.crear` | Registrar acuerdos con apoderados | S | ✔ | — | — | — | ✔ | — | — |
| `acuerdos.editar` | Editar acuerdos con apoderados | S | ✔ | — | — | — | ✔ | — | — |
| `acuerdos.eliminar` | Eliminar acuerdos con apoderados | S | ✔ | — | — | — | — | — | — |
| `reuniones.ver` | Consultar reuniones comunales |  | ✔ | ✔ | ✔ | ✔ | ✔ | — | — |
| `reuniones.crear` | Registrar reuniones comunales |  | ✔ | — | — | ✔ | — | — | — |
| `reuniones.editar` | Editar reuniones comunales y sus compromisos |  | ✔ | — | — | ✔ | — | — | — |
| `reuniones.eliminar` | Eliminar reuniones comunales |  | ✔ | ✔ | — | — | — | — | — |
| `personas.ver` | Consultar funcionarios, estudiantes y apoderados |  | ✔ | ✔ | ✔ | — | — | — | — |
| `personas.gestionar` | Registrar y editar funcionarios, estudiantes y apoderados |  | ✔ | ✔ | — | — | — | — | — |
| `documentos.ver_confidenciales` | Ver documentos confidenciales | S | ✔ | — | — | — | — | — | — |
| `bitacora.ver` | Consultar la bitácora | S | ✔ | ✔ | — | — | — | — | — |
| `bitacora.ver_reservada` | Consultar los registros reservados de gestión de roles | S | ✔ | — | — | — | — | — | — |
| `papelera.ver` | Consultar la papelera |  | ✔ | ✔ | — | — | — | — | — |
| `papelera.restaurar` | Restaurar documentos eliminados |  | ✔ | ✔ | — | — | — | — | — |
| `portal.ver_pupilos` | Consultar los datos de los propios pupilos |  | ✔ | — | — | — | — | — | ✔ |
| `portal.solicitar_documentos` | Solicitar documentos para los propios pupilos |  | ✔ | — | — | — | — | — | ✔ |

## Condiciones adicionales (Policies)

El permiso es necesario, pero no siempre suficiente:

- **Datos de una cuenta:** las cuentas con un rol delicado solo las modifica su titular (si tiene `usuarios.editar`) o quien tiene `roles.asignar`. Así, quien reciba `usuarios.editar` no puede cambiar el correo o la contraseña de Dirección para entrar con su cuenta.
- **Estado de una cuenta:** nadie activa ni desactiva la propia.
- **Roles:** al instalar, solo Dirección administra cuentas y roles (R2). Si otorga `roles.asignar_no_delicados` y `roles.solicitar` a otro rol, este aplica directamente los roles no delicados en cuentas ajenas. Los demás cambios quedan como solicitud.
- **Solicitudes de rol:** nadie resuelve una solicitud propia.
- **Último usuario de Dirección:** siempre debe quedar un usuario activo con `roles.asignar` y `roles.configurar`.
- **Permisos administrativos:** con `permisos_administrativos.crear`, cada persona ve solo sus solicitudes. Nadie aprueba la propia. Registrar el permiso de otra persona exige además `permisos_administrativos.editar`. Quien solicitó puede adjuntar el respaldo mientras está pendiente. Un permiso resuelto no se edita y solo lo elimina quien tiene `permisos_administrativos.eliminar`.
- **Personas:** con `personas.gestionar`, nadie cambia el vínculo entre su propia cuenta y una ficha de funcionario. La cuenta de un apoderado no se vincula en esta versión (D3 y D14).
- **Documentos confidenciales:** los de Convivencia exigen `acuerdos.ver`. En los demás módulos, un documento marcado como confidencial exige además `documentos.ver_confidenciales`, que solo tiene Dirección. Así, Convivencia Escolar ve sus acuerdos, pero no los confidenciales de otros módulos.
- **Eliminar:** exige el permiso del módulo, un motivo y poder ver el documento. Haberlo registrado no basta (R4). Nadie elimina su propio permiso administrativo ya resuelto, salvo quien tiene `permisos_administrativos.aprobar`.
- **Buscador:** no tiene un permiso propio. Lo usa quien tiene al menos un permiso `.ver` de un módulo documental, y solo muestra lo que puede abrir.
- **Bitácora:** los registros reservados exigen `bitacora.ver_reservada`. De un documento confidencial que el usuario no puede ver, se ocultan el título y el detalle.
- **Papelera:** Administración restaura los documentos confidenciales sin abrirlos ni ver sus títulos ni el motivo de eliminación. Dirección tiene además el permiso por su supervisión transversal.
- **Portal de apoderados:** los permisos `portal.*` no tienen pantallas: el portal quedó fuera de alcance (R6).
