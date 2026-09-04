# Animatek Glosario

El glosario deja de vivir en un array PHP dentro del tema y pasa a la base de datos: cada
término es una entrada editable desde el admin, con su propia URL, y alimentable desde el
pipeline por la REST API.

## Qué resuelve

Antes, añadir un término era editar `inc/glosario-data.php` y volver a desplegar el tema.
Y las definiciones solo existían en atributos `data-definition` que se abrían por
JavaScript: unos 24.000 caracteres que Google no indexaba, con una sola URL para los 86
términos.

## Cómo convive con el tema

**El diseño del índice es del tema y ahí se queda.** `page-glosario.php` tiene el hero, los
iconos por término, las pastillas de categoría, la barra alfabética y el modal. Lo único
que cambia es de dónde salen los términos:

```php
$terms = function_exists('agl_terminos') ? agl_terminos() : $glosario['terms'];
```

Con el plugin activo salen de la base de datos y cada uno trae su `url`. Sin él, se usa el
array de siempre y la página funciona igual que antes. Comprobado: 137 términos con el
plugin, 86 sin él.

`agl_terminos()` devuelve la forma exacta que espera la plantilla (`term`, `slug`,
`category`, `definition`) más `url`. Las categorías se guardan con el mismo slug que usa el
tema (`vcvrack`, `bitwig`, `sintesis`, `mezcla`, `audio`) para no perder colores ni iconos.

El plugin solo pinta las **fichas individuales** (`/glosario/adsr/`) y los archivos por
categoría. **El SEO sale de las fichas, no del índice**, así que las tarjetas siguen
compactas: meter las definiciones dentro rompería el grid.

## Cómo se usa

- **Admin → Glosario**: añadir y editar términos como quien escribe un post.
- **Cuatro tipos de ficha**, y cada uno enseña lo suyo:

  | Tipo | Qué muestra |
  |---|---|
  | `concepto` | Definición + dónde lo explico |
  | `modulo` | Captura deducida de la library, marca, autor, manual, web, etiquetas |
  | `marca` | Su enlace + los módulos suyos que están en el glosario |
  | `software` | Imagen destacada, web oficial o enlace de afiliado, documentación |

- **Campos propios**: tipo, marca, enlace a la ficha oficial, autor, manual, web oficial,
  enlace de afiliado, etiquetas, los errores de transcripción de Whisper y los vídeos
  donde aparece.
- **La imagen**: los módulos no la necesitan (se deduce, ver abajo); software y marcas
  usan la **imagen destacada** de siempre, subida a la mediateca.
- **La captura del módulo no es un campo.** `agl_captura()` la deduce del enlace a la
  ficha oficial: `library.vcvrack.com/Marca/Modulo` →
  `library.vcvrack.com/screenshots/400/Marca/Modulo.webp`. Guardarla aparte sería el mismo
  dato dos veces, y así se arregla sola en cuanto se corrige un enlace roto. Los enlaces
  que no tienen esa forma (`/?brand=Vult`, `/squinkylabs-plug1`) no dan captura: son
  páginas de marca, no de módulo.

## Alimentarlo desde el pipeline

Los campos van a la REST API (`/wp-json/wp/v2/glosario`), así que el pipeline crea y
actualiza términos con la misma app password del blog. El campo de alias de Whisper hace
que el diccionario de corrección y el glosario público sean la misma cosa.

Dos vías, según haya WP-CLI o no:

```bash
# En el servidor, si hay WP-CLI
wp glosario importar terminos.json --dry-run
wp glosario importar terminos.json
wp glosario listar

# Desde tu maquina, por REST (lo normal en hosting compartido)
./comandos/glosario_subir.py terminos.json --sitio https://animatek.net
```

Las dos emparejan por slug y no duplican. Formato de cada entrada:

```json
{"termino": "Trummor 2", "slug": "trummor-2", "definicion": "...",
 "categoria": "VCV Rack", "categoria_slug": "vcvrack", "tipo": "modulo",
 "marca": "Vult", "url": "https://library.vcvrack.com/...",
 "alias": ["trumor", "trúmulo"], "videos": ["https://youtu.be/..."]}
```

El generador que convierte `modulos usados.md` en ese JSON vive en el repo del pipeline:
`comandos/glosario_desde_diccionario.py`.

## Datos estructurados

Cada ficha emite `DefinedTerm` y los archivos por categoría un `DefinedTermSet`, que es el
marcado que Google entiende para glosarios.

## Al desplegar en producción

1. Subir el plugin y activarlo.
2. **Guardar los enlaces permanentes una vez** (Ajustes → Enlaces permanentes → Guardar),
   para que se registren las URLs de los términos.
3. Importar los términos.
4. Actualizar el tema por release, que es lo que conecta el índice con la base de datos.
5. **Añadir el glosario al menú.** No está, y es la razón de que no lo encuentre nadie.

Las app passwords **exigen HTTPS**. En animatek.net no hay problema; en el WordPress local
(HTTP) hay que activar el filtro `wp_is_application_passwords_available`.
