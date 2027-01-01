# Fase 1 · Entrega 5 — Docentes, grupos y perfiles

Directivos y docentes consultan el directorio de docentes, los grupos por grado y el perfil de cada persona. Rectoría,
además, crea docentes y estudiantes con su acudiente, los edita y los retira.

- **Rama:** `feat/fase-1-docentes-grupos` desde `main`, **con la entrega 4 (PR #6) ya fusionada**. Si no lo está, para y
  avisa. Un PR, sin fusionar. No tocar `deploy`.
- **Leer primero:** secciones 2, 3, 4 y 6 de `fase-1-roles.md` y `app/Models/Concerns/HasDelegationCeiling.php`.
- **Skills:** `permissions-conventions`, `module-generator`, `livewire-components`, `migration-conventions`,
  `testing-standards` y `figma:figma-design-to-code` (esta última, antes de `get_design_context`).
- **Figma:** `fileKey = jaM56T0PktVaiRKUWDVpND`. Solo hay diseño de 1440 px. Pide el nodo útil, no el frame completo.
- **Base de datos:** tres migraciones que no borran datos. Nunca `migrate:fresh` ni `migrate:rollback`, aunque el skill de
  migraciones lo sugiera para probar `down()`.
- **Aquí se crean cuentas y se manejan datos de menores.** La sección 3 va completa, con sus tests, antes que las pantallas.
- **Corte:** si hay que parar, para después del paso 6 de la sección 9: la consulta queda completa y sin formularios.

## 1. Alcance

| Pantalla | Directivos | Docentes | Nodo útil |
|---|---|---|---|
| Docentes (directorio) | `167:1008` | `117:1761` | `181:1770` (tarjetas) |
| Perfil del docente | `171:677` | `193:861` | el contenido de `171:677` |
| Agregar docente (ventana) | `181:1654` | no | `181:1914` |
| Editar docente (ventana) | `181:1999` | no | la ventana dentro del frame |
| Eliminar docente (ventana) | `171:1371` | no | la ventana dentro del frame |
| Grupos | `167:1492` | `117:582` | `167:1865` |
| Grupos, otros grados y ciclos | `205:4794` a `205:7844` | `193:1380`, `193:1672`, `193:1964`, `205:3030` a `205:4488` | igual; cambia el color del ciclo |
| Perfil del estudiante | `171:1011` | `193:2256` | el contenido de `171:1011` |
| Agregar estudiante (ventana) | `181:2265` | `193:2500`, no se hace (D4) | la ventana dentro del frame |
| Editar estudiante (ventana) | `181:2601` | `193:2862`, no se hace (D4) | la ventana dentro del frame |
| Eliminar estudiante (ventana) | `171:1653` | `193:3179`, no se hace (D4) | la ventana dentro del frame |
| Mi perfil del docente: título, descripción y autorizaciones | no | `199:2597` | tarjeta "Datos personales" |

También: menú, escritorios, "Docente asignado" del acudiente (quedó pendiente de E1 y E2), restablecer contraseñas y
entrar con usuario (`TODO.md` #36), porque un estudiante puede no tener correo.

Fuera: "Escribir" y "Escribir al acudiente" (E8), limitar chats y sesiones al docente asignado (`TODO.md` #15),
historial de matrícula (#6) y el buscador del encabezado (E10).

## 2. Diferencias con Figma

| Figma | Qué se hace |
|---|---|
| El docente agrega, edita y elimina estudiantes | No (D4). Los botones dependen del permiso, y el docente no lo tiene |
| "Eliminar… Esta acción no se puede deshacer" | Se **desactiva** la cuenta, nunca se borra: hay entregas y evaluaciones. Texto: "Su perfil dejará de aparecer y no podrá entrar. Su trabajo se conserva. Administración puede reactivar la cuenta." El botón sigue siendo "Sí, eliminar" |
| Agregar estudiante solo pide el correo del acudiente | Se agrega "Correo del estudiante (opcional, no será visible)". Todo estudiante nuevo recibe un **usuario**, y entra con él o con su correo. "Entregar sesión" sigue igual |
| No dice cómo recibe la persona su contraseña | Contraseña temporal: se muestra **una vez** en pantalla, se envía por correo y se cambia al entrar (sección 3.4). La del estudiante llega al correo del acudiente |
| El login dice "Escribe tu usuario" y hoy la app dice "Escribe tu correo" | "Escribe tu correo o tu usuario", el texto que Diego pidió al principio |
| "Grupos a cargo" muestra solo los cuatro ciclos | Ciclos y grados, como en el formulario de eventos: marcar un ciclo marca todos sus grados. El directorio de Figma lista grados |
| Tarjeta "Permisos" en el perfil del docente, sin decir dónde se registran | Cada docente los responde en "Mi perfil" (sección 3.8). La tarjeta la ven los directivos y el propio docente |
| Casilla "Datos" opcional al agregar | Obligatoria: sin la autorización de la Ley 1581 no se vincula a un acudiente. Hoy `/admin` exige lo mismo |
| Solo "Autorizado" y "Pendiente" | Se agrega "No autorizado" (rojo), para cuando alguien dijo que no. "Pendiente" es que no ha respondido |
| Avance de un estudiante de grado 1 en porcentaje | Igual que Figma: las estrellas son para estudiantes y familias; el personal ve el porcentaje actual (D2) |
| Texto blanco sobre naranja, verde y turquesa en "Ver más" y en los grados | Texto oscuro sobre el mismo fondo, como en E4 |
| La lista de grupos no dice cómo entregar una sesión | Se agrega "Entregar sesión" y "Gestión avanzada", que hoy solo están en `/academia` (sección 5.3) |
| "Escribir" y TikTok | No aparecen |

## 3. Reglas de la entrega (hacer esto primero, con sus tests)

### 3.1 Techo de delegación: `.all` incluye `.own`

**Hoy la rectora no puede crear ni editar un docente.** El docente tiene `projects.view.own`, `projects.update.own`,
`gallery.update.own` y `events.update.own`; la rectora tiene las versiones `.all`, y `HasDelegationCeiling` compara nombres
exactos. Lo reconoce un comentario en `StudentsCreatePermissionUserEditingTest`.

En `HasDelegationCeiling`, un método privado `missingFrom(Collection $required): Collection` devuelve los permisos que le
faltan a la persona, y da por cubierto `X.own` si tiene `X.all`. Úsalo en `assignableRoles()` y `canManageUser()`.
`assignablePermissionNames()` no cambia.

- Solo esa equivalencia. `.scoped` no se toca, y `.own` nunca cubre `.all`.
- Resultado esperado: rectoría puede asignar y administrar docentes. Coordinación y secretaría siguen sin poder (les faltan
  permisos de evaluación). Nadie fuera de `super_admin` administra a un `super_admin`.
- Actualiza el comentario de ese test y agrega los casos.

### 3.2 Migraciones

**`2027_01_01_000540_prepare_users_for_portal_accounts`**
- `users.email` pasa a `nullable` (`->nullable()->change()`), conservando el índice único: admite varios vacíos.
- `users.username`, `string(40)`, nullable y único.
- `users.temporary_password_expires_at`, `timestamp` nullable, con cast. Con fecha, la contraseña es temporal y hay que
  cambiarla; vacía, es una contraseña normal.
- Las dos columnas quedan **fuera** de `#[Fillable]`.
- `down()`: quita las dos columnas y deja `email` como está, con un comentario (volverla obligatoria fallaría con vacíos).

**`2027_01_01_000550_create_teacher_grade_assignments_table`**
- En `teacher_profiles`, que existe sin datos ni modelo: `title` `string(150)` nullable, `bio` `text` nullable y
  `thinking_field_id` FK nullable, `nullOnDelete`. `specialty` se deja quieta.
- Tabla nueva:

| Columna | Tipo | Nota |
|---|---|---|
| `user_id` | FK `users`, `cascadeOnDelete` | El docente |
| `school_grade_id` | FK `school_grades`, `cascadeOnDelete` | |
| `year` | `unsignedSmallInteger` | Año lectivo |
| `is_director` | boolean, `default(false)` | Director de grupo |
| `timestamps` | | Único: (`user_id`, `school_grade_id`, `year`). Índice: (`school_grade_id`, `year`) |

El campo de pensamiento va en el perfil y no aquí, porque Figma pide uno por docente. `teacher_assignments` no se toca.

**`2027_01_01_000560_create_data_authorizations_table`** (una sola tabla para estudiantes y docentes)

| Columna | Tipo | Nota |
|---|---|---|
| `subject_user_id` | FK `users`, `cascadeOnDelete` | De quién son los datos: el estudiante o el docente |
| `granted_by_user_id` | FK `users`, `cascadeOnDelete` | Quién autoriza: el acudiente, o el mismo docente |
| `type` | `string(20)` | `imagen`, `informacion`, `datos`, `publicacion` |
| `granted` | boolean | |
| `recorded_by_user_id` | FK `users`, nullable, `nullOnDelete` | Quién lo escribió en el sistema |
| `policy_version` | `string(20)` | `config('legal.data_treatment_policy_version')` |
| `timestamps` | | Índice: (`subject_user_id`, `type`, `id`) |

- **Solo se agregan filas:** cada cambio es una fila nueva y vale la más reciente de esa persona, quien autoriza y tipo. Así
  queda la historia de quién autorizó qué y cuándo. Si no hubo cambio, no se escribe nada.
- Sin fila: "Pendiente". `granted` en falso: "No autorizado". Al crear un estudiante, lo que no se marca queda pendiente; al
  editar, quitar una marca escribe "No autorizado".
- Para un **estudiante**, `datos` no se escribe aquí: se lee de `DataTreatmentConsent`, que es el registro legal. Para un
  **docente** sí, porque esa tabla es solo de acudientes.

### 3.3 Modelos y lectura

En `app/Modules/Identity`: `TeacherProfile`, `TeacherGradeAssignment` y `DataAuthorization`, con factories.
En `User`: `teacherProfile()`, `gradeAssignments()` y el scope `active()`.

- **Año lectivo:** siempre `InstitutionSetting::get('current_academic_year', config('school.current_academic_year'))`. Hoy
  esa lectura está copiada en varios archivos: crea `App\Modules\Institution\Support\AcademicYear::current()` y úsala en
  lo nuevo. No cambies los demás.
- **Director de un grado:** la asignación con `is_director` de ese año cuya persona está **activa** y es docente.
- **Contacto del estudiante:** el acudiente con `is_primary_contact`; si no hay, el primero por id del vínculo. Un solo
  método, `User::primaryGuardian()`, que respete relaciones ya cargadas. Úsalo también en `ChildProfile` sin cambiar su
  regla propia (si no hay principal, se muestra quien tiene la sesión).

### 3.4 Acceso: usuario y contraseña temporal

**Usuario**
- Todo estudiante creado en el portal recibe uno: primer nombre sin tildes, punto y cuatro cifras al azar (`juan.4821`). No
  lleva apellido. Si ya existe, se genera otro. Siempre en minúsculas y sin `@`.
- `App\Livewire\Shared\Login`: con `@` busca por `email`; sin `@`, por `username`. Quita espacios y pasa a minúsculas. El campo
  pasa a `type="text"` con `autocapitalize="none"`, y el texto a "Escribe tu correo o tu usuario". El límite de intentos usa
  lo escrito más la IP, y el mensaje de error es el mismo en todos los casos. Conserva la propiedad `email`, con un
  comentario, para no romper los tests.
- `/admin` y `/academia` siguen entrando solo con correo: los estudiantes no usan esos paneles. En `UserForm`, el usuario se
  ve en modo lectura.
- El usuario se muestra en la ventana de acceso y en el correo, no en los perfiles.

**Crear la contraseña**
- `IssueTemporaryPasswordAction::execute(User $actor, User $target): string`. Autoriza `resetPassword` (al crear la cuenta la
  llaman las Actions de 3.6, ya autorizadas). Genera `Str::password(12, symbols: false)`, la guarda con hash, pone la
  fecha de vencimiento a **15 días**, renueva `remember_token`, borra las sesiones de esa persona en la tabla `sessions` y
  devuelve el texto. Dispara `TemporaryPasswordIssued` **sin la contraseña**.
- **En la app no queda en claro en ninguna parte:** ni base, ni log, ni URL, ni `session()`, ni propiedad pública de Livewire. El
  componente la guarda en una propiedad `protected`: se ve en la respuesta de esa petición y desaparece en la siguiente.

**Enviarla por correo**
- `SendAccessCredentialsAction`, con la notificación `AccessCredentials` (solo `mail`). Se envía **en el momento, después de
  confirmar la transacción**, con `notifyNow()` y **sin** `ShouldQueue`: las colas del proyecto se guardan en la base y la
  contraseña quedaría escrita en `jobs` o `failed_jobs`.
- Si falla, la cuenta queda creada y la ventana dice "No se pudo enviar el correo. Entrega estos datos en persona." El error
  se registra con su clase, nunca con el contenido. Ponle a `smtp` un `timeout` de 10 segundos en `config/mail.php`.
- Con `MAIL_MAILER=log` no se envía: escribiría la contraseña en el log. Se trata como "no enviado".

| Cuenta | A quién llega |
|---|---|
| Docente | A su correo |
| Acudiente nuevo | A su correo, en un solo mensaje con sus datos y los del estudiante |
| Estudiante con acudiente que ya tenía cuenta | Al acudiente, solo los datos del estudiante |
| Estudiante, aunque tenga correo propio | Siempre al acudiente principal, nunca al estudiante |

- El correo lleva nombre, usuario o correo para entrar, contraseña temporal, enlace al login, los 15 días y "Si no esperabas
  este mensaje, avísale al colegio". No lleva grado, documento ni otros datos del estudiante.

**Ventana "Datos de acceso"**
- Por cada cuenta: nombre, usuario o correo, contraseña con "Copiar", y a qué correo se envió (`a***@gmail.com`). Aviso: "No se
  vuelve a mostrar". Se cierra solo con "Listo", no con Escape ni tocando afuera.

**Cambio obligatorio**
- Middleware `RequirePasswordChange` en el grupo `web`, después de `EnsureUserIsActive`, y en los dos paneles de Filament. Con
  contraseña temporal, toda página redirige a `/perfil?ventana=clave`. Deja pasar `profile.show`, `/logout`, `/livewire/*` y
  los archivos de perfil. **No aplica con una sesión entregada** (`active_grant_id`): ahí nadie puede cambiar la clave y
  quedaría en un bucle.
- "Mi perfil" explica "Cambia tu contraseña temporal para continuar" y la ventana no se puede cerrar.
  `ChangeOwnPasswordAction` vacía la fecha y exige que la nueva sea distinta de la actual.
- Si ya venció, `Login` no deja entrar, aunque la contraseña sea correcta: "Tu contraseña temporal venció. Pídele otra al
  colegio." Los paneles de Filament aplican lo mismo.

**Restablecer**
- En el perfil del docente, "Restablecer contraseña". En el del estudiante, una ventana para elegir la del estudiante o la del
  acudiente. También en `EditUser` de `/admin`. Todas piden confirmar y siguen las reglas de arriba.
- Un estudiante sin usuario lo recibe en ese momento.
- El login dice "Comunícate con secretaría", pero hoy `/admin` solo permite poner la contraseña **al crear** la cuenta: nadie
  puede restablecerla. Secretaría queda habilitada para estudiantes y acudientes.

### 3.5 Permisos

No hay permisos nuevos. Métodos nuevos en `UserPolicy`:

| Método | Quién |
|---|---|
| `viewDirectory` | `hasAnyRole` rector, coordinator, teacher o super_admin |
| `createTeacher` | `users.create`, `teacher-assignments.manage` y el rol `teacher` dentro de `assignableRoles()` |
| `updateTeacher($target)` | El objetivo es docente, `users.update`, `teacher-assignments.manage` y `canManageUser` |
| `deactivateTeacher($target)` | Igual que `updateTeacher`, y no es uno mismo |
| `viewStudentProfile($student)` | `viewDirectory`, `students.view` y el objetivo es estudiante |
| `createStudent` | `students.create` |
| `updateStudent($student)`, `deactivateStudent($student)` | `students.update` y el objetivo es estudiante |
| `resetPassword($target)` | No es uno mismo; cuenta activa, con correo o usuario; `update` si es personal, `students.update` si es estudiante o acudiente |

- En la práctica: **rectoría** hace todo. **Coordinación** y **docentes** solo consultan. Secretaría sigue en `/admin`.
- No cambies `create`, `update` ni `delete`: los usa `/admin`.
- Cada método de Livewire que abre una ventana o guarda vuelve a autorizar. Esconder el botón no basta.
- Un perfil de alguien inactivo o de otro rol da 404.

### 3.6 Actions

Todas en `app/Modules/Identity/Actions`, en transacción y con su evento. **No** reutilices `CreateStaffUserAction` ni
`AssignPermissionsAction`: son código muerto con imports rotos (`TODO.md` #4).

**`CreateTeacherAction`** y **`UpdateTeacherAction`**
- Nombre, título, correo (solo al crear), campo de pensamiento, grados, director, descripción y foto.
- El rol es siempre `teacher`, escrito en la Action; nunca llega del formulario.
- Correo en minúsculas y sin espacios, único entre todas las cuentas, también las inactivas. No se edita aquí.
- El grado que dirige se agrega solo a los grados a cargo. Al menos un grado activo.
- Un grado tiene un solo director por año: si ya lo tiene, error "Este grado ya tiene director: Ana Gómez." Si ese director
  está inactivo, se le quita la marca y se sigue. Bloquea el grado con `lockForUpdate()` mientras se revisa.
- Al editar se sincronizan los grados **del año actual**; los de otros años no se tocan.

**`CreateStudentAction`**
- Crea el estudiante (rol `student`, sin permisos) con nombre, grado y correo opcional, y siempre con usuario y
  contraseña temporal (3.4). Sin correo, `email` queda vacío.
- `group_id`: si el ciclo del grado tiene **un** solo grupo ese año, se asigna. Si hay varios o ninguno, queda vacío y la
  ventana final avisa "Falta asignar el grupo para el chat y la entrega de sesión".
- Acudiente, según el correo:

| El correo es de… | Qué pasa |
|---|---|
| Nadie | Se crea la cuenta con rol `parent` y contraseña temporal |
| Un acudiente activo | Se vincula a esa cuenta. **No** se cambia su nombre ni su contraseña. La ventana final lo dice: "Ya tenía cuenta: Ana Gómez" |
| Un acudiente inactivo | Error: "Esa cuenta está desactivada. Pide a administración que la reactive." |
| Personal o un estudiante | Error: "Ese correo ya se usa en otra cuenta. La familia necesita uno distinto." |

- Vincula con `RecordDataTreatmentConsentAction` (contacto principal), que registra el consentimiento legal. Exige "Datos".
- Registra las demás autorizaciones marcadas.
- Correo del estudiante y del acudiente: distintos entre sí.

**`UpdateStudentAction`**
- Nombre, grado, foto, nombre y parentesco del contacto principal, y autorizaciones de ese acudiente.
- Si el acudiente tiene otros hijos, avisa junto al nombre: "También cambiará en el perfil de Juan Pérez."
- Si el estudiante no tiene acudiente, la ventana muestra el bloque de crear, con correo.
- "Datos" aparece marcada y fija si ya hay consentimiento. Si falta, se puede marcar y se registra. Retirarla es un trámite
  legal: no se hace desde aquí.
- Si el grado nuevo es de otro ciclo, `group_id` se recalcula con la regla de crear, y la ventana avisa antes de guardar:
  "Cambia de ciclo: verá los proyectos del nuevo ciclo." Su avance anterior no se borra.

**`DeactivateUserAction`**
- `is_active = false`. No borra nada. `EnsureUserIsActive` corta su sesión en la siguiente petición.
- Un acudiente **no** se desactiva al retirar a su hijo: puede tener otros.

**`SetProfilePhotoAction`**
- Foto de otra persona, subida por quien tiene `updateTeacher` o `updateStudent`. Disco privado, carpeta y compresión de
  `UpdateOwnPhotoAction`. Extrae lo común en vez de copiarlo.
- Estudiante: exige "Uso de imagen" autorizado y respeta `photo_upload_blocked`.
- La foto se procesa después de la transacción: si falla, la persona queda creada, se avisa y se puede reintentar al editar.

**`UpdateOwnTeacherProfileAction`:** título y descripción propios. El nombre y los grados no.

**`RecordAuthorizationsAction`:** la única que escribe en `data_authorizations`. Para un estudiante la llaman las Actions de
arriba; para un docente, solo él mismo.

### 3.7 Efectos de un usuario inactivo y de un correo vacío

Recorre estos lugares; cada uno con su test:

- **Estudiante inactivo:** no sale en Grupos, en los hijos del acudiente (`SelectsChild::ownChildren()`) ni en los
  recordatorios de entrega (`SendSubmissionDeadlineRemindersAction`). Las listas de `/academia` para crear equipos, chats y
  entregas dejan de ofrecerlo, pero lo que ya existe se sigue viendo.
- **Eventos del colegio:** un acudiente cuyo único hijo de ese grado está inactivo no recibe el aviso
  (`ResolveSchoolEventRecipientsAction`) ni ve el evento por ese grado (`SchoolEvent::visibleTo`).
- **Docente inactivo:** no sale en el directorio, en el escritorio ni como director. Sus proyectos siguen publicados.
- **Correo vacío:** `MailChannel` no envía nada si no hay dirección; confírmalo con un test de `EvaluationReceived`. En
  `UserForm`, el correo es obligatorio salvo para estudiantes. Las tablas muestran "Sin correo".

### 3.8 Autorizaciones del docente

La autorización la da la propia persona, así que **el docente responde por sí mismo** y rectoría solo consulta. Rectoría no
puede marcarlas en su nombre.

- En "Mi perfil", tarjeta "Mis autorizaciones" con las cuatro de Figma. Cada una trae una frase que la explica y dos opciones,
  "Autorizo" y "No autorizo", sin nada marcado de antemano. Muestra la fecha de la última respuesta.

| Tipo | Texto (borrador: lo revisa el colegio) |
|---|---|
| Uso de imagen | El colegio puede usar mis fotos y videos dentro de la plataforma |
| Uso de información | Mi nombre, título y descripción se muestran a la comunidad del colegio |
| Tratamiento de datos | El colegio puede tratar mis datos personales para fines laborales y académicos |
| Publicación | El colegio puede publicar mi imagen y mi nombre en redes sociales y página web |

- Los textos van en `config/legal.php`, con la versión de la política, para cambiarlos sin tocar las pantallas.
- Puede cambiar su respuesta cuando quiera. La de tratamiento de datos, una vez autorizada, se retira hablando con rectoría,
  igual que la de los estudiantes.
- Mientras falte alguna, su escritorio muestra "Tienes autorizaciones por responder", con enlace. No bloquea el uso.
- En el perfil del docente, la tarjeta "Permisos" la ven solo los directivos y él mismo. Los demás docentes no, como en Figma.


## 4. Base visual

- **Íconos nuevos** en `public/images/innovartec/portal/`: docente (`181:1718`). Comprueba si `user.svg` ya es el ícono de
  persona (`181:1774`) antes de descargar otro.
- **`<x-portal.photo-tile :user size>`:** el recuadro lila de esquinas redondeadas de Figma, con la foto o el ícono. Lo usan
  tarjetas, perfiles y ventanas. El círculo del encabezado no cambia.
- **`<x-portal.grade-picker>`:** saca el selector de ciclos y grados de `event-form.blade.php`. Los tests de eventos pasan antes
  de seguir.
- **`<x-portal.cycle-row>`:** la fila "Proyectivo — Grados 0, 1, 2". Hoy los colores por ciclo están escritos en el
  escritorio: llévalos a una sola clase, `App\Modules\Institution\Support\CyclePalette`, y úsala en los dos sitios.
- **`<x-portal.person-delete>`:** ventana roja de eliminar con foto, nombre y detalle.
- Reutiliza `modal`, `breadcrumb`, `search-input`, `listbox`, `option-chip`, `progress-bar`, `status-chip`, `empty-state`,
  `card` y `button`.

**La foto dentro del formulario:** el componente tiene `$step` (`datos` o `foto`). "Subir foto" cambia la ventana al recorte de
`<x-portal.photo-dialog>`; su `savePhoto()` solo valida y vuelve a los datos con la vista previa. Se guarda al enviar el
formulario. Lo escrito no se pierde al ir y volver, y nunca hay dos ventanas a la vez.

## 5. Pantallas

Componentes en `app/Livewire/Directory`. Rutas con `auth` y `expire-delivered-session`; el acceso lo decide la Policy.

| Ruta | Nombre | Componente |
|---|---|---|
| `/docentes` | `portal.teachers` | `TeacherDirectory` |
| `/docentes/{user:uuid}` | `portal.teachers.show` | `TeacherProfileShow` |
| `/grupos?grado=1` | `portal.groups` | `GroupDirectory` |
| `/grupos/estudiantes/{user:uuid}` | `portal.students.show` | `StudentProfileShow` |

Las ventanas de agregar y editar son componentes aparte (`TeacherForm`, `StudentForm`), como `EventForm`.

### 5.1 Docentes

- Dos columnas de tarjetas (una hasta 1100 px): foto, nombre, título, descripción a dos líneas y "Grupos: 0, 1, 2".
- Quien es docente se ve primero, con "(tú)" y "Editar mi perfil", que lleva a `/perfil`. Los demás, por nombre.
- "Agregar docente" y la papelera, solo con permiso.
- Buscador por nombre y título, con espera de 300 ms. Paginación de 12 con el buscador en la URL.
- Sin datos: "Sin título registrado" no se escribe; la línea se omite. Sin grados: "Sin grupos asignados".

### 5.2 Perfil del docente

- Encabezado con foto, nombre, título y "Director de grupo: grado 1" (se omite si no dirige).
- **Información:** campo de pensamiento. **Grupos a cargo:** una fila por ciclo. **Sobre el docente:** descripción y
  "Proyectos que acompaña" (los creados por esa persona y publicados; hasta 5 y "y N más").
- El nombre del proyecto es enlace a `/academia` solo si `ProjectPolicy::view` lo permite.
- **Permisos:** las cuatro autorizaciones, solo para directivos y el propio docente (3.8).
- "Editar perfil", "Restablecer contraseña" y "Eliminar", según permiso. El correo **nunca** se muestra.

### 5.3 Grupos

- Izquierda: los cuatro ciclos con sus grados y "Ver más". Derecha: pestañas de los grados del ciclo elegido, "Estudiantes de
  grado 1", "Director de grupo: …" (o "Sin director de grupo") y la tabla.
- `?grado=` lleva el nivel (0 a 9). Un valor inválido abre el primer grado activo. "Ver más" abre el primer grado del ciclo.
  Un docente con grados asignados entra por el primero de los suyos.
- Los nombres de ciclo y grado salen de la base, en orden. Con un grado inactivo, no hay pestaña.
- Tabla: número, estudiante, acudiente principal (o "Sin acudiente") y "Ver perfil". Buscador por estudiante dentro del grado.
  Página de 30. Bajo 640 px, cada fila es una tarjeta; la tabla no se desplaza de lado.
- "Agregar estudiante" abre la ventana con el grado actual elegido.
- Bajo los ciclos, tarjeta "Herramientas del grupo": "Entregar sesión" por cada grupo del ciclo y año actual, con la misma
  condición que `GroupsTable` (`Gate::allows('create', [ChatMessage::class, $group])`), y "Gestión avanzada" hacia la lista de
  estudiantes de `/academia`, donde sigue la moderación de fotos.
- Con `students.update`, si hay estudiantes activos sin grado: "N estudiantes sin grado", con enlace a esa lista.

### 5.4 Perfil del estudiante

- Ruta Institución › Grupos › Grado 1 › Perfil. Encabezado: foto, nombre, "Grado 1 · Proyectivo" y director de grupo.
- **Acudiente:** nombre y parentesco (con `ParentStudent::RELATIONSHIP_OPTIONS`). Nunca correo, teléfono ni documento. Si hay
  varios, el principal primero y el resto debajo.
- **Avance por campo:** `AggregateThinkingFieldProgressAction`, con porcentaje. **Proyectos:** los publicados de su ciclo, con
  docente y avance, como en `ChildProjects`. Sin avance: "Todavía no hay avance para mostrar".
- **Permisos:** las cuatro, del contacto principal. Si hay varios acudientes, el título dice de quién son.
- Acciones según permiso, incluida "Restablecer contraseña" (del estudiante o del acudiente).

### 5.5 Ventanas

- Los campos, textos y orden de Figma. Obligatorios con asterisco, errores junto al campo y foco en el primero.
- Límites: nombre 150, título 150, descripción 1.000.
- Guardar se desactiva mientras envía. Un doble clic no crea dos cuentas: el índice único del correo lo impide, y ese choque
  se muestra como error del campo, no como error 500.
- Al guardar se cierra, avisa y la lista se actualiza. Al eliminar desde el perfil, vuelve a la lista con el aviso.

### 5.6 Mi perfil (docente)

Título y descripción editables, con "Guardar cambios" y la ayuda "Descripción que ven los demás en tu perfil". Debajo, "Mis
autorizaciones" (3.8). Los demás roles no cambian.

## 6. Menú, escritorios y acudiente

- **Menú:** en "Institución", "Docentes" (`portal.teachers`) y "Grupos" (`portal.groups`), con `active` para sus perfiles. Ya no
  llevan a `/academia`.
- **Escritorio del directivo:** la tarjeta "Docentes" enlaza a `/docentes` y cada nombre a su perfil.
- **Escritorios de directivo y docente:** "Grupos" lleva a `/grupos`, y cada ciclo a su primer grado.
- **Acudiente:** "Docente asignado" en el escritorio y en "Perfil del estudiante": el director de grupo del grado, solo el
  nombre. Si no hay, la línea no aparece.

## 7. Privacidad

- Correos, documentos y teléfonos no salen en ninguna pantalla nueva (salvo el correo oculto a medias de la ventana de
  acceso) ni en los datos que Livewire deja en la página. No pongas
  modelos `User` en propiedades públicas: guarda el UUID con `#[Locked]`.
- Estudiantes y acudientes reciben 403 en las cuatro rutas.
- Solo un aviso de "correo ya usado" puede mostrar un nombre, y solo si es de un acudiente.
- Las autorizaciones **se registran y se muestran, pero no bloquean nada por sí solas** en galería, foros ni biblioteca. La
  única regla automática es la de la foto de perfil (3.6). Escríbelo en el PR y en `TODO.md` #27.

## 8. Tests

En `tests/Feature/Identity`, `tests/Feature/Directory` y las carpetas que ya existen.

- **Techo:** rectoría puede asignar y administrar docentes; coordinación y secretaría no; `.own` no cubre `.all`; nadie
  administra a un `super_admin`; los tests actuales de creación y edición pasan sin cambiar su resultado.
- **Permisos:** cada método de 3.5 con todos los roles. Un docente que llama a `save` o `delete` por Livewire recibe 403.
- **Crear docente:** rol correcto aunque el formulario envíe otro, correo repetido, grados, director ocupado, director
  inactivo, otro año intacto.
- **Crear estudiante:** los cuatro casos del correo, "Datos" obligatoria, consentimiento registrado, sin correo, asignación de
  grupo, hermano vinculado sin cambiar la cuenta. Si algo falla, no queda nada a medias.
- **Editar estudiante:** cambio de ciclo, autorización que va y vuelve deja historia, sin cambios no escribe.
- **Retirar:** no borra nada, corta la sesión, desaparece de los lugares de 3.7, el acudiente sigue activo.
- **Contraseña temporal:** entra, obliga a cambiarla, vence a los 15 días, no aparece en la respuesta siguiente ni en los datos
  de Livewire, cierra las demás sesiones, no aplica con sesión entregada, funciona en los paneles.
- **Correo de acceso:** cada fila de la tabla de 3.4; la del estudiante nunca le llega a él; no crea filas en `jobs` ni con la
  cola en `database`; si el envío falla, la cuenta existe y la ventana lo dice; el log no contiene la contraseña.
- **Usuario:** entra con usuario y con correo, con mayúsculas y espacios; repetido, se genera otro; límite de intentos.
- **Autorizaciones del docente:** solo él responde, rectoría recibe 403, otro docente no ve la tarjeta, la historia se conserva.
- **Foto:** sin autorización de imagen, bloqueada, de otro rol.
- **Páginas:** contenido por rol, sin correos en el HTML, 404 de inactivos, `?grado=` inválido, buscador, y el número de
  consultas no crece con 30 estudiantes.
- **Los que cambian:** `PortalDesktopTest` y los que esperen "Grupos" en `/academia`.

Nunca dos corridas a la vez: comparten la base de pruebas. Por carpetas, en primer plano. Correr tests borra las cuentas
sembradas para revisar: siembra después.

## 9. Orden de trabajo (un commit por paso)

1. Rama. Commit de este plan y `fase-1-roles.md`.
2. Techo de delegación (3.1), con tests. Corre las carpetas `Identity` e `Institution` completas.
3. Migraciones, modelos, factories, `AcademicYear` y Policy, con tests.
4. Efectos de inactivos y de correo vacío (3.7), con tests.
5. Componentes Blade e íconos. Los tests de eventos y escritorios pasan.
6. Consulta: Docentes, perfil del docente, Grupos, perfil del estudiante, menú y escritorios. **Aquí se puede cortar.**
7. Entrar con usuario, contraseña temporal, correo de acceso, cambio obligatorio y restablecer, también en `/admin`.
8. Agregar, editar y eliminar docente; "Mi perfil" del docente con sus autorizaciones.
9. Agregar, editar y eliminar estudiante, con acudiente, autorizaciones y foto.
10. "Docente asignado" del acudiente.
11. `TODO.md`: #14 (ya se puede restablecer desde el portal y `/admin`), #15 (ya existe el dato de docente y grado; falta
    limitar chats, sesiones y eventos para docentes), #27 (las autorizaciones se registran, no bloquean; los textos del
    docente son un borrador), #36 (hecho para el portal) y una entrada nueva: al cambiar el año lectivo hay que volver a asignar grados y directores.
12. En desarrollo `MAIL_MAILER` es `smtp` real: **para revisar usa la base de pruebas con el correo en `array`**, y no envíes nada
    a direcciones reales. `php artisan migrate` en desarrollo, `npm run build`, tests por carpetas y revisión con sesión real como rectora,
    coordinación, docente y acudiente en la base de pruebas.
13. PR contra `main`, sin fusionar, con lo probado, lo que falta y las decisiones usadas.

## 10. Decisiones (respondidas por Diego el 2027-01-01)

| # | Pregunta | Decisión | Dónde está |
|---|---|---|---|
| 1 | ¿Cómo recibe su contraseña una cuenta nueva? | En pantalla y por correo. La persona la cambia al entrar | 3.4 |
| 2 | ¿Coordinación crea y edita docentes y estudiantes? | No, solo consulta | 3.5 |
| 3 | ¿Cómo se registran los permisos del docente? | Diego lo dejó a criterio del plan: cada docente responde en "Mi perfil" | 3.8 |
| 4 | ¿Los estudiantes tienen correo propio? | Opcional. Su contraseña llega al correo del acudiente. Para entrar sin correo se agrega el usuario | 3.4 |
| 5 | ¿Un docente ve a todos los estudiantes? | Sí | 3.5 |

Puestos por el plan, sin confirmar: el usuario con forma `juan.4821` y los 15 días de la contraseña temporal. Dilo en el PR.

## 11. Criterios de aceptación

- [ ] Rectoría crea un docente y esa persona entra con la contraseña temporal, la cambia y se ve en el directorio.
- [ ] Rectoría crea un estudiante con acudiente nuevo, y luego un hermano con el mismo acudiente, sin duplicar la cuenta.
- [ ] Un estudiante sin correo entra con su usuario y la contraseña que recibió su acudiente.
- [ ] Cada docente responde sus autorizaciones y rectoría las ve en su perfil, sin poder cambiarlas.
- [ ] Docentes y coordinación consultan todo y no pueden cambiar nada, tampoco llamando a Livewire directamente.
- [ ] Retirar a alguien no borra ningún dato y se puede revertir desde `/admin`.
- [ ] Ningún perfil ni lista muestra correos, documentos ni teléfonos, y la contraseña temporal no queda en claro en la base, la
  cola ni los logs.
- [ ] Cada vínculo nuevo de acudiente tiene su consentimiento de tratamiento de datos.
- [ ] "Entregar sesión" y la moderación de fotos siguen a mano.
- [ ] Las pantallas coinciden con Figma a 1440 px, salvo la sección 2, y se usan con teclado.
- [ ] Sin desplazamiento horizontal entre 320 y 1920 px.
- [ ] Todos los tests pasan, `deploy` no se tocó y no se borró ningún dato.
