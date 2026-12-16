# PRUEBA DE USABILIDAD — Pauta y hoja de registro

Prueba de la Fase 6 (PLAN) con las tareas definidas en DESIGN §8. Responde dos preguntas:

1. ¿Puede cada persona registrar, encontrar y descargar un documento **sin ayuda**?
2. ¿Encuentra un documento en **menos de 1 minuto**? (hoy toma entre 5 y 10)

Se evalúa la plataforma, no a las personas. Cada dificultad indica algo que se debe mejorar en el diseño.

## 1. Participantes y duración

- La directora y, al menos, dos futuros usuarios: idealmente Secretaría y Convivencia Escolar, que registran documentos con más frecuencia. Si es posible, también Jefatura de UTP. Los docentes no participan, porque no tendrán acceso (BRIEF §15, R1).
- Sesiones **individuales** de 30 minutos. Si otra persona observa, no interviene.
- Para un solo grupo de usuarios, [Nielsen Norman Group](https://www.nngroup.com/articles/how-many-test-users/) recomienda 5 participantes, y de 3 a 4 por grupo si los perfiles son distintos pero parecidos. Con menos personas la prueba sirve para detectar problemas, pero no demuestra que no existan otros.

## 2. Preparación

**Unos días antes**

- [ ] Acordar fecha, lugar y participantes con la directora.
- [ ] Definir el computador. Conviene usar uno de la escuela o un notebook con la plataforma instalada.

**El mismo día, antes de cada participante**

> **Advertencia:** el primer comando borra **todos** los datos de la base de desarrollo y la deja solo con los datos ficticios. No se puede deshacer.

```powershell
php artisan migrate:fresh --seed
```

```powershell
php artisan db:seed --class=PruebaUsabilidadSeeder
```

- [ ] El segundo comando muestra una carpeta con tres archivos. Copiar al escritorio del computador el que corresponda al participante (ver sección 4) e imprimirlo, para que lo tenga en papel.
- [ ] Iniciar el servidor, abrir el navegador en la pantalla de inicio de sesión y dejarlo en tamaño normal.
- [ ] Anotar en una tarjeta el usuario ficticio del participante. Los correos y la contraseña de prueba están en `database/seeders/UsuarioPruebaSeeder.php`.
- [ ] Hacer una vez las tareas, para comprobar que todo funciona, y volver a cargar los datos.
- [ ] Tener a mano un cronómetro, las tareas impresas por separado y una hoja de registro por persona.

## 3. Conducción

**Al comenzar, leer en voz alta:**

> "Gracias por su tiempo. Queremos saber si esta plataforma es fácil de usar. Estamos evaluando la plataforma, no a usted: si algo no se entiende, es un problema nuestro. Todos los documentos y nombres son ficticios, así que no puede dañar nada. Le entregaré unas tareas de a una. Léalas en voz alta y vaya comentando lo que busca y lo que piensa. Si tiene preguntas, puede hacerlas, aunque quizás las responda al final. Puede detenerse cuando quiera. ¿Está de acuerdo en que tome notas?"

No se graba audio, video ni pantalla sin una autorización expresa.

**Durante la tarea**

| Hacer | Evitar |
|---|---|
| Entregar una tarea a la vez | Explicar la plataforma antes de empezar |
| Guardar silencio y observar | Decir dónde hacer clic o señalar la pantalla |
| Si se detiene: "¿Qué espera encontrar?" o "¿Qué haría ahora?" | Nombrar el menú o el botón que necesita |
| Si pregunta si va bien: "¿Qué le parece a usted?" | Corregir, apurar o justificar el diseño |
| Anotar las palabras exactas que usa | Discutir una opinión |

**Cuándo intervenir:** si la persona pide ayuda por segunda vez, se frustra o pasan 5 minutos. Se entrega la ayuda mínima y la tarea se anota como "con ayuda" o "no completada".

## 4. Tareas

Imprimir solo el texto de cada tarea, sin el resultado esperado. Los textos no nombran menús ni botones a propósito.

| Participante | Archivo | Tareas |
|---|---|---|
| Dirección | `oficio-escaneado.pdf` | 1A, 2A, 3A y 4 |
| Secretaría | `oficio-escaneado.pdf` | 1A, 2A y 3A |
| Convivencia Escolar | `entrevista-escaneada.pdf` | 1B, 2A y 3B |
| Jefatura de UTP | `minuta-escaneada.pdf` | 1C, 2B y 3A |

Para todos, la **tarea inicial** es: "Ingrese a la plataforma con los datos de esta tarjeta".

**Tarea 1 — Registrar**

- **1A.** "Hoy se firmó este oficio. Ya está escaneado en el escritorio del computador. Déjelo guardado en la plataforma."
- **1B.** "Hoy se realizó esta entrevista y el acta ya está escaneada en el escritorio del computador. Déjela guardada en la plataforma."
- **1C.** "Hoy participó en esta reunión y la minuta ya está escaneada en el escritorio del computador. Déjela guardada en la plataforma."

*Resultado esperado:* aparece el mensaje de registro correcto, los datos coinciden con el papel y el archivo quedó adjunto.

**Tarea 2 — Encontrar** (medir el tiempo)

- **2A.** "La apoderada de la Estudiante Ficticia D pregunta qué día se le citó por un tema pedagógico y si quedó registrada su asistencia. ¿Qué le respondería?"
  *Resultado esperado:* la citación de las 15:30, de 20 días antes de cargar los datos, con estado "Asistió". La otra citación de la misma estudiante es por un motivo conductual: si responde con esa, la tarea no está lograda.
- **2B.** "Necesita saber en qué fecha la escuela pidió transporte para la salida pedagógica. ¿Cuándo fue?"
  *Resultado esperado:* la fecha del oficio sobre transporte, 21 días antes de cargar los datos.

**Tarea 3 — Descargar**

- **3A.** "Tiene una reunión y debe llevar impreso el oficio con el que la escuela pidió reparar la techumbre. Obtenga el archivo."
  *Resultado esperado:* descarga el oficio enviado al sostenedor, no la respuesta recibida (N° 210).
- **3B.** "Tiene una reunión y debe llevar impresa la minuta de la última mesa comunal de convivencia. Obtenga el archivo."
  *Resultado esperado:* descarga la "Minuta de la mesa de convivencia".

**Tarea 4 — Resolver** (solo Dirección)

- "Un docente pidió un día de permiso. Revise la solicitud y autorícela."
  *Resultado esperado:* el permiso queda en estado "Aprobado".

**Tarea 5 — Solicitar** (suspendida: los docentes no tendrán acceso, R1, y falta aclarar quién solicita los permisos, A3)

- "Necesita ausentarse un día completo la próxima semana por un trámite personal. Pida la autorización y luego revise en qué estado quedó."
  *Resultado esperado:* la solicitud queda en estado "Pendiente de V°B°" y la persona lo sabe decir. En los datos ya existe otra solicitud suya para el próximo día hábil: si elige esa fecha, la plataforma lo rechaza. Observar si comprende el mensaje.

## 5. Aspectos que conviene observar

- ¿Busca primero en el menú, en el buscador de arriba o en la pantalla "Buscador"?
- ¿Distingue "Registrar memo u oficio" de "Registrar documento recibido"?
- ¿Entiende que el folio se sugiere solo y que puede cambiarlo?
- En los resultados del buscador, ¿confunde la columna "Fecha" con el día de la citación? Esa columna muestra la fecha del registro; el día de la citación aparece en el título.
- ¿Nota que el oficio quedó guardado?
- ¿Encuentra el archivo que descargó?
- ¿Lee los textos con facilidad?

## 6. Preguntas finales

1. ¿Qué fue lo más fácil? ¿Y lo más difícil?
2. ¿Hubo alguna palabra que no entendió o que en la escuela se diga de otra forma?
3. ¿Qué documento de su trabajo diario no sabría dónde guardar?
4. Del 1 al 5, donde 1 es muy difícil y 5 es muy fácil, ¿cómo calificaría la plataforma?
5. ¿Qué necesitaría para usarla en lugar de las carpetas?

**Solo para la directora:**

6. ¿Aprueba este recorrido para continuar con la puesta en marcha? ¿Con qué cambios?
7. Revisar con ella las decisiones del equipo (BRIEF §15), en especial quién aprueba los permisos, quién accede a Convivencia y quién elimina documentos.

## 7. Hoja de registro

Usar una por persona. Se identifica por su rol, **sin nombre ni RUN**. Las hojas completas no se suben al repositorio.

**Rol:** ______________  **Fecha:** ____________  **Equipo usado:** ______________

| Tarea | Resultado (sola / con ayuda / no completada) | Tiempo | Dónde dudó y qué dijo |
|---|---|---|---|
| Inicial | | | |
| 1 | | | |
| 2 | | | |
| 3 | | | |
| 4 o 5 | | | |

**Calificación (1 a 5):** ____

**Respuestas a las preguntas finales:**

&nbsp;

**Si es la directora, ¿aprueba el recorrido?** Sí / Sí, con cambios / No

## 8. Después de las sesiones

Reunir las dificultades en una tabla y resolverlas por gravedad:

| Gravedad | Criterio | Qué se hace |
|---|---|---|
| Alta | Impide terminar una tarea, o provoca un error sin que la persona lo note | Se corrige y se vuelve a probar antes de cerrar la Fase 6 |
| Media | La persona termina, pero con ayuda o con muchas dudas | Se corrige en la Fase 6 |
| Baja | Molestia u opinión que no afecta el resultado | Se evalúa para después o para la capacitación |

| N° | Dificultad | Pantalla | Cuántas personas | Gravedad | Solución |
|---|---|---|---|---|---|
| | | | | | |

**La prueba se considera lograda si** (propuesta del equipo, **[A validar]**):

- cada participante completa las tareas 1, 2 y 3 sin ayuda;
- la tarea 2 toma menos de 1 minuto;
- no quedan dificultades de gravedad alta sin corregir;
- la directora aprueba el recorrido.

Con esos resultados se actualizan los criterios de éxito (BRIEF §13).

## Fuentes

- [Nielsen Norman Group: escenarios de tareas](https://www.nngroup.com/articles/task-scenarios-usability-testing/)
- [Nielsen Norman Group: introducción a las pruebas de usabilidad](https://www.nngroup.com/articles/usability-testing-101/)
- [Nielsen Norman Group: cuántos participantes](https://www.nngroup.com/articles/how-many-test-users/)
