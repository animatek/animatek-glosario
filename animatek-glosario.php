<?php
/**
 * Plugin Name: Animatek Glosario
 * Description: Glosario de sintesis, VCV Rack y Bitwig como base de datos: un termino por entrada, editable desde el admin y alimentable desde el pipeline por REST.
 * Version: 1.0.1
 * Author: Animatek
 * Text Domain: animatek-glosario
 * GitHub Plugin URI: animatek/animatek-glosario
 * Primary Branch: main
 * Release Asset: true
 */

if (!defined('ABSPATH')) {
    exit;
}

define('AGL_VERSION', '1.0.0');
define('AGL_PATH', plugin_dir_path(__FILE__));
define('AGL_URL', plugin_dir_url(__FILE__));

/* -------------------------------------------------------------------------
 * Tipo de contenido y taxonomia
 * ---------------------------------------------------------------------- */

/**
 * ¿Hay una pagina publicada que haga de indice del glosario?
 * Se puede cambiar el slug con el filtro `agl_slug_pagina_indice`.
 */
function agl_hay_pagina_indice() {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $slug = apply_filters('agl_slug_pagina_indice', 'glosario');
    $pagina = get_page_by_path($slug);
    $cache = ($pagina instanceof WP_Post) && $pagina->post_status === 'publish';
    return $cache;
}

function agl_register_cpt() {
    register_post_type('glosario', [
        'labels' => [
            'name'               => 'Glosario',
            'singular_name'      => 'Término',
            'add_new'            => 'Añadir término',
            'add_new_item'       => 'Añadir término',
            'edit_item'          => 'Editar término',
            'search_items'       => 'Buscar términos',
            'not_found'          => 'No hay términos todavía',
            'menu_name'          => 'Glosario',
        ],
        'public'          => true,
        // Si existe una pagina /glosario/, manda ella y el archivo se apaga: si no,
        // los dos pelean por la misma URL y gana el archivo, dejando la pagina muerta.
        'has_archive'     => agl_hay_pagina_indice() ? false : 'glosario',
        'rewrite'         => ['slug' => 'glosario', 'with_front' => false],
        'menu_icon'       => 'dashicons-book-alt',
        'menu_position'   => 21,
        'supports'        => ['title', 'editor', 'excerpt', 'revisions', 'custom-fields'],
        'show_in_rest'    => true,
        'rest_base'       => 'glosario',
        'capability_type' => 'post',
    ]);

    register_taxonomy('glosario_categoria', 'glosario', [
        'labels' => [
            'name'          => 'Categorías del glosario',
            'singular_name' => 'Categoría',
            'menu_name'     => 'Categorías',
        ],
        'public'            => true,
        'hierarchical'      => false,
        'show_admin_column' => true,
        'show_in_rest'      => true,
        'rewrite'           => ['slug' => 'glosario-categoria', 'with_front' => false],
    ]);
}
add_action('init', 'agl_register_cpt');

/**
 * Campos propios. Todos van a la REST API para que el pipeline pueda
 * crear y actualizar terminos con la misma app password del blog.
 */
function agl_register_meta() {
    $campos = [
        'agl_tipo'        => 'string',  // concepto | modulo
        'agl_marca'       => 'string',  // fabricante del modulo
        'agl_url_library' => 'string',  // ficha en la VCV Library o web del fabricante
        'agl_alias'       => 'string',  // como lo transcribe mal Whisper, uno por linea
        'agl_videos'      => 'string',  // URLs de videos donde aparece, una por linea
    ];

    foreach ($campos as $clave => $tipo) {
        register_post_meta('glosario', $clave, [
            'type'          => $tipo,
            'single'        => true,
            'default'       => '',
            'show_in_rest'  => true,
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            },
        ]);
    }
}
add_action('init', 'agl_register_meta');

function agl_activar() {
    agl_register_cpt();
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'agl_activar');
register_deactivation_hook(__FILE__, 'flush_rewrite_rules');

/* -------------------------------------------------------------------------
 * Utilidades
 * ---------------------------------------------------------------------- */

/** Definicion en texto plano: el resumen si existe, y si no el contenido. */
function agl_definicion($post_id) {
    $post = get_post($post_id);
    if (!$post) {
        return '';
    }
    $texto = trim($post->post_excerpt) !== ''
        ? $post->post_excerpt
        : $post->post_content;
    $texto = wp_strip_all_tags($texto);

    return trim(preg_replace('/\s+/u', ' ', $texto));
}

function agl_lineas($valor) {
    $valor = (string) $valor;
    if (trim($valor) === '') {
        return [];
    }
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $valor))));
}

/** Primera letra para el indice A-Z; lo que no sea A-Z cae en "#". */
function agl_inicial($titulo) {
    $t = remove_accents($titulo);
    $t = strtoupper(substr(trim($t), 0, 1));
    return preg_match('/[A-Z]/', $t) ? $t : '#';
}

function agl_todos_los_terminos() {
    return get_posts([
        'post_type'      => 'glosario',
        'post_status'    => 'publish',
        'numberposts'    => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'suppress_filters' => false,
    ]);
}

/* -------------------------------------------------------------------------
 * Puente con la plantilla del tema
 * ---------------------------------------------------------------------- */

/**
 * Devuelve los terminos con la misma forma que el array de `inc/glosario-data.php`,
 * para que `page-glosario.php` los pinte sin cambiar nada de su diseño.
 *
 * Anade `url`, que el array hardcodeado no tenia: es el enlace a la ficha.
 *
 * @return array<int, array{term:string, slug:string, category:string, definition:string, url:string}>
 */
function agl_terminos() {
    $salida = [];

    foreach (agl_todos_los_terminos() as $post) {
        $cats = wp_get_post_terms($post->ID, 'glosario_categoria');
        $categoria = ($cats && !is_wp_error($cats)) ? $cats[0]->slug : 'audio';

        $salida[] = [
            'term'       => $post->post_title,
            'slug'       => $post->post_name,
            'category'   => $categoria,
            'definition' => agl_definicion($post->ID),
            'url'        => get_permalink($post),
        ];
    }

    return $salida;
}

/* -------------------------------------------------------------------------
 * Plantillas y assets de las fichas
 * ---------------------------------------------------------------------- */

/**
 * El indice de /glosario/ lo pinta la plantilla del tema, que es la buena.
 * El plugin solo se encarga de las fichas y de los archivos por categoria.
 */
function agl_plantilla($template) {
    // Si el tema trae su propia plantilla, manda el tema: el diseño es suyo.
    // Las del plugin son solo el respaldo para que nada se quede sin pintar.
    if (is_singular('glosario')) {
        if (locate_template('single-glosario.php')) {
            return $template;
        }
        $propia = AGL_PATH . 'templates/single-glosario.php';
        if (file_exists($propia)) {
            return $propia;
        }
    }
    if (is_tax('glosario_categoria')) {
        if (locate_template(['taxonomy-glosario_categoria.php', 'archive-glosario.php'])) {
            return $template;
        }
        $propia = AGL_PATH . 'templates/archive-glosario.php';
        if (file_exists($propia)) {
            return $propia;
        }
    }
    return $template;
}
add_filter('template_include', 'agl_plantilla');

/**
 * Datos estructurados en la cabecera, no dentro de una plantilla: asi siguen
 * saliendo aunque quien pinte la ficha sea el tema.
 */
function agl_schema_en_cabecera() {
    if (is_singular('glosario')) {
        echo agl_schema_termino(get_queried_object());
    }
}
add_action('wp_head', 'agl_schema_en_cabecera');

function agl_assets() {
    if (is_singular('glosario') || is_tax('glosario_categoria')) {
        wp_enqueue_style('agl-glosario', AGL_URL . 'assets/glosario.css', [], AGL_VERSION);
    }
}
add_action('wp_enqueue_scripts', 'agl_assets');

/* -------------------------------------------------------------------------
 * Datos estructurados
 * ---------------------------------------------------------------------- */

function agl_schema_conjunto($terminos) {
    $items = [];
    foreach ($terminos as $t) {
        $items[] = [
            '@type'       => 'DefinedTerm',
            'name'        => get_the_title($t),
            'description' => agl_definicion($t->ID),
            'url'         => get_permalink($t),
        ];
    }

    $data = [
        '@context'      => 'https://schema.org',
        '@type'         => 'DefinedTermSet',
        'name'          => 'Glosario de producción musical, síntesis y audio',
        'url'           => home_url('/glosario/'),
        'hasDefinedTerm' => $items,
    ];

    return "\n<script type=\"application/ld+json\">"
        . wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        . "</script>\n";
}

function agl_schema_termino($post) {
    $data = [
        '@context'    => 'https://schema.org',
        '@type'       => 'DefinedTerm',
        'name'        => get_the_title($post),
        'description' => agl_definicion($post->ID),
        'url'         => get_permalink($post),
        'inDefinedTermSet' => [
            '@type' => 'DefinedTermSet',
            'name'  => 'Glosario Animatek',
            'url'   => home_url('/glosario/'),
        ],
    ];

    return "\n<script type=\"application/ld+json\">"
        . wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        . "</script>\n";
}

/* -------------------------------------------------------------------------
 * Admin: campos del termino
 * ---------------------------------------------------------------------- */

function agl_metabox() {
    add_meta_box('agl-datos', 'Datos del término', 'agl_metabox_html', 'glosario', 'normal', 'high');
}
add_action('add_meta_boxes', 'agl_metabox');

function agl_metabox_html($post) {
    wp_nonce_field('agl_guardar', 'agl_nonce');
    $tipo    = get_post_meta($post->ID, 'agl_tipo', true) ?: 'concepto';
    $marca   = get_post_meta($post->ID, 'agl_marca', true);
    $library = get_post_meta($post->ID, 'agl_url_library', true);
    $alias   = get_post_meta($post->ID, 'agl_alias', true);
    $videos  = get_post_meta($post->ID, 'agl_videos', true);
    ?>
    <style>.agl-campo{margin:12px 0}.agl-campo label{display:block;font-weight:600;margin-bottom:4px}.agl-campo input[type=text],.agl-campo textarea{width:100%}.agl-campo p.description{margin-top:4px}</style>
    <div class="agl-campo">
        <label for="agl_tipo">Tipo</label>
        <select name="agl_tipo" id="agl_tipo">
            <option value="concepto" <?php selected($tipo, 'concepto'); ?>>Concepto</option>
            <option value="modulo" <?php selected($tipo, 'modulo'); ?>>Módulo o dispositivo</option>
        </select>
        <p class="description">Los módulos muestran marca, enlace y vídeos donde aparecen.</p>
    </div>
    <div class="agl-campo">
        <label for="agl_marca">Marca / fabricante</label>
        <input type="text" name="agl_marca" id="agl_marca" value="<?php echo esc_attr($marca); ?>" placeholder="Vult, Befaco, Animatek...">
    </div>
    <div class="agl-campo">
        <label for="agl_url_library">Enlace a la ficha oficial</label>
        <input type="text" name="agl_url_library" id="agl_url_library" value="<?php echo esc_attr($library); ?>" placeholder="https://library.vcvrack.com/...">
    </div>
    <div class="agl-campo">
        <label for="agl_alias">Cómo lo transcribe mal Whisper</label>
        <textarea name="agl_alias" id="agl_alias" rows="3" placeholder="Un error por línea"><?php echo esc_textarea($alias); ?></textarea>
        <p class="description">Lo usa el pipeline para corregir la transcripción. No se muestra en la web.</p>
    </div>
    <div class="agl-campo">
        <label for="agl_videos">Vídeos donde aparece</label>
        <textarea name="agl_videos" id="agl_videos" rows="3" placeholder="Una URL por línea"><?php echo esc_textarea($videos); ?></textarea>
    </div>
    <?php
}

function agl_guardar($post_id) {
    if (!isset($_POST['agl_nonce']) || !wp_verify_nonce($_POST['agl_nonce'], 'agl_guardar')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $texto = ['agl_marca', 'agl_url_library'];
    foreach ($texto as $campo) {
        if (isset($_POST[$campo])) {
            update_post_meta($post_id, $campo, sanitize_text_field(wp_unslash($_POST[$campo])));
        }
    }
    foreach (['agl_alias', 'agl_videos'] as $campo) {
        if (isset($_POST[$campo])) {
            update_post_meta($post_id, $campo, sanitize_textarea_field(wp_unslash($_POST[$campo])));
        }
    }
    if (isset($_POST['agl_tipo'])) {
        $tipo = in_array($_POST['agl_tipo'], ['concepto', 'modulo'], true) ? $_POST['agl_tipo'] : 'concepto';
        update_post_meta($post_id, 'agl_tipo', $tipo);
    }
}
add_action('save_post_glosario', 'agl_guardar');

/* -------------------------------------------------------------------------
 * WP-CLI: importar terminos desde JSON
 * ---------------------------------------------------------------------- */

if (defined('WP_CLI') && WP_CLI) {
    require_once AGL_PATH . 'includes/cli.php';
}
