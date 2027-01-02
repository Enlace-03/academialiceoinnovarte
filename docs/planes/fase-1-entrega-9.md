# Entrega 9: agenda estudiantil

Escrito el 2027-01-02. Punto de partida: `main` con el PR #11 fusionado. Rama: `feat/fase-1-agenda`. Leer antes las reglas
comunes de `fase-1-roles.md` (secciones 3 y 6).

## 1. Qué se construye

Una pantalla, `/agenda`, donde el docente le escribe notas a un estudiante (felicitación, recomendación, recordatorio o
llamado de atención). Le llegan al estudiante y a sus acudientes. El docente ve quién la leyó, y en los llamados de atención
el acudiente debe confirmar que lo leyó.

| Rol | Pantallas de Figma |
|---|---|
| Docentes | Agenda `199:599` · Nota abierta `199:1467` · Nota enviada `199:1208` · Nueva nota `199:829` · Nueva nota, llamado de atención `206:2250` |
| Estudiantes | Agenda `214:1008` · Llamado de atención `214:1168` · Nota abierta `214:1366` |
| Acudientes | Agenda `214:3001` · Llamado de atención `214:3148` · Nota abierta `214:3333` |

Fuera de esta entrega: notas a un grupo entero (para eso están los foros y los anuncios), respuestas dentro de la nota (se
conversa por el chat), descargos o firma del estudiante, exportar a PDF y videollamadas.

## 2. Lo que Figma no resuelve

| # | Tema | Qué implementar |
|---|---|---|
| 1 | **No hay cómo entrar** | Figma no la pone en ningún menú ni escritorio: solo se llega por la campanita. Agregar el ítem **Agenda estudiantil** (sección 8) |
| 2 | **Directivos** | No tienen pantalla. Usan la misma del docente, con todas las notas del colegio (decisión P1) |
| 3 | **Editar o borrar** | No está dibujado. Una nota enviada **no se edita**: la familia pudo leerla ya. Se puede retirar (decisión P2) |
| 4 | **"Subir video"** | No se suben videos (D5). El botón dice "Subir foto o archivo" y el video va como link de YouTube |
| 5 | **Varios acudientes** | Figma dibuja uno. Basta con que **uno** lea o confirme para que la lista diga "Leída" o "Confirmada"; el detalle del docente muestra a cada uno con su parentesco |
| 6 | **Estudiante sin acudiente** | La ventana avisa: "Este estudiante no tiene acudiente registrado. La nota le llegará solo a él o ella." Se puede enviar. Los textos de "enviada" no dicen que le llegó a un acudiente si no hay |
| 7 | **"Leída" y "Confirmada"** | Abrir la nota la marca como leída. En un llamado de atención son dos cosas: "Sin leer", "Leída, sin confirmar" y "Confirmada" |
| 8 | **El estudiante también tiene "Confirmar que lo leí"** | Se guarda y se muestra, pero la que se exige y se recuerda es la del acudiente |
| 9 | **Color de Recomendación** | Figma no dibuja esa etiqueta: celeste |

## 3. Quién hace qué

| | Ver | Enviar | Retirar |
|---|---|---|---|
| **Docente** | Las que escribió | A sus estudiantes | Las suyas, si nadie las ha leído |
| **Rectoría** (`observations.write.all`) | Todas | A cualquier estudiante activo | Cualquiera |
| **Coordinación** (`observations.view.all`) | Todas | No | No |
| **Estudiante** | Las suyas ya enviadas | — | — |
| **Acudiente** | Las enviadas de sus hijos | — | — |
| **Secretaría** | No entra | — | — |

- **"Sus estudiantes"** es la misma regla del chat: `ContactDirectory::contacts($docente, 'students')`. No escribir otra.
  Sin grados asignados ni proyectos: "Rectoría todavía no te ha asignado grados."
- Si el estudiante cambia de grado, el docente conserva la lectura de lo que escribió, pero ya no le envía notas nuevas.
- Un docente **no** ve las notas de otro, aunque compartan estudiante (decisión P5).
- `ObservationPolicy`: ampliar `view()` para estudiante y acudiente, **siempre con `shared_at` lleno**; `update()` y
  `delete()` niegan si `shared_at` está lleno, así `/academia` tampoco puede cambiar una nota enviada. Métodos nuevos:
  `send(User, User $student)`, `withdraw()` y `confirm()`.
- El acudiente nunca ve si el otro acudiente la leyó: puede haber un conflicto entre ellos.

## 4. Datos

Una migración aditiva sobre `observations` y una tabla nueva. Los adjuntos **no** llevan columnas propias, a diferencia de lo
que decía el plan maestro: usan `community_attachments`, que ya existe.

**`observations`**, todo nullable: `type` string(20) (`felicitacion`, `recomendacion`, `recordatorio`, `llamado`) ·
`recommendations` text · `school_grade_id` (`nullOnDelete`; el grado **al enviar**, para que la nota no diga 6° cuando el
estudiante pase de año) · `shared_at` · `confirm_reminded_at`. Índices (`student_id`, `shared_at`) y (`teacher_id`, `shared_at`).

**`observation_reads`**: `observation_id` (cascade) · `user_id` (`restrictOnDelete`) · `read_at` · `confirmed_at` nullable ·
timestamps · único entre los dos primeros. Una fila por persona.

**Adjuntos:** alias `observation` en el `morphMap` y `StoreCommunityAttachmentsAction`. La ruta
`community.attachments.show` ya autoriza con la Policy del dueño; comprobar con un test que un adjunto de una nota interna,
ajena o retirada no se abre. Máximo 4 archivos y un link; fotos de 8 MB y documentos de 10 MB.

**Observaciones de `/academia`:** siguen siendo notas internas. El listado muestra solo las que tienen `shared_at` nulo. Su
casilla "Visible para el acudiente" hoy no hace nada y engaña: quitarla del formulario y poner en su lugar "Nota interna: no
la ven el estudiante ni su acudiente. Para escribirles, usa la Agenda estudiantil." La columna se conserva.

## 5. La lista

- Rutas `/agenda` y `/agenda/{uuid}`. La segunda es la misma pantalla con la nota ya abierta: es la que usan la campanita y el
  correo. Nombres `portal.agenda` y `portal.agenda.show`.
- Filtros del personal: estudiante, grupo y tipo. Del estudiante y el acudiente: docente, mes y tipo. Cada lista trae solo
  opciones que existen en lo que esa persona puede ver. El mes se calcula en hora de Colombia.
- Acudiente con varios hijos: `SelectsChild` y `child-selector`, como en proyectos. Al abrir `/agenda/{uuid}` de otro hijo,
  se cambia a ese hijo.
- Fila: foto o inicial, nombre, etiqueta del tipo, comentario recortado a dos líneas, grado, fecha y estado. La etiqueta
  siempre lleva texto: el color no basta.
- Las no leídas se distinguen también por el peso de la letra, no solo por el color.
- 20 por página. Número fijo de consultas: los estados salen con una sola carga de `observation_reads`.
- Estados vacíos distintos: sin notas todavía, y sin resultados con ese filtro (con "Quitar filtros").

## 6. Las ventanas

**Nueva nota.** Grupo, estudiante, tipo, comentario, recomendaciones, evidencia. Al elegir "Llamado de atención" cambian los
textos como en Figma ("¿Qué pasó?", "Compromisos y recomendaciones", "Enviar llamado de atención"), y las recomendaciones
pasan a ser obligatorias. Cambiar de tipo no borra lo escrito. Comentario y recomendaciones, hasta 2.000 caracteres.

Bajo la evidencia: "No incluyas nombres ni fotos de otros estudiantes." Una nota así le mostraría datos de un menor a otra
familia (Ley 1581 y Ley 1098).

Al enviar, el botón queda desactivado hasta la respuesta, para no crear dos notas con doble clic. Como después no se puede
editar, **Cancelar o cerrar con algo escrito pide confirmación**.

**Nota enviada.** Como en Figma, con "Ver nota" y "Listo".

**Nota abierta, docente.** "Quién la ha leído": el estudiante y cada acudiente, con fecha. "Escribir al acudiente" lleva a
`/chat?con=uuid` del acudiente principal, solo si `canTalk()`. "Retirar nota" solo si `withdraw()` lo permite, con
confirmación: "El estudiante y su acudiente dejarán de verla."

**Nota abierta, estudiante y acudiente.** Como en Figma. "Escribir al docente" solo si `canTalk()`: con un docente que ya no
está, o con rectoría en el caso del estudiante, no sale. Un llamado ya confirmado muestra "Lo confirmaste el 12 de enero" en
lugar del botón.

Se reutilizan `modal`, `listbox`, `option-chip`, `dropzone`, `community-attachments`, `file-preview` y `confirm`. El contenido
se escapa siempre; los links llevan `rel="noopener noreferrer"`.

## 7. Actions, avisos y correo

En `Assessment`: `SendAgendaNoteAction`, `ListAgendaNotesAction`, `MarkAgendaNoteReadAction`, `ConfirmAgendaNoteAction` y
`WithdrawAgendaNoteAction`. Eventos: `AgendaNoteSent`, `AgendaNoteConfirmed` y `AgendaNoteWithdrawn`.

- Cada Action vuelve a comprobar la Policy. Quien administra o escribió la nota no cuenta como lector.
- Confirmar también marca leída. Repetirlo no cambia la primera fecha.
- Retirar usa `SoftDeletes`, y comprueba **dentro de la transacción** que nadie la haya leído (si quien retira es el docente).
  Los avisos de la campanita se archivan.
- **Campanita** a estudiante y acudientes activos, tipo `agenda_note_received`: "Llamado de atención", "Ana Ruiz envió uno
  sobre Sofía". Nunca el texto de la nota. Al abrir la nota se marca leída. Filtro nuevo **Agenda** en `NotificationBell` para
  esos dos roles.
- **Correo solo a acudientes**, uno por nota (decisión P3): quién escribió y sobre cuál de sus hijos (solo el primer nombre).
  **No** dice el tipo ni el texto. Si es un llamado, agrega: "Esta nota pide que confirmes que la leíste."
- **Recordatorio** (decisión P4): un solo correo si pasan 3 días y ningún acudiente ha confirmado. Comando diario junto a los
  de `routes/console.php`; `confirm_reminded_at` evita repetirlo aunque el comando corra dos veces. Depende del cron.
- El listener va en cola con `deleteWhenMissingModels`: si la nota se retiró antes, no avisa ni queda como fallo.
- La agenda **no** cuenta para el avance del estudiante ni para la evaluación.

## 8. Menú, escritorios y perfiles

- **Agenda estudiantil**, con el ícono de libreta de Figma (descargarlo de `199:1467`). Docentes y directivos: en
  "Institución", después de Grupos. Estudiante: en "Proyectos", después de Mis proyectos. Acudiente: después de Mensajes.
- Escritorio del estudiante y del acudiente: una franja **solo si hay algo sin leer o sin confirmar**, con enlace. Sin nada
  pendiente, no aparece: los escritorios quedan como en Figma.
- Perfil de un estudiante visto por el personal: botones "Nueva nota" (si `send()`) y "Ver agenda"
  (`/agenda?estudiante=uuid`).

## 9. Tests

- La tabla de la sección 3, caso por caso, con un test que permite y otro que niega. Otro docente, otro hijo, otro estudiante
  y secretaría: 403 también con una petición armada a mano.
- Una observación interna no la ve el estudiante ni el acudiente: ni en la lista, ni por uuid, ni su adjunto.
- Docente que envía a un estudiante de otro grado: 403.
- Una nota enviada no se edita ni se borra desde `/academia`.
- Retirar: el docente puede si nadie la leyó y no puede si ya la leyeron; rectoría siempre. Después, 404 para la familia y su
  adjunto también.
- Llamado sin compromisos: error. Los otros tipos, sí se envían sin recomendaciones.
- Dos acudientes: confirma uno y queda confirmada; ninguno ve el estado del otro.
- Sin acudiente: se envía, y los textos no mencionan a uno.
- Correo y campanita: a quién llegan, y que no contienen el texto. Acudiente inactivo: nada.
- Recordatorio: una sola vez, nunca si ya confirmaron ni si se retiró.
- El grado de la nota no cambia cuando el estudiante pasa de año.
- Igual número de consultas con 3 y con 15 notas.
- Comentario con `<script>` y link `javascript:`.

**Suite:** la corrida en cuatro procesos agotó la memoria del computador en la entrega 8. Antes de empezar, que
`scripts/test-todo.sh` acepte cuántas partes corren a la vez (`scripts/test-todo.sh 2`), con 2 por defecto.

## 10. Orden

0. Límite de procesos en `scripts/test-todo.sh`.
1. Migraciones, modelo, Policy y sus tests. Ajuste de `/academia`.
2. Actions y eventos.
3. Lista y nota abierta, para los cuatro roles.
4. Nueva nota, nota enviada y retirar.
5. Campanita, correo y recordatorio.
6. Menú, escritorios y perfiles.
7. Revisión en navegador de 320 a 1920 px con los cuatro roles, suite completa y PR, sin fusionar.

Un commit por paso. Si hay que parar, el corte limpio es después del 5.

**Antes de producción:** grados asignados a cada docente y el cron, lo mismo que pide el chat.

## 11. Decisiones por confirmar

Si Diego no responde, se implementa la última columna.

| # | Pregunta | Por defecto |
|---|---|---|
| P1 | ¿Rectoría y coordinación ven la agenda? | Sí, todas las notas. Rectoría también escribe; coordinación solo lee. Son los permisos que ya tienen |
| P2 | ¿Se puede retirar una nota enviada? | El docente, mientras nadie la haya leído. Rectoría, siempre. Nadie la edita |
| P3 | ¿Correo al acudiente por cada nota? | Sí, sin el texto ni el tipo |
| P4 | ¿Recordarle al acudiente un llamado sin confirmar? | Sí, una sola vez, a los 3 días |
| P5 | ¿El director de grupo ve las notas de otros docentes sobre su grupo? | No por ahora: cada docente ve las suyas |
