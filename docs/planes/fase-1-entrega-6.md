# Fase 1 · Entrega 6 — Proyectos, entregas, rúbricas y evaluación

El docente crea proyectos con actividades y fechas, revisa las entregas, arma sus rúbricas y evalúa a cada estudiante sin
pasar por `/academia`. El estudiante y su acudiente ven el resultado en las pantallas que ya tienen.

- **Rama:** `feat/fase-1-proyectos-evaluacion` desde `main` (con el PR #7 ya fusionado). Un PR, sin fusionar. No tocar
  `deploy`. Este plan y el cambio de `fase-1-roles.md` van en el primer commit.
- **Leer primero:** secciones 2, 3, 4 y 6 de `fase-1-roles.md`; `TODO.md` #11, #17, #30 y #37; `ProjectPolicy`,
  `ResolveStudentActivitiesAction`, `EvaluateSubmissionAction` y `RegisterSubmissionAction`.
- **Skills:** `abp-domain`, `rubric-evaluation`, `module-generator`, `livewire-components`, `migration-conventions`,
  `permissions-conventions`, `testing-standards` y `figma:figma-design-to-code` (antes de `get_design_context`).
- **Figma:** `fileKey = jaM56T0PktVaiRKUWDVpND`. Solo hay diseño de 1440 px. Pide el nodo útil, no el frame completo.
- **Base de datos:** cuatro migraciones que no borran datos. Nunca `migrate:fresh` ni `migrate:rollback`, aunque el skill
  de migraciones lo sugiera para probar `down()`.
- **Es la entrega más grande de la fase.** Toca avance, calendario, avisos y boletín. La sección 3 va completa, con sus
  tests, antes que las pantallas.
- **Corte:** después del paso 6 de la sección 9. Rúbricas y evaluación ya sirven para los proyectos hechos en `/academia`.
  Si paras ahí, abre el PR y di qué falta.

## 1. Alcance

Todo está diseñado para docentes. Los directivos entran a lo que su permiso permita (sección 6).

| Pantalla | Frame | Nodo útil |
|---|---|---|
| Sistema de evaluación (inicio del docente) | `141:61` | el contenido del frame |
| Rúbricas creadas | `190:923` | el contenido del frame |
| Crear rúbrica (y editar) | `141:253` | `191:200`; tabla en `191:243` |
| Rúbrica abierta | `191:324` | `191:479`; estudiantes en `195:65`, criterios en `191:499` |
| Eliminar rúbrica (ventana) | `191:1404` | la ventana dentro del frame |
| Evaluar: elegir estudiante | `191:583` | el contenido del frame |
| Evaluar estudiante | `141:503` | `191:972`; tabla en `191:984`, valoración en `191:1136` |
| Evaluación guardada | `191:1162` | el contenido del frame |
| Crear proyecto (y editar) | `215:213` | `215:447`: datos `215:100`, material `215:122`, actividades `215:197`, rúbrica `215:207` |
| Proyecto creado (ventana) | `215:1023` | la ventana dentro del frame |
| Proyectos creados | `215:503` | `215:737` |
| Entregas del proyecto | `215:786` | `215:1020` |

También, lo que E2 y E4 dejaron para aquí: filtros por tipo y etiqueta de tipo en "Mis proyectos", portada propia de cada
proyecto, y los enlaces "Proyectos creados" y "Crear proyecto" en ABP, talleres y cátedra.

Fuera: devolver una entrega para corregir (`TODO.md` #17; Figma no lo muestra), equipos y roles, foros (E7), chat (E8),
eliminar o duplicar proyectos, autoevaluación y coevaluación. Siguen en `/academia` los que ya existen.

## 2. Diferencias con Figma

| Figma | Qué se hace |
|---|---|
| "Destacado 100 %, Esperado 75 %…", "Tu calificación se convierte en el porcentaje de avance" y "El estudiante verá un avance de 79 %" | Sin porcentajes (D2, regla 4). El aviso de la rúbrica queda: "Calificas en Sistema de evaluación. El estudiante y su familia ven el nivel de logro." El avance se calcula como hoy |
| "Logro en proceso", "Logro inicio" | Los nombres del catálogo `rubric_levels`: "Logro destacado", "Logro esperado", "En proceso" e "Inicio". En los encabezados de tabla, los cortos de Figma |
| Evaluar estudiante no muestra qué entregó | Se agrega el bloque "Lo que entregó" arriba de la tabla. Sin él habría que evaluar a ciegas |
| Un solo estado por estudiante y rúbrica | La evaluación es por actividad. Si hay más de una, se elige con el selector "Actividad" de "Entregas del proyecto" |
| No dice qué pasa si alguien entregó en clase | "Registrar entrega" para quien está "Sin entregar" (sección 5.3). Los más pequeños no entran solos a la plataforma |
| Grado obligatorio | Se agrega la opción "Todo el ciclo", que es como funcionan los proyectos actuales |
| "Subir foto, video o archivo" | "Subir foto o archivo". El video va en "Pegar un link", como enlace de YouTube (D5) |
| "Selecciona el PDF: ABP 1, ABP 2 o ABP 3" | Los PDF oficiales del tipo y del ciclo elegidos que ya estén subidos. Si no hay, la lista lo dice |
| "¿Eliminar esta rúbrica?… Esta acción no se puede deshacer" | Deja de aparecer, pero los proyectos que la usan la conservan. Se cambia la última frase por "Los proyectos que ya la usan la conservan." |
| Cualquier docente ve "Editar" y "Eliminar" en una rúbrica | Su autor, los directivos y los docentes con un permiso adicional (sección 3.8). Los demás la ven y la usan |
| No avisa antes del cierre | El docente recibe un aviso 3 días y 1 día antes (sección 3.6) |
| Texto blanco sobre naranja, verde y azul | Texto oscuro sobre el mismo fondo, como en E4 y E5 |
| No muestra proyectos viejos | Un proyecto hecho en `/academia` con otra estructura se edita allá (sección 3.5) |

**Organización del proyecto.** Figma solo muestra actividades libres; hoy todo proyecto tiene cuatro fases institucionales. Se
mantienen **las dos opciones** y el docente elige (sección 3.4), hasta que el colegio decida una definitiva (decisión 1).

## 3. Reglas de la entrega (hacer esto primero, con sus tests)

### 3.1 Migraciones

Desde `2027_01_01_000570`. Ninguna borra ni cambia filas, salvo llenar `rubrics.uuid`.

1. **`rubrics`:** `uuid` (agregar nullable, llenar cada fila, luego `unique`), `created_by_user_id` (nullable,
   `nullOnDelete`), `type` string(20), `thinking_field_id`, `cycle_id`, `school_grade_id` (FK, `nullOnDelete`) y `semester`
   tinyint. Todas nullable: las rúbricas actuales no tienen esos datos. "Observaciones" es la columna `description`, que ya
   existe; "Nombre del proyecto" es `name`.
2. **`projects`:** `type` string(20) default `abp`; `structure` string(20) default `fases` (los actuales ya son así); `school_grade_id` nullable con **`restrictOnDelete`** (si se vaciara,
   un proyecto de un grado pasaría a verlo todo el ciclo); `starts_on` y `closes_on` date nullable; `rubric_id` y
   `guide_item_id` (a `library_items`) nullable con `nullOnDelete`; `cover_disk` string(20) y `cover_path` nullable.
3. **Actividades y materiales:**
   - `expected_evidences`: `accepted_formats` JSON nullable (null = todo, como hoy) y `due_date` date nullable con índice.
   - `resources`: `project_id` nullable (`cascadeOnDelete`), `phase_id` pasa a nullable, `url_or_path` a string(2000)
     nullable, y `file_disk`, `file_path`, `original_filename` y `mime_type` nullable. Un recurso cuelga de una fase **o**
     del proyecto, nunca de los dos.
4. **`evaluations` y avisos:**
   - `evaluations`: `overall_level_id` (FK a `rubric_levels`, nullable, `restrictOnDelete`) y `observation` text nullable.
   - `sent_activity_reminders`: evidencia, estudiante, `due_date`, `threshold_days`, `sent_at`, con nombre corto para el
     `unique` de las cuatro primeras. Si la fecha se mueve, se vuelve a avisar.
   - `sent_project_closing_notices`: proyecto, `closes_on`, `threshold_days`, `sent_at`, `unique` de las tres primeras.

### 3.2 Quién ve un proyecto

- `User::canAccessProject()`: además del ciclo, `school_grade_id` vacío **o** igual al grado del estudiante. Con la columna
  vacía el resultado es idéntico al de hoy.
- Scope `Project::forGrade(?SchoolGrade $grade)` con la misma regla; sin grado, no devuelve nada. Un test compara el scope
  con `canAccessProject()` sobre los mismos casos.
- Usa el scope en todos los sitios que hoy filtran por `cycle_id`: `ResolveStudentActivitiesAction`, `MyProjects`,
  `StudentDashboard`, `StudentProfileShow`, `ChildFieldProjects`, `ChildProjects`, `ParentDashboard`, `Gallery`,
  `AggregateThinkingFieldProgressAction`, `RecalculateAllProgressJob`, `RecordChatMessageSent` y
  `PrivateChatThreadsRelationManager`. Antes de cerrar el paso, repite la búsqueda de `cycle_id` en `app/`.
- **Un estudiante de otro grado del mismo ciclo no debe ver el proyecto en ninguna pantalla, foro, galería ni aviso.**

### 3.3 Fecha de una actividad

Un solo lugar la calcula: `App\Modules\Project\Support\ActivityDueDate`.

- Sin `expected_evidences.due_date`: la del `StudentPhaseSchedule`, como hoy.
- Con `due_date`: esa, salvo que el estudiante tenga un `StudentPhaseSchedule` **posterior** (una prórroga personal).
- Así, quien llega después de creado el proyecto también tiene fechas, sin copiar una fila por estudiante.

Pásalo a todos los que leen `end_date`: `ResolveStudentActivitiesAction`, `EvidenceShow`, `WithdrawSubmissionAction`,
`SendSubmissionDeadlineRemindersAction` y `ChildProjectShow` (que además usa `starts_on` si no hay cronograma).
`ResolvePendingEvidencesForStudentAction` parte hoy de los cronogramas: reescríbela sobre `ResolveStudentActivitiesAction`
(deja fuera `delivered` y `graded`) y conserva la forma de lo que devuelve.

**Hora de Colombia** (resuelve `TODO.md` #37 para las entregas): con fecha de cierre, el error de zona horaria dejaría sin
entregar desde las 7 p. m. Mueve `SchoolEvent::today()` a `App\Modules\Shared\Support\SchoolClock::today()` (el modelo
delega en él) y úsalo en los archivos de arriba y en `ProjectActivitySummary`. **Compara siempre con `toDateString()`:** las
fechas guardadas están en UTC, y comparar objetos de zonas distintas daría por vencido el mismo día.

**Recordatorios** (3 y 1 día antes): el comando sigue igual para los cronogramas sin `due_date`. Para las actividades con
`due_date`, recorre a los estudiantes activos con acceso a proyectos publicados cuya fecha **efectiva** sea la buscada y que
no hayan entregado. Un aviso por estudiante y actividad, sin duplicar entre los dos caminos. `SubmissionDeadlineReminder`
pasa a recibir la actividad, el estudiante y la fecha; los textos no cambian.

### 3.4 Crear y editar un proyecto

`CreateProjectWithActivitiesAction` y `UpdateProjectWithActivitiesAction`, cada una en una transacción, con los archivos
nuevos borrados del disco si falla.

- **Cada actividad es una evidencia** con el texto completo, `accepted_formats`, `due_date` y el `rubric_id` del proyecto.
  `type` = `texto` si solo se acepta texto; si no, `archivo`. De qué fase cuelga depende de `projects.structure`:

| `structure` | En el formulario | En la base de datos |
|---|---|---|
| `libre` | "Actividades libres": lista de Figma, tal cual | Una fase por actividad, con el texto recortado a 120 caracteres como nombre. Sin fases institucionales |
| `fases` | "Cuatro fases institucionales": cada actividad lleva además el selector "Fase" | Las cuatro fases de siempre; una fase puede tener varias actividades o ninguna |

- **Quedarse con una sola debe ser un cambio de configuración.** `config/project.php`, `structures`: por cada tipo de
  proyecto, las opciones disponibles y la que viene marcada. Empieza con ABP `['libre', 'fases']` y `libre` marcada;
  talleres y cátedra, solo `libre`. Con una sola opción, el selector no se muestra y los proyectos viejos siguen abriendo.
  Ninguna vista ni Action compara el tipo para decidirlo: preguntan a un `Support\ProjectStructure`.
- El formulario guarda la lista de actividades igual en los dos casos. **La organización no se cambia después de crear**, ni
  el tipo si el nuevo no la admite: habría que mover entregas de fase.
- `ProjectObserver` crea las cuatro fases salvo que `structure` sea `libre`. `/academia`, fábricas y seeders no la indican, así
  que siguen igual. Una fase sin actividades cuenta como completa solo en su propia fila de avance, como hoy.
- **Orden de las fases** (`libre`): `unique(project_id, order)` también cuenta las eliminadas. Una actividad nueva toma el
  máximo `withTrashed()` + 1. El número que ve la gente es la posición en la lista.
- **Año y semestre** salen de la fecha de inicio: el año calendario, y 1 de enero a junio o 2 de julio a diciembre.
- **Queda publicado al crearlo**, como dice la ventana de Figma. Evento `ProjectPublished`, después de la transacción.
  También lo lanza `SetProjectStatusAction` al pasar de borrador a publicado.
- **Aviso:** solo campanita, sin correo, a quienes devuelve `ResolveStudentNotificationRecipientsAction` (el estudiante, o
  sus acudientes en los ciclos 1 y 2). En cola. Un acudiente con dos hijos en el mismo grado recibe uno por hijo.
  Agrega el tipo nuevo a `Livewire\Shared\NotificationBell`.
- **Al editar, con entregas ya empezadas** (incluidos los borradores): no se cambian ciclo ni grado, y no se quita esa
  actividad. Con una evaluación guardada, tampoco la rúbrica. El formulario lo muestra deshabilitado con el motivo, y la
  Action lo vuelve a comprobar con bloqueo.
- Si se agregan o quitan actividades y ya hay avance, despacha `RecalculateStudentProgressJob` para esos estudiantes.
- Quitar una actividad elimina (soft delete) su evidencia y, en `libre`, también su fase. Una fase institucional no se elimina.

### 3.5 Qué se puede editar aquí

`Project::fitsSimpleForm()`, todo a la vez:

- De 1 a 10 evidencias, todas con `due_date` y con la misma rúbrica que el proyecto; ninguna con `alternative_group` ni de
  tipo `participacion_foro`. Máximo un campo de pensamiento.
- En `libre`, una evidencia por fase. En `fases`, las cuatro fases.

Si no cumple, "Editar" lleva a `/academia`: guardarlo aquí perdería datos. Es el caso de los proyectos actuales, y el de uno
creado aquí al que luego le agreguen algo distinto allá.

### 3.6 Fecha de cierre y formatos

- `Project::isClosed()`: `closes_on` anterior a hoy en Colombia. El mismo día todavía se puede entregar. Sin fecha, nunca.
- Cerrado, el estudiante no crea, guarda, entrega ni anula. Va en `SubmissionPolicy` y otra vez en
  `RegisterSubmissionAction` y `WithdrawSubmissionAction`. Sigue pudiendo ver todo. Una entrega `returned` sí se corrige.
- Una actividad vencida en un proyecto abierto se puede entregar tarde, como hoy. El docente reabre moviendo el cierre.
- **Primero se avisa al docente:** 3 días y 1 día antes, `SendProjectClosingNoticesAction` le avisa en la campanita del portal
  al autor: "«El agua que compartimos» cierra el 12 de marzo. Faltan 5 estudiantes por entregar. Después de esa fecha no
  podrán hacerlo." Enlaza a "Entregas del proyecto", con "Editar" a la mano para mover la fecha. Comando diario junto a los
  otros dos; un aviso por fecha y umbral, y otra vez si la fecha cambia. Solo proyectos publicados.
  Quien tiene un borrador cuenta como "falta por entregar", sin decir que existe.
- Si el proyecto se crea o se edita con el cierre a menos de 3 días, no hay aviso de 3 días: el formulario ya lo dice. Bajo
  "Fecha de cierre" va siempre "Después de esta fecha los estudiantes no podrán entregar".
- **Depende del cron `schedule:run`** de producción, que todavía no existe (`TODO.md` #22). Dilo en el PR: sin él, los
  proyectos cerrarían sin avisar.
- **Formatos**, comprobados en el servidor en `RegisterSubmissionAction`, solo cuando entrega el estudiante
  (`require_content`): texto, archivo, foto, video (YouTube) y link. Un link de YouTube vale como video o como link. Los
  adjuntos que ya estaban (`existing_id`) se respetan aunque el docente cambie los formatos después.

### 3.7 Evaluación

`EvaluateSubmissionAction` recibe tres parámetros opcionales al final: `?int $overallLevelId`, `?string $observation` y
`?string $seenSubmittedAt`.

- **Valoración general:** se guarda en `overall_level_id`. Si llega null (como desde `/academia`), queda null y vuelve a
  valer el cálculo: una valoración vieja no puede sobrevivir a criterios nuevos.
- `Evaluation::consolidatedLevel()` devuelve la elegida si existe; si no, la moda de siempre.
- **Nivel del proyecto y boletín:** en `RecalculateStudentProgressAction::dominantQualitativeLevel()` y en
  `GenerateReportCardAction::reportData()`, cada criterio cuenta con
  `COALESCE(evaluations.overall_level_id, evaluation_results.rubric_level_id)`. Las evaluaciones actuales dan lo mismo que
  hoy, y una evaluación no muestra un nivel distinto en cada pantalla. Actualiza `TODO.md` #11 y #30.
- **Observación:** null conserva la que había; cadena vacía la borra. Solo la ve el personal con acceso al proyecto: **no
  sale en ninguna vista, consulta ni aviso del estudiante o del acudiente** (decisión 3). La retroalimentación sí, como hoy.
- **Criterios:** deben pertenecer a la rúbrica de la evidencia, y los niveles existir en el catálogo. Hoy la Action acepta
  cualquier id. Si un test existente usa criterios sueltos, arregla su fábrica, no la regla.
- **Entrega cambiada mientras se evaluaba:** el estudiante puede anular y volver a entregar con la pantalla del docente
  abierta. Si `submitted_at` ya no es el que vio, error: "El estudiante cambió su entrega. Revísala de nuevo antes de
  guardar." Es el mismo caso que se corrigió en la biblioteca.

### 3.8 Rúbricas

- Actions `CreateRubricAction`, `UpdateRubricAction` y `DeleteRubricAction` (soft delete), con sus eventos.
- **Permiso nuevo `rubrics.update.all`** ("Cambiar rúbricas de otros docentes"). Lo traen rectoría y coordinación; **el rol
  docente no**: es un permiso adicional que se da persona por persona.
- `RubricPolicy::update()` y `delete()`: con `rubrics.manage`, el autor o quien tenga ese permiso. Ver y crear no cambian. Una
  rúbrica sin autor la cambia solo quien tiene el permiso. Aplica también en `/academia`.
- **Dónde se da:** casilla "Puede cambiar rúbricas de otros docentes" en agregar y editar docente (`Directory\TeacherForm`),
  desmarcada por defecto y visible solo si quien edita puede otorgarlo. En `/admin` aparece sola en la lista de permisos.
- Nueva `SetTeacherPermissionAction`, que da o quita **un** permiso directo de una lista cerrada. Comprueba `updateTeacher`,
  `canGrantPermissions()` y `assignablePermissionNames()` (regla 8). **No uses `AssignPermissionsAction`:** sincroniza todo y
  borraría los demás permisos directos de esa persona.
- Corre `RolePermissionSeeder` en desarrollo y anótalo para producción. Comprueba que la rectora todavía pueda crear
  docentes y coordinadores (`HasDelegationCeiling`).
- `ExpectedEvidence::rubric()` y `Project::rubric()` con `withTrashed()`: una rúbrica eliminada sigue sirviendo para
  evaluar donde ya se usaba. Las listas y los selectores no la ofrecen.
- **Con evaluaciones guardadas**, se corrigen los textos pero no se agregan ni quitan criterios: cambiaría el sentido de lo
  ya evaluado. Se comprueba en la Action.
- Todos los criterios llevan nombre y los cuatro niveles descritos. De 1 a 10 criterios.

### 3.9 Estudiantes de una actividad

`ListActivityStudentsAction::execute(ExpectedEvidence $evidence)`, única fuente para las tres pantallas que los listan:
estudiantes activos con acceso al proyecto, más los que ya entregaron aunque hayan cambiado de grado, por nombre.

| Estado | Cuándo | Botón |
|---|---|---|
| Por calificar (en "Entregas", "Entregada") | `submitted` | Evaluar / Calificar |
| Calificada, con su nivel | `evaluated` | Ver evaluación / Ver calificación |
| Devuelta | `returned` | Ver evaluación |
| Sin entregar | sin entrega **o con borrador** | Registrar entrega |

**Un borrador se ve exactamente igual que no tener nada.** El docente no se entera de que existe, salvo en la ventana de
registrar (5.3). Una consulta por lista, sin N+1.

## 4. Base visual

- Reutiliza los componentes de `components/portal`: `breadcrumb`, `card`, `modal`, `button`, `option-chip`, `listbox`,
  `status-chip`, `empty-state`, `search-input`, `person-delete` como modelo de la ventana de eliminar, y `avatar`.
- **Nuevos:** `project-type-chip` (ABP lila, taller naranja, cátedra celeste; con ícono opcional), `project-cover` (la
  portada propia o `proyecto-portada.webp`), `rubric-table` (encabezado con los cuatro niveles; tres modos: editar, leer y
  elegir) y `student-row`.
- Un `Support\ProjectTypes` con nombre, plural, ícono y tono de cada tipo. Nada de textos sueltos por vista.
- **Íconos:** faltan el de "esperado", el reloj de arena y el de alerta (`191:251`, `191:256`, `191:260`). Descárgalos de
  Figma. Los demás ya están.
- **Niveles:** unifica los colores en `level-chip` y `rubric-table` con los de Figma (destacado verde, esperado naranja, en
  proceso azul, inicio rojo), con texto oscuro y contraste AA. Cámbialos también en `rubric-criteria-table`, para que
  estudiante y docente vean el mismo color. `rubric_levels.color` y `/academia` no se tocan.
- **Móvil:** la tabla de criterios pasa a una tarjeta por criterio con los cuatro niveles apilados. Nada de desplazamiento
  horizontal a 320 px. Botones de 44 px.
- **Elegir nivel:** `radiogroup` con radios reales; se usa con teclado, y el elegido se distingue por algo más que el color
  (ícono y borde).

## 5. Pantallas

| Ruta | Nombre | Componente |
|---|---|---|
| `/evaluacion` | `portal.assessment` | `Livewire\Assessment\AssessmentHome` |
| `/evaluacion/rubricas` | `portal.rubrics` | `RubricIndex` |
| `/evaluacion/rubricas/crear` y `/{rubric:uuid}/editar` | `portal.rubrics.create`, `.edit` | `RubricForm` |
| `/evaluacion/rubricas/{rubric:uuid}` | `portal.rubrics.show` | `RubricShow` |
| `/evaluacion/evaluar` | `portal.evaluate` | `EvaluateIndex` |
| `/evaluacion/entregas/{submission:uuid}` | `portal.evaluate.show` | `EvaluateSubmission` |
| `/proyectos` | `portal.projects` | `Livewire\Project\ProjectIndex` |
| `/proyectos/crear` y `/{project:uuid}/editar` | `portal.projects.create`, `.edit` | `ProjectForm` |
| `/proyectos/{project:uuid}/entregas` | `portal.projects.submissions` | `ProjectSubmissions` |
| `/proyectos/{project:uuid}/portada` | `projects.cover` | archivo privado |
| `/proyectos/materiales/{resource:uuid}` | `projects.material` | archivo privado |

Middleware `auth` y `expire-delivered-session`; decide la Policy, no el rol. Las rutas `crear` van antes que las de uuid.
Como en las entregas anteriores: uuid en propiedades `#[Locked]`, sin modelos `User` públicos, y la Policy se comprueba en
cada acción y no solo en `mount()`.

### 5.1 Rúbricas

- **Sistema de evaluación:** filtros Ciclo y Campo de pensamiento; tarjetas "Rúbricas" (Ver rúbricas, Crear rúbrica) y
  "Evaluar" (Evaluar estudiantes); debajo, las rúbricas recientes y "Ver todas las rúbricas".
- **Rúbricas creadas:** filtros Ciclo, Campo, Grado y Periodo, en la URL. Dos columnas; 12 por página. Cada tarjeta: tipo,
  nombre, "Ciclo Proyectivo · Grado 1 · Primer periodo", autor, "6 criterios · 4 por calificar". Los datos vacíos se omiten.
- **Por calificar cuenta solo proyectos que la persona puede evaluar.** Un docente no ve cuántos tiene otro.
- **Formulario:** campos y tabla como Figma. Periodo: "Primer periodo" y "Segundo periodo" (`semester` 1 y 2). "Cancelar"
  con cambios sin guardar pide confirmación en una ventana del portal, no con `confirm()`.
- **Rúbrica abierta:** encabezado, estudiantes, criterios y observaciones. El selector "Proyecto y actividad" aparece si hay
  más de uno, y abre en el que tenga entregas por calificar. Barra de avance con texto ("2 calificados · 4 por calificar").
  Si nadie la usa todavía: "Ningún proyecto usa esta rúbrica", con "Crear proyecto".

### 5.2 Evaluar

- **Elegir estudiante:** Campo, Ciclo, Grado y Periodo filtran la lista de Rúbrica; luego se elige la actividad. Misma lista
  de estudiantes que en "Rúbrica abierta", en un parcial compartido. Píldoras "Por calificar", "Calificados" y "Todos" con su
  número; quien no ha entregado solo sale en "Todos".
- **Evaluar estudiante:** foto, nombre, "Grado 1 · Proyectivo · Primer periodo", rúbrica y autor, "Ver rúbrica" en una
  ventana para no perder lo escrito.
  - **"Lo que entregó":** actividad, fecha de entrega (y "Entregó tarde" si aplica), texto, fotos, documentos, links y video.
    Reutiliza cómo los muestra `child-evidence-show` y las rutas que ya existen. Texto escapado; links con
    `rel="noopener noreferrer"`.
  - Todos los criterios y la valoración general son obligatorios; observación y retroalimentación, opcionales (máx. 2000).
  - La **valoración general** se marca sola con el nivel calculado al completar los criterios. Cuando el docente la cambia
    a mano, ya no se mueve. Texto bajo el título: "El estudiante y su familia verán este nivel."
  - Bajo "Observación del docente": "Solo la ve el equipo del colegio." Bajo "Retroalimentación": "La leen el estudiante y
    su familia."
  - El documento de retroalimentación que se sube en `/academia` se conserva y se muestra; aquí no se sube otro.
- **Evaluación guardada** es la misma pantalla en modo lectura, con aviso, "Editar evaluación" y "Siguiente estudiante": el
  siguiente por calificar de la misma actividad, por nombre. Si no quedan: "Ya calificaste todas las entregas".
- Una actividad sin rúbrica dice "Esta actividad no tiene rúbrica" y lleva a editar el proyecto.

### 5.3 Proyectos

- **Proyectos creados:** píldoras Todos, ABP, Talleres, Cátedra y Cerrados, en la URL. Los abiertos primero, por fecha de
  cierre. El docente ve los suyos; rectoría y coordinación, todos, con el nombre del autor. 10 por página.
  Estado: "Abierto", "Cierra en 3 días" (de 3 a 1), "Cierra hoy", "Cerrado" o "Borrador".
- **Crear proyecto:** las cuatro tarjetas de Figma. `?tipo=` marca el tipo. Si el docente tiene un solo grado asignado, viene
  elegido. Rúbrica: primero las suyas, con las del mismo tipo y ciclo arriba; si no hay, "Crear rúbrica" en otra pestaña.
  - Cierre igual o posterior al inicio y, al crear, a hoy. Cada fecha de entrega, entre el inicio y el cierre. Una fecha ya
    guardada no se vuelve a validar contra hoy.
  - ABP: "¿Cómo se organiza?" con las dos opciones de 3.4, al inicio de la tarjeta de actividades. Al pasar a fases, las
    actividades ya escritas se conservan y se pide la fase de cada una.
  - De 1 a 10 actividades, hasta 500 caracteres, con al menos un formato cada una.
  - Los errores de una actividad salen junto a ella, y el foco va al primero.
- **Material:** portada (JPG, PNG o WebP, 8 MB, comprimida), hasta 8 materiales entre fotos (8 MB, comprimidas), documentos
  (PDF, Word, Excel y PowerPoint, 10 MB, `ValidDocumentUpload`) y links. Recuerda: producción tiene 2,44 GB en total.
- **Guía de la institución:** los PDF de biblioteca del tipo y ciclo (`LibrarySlots`). Por defecto esos PDF son solo para
  docentes, así que `LibraryItemPolicy::view()` suma un caso: un estudiante o acudiente ve el PDF que es la guía de un
  proyecto publicado al que él (o su hijo) tiene acceso. Junto al campo: "Los estudiantes de este proyecto podrán abrirla."
- **Entregas del proyecto:** encabezado, selector de actividad y lista. "1 texto, 1 archivo y 1 link" sale del mismo resumen
  que usa `EvidenceShow`; muévelo a un `Support` compartido.
- **Registrar entrega** (ventana): "¿Entregó este trabajo en clase?", nota opcional y "Registrar". Usa
  `RegisterSubmissionAction` y lleva a evaluarlo. Exige editar el proyecto, `submissions.evaluate` y que el estudiante tenga
  acceso. Si hay un borrador, la misma casilla y el mismo aviso que en `/academia`: reemplazarlo lo borra. Se puede usar con
  el proyecto cerrado.

### 5.4 Estudiante y acudiente

- "Mis proyectos": píldoras por tipo además de "Terminados", solo de los tipos que tenga. Etiqueta de tipo y portada en las
  cinco vistas que hoy usan `proyecto-portada.webp`.
- `ProjectResourceCards` suma la guía institucional y los materiales del proyecto, y omite el nombre de la fase cuando no
  hay. Los archivos salen por su ruta privada; los links siguen exigiendo `http(s)`.
- `EvidenceShow` muestra solo los botones de los formatos aceptados y una línea "Puedes entregar: texto, foto o link".
  Cerrado: "Este proyecto cerró el 12 de marzo. Ya no recibe entregas." sin formulario.
- En `fases` se muestra el nombre de la fase, como hoy. En `libre` no: repetiría el texto de la actividad.

## 6. Menú y accesos

- Menú del docente: "Sistema de evaluación" pasa a `portal.assessment`, activo en `portal.assessment`, `portal.rubrics*` y
  `portal.evaluate*`. ABP, talleres y cátedra quedan activos en las pantallas de proyectos de su tipo.
- Directivos: su "Sistema de evaluación" sigue siendo el PDF institucional; ahí se agrega "Ver rúbricas" si la Policy lo
  permite. Coordinación ve proyectos, entregas y rúbricas, pero no evalúa (no tiene `submissions.evaluate`).
- `CycleResources`: "Proyectos creados" y "Crear proyecto" en las tres secciones, con su tipo.
- `TeacherDashboard`: los enlaces de rúbricas apuntan aquí y se suma "Evaluar estudiantes".
- `NotifyTeacherOfNewSubmission` usa la campanita de Filament: cambia su enlace a `portal.evaluate.show` y comprueba que
  sigue apareciendo en las dos campanitas. No avisa a quien registró la entrega él mismo.
- "Gestión avanzada" en editar proyecto y en "Rúbrica abierta". Comprueba que un proyecto creado aquí abre bien en
  `/academia` con las dos organizaciones.

## 7. Privacidad

- Un docente solo ve entregas, nombres y conteos de **sus** proyectos, también dentro de una rúbrica compartida.
- Portada y materiales en disco privado, con `SandboxPrivateFileResponse` y `SafeDownloadName`. Los ven el personal con
  acceso, los estudiantes del proyecto publicado y sus acudientes. Un borrador, solo el personal.
- La observación del docente no viaja al navegador del estudiante ni del acudiente, ni como dato oculto de Livewire.
- Las fotos de la entrega se ven por `submissions.attachments.show`, que ya comprueba la Policy.

## 8. Tests

- **Visibilidad:** grado vacío igual que hoy; mismo ciclo y otro grado sin acceso en proyectos, calendario, foro, galería,
  materiales, guía y avisos.
- **Fechas:** común, prórroga, prórroga anterior a la común, estudiante que llega después y las 8 p. m. en Colombia el
  mismo día de la entrega y del cierre (`travelTo`). Recordatorios sin duplicar y de nuevo si la fecha cambia.
- **Proyecto:** crear con las dos organizaciones; con una sola en la configuración, sin selector; `/academia` crea cuatro fases;
  quitar y volver a agregar actividades; bloqueos con borrador, entrega y evaluación; fallo a mitad sin archivos huérfanos.
- **Aviso de cierre:** 3 y 1 día, sin repetir, otra vez al mover la fecha, solo al autor y con la cuenta correcta.
- **Entrega:** cada formato aceptado y rechazado desde el servidor; cierre en crear, guardar borrador, entregar y anular.
- **Evaluación:** valoración distinta de la moda en la pantalla del estudiante, el avance, el aviso y el boletín; `/academia`
  la limpia; criterio de otra rúbrica; entrega cambiada; borrador invisible; la observación no aparece para estudiante ni
  acudiente (HTML y estado del componente).
- **Rúbricas:** autor, otro docente con y sin el permiso, coordinación y sin autor; dar y quitar el permiso conserva los demás; criterios bloqueados con evaluaciones; eliminada pero en uso.
- **Policies** de cada ruta por rol, y un docente frente al proyecto de otro.
- Ajusta los tests que cambien por regla (no por conveniencia) y dilo en el PR. Corre por carpetas, nunca dos a la vez.

## 9. Orden de trabajo (un commit por paso)

1. Plan, migraciones, modelos, fábricas y permiso nuevo.
2. Visibilidad por grado (3.2).
3. Fechas, hora de Colombia, cierre, recordatorios y aviso de cierre al docente (3.3 y 3.6).
4. Evaluación y rúbricas: Actions, Policies, permiso por docente, nivel elegido en avance y boletín (3.7 y 3.8).
5. Pantallas de rúbricas (5.1) y base visual.
6. Evaluar, registrar entrega y evaluación guardada (3.9, 5.2). **Corte posible.**
7. Crear y editar proyecto, con materiales y aviso (3.4, 3.5, 5.3).
8. Proyectos creados y entregas del proyecto.
9. Estudiante y acudiente (5.4).
10. Menú, accesos, escritorio y `TODO.md`.
11. Revisión en el navegador con la base de **testing** y correo `array`: el `.env` de desarrollo envía correos reales.
    Docente, estudiante, acudiente y rectoría, a 320, 390, 768 y 1440 px. No uses dos pestañas para dos roles: comparten
    sesión.

## 10. Decisiones

Respondidas por Diego el 2027-01-01.

1. **Organización del proyecto:** se mantienen las dos, actividades libres y cuatro fases institucionales, de modo que dejar
   una sola sea fácil. Cuál viene marcada (`libre`, como Figma) lo decidió este plan y se cambia en la configuración.
2. **Valoración general:** la que elige el docente manda sobre el cálculo, también en el boletín.
3. **"Observación del docente":** solo la lee el equipo del colegio. La familia lee la retroalimentación.
4. **Cierre:** después de la fecha no se reciben entregas, y antes se avisa al docente. Los plazos (3 días y 1 día) los puso
   este plan; van en una constante.
5. **Rúbricas de otros:** un docente las cambia solo si tiene el permiso adicional, que se da persona por persona.

## 11. Criterios de aceptación

- Un docente crea una rúbrica y un proyecto, un estudiante del grado entrega, el docente evalúa y el estudiante y su
  acudiente ven el nivel y la retroalimentación, sin entrar a `/academia`.
- Un estudiante de otro grado del mismo ciclo no encuentra ese proyecto por ningún lado.
- Dejar una sola organización es cambiar una línea de `config/project.php`, sin tocar vistas, datos ni proyectos existentes.
- Los proyectos, entregas, evaluaciones y avances que ya existen se ven igual que antes.
- Ningún porcentaje ni número de nivel en las pantallas nuevas.
- Suite completa en verde por carpetas, `npm run build` sin errores y sin desplazamiento horizontal a 320 px.
- El PR lista: migraciones, permiso nuevo y su seeder, qué se probó, qué no, y las decisiones que siguen abiertas.
