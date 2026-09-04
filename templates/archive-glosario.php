<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<main class="agl-pagina">
    <header class="agl-cabecera">
        <p class="agl-kicker">Referencia</p>
        <h1><?php echo is_tax() ? single_term_title('', false) : 'Glosario de producción musical'; ?></h1>
        <p class="agl-entradilla">Términos de síntesis, mezcla, audio digital, VCV Rack y Bitwig Studio. Tu referencia rápida para entender el lenguaje de la producción.</p>
    </header>
    <?php
    $cat = is_tax('glosario_categoria') ? get_queried_object()->slug : '';
    echo do_shortcode('[glosario' . ($cat ? ' categoria="' . esc_attr($cat) . '"' : '') . ']');
    ?>
</main>
<?php
get_footer();
