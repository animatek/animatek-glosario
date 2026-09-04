<?php
/**
 * Comandos WP-CLI del glosario.
 *
 *   wp glosario importar terminos.json [--dry-run]
 *   wp glosario listar
 *
 * El JSON es una lista de objetos:
 *   {"termino": "...", "slug": "...", "definicion": "...", "categoria": "...",
 *    "tipo": "concepto|modulo", "marca": "...", "url": "...",
 *    "alias": ["..."], "videos": ["..."]}
 */

if (!defined('ABSPATH')) {
    exit;
}

class AGL_CLI {

    /**
     * Importa o actualiza terminos desde un JSON. Empareja por titulo, asi que
     * se puede lanzar varias veces sin duplicar.
     *
     * ## OPTIONS
     *
     * <fichero>
     * : Ruta del JSON.
     *
     * [--dry-run]
     * : Enseña lo que haria sin tocar nada.
     */
    public function importar($args, $assoc) {
        list($fichero) = $args;
        $seco = isset($assoc['dry-run']);

        if (!file_exists($fichero)) {
            WP_CLI::error("No existe el fichero: $fichero");
        }
        $datos = json_decode(file_get_contents($fichero), true);
        if (!is_array($datos)) {
            WP_CLI::error('El JSON no es una lista válida.');
        }

        $nuevos = 0;
        $actualizados = 0;

        foreach ($datos as $fila) {
            $titulo = isset($fila['termino']) ? trim($fila['termino']) : '';
            if ($titulo === '') {
                WP_CLI::warning('Entrada sin "termino", saltada.');
                continue;
            }

            $existente = AGL_CLI::buscar_por_titulo($titulo);
            $definicion = isset($fila['definicion']) ? trim($fila['definicion']) : '';

            if ($seco) {
                WP_CLI::log(($existente ? 'ACTUALIZARIA  ' : 'CREARIA       ') . $titulo);
                continue;
            }

            $post = [
                'post_type'    => 'glosario',
                'post_status'  => 'publish',
                'post_title'   => $titulo,
                'post_content' => $definicion,
                'post_excerpt' => $definicion,
            ];
            if (!empty($fila['slug'])) {
                $post['post_name'] = sanitize_title($fila['slug']);
            }
            if ($existente) {
                $post['ID'] = $existente->ID;
                $id = wp_update_post($post, true);
                $actualizados++;
            } else {
                $id = wp_insert_post($post, true);
                $nuevos++;
            }

            if (is_wp_error($id)) {
                WP_CLI::warning("$titulo: " . $id->get_error_message());
                continue;
            }

            // La categoria se guarda con el mismo slug que usa el tema (vcvrack,
            // bitwig...), para que la plantilla siga encontrando sus colores e iconos.
            if (!empty($fila['categoria'])) {
                $slug_cat = !empty($fila['categoria_slug'])
                    ? sanitize_title($fila['categoria_slug'])
                    : sanitize_title($fila['categoria']);

                $termino_cat = get_term_by('slug', $slug_cat, 'glosario_categoria');
                if (!$termino_cat) {
                    $creado = wp_insert_term($fila['categoria'], 'glosario_categoria', ['slug' => $slug_cat]);
                    if (!is_wp_error($creado)) {
                        $termino_cat = get_term($creado['term_id'], 'glosario_categoria');
                    }
                }
                if ($termino_cat && !is_wp_error($termino_cat)) {
                    wp_set_object_terms($id, [(int) $termino_cat->term_id], 'glosario_categoria', false);
                }
            }

            update_post_meta($id, 'agl_tipo', !empty($fila['tipo']) ? $fila['tipo'] : 'concepto');
            foreach ([['marca', 'agl_marca'], ['url', 'agl_url_library']] as $par) {
                if (!empty($fila[$par[0]])) {
                    update_post_meta($id, $par[1], $fila[$par[0]]);
                }
            }
            foreach ([['alias', 'agl_alias'], ['videos', 'agl_videos']] as $par) {
                if (!empty($fila[$par[0]])) {
                    $valor = is_array($fila[$par[0]]) ? implode("\n", $fila[$par[0]]) : $fila[$par[0]];
                    update_post_meta($id, $par[1], $valor);
                }
            }
        }

        if ($seco) {
            WP_CLI::success(count($datos) . ' entradas revisadas (dry-run, no se ha tocado nada).');
            return;
        }
        WP_CLI::success("Listo: $nuevos nuevos, $actualizados actualizados.");
    }

    /** Busca un termino por titulo exacto. get_page_by_title esta obsoleta desde WP 6.2. */
    public static function buscar_por_titulo($titulo) {
        $q = new WP_Query([
            'post_type'              => 'glosario',
            'post_status'            => 'any',
            'title'                  => $titulo,
            'posts_per_page'         => 1,
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);
        return $q->have_posts() ? $q->posts[0] : null;
    }

    /** Lista los terminos publicados. */
    public function listar($args, $assoc) {
        $posts = agl_todos_los_terminos();
        foreach ($posts as $p) {
            $cats = wp_list_pluck(wp_get_post_terms($p->ID, 'glosario_categoria'), 'name');
            WP_CLI::log(sprintf('%-42s %-16s %s',
                $p->post_title,
                get_post_meta($p->ID, 'agl_tipo', true),
                implode(', ', $cats)
            ));
        }
        WP_CLI::success(count($posts) . ' términos.');
    }
}

WP_CLI::add_command('glosario', 'AGL_CLI');
