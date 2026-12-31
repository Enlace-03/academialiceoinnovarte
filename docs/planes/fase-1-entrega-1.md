# Entrega 1: base común, escritorios, campanita y perfil

Detalle de E1 del plan maestro (`fase-1-roles.md`). **Leer primero sus secciones 2, 3 y 4.**

- **Rama:** `feat/fase-1-base` desde `main`
- **Figma:** `fileKey = jaM56T0PktVaiRKUWDVpND`
- **Una sola migración**, de datos: los nombres de los ciclos (sección 2). Lo demás sale de datos que ya existen.

## 1. Alcance

| Bloque | Qué incluye | Cuándo |
|---|---|---|
| **A** | Nombres de los ciclos; base común; escritorios de estudiante y acudiente; campanita; perfil (foto y contraseña); cerrar sesión | Primero |
| **B** | Escritorios de docente y directivo | Después de A, en el mismo PR (D1 aprobada) |

| Pantalla | Estudiante | Acudiente | Docente | Directivo |
|---|---|---|---|---|
| Escritorio | `37:868` | `93:186` | `39:2075` | `165:46` |
| Campanita | `214:45` | `214:2201` | `199:45` | `179:67` |
| Menú de perfil | `214:435` | `214:2516` | `199:2094` | `179:493` |
| Mi perfil | `214:1564` | `214:3518` | `199:2597` | `181:45` |
| Cambiar foto | `214:1732` | `214:3673` | `199:2786` | `184:887` |
| Cambiar contraseña | `214:1900` | `214:3828` | `199:3020` | `181:358` |
| Cerrar sesión | `214:2063` | `214:3978` | `199:3249` | `181:553` |

**No entra:** el buscador del encabezado (Figma no dibuja resultados; va en E10, y hasta entonces no
se muestra) ni la página completa de notificaciones (E10).

## 2. Nombres de los ciclos (D3)

| Orden | Grados | Hoy | Correcto |
|---|---|---|---|
| 1 | 0, 1, 2 | Exploratorio | Proyectivo |
| 2 | 3, 4, 5 | Conceptual | Contextual |
| 3 | 6, 7 | Contextual | Conceptual |
| 4 | 8, 9 | Proyectivo | Exploratorio |

Solo cambian los nombres. El orden, los grados y las reglas por orden (estrellas, foto, avisos) no se tocan.

- **Migración de datos** (nada se borra): recorrer los ciclos por `order` y cambiar `name` y `description`
  **solo si el nombre es todavía el de "Hoy"**, por si alguien ya lo editó en `/admin`. La descripción viaja
  con su nombre.
- **Los grupos se llaman igual que su ciclo.** Renombrar en la misma migración los que coincidan con el nombre
  viejo **de su propio ciclo**. Si se omite, `InstitutionSeeder` no los encuentra y crea cuatro duplicados.
- `down()` hace el cambio inverso con la misma condición. Escribirlo, pero no correr `migrate:rollback`.
- Actualizar `InstitutionSeeder`, `InstitutionSeederTest` y los comentarios que nombran ciclos (`User.php`,
  `progress-stars.blade.php`, la migración `000025` y tests; buscar los cuatro nombres).
- **Test:** desde los nombres viejos queda lo correcto en ciclos y grupos; un nombre editado a mano se
  respeta; volver a correr el seeder deja 4 grupos.

## 3. Archivos

| Archivo | Cambio |
|---|---|
| `config/portal.php` | Nuevo: menú por rol (sección, texto, ícono, ruta, permiso) y mensaje de cada escritorio |
| `app/Modules/Shared/Support/PortalNavigation.php` | Nuevo: resuelve el rol del menú y filtra ítems por ruta existente y permiso |
| `resources/views/layouts/app-shell.blade.php` | Nuevo: encabezado, menú lateral, contenido y pie |
| `resources/views/layouts/portal.blade.php` | Pasa a usar la base nueva. **Conservar** el script que restaura `#fragmento` y el parámetro `maxWidth` |
| `resources/views/components/portal/` | Nuevos: `card`, `card-link`, `button`, `chip`, `badge-status`, `modal`, `progress-bar`, `empty-state`, `breadcrumb`, `mini-calendar`, `message-banner`, `avatar` |
| `resources/views/components/innovartec-video.blade.php` | Se reutiliza en los escritorios |
| `app/Livewire/Shared/PortalHome.php` y su vista | Escritorio según el rol |
| `app/Livewire/Student/StudentDashboard.php`, `app/Livewire/Parent/ParentDashboard.php` | Nuevos |
| `app/Livewire/Staff/TeacherDashboard.php`, `DirectorDashboard.php` | Nuevos (bloque B) |
| `app/Livewire/Shared/NotificationBell.php` y su vista | Rediseño y lectura de los dos formatos |
| `app/Livewire/Shared/MyProfile.php` | Nuevo, ruta `/perfil` (`profile.show`) |
| `app/Modules/Identity/Actions/ChangeOwnPasswordAction.php`, `UpdateOwnPhotoAction.php` | Nuevos |
| `config/innovartec.php` | `desktop_videos` por rol: `src` y `poster`, ambos opcionales |
| `public/images/innovartec/portal/` | Íconos y portadas descargados de Figma |

## 4. Medidas de la base (lienzo de 1440)

**Encabezado:** alto 152, blanco, sombra hacia abajo. Logo (mascota 72×88 y palabra 272×45) a 37 px
del borde. A la derecha: campana de 40 y avatar circular de 77. Contador: círculo rojo de 24.

**Menú lateral:** ancho 314, fondo `innov-bg`, borde 1 px `innov-purple`, radio 10 abajo. Contenido a
15 px, ancho 280.
- "Escritorio": 279×41 centrado, ícono de 22. Activo: fondo `innov-lilac` y texto `innov-purple`.
- Título de sección: Nunito Bold 20, `innov-ink`, flecha de 16 a la derecha. Es un botón que pliega
  (`aria-expanded`), abierto por defecto.
- Ítem: Bold 20, `#747272`; punto de 9 px y ícono de 22, separados 8 px; 4 px entre ítems; línea
  vertical de 1 px `innov-purple` que une los puntos. Activo: fondo `innov-lilac`, texto
  `innov-purple` y `aria-current="page"`.
- 20 px entre secciones.

**Contenido:** empieza a 369 px, ancho 1010, 20 px entre bloques. Fondo `innov-cream`.
Título de página: ExtraBold 20, a 32 px del encabezado.

**Tarjeta:** blanca, borde 1 px `innov-ink`, radio 10, relleno 20, título ExtraBold 20.
**Botón principal:** fondo `innov-title` (`#9a57c6`), blanco, ExtraBold, radio 40; pequeño 12 px con
relleno 6×14. **Secundario:** borde y texto morados. **Chip de estado:** radio 20, relleno 3×12, 14 px.
**Ventana:** 560 de ancho, radio 20, relleno 26×28, 18 px entre bloques, sombra `0 8px 24px rgba(0,0,0,.25)`,
fondo oscuro `#2c2c2c8c`; título ExtraBold 24 con ícono de 28. **Campo:** etiqueta ExtraBold 16, borde 1 px
`#747272`, radio 10, relleno 9×14. En móvil, a 16 px de los lados.
**Pie:** redes de 28 px a la derecha, con los enlaces de `config/innovartec.php` (sin TikTok).

Agregar los colores que falten como tokens `--color-innov-*` en `resources/css/app.css`:
`#747272` (`muted`), `#d9d9d9` (`line`), `#fff0c2` (`yellow-chip`).

**Otros tamaños** (Figma no los trae):

| Ancho | Menú | Contenido |
|---|---|---|
| 1280 o más | Fijo, 314 px | Como Figma, hasta 1010 px |
| 1024 a 1279 | Fijo, 248 px, texto de 16 | Fluido |
| Menos de 1024 | Oculto; botón ☰ que lo abre encima, con foco atrapado y cierre con Escape | Una columna; encabezado de 72 px |

## 5. Escritorios

Orden de arriba abajo. Las tarjetas de módulos que aún no existen **no se muestran**: aparecen con su
entrega. La cuadrícula se reacomoda sola; no dejar huecos ni "Próximamente".

El mensaje de cada rol va completo en `config/portal.php`. El texto exacto, con sus negritas, sale de
`get_design_context` del bloque "Mensaje para…". Es un `h2` con "Mensaje para" en cursiva y el nombre en
Fredoka One 40. Fondos: estudiantes `green-soft`, docentes `yellow-soft`, familias `teal-soft`.
Directivos: tomarlo de `165:46`.

**Estudiante**
1. Video de misión (`config('innovartec.mission_video')`), 1010×568, radio 49.
2. Mensaje para estudiantes.
3. Saludo "¡Hola!" con las mascotas (231×121).
4. Próxima entrega: la primera de `ResolvePendingEvidencesForStudentAction`. Botón "Ver calendario".
   Sin pendientes: "No tienes entregas pendientes".
5. Calendario del mes con sus entregas · Mis proyectos (2, con avance y vencimiento).
6. Avance por campo de pensamiento: `AggregateThinkingFieldProgressAction`.
7. Foros: 2 hilos con actividad reciente en sus proyectos. Chat: su grupo y sus chats de proyecto.

Mover a este escritorio lo que hoy calcula `MyProjects` para "Próxima entrega" y avance por campo;
`MyProjects` conserva el listado. En ciclos 1 y 2, estrellas y no porcentajes.

**Acudiente**
1. Video de familias si existe (D8). 2. Mensaje para familias.
3. Selector de hijo si tiene más de uno: guarda el UUID en la URL (`?hijo=`) y valida con
   `isGuardianOf()`; si no es suyo, 404.
4. Calendario con las entregas del hijo · Perfil del estudiante (foto, ciclo y grado). "Docente
   asignado" se omite hasta E5.
5. Proyectos (2): docente y próxima fecha de entrega.
6. Conservar el avance por campo que hoy muestra `PortalHome`, aunque Figma no lo dibuje: quitarlo
   sería perder una función.

**Docente (bloque B)**
1. Portada de docentes (sin controles si no hay video) y mensaje.
2. Sistema de evaluación: Rúbricas creadas, Crear rúbrica ("Evaluar estudiantes" espera a su pantalla: la de Estudiantes en /academia solo modera fotos). Grupos: ciclos con sus
   grados. Foros: hilos de sus proyectos. Chat: conversaciones de sus proyectos.
3. Mientras no exista la pantalla nueva, cada enlace va a su equivalente en `/academia`. Solo mostrarlo
   si la Policy lo permite (Grupos de `/academia` sí lo abre cualquier personal; el de `/admin` no).

**Directivo (bloque B)**
1. Mensaje. 2. Docentes: 3 cuentas activas con rol `teacher`. Grupos. Foros. Chat en solo lectura.
3. Mismo criterio de enlaces.

Ambos llevan "Gestión avanzada" → `/academia` en el menú de perfil. Con el bloque B,
`PortalHome::mount()` deja de redirigir a `rector`, `coordinator` y `teacher`; `secretary` y
`super_admin` siguen yendo a `/academia`. Entrar directo a `/academia` sigue funcionando para todos.

## 6. Campanita y perfil

**Campanita:** ventana con "Marcar como leídas", filtros y lista. Figma trae los filtros Todas, Foros,
Chat, Agenda y Fechas: mostrar solo los que tengan tipos de notificación hoy. Conservar los textos y
destinos actuales de `NotificationBell` y leer también las de `data->format = 'filament'`.
**Copiar los textos de cada tipo existente, no los de Figma**: la campanita del estudiante trae frases
pensadas para el docente ("El acudiente de… leyó tu nota").

**Mi perfil:** nombre y rol en solo lectura (los cambia administración) y, según el rol, grado y ciclo o
parentesco. **No mostrar el correo.** Figma dibuja el nombre editable: no se implementa, porque es un
dato de matrícula.

**Contraseña:** actual, nueva y confirmación, con botón de ver. Ayuda: "Usa al menos 8 caracteres, con
letras y números." Límite de 5 intentos por minuto. Al cambiarla se cierran las demás sesiones
(`Auth::logoutOtherDevices`); comprobar que funciona en el portal, porque `AuthenticateSession` hoy solo
está en los paneles de Filament.

**Foto:** JPG, PNG o WEBP, con acercar y mover antes de guardar.
- Reutilizar `CompressUploadedImageAction`.
- Hoy solo el acudiente sube la foto de estudiantes de ciclos 1 y 2, con bloqueo por moderación. Eso no
  cambia. Estudiantes de ciclos 3 y 4 pueden subir la suya **respetando `photo_upload_blocked`**.
- La foto de adultos necesita su propia ruta con Policy; la de estudiantes (`students.photo.show`) no sirve.

**Sesión entregada** (`session('active_grant_id')`): el menú dice "Terminar clase"; foto y contraseña se
ocultan **y se rechazan en el servidor** con 403.

**Cerrar sesión:** ventana de confirmación que envía el `POST /logout` actual.

## 7. Tests

- Cada rol ve su escritorio y su menú, y no ve los ítems de otro.
- Un ítem cuya ruta no existe no aparece.
- El estudiante solo ve proyectos publicados de su ciclo; en ciclos 1 y 2 no hay "%".
- El acudiente no puede pasar en la URL el UUID de un estudiante ajeno (404).
- Contraseña: actual incorrecta, nueva débil y cambio correcto. Foto: tipo inválido y subida bloqueada.
- Con sesión entregada, cambiar foto o contraseña devuelve 403.
- La campanita muestra los dos formatos y solo los del usuario.
- El perfil no contiene el correo.
- El script de `#fragmento` sigue en el layout.
- Bloque B: docente y rector se quedan en `/`; secretaría va a `/academia`.

Los tests actuales de `PortalHome` y `MyProjects` cambian solo donde cambia el comportamiento descrito
aquí. Si falla otro, es una regresión.

## 8. Orden de trabajo

1. Commit de los planes y de la documentación ya modificada (`CLAUDE.md` y skills).
2. Nombres de los ciclos, con sus tests.
3. Assets, tokens, base común y componentes. Revisar que las pantallas actuales sigan bien dentro de ella.
4. Escritorio de estudiante. 5. Escritorio de acudiente.
6. Campanita. 7. Perfil, foto, contraseña y cerrar sesión.
8. Escritorios de docente y directivo (bloque B).
9. Tests que falten, revisión visual y suite completa.

Las pantallas internas (`ProjectShow`, `EvidenceShow`, foros, `/hijos/...`) quedan **dentro** de la base
nueva con su contenido actual; se rediseñan en E2 y E7. Deben verse correctas, no idénticas a Figma.

Aplican además los criterios comunes de la sección 6 del plan maestro. Al entregar, decir qué se comprobó
en el navegador y qué no.
