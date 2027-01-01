# Fase 1 · Entrega 7 — Foros, publicaciones de directivos y mesas interactivas

El docente abre foros y mesas para sus estudiantes, los cierra y los modera. Los directivos publican para los docentes y
convocan reuniones, con asistencia y lectura. El estudiante participa en lo que corresponde a su grado.

- **Rama:** `feat/fase-1-foros-mesas` desde `main` (con el PR #8 ya fusionado). Un PR, sin fusionar. No tocar `deploy`.
  Este plan y el cambio de `fase-1-roles.md` van en el primer commit.
- **Leer primero:** secciones 2, 3, 4 y 6 de `fase-1-roles.md`; `TODO.md` #23, #24 y #26; `ForumThreadPolicy`,
  `ForumPostPolicy`, `ProjectPolicy`, `CreateForumPostAction`, `SchoolEvent` y sus Actions, y los listeners de
  `ForumPostCreated`.
- **Skills:** `abp-domain`, `module-generator`, `livewire-components`, `migration-conventions`, `permissions-conventions`,
  `testing-standards` y `figma:figma-design-to-code` (antes de `get_design_context`).
- **Figma:** `fileKey = jaM56T0PktVaiRKUWDVpND`. Solo hay diseño de 1440 px. Con `get_metadata` ubica el nodo del contenido
  y pide ese, no el frame completo: el encabezado y el menú ya existen.
- **Base de datos:** tres migraciones que no borran datos. Nunca `migrate:fresh` ni `migrate:rollback`, aunque el skill de
  migraciones lo sugiera para probar `down()`.
- **Lo delicado:** hoy todo foro cuelga de un proyecto, y de ahí salen los permisos, los avisos y el avance. Un foro sin
  proyecto rompe las tres cosas. La sección 3 va completa, con sus tests, antes que las pantallas.
- **Corte:** después del paso 7 de la sección 9. Foros y publicaciones ya sirven sin las mesas; el menú no las muestra
  mientras no exista su ruta. Si paras ahí, abre el PR y di qué falta.

## 1. Alcance

| Rol | Pantalla | Frame |
|---|---|---|
| Directivos | Foros, con el formulario de publicar en sus cuatro tipos | `169:46` (reunión virtual), `181:3598` (presencial), `216:1610` (publicación), `216:1933` (aviso) |
| | Foros, cerrados | `205:2136` |
| | Publicación abierta y cerrada | `172:46`, `205:2466` |
| | Aviso abierto | `181:3349` |
| | Reunión presencial y virtual abiertas | `181:3094`, `181:2839` |
| | Ventanas: editar, cerrar, eliminar, eliminar respuesta, cancelar reunión | `216:45`, `205:2738`, `184:265`, `184:564`, `216:387` |
| Docentes | Foros: mis foros, de directivos, cerrados | `117:726`, `194:341`, `205:1729` |
| | Foro abierto y cerrado | `159:1975`, `205:1104` |
| | Reunión de directivos abierta | `194:2657` |
| | Ventanas: crear, editar, cerrar, eliminar foro, eliminar respuesta | `117:1282`, `194:1543`, `205:69`, `194:1999`, `194:2328` |
| | Mesas interactivas y mesa cerrada | `42:137`, `205:1409` |
| | Ventanas: crear, editar, cerrar, eliminar mesa, eliminar aporte | `79:269`, `194:3788`, `205:397`, `194:4256`, `205:741` |
| Estudiantes | Foros | `211:986` |
| | Foro abierto y cerrado | `158:286`, `211:752` |
| | Mesas interactivas y mesa abierta | `158:363`, `158:440` |

También, lo que E3 dejó para aquí: programar reuniones desde Foros y confirmar asistencia.

Fuera: chat y anuncios (E8), acudientes en las mesas (D7), subir video (D5), editar una respuesta ya enviada, fijar o
destacar foros, y correo para las publicaciones de directivos.

## 2. Diferencias con Figma

| Figma | Qué se hace |
|---|---|
| Las tarjetas dicen "Foro del proyecto", "de reflexión", "creativo" o "de ideas", pero "Crear foro" no pide el tipo | Se agrega "Tipo de foro" al formulario. Con "Del proyecto" aparece el selector de proyecto en lugar de "Asignar a" |
| Las mesas del estudiante dicen "Actividad", "Pregunta" o "Reto", y "Crear mesa" tampoco lo pide | Se agrega "Tipo de mesa" |
| "Asignar a: Un grupo", con "Grado 1" elegido | El selector lista **grados**, como proyectos y eventos. Se conserva el texto "Un grupo" |
| "Toda la comunidad" y un aporte de un acudiente | Estudiantes, docentes y directivos. Los acudientes no entran (D7). Bajo el campo: "Estudiantes y docentes de todos los ciclos" |
| "Subir foto, video o archivo" | "Subir foto o archivo". El video va como enlace de YouTube (D5) |
| "Se borrarán el foro y todas sus respuestas… no se puede deshacer" | Deja de verse para todos, pero queda guardado en la base (sección 3.6). Texto: "El foro y sus respuestas dejarán de verse." |
| Los directivos no tienen cómo ver lo que escriben los estudiantes | Filtro "De estudiantes" en sus Foros (sección 3.3). Sin él, un foro abierto o una mesa no tendría supervisión |
| Solo la reunión presencial tiene "Cancelar reunión" | También la virtual |
| La reunión del docente solo está dibujada como presencial | La virtual lleva además "Unirse" |
| Los contadores "Asistirán", "Sin leer"… son solo números | Al tocarlos se abre la lista de nombres (decisión 4) |
| Los foros del docente no muestran "me gusta"; los del estudiante sí | Los ven los dos. Las publicaciones de directivos no los llevan |
| "Responder" también en una respuesta | Queda bajo la misma respuesta principal: el foro admite un solo nivel |
| Texto naranja, verde o celeste sobre su fondo claro | Las variantes `-strong` o `-ink`, con contraste AA, como en E4 a E6 |
| Íconos de redes al pie | Los del pie común, sin TikTok |

## 3. Reglas de la entrega (hacer esto primero, con sus tests)

### 3.1 Migraciones

Desde `2027_01_01_000610`. Ninguna borra ni cambia filas existentes.

1. **`forum_threads`:** `project_id` pasa a nullable, sin tocar la llave foránea (comprueba en MySQL que sobreviva al
   cambio). Nuevas: `kind` string(20) default `proyecto` (`proyecto`, `abierto`, `mesa`); `category` string(20) nullable
   (`reflexion`, `creativo`, `ideas`, `actividad`, `pregunta`, `reto`); `description` text nullable; `cycle_id` y
   `school_grade_id` nullable con **`restrictOnDelete`** (si se vaciaran, el foro pasaría a ser de todos); `closes_on` date
   nullable; `closed_at` timestamp nullable. Índice `(kind, closes_on)`.
2. **`community_attachments`:** `uuid`, `attachable_type` string(60) y `attachable_id` con índice, `type` string(20)
   (`cover`, `photo`, `document`, `link`), `file_disk` string(20), `file_path`, `original_filename`, `url` string(2000),
   `is_youtube`, `order`. Registra alias cortos con `Relation::morphMap()` (**no** `enforceMorphMap()`: afectaría a los
   permisos y las notificaciones, que guardan el nombre de la clase).
3. **Publicaciones de directivos:**
   - `staff_posts`: `uuid`, `type` string(20) (`publicacion`, `reunion_presencial`, `reunion_virtual`, `aviso`), `title`,
     `message` text, `meeting_date` date, `meeting_time` time, `place`, `meeting_url` string(2000), `closes_on` date,
     `closed_at`, `cancelled_at`, `school_event_id` (nullable, `nullOnDelete`), `created_by_user_id` (`restrictOnDelete`),
     `softDeletes`.
   - `staff_post_replies`: publicación, `parent_reply_id` nullable, `user_id` (`restrictOnDelete`), `content`, `is_hidden`,
     `hidden_at`, `hidden_by_user_id`, `softDeletes`. Mismas columnas de ocultar que `forum_posts`.
   - `staff_post_receipts`: publicación, `user_id`, `read_at`, `attendance` string(10) nullable (`yes`, `no`),
     `answered_at`, con `unique(staff_post_id, user_id)`.

   El plan maestro proponía una sola tabla `staff_post_responses`. Se separan: una persona puede responder muchas veces, pero
   confirma y lee una sola.

**Fotos de una respuesta de foro:** siguen en `forum_post_photos`, con su ruta y sus tests. `community_attachments` guarda
lo nuevo: portadas, material del foro, documentos y links de una respuesta, y todo lo de las publicaciones. Cada clase de
archivo vive en un solo sitio.

### 3.2 Quién ve un foro o una mesa

Un solo lugar: `ForumThreadPolicy::view()`, y el scope `ForumThread::visibleTo(User $user)` con la misma regla. Un test
recorre los mismos casos con los dos y compara.

| Quién | `proyecto` | `abierto` | `mesa` |
|---|---|---|---|
| Estudiante | Si puede ver el proyecto (`ProjectPolicy::view()`) | Si su ciclo o grado está incluido | Igual que `abierto` |
| Docente | Sus proyectos (`viewAsStaff()`) y los que él creó | Los que creó | Todas |
| Con `forums.moderate` | Todos | Todos | Todas |
| Acudiente, secretaría | Como hoy (acudiente, no) | No | No |

- **Estudiante sin grado:** solo lo dirigido a todos los ciclos. Un foro o mesa oculto o eliminado no lo ve nunca.
- **Cambio en los foros de proyecto:** hoy la Policy usa `canAccessProject()`, que no mira si el proyecto está publicado. Con
  una lista general, los títulos de los borradores saldrían a la vista. Por eso pasa a `ProjectPolicy::view()`.
- `ForumPostPolicy` delega en el hilo: ver, responder y dar "me gusta" exigen ver el hilo. Responder y dar "me gusta" exigen
  además que esté abierto, **también para el personal**.
- `hide()`, `update()`, `close()`, `delete()`: el autor si es personal, quien pueda editar el proyecto, o `forums.moderate`. Un
  estudiante no edita ni elimina, aunque haya creado el hilo.
- **Busca todo lo que usa `->project` a partir de un hilo:** Policies, listeners, `ForumReplyReceived`, escritorios, la ruta de
  fotos y las pantallas de `/academia`. Ninguno puede fallar con `project_id` vacío.

### 3.3 Permisos nuevos

En `config/permissions.php`, grupo "Comunidad":

| Permiso | Texto | Quién lo trae |
|---|---|---|
| `forums.create` | Crear foros y mesas interactivas | Docente, rectoría, coordinación |
| `forums.moderate` | Ver y moderar cualquier foro o mesa | Rectoría, coordinación |
| `staff_posts.manage` | Publicar y convocar reuniones para los docentes | Rectoría, coordinación |

- **Supervisión:** los foros sin proyecto y las mesas no salen en `/academia`, que modera por proyecto. Con
  `forums.moderate`, el filtro "De estudiantes" de Foros lista foros y mesas; se abren en la misma pantalla y se puede
  eliminar una respuesta, cerrar o eliminar.
- Cualquier directivo con `staff_posts.manage` edita, cierra o elimina las publicaciones de otro, igual que con los eventos.
- Corre `RolePermissionSeeder` en desarrollo y anótalo para producción. Comprueba que la rectora todavía pueda crear docentes
  y coordinadores (`HasDelegationCeiling`).

### 3.4 Abierto, por cerrar y cerrado

`App\Modules\Community\Support\ClosingState`, para hilos y publicaciones, con `SchoolClock::today()` y `toDateString()`:

| Estado | Cuándo |
|---|---|
| Cerrado | `closed_at` lleno, o `closes_on` anterior a hoy |
| Cierra hoy · Cierra mañana · Cierra en 2 o 3 días | `closes_on` a 0, 1, 2 o 3 días |
| Abierto | Más de 3 días, o sin fecha (los hilos actuales) |
| Cancelada | Solo reuniones, `cancelled_at` lleno. Cuenta como cerrada |

- El último día todavía se puede participar. Se comprueba en la Policy **y** en la Action que guarda.
- **Cerrar** llena `closed_at`. **Ampliar fecha** pide una fecha de hoy en adelante y vacía `closed_at`.
- **Mesas:** máximo 7 días contados desde hoy, al crear, editar y ampliar. En la base y en la ventana, no solo en el texto.

### 3.5 Crear, editar y responder

- `CreateForumThreadAction` cambia a `execute(User $creator, array $data, ?Project $project = null)`; ajusta los dos sitios
  que la usan. Nuevas: `UpdateForumThreadAction`, `CloseForumThreadAction`, `ExtendForumThreadAction`,
  `DeleteForumThreadAction`, con sus eventos.
- Nombre, descripción, tipo y fecha de cierre son obligatorios en el portal. Un hilo creado en `/academia`, o por un
  estudiante dentro del proyecto, sigue sin pedirlos.
- **Del proyecto:** la audiencia es la del proyecto; `cycle_id` y `school_grade_id` quedan vacíos. Selector opcional "Fase o
  actividad", con la nota "Si eliges una, participar cuenta en el avance": así funciona hoy la fórmula y no cambia (D2).
- El tipo y el proyecto no se cambian al editar. La audiencia sí.
- **Responder:** `CreateForumPostAction` recibe además documentos y links. Hasta 4 adjuntos por respuesta entre todos, 8 MB por
  foto y 10 MB por documento (`ValidDocumentUpload`). Producción tiene 2,44 GB en total. Todo en la misma transacción; si
  falla, se borran los archivos nuevos del disco.
- **Links:** solo `http` y `https`, con `rel="noopener noreferrer nofollow"` y **el dominio a la vista**, porque los abren
  niños. YouTube se ve dentro de la página.
- El límite de 10 mensajes por minuto pasa a un solo contador por persona para foros, mesas y publicaciones.
- Una respuesta puede ir sin texto si lleva un adjunto.

### 3.6 Eliminar

- **Una respuesta o un aporte:** se ocultan con `HideCommunityContentAction`, que ya guarda quién y cuándo. Con ella dejan de
  verse sus respuestas.
- **Un foro, mesa o publicación:** `SoftDeletes`. Los archivos se conservan, pero su ruta responde 404.
- **No se borra nada de la base:** si hay un caso de convivencia, el colegio debe poder revisar qué se escribió.
- **El avance no baja por eliminar un foro:** `forumParticipationsInPhase()` y `lastForumPostAt()` cuentan también los hilos
  eliminados (`withTrashed()`). Las respuestas ocultas siguen sin contar.

### 3.7 Avance y avisos

- **Solo cuentan los estudiantes.** `RecordForumPostCreated`, `Liked` y `Unliked` registran hoy a cualquiera que publique. Como
  hasta ahora solo lo hacían estudiantes, no se notaba; en esta entrega un docente que responde quedaría con avance de
  estudiante. Salen temprano si el autor no tiene el rol `student`.
- Sin proyecto: se guarda el `learning_event` con `project_id` nulo y **no** se recalcula el avance.

| Aviso | A quién | Cómo |
|---|---|---|
| Actividad en un foro | Autor del foro y del proyecto, si son personal y no quien escribe | Campanita. **Uno por foro mientras siga sin leer** (`TODO.md` #24). En mesas, no: serían decenas |
| Respuesta a lo que escribiste | Autor de la respuesta principal | Campanita. Con correo solo en foros y solo a estudiantes, como hoy |
| Publicación o aviso nuevo | Docentes activos | Campanita |
| Reunión nueva, cambiada, cancelada y recordatorio | Docentes activos | **Los del calendario**, que ya existen (3.8) |

- "Actividad en un foro" pasa de formato Filament a una notificación propia `forum_activity` con `action_url`. Actualiza
  `TODO.md` #23 y #24.
- `ForumReplyReceived` enlaza a la ruta nueva. Los avisos guardados con la ruta vieja siguen funcionando (sección 5).
- Agrega `forum_activity` y `staff_post_published` a la categoría `forum` de `NotificationBell`.
- **Un foro nuevo no avisa a los estudiantes:** en los ciclos 1 y 2 el aviso le llegaría al acudiente, que no puede entrar.
  Sale en su escritorio.

### 3.8 Publicaciones y reuniones

Actions `CreateStaffPostAction`, `UpdateStaffPostAction`, `CloseStaffPostAction`, `ExtendStaffPostAction`,
`CancelStaffMeetingAction`, `DeleteStaffPostAction`, `ReplyToStaffPostAction`, `AnswerMeetingAction` y
`MarkStaffPostReadAction`.

- **Quién las ve:** docentes activos y quien tenga `staff_posts.manage`. Estudiantes, acudientes y secretaría, no. Responden los
  mismos mientras esté abierta.
- **Una reunión crea su evento** con `CreateSchoolEventAction`, en la misma transacción: tipo `reunion`, solo docentes, `place`
  con el lugar o el enlace. Así sale en el calendario y en los recordatorios del día anterior.
- **Un solo aviso por cada cosa:** de la reunión avisa el calendario, no la publicación. `SchoolEvent` gana la relación
  `staffPost()` y, si existe, `SchoolEventNotification::actionUrl()` lleva a la reunión, donde se confirma.
- **Cambiar título, fecha, hora o lugar** actualiza el evento con `UpdateSchoolEventAction`. Si cambia la fecha o la hora, las
  confirmaciones se vacían: quien dijo que sí lo dijo para otro día.
- **Cancelar o eliminar** una reunión que no ha pasado elimina su evento con `DeleteSchoolEventAction`, que ya avisa a los
  docentes. Cancelada, no se puede ampliar ni editar.
- **El evento no se toca desde el calendario:** `SchoolEventPolicy::update()` y `delete()` devuelven `false` si tiene una
  reunión, y el detalle muestra "Ver la reunión".
- **Fechas:** la reunión, de hoy en adelante. "Pueden participar hasta" es obligatoria; en una reunión viene con la fecha de la
  reunión y no puede ser posterior.
- **Enlace de la reunión:** `https` obligatorio. Solo lo recibe quien puede ver la publicación.
- **Lectura y asistencia:** abrir un aviso lo marca leído; no cuenta quien lo publicó. Confirmar o decir "No puedo asistir" se
  puede cambiar hasta el cierre. Solo responde quien tiene el rol `teacher`.
- **Contadores:** sobre los docentes activos de hoy. "Sin responder" y "Sin leer" son el resto. Una consulta, sin N+1.

`UserHasCommunityContentAction` suma publicaciones y respuestas: sin eso, eliminar a esa persona en `/admin` daría un error de
base de datos en lugar del mensaje.

## 4. Base visual

- Reutiliza `breadcrumb`, `card`, `modal`, `button`, `option-chip`, `listbox`, `status-chip`, `search-input`, `empty-state`,
  `avatar`, `dropzone` y `file-preview`, que abre fotos, PDF y YouTube dentro de la página. `photo-field` no: es para fotos
  de perfil.
- **Nuevos, compartidos por foros, mesas y publicaciones:**
  - `thread-card`: tarjeta de dos columnas con cuadro de color o portada, etiqueta, título, descripción corta, fecha, estado,
    respuestas y botón.
  - `thread-list`: columna izquierda con buscador y elementos.
  - `thread-header`: cuadro, etiquetas, título, descripción completa, material, fecha y botones.
  - `reply`: respuesta con foto, nombre, hora, texto, adjuntos, "me gusta", responder y eliminar. Variante más oscura para el
    personal, con el rol junto al nombre ("Docente", "Directivo").
  - `reply-box`: caja de escribir con foto, video, link y archivo. En publicaciones, solo foto y archivo.
- `Support\ForumKinds` y `Support\StaffPostTypes` con texto, ícono y tono de cada tipo. Nada de textos sueltos por vista.
  Figma usa dos colores para "Foro del proyecto": usa celeste en la tarjeta **y** en el foro abierto; reflexión, lila.
- **Íconos:** megáfono, candado, lugar, personas y burbuja. Revisa `icon.blade.php` antes de descargar.
- **Móvil:** la lista y el foro no caben juntos. Por debajo de 1024 px se ve solo el foro, y la ruta de arriba ("Foros") vuelve
  a la lista. Tarjetas en una columna y botones de 44 px.
- La caja de escribir es un `textarea` que crece, con etiqueta para lectores de pantalla. Los mensajes nuevos se anuncian con
  `aria-live="polite"`. Los "me gusta" usan `aria-pressed` y dicen cuántos hay.

## 5. Pantallas

| Ruta | Nombre | Componente |
|---|---|---|
| `/foros` | `portal.forums` | `Livewire\Community\ForumIndex` |
| `/foros/{thread:uuid}` | `portal.forums.show` | `ForumShow` |
| `/foros/directivos/{post:uuid}` | `portal.staff-posts.show` | `StaffPostShow` |
| `/foros/adjuntos/{attachment:uuid}` | `community.attachments.show` | archivo privado |
| `/mesas` | `portal.tables` | `TableIndex` |
| `/mesas/{thread:uuid}` | `portal.tables.show` | `ForumShow`, en modo mesa |
| `/mis-proyectos/{project:uuid}/foro/{thread:uuid}` | `student.forum.show` | Redirige a `portal.forums.show` |

- Middleware `auth` y `expire-delivered-session`. `/foros` y `/mesas` responden 403 a acudientes y secretaría.
- Una mesa abierta con la ruta de foros, o al revés, redirige a la suya.
- La ruta vieja no cambia: hay avisos y correos que enlazan a ella. `Student\ForumThreadShow` se retira con su vista, y sus tests
  pasan a `ForumShow` **sin perder ninguno**, sobre todo los de otro ciclo y otro hilo.
- Adjuntos con `SandboxPrivateFileResponse` y `SafeDownloadName`; la Policy es la de lo que contiene el archivo.
- Como en las entregas anteriores: uuid en propiedades `#[Locked]`, sin modelos `User` públicos, y la Policy en cada acción. Las
  respuestas no tienen uuid: su id llega del navegador, así que se busca **siempre** dentro del hilo abierto.

### 5.1 Foros

- **Estudiante:** píldoras "Todos", "En los que participo" y "Cerrados", en la URL. "Todos" son los abiertos. Botón "Participar",
  o "Ver foro" si cerró.
- **Docente:** "Mis foros", "De directivos" y "Cerrados" (los suyos). Botón "Crear foro". "Mis foros" incluye los que abrieron
  estudiantes en sus proyectos, con el nombre del autor.
- **Directivo:** el formulario "Publica para los docentes" arriba y las píldoras de Figma más "De estudiantes". Los campos
  cambian con el tipo sin perder lo escrito. La portada y los adjuntos se agregan en "Editar", como en Figma.
- 12 por página, primero los que cierran antes y luego los de actividad más reciente. El número de respuestas no cuenta las
  ocultas.
- **Foro abierto:** la lista de la izquierda usa el mismo filtro del que se viene. Muestra las últimas 30 respuestas
  principales, con "Ver anteriores". Se actualiza al publicar y al volver a la pestaña, sin `wire:poll`.
- **Nombres:** nombre y, en foros de varios grados y en mesas, el ciclo. La foto de un estudiante solo sale si
  `UserPolicy::viewPhoto()` lo permite; si no, sus iniciales.
- **Cerrado:** "Este foro ya cerró. Puedes leer las respuestas." en lugar de la caja. Los "me gusta" se ven, sin botón.
- Texto siempre escapado, conservando los saltos de línea.

### 5.2 Publicaciones

- El botón de la tarjeta cambia según el tipo: Unirse, Confirmar, Leer aviso, Participar; "Ver foro" al cerrar. **"Unirse" abre
  el enlace en otra pestaña**; el título de la tarjeta abre la reunión. El directivo ve "Ver" en lugar de "Confirmar".
- El docente ve si ya respondió: "Confirmaste tu asistencia", con "Cambiar".
- Ventanas de editar, cerrar, eliminar y cancelar como Figma.

### 5.3 Mesas

- **Estudiante:** lista de una columna con portada, tipo, título, descripción, docente, audiencia y número de aportes.
- **Docente:** `/mesas` muestra la lista a la izquierda y abre la primera mesa abierta; en móvil, solo la lista. Botones de
  editar, cerrar y eliminar solo en las suyas o con `forums.moderate`.
- Textos de mesa: "Aportes de la comunidad", "Escribe tu aporte", "Enviar", "Esta mesa ya cerró. Puedes leer los aportes."
- Sin mesas: "Todavía no hay mesas abiertas" y, para quien puede, "Crear mesa interactiva".

## 6. Menú y accesos

- "Aula Cocreativa", primero "Foros" y luego lo que ya hay. Directivos: Foros. Docentes: Foros y Mesas interactivas.
  Estudiantes: Foros, Chat, Mesas interactivas y Galería. El ítem de chats privados usa hoy el ícono `forum`: cámbialo para
  que no se repita.
- `student.forum.*` sale del activo de "Mis proyectos".
- **Escritorios:** el bloque "Foros" del estudiante y del docente pasa a `visibleTo()`, solo abiertos y sin mesas, con "Ver
  todos". El del directivo muestra las dos últimas publicaciones.
- **Proyecto del estudiante:** la lista de foros sigue ahí y enlaza a la ruta nueva.
- `/academia` conserva sus dos pestañas de foro.

## 7. Privacidad

- Un estudiante no lee, responde, da "me gusta" ni descarga nada de otro ciclo o grado, aunque conozca la dirección.
- Un estudiante o acudiente no llega a una publicación de directivos, su enlace de reunión ni sus adjuntos.
- Un docente no ve los foros abiertos de otro docente.
- Lo oculto y lo eliminado no salen en listas, contadores, buscador, escritorios ni avisos.
- El aviso de una respuesta no llega si el destinatario ya no puede ver el foro.
- Los nombres de quienes confirman o leen solo los ven los directivos.

## 8. Tests

- **Visibilidad:** la tabla de 3.2 completa, Policy contra scope, con `project_id` vacío, grado, ciclo, todos, sin grado,
  proyecto en borrador, oculto y eliminado.
- **Los de foro que ya existen siguen pasando** sin cambiar lo que comprueban, salvo la ruta y el formato del aviso al docente.
- **Cierre:** hoy, mañana, 3 días y cerrado a mano; 11 p. m. en Colombia; ampliar; 7 días en mesas; publicar en uno cerrado
  llamando directo a la Action.
- **Respuestas:** id de otro hilo al responder, ocultar y dar "me gusta"; límite de adjuntos; documento falso; link `javascript:`.
- **Avance:** un docente que publica no crea `learning_event`; un foro sin proyecto no recalcula; eliminar un foro no baja el
  avance.
- **Avisos:** uno por foro sin leer; ninguno en mesas al autor; correo solo a estudiantes en foros; un solo aviso por reunión.
- **Reuniones:** crea el evento, lo mueve, vacía confirmaciones, lo cancela; no se edita desde el calendario; si falla el evento,
  no queda la publicación.
- **Permisos:** cada acción con quien puede y quien no. Un docente no publica para docentes ni modera lo ajeno.
- **Archivos:** adjunto de un foro de otro ciclo, 403; de uno eliminado, 404.
- **Consultas:** las listas no crecen en consultas con el número de foros.

Un solo conjunto de tests a la vez: comparten `liceo_innovarte_testing`.

## 9. Orden de trabajo

Un commit por paso, con sus tests en verde:

1. Plan y `fase-1-roles.md`.
2. Migraciones, modelos, fábricas y permisos.
3. Policies, `visibleTo()`, `ClosingState`, avance y avisos (3.2 a 3.4, 3.6 y 3.7). **Corre toda la carpeta `Community`,
   `Communication`, `Tracking` y `Student` antes de seguir.**
4. Actions de foros y adjuntos (3.5).
5. Pantallas de foros: estudiante, docente, ruta vieja, menú y escritorios.
6. Publicaciones y reuniones: Actions, evento y avisos (3.8).
7. Pantallas de publicaciones y calendario. **Aquí se puede cortar.**
8. Mesas interactivas.
9. Revisión en navegador a 320, 390, 768, 1100, 1440 y 1920 px con la base de pruebas y el correo en `array`; suite completa,
   `npm run build`, `TODO.md` y PR.

Para la revisión en navegador **no uses el `.env` de desarrollo**: su correo es real.

## 10. Decisiones

Confirmadas por Diego el 2027-01-01. No volver a preguntarlas.

| # | Pregunta | Decisión |
|---|---|---|
| 1 | ¿Rectoría y coordinación ven y moderan los foros y mesas de estudiantes? Figma no lo dibuja | Sí, con el filtro "De estudiantes" |
| 2 | ¿"Eliminar" borra de verdad? | No: deja de verse, pero queda guardado por si hay un caso de convivencia |
| 3 | ¿Los estudiantes pueden seguir abriendo foros dentro de un proyecto, como hoy? Figma solo los muestra respondiendo | Sí, solo dentro del proyecto. En Foros no tienen "Crear" |
| 4 | ¿Los directivos ven el nombre de quién confirmó o leyó, o solo el número? | También los nombres |
| 5 | ¿Los estudiantes pueden pegar links en foros y mesas? Los ven otros niños | Sí, como en Figma, con el dominio a la vista |
| 6 | ¿Los acudientes participan en las mesas? (D7) | No en esta fase |

## 11. Criterios de aceptación

- [ ] Los de la sección 6 de `fase-1-roles.md`.
- [ ] Un docente crea un foro para un grado: lo ve un estudiante de ese grado y no uno de otro del mismo ciclo.
- [ ] Un foro o mesa se cierra solo al pasar su fecha, sin depender del cron.
- [ ] Nada falla con un foro sin proyecto: avisos, avance, escritorios, `/academia` y eliminar un usuario.
- [ ] Una reunión sale en el calendario del docente, le llega un solo aviso y puede confirmar desde él.
- [ ] Rectoría puede encontrar y retirar un aporte de cualquier mesa.
- [ ] Un enlace guardado a la ruta vieja de un foro sigue abriendo.
- [ ] El PR dice qué correr en producción: las tres migraciones y `RolePermissionSeeder`.
