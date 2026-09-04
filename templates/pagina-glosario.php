<?php
/**
 * Pagina indice del glosario. Sustituye a `page-glosario.php` del tema, que pinta
 * un array hardcodeado; aqui el contenido lo pone la pagina y el shortcode.
 */
if (!defined('ABSPATH')) {
    exit;
}
get_header();

while (have_posts()) :
    the_post();
    ?>
    <main class="agl-pagina">
        <header class="agl-cabecera">
            <p class="agl-kicker">Referencia</p>
            <h1><?php the_title(); ?></h1>
        </header>
        <?php
        $contenido = trim(get_the_content());
        // Si la pagina no trae el shortcode, se pinta el indice igualmente.
        echo has_shortcode($contenido, 'glosario')
            ? apply_filters('the_content', $contenido)
            : apply_filters('the_content', $contenido) . do_shortcode('[glosario]');
        ?>
    </main>
    <?php
endwhile;

get_footer();
