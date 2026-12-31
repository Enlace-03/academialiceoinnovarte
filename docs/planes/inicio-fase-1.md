# Plan: inicio público, fase 1 oficial (Figma "Plataforma Innovartec")

Escrito el 2026-12-31 para que lo implemente otra sesión (Sonnet). Se puede seguir
sin leer la conversación que lo originó.

- **Archivo Figma:** `fileKey = jaM56T0PktVaiRKUWDVpND`
- **Punto de partida:** `main` con el PR #1 ya fusionado (bienvenida y login anteriores).
- **Rama sugerida:** `feat/inicio-fase-1`

## 1. Alcance

| Frame | Nombre en Figma | Qué es | ¿Entra? |
|---|---|---|---|
| `8:3` | Inicio | Página pública "Modelo pedagógico" (1440×1890) | Sí, bloque A |
| `34:729` | Misión y visión | Segunda página pública (1440×1594) | Sí, bloque A |
| `31:563` | Inicio de sesión | Login rediseñado (1440×1024) | Sí, bloque B |
| `216:2256` | Prototipo - Elegir rol | Dice "Pantalla solo para recorrer el prototipo" | **No implementar** |
| `114:87` | Video estudiantes | Se abre desde el escritorio del estudiante | No, es otra fase |
| `165:46`, `39:2075`, `37:868`, `93:186` | Escritorios por rol | Paneles con sesión iniciada | No, son otras fases |

Los textos sueltos "Mensaje para… EQUIPO DIRECTIVO / DOCENTES / FAMILIAS" del lienzo
no están en ningún frame ni enlazados: no se implementan.

### Navegación

| Elemento | En el prototipo | En la app |
|---|---|---|
| Modelo pedagógico | `8:3` | `route('welcome')` |
| Misión y visión | `34:729` | `route('welcome.mission')` (nueva) |
| Iniciar sesión | `31:563` | `route('login')` |
| Equipo directivo, Docentes, Estudiantes, Familias | Escritorio de cada rol | **Los cuatro a `route('login')`** |

Los cuatro botones van al login porque nadie puede ver un escritorio sin sesión.
`/login` ya lleva a cada rol a su sitio (`PortalHome::mount()`: personal a
`/academia`, estudiante a sus proyectos, acudiente a su inicio). No crear lógica
nueva de roles ni pasar el rol por la URL.

## 2. Decisiones de Diego (2026-12-31)

| # | Tema | Decisión |
|---|---|---|
| 1 | Video de misión | Archivo entregado: `videos/video mision.mp4` (raíz del repo, sin commitear). Ver "Reproductor" |
| 2 | Animación del logo | **Se mantiene la actual** (cascada SVG y relevo al PNG), no la entrada lateral de Figma |
| 3 | TikTok | Aún no hay cuenta: no se muestra. Dejar `'url' => null` en `config/innovartec.php` |
| 4 | Login (bloque B) | Incluido en esta entrega |
| 5 | Texto del campo de usuario | "Escribe tu correo". Hoy solo se entra con el correo; el acceso con usuario es `TODO.md` #36, fuera de esta entrega |

## 3. Reglas

- Leer antes las skills `livewire-components`, `testing-standards`, `git-workflow` y
  `figma:figma-design-to-code`.
- Pedir `get_design_context` de cada frame al empezar: trae el código de referencia y
  los enlaces de los assets, que **caducan a los 7 días**. No dejar URLs de Figma en el código.
- El código de Figma usa posiciones absolutas. **No copiarlas**: usar flujo normal
  (flex/grid) con las medidas de la sección 5.
- Son vistas Blade sin lógica de negocio. Sin dependencias nuevas de npm ni Composer.
- No ejecutar comandos destructivos de base de datos (ver `CLAUDE.md`). No hay migraciones.
- No tocar la rama `deploy`.

## 4. Archivos

| Archivo | Cambio |
|---|---|
| `routes/web.php` | Agregar `Route::view('/bienvenida/mision-y-vision', 'welcome-mission')->middleware('guest')->name('welcome.mission')` junto a `welcome` |
| `resources/views/welcome.blade.php` | Reescribir: página Modelo pedagógico |
| `resources/views/welcome-mission.blade.php` | Nuevo: página Misión y visión |
| `resources/views/components/innovartec-public-header.blade.php` | Nuevo: redes, navegación y botón. Prop `active`: `model` o `mission` |
| `resources/views/components/innovartec-role-button.blade.php` | Nuevo: props `icon`, `chevron`, y clases de fondo y texto |
| `resources/views/components/innovartec-video.blade.php` | Nuevo: reproductor con Alpine. Props `src` (nullable) y `poster` |
| `resources/css/app.css` | Colores nuevos. La animación `.logo-anim` se conserva sin cambios |
| `vite.config.js` | Cambiar la fuente `Fredoka` por `Fredoka One` (400) |
| `config/innovartec.php` | Agregar `'mission_video' => 'videos/mision.mp4'` (ruta relativa a `public/`; `null` = solo portada) |
| `public/images/innovartec/` | Assets nuevos (sección 6) |
| `public/videos/mision.mp4` | Nuevo: copia limpia del video entregado |
| `resources/views/livewire/shared/login.blade.php` | Rediseño (bloque B, sección 7) |
| `tests/Feature/Shared/PublicWelcomeTest.php` | Nuevo (sección 8) |

`/` ya redirige a los invitados a `welcome` (`bootstrap/app.php`): no cambiarlo.

### Colores nuevos en `@theme`

| Token | Valor | Uso |
|---|---|---|
| `--color-innov-green-strong` | `#659a14` | Botón "Iniciar sesión" |
| `--color-innov-orange-strong` | `#dd7a00` | Etiquetas MISIÓN y VISIÓN |
| `--color-innov-panel` | `#f9f3ff` | Panel de los botones de rol |
| `--color-innov-blue-ink` | `#0369b8` | Texto Equipo directivo |
| `--color-innov-yellow-ink` | `#8f6200` | Texto Docentes |
| `--color-innov-green-ink` | `#4d7a08` | Texto Estudiantes |
| `--color-innov-teal-soft` | `#d3f4f2` | Fondo Familias |
| `--color-innov-teal-ink` | `#0f766e` | Texto Familias |

Ya existen y se reutilizan: `innov-bg` (#f7f0ff), `innov-ink` (#2c2c2c), `innov-purple`
(#8a1fdc), `innov-purple-border` (#b988db), `innov-orange-soft` (#ffecc9),
`innov-blue-soft` (#d9f4ff), `innov-yellow-soft` (#fff2ca), `innov-green-soft` (#dcf1a6).

`--font-display` debe apuntar a la variable que genere el plugin para "Fredoka One"
(comprobar el nombre en `public/build/assets/fonts-*.css`). El título del login actual
usa `font-display`, así que también cambia; coincide con el diseño nuevo.

## 5. Medidas (lienzo de 1440, contenido de 1280)

Contenedor: `mx-auto w-full max-w-[1280px]`, con margen lateral en pantallas menores.
Las páginas **tienen scroll**: quitar `xl:h-dvh` y `overflow-hidden` de la versión actual.

### Encabezado (ambas páginas)
- Empieza a 52 px del borde superior. Íconos de redes de 38 px con 6 px de separación.
- Navegación a 56 px de las redes; 44 px entre enlaces; Nunito 20 px.
- Enlace activo: ExtraBold, `innov-purple`, línea inferior de 4 px al ancho del texto y
  `aria-current="page"`. Inactivo: Medium, `innov-ink`.
- Botón: 220×56, radio 20, `innov-green-strong`, texto blanco ExtraBold de 22 px, a la derecha.

### Página Modelo pedagógico (`8:3`)
1. Logo de 500×481, centrado, empieza en y=132, con el mismo bloque de la bienvenida actual
   (`<x-innovartec-logo>`, `logo-completo.png` con `.logo-final` y `.logo-flash`) dentro de un
   contenedor `relative` de ese tamaño.
2. A 16 px, frase en Nunito ExtraBold Italic 36/44, `innov-purple`:
   “El arte de soñar y crear para transformar”. Es el `h1`.
3. A 20 px, dos párrafos de 24/36 centrados, ancho máximo 900, 20 px entre ellos:
   - El arte en la escuela **abre caminos para aprender, imaginar y transformar.** Integra
     pensamiento, emoción y acción, convirtiendo el conocimiento en experiencias de creación
     y descubrimiento.
   - Una educación que reconoce **el arte forma estudiantes creativos, críticos y capaces de
     transformar su entorno,** conectando ciencia, cultura, lenguaje y vida.
4. A 56 px, ilustración de 1280×721, radio 40, `object-cover`.
5. A 48 px, tres tarjetas de 400×92 con 40 px entre ellas: blancas, radio 10, sombra
   `4px 4px 2px rgba(0,0,0,.25)`, ícono de 35 px, texto Bold 20/26 `innov-purple`:
   "Entorno seguro / y confiable", "Contenido educativo / de calidad", "Herramientas / que inspiran".
6. 80 px libres al final.

**Animación del logo:** se conserva la actual (decisión 2). Ignorar la entrada desde la izquierda
que devuelve `get_motion_context`. Comprobar que el SVG y el PNG siguen alineados en el tamaño
nuevo y que con movimiento reducido solo se ve el PNG. No moverla a la página Misión y visión.

### Página Misión y visión (`34:729`)
1. Video de 1280×709, empieza en y=148, radio 49.
   - Botón central de 112 px. Barra inferior: a 40 px de los lados, fondo `#2c2c2ccc`, radio 40,
     relleno 12×24, separación 18; contiene reproducir, progreso (8 px de alto, avance
     `innov-tagline`), tiempo en Bold 16, volumen y pantalla completa (íconos de 24 px).
2. A 48 px, dos columnas de 620 con 40 px entre ellas. Tarjeta `innov-orange-soft`, alto mínimo
   396, radio 20, sombra `0 4px 4px rgba(0,0,0,.25)`, texto a 48 px del borde superior y 44 px
   de los lados, 24/36, centrado.
   - Etiqueta de 140×46, `innov-orange-strong`, radio 20, Fredoka One 30 px blanca, centrada
     sobre el borde superior (sobresale 23 px). Cada etiqueta es un `h2`.
   - **MISIÓN:** En el Liceo Innovarte, **cada niño descubre que aprender puede ser una gran
     aventura.** / A través del arte, las ideas y el trabajo en equipo, **fortalecemos sus
     emociones, creatividad y autonomía,** para que aprendan a pensar, expresarse, convivir y
     **transformar su entorno.**
   - **VISIÓN:** En el Liceo Innovarte **soñamos con una escuela que inspire a aprender con
     curiosidad, creatividad y propósito.** / Queremos formar una comunidad donde todos compartan
     conocimientos y, al crecer, nuestros estudiantes lleven consigo **el valor de pensar diferente
     y aportar a un mundo más consciente y lleno de esperanza.**
3. A 48 px, panel de 1280×142, fondo `innov-panel`, borde 1 px `innov-purple-border`, radio 20,
   relleno 28. Cuatro botones iguales de 86 px de alto, 24 px entre ellos, radio 20, misma sombra
   que las tarjetas, texto Bold 22/24, ícono a la izquierda y flecha a la derecha.
4. 80 px libres al final. La página necesita un `h1`: "Misión y visión" con `sr-only`.

### Reproductor
- `<video preload="none" playsinline>` con `poster`, sin reproducción automática.
- Alpine ya viene con `@livewireScripts` del layout `guest`: no instalarlo aparte.
- Botones reales con `aria-label`; el progreso es un `<input type="range">` manejable con teclado.
- Al reproducir, ocultar el botón central. Si `src` es `null`, mostrar solo la portada.
- Video entregado: 41 s, 1040×576, H.264 + AAC, 6,5 MB, ya preparado para reproducción progresiva.
  Su proporción coincide con la del hueco (1280×709): no recortar ni recodificar.
- Copiarlo sin los metadatos que añade WhatsApp y sin tocar el original:
  `ffmpeg -i "videos/video mision.mp4" -map 0:v:0 -map 0:a:0 -c copy -map_metadata -1 -movflags +faststart public/videos/mision.mp4`
- Commitear solo `public/videos/mision.mp4`, **no** la carpeta `videos/` de la raíz.
- Es un archivo estático del colegio. `TODO.md` #26 (solo YouTube) habla de lo que suben usuarios
  a galería y foro.

### Adaptación a otros tamaños
Figma solo trae escritorio. Criterio propuesto:

| Ancho | Encabezado | Contenido |
|---|---|---|
| 1024 o más | Una fila | Medidas de arriba, encogiendo con el contenedor |
| 640 a 1023 | Redes y botón arriba, navegación debajo | Tarjetas en 3 columnas; misión y visión en 1; roles en 2×2 |
| Menos de 640 | Igual, botón compacto | Todo en 1 columna; frase 26 px, párrafos 18/28; radios de 20 px; barra de video a 12 px de los lados |

## 6. Assets

| Asset | Origen | Destino |
|---|---|---|
| Ilustración "Arte y sueños" | `117:2021` | `ilustracion-arte.webp` (ancho máximo 2560, menos de 500 KB) |
| Portada del video | `34:731` con `download_assets` | `video-mision-portada.webp` |
| Íconos de rol | `31:196`, `31:201`, `31:208`, `31:213` | `icon-rol-directivos.svg`, `-docentes`, `-estudiantes`, `-familias` |
| Flechas de rol (4 colores) | los mismos nodos | `icon-chevron-directivos.svg`, etc. |
| Controles de video | `176:46` | `video-play-grande.svg`, `video-play.svg`, `video-volumen.svg`, `video-pantalla-completa.svg` |

- El triángulo del botón central es un SVG aparte (`176:48`). Figma no trae ícono de pausa ni de
  silencio: hacerlos con el mismo trazo.
- Ya están en el repo: logo, redes, `icon-seguro`, `icon-educacion`, `icon-estrella`.
  Compararlos con los de Figma antes de reutilizarlos.
- Para convertir a WebP sirve `imagewebp()` de GD, que ya trae PHP.
- No borrar los íconos que queden sin uso (`icon-modelo`, `icon-proposito` y sus flechas):
  listarlos al entregar para que Diego decida.

## 7. Bloque B: login (`31:563`)

Solo cambia la vista `livewire/shared/login.blade.php`; **`Login.php` no se toca**.

- Título: "¡Qué alegría verte!" (hoy dice "Que"), Fredoka One 40/48, `innov-purple`.
- Eslogan: "Una plataforma para aprender, crear y descubrir", ExtraBold 32/44, `innov-purple`.
- Texto: "Todo lo que nuestra comunidad educativa necesita, en un solo lugar."
- Recuadro: "Cada idea, cada aprendizaje y cada encuentro nos ayuda a crear algo increíble."
- Se quitan los cuatro íconos Crea/Aprende/Explora/Expresa y las tres tarjetas inferiores.
- Mascotas visibles desde 1440 px (hoy, solo desde 1900), de 453×397.
- Tarjeta de 480×685; campos de 400×60, radio 10, borde `#9a57c6`; etiquetas en Bold 18.
- Botón de 400×56, radio 20, `innov-green-strong`.
- El logo de la izquierda enlaza a `route('welcome')`.
- Contraseña: "Escribe tu contraseña". Campo de usuario: etiqueta "Usuario"
  como en Figma, ayuda "Escribe tu correo" (decisión 5) y `type="email"` como hoy.
- Hay un cuadro verde de 24 px (`34:680`) oculto tras la tarjeta: es un resto, ignorarlo.
- Conservar el mensaje de "Olvidé mi contraseña", los errores y el botón de ver contraseña.

## 8. Tests (`PublicWelcomeTest`)

- Un invitado ve ambas páginas (200) con su `h1` y textos principales.
- Cada página marca solo su enlace con `aria-current="page"`.
- Los cuatro botones de rol apuntan a `route('login')`.
- Un usuario con sesión es redirigido desde ambas páginas.
- Una red sin URL no se muestra.
- Con `mission_video` hay `<video>` con su portada; con `null` (fijado con `config()`), solo la portada.
- El login muestra "¡Qué alegría verte!" y enlaza a `route('welcome')`.

`PortalLoginTest` debe seguir pasando sin cambios. Correr primero los dos archivos y, al final,
una vez la suite completa. No lanzar dos suites a la vez: comparten `liceo_innovarte_testing`.

## 9. Orden de trabajo

1. Rama, commit de este plan junto con `TODO.md` #36, assets, fuente, colores y config. `npm run build` sin errores.
2. Encabezado y página Modelo pedagógico.
3. Ruta y página Misión y visión, con botones de rol.
4. Reproductor.
5. Tests, revisión visual y suite completa.
6. Bloque B (login), en un commit aparte, y repetir la suite completa.

Un commit por paso (Conventional Commits en español). Abrir PR contra `main`; no fusionar.

## 10. Criterios de aceptación

- [ ] A 1440 px, las tres pantallas coinciden con las capturas de Figma (salvo TikTok y la animación del logo).
- [ ] Sin scroll horizontal a 390, 768, 1100, 1440 y 1920 px.
- [ ] Todo se puede usar con teclado y el foco se ve.
- [ ] Con movimiento reducido, el logo aparece quieto.
- [ ] Sin errores en consola ni archivos 404.
- [ ] El video se reproduce, avanza, silencia y pasa a pantalla completa.
- [ ] Entrar con cada rol sigue llevando a su pantalla.
- [ ] Ninguna URL de Figma en el código.
- [ ] La suite completa pasa.

Para revisar varios anchos a la vez: en una pestaña del propio sitio, crear `<iframe>` de cada
ancho. Desde un archivo local no funciona porque el sitio envía `X-Frame-Options: SAMEORIGIN`.
