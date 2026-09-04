<?php
/**
 * Indice del glosario. Las definiciones van en el HTML, no en atributos:
 * es lo que hace que Google las lea.
 *
 * Espera: $terminos (array de WP_Post), $cats (slug => nombre), $iniciales (letra => true)
 */
if (!defined('ABSPATH')) {
    exit;
}
$letras = array_merge(range('A', 'Z'), ['#']);
?>
<div class="agl" data-agl>
    <div class="agl-controles">
        <label class="agl-buscador">
            <span class="agl-oculto">Buscar en el glosario</span>
            <input type="search" data-agl-buscar placeholder="Buscar un término…" autocomplete="off">
        </label>

        <div class="agl-filtros" role="group" aria-label="Filtrar por categoría">
            <button type="button" class="agl-filtro is-activo" data-agl-cat="">Todos</button>
            <?php foreach ($cats as $slug => $nombre) : ?>
                <button type="button" class="agl-filtro" data-agl-cat="<?php echo esc_attr($slug); ?>"><?php echo esc_html($nombre); ?></button>
            <?php endforeach; ?>
        </div>

        <nav class="agl-az" aria-label="Índice alfabético">
            <?php foreach ($letras as $l) :
                $hay = isset($iniciales[$l]); ?>
                <a class="agl-letra<?php echo $hay ? '' : ' is-vacia'; ?>"
                   <?php echo $hay ? 'href="#agl-' . esc_attr($l === '#' ? 'otros' : $l) . '"' : 'aria-disabled="true"'; ?>><?php echo esc_html($l); ?></a>
            <?php endforeach; ?>
        </nav>
    </div>

    <p class="agl-contador" data-agl-contador><?php echo count($terminos); ?> términos</p>

    <?php
    $letra_actual = null;
    foreach ($terminos as $t) :
        $inicial = agl_inicial($t->post_title);
        if ($inicial !== $letra_actual) :
            if ($letra_actual !== null) {
                echo '</div>';
            }
            $letra_actual = $inicial;
            $ancla = $inicial === '#' ? 'otros' : $inicial;
            echo '<h2 class="agl-grupo" id="agl-' . esc_attr($ancla) . '">' . esc_html($inicial) . '</h2>';
            echo '<div class="agl-rejilla">';
        endif;

        $cats_t = wp_get_post_terms($t->ID, 'glosario_categoria');
        $slugs  = wp_list_pluck($cats_t, 'slug');
        $tipo   = get_post_meta($t->ID, 'agl_tipo', true);
        $marca  = get_post_meta($t->ID, 'agl_marca', true);
        ?>
        <article class="agl-ficha"
                 data-agl-item
                 data-cats="<?php echo esc_attr(implode(' ', $slugs)); ?>"
                 data-nombre="<?php echo esc_attr(remove_accents(strtolower($t->post_title))); ?>">
            <h3 class="agl-termino">
                <a href="<?php echo esc_url(get_permalink($t)); ?>"><?php echo esc_html(get_the_title($t)); ?></a>
            </h3>

            <?php if ($cats_t) : ?>
                <p class="agl-etiquetas">
                    <?php foreach ($cats_t as $c) : ?>
                        <span class="agl-etiqueta"><?php echo esc_html($c->name); ?></span>
                    <?php endforeach; ?>
                    <?php if ($tipo === 'modulo' && $marca) : ?>
                        <span class="agl-etiqueta agl-marca"><?php echo esc_html($marca); ?></span>
                    <?php endif; ?>
                </p>
            <?php endif; ?>

            <p class="agl-definicion"><?php echo esc_html(agl_definicion($t->ID)); ?></p>

            <button type="button" class="agl-mas"
                    data-agl-abrir
                    data-titulo="<?php echo esc_attr(get_the_title($t)); ?>"
                    data-url="<?php echo esc_url(get_permalink($t)); ?>">Leer completo</button>
        </article>
    <?php endforeach;
    if ($letra_actual !== null) {
        echo '</div>';
    }
    ?>

    <div class="agl-modal" data-agl-modal hidden role="dialog" aria-modal="true" aria-labelledby="agl-modal-titulo">
        <div class="agl-modal-fondo" data-agl-cerrar></div>
        <div class="agl-modal-caja">
            <button type="button" class="agl-modal-x" data-agl-cerrar aria-label="Cerrar">&times;</button>
            <h2 id="agl-modal-titulo" data-agl-modal-titulo></h2>
            <div data-agl-modal-texto></div>
            <a class="agl-modal-enlace" data-agl-modal-enlace href="#">Ver ficha completa</a>
        </div>
    </div>

    <p class="agl-sin-resultados" data-agl-vacio hidden>No hay ningún término que coincida.</p>
</div>
