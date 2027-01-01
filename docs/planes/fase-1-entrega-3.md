# Fase 1 · Entrega 3 — Calendario escolar y eventos

Directivos y docentes crean, editan y eliminan eventos. Estudiantes y acudientes los ven en su calendario.
Un evento puede durar uno o varios días y dirigirse a todo el colegio o a ciclos y grados concretos.

- **Rama:** `feat/fase-1-eventos` desde `main` (`d614ade` o posterior). Un PR, sin fusionar. No tocar `deploy`.
- **Leer primero:** secciones 2, 3 y 4 de `fase-1-roles.md` y la sección 7 de `fase-1-entrega-2.md` (calendario actual).
- **Skills:** `livewire-components`, `permissions-conventions`, `migration-conventions`, `testing-standards` y
  `figma:figma-design-to-code` (esta última, antes de `get_design_context`).
- **Figma:** `fileKey = jaM56T0PktVaiRKUWDVpND`. Solo hay diseño de 1440 px. Los frames completos son muy
  largos: pide el nodo de la ventana o del bloque (columna "Nodo útil"), no el frame.
- **Base de datos:** dos migraciones que no borran nada. Nunca `migrate:fresh` ni `migrate:rollback`
  (aunque el skill de migraciones lo sugiera para probar `down()`).

## 1. Alcance

| Pantalla | Frame directivos | Frame docentes | Nodo útil | Componente |
|---|---|---|---|---|
| Calendario escolar | `167:46` | `115:581` | `168:46` | `Shared\SchoolCalendar` (nuevo) |
| Crear evento (ventana) | `171:182` | `189:904` | `171:434` | `Staff\EventForm` (nuevo) |
| Editar evento (ventana) | `181:924` | `189:1999` | `181:1176` | el mismo |
| Evento creado (ventana) | no existe | `189:1296` | `189:1592` | `Shared\SchoolCalendar` |
| Ver evento (ventana) | `181:1309` | `189:1624` | `181:1563` | parcial compartido |
| Eliminar evento (ventana) | `216:695` | `216:983` | `216:955` | `Shared\SchoolCalendar` |
| Fecha sin eventos (ventana) | `195:493` | `195:126` | `195:747` | `Shared\SchoolCalendar` |

| Pantalla | Frame | Nodo útil | Componente |
|---|---|---|---|
| Acudiente: calendario | `212:45` | `212:234`, `212:263` | `Shared\SchoolCalendar` |
| Acudiente: ver evento | `213:638` | `213:853` | parcial compartido |
| Estudiante: calendario con eventos | `37:1714` | `209:257`, `209:316` | `Student\MyCalendar` |
| Estudiante: tareas y eventos de un día | `209:319` | `209:624` | `Student\MyCalendar` |
| Estudiante: ver evento | `213:282` | `213:555` | parcial compartido |

Además, porque dependen de los eventos: la tarjeta "Calendario escolar" de los escritorios de directivos
(`165:46`) y docentes (`39:2075`), y los avisos de la campanita.

Todo vive en una sola URL, **`/calendario`**, para los cuatro roles. La URL no cambia.

Fuera de esta entrega: programar reuniones y confirmar asistencia (E7), página "Notificaciones" completa,
agenda estudiantil.

## 2. Diferencias con Figma

| Figma | Qué se hace |
|---|---|
| "Subir foto, video o archivo" | **"Subir foto o archivo"**. El video va como enlace de YouTube en "O pega un link" (decisión D5) |
| Eliminar evento (docentes): "Se borrarán el foro y todas sus respuestas" | Es un texto copiado de foros. Se usa el de directivos: "El evento saldrá del calendario de todas las personas invitadas. Esta acción no se puede deshacer." |
| Eliminar evento: ícono de chat junto al nombre | Ícono de calendario |
| Evento creado: "les llegó una notificación a quienes participan" | "Ya aparece en el calendario y enviamos un aviso a quienes participan." Los avisos salen por cola, pueden tardar un minuto |
| "Evento creado" solo está en docentes | También para directivos |
| "Aquí va la foto, el diseño o el video" | Es un marcador. Si no hay foto ni video, el recuadro no aparece |
| Un día con varios eventos | Figma no lo muestra. Se abre una ventana con la lista del día (sección 6.3) |
| "Editar" en todos los eventos | Solo en los que esa persona puede editar |
| Ver evento, chip "Reunión" con texto rojo | `x-portal.status-chip`, con texto oscuro como en el resto del portal |
| Título de la página de directivos editar: "Título" | "Calendario escolar" |
| Buscador del encabezado, TikTok y menús de módulos futuros | Siguen sin aparecer, como en E1 |
| Un evento tiene una sola fecha | Casilla "Dura varios días" con fecha de fin (decisión de Diego). Sin marcarla, el formulario queda como en Figma |
| "¿Quiénes participan?" sin grados | Además se eligen ciclos o grados (decisión de Diego) |
| No hay avisos de cambios | Aviso al cambiar la fecha u hora y al eliminar (decisión de Diego) |
| Mini calendario del acudiente | Deja de marcar las entregas y marca eventos, igual que la página a la que lleva. Las entregas siguen en su tarjeta "Entregas pendientes" |

### Colores: cambian según quién mira

No es un error: así está en Figma, y cada rol ve su propia explicación. Se guarda siempre el mismo `type`.

| `type` | Directivos y docentes | Acudiente | Estudiante |
|---|---|---|---|
| `reunion` | Rojo · "Reunión" · Con docentes o familias | Rojo · "Reunión" · Reuniones con familias | Azul · "Fecha especial" · Eventos y fechas del colegio |
| `actividad` | Naranja · "Actividad" · De toda la institución | **Azul** · "Fecha especial" · Celebraciones, salidas y actividades | Azul (igual) |
| `fecha_clave` | Verde · "Fecha clave" · Entregas y cierres | **Naranja** · "Calendario académico" · Periodos, entregas de informes y cierres | Azul (igual) |

Orden de la explicación: directivos y docentes `reunion, actividad, fecha_clave`; acudiente `fecha_clave, actividad, reunion`.

Esta tabla va en **un solo sitio**: `App\Modules\Community\Support\SchoolEventPresentation::for(string $roleKey)`,
que devuelve por tipo `label`, `help`, `dot` (clase) y `tone` (de `status-chip`). `$roleKey` es el de
`PortalNavigation::roleKey()`. Las clases deben estar escritas completas (Tailwind no ve clases armadas con
variables) y Tailwind debe leer ese archivo: si está fuera de sus fuentes, deja las clases en la vista Blade.

## 3. Reglas de la entrega (hacer esto primero, con sus tests)

### 3.1 Tabla `school_events`

Migración `2027_01_01_000500_create_school_events_table`. Modelo `App\Modules\Community\Models\SchoolEvent`
(`HasUuids` sobre `uuid`, `SoftDeletes`, factory).

| Columna | Tipo | Nota |
|---|---|---|
| `id`, `uuid` | | `uuid` único |
| `created_by_user_id` | FK `users`, nullable, `nullOnDelete` | |
| `title` | `string(150)` | |
| `type` | `string(20)` | `reunion`, `actividad`, `fecha_clave` |
| `start_date`, `end_date` | `date` | En un evento de un día, iguales |
| `start_time`, `end_time` | `time`, nullable | Sin hora = todo el día. En varios días es el horario de cada día |
| `place` | `string(191)`, nullable | Lugar **o** enlace |
| `description` | `text`, nullable | |
| `for_teachers`, `for_families`, `for_students` | `boolean`, default `false` | "¿Quiénes participan?" |
| `file_type` | `string(10)`, nullable | `photo` o `document` |
| `file_disk`, `file_path`, `original_filename` | `string(30)`, `string(191)`, `string(191)`, nullable | Un archivo por evento |
| `link_url` | `text`, nullable | Link o video de YouTube |
| `reminded_at` | `timestamp`, nullable | Marca del recordatorio (3.6) |
| timestamps, `deleted_at` | | |

Índice: `(start_date, end_date)`.

En la misma migración, `school_event_grade` (`school_event_id` y `school_grade_id`, ambas FK con borrado en cascada,
únicas en pareja). **Sin filas = todos los grados.** Relación `SchoolEvent::grades()`.

**Cambios frente al plan maestro** (ya corregido ahí):
- **Tres columnas y una tabla de grados en vez de `school_event_audiences`.** Los roles van en columnas. Los ciclos
  no se guardan: elegir un ciclo marca sus grados.
- Los grados solo limitan a **familias y estudiantes**. Los docentes todavía no tienen grados asignados (llega en E5),
  así que un evento marcado para docentes les llega a todos.
- **Fecha y hora separadas en vez de inicio y fin.** La app trabaja en UTC (`config/app.php`) y Colombia es UTC-5.
  Un evento "a las 6 p. m." es una hora de reloj del colegio: se guarda y se muestra tal cual, **sin convertir**.

### 3.2 "Hoy" en Colombia

Con UTC, desde las 7 p. m. la app cree que ya es mañana. Para este módulo:
- Nueva clave `'timezone' => 'America/Bogota'` en `config/innovartec.php`.
- `SchoolEvent::today(): CarbonImmutable` devuelve el inicio del día en esa zona. **Cuidado al comparar:** las fechas
  salen de la base como medianoche UTC. Compara textos `Y-m-d`, o crea las dos fechas en la misma zona antes de restar.
- Se usa en: día resaltado del calendario, mes inicial, "Faltan N días", validación de la fecha y recordatorio.

No cambies `config('app.timezone')` ni las fechas de las entregas: afecta a todo el sistema. Anótalo en `TODO.md` (#37).

Textos del modelo (métodos, con tests):
- `countdownLabel()`: "Ya pasó" (terminó), "Es hoy", "En curso" (varios días, desde el primero hasta el último),
  "Es mañana", "Faltan N días".
- `dateLabel()`: "13 de enero", "13 al 17 de enero", "28 de enero al 3 de febrero". Si cruza de año, con los dos años.
- `timeLabel()`: "Todo el día", "8:00 a. m.", "8:00 a. m. a 10:00 a. m.". En varios días y con hora, agrega "cada día".
- `participantsLabel()`: "Docentes", "Estudiantes y familias", "Docentes, familias y estudiantes". Con grados, los nombra
  después de familias y estudiantes: "Familias y estudiantes de Conceptual", "Docentes · Familias de 3° de Primaria y
  5° de Primaria". Si los grados completan un ciclo, dice el nombre del ciclo.
- `summary()`: `timeLabel · place · participantsLabel`, sin los vacíos. Si `place` es un enlace, dice "En línea".
- `placeIsUrl()`: verdadero solo con `http://` o `https://`.

### 3.3 Permisos

En `config/permissions.php`, área **Comunidad**:

| Permiso | Etiqueta | rector | coordinator | teacher |
|---|---|---|---|---|
| `events.create` | Crear eventos del calendario escolar | ✓ | ✓ | ✓ |
| `events.update.own` | Editar y eliminar eventos propios | | | ✓ |
| `events.update.all` | Editar y eliminar cualquier evento | ✓ | ✓ | |

`super_admin` los recibe por `*`. `secretary`, estudiantes y acudientes, no. No agregues `events.` a
`admin_panel_permission_prefixes`: daría acceso a `/admin`.

**Cómo llegan a los roles que ya existen:** migración `2027_01_01_000510_add_school_event_permissions`.
Crea los tres con `Permission::firstOrCreate` y usa `givePermissionTo` en los roles de la tabla **que ya existan**
(si no existen, los salta: en los tests los crea el seeder después). Al final, limpia la caché de permisos de Spatie.
No uses `RolePermissionSeeder` para esto: hace `syncPermissions` y quitaría ajustes hechos a mano en los roles.

### 3.4 Quién ve qué

`App\Modules\Community\Policies\SchoolEventPolicy`, registrada en `AppServiceProvider`:

| | Regla |
|---|---|
| `view` | Con `events.create` o `events.update.all`: todos. Si no: docente → `for_teachers`; acudiente → `for_families` y sin grados o con el grado de algún hijo; estudiante → `for_students` y sin grados o con su grado. Cualquier otro caso, no |
| `create` | `events.create` |
| `update`, `delete` | `events.update.all`, o `events.update.own` y es su autor |

Scope `SchoolEvent::visibleTo(User $user)` con la misma regla para los listados. Un test compara el scope con la
Policy para cada rol, para que no se separen.

El acudiente **no** ve un evento marcado solo para estudiantes, aunque su hijo sea de ciclo 1 o 2. Así el colegio
puede preparar una sorpresa, y quien crea el evento decide marcando "Familias".

Un estudiante sin grado asignado solo ve los eventos para todos los grados. Un acudiente con varios hijos ve juntos
los eventos de todos; la etiqueta de participantes dice de qué grados es cada uno.

### 3.5 Actions y eventos de dominio

En `app/Modules/Community/Actions`. La autorización la hace el componente con la Policy **en cada acción**, no solo al montar.

- `CreateSchoolEventAction::execute(User $author, array $data, ?UploadedFile $file = null): SchoolEvent`
- `UpdateSchoolEventAction::execute(User $actor, SchoolEvent $event, array $data, ?UploadedFile $file = null, bool $removeFile = false): SchoolEvent`
- `DeleteSchoolEventAction::execute(User $actor, SchoolEvent $event): void` — `SoftDeletes`; el archivo se conserva.

`$data` lleva `end_date` y `grade_ids` opcionales: sin ellos, un día y todos los grados. Si no participan familias ni
estudiantes, los grados se vacían.
- `ListSchoolEventsAction::execute(User $user, CarbonInterface $from, CarbonInterface $to): Collection` — visibles para
  ese usuario que **se cruzan** con el rango (`start_date <= $to` y `end_date >= $from`), por fecha de inicio y hora (sin hora primero). La usan el calendario, `MyCalendar` y los cuatro escritorios.

Crear y editar comparten el guardado del archivo:
- Foto: disco `local`, carpeta `school-events`, y `CompressUploadedImageAction` como en `SubmissionAttachment`.
- Documento: disco `local`, misma carpeta, `original_filename` con el nombre del cliente.
- Al reemplazar o quitar el archivo, el anterior se borra del disco **después** de guardar bien el cambio.
- Si cambia `start_date`, `reminded_at` vuelve a `null`.

Eventos de dominio: `SchoolEventCreated`, `SchoolEventRescheduled`, `SchoolEventUpdated`, `SchoolEventDeleted`, con el
evento y quien hizo el cambio. `SchoolEventRescheduled` sale además de `Updated` cuando cambia alguna fecha u hora.
No generan `learning_events`: no son actividad del estudiante.

E7 llamará a `CreateSchoolEventAction` al programar una reunión: no le pongas nada propio del formulario.

### 3.6 Avisos

Solo en la campanita, **sin correo**: un evento para familias y estudiantes serían cientos de correos a la vez.

`App\Modules\Communication\Actions\ResolveSchoolEventRecipientsAction`: usuarios con `is_active` de los roles marcados
(`teacher`, `parent`, `student`), sin repetidos y sin quien hizo la acción. Con grados: solo los estudiantes de esos
grados y los acudientes con algún hijo en ellos. En cambios y cancelaciones se suma el autor del evento si lo hizo otra
persona.

| Aviso | Cuándo | `data->type` | Texto |
|---|---|---|---|
| `SchoolEventAnnounced` | Al crear | `school_event_created` | **Nuevo evento: {título}** / fecha y hora |
| `SchoolEventMoved` | Al cambiar fecha u hora | `school_event_updated` | **Cambió de fecha: {título}** / "Ahora: " fecha y hora |
| `SchoolEventCancelled` | Al eliminar | `school_event_cancelled` | **Se canceló: {título}** / "Era el " fecha |
| `SchoolEventReminder` | 2 días antes de empezar | `school_event_reminder` | **Se acerca: {título}** / "Faltan 2 días" · fecha y hora |

- Canal `database`. `data` lleva `title`, `date_label`, `time_label` y `action_url` = `/calendario?evento={uuid}`
  (`/calendario` en la cancelación).
- Los cambios y cancelaciones **solo se avisan si el evento no había terminado** antes del cambio.
- Los listeners (`NotifySchoolEventParticipants`, `NotifySchoolEventRescheduled`, `NotifySchoolEventCancelled`) son los que
  van a la cola (`ShouldQueue`, después del commit), y las notificaciones **no**: así un evento es un trabajo y no
  quinientos. Envían en bloques (`chunk`). Los dos primeros no hacen nada si el evento ya fue eliminado; el de
  cancelación trabaja con el evento eliminado.
- Agregar participantes al editar no envía "Nuevo evento": lo ven en el calendario y les llega el recordatorio.
- Recordatorio: `SendSchoolEventRemindersAction` + comando, en `routes/console.php` a las 07:00 junto al de entregas.
  Busca eventos con `start_date` = hoy (Colombia) + 2 y `reminded_at` nulo, avisa y lo marca. Correrlo dos veces no repite avisos.
- `NotificationBell`: agrega los cuatro tipos a `CATEGORIES['dates']`, sus `@case` en la vista, y muestra el filtro
  "Fechas" también al personal.

En local, `QUEUE_CONNECTION=database`: para ver el aviso hay que correr `php artisan queue:work --stop-when-empty`.

### 3.7 Archivo del evento

`GET /calendario/eventos/{event:uuid}/archivo`, nombre `events.file`, con `auth`, `expire-delivered-session` y
`SandboxPrivateFileResponse`. `Gate::authorize('view', $event)`; 404 si no tiene archivo. Foto: `response()`.
Documento: `download()` con `SafeDownloadName`. Agrégala a `PrivateFileSandboxHeaderTest`.

## 4. Archivos de interfaz

**Ruta.** `/calendario` sale del grupo `role:student` y queda así:

```php
Route::get('/calendario', CalendarPage::class)
    ->middleware(['auth', 'expire-delivered-session', 'role:student|parent|teacher|rector|coordinator'])
    ->name('portal.calendar');
```

El nombre `student.calendar` desaparece. Se usa en `config/portal.php`, `student-dashboard.blade.php`,
`PortalDesktopTest` y `MyCalendarTest`.

**Componentes Livewire**

| Archivo | Qué hace |
|---|---|
| `Shared\CalendarPage` | Página. Elige `student.my-calendar` o `shared.school-calendar` según el rol, igual que `PortalHome`. Layout `layouts.portal`, `max-w-[1010px]` |
| `Shared\SchoolCalendar` | Directivos, docentes y acudientes: mes, lista, ventanas de ver, día, creado y eliminar |
| `Shared\Concerns\NavigatesMonths` | Trait sacado de `MyCalendar`: `year`, `month`, `previousMonth`, `nextMonth`, `monthStart` |
| `Shared\Concerns\ShowsSchoolEvent` | Trait: `#[Url(as: 'evento')] $eventUuid`, `openEvent`, `closeEvent` y el evento autorizado |
| `Staff\EventForm` | Crear y editar, con `WithFileUploads`. Se monta al abrir la ventana y avisa con `event-saved` (uuid y si es nuevo) |
| `Student\MyCalendar` | Ya existe: usa los dos traits y suma los eventos |

`ShowsSchoolEvent`: al entrar con `?evento=`, el calendario se coloca en el mes de ese evento. Si no existe, fue
eliminado o no lo puede ver, se muestra el mismo aviso en los tres casos, "Este evento ya no está disponible.",
con el calendario debajo. Nunca 404 ni 403: los avisos viejos de la campanita apuntan ahí.

**Componentes Blade** (`resources/views/components/portal/`)

| Archivo | Qué hace |
|---|---|
| `month-calendar` | Tarjeta del mes sacada de `my-calendar.blade.php`: navegación, días y cuadrícula. Recibe `monthStart`, `today`, `marks` (fecha → lista de puntos y texto accesible) y `clickable` (`marked` o `all`) |
| `color-legend` | "¿Qué significan los colores?". Recibe la lista de punto, título y ayuda |
| `event-row` | Fila de evento. Recibe el evento, su presentación, y si muestra fecha, chip y botón Editar |
| `mini-calendar` | Ya existe: pasa de `dates` a `marks` (fecha → puntos de color y texto) |
| `button` | Ya existe: variantes nuevas `danger` (fondo `innov-red`, texto blanco) y `danger-outline` (borde y texto `innov-red`) |

Parcial `livewire/shared/partials/event-details.blade.php`: la ventana "Ver evento" de los cuatro roles.

**Íconos nuevos** en `public/images/innovartec/portal/`, descargados de Figma: `clock` (`171:140`), `location`
(`171:157`), `pencil` (`181:1262`), `plus` (`168:48`). Los demás ya están: `calendar`, `link`, `user`, `image`,
`trash`, `check`, `left`, `right`.

**Color nuevo** en `app.css`: `--color-innov-green-pale: #f3fadf` (aviso de "Evento creado").

**Menú** (`config/portal.php`): "Calendario escolar", primero en Comunidad, para directivos y docentes; "Calendario",
primero, para acudientes. Ícono `calendar`, ruta `portal.calendar`.

## 5. Calendario de directivos, docentes y acudientes

De arriba abajo, separación de 21 px:

1. **Título.** "Calendario escolar" (personal) o "Calendario" (acudiente), 20 px extrabold. A la derecha, solo con
   permiso de crear, botón primario "Crear evento" con ícono `plus` de 16 px, 16 px, `px-5 py-[5px]`.
2. **Mes** (`month-calendar`). Borde `innov-ink`, radio 10, `px-[27px] py-[30px]`, separación 17.
   - "Anterior" y "Siguiente": fondo `innov-title`, texto blanco de 12 px, `px-6 py-[9px]`, radio 40. Hoy son solo
     texto: se corrigen aquí y quedan iguales para el estudiante.
   - Días de la semana: fondo `innov-line`, radio 5, `py-2`, 14 px.
   - Celda: 84 px de alto, `px-[9px] py-2`, radio 5, borde `innov-line`; hoy, fondo `innov-lilac`. Puntos de 16 px, uno por
     tipo presente, no uno por evento. Un evento de varios días marca **cada día** que cubre.
3. **Colores** (`color-legend`). Fondo `innov-purple-soft`, borde `innov-purple`, radio 10, `px-[23px] py-4`. Título en
   `innov-ink`. Tres tarjetas blancas en fila con borde `innov-ink`, radio 10, `px-3 py-2`, punto de 32 px. Título 20 px y
   ayuda 16 px (acudiente: 18 y 14).
4. **Lista del mes.** "Actividades de {mes}" (personal) o "Fechas de {mes}" (acudiente), 20 px, `innov-purple`, en la misma
   caja lila, `px-[27px] py-5`, separación 12. Filas `event-row`.
   - Vacía: "No hay eventos este mes."

**Fila de evento:** blanca, borde `innov-ink`, radio 10, `px-3.5 py-2.5`, separación 14. Punto de 16 px, `dateLabel()`
(20 px, `innov-purple`; un rango puede ir en dos líneas), nombre (20 px) y `summary()` (16 px), botones a la derecha.
- Personal: "Ver evento" (primario, 12 px) y "Editar" (secundario, 12 px) si la Policy lo permite.
- Acudiente: solo "Ver evento" de 16 px; fecha y nombre de 18 px, con 120 px para la fecha.

**Al tocar un día:**

| | Sin eventos | Un evento | Varios |
|---|---|---|---|
| Puede crear | Ventana "Fecha sin eventos" | Ver evento | Ventana del día |
| Acudiente | No se puede tocar | Ver evento | Ventana del día |

## 6. Ventanas

Todas con `x-portal.modal` (ya trae medidas y cierre). Solo una abierta a la vez. En las acciones, los botones van a la
derecha, tamaño `md`, separación 12.

### 6.1 Crear y editar (`max-w-[720px]`, ícono `calendar`)

Etiquetas de 16 px extrabold. Campos: borde `innov-muted`, radio 10, `px-3.5 py-[9px]`, 16 px; ícono de 18 px en `innov-purple`.

| Campo | Detalle | Reglas |
|---|---|---|
| Nombre del evento * | "Escribe el nombre del evento" | obligatorio, máx. 150 |
| Tipo de evento * | Tres opciones tipo píldora con punto de 14 px. Elegida: fondo `innov-lilac`, borde y texto `innov-purple` | obligatorio, uno de los tres |
| Fecha * · Hora de inicio · Hora de fin | Tres columnas. `<input type="date">` y `type="time"` nativos | fecha de inicio obligatoria, hoy o después; al editar, solo si cambió. La hora de fin exige hora de inicio y ser posterior |
| Dura varios días | Casilla bajo la fila anterior, sin marcar. Al marcarla aparecen "Fecha de inicio" y "Fecha de fin" en una fila y las horas en otra, con la ayuda "El horario se repite cada día." | fecha de fin obligatoria, igual o posterior al inicio, máximo 366 días después. Sin marcar, `end_date` = inicio |
| Lugar o enlace | "Escribe el lugar o pega el enlace" | máx. 191 |
| ¿Quiénes participan? * | Docentes, Familias, Estudiantes: píldoras de selección múltiple con `check` de 14 px | al menos una |
| ¿De qué grados? | Solo si hay Familias o Estudiantes. "Todo el colegio" (por defecto) o "Elegir ciclos o grados" (ver abajo) | si elige, al menos un grado; grados existentes y activos (al editar se conservan los que ya tenía) |
| Descripción | 90 px de alto, "Cuenta de qué se trata el evento" | máx. 2000 |
| Foto, video, archivo o link | Dos columnas: subir y pegar link | ver abajo |

- Las píldoras son `radio` y `checkbox` reales con `sr-only` y foco visible, dentro de `fieldset` y `legend`. El nombre
  siempre va junto al color.
- **Elegir grados:** una fila por ciclo, en su orden: píldora del ciclo y, a su lado, las de sus grados. La del ciclo marca
  o desmarca todos sus grados y queda marcada solo si están todos. Mismo estilo de píldora, con su `fieldset`. Si participan
  también docentes, la ayuda dice "Los grados limitan a familias y estudiantes; los docentes reciben todos."
- Al crear, nada viene marcado (Figma muestra Reunión y Docentes solo como ejemplo de estado elegido). Desde "Fecha sin
  eventos", la fecha llega puesta.
- **Subir:** borde discontinuo `innov-purple`, fondo `innov-drop`, ícono `image`, "Subir foto o archivo". Con archivo:
  fondo `innov-purple-soft`, borde continuo, nombre recortado y botón para quitarlo ("Quitar archivo").
  - Foto: `image`, máx. 8192 KB. Documento: PDF, Word, Excel o PowerPoint con `ValidDocumentUpload`, máx. 10240 KB. SVG no.
  - Progreso y error de subida como en `evidence-show.blade.php`.
- **Link:** `url:http,https`, máx. 2000, "O pega un link". Ayuda: "Si es un video, usa un enlace de YouTube."
- Acciones: "Cancelar" (secundario) y "Crear evento" o "Guardar cambios" (primario), desactivado mientras guarda o sube.
- Errores en español, bajo cada campo, con `role="alert"`.

Al crear se cierra y aparece "Evento creado". Al guardar cambios se cierra y vuelve a "Ver evento". Si la fecha es de otro
mes, el calendario va a ese mes.

### 6.2 Ver evento (`max-w-[620px]`, ícono `calendar`, título = nombre)

1. Chips: tipo con la etiqueta de ese rol, y `countdownLabel()` en naranja (gris si ya pasó).
2. Foto: alto 220 px, ancho completo, radio 10, `object-contain` sobre `innov-lilac`, `alt` con el nombre del evento. O
   `x-youtube-embed` si el link es de YouTube. Con las dos cosas, primero la foto. Sin ninguna, no hay recuadro.
3. Datos con ícono de 24 px, título extrabold y valor de 16 px:
   - Fecha ("Miércoles 13 de enero de 2027", o "Del 13 al 17 de enero de 2027") y Hora, en dos columnas.
   - Lugar o enlace: enlace si `placeIsUrl()`.
   - Link, en `innov-purple`, si existe y no es de YouTube.
   - Archivo, con ícono `doc` y su nombre, si es un documento.
   - Participan.
   - Un dato vacío no aparece.
4. Descripción, respetando los saltos de línea. Siempre escapada.
5. Acciones: "Eliminar evento" (`danger-outline`, ícono `trash`) y "Editar" (secundario, ícono `pencil`) si la Policy lo
   permite, y "Listo" (primario). Estudiantes y acudientes: solo "Listo".

Los enlaces externos abren en otra pestaña con `rel="noopener noreferrer"`.

### 6.3 Las demás (`max-w-[560px]`)

- **Fecha sin eventos.** Título "14 de enero". Caja `innov-bg`, radio 10, `px-6 py-7`, centrada: `calendar` de 56 px, "No hay
  eventos en esta fecha" (20 px) y "Puedes crear uno para este día." Acciones: "Cerrar" y "Crear evento". Si el día ya
  pasó, sin esa segunda frase ni el botón de crear.
- **Varios eventos en un día.** `max-w-[720px]`. Título "Miércoles 13 de enero", filas `event-row` sin fecha y "Listo". Con
  permiso y si el día no ha pasado, también "Crear evento".
- **Al guardar cambios de fecha u hora,** "Ver evento" muestra arriba "Enviamos un aviso a quienes participan."
- **Evento creado.** Ícono `check` verde, "Tu evento quedó creado". Tarjeta con borde `innov-ink`, `px-4 py-3`: cuadro de
  56 px `innov-lilac`, radio 14, con `calendar`; nombre (20 px) y fecha, hora y lugar. Aviso `innov-green-pale` con borde
  `innov-green`. Acciones: "Ver evento" y "Listo".
- **Eliminar.** Ícono `trash` rojo, "¿Eliminar este evento?". La misma tarjeta con fecha y hora. Aviso `innov-red-soft` con
  borde `innov-red`: "El evento saldrá del calendario de todas las personas invitadas y les enviaremos un aviso. Esta acción
  no se puede deshacer." (si el evento ya terminó, sin lo del aviso). Acciones: "Cancelar" (vuelve a Ver evento) y
  "Sí, eliminar" (`danger`).

## 7. Calendario del estudiante

`MyCalendar` conserva todo lo de E2 y suma:

- **Cuadrícula:** punto `innov-blue` en los días con evento, después de los de tareas. Un día solo con eventos también se
  puede tocar.
- **Colores:** quinta tarjeta "Fecha especial · Eventos y fechas del colegio". En escritorio van 3 arriba y 2 abajo.
- **"Fechas especiales de {mes}"**, debajo de "Mis tareas por entregar": filas `event-row` con chip "Fecha especial"
  (tono `blue`) y "Ver evento" de 16 px. Si no hay, el bloque no aparece.
- **Ventana del día:** "Tareas de este día" y "Fechas especiales", cada una solo si tiene algo. "Ver evento" cierra esta
  ventana y abre el evento.
- El texto accesible del día suma los eventos: "13 de enero: 1 inmediata y 1 fecha especial".

## 8. Escritorios

- **Directivos y docentes:** tarjeta "Calendario escolar", la primera de la cuadrícula, con `mini-calendar` y "Ver más".
- **Estudiante:** el mini calendario suma los eventos en azul a las entregas en naranja.
- **Acudiente:** el mini calendario marca eventos con sus colores, y la tarjeta gana "Ver más".
- `mini-calendar`: usa `SchoolEvent::today()` y dice en texto oculto qué hay cada día ("tiene entrega", "tiene evento").

## 9. Otros tamaños

- **Menos de 640 px:** explicación de colores en una columna; fila de evento apilada, con botones a todo el ancho y 44 px de
  alto; formulario en una columna; en la cuadrícula, celdas de 52 px y puntos de 8 px, como hoy.
- **640 a 1023 px:** fecha y horas en tres columnas; colores en tres columnas si caben, si no en una.
- El título y "Crear evento" bajan de línea si no caben. Sin desplazamiento horizontal entre 320 y 1920 px, tampoco con un
  nombre de 150 letras ni con un enlace largo.

## 10. Tests

PHPUnit con `RefreshDatabase`, como los que ya existen. Fecha fija con `travelTo`.

**`Community/SchoolEventPolicyTest`**
- Estudiante, acudiente y docente sin permisos ven solo lo marcado para su rol. Secretaría, nada.
- El docente edita y elimina lo suyo, no lo ajeno. Rectoría y coordinación, todo.
- Con grados: el estudiante de otro grado y el acudiente sin hijos en esos grados no lo ven. El acudiente con un hijo
  dentro y otro fuera, sí. Un estudiante sin grado solo ve los de todos.
- El scope `visibleTo` y la Policy dan lo mismo para cada rol.

**`Community/SchoolEventActionsTest`**
- Crear guarda los datos y los grados y dispara `SchoolEventCreated`. Editar reinicia `reminded_at` solo si cambia la fecha
  de inicio, y dispara `SchoolEventRescheduled` solo si cambia alguna fecha u hora.
- Un evento de varios días aparece en cada mes que toca, incluido uno que empieza antes y termina después.
- Reemplazar y quitar el archivo borra el anterior del disco. La foto queda comprimida.
- Eliminar lo saca del calendario y conserva la fila.

**`Community/SchoolEventLabelsTest`**
- Cada texto de 3.2. "Hoy" a las 8 p. m. de Colombia (01:00 UTC del día siguiente) sigue siendo hoy, y "Faltan 2 días"
  da 2 a esa hora.
- Rangos de fechas y de grados, también cuando completan un ciclo.

**`Shared/SchoolCalendarTest`**
- Invitado → login. Secretaría → 403. Los otros cuatro roles → 200, cada uno con su título y sus colores.
- El docente no ve tareas de estudiantes. El acudiente no ve "Crear evento", "Editar" ni "Eliminar evento".
- Un acudiente o estudiante que llama a mano a las acciones de editar o eliminar, o monta `EventForm`, recibe 403. Un docente
  que intenta guardar un evento ajeno, también.
- `?evento=` abre el evento en su mes. Eliminado, inexistente o ajeno: mismo aviso, sin decir cuál.
- Día vacío, con uno y con varios. Cambiar de mes. Un evento de varios días marca todos sus días.
- Un nombre con `<script>` sale escapado. Un `place` con `javascript:` no se vuelve enlace.

**`Staff/EventFormTest`** (carpeta nueva)
- Crear con lo mínimo y con todo. Cada regla de 6.1, con su mensaje en español.
- SVG, `.exe` renombrado y documento con macros: rechazados.
- Editar un evento que ya pasó sin tocar la fecha: permitido. Uno en curso admite cambiar la fecha de fin.
- Fecha de fin anterior al inicio, y "Elegir grados" sin elegir ninguno: rechazados.

**`Communication/SchoolEventNotificationsTest`**
- Llega solo a los roles y grados marcados y activos, sin quien hizo la acción ni repetidos. Ningún correo.
- Cambiar la fecha o la hora y eliminar avisan; cambiar solo el nombre o la descripción, no. De un evento terminado, nada.
- Si un directivo cambia el evento de un docente, al docente le llega.
- El recordatorio sale 2 días antes, una sola vez, y otra vez si cambia la fecha. Un evento eliminado no avisa.
- La campanita muestra los dos textos, los filtra en "Fechas" y lleva al evento.

**Los que cambian**
- `MyCalendarTest`: nombre de la ruta. `test_teacher_cannot_access_the_student_calendar` pasa a comprobar que el docente ve el
  calendario escolar y no el del estudiante. Agregar eventos en la cuadrícula, la lista y la ventana del día.
- `PortalDesktopTest::test_each_role_gets_only_its_own_menu`: ahora los cuatro roles ven `/calendario`.
- `PrivateFileSandboxHeaderTest`: la ruta nueva, con y sin permiso.

**Cómo correrlos:** nunca dos corridas a la vez, comparten la base de pruebas. El equipo tiene poca memoria libre y una
corrida completa en segundo plano ya fue cerrada por el sistema. Corre por carpetas, en primer plano, en dos tandas:
`Unit`, `Assessment`, `Auth`, `Communication`, `Community`, `Identity` / `Institution`, `ParentPortal`, `Project`, `Shared`,
`Staff`, `Student`, `Tracking`.

## 11. Orden de trabajo (un commit por paso)

1. Rama. Commit de este plan y `fase-1-roles.md`.
2. Tablas, modelo, factory, permisos, Policy, scope y textos, con tests.
3. Actions, eventos de dominio, ruta del archivo, con tests.
4. Avisos, recordatorio y campanita, con tests.
5. Traits y componentes Blade sacados de `MyCalendar`, sin cambiar lo que hace. Sus tests pasan antes de seguir.
6. `CalendarPage`, ruta, menú y `SchoolCalendar` con ver evento, para los tres roles.
7. `EventForm`, evento creado y eliminar.
8. Eventos en el calendario del estudiante.
9. Mini calendario y escritorios.
10. `TODO.md`: #34 resuelto en lo de eventos (queda el filtro por proyecto) y #37 nuevo (3.2).
11. `php artisan migrate` en desarrollo (solo agrega), `npm run build`, tests por carpetas y revisión en el navegador con
    sesión real de los cuatro roles, en la base de pruebas.
12. PR contra `main`, sin fusionar, con lo probado y lo que falta.

## 12. Decisiones

### Tomadas por Diego (2026-12-31)

| # | Pregunta | Respuesta | Dónde está |
|---|---|---|---|
| 1 | ¿Un docente puede crear eventos para todo el colegio sin aprobación? | Sí, como en Figma | 3.3 |
| 2 | ¿Un evento puede ser solo para un ciclo o un grado? | Sí, para ciclos o grados concretos | 3.1, 3.4, 6.1 |
| 3 | ¿Se avisa cuando un evento cambia de fecha o se elimina? | Sí | 3.6 |
| 4 | ¿Un evento puede durar varios días? | "Debe ser flexible" | 3.1, 6.1 |

"Flexible" se entiende como: uno o varios días seguidos, con o sin hora. **No** hay eventos que se repitan (cada
semana o cada mes); si hace falta, se planifica aparte.

## 13. Criterios de aceptación

- [ ] Los cuatro roles entran a `/calendario` desde su menú y ven solo lo que les corresponde.
- [ ] Crear, ver, editar y eliminar funcionan para rectoría, coordinación y docentes, con foto, documento y YouTube.
- [ ] Nadie edita ni elimina un evento ajeno sin permiso, tampoco llamando a la acción a mano.
- [ ] Un evento de las 6 p. m. se ve a las 6 p. m. en todas las pantallas, y "hoy" es correcto de noche.
- [ ] Un evento para ciertos ciclos o grados solo lo ven y reciben sus estudiantes y familias.
- [ ] Un evento de varios días aparece en todos sus días y una sola vez en la lista.
- [ ] Los avisos de nuevo, cambio de fecha y cancelación llegan a quienes participan. El de un evento eliminado no da error.
- [ ] El calendario del estudiante conserva todo lo de E2.
- [ ] Las ventanas coinciden con Figma a 1440 px, salvo la sección 2, y se usan con teclado.
- [ ] Sin desplazamiento horizontal entre 320 y 1920 px.
- [ ] Todos los tests pasan, `deploy` no se tocó y no se borró ningún dato.
