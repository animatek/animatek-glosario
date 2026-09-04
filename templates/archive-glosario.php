<?php
/** Archivo por categoria del glosario. El indice general lo pinta el tema. */
if (!defined('ABSPATH')) {
    exit;
}
get_header();
$termino_cat = get_queried_object();
$fichas = get_posts([
    'post_type'   => 'glosario',
    'post_status' => 'publish',
    'numberposts' => -1,
    'orderby'     => 'title',
    'order'       => 'ASC',
    'tax_query'   => [[
        'taxonomy' => 'glosario_categoria',
        'field'    => 'term_id',
        'terms'    => $termino_cat->term_id,
    ]],
]);
?>
<main class="agl-pagina">
    <p class="agl-migas"><a href="<?php echo esc_url(home_url('/glosario/')); ?>">Glosario</a></p>
    <h1><?php echo esc_html($termino_cat->name); ?></h1>
    <p class="agl-entradilla"><?php echo count($fichas); ?> términos en esta categoría.</p>

    <ul class="agl-listado">
        <?php foreach ($fichas as $f) : ?>
            <li>
                <a href="<?php echo esc_url(get_permalink($f)); ?>"><?php echo esc_html(get_the_title($f)); ?></a>
                <span><?php echo esc_html(wp_trim_words(agl_definicion($f->ID), 24)); ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</main>
<?php
echo agl_schema_conjunto($fichas);
get_footer();
