<?php
if ( ! defined('ABSPATH') ) {
    exit;
}

$button_text = $wpc_found_posts !== null
    ? 'Фільтри (' . (int) $wpc_found_posts . ')'
    : 'Фільтри';
?>
<div class="wpc-filters-open-button-container wpc-open-button-<?php echo esc_attr( $set_id ); ?>">
    <a class="<?php echo esc_attr( $class ); ?>" href="javascript:void(0);" data-wid="<?php echo esc_attr( $set_id ); ?>">
        <span class="wpc-button-inner">
            <?php flrt_get_icon_html(); ?>
            <span class="wpc-filters-button-text"><?php echo esc_html( $button_text ); ?></span>
        </span>
    </a>
</div>
