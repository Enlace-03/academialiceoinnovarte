# Entrega 8: chat, mensajes y anuncios

Escrito el 2027-01-01. Punto de partida: `main` con el PR #10 fusionado. Rama: `feat/fase-1-chat`. Leer antes las reglas
comunes de `fase-1-roles.md` (secciones 3 y 6).

## 1. Qué se construye

Una sola pantalla, `/chat`, con la lista de conversaciones a la izquierda y la conversación abierta a la derecha. El
acudiente la ve como **Mensajes**. Reúne lo que hoy está repartido (chat de grupo, chats de proyecto) y agrega lo que no
existe: mensajes de persona a persona y los anuncios y reuniones de rectoría dentro de la conversación.

| Rol | Pantallas de Figma |
|---|---|
| Directivos | Chat `169:573` · Nuevo chat `172:518` · Enviar anuncio `216:1313` |
| Docentes | Chat `117:974` · Chat con un grupo `197:599` · Nuevo chat `197:846` · Nuevo chat con un grupo `197:1176` |
| Estudiantes | Chat `37:1282` · Nuevo chat `211:225` |
| Acudientes | Mensajes `212:266` · Nuevo mensaje `212:423` |

Fuera de esta entrega: buscador general y centro de notificaciones (E10), videollamadas, audios, mensajes entre
estudiantes y mensajes entre acudientes.

## 2. Lo que Figma no resuelve

| # | Tema | Qué implementar |
|---|---|---|
| 1 | **"Enviar anuncio" y "Programar reunión"** | Ya existen desde la 7b: son un `staff_post` con destinatarios. Los botones abren `StaffPostForm` en una ventana, con la persona de la conversación ya elegida. **No crear un segundo sistema de anuncios.** Las tarjetas naranja y azul de la conversación son esas mismas publicaciones |
| 2 | **Grupo por grado o por ciclo** | Figma dice "Grupo grado 1"; hoy el chat es **por ciclo**. Se hacen **los dos**: "Ciclo Contextual · 12 estudiantes" y "5° de Primaria · 4 estudiantes". Cualquiera se puede apagar después (sección 4) |
| 3 | **Chats de proyecto** | Figma no los dibuja, pero existen y tienen mensajes. Aparecen en la lista como "Proyecto: nombre" o "Equipo: nombre" |
| 4 | **Mis grupos, para el estudiante** | Tampoco están en su Figma y el del ciclo es hoy su única entrada al chat. Quedan fijos arriba: su grado y su ciclo |
| 5 | **Casillas en "Nuevo chat"** | Parecen de varias personas, pero un chat es con una: se comportan como opción única. Para varias está el anuncio |
| 6 | **Filtro "Rector" del docente** | "Directivos": incluye coordinación |
| 7 | **Docente con docente** | Figma no lo ofrece. No se implementa |
| 8 | **Correo de las personas** | No mostrarlo en ningún buscador ni encabezado |

## 3. Quién puede escribirle a quién

Una sola clase, `Community\Support\ContactDirectory`, con `contacts(User $me, string $kind): Builder` para el buscador y
`canTalk(User $a, User $b): bool` para autorizar. Las dos salen de la misma regla y un test las compara con los mismos casos.

| | Docente | Rectoría y coordinación | Estudiante | Acudiente |
|---|---|---|---|---|
| **Docente** | No | Sí | Los suyos | Los de sus estudiantes |
| **Rectoría y coordinación** | Sí | No | No inicia ni recibe | Sí |
| **Estudiante** | Los suyos | No | **Nunca** | **Nunca** |
| **Acudiente** | Los de sus hijos | Sí | **Nunca** | **Nunca** |

- **"Los suyos":** el docente tiene una asignación del año (`TeacherGradeAssignment::current()`) en el grado del
  estudiante, o creó un proyecto publicado que ese estudiante puede ver (`User::canAccessProject()`).
- Las dos personas deben estar activas. Secretaría no participa.
- **La regla se comprueba en cada envío**, no solo al crear. Si el estudiante cambia de grado o el docente se va, la
  conversación queda en solo lectura: "Ya no pueden escribirse por este chat."
- Una persona con dos roles (docente que es acudiente) puede hablar si **alguno** de sus roles lo permite.
- Un docente sin asignaciones ni proyectos no ve a nadie: "Rectoría todavía no te ha asignado grados."

**Chats de grupo (ciclo y grado).** Estudiante: el de su ciclo y el de su grado. Docente: los grados que tiene asignados este
año y los ciclos de esos grados. Directivos: todos, en solo lectura y con `chat.moderate`. Acudiente: ninguno.

Hoy `ChatMessagePolicy::create()` deja entrar a cualquier docente en cualquier grupo (`TODO.md` #15), y "Entregar sesión" usa
esa misma regla. No tocarla: agregar `participate(User, Group|SchoolGrade)`, usada solo por `/chat`.

## 4. Datos

Migraciones solo aditivas: cuatro tablas nuevas y un cambio en `chat_messages`.

**`direct_conversations`**: uuid · `user_one_id` y `user_two_id` (el id menor siempre en `user_one_id`; único entre los
dos; `restrictOnDelete`) · `last_message_at` · timestamps. Índices por cada usuario con `last_message_at`.

**`direct_messages`**: uuid · `direct_conversation_id` (cascade) · `user_id` (`restrictOnDelete`) · `content` text nullable
· `is_hidden`, `hidden_at`, `hidden_by_user_id` · timestamps. Índice (`direct_conversation_id`, `id`).

**`chat_reads`**: `user_id` · `readable_type` string(40) · `readable_id` · `last_read_id` · único entre los tres primeros.
Sirve para las tres fuentes: no leídos = mensajes ajenos y visibles con `id` mayor que `last_read_id`. Al migrar no hay
filas: **lo anterior cuenta como leído** (sin fila, se compara con la fecha de la migración guardada en `config`), para que
nadie encuentre "40 sin leer" el primer día.

**`chat_supervision_views`**: `user_id` · `readable_type` string(40) · `readable_id` · `viewed_at`. Solo se agregan filas.

**`chat_messages` para los grados:** agregar `school_grade_id` nullable (`restrictOnDelete`, índice con `id`) y volver
`group_id` nullable. Un mensaje de ciclo lleva solo `group_id`; uno de grado, **solo** `school_grade_id`. Así ninguna consulta
de hoy, que filtra por `group_id`, muestra por error un mensaje de grado a todo el ciclo. `SendChatMessageAction` exige
exactamente uno de los dos. Revisar lo que ya lee esa tabla:

- `ChatMessagePolicy::view()` compara `group_id` con `===`: con los dos en nulo, un estudiante sin grupo vería mensajes de
  cualquier grado. Comparar solo valores no nulos.
- `RecalculateStudentProgressAction` (`chatParticipations` y `lastChatMessageAt`): contar los dos chats, o escribir en el del
  grado no sumaría al avance. Los pesos no cambian.
- `RecordChatMessageSent`: agregar `school_grade_id` al `payload`.
- `GroupChatModeration` en `/academia`: sigue solo con los de ciclo. Los de grado se moderan desde `/chat`.

**Apagar uno de los dos:** `config('innovartec.chat_groups')`, por defecto `['cycle', 'grade']`. Al quitar uno, desaparece de
las listas y no admite mensajes, pero lo escrito no se borra.

Dos personas que se escriben a la vez no deben crear dos conversaciones: `firstOrCreate` dentro de una transacción y, si
choca con el índice único, volver a leer.

**Adjuntos:** `community_attachments`, con alias nuevos en el `morphMap`: `direct_message`, `chat_message` y
`private_chat_message`. Las dos últimas tablas no admiten `content` nulo: guardar cadena vacía cuando solo va un archivo.
Mismos límites de hoy: 4 por mensaje, fotos de 8 MB, documentos de 10 MB, sin video.

Ampliar `HideCommunityContentAction`, `UserHasCommunityContentAction` y la ruta `community.attachments.show`. En esa ruta,
el adjunto de un mensaje oculto responde 404 salvo para quien modera.

## 5. La lista: `ListInboxAction`

Devuelve filas iguales para las tres fuentes: clave, tipo, nombre, detalle, último mensaje, hora, sin leer.

- Orden por último mensaje. Los grupos del estudiante van primero aunque no tengan mensajes.
- **Número fijo de consultas**, sin importar cuántas conversaciones haya: último mensaje con subconsulta y no leídos con
  un conteo agrupado. Test con 3 y con 15 conversaciones que compare la cantidad.
- 30 filas y "Ver más". El buscador filtra por nombre dentro de lo propio.
- Filtros. Docente: Todos, Estudiantes, Acudientes, Grupos, Directivos. Directivos: Todos, Familias, Docentes, Anuncios.
  Estudiante y acudiente: sin filtros, como en Figma.
- "Anuncios" lista los `staff_posts` de tipo aviso y abre el detalle que ya existe.
- Detalle de cada fila: "Docente · Director de grupo", "Docente · campo de pensamiento" (`TeacherProfile`), "Acudiente de:
  nombres", "Estudiante · 5° de Primaria".

## 6. La conversación

- Rutas: `/chat`, `/chat/persona/{uuid}`, `/chat/proyecto/{uuid}`, `/chat/ciclo/{uuid}` y `/chat/grado/{level}`. Los grados
  no tienen uuid: se usa su nivel (0 a 9), que no es un id. `/mi-grupo/chat` redirige al del ciclo propio y conserva el nombre
  `student.chat`.
- Mensajes propios a la derecha en lila, ajenos a la izquierda en gris. En grupo y equipo, el nombre va encima.
- Separador por día. 30 mensajes y "Ver anteriores".
- **Tarjetas de rectoría** entre los mensajes, por fecha, solo en conversaciones entre un directivo y otra persona: las
  publicaciones de **ese** directivo dirigidas a esa persona (`StaffPostAudience::includes()`). Aviso en naranja con "Leer
  más"; reunión en azul con "Confirmar" o "Unirse", con la misma lógica de `staff-post-cards`. Sacarla a un componente
  común y no copiarla.
- Se refresca cada 10 segundos solo con la pestaña visible; la lista, cada 30. Abrir o refrescar marca como leído.
- Caja: reutilizar `ComposesReplies` y `reply-box`. 15 mensajes por minuto, como hoy.
- Los links del texto se muestran como enlace, siempre con `rel="noopener noreferrer"`, escapando primero el contenido.
- Nadie edita ni borra lo que envió. Quien modera puede ocultar (`private_chats.moderate`, `chat.moderate`).
- **En celular** se ve la lista o la conversación, nunca las dos, con un botón para volver. La caja queda visible con el
  teclado abierto: altura en `dvh`.
- El foco pasa a la caja al abrir. Los mensajes nuevos se anuncian con `aria-live="polite"`.

**`PrivateChatPanel`** sigue dentro del proyecto y en `/academia`. Comparte tablas y Actions, así que se ve lo mismo en los
dos lugares.

## 7. Nuevo chat

- Ventana con píldoras por tipo de persona, buscador y un segundo filtro: grado para el personal, campo de pensamiento para
  estudiantes y acudientes. La de grupos lista ciclos y grados, con filtro por ciclo.
- Máximo 20 resultados. Cada búsqueda parte de `ContactDirectory::contacts()`: nunca de todos los usuarios.
- Si la conversación ya existía, el mensaje se agrega a ella.
- Estudiante: la ventana dice "¿A qué docente le quieres escribir?" y no tiene píldoras.
- `StartConversationAction` recibe a las dos personas y el mensaje. No crea conversaciones vacías.

## 8. Supervisión

La Ley 1620 exige que el colegio pueda vigilar el trato de adultos hacia estudiantes, y la Ley 1581 que esa lectura no sea
más amplia de lo necesario (`TODO.md` #32).

- `/chat/supervision`, solo con `private_chats.view.all`: conversaciones **donde participa un estudiante**, de persona a
  persona y de proyecto. Buscador por nombre.
- **Solo lectura.** Ese permiso no deja escribir. Ocultar exige `private_chats.moderate`.
- No marca como leído ni altera los no leídos de nadie.
- Las conversaciones entre un docente y un acudiente **no** aparecen (decisión P2).
- El estudiante y su docente ven siempre, sobre la caja: "Rectoría y coordinación pueden leer esta conversación."
- Cada conversación abierta aquí deja registro: quién, cuál y cuándo, en `chat_supervision_views`.

## 9. Avisos y correo

- Evento `DirectMessageSent`; listener en cola `NotifyDirectMessageRecipient`.
- **Campanita:** una sola por conversación mientras no se lea. Si ya hay una sin leer, se actualiza con el último mensaje y
  la cantidad. Se marca leída al abrir la conversación.
- **Correo: solo a acudientes y docentes**, y solo el primero de cada tanda sin leer: no llega otro hasta que abran la
  conversación (decisión P3). Dice quién escribió, **no** el texto: pueden ser datos de un menor en una bandeja compartida.
- El chat de grupo sigue sin avisar nunca (`ChatNeverNotifiesTest`): solo muestra el número en la lista.
- Los mensajes directos **no** cuentan para el progreso del estudiante.
- El aviso del chat de proyecto al docente apunta hoy a `/academia`: cambiarlo a `/chat/proyecto/{uuid}`.

## 10. Menú y escritorios

- Directivos y docentes: un solo ítem **Chat** en lugar de "Chat de grupo" y "Chats privados". Las pantallas de `/academia`
  siguen existiendo hasta E10.
- Estudiante: "Chat" apunta a `/chat`. Acudiente: **Mensajes**, después de "Calendario".
- La tarjeta "Chat" del escritorio del estudiante usa `ListInboxAction`. Acudiente y docente: tarjeta con los tres últimos.
- El perfil de un docente o estudiante (E5) gana el botón "Escribir" si `canTalk()`.

## 11. Tests

- La tabla de la sección 3, caso por caso, con `contacts()` y `canTalk()`.
- Estudiante ↔ estudiante y acudiente ↔ estudiante ajeno: 403 al abrir, al enviar y al crear, también con una petición
  armada a mano.
- Conversación ajena por uuid: 403, y su adjunto también.
- Cambio de grado: la conversación se lee, pero no se escribe.
- Dos inicios a la vez entre las mismas personas: una sola conversación.
- Supervisión: lee, no escribe, no marca leído, no ve docente ↔ acudiente y deja registro.
- Grupos: un estudiante de 4° no ve ni escribe en 5°, aunque compartan ciclo; un mensaje de grado no sale en el del ciclo; un
  estudiante sin grado ni grupo no ve ninguno; con un tipo apagado en `config`, no se lista ni admite mensajes.
- Un mensaje en el chat del grado suma al avance igual que uno en el del ciclo.
- No leídos en las tres fuentes; lo anterior a la migración no cuenta.
- Campanita y correo: uno por tanda, y el correo no contiene el texto.
- Contenido con `<script>` y link `javascript:`: se muestra como texto.
- Un anuncio desde el chat crea un `staff_post` y se ve en la conversación de quien lo recibe y de nadie más.

**Suite más rápida (paso 0).** Hoy tarda más de 10 minutos porque todo comparte `liceo_innovarte_testing`. Crear tres bases
vacías más (`liceo_innovarte_testing_2` a `_4`) y un script `scripts/test-todo.sh` que reparta las carpetas de `tests/` en
cuatro procesos, cada uno con su `DB_DATABASE`, y termine con error si alguno falla. Comprobar que la suma de tests sea
igual a la de la suite completa y que `phpunit.xml` no pise la variable. Nunca dos procesos sobre la misma base.

## 12. Orden

0. Suite repartida en cuatro bases.
1. Migraciones, modelos, `ContactDirectory`, Policies y sus tests.
2. Actions de enviar, iniciar y marcar leído; `ListInboxAction`.
3. Pantalla `/chat` con las tres fuentes, en computador y celular.
4. Nuevo chat, para los cuatro roles.
5. Anuncios y reuniones en la conversación.
6. Avisos y correo.
7. Supervisión.
8. Menú, escritorios, perfiles y redirecciones.
9. Revisión en navegador de 320 a 1920 px con los cuatro roles, suite completa y PR, sin fusionar.

Un commit por paso. Si hay que parar, el corte limpio es después del 4: ya se puede conversar.

**Antes de producción:** asignar los grados a cada docente (E5). Sin eso, docentes, estudiantes y familias no se encuentran
en el chat.

## 13. Decisiones confirmadas (Diego, 2027-01-01)

| # | Tema | Decisión |
|---|---|---|
| P1 | Chat de grupo | **Los dos por el momento:** uno por ciclo y otro por grado |
| P2 | Conversaciones entre docentes y acudientes | Rectoría no las lee. Solo aquellas donde participa un estudiante |
| P3 | Correo por mensajes nuevos | A acudientes y docentes, uno por tanda sin leer y sin el texto. A estudiantes, solo campanita |
| P4 | Estudiantes que escriben a sus docentes | Todos los grados, siempre con supervisión |
| P5 | Aviso al estudiante de que rectoría puede leer | Sí |
