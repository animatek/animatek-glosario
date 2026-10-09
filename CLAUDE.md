# CLAUDE.md

El plugin del glosario de animatek.net: pone los datos y las fichas. El diseño lo pone el
tema, que es **otro repo** (`../../themes/animatek-tailpress`). Si un cambio del tema llama
a una función nueva de aquí, este plugin se publica primero.

El mapa de todos los proyectos y sus reglas de entrada está en `/mnt/SPEED/CODE/CLAUDE.md`.
Este archivo existe para que las reglas lleguen también cuando la sesión se abre **dentro** de
este repo y no desde `CODE`.

## El changelog común de CODE

Este repo no lleva changelog propio, así que **el registro de lo que cambia aquí es
`/mnt/SPEED/CODE/CHANGELOG.md`**: el común de los siete proyectos, y lo que enseña la página
`Cambios` del panel. Sin esa línea el cambio no queda escrito en ningún sitio.

Ahí va qué cambió, la verificación real, el agente y el commit (o la ruta tocada).

- **Se escribe con `cambios apuntar`**, no editando el archivo: `cambios apuntar "<proyecto>" "<qué cambió, verificación, commit>" -a <agente>` lo pone bajo el día y el proyecto sin reescribir nada ni romper el enlace (`cambios proyectos` da los nombres; si el enlace ya está roto, `cambios reparar`). Nunca `sed -i`, `>` ni una herramienta que guarde el archivo entero: así se rompió el enlace tres veces.
- Es un **enlace simbólico** a la nota de Obsidian `00 - Sistema/CHANGELOG - CODE.md`. Se edita
  el destino: nunca se sustituye por un archivo suelto ni se crea una segunda copia. Si no está
  disponible, se dice y se para; no se inventa otro sitio.
- Bajo la fecha local (Europe/Madrid), lo más reciente arriba y una sección por proyecto.
  Releer el bloque del día antes de escribir y tocar solo lo propio: ahí escriben varios agentes.
- Un cambio sin commitear se marca explícitamente como **cambio local, sin commit**.
- El panel lo recoge en la ingesta de cada mañana. Para verlo ya:
  `/mnt/SPEED/CODE/Animatek.net/panel/ingesta/actualizar.sh`.
- **No lo leas entero para escribir en él.** Crece unos 13 KB al día y está partido por meses:
  el mes en curso en la nota y los cerrados en `CHANGELOG - CODE/AAAA-MM.md`, al lado. Para
  consultarlo hay `cambios` — `cambios buscar "morph"`, `cambios de NME`, `cambios ver
  2026-09-10` —, que pregunta a la base y devuelve la entrada, no el archivo.
