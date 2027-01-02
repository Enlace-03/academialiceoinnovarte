# Entrega 7b: destinatarios de lo que publica rectoría

Amplía las publicaciones de directivos de la entrega 7 (`staff_posts`). Se implementa en una rama nueva, **después** de
fusionar el PR #9.

## 1. Decisiones confirmadas (Diego, 2027-01-01)

1. Destinatarios: todos, solo docentes, solo directivos, docentes elegidos, acudientes de un estudiante, acudientes de un
   grado o de un ciclo.
2. Los acudientes **leen y responden**, y ven los nombres de quienes respondan.
3. **"Todos"** es docentes, directivos y acudientes, **sin estudiantes**.
4. Vale para publicaciones, avisos y reuniones. A los acudientes el aviso les llega también **por correo**.

No cambia: los acudientes **no** entran a los foros de estudiantes ni a las mesas (D7), y los estudiantes no ven nada de
esto.

## 2. Datos

Una migración nueva, que solo agrega:

- `staff_posts.audience` string(20), default `teachers`: `all`, `teachers`, `directors`, `some_teachers`,
  `student_families`, `grade_families`, `cycle_families`. Lo ya publicado queda como `teachers`.
- `staff_post_targets`: `staff_post_id` (cascade), `user_id` nullable (docente o estudiante elegido), `school_grade_id`
  nullable, `cycle_id` nullable. Grado y ciclo con `restrictOnDelete`.

La audiencia **se calcula al consultar**, no se copia: un acudiente nuevo del grado ve lo publicado, y quien sale deja de
verlo.

## 3. Una sola regla de audiencia

`Community\Support\StaffPostAudience`, usada por todo lo demás:

- `includes(User, StaffPost)`: para la Policy.
- `scope(Builder, User)`: para listas, columna lateral, buscador y escritorios. Un test compara los dos con los mismos casos.
- `recipients(StaffPost)`: usuarios activos a quienes se avisa.

| Audiencia | Quién la ve, además de quien tiene `staff_posts.manage` |
|---|---|
| `all` | Docentes y acudientes |
| `teachers` | Docentes |
| `directors` | Nadie más |
| `some_teachers` | Los docentes elegidos |
| `student_families` | Acudientes de los estudiantes elegidos |
| `grade_families`, `cycle_families` | Acudientes con un hijo activo en esos grados o ciclos |

"Solo directivos" es rectoría y coordinación. Secretaría no entra en ninguna.

## 4. Permisos y privacidad

- `StaffPostPolicy::view()` usa `includes()`; `reply()` exige además que esté abierta. `answer()` (asistencia) pasa a
  cualquier destinatario que no la administre.
- `ReplyToStaffPostAction` y `AnswerMeetingAction` no cambian de firma; quien llama revisa la Policy.
- Un acudiente llega **solo** a `/foros` (lista de publicaciones dirigidas a él), `/foros/directivos/{uuid}` y los adjuntos
  de esas publicaciones. `/foros/{thread}` y `/mesas` le siguen respondiendo 403: `CommunityAccess` no cambia; la lista y el
  detalle de directivos usan su propia comprobación.
- En las respuestas, un acudiente sale con su nombre, "Acudiente" y sus iniciales, sin foto ni nombre del hijo.
- Los nombres de quién leyó o confirmó, y la lista de destinatarios, solo los ven los directivos.
- Los directivos ocultan cualquier respuesta, como hoy. El límite de 10 mensajes por minuto aplica igual.
- Cambiar la audiencia al editar está permitido; quien queda fuera deja de verla.

## 5. Pantallas

- **Formulario de publicar y de editar:** "¿Para quién?" con píldoras. Con "Docentes elegidos" y "Acudientes de un
  estudiante", buscador con casillas (nombre y grado); con grado o ciclo, `grade-picker`. Validar en la Action que lo elegido
  exista, esté activo y tenga el rol que corresponde.
- El título del bloque pasa de "Publica para los docentes" a "Publicar".
- Tarjetas y detalle muestran a quién va ("Todos", "3 docentes", "Acudientes de 5° de Primaria"). Solo a directivos.
- **Menú del acudiente:** "Foros" después de "Calendario". Su escritorio muestra las dos últimas publicaciones.
- "Respuestas de docentes" pasa a "Respuestas".
- Contadores ("Asistirán", "Sin leer") sobre `recipients()` sin contar directivos, salvo en `directors`.

## 6. Reuniones y calendario

El calendario solo sabe de docentes, familias, estudiantes y grados. Por eso **el evento de una reunión obedece a la
audiencia de la publicación**:

- Al crear o editar, marcar `for_teachers` o `for_families` según la audiencia.
- Si el evento tiene `staffPost()`: `SchoolEventPolicy::view()`, `SchoolEvent::scopeVisibleTo()` y
  `ResolveSchoolEventRecipientsAction` usan `StaffPostAudience`. Así una reunión con dos familias no se le muestra a las demás.
- Revisar también las marcas del mini calendario y el recordatorio del día anterior, que parten de esos mismos puntos.
- Cambiar los destinatarios de una reunión vacía las confirmaciones de quienes salen y avisa a quienes entran.

## 7. Avisos y correo

- Campanita: a todos los destinatarios, menos quien publica.
- Correo: **solo a acudientes** con correo, en publicación, aviso, reunión nueva, reunión cambiada y cancelada. Una
  notificación por persona, en cola, con título, fecha y enlace; **sin** el enlace de la reunión virtual.
- **Límite de envío:** el plan gratuito de Brevo admite 300 correos al día (confirmar en la cuenta). Un "Todos" con unas 200
  familias casi lo agota, y dos publicaciones el mismo día lo pasan. Antes de publicar a familias, la ventana muestra
  "Se enviará correo a N acudientes".
- **Cron obligatorio en producción:** los correos van en cola. Sin `queue:work` no sale ninguno.

## 8. Tests

- La tabla de la sección 3, caso por caso, con `includes()` y `scope()`.
- Acudiente de otro grado, estudiante y secretaría: 403 en detalle y adjunto.
- Acudiente: sigue sin entrar a `/foros/{thread}` ni `/mesas`.
- Reunión dirigida a una familia: no sale en el calendario ni en los avisos de otra.
- Correos: solo a acudientes incluidos, una vez, y sin enlace de reunión (`Notification::fake`).
- Lo publicado antes de la migración se sigue viendo igual.

## 9. Orden

1. Migración, audiencia, Policy y tests.
2. Actions (crear, editar) y formulario.
3. Calendario.
4. Avisos y correo.
5. Acceso y pantallas del acudiente, menú y escritorio.
6. Revisión en el navegador a 320-1920 px, suite completa y PR, sin fusionar.
