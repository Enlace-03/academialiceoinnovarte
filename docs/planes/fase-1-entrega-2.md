# Fase 1 · Entrega 2 — Proyectos, entregas y calendario

Estudiante: mis proyectos, proyecto abierto, entregar y calendario. Acudiente: proyectos y perfil del hijo.

- **Rama:** `feat/fase-1-proyectos` desde `main` (`abcca0a` o posterior). Un PR, sin fusionar. No tocar `deploy`.
- **Leer primero:** secciones 2, 3 y 4 de `fase-1-roles.md` y la sección 4 de `fase-1-entrega-1.md` (medidas de la base).
- **Skills:** `livewire-components`, `rubric-evaluation`, `migration-conventions`, `testing-standards` y
  `figma:figma-design-to-code` (esta última, antes de `get_design_context`).
- **Figma:** `fileKey = jaM56T0PktVaiRKUWDVpND`. Solo hay diseño de 1440 px.
- **Base de datos:** una migración que no borra nada. Nunca `migrate:fresh` ni `migrate:rollback`.

## 1. Alcance

| Pantalla | Frame | Ruta | Componente |
|---|---|---|---|
| Mis proyectos | `37:1471` | `/mis-proyectos` | `Student\MyProjects` |
| Proyecto abierto | `157:159` | `/mis-proyectos/{project}` | `Student\ProjectShow` |
| Entregar (ventana) | `210:321` | `/mis-proyectos/{project}/evidencias/{evidence}` | `Student\EvidenceShow`, dentro de `ProjectShow` |
| Actividad entregada (ventana) | `210:608` | la misma | la misma |
| Calendario | `37:1714` | `/calendario` | `Student\MyCalendar` |
| Tareas de un día (ventana) | `209:319` | la misma | la misma |
| Proyectos del hijo | `212:894` | `/hijos/proyectos` (nueva) | `Parent\ChildProjects` (nuevo) |
| Proyecto del hijo | `212:999` | `/hijos/{child}/proyectos/{project}` | `Parent\ChildProjectShow` |
| Perfil del estudiante | `212:656` | `/hijos/perfil` (nueva) | `Parent\ChildProfile` (nuevo) |
| Cambiar foto (ventana) | `212:752` | la misma | la misma |

**Las URL que ya existen no cambian**: hay notificaciones guardadas que apuntan a ellas, también a
`#fase-{id}`, `#chat-individual` y `#chat-team`. Esos `id` deben seguir en la página.

Fuera de esta entrega: eventos (E3), rediseño de foros (E7) y chat (E8) y todo lo del docente (E6), salvo lo de la sección 3.

## 2. Diferencias con Figma

| Figma muestra | Qué se hace |
|---|---|
| "El porcentaje sale de la calificación de tu docente" | Se cambia por: "Tu avance sube cuando entregas tus actividades y participas en el foro y en el chat." (D2) |
| "El avance sube cuando tu docente la califique" | "Quedó como entregada en tu calendario. Tu docente ya la puede revisar." |
| Porcentaje para todos | Ciclos 1 y 2 ven `<x-progress-stars>`, nunca la barra ni el número |
| Filtros por tipo de proyecto | Solo "Todos" y "Terminados". El tipo llega en E6; por ahora todos llevan el chip "ABP" |
| Portada propia de cada proyecto | `images/innovartec/portal/proyecto-portada.webp` para todos, hasta E6 |
| Nombre corto de la actividad | Se usa `expected_evidences.description`, que puede ser larga: `line-clamp-2` en las listas, completa en "Tu entrega" |
| "Tu docente pidió un texto y un archivo" | Según `type`: `archivo` → "Tu docente pidió un archivo."; `texto` → "Tu docente pidió un texto."; `participacion_foro` → "Tu docente pidió participar en el foro."; otro valor → sin frase |
| Botón "Video" | Pide un enlace de YouTube; no sube archivos (D5) |
| Recurso "Imagen" | No existe ese tipo todavía. Hay `pdf`, `video` y `enlace` |
| "Descargar actividad" | Solo si la fase de la actividad abierta tiene un recurso `pdf` con enlace http(s); se abre en otra pestaña. Si no, no aparece |
| "Fecha especial", "Fechas especiales de…", "Ver evento" | No aparecen hasta E3, tampoco en la explicación de colores |
| "Escribir al docente" (acudiente) | No aparece hasta E8 (mensajes con familias) |
| "Docente asignado" | No aparece hasta E5: hoy no hay dato que una docente y grado |
| Estado "Calificada" | Se muestra, y al lado el nivel en texto y color. **Nunca** un número |

Figma no muestra, pero **se conserva**: guías con su texto, foros del proyecto, chats privado y de equipo,
nivel general, rúbrica con el nivel de cada criterio, documento de retroalimentación y corrección de entregas devueltas.

## 3. Reglas de la entrega (hacer esto primero, con sus tests)

### 3.1 Estados

`submissions.status`: `draft` (nuevo) · `submitted` · `returned` · `evaluated`.

Migración `…000490_allow_null_submitted_at_on_submissions`: `submitted_at` pasa a nullable. Un borrador no
tiene fecha de entrega. `down()` no debe borrar: rellena los nulos con `updated_at` antes de volver a NOT NULL.
Agregar `'draft' => 'Borrador'` a `Submission::STATUSES` y el estado `draft()` a `SubmissionFactory`.

| Quién hace qué | Regla |
|---|---|
| Guardar borrador o entregar | Sin entrega previa (`create`), o con una en `draft` o `returned` (`update`) |
| Anular | Entrega propia en `submitted`, sin evaluación del docente, sin `forum_post_id` y con la fecha sin pasar |
| Fecha | `StudentPhaseSchedule.end_date` de ese estudiante en esa fase. Hoy todavía cuenta. Sin fecha, se puede anular |
| Entregar tarde | Permitido, como hoy |
| Entregar vacío | No: pide al menos un texto, archivo, foto o enlace. Un borrador sí puede quedar vacío |

**Devuelta:** guardar como borrador una entrega `returned` la sacaría de "devuelta" y ocultaría el comentario.
En ese estado no se muestra "Guardar borrador" y el servidor lo rechaza.

### 3.2 Actions

- `RegisterSubmissionAction`: con `status = draft` guarda `submitted_at = null` y **no** dispara
  `SubmissionRegistered` (ni aviso al docente ni avance). Lo demás no cambia.
- `WithdrawSubmissionAction` (nuevo, `Assessment/Actions`): en una transacción con `lockForUpdate()`, vuelve a
  comprobar la regla de anular, pasa a `draft`, pone `submitted_at = null`, conserva texto y adjuntos, y dispara
  `SubmissionWithdrawn`. Si la regla falla: `ValidationException` "Ya no se puede anular esta entrega."
- Evento `SubmissionWithdrawn` y listener `RecordSubmissionWithdrawn` (Tracking): `learning_event`
  `submission_withdrawn` y `RecalculateStudentProgressJob`. Registrarlo igual que `RecordSubmissionRegistered`.
- `EvaluateSubmissionAction`: rechaza un borrador con `ValidationException`, leyendo la entrega con
  `lockForUpdate()` dentro de la transacción.

### 3.3 Un borrador no existe para nadie más

Agregar `Submission::scopeDelivered()` (`status != draft`) y `ExpectedEvidence::deliveredSubmissions()`.

| Lugar | Cambio |
|---|---|
| `SubmissionPolicy::view()` | En `draft`, solo su autor. Protege también la ruta de adjuntos |
| `SubmissionPolicy::update()` | `returned` o `draft`. Nueva habilidad `withdraw()` |
| `EvaluationPolicy::create()` | `false` en `draft` |
| `RecalculateStudentProgressAction::evidenceCounts()` | Solo `delivered()` |
| `ExpectedEvidencesRelationManager` | Contador, visibilidad de "Evaluar entregas" y lista a evaluar: `deliveredSubmissions` |
| El mismo, al guardar evaluaciones | Si una entrega se anuló con la ventana abierta: se salta, se guardan las demás y se avisa "N entregas fueron anuladas y no se evaluaron" |
| El mismo, "Registrar entrega" | Sin cambios: al registrar en nombre del estudiante se completa su borrador y no se pierde nada |
| `ChildProjectShow`, `ChildEvidenceShow` | Un borrador se ve como no entregado, sin texto ni adjuntos |
| `ResolvePendingEvidencesForStudentAction`, `SendSubmissionDeadlineRemindersAction` | Ya lo excluyen. Solo un test que lo fije |

### 3.4 Una sola fuente para estados y fechas

`ResolveStudentActivitiesAction` (nuevo, `Project/Actions`):
`execute(User $student, ?Collection $projects = null, ?Carbon $from = null, ?Carbon $to = null): Collection`.
Devuelve `evidence`, `phase`, `project`, `due_date` (o `null`), `submission`, `state`. Solo proyectos publicados del
ciclo del estudiante. Con rango, solo actividades con fecha dentro de él. Número **fijo** de consultas: hoy
`evidenceStatus()` hace una por evidencia. Orden: fase, fecha e id.

`state` sale del **estado de la entrega**, no de si existe una evaluación: una entrega corregida y reenviada conserva
la evaluación vieja y hoy aparece como evaluada.

| `state` | Cuándo |
|---|---|
| `graded` | `evaluated` |
| `delivered` | `submitted` |
| `returned` | `returned` |
| `overdue` | Sin entregar o borrador, fecha anterior a hoy |
| `immediate` | Igual, vence hoy o mañana |
| `upcoming` | Igual, vence después |
| `undated` | Igual, sin fecha |

Una `returned` usa también su fecha para el color del calendario. Si un test viejo crea una evaluación sin cambiar
el estado de la entrega, corregir sus datos (`status = evaluated`), no la regla.

La usan `MyProjects`, `ProjectShow`, `EvidenceShow`, `MyCalendar`, `ChildProjects`, `ChildProjectShow` y `ChildEvidenceShow`.

## 4. Archivos de interfaz

| Archivo | Cambio |
|---|---|
| `components/portal/status-chip.blade.php` | Nuevo: chip con `tone` (radio 20, relleno 3×12, ExtraBold 14, texto `innov-ink`) |
| `components/portal/level-chip.blade.php` | Nuevo: nivel de rúbrica. Reemplaza el arreglo `$levelColorClasses` repetido en 5 vistas del portal. `rubric-criteria-table` también lo usa Filament: no tocarla |
| `components/portal/project-progress.blade.php` | Nuevo: estrellas o barra según `$student->isInEarlyCycle()` |
| `components/portal/project-row.blade.php` | Nuevo: tarjeta de proyecto, para estudiante y acudiente |
| `components/portal/resource-card.blade.php` | Nuevo: recurso o guía |
| `components/portal/breadcrumb.blade.php` | Nuevo |
| `components/portal/photo-dialog.blade.php` | Nuevo: el recorte que hoy está en `my-profile.blade.php`, con textos por parámetro. Lo usan "Mi perfil" y "Perfil del estudiante" |
| `components/portal/child-selector.blade.php` | Nuevo: el selector del escritorio del acudiente |
| `app/Livewire/Parent/Concerns/SelectsChild.php` | Nuevo, ver 8.1 |
| `config/portal.php` | Acudiente: "Perfil del estudiante" (`parent.profile`) y "Proyectos" (`parent.projects.index`, activo también en `parent.child.*`), antes de Galería |
| `resources/css/app.css` | Tokens `innov-red` `#d44344`, `innov-red-soft` `#ffe1e1`, `innov-drop` `#fbf7ff` |
| `public/images/innovartec/portal/` | Íconos nuevos (abajo) |

Todas las pantallas: `#[Layout('layouts.portal', ['maxWidth' => 'max-w-[1010px]'])]`.

**Íconos.** `<x-portal.icon>` los pinta con el color del texto, así que basta uno por forma. Ya descargados en
`C:\Users\diego\AppData\Local\Temp\claude\s\111188625666\scratchpad\e2fig\`; si no están, bajarlos del nodo:
`cal` `210:137` · `user` `210:144` · `down` `210:157` · `doc` `210:220` · `image` `210:225` · `video` `210:231` ·
`link` `210:236` · `trash` `210:250` · `send` `210:265` · `check` `210:272` · `left` `209:129` · `right` `209:136` ·
`upload` `212:874`. Antes de copiar `cal` y `doc`, mirar si `calendar.svg` y `file.svg` ya son la misma forma.

## 5. Mis proyectos

- Título "Mis proyectos", filtros, aviso y una tarjeta por fila, con 20 px entre bloques.
- **Filtros:** radio 30, relleno 5×20, ExtraBold 14. Activo: fondo `innov-title`, texto blanco. Inactivo: blanco, borde
  y texto `innov-purple`. Son botones con `aria-pressed`. En la URL: `?ver=terminados`; otro valor equivale a todos.
- **Aviso:** fondo `innov-purple-soft`, borde `innov-purple`, radio 10, relleno 12×20, Medium 16.
- **Tarjeta:** borde `innov-ink`, radio 10, relleno 18×20, separación 20. Portada 138×175, radio 10, `object-cover`.
  Arriba, chip "ABP" (`innov-lilac`) a la izquierda y estado a la derecha. Título ExtraBold 20; pregunta Medium 16;
  "Docente: … · Entrega: 13 de enero" (omitir la parte que falte). Barra de 12 px y hasta 420, porcentaje ExtraBold 16 y
  botón a la derecha.
- **Estado del proyecto**, el primero que se cumpla:

| Condición | Chip | Color |
|---|---|---|
| Tiene actividades y todas están entregadas o calificadas | Terminado | `innov-green-soft` |
| Alguna vencida | Ya venció | `innov-red-soft` |
| La próxima vence hoy o mañana | Vence hoy / Vence mañana | `innov-orange-soft` |
| La próxima vence después | Vence en N días | `innov-yellow-chip` |
| Sin fechas | Sin chip | — |

- "Entrega" es la fecha de la próxima actividad sin entregar. Botón: "Continuar proyecto"; si está terminado, "Ver proyecto".
- Vacíos: el texto actual para el ciclo sin proyectos y "Todavía no tienes proyectos terminados."

## 6. Proyecto abierto y entrega

### 6.1 Estructura

Las dos rutas abren la misma página: `ProjectShow::mount(Project $project, ?ExpectedEvidence $evidence = null)`.
`EvidenceShow` deja de ser página y va dentro como `<livewire:student.evidence-show :project :evidence :key>`, así
conserva su lógica y sus tests. Conservar los controles de acceso: `authorize('view', $project)` y 404 si la evidencia es de otro proyecto.

Actividad abierta: la de la URL. Sin ella, la primera sin entregar o devuelta; si no queda ninguna, la última.
Proyecto sin actividades: "Tu docente todavía no ha puesto actividades."

Cada actividad de la lista es un enlace a su URL con `#tu-entrega`.

### 6.2 De arriba abajo

1. **Ruta:** "Mis proyectos › Título", ExtraBold 20; lo último en `innov-purple`.
2. **Encabezado** (tarjeta, separación 14): portada 170×196; chips "ABP" y estado; título 24; pregunta 16; campos de
   pensamiento (`innov-blue-soft`, "Campo de pensamiento: …", uno por campo). Columna de 210 con "Fecha de cierre" (la
   última fecha del estudiante en el proyecto, o "Sin fecha") y "Docente". Debajo: "Avance", barra de hasta 330, nivel
   general si existe, "Descargar actividad" (borde) y "Chat con el docente" (lleva a `#chat-individual`).
3. **Recursos que puso tu docente:** 4 columnas, separación 14. Tarjeta de relleno 14 con miniatura de 90 px de alto y
   radio 8, ícono de 38, nombre ExtraBold 16, tipo y fase en 14, y botón. La sección no aparece si no hay nada.

| Recurso | Fondo / ícono | Botón |
|---|---|---|
| Guía | `innov-orange-soft` / `doc` naranja | "Leer guía": ventana con el texto. Sus recursos van como tarjetas aparte |
| `pdf` | `innov-orange-soft` / `doc` naranja | "Abrir" |
| `video` | `innov-blue-soft` / `video` azul | "Ver video" |
| `enlace` | `innov-red-soft` / `link` rojo | "Abrir link" |

   Siempre en otra pestaña con `rel="noopener noreferrer"`, y **solo** si `hasHttpUrl()`. Si no, tarjeta sin botón.

4. **Trabajo:** "Tu entrega" (flexible, `id="tu-entrega"`) y columna de 330, separación 20.
5. **Foros y chats** del proyecto, como están hoy, en dos columnas. Conservar `#chat-individual` y `#chat-team`.

### 6.3 Tu entrega

Encabezado con título `innov-purple` 20 y chip. Caja `innov-bg` (radio 10, relleno 12×16) con la actividad en 18 y
"Entrega: 13 de enero. Tu docente pidió un archivo." en 16. El resto depende del estado:

| Estado | Chip | Contenido |
|---|---|---|
| Sin entregar | Sin entregar (`innov-orange-soft`) | Formulario |
| Borrador | Borrador (`innov-lilac`) | Formulario con lo guardado |
| Devuelta | Devuelta (`innov-orange-soft`) | Comentario y documento del docente, lo entregado y "Corregir entrega", que abre el formulario |
| Entregada | Entregada (`innov-green-soft`) | Lo entregado, solo lectura, y "Anular entrega" si se puede |
| Calificada | Calificada (`innov-green-soft`) y nivel | Lo entregado, comentario, documento y rúbrica |

La rúbrica sin resultados también se muestra antes de entregar, como hoy, plegada en un `<details>` "Cómo se evalúa".

**Formulario:**
- Texto de 120 px de alto mínimo, borde `innov-ink`, radio 10, "Escribe aquí tu respuesta", máximo 2000. Con `<label>` oculto.
- Botones Archivo, Foto, Video y Link: borde `innov-purple`, radio 30, relleno 8×16, ícono de 18, ExtraBold 16.
- **Archivo y Foto deben sumar, no reemplazar.** Con `wire:model` y `multiple`, una segunda selección borra la primera.
  Usar `$wire.uploadMultiple('newPhotos', files, ok, error, progreso, cancelar, true)` (el último es `append`) y vaciar
  el `<input>` después. Mostrar progreso y error visibles, y bloquear los botones mientras sube.
- Video y Link abren un campo bajo los botones. `linkKind` (`video` o `link`) se valida en el servidor. Video que no sea de
  YouTube: "Por ahora los videos se entregan con un enlace de YouTube."
- **Lo que vas a entregar:** una fila por adjunto (borde `innov-line`, radio 10, relleno 10×14, ícono de 26): nombre, tipo,
  "Ver" si ya está guardado o es un enlace, y papelera `innov-red` con `aria-label="Quitar {nombre}"`.
- Mantener límites y validaciones: 8 adjuntos, foto 8 MB, documento 10 MB y los formatos actuales.
- Abajo a la derecha: "Guardar borrador" (borde) y "Entregar" (con ícono `send`).

**Guardar borrador:** al terminar, recargar los adjuntos desde la base y vaciar los nuevos; si no, el segundo guardado
los duplica. Mensaje `role="status"`: "Borrador guardado. Tu docente todavía no lo ve."

**Ventana "¿Entregar esta actividad?"** (ícono `send`): se abre solo si el formulario es válido. Actividad y resumen
("1 texto, 2 archivos y 1 link", con singular y plural; fotos y videos aparte). Aviso morado: "Tu docente recibirá lo que
agregaste. Puedes anular la entrega mientras no se haya calificado y no haya pasado la fecha." Si ya venció, solo la
primera frase. Botones: Cancelar y "Sí, entregar", que se bloquea al enviar.

**Ventana "Actividad entregada"** (ícono `check` verde): resumen, aviso verde (`innov-green-soft`, borde `innov-green`) con
el texto de la sección 2, "Anular entrega" si se puede, y "Listo". Anular vuelve al formulario con todo lo que había.
"Anular entrega" desde la página pide confirmación: "¿Anular la entrega? Vuelve a ser un borrador y tu docente deja de verla."

### 6.4 Columna derecha

**Lista de actividades:** agrupada por fase, con el nombre de la fase en 14 `innov-muted` e **`id="fase-{id}"` en cada
grupo, también en fases sin actividades**. Casilla de 22 (decorativa, `aria-hidden`): verde con `check` si está entregada o
calificada. La actividad abierta lleva `aria-current="true"` y fondo `innov-bg`.

| Estado | Chip |
|---|---|
| Calificada / Entregada | Verde |
| Devuelta | "Devuelta", naranja |
| Vencida | "Ya venció", rojo |
| Hoy o mañana | "Vence hoy" / "Vence mañana", naranja |
| La siguiente por fecha | "Próxima: 18 de enero", amarillo |
| Las demás | "25 de enero", gris `innov-line` |
| Sin fecha | "Sin fecha", gris |

**Comentarios del docente:** los del proyecto, del más nuevo al más viejo: actividad 14, comentario 16, fecha 14
`innov-muted`, documento si lo hay. Vacío: "Aquí verás los comentarios de tu docente."

**Aviso de evaluación:** `EvaluationReceived::actionUrl()` del estudiante pasa a la URL de la actividad con `#tu-entrega`;
con `#fase-…` ya no vería su resultado directamente. Los avisos guardados siguen funcionando.

## 7. Calendario

- **Mes** (tarjeta, relleno 30×27, separación 17): "Anterior" y "Siguiente" con flecha (`innov-title`, ExtraBold 12), mes
  ExtraBold 20 con `aria-live="polite"`. Días de la semana: fondo `innov-line`, radio 5.
- **Celda:** alto 84, borde `innov-line`, radio 5, separación 10 y 12 entre semanas; número ExtraBold 14; hoy con fondo
  `innov-lilac`. Un punto de 16 por cada color distinto del día. Los días con tareas son botones cuyo `aria-label`
  dice qué hay ("13 de enero: 1 inmediata"); los demás no se pueden pulsar.

| Estado | Punto | Chip | Explicación |
|---|---|---|---|
| Vencida | `innov-red` | `innov-red-soft` | La fecha ya pasó y todavía no entregaste |
| Inmediata | `innov-orange` | `innov-orange-soft` | Haz la actividad ahora |
| Próxima | `innov-amber` | `innov-yellow-chip` | Tienes poco tiempo para entregar |
| Entregada | `innov-green` | `innov-green-soft` | Ya completaste la actividad |

- **¿Qué significan los colores?:** fondo `innov-purple-soft`, borde `innov-purple`; tarjetas blancas con círculo de 32,
  título 18 y texto 14. Con cuatro estados, cuadrícula de 2×2.
- **Mis tareas por entregar:** las del mes visible sin entregar. Fila: punto, fecha (112 de ancho, `innov-purple` 18),
  actividad 18, "Proyecto · Docente" 16, chip y botón "Entregar" (vencida o inmediata) o "Ver tarea" (próxima), que abre la
  actividad en `#tu-entrega`. Vacío: "No tienes tareas por entregar este mes."
- **Ventana del día:** ancho 720, título "Miércoles 13 de enero", "Tareas de este día" con las mismas filas sin fecha
  (también las entregadas, con "Ver tarea") y "Listo". Agregar `maxWidth` a `<x-portal.modal>` (por defecto 560).
  Reemplaza el panel lateral y "Ver todo el mes".
- Una actividad sin fecha no aparece en el calendario.

## 8. Acudiente

Sigue siendo **solo lectura**, salvo la foto. Cada `mount()` y cada acción vuelve a comprobar `isGuardianOf()`.

### 8.1 Elegir hijo

`SelectsChild`: propiedad `childUuid` en la URL (`?hijo=`). Orden: URL, sesión (`portal_child`), primer hijo por nombre.
Un UUID ajeno en la URL da 404; uno guardado en sesión que ya no corresponde se ignora. Así el hijo elegido se
mantiene al usar el menú. Lo usan el escritorio y las dos pantallas nuevas; el selector solo aparece con más de un hijo.
Sin hijos: "No tienes estudiantes vinculados todavía."

### 8.2 Proyectos (título: "Proyectos del estudiante")

Aviso: "Aquí ves en qué está trabajando el estudiante. Solo el estudiante puede editar y entregar." Tarjeta como la del
estudiante, con portada 250×150, barra de hasta 360, sin pregunta y botón "Ver proyecto". Chip: "Terminado" o "En desarrollo".

### 8.3 Proyecto del hijo

- Ruta "Proyectos › Título". Encabezado: portada 300×180, chip, título 24, propósito (`purpose`; si falta, la pregunta),
  "Docente: … · Fecha de cierre: …", avance y nivel general.
- **Actividades y fechas de entrega:** filas de relleno 12×16 con borde `innov-line` que llevan al detalle de la
  evidencia. Conservar `id="fase-{id}"`.

| Estado | Chip |
|---|---|
| Calificada | Verde, y nivel al lado |
| Entregada | Verde |
| Devuelta | "Devuelta para corregir", naranja |
| Vencida sin entregar | "Ya venció", rojo |
| Sin entregar y la fase ya empezó (`start_date`) | "En desarrollo", amarillo |
| Sin entregar y no ha empezado, o sin fecha | "Por empezar", gris |

  Estos estados salen de las fechas: no revelan si hay un borrador.
- **Comentarios del docente**, como en 6.4, y **Recursos** al final, con las mismas tarjetas.
- `ChildEvidenceShow`, `ChildThinkingFields` y `ChildFieldProjects`: no están en Figma. Solo se pasan a los componentes y
  colores nuevos, sin cambiar su contenido.

### 8.4 Perfil del estudiante

- Tarjeta de relleno 28, separación 36: foto redonda de 240, "Cambiar foto" debajo; nombre ExtraBold 28 y filas `innov-bg`
  (radio 10, relleno 12×20) con Ciclo y Grado, valor en chip `innov-lilac`.
- **Acudiente responsable:** el que tenga `is_primary_contact`; si no hay, quien está viendo. Solo nombre y parentesco,
  **nunca** teléfono ni correo.
- **Foto:** solo ciclos 1 y 2 (`UserPolicy::uploadPhoto`), con las Actions actuales. Ciclos 3 y 4: "Cada estudiante cambia
  su foto desde su perfil." Con `photo_upload_blocked`: "La subida de fotos está deshabilitada para este estudiante."
- **Ventana** (ancho 640): título "Cambiar foto del estudiante", vista previa redonda de 148 junto al control de acercar,
  zona para arrastrar (`innov-drop`, borde punteado de 2 px `innov-purple`, ícono `upload` de 44), "Quitar foto" (borde
  `innov-red`, solo si hay foto), Cancelar y Guardar. Aceptar JPG, PNG y WEBP, como en "Mi perfil".
- El escritorio deja de subir fotos: su tarjeta muestra los datos y "Ver perfil". Quitar de `ParentDashboard` todo lo de fotos.

## 9. Otros tamaños

| Ancho | Cambios |
|---|---|
| 1024 a 1279 | Recursos en 2 o 3 columnas; columna de actividades de 280 |
| 640 a 1023 | Una columna. Orden: encabezado, recursos, lista de actividades, tu entrega, comentarios, foros y chats |
| Menos de 640 | Portada arriba, a lo ancho y 160 de alto. Botones principales a lo ancho. Recursos en 1 columna. Celdas de 52 px con puntos de 8 y días "L M M J V S D". Filas de tareas apiladas. Foto de 160 |

Sin desplazamiento horizontal desde 320 px. Zonas táctiles de 44 px como mínimo. El HTML sigue el orden de móvil; en
escritorio la cuadrícula pone la lista a la derecha, sin repetir bloques.

## 10. Tests

**Nuevos:**
- Borrador: no avisa al docente, no suma avance, sigue pendiente y con recordatorio, no aparece para evaluar; docente,
  rector y acudiente no ven su contenido ni descargan sus adjuntos (403).
- Guardar dos veces no duplica adjuntos. Entregar un borrador usa la misma fila y avisa una sola vez.
- Entregar vacío falla. Guardar como borrador una devuelta falla.
- Anular: correcto; falla si está calificada, venció ayer, es de otro estudiante o viene del foro. El día del vencimiento
  sí se puede. Recalcula el avance y registra el evento.
- Evaluar en lote con una entrega anulada: guarda las demás.
- `ResolveStudentActivitiesAction`: cada estado, límites de ayer, hoy, mañana y pasado mañana, proyecto en borrador, otro
  ciclo, entrega corregida y reenviada, y mismo número de consultas con 2 y con 10 actividades.
- Mis proyectos: cada chip, filtro y valor inválido en la URL.
- Proyecto: actividad por defecto, evidencia de otro proyecto (404), anclas `fase-`, `chat-individual` y `chat-team`, recurso
  `javascript:` sin enlace, video que no es de YouTube.
- Calendario: los cuatro colores, ventana del día, cambio de mes y de año.
- Acudiente: selector, sesión, hijo ajeno (404), foto por ciclo y bloqueada, contacto principal sin teléfono ni correo.

**A actualizar** por el diseño, sin quitar lo que protegen: `ProjectShowTest` y `ChildProjectShowTest` (buscan clases
`bg-emerald-500`: pasar a `role="progressbar"` y conservar que los ciclos 1 y 2 no ven la barra ni el número),
`MyProjectsTest` (`73%` → `73 %`), `MyCalendarTest` (panel lateral → ventana), `ChildFieldProjectsTest`,
`ChildThinkingFieldsTest`, `NotificationActionUrlTest`, `SubmissionPolicyTest` y `StudentPhotoUploadTest` (pasa a `ChildProfile`).
`test_component_has_no_writable_public_methods` debe seguir pasando en las pantallas de solo lectura.

La suite completa tarda unos 8 minutos y usa una sola base: correrla una vez al final, en segundo plano, sin editar
archivos mientras tanto. Durante el trabajo, solo los tests afectados con `--filter`.

## 11. Orden de trabajo (un commit por paso)

1. Este plan y `fase-1-roles.md`.
2. Reglas de la sección 3 con sus tests. **Sin interfaz.** No seguir hasta que pasen.
3. Componentes, íconos y tokens de la sección 4.
4. Mis proyectos.
5. Proyecto abierto y entrega.
6. Calendario.
7. Acudiente: selector, proyectos, proyecto y perfil con foto.
8. `npm run build`, suite completa, revisión en el navegador y PR contra `main`.

Migrar desarrollo con `php artisan migrate` (agrega, no borra). Para revisar con sesión real, usar cuentas de prueba en la base
de testing, con `APP_ENV=review`: con `APP_ENV=testing` Livewire no guarda los archivos subidos.

## 12. Criterios de aceptación

- [ ] Las diez pantallas coinciden con Figma a 1440 px, salvo lo de la sección 2.
- [ ] Recorrido completo con sesión real: guardar borrador, volver, agregar otro archivo, entregar, anular, entregar de
      nuevo, y que el docente lo vea y lo califique en `/academia`.
- [ ] El borrador no lo ve nadie más, ni con la URL directa del adjunto.
- [ ] Dos selecciones seguidas de fotos conservan todas.
- [ ] Ningún nivel de rúbrica aparece como número. Los ciclos 1 y 2 ven estrellas.
- [ ] Las notificaciones viejas siguen llevando a un lugar válido.
- [ ] El acudiente no puede cambiar nada más que la foto.
- [ ] Todo se puede usar con teclado, con foco visible; las ventanas atrapan y devuelven el foco.
- [ ] Sin desplazamiento horizontal entre 320 y 1920 px y sin errores en la consola.
- [ ] La suite completa pasa.

## 13. Decisiones por confirmar (con el valor que se usa si no hay respuesta)

| # | Pregunta | Si no hay respuesta |
|---|---|---|
| 1 | ¿Se puede entregar después de la fecha? | Sí, como hoy. Lo que no se puede después es anular |
| 2 | ¿El docente recibe aviso cuando un estudiante anula? | No. La entrega desaparece de su lista |
| 3 | ¿El acudiente ve el nombre del contacto principal aunque sea otra persona? | Sí, solo nombre y parentesco |
