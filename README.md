# Animatek Glosario

El glosario deja de ser HTML escrito a mano y pasa a ser una base de datos: cada término
es una entrada editable desde el admin, con su propia URL, y alimentable desde el pipeline
por la REST API.

## Qué resuelve

La página anterior guardaba las definiciones en atributos `data-definition` y las abría con
JavaScript. Google no indexa eso: eran unos 24.000 caracteres de contenido invisibles, y
una sola URL para 85 términos. Ahora las definiciones están en el HTML y cada término tiene
su página.

## Cómo se usa

- **Admin → Glosario**: añadir y editar términos como quien escribe un post.
- **Índice**: el archivo `/glosario/` ya lo pinta solo. Para meterlo en otra página,
  el shortcode `[glosario]`, que acepta `categoria="vcv-rack"` y `tipo="modulo"`.
- **Campos propios**: tipo (concepto o módulo), marca, enlace a la ficha oficial, los
  errores de transcripción de Whisper y los vídeos donde aparece.

## Alimentarlo desde el pipeline

Los campos van a la REST API (`/wp-json/wp/v2/glosario`), así que el pipeline puede crear y
actualizar términos con la misma app password del blog. El campo de alias de Whisper permite
que el diccionario de corrección y el glosario público sean, por fin, la misma cosa.

Para migrar o importar en lote:

```bash
wp glosario importar terminos.json --dry-run   # ver qué haría
wp glosario importar terminos.json             # empareja por título, no duplica
wp glosario listar
```

Formato de cada entrada del JSON:

```json
{"termino": "Trummor 2", "definicion": "...", "categoria": "VCV Rack",
 "tipo": "modulo", "marca": "Vult", "url": "https://library.vcvrack.com/...",
 "alias": ["trumor", "trúmulo"], "videos": ["https://youtu.be/..."]}
```

El generador que convierte `modulos usados.md` en ese JSON vive en el repo del pipeline:
`comandos/glosario_desde_diccionario.py`.

## Datos estructurados

El índice emite `DefinedTermSet` y cada ficha su `DefinedTerm`, que es el marcado que
Google entiende para glosarios.

## Cómo convive con el tema

El glosario anterior **no era un post**: es una página que usa la plantilla
`page-glosario.php` del tema, y los términos vivían en un array PHP en
`inc/glosario-data.php`. Esa plantilla ignora el contenido de la página, así que un
shortcode dentro de ella no llegaba a ejecutarse.

El plugin se impone a esa plantilla desde `template_include`. **No hay que tocar el tema
ni volver a desplegarlo**: `page-glosario.php` y `glosario-data.php` se quedan donde están,
inertes. Si algún día se quiere limpiar el tema, se pueden borrar los tres ficheros
(`page-glosario.php`, `inc/glosario-data.php`, `template-parts/glosario-modal.php`), pero
es opcional.

Si existe una página publicada con slug `glosario`, el archivo del CPT se apaga solo para
que no peleen por la misma URL. Con el filtro `agl_slug_pagina_indice` se cambia el slug.

## Al desplegar en producción

1. Subir el plugin y activarlo.
2. Comprobar que la página `/glosario/` existe y está publicada. Su contenido puede ser
   solo `[glosario]`, o una introducción y luego el shortcode.
3. **Guardar los enlaces permanentes una vez** (Ajustes → Enlaces permanentes → Guardar),
   para que se registren las URLs de los términos.
4. Importar los términos: `wp glosario importar <json>`.
5. **Añadir el glosario al menú.** Ahora mismo no está, y es la razón de que no lo
   encuentre nadie.
