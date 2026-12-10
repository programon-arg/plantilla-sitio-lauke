<?php
defined( 'ABSPATH' ) || exit;
?>
</main>
<?php
// Pie reducido en los pasos 3 a 5 y en la marca blanca (sin el menú de Lauke; queda el operador y el legajo).
lauke_pattern( lauke_is_focused_checkout() || lauke_current_hotel() ? 'site-footer-checkout' : 'site-footer', lauke_get_footer_data() );
?>
<?php wp_footer(); ?>
</body>
</html>
