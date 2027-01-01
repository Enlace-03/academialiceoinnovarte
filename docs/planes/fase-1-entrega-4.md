# Fase 1 · Entrega 4 — Biblioteca digital, documentos, metas y recursos en PDF

Los cuatro roles consultan la biblioteca. Directivos, docentes y estudiantes suben recursos; lo de un estudiante se
publica cuando alguien del personal lo aprueba. Los directivos mantienen los PDF oficiales: PEI, manual, sistema de
evaluación, metas, ABP, talleres y cátedra.

- **Rama:** `feat/fase-1-biblioteca` desde `main` (`e3a5d98` o posterior). Un PR, sin fusionar. No tocar `deploy`.
- **Leer primero:** secciones 2, 3 y 4 de `fase-1-roles.md` y la sección 3 de `fase-1-entrega-3.md` (mismo patrón de
  permisos, Policy, Actions y archivo).
- **Skills:** `module-generator`, `livewire-components`, `permissions-conventions`, `migration-conventions`,
  `testing-standards` y `figma:figma-design-to-code` (esta última, antes de `get_design_context`).
- **Figma:** `fileKey = jaM56T0PktVaiRKUWDVpND`. Solo hay diseño de 1440 px. Pide el nodo útil, no el frame completo.
- **Base de datos:** dos migraciones que solo agregan. Nunca `migrate:fresh` ni `migrate:rollback` (aunque el skill de
  migraciones lo sugiera para probar `down()`).
- **Es la entrega más grande hasta ahora.** El orden de la sección 11 tiene un corte: si hay que parar, para después
  del paso 7, con la biblioteca completa y funcionando.

## 1. Alcance

### Bloque A: biblioteca (cuatro roles)

El contenido es el mismo para todos; cambian los botones. Se construye una vez, con el frame de directivos.

| Pantalla | Directivos | Docentes | Estudiantes | Acudientes | Nodo útil |
|---|---|---|---|---|---|
| Inicio | `169:1046` | `196:2262` | `211:1780` | `211:4374` | `169:1400` |
| Lista: documentos | `206:2564` | `196:2918` | `211:2303` | `211:4571` | `206:2810` |
| Lista: videos | `206:3208` | `206:45` | `211:3085` | `211:4873` | igual a documentos |
| Lista: canciones | `206:3817` | `206:617` | `211:3382` | `211:5140` | igual a documentos |
| Lista: imágenes | `206:4430` | `206:1143` | `211:3683` | `211:5411` | `206:4676` |
| Lista: links | `206:5054` | `206:1730` | `211:3995` | `211:5693` | igual a documentos |
| Documento abierto | `206:2886` | `196:3737` | `211:2919` | `211:4720` | `206:7404` |
| Video abierto | `206:3547` | `206:277` | `211:3268` | `211:5039` | `206:3791` |
| Canción abierta | `206:4149` | `206:849` | `211:3558` | `211:5299` | `206:4393` |
| Imagen abierta | `206:4781` | `206:1375` | `211:3878` | `211:5589` | `206:5025` |
| Link abierto | `206:5381` | `206:1962` | `211:4166` | `211:5847` | `206:5625` |
| Subir recurso (ventana) | `172:837` | `196:2544` | `211:1995` | no | `172:1074` |
| Editar recurso (ventana) | `206:5655` | `196:3151` | `211:2469` | no | `206:5978` |
| Eliminar recurso (ventana) | `206:6070` | `196:3476` | `211:2728` | no | `206:6393` |

### Bloque B: documentos oficiales

| Pantalla | Frame | Nodo útil |
|---|---|---|
| Subir documento institucional / pedagógico (directivos) | `206:6583`, `206:6912` | `206:6820`, `206:7149` |
| Documento oficial abierto, con Reemplazar y Eliminar (directivos) | `206:7291` | `206:7405` (barra) |
| Reemplazar PDF (directivos) | `171:472` | `171:663` |
| Sistema de evaluación (directivos) | `167:550` | `167:931`, `167:924` |
| Metas, con filtros (directivos, docentes) | `219:413`, `219:707`, `117:248`, `190:255` | `219:936` |
| Meta abierta | `219:1016`, `193:55` | `219:1249` |
| Subir PDF de la meta (directivos) | `219:1330` | `219:1625` |
| Documentos institucionales / pedagógicos (docentes) | `196:45`, `196:471` | `196:198`, `196:624` |
| Documento abierto (docentes) | `196:238`, `196:645` | `196:394` |
| ABP | `160:2131` | `196:1035` |
| Talleres de tiempo libre | `160:2738` | `196:1505` (tarjeta) |
| Cátedra de desarrollo | `160:2912` | `196:1955` |
| PDF de ABP, taller y módulo | `196:1113`, `196:1565`, `196:2029` | igual que documento abierto |

Además, las tarjetas de los escritorios que dependen de esto (sección 8) y los ítems del menú (sección 4.5).

Fuera de esta entrega: "Sistema de evaluación" del docente (rúbricas, E6), crear proyectos en el portal y sus tipos
(E6), docentes asignados por grado (E5) y el buscador del encabezado (E10).

## 2. Diferencias con Figma

| Figma | Qué se hace |
|---|---|
| Se pueden subir videos, verlos en un reproductor propio y descargarlos | Solo enlace de YouTube (D5), con `<x-youtube-embed>`. En vez de "Descargar", "Ver en YouTube" |
| Lo que sube un estudiante aparece de inmediato | Queda "En revisión" hasta que alguien del personal lo aprueba (D6). Figma no dibuja la revisión: sección 6.4 |
| "Subido por: nombre del estudiante", también para las familias | A un acudiente le dice "Estudiante de 5° de Primaria", salvo que sea su hijo. No publicamos nombres de menores a otras familias |
| Vista previa de la página del link, con imagen y título | Ícono y dominio ("colombiaaprende.edu.co"). Para mostrar la imagen, el servidor tendría que visitar direcciones escritas por usuarios: es un riesgo de seguridad |
| Visor para cualquier documento | Solo PDF. Word, Excel y PowerPoint muestran ícono, nombre y "Descargar" |
| Editar recurso permite cambiar el tipo | El tipo se ve pero no cambia. Para otro tipo se sube otro recurso |
| Subir canción no pide intérprete ni letra, pero la canción abierta los muestra | Se agregan al formulario, solo para "Canción" y opcionales |
| Video y Link usan la zona de archivo | Campo "Dirección del video en YouTube" o "Dirección del link" |
| Subir PDF de la meta no pide descripción, pero la tarjeta la muestra | Campo opcional "Descripción breve" |
| ABP, talleres y cátedra no dicen quién sube los PDF | Los directivos, desde la misma página: cada espacio vacío muestra "Subir" (sección 7.3) |
| "Proyectos creados" y "Crear proyecto" en ABP, talleres y cátedra | Solo en ABP y solo a quien puede: llevan a `/academia` hasta E6. En talleres y cátedra se agregan en E6, cuando el proyecto tenga tipo |
| Estudiantes y familias ven siempre ABP, Talleres y Cátedra | Cada tarjeta aparece solo si tiene algo que esa persona puede ver |
| Texto blanco sobre naranja, verde y turquesa; títulos naranja, verde y turquesa | No se leen bien (2,2:1). Se conserva el fondo y el texto va oscuro: sección 4.4 |
| Buscador del encabezado, TikTok y menús de módulos futuros | Siguen sin aparecer |

**Los "campos de pensamiento" de Figma no coinciden.** Metas y cátedra usan *Desarrollo personal y social, Relación con
el ambiente, Participación y ciudadanía, Diversidad y cultura*. La base (`thinking_fields`) y el escritorio del
estudiante, también en Figma, usan *Lenguaje y Comunicación, Pensamiento Matemático, Exploración y Comprensión del Mundo
Natural y Social, Desarrollo Personal y Social*. **No toques `thinking_fields`:** el avance de los estudiantes depende de
ella. La lista de metas y cátedra va aparte, en `config/library.php` (sección 3.2).

## 3. Reglas de la entrega (hacer esto primero, con sus tests)

Módulo nuevo `app/Modules/Library`. Agrégalo al árbol de carpetas de `CLAUDE.md`.

### 3.1 Tabla `library_items`

Migración `2027_01_01_000520_create_library_items_table`. Modelo `LibraryItem` (`HasUuids` sobre `uuid`, `SoftDeletes`,
factory con estados por tipo).

| Columna | Tipo | Nota |
|---|---|---|
| `id`, `uuid` | | `uuid` único |
| `type` | `string(12)` | `documento`, `video`, `cancion`, `imagen`, `link` |
| `section` | `string(20)` | `general`, `institucional`, `pedagogico`, `abp`, `taller`, `catedra`, `meta` |
| `slot` | `string(80)`, nullable, **único** | Espacio fijo que ocupa un PDF oficial (3.2). Vacío en los demás |
| `topic` | `string(40)`, nullable | Solo metas: clave de `library.topics` |
| `cycle_id` | FK `cycles`, nullable, `nullOnDelete` | Metas, ABP, talleres y cátedra. En metas, vacío = todos los ciclos |
| `school_year` | `unsignedSmallInteger`, nullable | Solo metas |
| `title` | `string(150)` | |
| `description` | `text`, nullable | |
| `performer` | `string(150)`, nullable | Canción |
| `lyrics` | `text`, nullable | Canción |
| `url` | `text`, nullable | Video y link |
| `file_disk`, `file_path`, `original_filename`, `mime_type` | `string(30)`, `string(191)`, `string(191)`, `string(100)`, nullable | Siempre disco `local` |
| `file_size` | `unsignedBigInteger`, default 0 | Bytes guardados, después de comprimir |
| `for_teachers`, `for_students`, `for_families` | `boolean`, default `false` | "¿Quiénes pueden verlo?" |
| `created_by_user_id` | FK `users`, nullable, `nullOnDelete` | |
| `author_kind` | `string(12)` | `institucion`, `docente`, `estudiante`. Se guarda al crear: alimenta los filtros |
| `status` | `string(12)`, default `publicado` | `publicado`, `en_revision`, `no_aprobado` |
| `review_note` | `string(300)`, nullable | |
| `reviewed_by_user_id`, `reviewed_at` | FK nullable `nullOnDelete`, `timestamp` nullable | |
| timestamps, `deleted_at` | | |

Índices: `(type, status)`, `section`, `(created_by_user_id, status)`.

Al eliminar, la fila queda con `deleted_at`, `slot` pasa a `null` (para poder subir otro) y **el archivo se borra del
disco**: el hosting tiene 2,44 GB y la ventana ya dice que no se puede deshacer.

### 3.2 Espacios fijos: `config/library.php`

Un PDF oficial ocupa un espacio con clave estable. Así "Ver ABP 2" del ciclo Contextual siempre sabe qué archivo abrir.

| Sección | Claves de `slot` | Visible por defecto para |
|---|---|---|
| `institucional` | `pei`, `manual`, `sie`, `pmi` | Docentes, estudiantes y familias |
| `pedagogico` | `ciclos`, `campos` | Docentes, estudiantes y familias |
| `abp` | `abp:{orden del ciclo}:{1..3}` | Docentes |
| `taller` | `taller:{orden del ciclo}:{1..2}` | Docentes |
| `catedra` | `catedra:{1..4}` | Docentes |
| `meta` | `meta:{topic}:{orden del ciclo o "todos"}:{año}` | Docentes |

El archivo de configuración lleva:
- `slots`: título y descripción de los seis primeros, con los textos de Figma (`196:198`, `196:624`): "PEI" · "Proyecto
  Educativo Institucional", "Manual de convivencia" · "Acuerdos para vivir en comunidad", "Sistema institucional de
  evaluación" · "Cómo se valoran los aprendizajes", "PMI" · "Proyecto de Mejoramiento Institucional", "Ciclos" y "Campos
  de pensamiento".
- `counts`: 3 ABP y 2 talleres por ciclo, 4 módulos.
- `topics`: las cuatro claves con nombre y color: `personal` naranja, `ambiente` verde, `ciudadania` azul, `cultura` teal.
  El módulo N de cátedra usa el tema N.
- `limits` (3.5).

`App\Modules\Library\Support\LibrarySlots` arma y valida las claves; nadie más concatena textos. Los nombres de los ciclos
y sus grados salen de la base, nunca del archivo.

**Cátedra:** el ciclo N muestra los módulos 1 a N (así está en Figma). Son cuatro PDF en total, no diez.

Los directivos también pueden subir documentos institucionales o pedagógicos con otro nombre: `slot` vacío y la sección
correspondiente. Aparecen después de los fijos.

### 3.3 Permisos

En `config/permissions.php`, área nueva **Biblioteca**:

| Permiso | Etiqueta | rector | coordinator | teacher |
|---|---|---|---|---|
| `library.upload` | Subir recursos a la biblioteca | ✓ | ✓ | ✓ |
| `library.review` | Aprobar recursos de estudiantes | ✓ | ✓ | ✓ |
| `library.delete.all` | Eliminar cualquier recurso | ✓ | ✓ | |
| `library.official.manage` | Subir, reemplazar y eliminar documentos oficiales y metas | ✓ | ✓ | |

`super_admin` los recibe por `*`. Migración `2027_01_01_000530_add_library_permissions`, copia del patrón de
`2027_01_01_000510`: `firstOrCreate` + `givePermissionTo`, sin el seeder. No agregues `library.` a
`admin_panel_permission_prefixes`.

Estudiantes y acudientes son roles fijos, sin permisos: se resuelven por rol en la Policy. `secretary` no entra (403),
igual que en el calendario.

### 3.4 Quién ve y quién cambia qué

`LibraryItemPolicy`, registrada en `AppServiceProvider`. "Oficial" = tiene `slot`, o su sección es `institucional`,
`pedagogico` o `meta`.

| | Regla |
|---|---|
| `viewAny` | Estudiante, acudiente o `library.upload` |
| `view` | Su autor, siempre. Con `library.official.manage`, todo. Con `library.review`, todo lo que subió un estudiante. Los demás, solo `publicado` y marcado para su rol |
| `create` | `library.upload`, o estudiante |
| `manageOfficial` | `library.official.manage` |
| `update` | Oficial: `library.official.manage`. El resto: **solo su autor**, también para directivos, como en Figma |
| `delete` | Oficial: `library.official.manage`. El resto: su autor o `library.delete.all` |
| `review` | `library.review`, y el recurso es de un estudiante y está `en_revision` |

- Scope `LibraryItem::visibleTo(User $user)` con la misma regla que `view`. Un test los compara para cada rol.
- Las metas son solo para el personal: se guardan con `for_teachers` y su formulario no pregunta quién las ve.
- Un estudiante ve "En revisión" o "No aprobado" solo en lo suyo.
- Cualquier docente puede aprobar. Cuando E5 asigne docentes a grados se podrá limitar.
- Autorizar **en cada acción** de Livewire, no solo al montar.

`authorLabel(User $viewer)` en el modelo:
- "tú", si es quien mira. Si no, el nombre ("otro directivo" de Figma es un ejemplo).
- Recurso de estudiante visto por un acudiente: "Estudiante de {grado}", salvo que sea su hijo. Sin grado: "un estudiante".
- Autor eliminado: "el colegio".

El nombre real tampoco puede llegar a esa vista por otra vía (atributos del HTML, estado de Livewire, búsqueda por autor).

### 3.5 Archivos y límites

| Tipo | Acepta | Límite personal | Límite estudiante |
|---|---|---|---|
| Documento | pdf, docx, xlsx, pptx con `ValidDocumentUpload` | 10 MB | 5 MB |
| PDF oficial y metas | pdf con `ValidDocumentUpload` | 20 MB | — |
| Imagen | jpg, jpeg, png, webp; `CompressUploadedImageAction` | 8 MB antes de comprimir | igual |
| Canción | mp3 y m4a, con la regla nueva `ValidAudioUpload` | 10 MB | 10 MB |

- **`ValidAudioUpload`** mira el contenido: mp3 empieza con `ID3` o con un marco MPEG (`0xFF` y los tres bits altos del
  segundo byte); m4a tiene `ftyp` en el byte 4 con marca `M4A `, `mp42` o `isom`. `mimes` no basta: `fileinfo` confunde
  algunos mp3 con `application/octet-stream` y m4a con video.
- **Livewire corta en 12 MB.** Crea `config/livewire.php` solo con `temporary_file_upload.rules =>
  ['required', 'file', 'max:20480']`. Comprueba que las demás claves conservan su valor por defecto y que cada formulario
  existente mantiene su propio límite.
- **Tope de la biblioteca:** 1 GB (`limits.total_mb = 1024`). Antes de guardar se suma `file_size` de las filas no
  eliminadas. Si no cabe: "La biblioteca está llena. Elimina recursos que ya no se usen o avisa a rectoría."
- Carpeta `library/` en el disco `local`. `original_filename` conserva el nombre para descargar.
- `url`: solo `http://` o `https://`. En video, además, `YoutubeUrlDetector` debe reconocerlo.
- **En tu equipo WampServer solo acepta 2 MB por archivo** (`upload_max_filesize` en `phpForApache.ini`). Prueba con
  archivos pequeños y no cambies ese archivo: es configuración de Diego. Producción permite 1 GB.

### 3.6 Actions y eventos de dominio

En `app/Modules/Library/Actions`:

- `CreateLibraryItemAction::execute(User $author, array $data, ?UploadedFile $file = null): LibraryItem` — calcula
  `author_kind`; si es estudiante, `en_revision` y sección `general`.
- `UpdateLibraryItemAction::execute(User $actor, LibraryItem $item, array $data, ?UploadedFile $file = null): LibraryItem`
  — si el autor es estudiante, **vuelve a `en_revision`** y limpia la nota. Si no, alguien podría aprobar un archivo y
  que luego lo cambien.
- `SaveOfficialDocumentAction::execute(User $actor, ?string $slot, array $data, UploadedFile $file): LibraryItem` — si el
  espacio ya está ocupado, **reemplaza el archivo en la misma fila**: la URL no cambia. Conserva título, descripción y
  visibilidad si no vienen en `$data`.
- `DeleteLibraryItemAction::execute(User $actor, LibraryItem $item): void`
- `ReviewLibraryItemAction::execute(User $reviewer, LibraryItem $item, bool $approved, ?string $note = null): void` —
  bloquea la fila y falla con un mensaje claro si otra persona ya la revisó.
- `ListLibraryItemsAction::execute(User $user, array $filters): LengthAwarePaginator` — tipo, origen, texto y página.
  Parte de `visibleTo` y deja solo `publicado` y lo propio: lo pendiente de otros va en "Por revisar". 12 por página, del
  más nuevo al más viejo.
- `ResolveLibraryNeighborsAction::execute(User $user, LibraryItem $item): array` — anterior y siguiente del mismo tipo,
  con la misma consulta y orden de la lista.

El archivo anterior se borra del disco **después** de guardar bien el cambio. Si la escritura en la base falla, se borra
el nuevo.

Eventos: `LibraryItemCreated`, `LibraryItemUpdated`, `LibraryItemDeleted`, `LibraryItemReviewed`. No generan
`learning_events`.

**Aviso:** solo uno, en la campanita y sin correo, al estudiante cuando se revisa su recurso. Tipos
`library_item_approved` ("Ya está en la biblioteca: {título}") y `library_item_rejected` ("Tu recurso necesita cambios:
{título}" y la nota). Listener en cola, notificación sin cola, `action_url` al recurso, y su `@case` en la campanita. Al
personal no se le avisa por cada recurso: ve el contador (6.4).

### 3.7 Ruta del archivo

`GET /biblioteca/recurso/{item:uuid}/archivo` → `library.file`, con `auth`, `expire-delivered-session` y
`SandboxPrivateFileResponse`, como `events.file`.

- `Gate::authorize('view', $item)`. Sin archivo, 404.
- `?descargar=1`, o un Office: descarga con `SafeDownloadName::for()`. Lo demás se muestra en línea con el `Content-Type`
  guardado.
- **Usa `response()->file(Storage::disk('local')->path(...))`**, no `$disk->response()`. Solo la primera atiende
  peticiones por partes (`Range`), y sin eso Safari y iPhone no reproducen canciones ni dejan adelantarlas.

## 4. Archivos de interfaz

### 4.1 Rutas (con `auth` y `expire-delivered-session`; autoriza la Policy, no el rol)

| URL | Nombre | Componente |
|---|---|---|
| `/biblioteca` | `portal.library` | `Library\LibraryHome` |
| `/biblioteca/{categoria}` (`documentos`, `videos`, `canciones`, `imagenes`, `links`) | `portal.library.list` | `Library\LibraryList` |
| `/biblioteca/por-revisar` | `portal.library.review` | `Library\ReviewQueue` |
| `/biblioteca/recurso/{item:uuid}` | `portal.library.show` | `Library\LibraryItemShow` |
| `/documentos/{seccion}` (`institucionales`, `pedagogicos`) | `portal.documents` | `Library\OfficialDocuments` |
| `/recursos/{seccion}` (`abp`, `talleres`, `catedra`) | `portal.resources` | `Library\CycleResources` |
| `/metas` y `/metas/{item:uuid}` | `portal.goals`, `portal.goals.show` | `Library\LearningGoals`, `Library\LibraryItemShow` |
| `/sistema-de-evaluacion` | `portal.evaluation` | `Library\EvaluationSystem` |

`{categoria}` y `{seccion}` con `whereIn`. Las rutas fijas van antes que `{categoria}`. Metas: 403 para estudiantes y
acudientes. Sistema de evaluación: exige `library.official.manage`; los demás abren ese PDF desde la biblioteca.

Los componentes van en `app/Livewire/Library`. Ventanas compartidas: `LibraryItemForm` (subir y editar) y
`OfficialDocumentForm` (subir, subir meta y reemplazar).

### 4.2 Componentes Blade nuevos, en `components/portal`

- `pdf-viewer` (sección 5), `audio-player`, `image-viewer`.
- `dropzone`: sácala del formulario de eventos, sin cambiar lo que hace. Borde de 2 px punteado `innov-purple`, fondo
  `innov-drop`, arrastrar y soltar, progreso, error y nombre del archivo. **El `<input type="file">` no puede salir del
  DOM al terminar la carga:** en E3 eso dejaba la subida en 100 % y bloqueaba guardar.
- `option-chip`: botón de opción (tipo de recurso, filtros, quiénes pueden verlo).
- `search-input`, `library-row`, `library-image-card`, `item-details` (ficha bajo el visor), `delete-library-item`.

### 4.3 Íconos e ilustraciones

- Íconos nuevos en `public/images/innovartec/portal`: `music`, `search`, `cloud-upload`, `copy`, `external`, `minus`,
  `prev`, `next`, `flask`, `wrench`, `sprout`, todos en los nodos de la sección 1. **Reutiliza** los 27 que ya existen ahí, y
  para reproducir, pausa, volumen, silencio y pantalla completa, los `video-*.svg` de `public/images/innovartec`.
- Ilustraciones de 240 × 150, recortadas de Figma con `download_assets` sobre el nodo (la imagen original es una lámina
  con muchas), en WebP de 480 × 300 y menos de 60 KB, en `public/images/innovartec/recursos`:
  ABP `196:878` a `196:881` · talleres `196:1346` a `196:1349` · cátedra `196:1798` a `196:1801`.
- Metas: la misma foto para los cuatro temas, `219:1585`, 480 × 364.

### 4.4 Colores con buen contraste

| Color | Fondo suave y borde | Botón relleno | Título sobre fondo suave |
|---|---|---|---|
| Naranja | `orange-soft`, `orange` | `orange`, texto `ink` (6,4:1) | `yellow-ink` (4,6:1) |
| Verde | `green-soft`, `green` | `green`, texto `ink` (6,3:1) | `green-ink` (4,2:1; vale por ser de 24 px) |
| Turquesa | `teal-soft`, `teal` | `teal`, texto `ink` (6,1:1) | `teal-ink` (4,7:1) |
| Azul | `blue-soft`, `blue` | `blue-ink`, texto blanco (5,7:1) | `blue-ink` (4,9:1) |
| Morado | `purple-soft`, `purple` | `purple`, texto blanco (6,3:1) | `purple` |
| Rojo | `red-soft`, `red` | `red`, texto blanco (4,5:1) | — |

En un solo sitio (`Library\Support\LibraryPalette`), con las clases escritas completas para que Tailwind las encuentre.

### 4.5 Menú (`config/portal.php`)

- `sidebar.blade.php`: una sección con `'loose' => true` se dibuja sin línea ni punto, en `ink`. Es "Biblioteca digital" en
  docentes, estudiantes y acudientes. En directivos va dentro de "Atelier".
- Directivos y docentes, en Comunidad: "Metas de aprendizaje" (`trophy`) entre Calendario y Sistema de evaluación.
- "Sistema de evaluación": directivos → `portal.evaluation`; docentes siguen en `RubricResource` hasta E6. Los directivos
  llegan a las rúbricas por "Gestión avanzada".
- Docentes: "Documentos" (Institucionales `file`, Pedagógicos `book`) y "Recursos pedagógicos" (ABP `flask`, Talleres de
  tiempo libre `wrench`, Cátedra de desarrollo `sprout`). "ABP" deja de ir a `/academia`.
- "Galería" pasa al ícono `image`: `book` es ahora la biblioteca.
- El ítem activo debe distinguir el parámetro: `/recursos/abp` y `/recursos/talleres` son la misma ruta.

## 5. Visor de PDF

**Por qué no un `<iframe>`:** los archivos privados salen con `sandbox`, que bloquea el visor de Chrome, y en el celular
casi ningún navegador muestra un PDF incrustado. Quitar el `sandbox` debilitaría la seguridad. Con PDF.js la página lee el
archivo y lo dibuja, y esa protección se queda como está.

- `npm install pdfjs-dist`, versión exacta. Usa la compilación `legacy`, por los celulares viejos.
- `resources/js/pdf-viewer.js`, importado desde `app.js` **solo cuando hay un visor en la página** (`import()` dinámico).
  El resto de páginas no debe pesar más.
- Importa el trabajador con `?worker` (`import PdfWorker from 'pdfjs-dist/legacy/build/pdf.worker.mjs?worker'`) y
  asígnalo a `GlobalWorkerOptions.workerPort`. Con `?url` sale un `.mjs` que Apache puede servir con un tipo equivocado, y
  `nosniff` lo bloquea en producción sin que falle en local.
- Los PDF escaneados pueden necesitar los archivos de `pdfjs-dist/wasm`. Cópialos a `public/vendor/pdfjs/wasm` y pasa
  `wasmUrl`. Prueba con un PDF escaneado de verdad.
- El visor se inicia y se destruye con `wire:navigate` (`destroy()` de Alpine), dentro de `wire:ignore`.

Aspecto (`206:7404`): barra de 59 px con ícono rojo, nombre en 17 px negrita, "Página 1 de 3" en `muted`, −, "100 %", + y
los botones; debajo, fondo `#e6e0ec`, miniaturas de 110 px a la izquierda con la actual en borde morado de 3 px, y las
páginas de hasta 700 px en una columna con desplazamiento propio.

- Zoom de 50 % a 200 % de 25 en 25. 100 % = ajustado al ancho.
- **Dibuja solo las páginas cercanas** (`IntersectionObserver`) y libera las lejanas: un PEI de 150 páginas cerraría el
  navegador de un celular. Reserva el alto de cada página para que no salte.
- "Página N de M" sigue el desplazamiento. Una miniatura lleva a su página. Las miniaturas también son perezosas.
- Capa de texto de PDF.js, para seleccionar y para lectores de pantalla.
- Estados: "Abriendo el documento…", y si falla, "No pudimos mostrar el PDF. Puedes descargarlo." con el botón.
- Botones con `aria-label`; teclado: flechas y RePág/AvPág dentro del visor.
- Menos de 1024 px: sin miniaturas. Menos de 640 px: la barra en dos filas.

Quien administra documentos oficiales ve además "Reemplazar" y el bote de basura, solo en documentos oficiales.

## 6. Biblioteca

### 6.1 Inicio (`169:1400`)

Título "Biblioteca digital" y "Subir recurso" (oculto para acudientes). Buscador de 49 px. Cinco tarjetas de 150 px (ícono
de 40 px, nombre en 20 px, "Ver más"). Cajas blancas con borde `ink`:

1. **Documentos institucionales**: filas de 2 columnas, fondo `#fff6e6`, borde naranja, ícono, nombre y "Abrir".
   "Subir documento" para directivos.
2. **Documentos pedagógicos**: igual, en azul (`#ecf9ff`) e ícono de libro.
3. **Recursos pedagógicos**: ABP, Talleres de tiempo libre y Cátedra de desarrollo, en verde.

Un espacio fijo sin PDF: los directivos lo ven con "Subir PDF" en lugar de "Abrir"; los demás no lo ven. Una caja sin nada
visible no aparece.

**Buscar** (`?q=`, 400 ms de espera, mínimo 2 letras) cambia las cajas por una lista de resultados de todos los tipos, con
la misma fila de 6.2. Busca en título, descripción e intérprete, escapando `%` y `_`. Vacío: "No encontramos recursos con
“…”."

### 6.2 Listas (`206:2810`, `206:4676`)

Ruta "Biblioteca digital › Documentos", buscador, filtros y lista.

- Filtros: Todos · De la institución · De docentes · De estudiantes · Mis recursos. El acudiente no tiene "Mis recursos".
  Van en la URL (`?de=`), para que "atrás" funcione. `aria-pressed` en cada uno.
- Fila de 90 px: cuadro de 56 px del color del tipo, título en 20 px, "Subido por: … · 12 de enero de 2027", y los
  botones. "Editar" y bote de basura según la Policy. Botón principal: "Abrir", "Ver video", "Escuchar".
- Lo propio de un estudiante lleva `status-chip`: "En revisión" (amarillo) o "No aprobado" (rojo), con la nota debajo.
- Imágenes: tarjetas de 3 columnas, miniatura de 150 px con `object-cover`, `loading="lazy"` y el título como `alt`.
- 12 por página y "Ver más". Vacío, según el filtro: "Todavía no hay canciones." / "Todavía no has subido canciones."

### 6.3 Recurso abierto

Ruta con tres niveles, visor y `item-details`: título, "Subido por", descripción (texto escapado, saltos de línea
respetados), sección si no es general, y a la derecha "Descargar". En un recurso propio, también "Editar" y eliminar.

- **Documento:** visor de la sección 5, o ícono y "Descargar" si es Office.
- **Video:** `<x-youtube-embed>` y "Ver en YouTube".
- **Canción** (`206:4394`): portada de 260 px, título en 24 px, intérprete, barra de 8 px verde, tiempos, y anterior,
  reproducir (72 px), siguiente y silencio. Es un `<audio preload="metadata">` con controles propios. La barra es un
  `<input type="range">` con etiqueta: se maneja con teclado. Anterior y siguiente cambian de canción y se desactivan en
  los extremos. No se reproduce sola al abrir. "Letra de la canción" solo si tiene.
- **Imagen** (`206:5026`): recuadro de 560 px con `object-contain` sobre `lilac`; Anterior y Siguiente, zoom de 100 % a
  300 % arrastrable, y pantalla completa (se oculta si el navegador no la tiene, como en iPhone).
- **Link** (`206:5626`): dirección arriba, ícono, dominio en grande; "Copiar link" (avisa "Link copiado") y "Abrir link" con
  `target="_blank" rel="noopener noreferrer"`. Aviso de Figma: "El link se abre en otra pestaña. InnovArTec queda abierto
  en esta."

Un recurso inexistente, eliminado o que esa persona no puede ver: la misma página 404, sin decir cuál fue el motivo.

### 6.4 Revisión de lo que suben los estudiantes (no está en Figma)

- Con `library.review`, encima de las tarjetas del inicio: "3 recursos de estudiantes por revisar" y "Revisar". Sin
  pendientes no aparece.
- `/biblioteca/por-revisar`: filas de 6.2 con el nombre y el grado del estudiante, la fecha y para quiénes lo pidió. Del
  más viejo al más nuevo.
- El recurso se abre en su página, con una franja arriba: "Aprobar y publicar" y "No aprobar". "No aprobar" abre una ventana
  con "¿Qué debe cambiar?" (obligatoria, 300 letras). **Hay que abrirlo para aprobarlo:** la lista no tiene "Aprobar".
- Después pasa al siguiente pendiente, o vuelve a la lista con un aviso.

### 6.5 Subir y editar (`172:1074`, 760 px)

Tipo · archivo o dirección · Título y Sección en dos columnas · Autor e intérprete y Letra (canción) · Descripción ·
¿Quiénes pueden verlo? · Cancelar y "Subir recurso" ("Guardar cambios").

| Campo | Regla |
|---|---|
| Tipo | Obligatorio. Desde una lista viene el de esa lista. Cambiarlo quita el archivo elegido |
| Archivo o dirección | Obligatorio al crear (3.5). Al editar, conserva el actual si no se elige otro |
| Título | Obligatorio, 150 letras. Vacío, se propone el nombre del archivo sin la extensión |
| Sección | Personal: General, ABP, Talleres de tiempo libre, Cátedra de desarrollo. Estudiante: no se muestra, es General |
| Descripción | 1 000 letras |
| Letra | 5 000 letras |
| ¿Quiénes pueden verlo? | Al menos uno. Docentes y Estudiantes vienen marcados, como en Figma |

Un recurso de ABP, taller o cátedra aparece además al final de su página (7.3), en "Más recursos".

Bajo el formulario del estudiante: "Un docente lo revisará antes de publicarlo." Al subirlo: "Lo enviamos a revisión."
Junto al archivo, para todos: "Sube solo material propio o que tengas permiso de compartir."

Mensajes de validación en español, junto a su campo. El botón se desactiva mientras sube el archivo. Al cerrar con cambios
no se pregunta nada, como en eventos.

### 6.6 Eliminar (`206:6393`, 560 px)

Ícono rojo, ficha del recurso, aviso de Figma y "Cancelar" / "Sí, eliminar". Si se elimina desde el recurso abierto, vuelve
a su lista.

## 7. Documentos oficiales

### 7.1 Subir y reemplazar

- **Subir documento institucional o pedagógico** (`206:6820`): solo PDF. "Título" es un campo de texto; la lista de
  sugerencias (`datalist`) ofrece los espacios que siguen vacíos. Si coincide con uno, ocupa ese espacio. Desde un espacio
  vacío, el título viene puesto y no cambia. "Sección" fija. Visibilidad de 3.2.
- **Reemplazar** (`171:663`): "Documento actual" con el nombre, la zona de archivo y el aviso naranja "El PDF nuevo
  reemplazará al actual para toda la institución."
- **Eliminar:** la ventana de 6.6, con "El documento dejará de estar disponible para toda la institución. Esta acción no se
  puede deshacer."

### 7.2 Páginas de documentos (`196:198`) y sistema de evaluación (`167:550`)

- `/documentos/institucionales`: "Documentos que orientan la institución. Los directivos los actualizan." Tarjetas de 2
  columnas y 140 px: cuadro blanco con ícono, título, descripción y "Abrir PDF". Naranja las institucionales, azul las
  pedagógicas.
- Solo lo que tiene PDF y esa persona puede ver. Un directivo ve también los espacios vacíos con "Subir PDF".
- `/sistema-de-evaluacion`: el visor con el espacio `sie` y "Reemplazar PDF" arriba. Es **el mismo documento** que aparece
  en la biblioteca. Vacío: explicación y "Subir PDF".

### 7.3 ABP, talleres y cátedra (`196:1035`, `196:1955`)

Ruta "Recursos pedagógicos › ABP" (la primera parte lleva a la biblioteca), frase de Figma y una tarjeta de 188 px por
ciclo: azul, naranja, verde y turquesa según el orden. Ilustración, etiqueta blanca ("Ciclo 1", o "Ciclo Proyectivo" en
cátedra), título en 24 px, "Grados 0, 1, 2" y, en cátedra, el tema. A la derecha los botones, máximo dos por fila.

- Botón con PDF: "Ver ABP 1". Sin PDF: los directivos ven "Subir ABP 1" con borde punteado; los demás no ven el botón.
- Una tarjeta sin botones para esa persona dice "Todavía no hay PDF".
- ABP: "Proyectos creados" y "Crear proyecto" solo si `ProjectResource` lo permite. Van a `/academia`, sin `wire:navigate`.
- "Más recursos": recursos de esa sección sin `slot`, con la fila de 6.2. Si no hay, no aparece.

### 7.4 Metas (`219:936`)

- Filtros de 69 px: Ciclo (con sus grados), Campo de pensamiento y Año lectivo (los años con metas). Son listas
  desplegables accesibles, no `<select>`: `listbox`, flechas, Escape y clic fuera. Van en la URL.
- **Una tarjeta por PDF**, de 224 px y del color del tema: foto, tema en 24 px, "Todos los ciclos" o "Ciclo Conceptual ·
  2027", "Meta de aprendizaje", la descripción o "El documento completo está en PDF." y "Ver más".
- Sin filtros ni búsqueda, un tema que no tiene ningún PDF muestra su tarjeta con "Todavía no hay PDF". Con filtros, solo
  resultados. Filtrar por un ciclo incluye las metas de "todos los ciclos".
- Orden: tema, año (el más reciente primero), ciclo.
- **Subir PDF** (`219:1625`, 640 px): campo, ciclo (con "Todos los ciclos"), año (el actual, el anterior y el siguiente;
  por defecto el de `InstitutionSetting`), descripción breve y PDF. Si ya existe esa combinación: "Ya hay un PDF para este
  campo, ciclo y año. Si continúas, lo reemplazas." El título se arma solo: "Relación con el ambiente · Conceptual · 2027".

## 8. Escritorios

| Escritorio | Nodo | Tarjeta |
|---|---|---|
| Directivos | `219:1762` | **Metas de aprendizaje**: cuatro temas → `/metas?campo=…` |
| Directivos | `219:1762` | **Sistema de evaluación**: ficha del SIE con "Abrir PDF"; vacía, "Subir PDF" |
| Directivos | `168:551` | **Biblioteca digital**: cinco categorías |
| Docentes | `189:318` | **Metas de aprendizaje**. "Sistema de evaluación" no cambia |
| Docentes | `189:526` | **Documentos**, **Recursos** y **Biblioteca digital**, en tres columnas |
| Estudiante | `208:357` | **Biblioteca digital**, a todo el ancho |
| Acudiente | `213:262` | **Biblioteca digital**, a todo el ancho |

Un solo componente para los enlaces lila (`bg-innov-bg`, como "Rúbricas creadas"). No agregues consultas: son enlaces fijos,
salvo el SIE.

## 9. Otros tamaños

- **Menos de 640 px:** categorías en 2 columnas (la quinta a todo el ancho); filas apiladas, con botones de 44 px; filtros
  en una fila con desplazamiento propio; imágenes en 1 columna; canción con la portada arriba a 180 px; formularios en una
  columna; tarjetas de ciclo y de meta apiladas, con la imagen arriba.
- **640 a 1023 px:** categorías en 3 columnas, imágenes en 2, documentos en 1.
- Títulos de 150 letras y enlaces largos se parten. Sin desplazamiento horizontal entre 320 y 1920 px.

## 10. Tests

PHPUnit con `RefreshDatabase` y `Storage::fake('local')`. Carpeta nueva `tests/Feature/Library`.

**`LibraryItemPolicyTest`**
- Cada regla de 3.4, permitida y negada, para rector, coordinator, teacher, student, parent y secretary.
- Un directivo elimina lo ajeno pero no lo edita. Un docente no elimina lo de otro ni toca un documento oficial.
- `visibleTo` y la Policy dan lo mismo para cada rol, con todos los estados y visibilidades.
- Una meta no la ve un estudiante ni un acudiente, aunque tenga el enlace.

**`LibraryItemActionsTest`**
- Crear cada tipo. Lo de un estudiante queda `en_revision` aunque mande otro estado o sección.
- Editar algo aprobado de un estudiante lo devuelve a revisión.
- Reemplazar conserva la fila y el `uuid`, y borra el archivo anterior. Eliminar libera el `slot`, borra el archivo y
  conserva la fila. Después se puede subir otro al mismo espacio.
- Lleno el tope, no guarda ni deja archivos sueltos.
- Dos revisiones del mismo recurso: la segunda falla.

**`LibraryUploadValidationTest`**
- SVG, HTML renombrado a `.pdf`, documento con macros, `.exe` renombrado a `.mp3`: rechazados. mp3 con y sin `ID3`, y m4a:
  aceptados.
- `javascript:` y `data:` en la dirección; un enlace que no es de YouTube en Video.
- Límites de estudiante y de personal. Los formularios que ya existían conservan el suyo.

**`LibraryFileRouteTest`**
- Invitado, sin permiso, en revisión y eliminado. `Range: bytes=0-99` responde 206. `?descargar=1` y Office descargan.
  Cabecera `sandbox` (agrégala también a `PrivateFileSandboxHeaderTest`).

**`LibraryPagesTest`**
- Cada URL para cada rol, con sus botones y sin los que no le tocan. Secretaría, 403.
- Filtros, búsqueda (con `%`), "Ver más", anterior y siguiente sin saltar a algo que no puede ver.
- **El acudiente no recibe el nombre del estudiante en ninguna parte de la respuesta**, tampoco en el estado de Livewire. Sí
  el de su hijo.
- Llamar a mano a editar, eliminar, aprobar o reemplazar sin permiso: 403.
- Título y descripción con `<script>` salen escapados.

**`OfficialDocumentsTest`**
- Espacios vacíos: visibles solo para directivos. Cátedra: el ciclo 3 muestra los módulos 1, 2 y 3.
- Metas: filtros, reemplazo de la misma combinación, "todos los ciclos" al filtrar por uno.
- El SIE es el mismo en la biblioteca, en Documentos y en Sistema de evaluación.

**`LibraryReviewNotificationTest`**
- Llega solo al autor, sin correo, con el enlace. Nada si el recurso ya se eliminó.

**Los que cambian:** `PortalDesktopTest` (menús y tarjetas de los cuatro roles) y los que esperen que "ABP" lleve a
`/academia`.

**Cómo correrlos:** nunca dos corridas a la vez, comparten la base de pruebas. Por carpetas, en primer plano y en tandas.
Correr tests borra las cuentas sembradas para revisar: siembra después.

## 11. Orden de trabajo (un commit por paso)

1. Rama. Commit de este plan, `fase-1-roles.md` y la línea de `CLAUDE.md`.
2. Tabla, modelo, factory, `config/library.php`, `LibrarySlots`, permisos, Policy y scope, con tests.
3. Actions, `ValidAudioUpload`, `config/livewire.php`, ruta del archivo y aviso, con tests.
4. Íconos, paleta y componentes Blade. Sacar `dropzone` del formulario de eventos: sus tests pasan antes de seguir.
5. Visor de PDF. Pruébalo solo, en escritorio y a 375 px, con un PDF de más de 100 páginas y uno escaneado.
6. Inicio, listas, recurso abierto, subir, editar y eliminar.
7. Revisión de estudiantes, menú "Biblioteca digital" y su tarjeta en los escritorios. **Aquí la biblioteca queda completa.**
8. Documentos oficiales: subir, reemplazar, eliminar, `/documentos` y `/sistema-de-evaluacion`.
9. ABP, talleres y cátedra.
10. Metas.
11. Resto del menú y de los escritorios.
12. `TODO.md`: agregar la biblioteca a las fuentes de fotos de #27, y una entrada nueva con la diferencia entre los dos
    juegos de campos de pensamiento (sección 2).
13. `php artisan migrate` en desarrollo (solo agrega), `npm run build`, tests por carpetas y revisión con sesión real de los
    cuatro roles, en la base de pruebas. YouTube se prueba en `academialiceoinnovarte.test`: en `127.0.0.1` no carga.
14. PR contra `main`, sin fusionar, con lo probado, lo que falta y cuánto pesa `public/build` antes y después.

## 12. Decisiones

Ninguna bloquea el inicio. Si Diego no responde, se usa el valor por defecto.

| # | Pregunta | Por defecto | Dónde está |
|---|---|---|---|
| 1 | ¿Lo que sube un estudiante se revisa antes de publicarse? | Sí. Lo aprueba cualquier docente o directivo | 3.4, 6.4 |
| 2 | ¿Metas y cátedra usan los cuatro temas de Figma o los campos de pensamiento actuales? | Los de Figma, en una lista aparte. Confirmar con Rafa | 2, 3.2 |
| 3 | ¿Las otras familias ven el nombre del estudiante que subió un recurso? | No, solo el grado | 3.4 |
| 4 | ¿Quién sube los PDF de ABP, talleres y cátedra, y quién los ve? | Los suben los directivos y los ven los docentes. Al subir cada uno se puede abrir a estudiantes y familias | 3.2, 7.3 |
| 5 | ¿Cuánto espacio puede usar la biblioteca? | 1 GB de los 2,44 GB del hosting | 3.5 |

## 13. Criterios de aceptación

- [ ] Los cuatro roles entran a la biblioteca desde su menú y ven solo lo que les corresponde.
- [ ] Se sube, abre, edita y elimina cada tipo: documento, video de YouTube, canción, imagen y link.
- [ ] Lo que sube o cambia un estudiante no lo ve nadie más que el personal hasta que se aprueba, tampoco con el enlace.
- [ ] Una familia no puede saber el nombre del estudiante ajeno que subió un recurso.
- [ ] Los directivos suben, reemplazan y eliminan cada documento oficial, y el enlace sigue igual al reemplazar.
- [ ] El visor abre un PDF de más de 100 páginas y uno escaneado, también a 375 px, y los archivos siguen saliendo con
  `sandbox`.
- [ ] Una canción se puede adelantar (el servidor responde por partes).
- [ ] Las páginas sin visor no cargan PDF.js.
- [ ] Las pantallas coinciden con Figma a 1440 px, salvo la sección 2, y se usan con teclado.
- [ ] Sin desplazamiento horizontal entre 320 y 1920 px.
- [ ] Todos los tests pasan, `thinking_fields` no cambió, `deploy` no se tocó y no se borró ningún dato.
