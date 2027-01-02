# Plan maestro: pantallas con sesión, fase 1 (directivos, docentes, estudiantes, acudientes)

Escrito el 2026-12-31 para que lo implemente otra sesión (Sonnet), entrega por entrega.
Se puede seguir sin leer la conversación que lo originó.

- **Figma:** `fileKey = jaM56T0PktVaiRKUWDVpND`
- **Índice de las 240 pantallas** (id, rol y entrega): `fase-1-pantallas.md`
- **Detalle por entrega:** `fase-1-entrega-1.md` (fusionada, PR #3), `fase-1-entrega-2.md` (fusionada, PR #4),
  `fase-1-entrega-3.md` (fusionada, PR #5), `fase-1-entrega-4.md` (fusionada, PR #6),
  `fase-1-entrega-5.md` (fusionada, PR #7), `fase-1-entrega-6.md` (fusionada, PR #8)
  `fase-1-entrega-7.md` (fusionada, PR #9), `fase-1-entrega-7b.md` (fusionada, PR #10)
  `fase-1-entrega-8.md` (fusionada, PR #11) y `fase-1-entrega-9.md` (lista para implementar)
- **Entrega 9 implementada** en la rama `feat/fase-1-agenda` (2027-01-02), pendiente de fusionar.
- **Punto de partida de la entrega 9:** `main` con el PR #11 ya fusionado

Cada entrega es una rama y un PR. Antes de empezar la entrega 10 hay que escribir su
detalle (`fase-1-entrega-N.md`) con el mismo formato que la primera.

## 1. Qué hay en Figma

| Rol | Pantallas | Menú |
|---|---|---|
| Directivos | 74 | Comunidad (Calendario escolar, Metas de aprendizaje, Sistema de evaluación) · Institución (Docentes, Grupos) · Aula Cocreativa (Foros, Chat) · Atelier (Biblioteca digital) |
| Docentes | 97 | Lo anterior + Mesas interactivas · Documentos (Institucionales, Pedagógicos) · Recursos pedagógicos (ABP, Talleres de tiempo libre, Cátedra de desarrollo) · Biblioteca digital |
| Estudiantes | 39 | Proyectos (Calendario, Mis proyectos) · Aula Cocreativa (Foros, Chat, Mesas interactivas) · Biblioteca digital |
| Acudientes | 30 | Calendario · Mensajes · Perfil del estudiante · Proyectos · Biblioteca digital |

Los cuatro roles comparten encabezado, menú lateral, tarjetas, botones, ventanas y pie.
Muchas "pantallas" son estados de una misma vista (ventana abierta, filtro, confirmación).
Figma solo trae escritorio de 1440 px.

## 2. Decisiones

### Resueltas por Diego (2026-12-31)

| # | Tema | Decisión |
|---|---|---|
| D1 | Interfaz de directivos y docentes | **A la medida de Figma**, en Livewire con la base común. `/admin` sigue en Filament. `/academia` se mantiene hasta que cada pantalla tenga reemplazo |
| D2 | Porcentaje del estudiante | **Por ahora se mantiene el actual** (entregas, foro y chat). No implementar los 100/75/50/25 % por nivel, el "79 %" ni las frases "el porcentaje sale de la calificación de tu docente" y "tu calificación se convierte en el porcentaje de avance". Los niveles van solo con texto y color |
| D3 | Nombres de los ciclos | **Figma está bien, confirmado por Rafa:** 1 Proyectivo (0 a 2), 2 Contextual (3 a 5), 3 Conceptual (6 y 7), 4 Exploratorio (8 y 9). La app los tiene al revés: se corrige en E1, paso 2. Aun así, leer siempre el nombre de la base |
| D7 | Acudientes en las mesas interactivas | **No entran en esta fase** (confirmado el 2027-01-01): juntaría a adultos externos con menores. Figma muestra un aporte de un acudiente, pero su menú no tiene mesas |
| D8 | Videos de directivos, docentes y familias | **En camino**, Diego espera la mejor calidad. Mientras tanto: estudiantes, video de misión; docentes, portada sin controles; directivos y familias, sin bloque de video. Agregarlos debe ser solo copiar el archivo y llenar `config/innovartec.php` |

### Con valor por defecto

Diego no las ha respondido. Implementar la última columna.

| # | Tema | El choque | Recomendación | Qué implementar | Afecta |
|---|---|---|---|---|---|
| D4 | Docente que agrega y elimina estudiantes | Figma se lo permite. La regla absoluta 6 dice que solo admin o rectoría crean cuentas | Mantener la regla | Los botones salen solo con el permiso `students.create`, que el docente no tiene | E5 |
| D5 | Videos subidos | Figma permite subir video en entregas, foros, mesas, eventos y biblioteca. El hosting tiene 2,44 GB en total y `TODO.md` #26 dice solo YouTube | Video solo como enlace de YouTube | Eso mismo | E2, E3, E4, E7 |
| D6 | Lo que publica un estudiante en la biblioteca | En Figma lo ven docentes, estudiantes y familias sin que nadie lo revise | Que un docente lo apruebe antes | Queda "En revisión": solo lo ven su autor y el personal | E4 |
| D9 | Funciones que Figma no muestra | Galería, equipos, entrega de sesión, pesos de avance, moderación de chat, boletines | Conservarlas | Galería sigue en el menú. Lo demás sigue en `/academia` con un enlace "Gestión avanzada" | E1 |

Al resolverse una decisión, pasarla a la tabla de arriba con su fecha.

## 3. Reglas para todas las entregas

- Leer antes las skills `project-rules`, `livewire-components`, `permissions-conventions`,
  `testing-standards`, `git-workflow` y `figma:figma-design-to-code`; con migraciones, también
  `migration-conventions`.
- Livewire solo presenta. La lógica va en Actions de `app/Modules/` y cada hecho importante
  dispara un evento de dominio.
- La autorización va en Policies y se comprueba **en cada acción**, no solo al cargar la página.
  Ocultar un botón no es autorizar.
- UUID en todas las URLs. Archivos en disco privado, servidos por ruta con Policy, como los
  adjuntos actuales.
- "Eliminar" un docente o estudiante es **desactivar** (`is_active = false`), nunca borrar.
  "Eliminar" contenido usa `SoftDeletes`.
- Niveles de rúbrica con texto y color de la tabla `rubric_levels`, nunca con número.
- Ciclos 1 y 2 ven estrellas en lugar de porcentaje (`User::isInEarlyCycle()`), aunque Figma
  dibuje la barra.
- Los nombres de ciclos, grados y campos de pensamiento salen de la base.
- Los textos entre "Nombre del…", "Título del…", "Fecha" son ejemplos: van datos reales y un
  estado vacío con mensaje.
- Migraciones solo aditivas: columnas nuevas con `nullable` o valor por defecto. No borrar
  tablas ni columnas. Producción es MariaDB 10.11.
- **Ningún comando destructivo de base de datos** sin pegarle a Diego el comando exacto y esperar
  su sí (ver `CLAUDE.md`). `php artisan migrate` normal sí se puede correr.
- No tocar la rama `deploy`.
- Pedir `get_design_context` de cada pantalla al empezarla. Los enlaces de los assets caducan a
  los 7 días: descargarlos y no dejar URLs de Figma en el código.

## 4. Arquitectura

### URLs y navegación
- Las rutas no llevan el rol: `/`, `/calendario`, `/foros`, `/chat`, `/mesas`, `/biblioteca`,
  `/metas`, `/docentes`, `/grupos`, `/rubricas`, `/agenda`, `/perfil`, `/notificaciones`. Qué ve y
  qué puede hacer cada quien lo deciden la Policy y el rol.
- Las rutas actuales (`/mis-proyectos`, `/hijos/...`, `/galeria`) no cambian: hay notificaciones
  guardadas que enlazan a ellas.
- El menú sale de `config/portal.php`: por rol, sección, texto, ícono, ruta y permiso. **Un ítem
  aparece solo si su ruta existe**, así no hay enlaces muertos entre entregas.
- Rol del menú: `rector` y `coordinator` → directivos; `teacher` → docentes; `student`; `parent`.
  Con varios roles gana directivos. `secretary` y `super_admin` no tienen diseño: siguen entrando
  a `/academia` como hoy.

### Módulos nuevos y cambios al dominio

| Pieza | Modelo propuesto | Entrega |
|---|---|---|
| Eventos del colegio | `school_events`: uuid, título, tipo (`reunion`, `actividad`, `fecha_clave`), fechas y horas de inicio y fin, lugar o enlace, descripción, autor, quiénes participan (docentes, familias, estudiantes), ciclos o grados, un archivo y un link. Detalle en `fase-1-entrega-3.md`, sección 3 | E3 |
| Biblioteca y documentos | **Una sola tabla** `library_items` para biblioteca, metas, SIE, PEI, ABP, talleres y cátedra: tipo, sección, espacio fijo (`slot`), archivo o url, visibilidad por rol y estado (`publicado`, `en_revision`, `no_aprobado`). Los temas de metas y cátedra **no** son los `thinking_fields`. Detalle en `fase-1-entrega-4.md`, sección 3 | E4 |
| Docente y grados | `teacher_grade_assignments`: docente, grado, director de grupo, año. Tabla **nueva**: `teacher_assignments` va por materia y grupo, no tiene datos ni código, y se deja quieta. Título, biografía y campo de pensamiento en `teacher_profiles`. Detalle en `fase-1-entrega-5.md`, sección 3 | E5 |
| Permisos del acudiente | `data_authorizations`, para estudiantes y docentes: de quién, quién autoriza, tipo (`imagen`, `informacion`, `datos`, `publicacion`), si autoriza y quién registró; cada cambio es una fila nueva. Los `datos` de un estudiante se leen de `DataTreatmentConsent`, que sigue siendo el registro legal | E5 |
| Proyectos | En `projects`: `type` (`abp`, `taller`, `catedra`; por defecto `abp`), `school_grade_id` nullable (vacío = todo el ciclo, como hoy), fechas, portada, `rubric_id` | E6 |
| Actividades | Una actividad de Figma = una evidencia esperada. `projects.structure`: `libre` (una fase por actividad) o `fases` (las cuatro institucionales); se mantienen las dos hasta que el colegio decida. En `expected_evidences`: `accepted_formats` (JSON) y `due_date` | E6 |
| Borrador de entrega | Estado `draft` en `submissions`. "Anular entrega" vuelve a `draft` si no está calificada. Un borrador no cuenta ni lo ve nadie más: lista de lugares en `fase-1-entrega-2.md`, sección 3.3 | E2 |
| Rúbricas | En `rubrics`: autor, tipo, ciclo, grado, periodo, orientaciones | E6 |
| Foros y mesas | En `forum_threads`: `kind` (`proyecto`, `abierto`, `mesa`), `project_id` pasa a nullable, categoría, descripción, audiencia (ciclo o grado), `closes_on` y `closed_at`. Reutiliza respuestas, "me gusta", fotos y moderación. Portadas, documentos y links en `community_attachments`. Detalle en `fase-1-entrega-7.md`, sección 3 | E7 |
| Publicaciones de directivos | `staff_posts`: tipo (`publicacion`, `reunion_virtual`, `reunion_presencial`, `aviso`), fecha, lugar o enlace, cierre. `staff_post_replies`: respuestas. `staff_post_receipts`: asistencia y leído, una fila por persona. Una reunión crea también su evento, que es el que avisa | E7 |
| Conversaciones | `direct_conversations` y `direct_messages` para persona a persona, `chat_reads` para los no leídos. Los anuncios **son** los `staff_posts` de la 7b. El chat de grupo y el de proyecto **no se migran**: `ListInboxAction` une las tres fuentes. Detalle en `fase-1-entrega-8.md` | E8 |
| Agenda estudiantil | En `observations`: tipo (`felicitacion`, `recomendacion`, `recordatorio`, `llamado`), recomendaciones, grado al enviar y `shared_at`. Adjuntos y link en `community_attachments`. `observation_reads`: quién leyó y confirmó. Las observaciones de `/academia` quedan sin `shared_at`: son internas y **no** las ven el estudiante ni el acudiente. Detalle en `fase-1-entrega-9.md` | E9 |

### Puntos delicados
- **`project_id` nullable en foros:** `ForumThreadPolicy`, los listeners y los listados asumen que
  hay proyecto. Revisarlos todos antes de migrar y probar que un hilo sin proyecto no se filtra a
  otro ciclo.
- **Proyecto con grado:** cambia `User::canAccessProject()`, que usan foros, entregas, galería y
  notificaciones. Con `school_grade_id` vacío debe comportarse exactamente como hoy.
- **Supervisión de chats:** `private_chats.view.all` debe cubrir las conversaciones nuevas donde
  participe un estudiante, siempre en solo lectura (Ley 1620 y Ley 1581).
- **Quién puede escribirle a quién:** estudiante ↔ sus docentes; acudiente ↔ docentes de sus hijos,
  rectoría y coordinación; personal ↔ personal. Nunca estudiante ↔ estudiante ni acudiente ↔ otro
  estudiante. Se valida en el servidor, no solo en el buscador.
- **Sesión entregada en clase** (`active_grant_id`): el menú de perfil dice "Terminar clase" y no
  permite cambiar foto ni contraseña.
- **Correos:** Figma dice "no será visible". No mostrarlos en ningún perfil.
- **Notificaciones del personal:** hoy usan el formato de Filament (`TODO.md` #23). La campanita
  nueva debe leer los dos formatos.

## 5. Entregas

| # | Entrega | Roles | Depende de | Base existente |
|---|---|---|---|---|
| **E1** | Base visual común, escritorios, campanita y perfil | Los 4 | — | Alta |
| **E2** | Mis proyectos, proyecto abierto, entregas, calendario de tareas; proyectos y perfil del hijo | Estudiante, acudiente | E1 | Alta |
| **E3** | Calendario escolar y eventos | Los 4 | E1 | Baja |
| **E4** | Biblioteca, documentos, metas y recursos en PDF | Los 4 | E1 | Baja |
| **E5** | Docentes, grupos y perfiles | Directivo, docente | E1 | Media (`/admin`) |
| **E6** | Crear proyecto, entregas, rúbricas y evaluación | Docente | E5 | Alta (`/academia`) |
| **E7** | Foros, publicaciones de directivos y mesas | Los 4 (acudiente no) | E5 | Media |
| **E8** | Chat, mensajes y anuncios | Los 4 | E5 | Media |
| **E9** | Agenda estudiantil | Docente, estudiante, acudiente | E5 | Media |
| **E10** | Centro de notificaciones, buscador y retiro de pantallas reemplazadas | Los 4 | Todas | — |

E3 y E4 no dependen entre sí ni de E2. E5 va antes que E6 a E9 porque define qué docente
corresponde a qué grado; hoy cualquier docente ve cualquier grupo (`TODO.md` #15).

### Por rol

**Estudiantes.** El más adelantado: proyectos, entregas, calendario, foros y chat ya funcionan.
E1 y E2 lo dejan casi completo. Nuevo: borrador de entrega, foros abiertos, mesas, biblioteca y agenda.

**Acudientes.** Ya ve campos, proyectos y evidencias de sus hijos en `/hijos/...`. Figma dibuja un
solo hijo: con varios, agregar un selector en el escritorio, el perfil, los proyectos y el calendario.
Mensajes es nuevo del todo (E8). Sigue siendo de solo lectura en lo académico.

**Docentes.** El más grande. La lógica de proyectos, rúbricas, evaluación y observaciones ya está
en Actions, así que E6 es sobre todo interfaz. "Crear proyecto" de Figma es más corto que el de hoy:
los campos que no están (propósito, impacto, semanas) quedan opcionales y se editan en `/academia`.
La rúbrica es una por proyecto y se copia a la evidencia de cada actividad; la evaluación sigue
siendo por entrega. El docente elige la valoración general; si no la elige, vale el cálculo de
`Evaluation::consolidatedLevel()` (`TODO.md` #11). Detalle en `fase-1-entrega-6.md`, sección 3.7.

**Directivos.** Casi todo es nuevo: docentes, publicaciones, eventos, metas y documentos. Su menú
de Figma no tiene mesas ni recursos pedagógicos, aunque sí los ven dentro de la biblioteca.

## 6. Criterios comunes de aceptación

- [ ] A 1440 px coincide con la captura de Figma, salvo las decisiones de la sección 2.
- [ ] Sin scroll horizontal a 390, 768, 1100, 1440 y 1920 px.
- [ ] Todo se usa con teclado; las ventanas atrapan el foco, cierran con Escape y lo devuelven.
- [ ] Texto con contraste AA. El blanco sobre naranja, verde o celeste de Figma no cumple: usar las
      variantes `-strong` o `-ink`.
- [ ] Cada acción tiene un test que la permite y otro que la niega (otro rol, otro ciclo, otro hijo).
- [ ] Sin consultas repetidas por fila en listados y escritorios.
- [ ] `npm run build` antes de revisar (`TODO.md` #25) y suite completa en verde al final. Tarda unos
      8 minutos; no lanzar dos a la vez, comparten `liceo_innovarte_testing`.
- [ ] Un commit por paso, en español (Conventional Commits). PR contra `main`, sin fusionar.
