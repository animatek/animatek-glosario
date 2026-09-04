<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();

while (have_posts()) :
    the_post();
    $id      = get_the_ID();
    $tipo    = get_post_meta($id, 'agl_tipo', true);
    $marca   = get_post_meta($id, 'agl_marca', true);
    $library = get_post_meta($id, 'agl_url_library', true);
    $videos  = agl_lineas(get_post_meta($id, 'agl_videos', true));
    $cats    = get_the_terms($id, 'glosario_categoria');
    ?>
    <main class="agl-pagina agl-ficha-completa">
        <p class="agl-migas">
            <a href="<?php echo esc_url(get_post_type_archive_link('glosario')); ?>">Glosario</a>
            <?php if ($cats && !is_wp_error($cats)) : ?>
                &rsaquo; <a href="<?php echo esc_url(get_term_link($cats[0])); ?>"><?php echo esc_html($cats[0]->name); ?></a>
            <?php endif; ?>
        </p>

        <h1><?php the_title(); ?></h1>

        <?php if ($tipo === 'modulo' && ($marca || $library)) : ?>
            <p class="agl-etiquetas">
                <?php if ($marca) : ?><span class="agl-etiqueta agl-marca"><?php echo esc_html($marca); ?></span><?php endif; ?>
                <?php if ($library) : ?>
                    <a class="agl-etiqueta agl-enlace" href="<?php echo esc_url($library); ?>" rel="nofollow noopener" target="_blank">Ficha oficial</a>
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <div class="agl-cuerpo"><?php the_content(); ?></div>

        <?php if ($videos) : ?>
            <section class="agl-videos">
                <h2>Dónde lo uso</h2>
                <ul>
                    <?php foreach ($videos as $v) : ?>
                        <li><a href="<?php echo esc_url($v); ?>"><?php echo esc_html($v); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <p class="agl-volver"><a href="<?php echo esc_url(get_post_type_archive_link('glosario')); ?>">&larr; Volver al glosario</a></p>
    </main>
    <?php
    echo agl_schema_termino(get_post());
endwhile;

get_footer();
