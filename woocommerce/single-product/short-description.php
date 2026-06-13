<?php
/**
 * Single product description — truncated with "ПОКАЗАТИ ЩЕ"
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $post, $product;

$description = !empty($product) ? $product->get_description() : apply_filters( 'the_content', $post->post_content );

if ( ! $description ) {
	return;
}

$excerpt_limit = apply_filters( 'vk_summary_excerpt_word_limit', 34 );
$words         = preg_split( '/\s+/u', wp_strip_all_tags( $description ), -1, PREG_SPLIT_NO_EMPTY );
$word_count    = count( $words );
$needs_toggle  = $word_count > $excerpt_limit;

if ( $needs_toggle ) {
	$truncated = implode( ' ', array_slice( $words, 0, $excerpt_limit ) );
} else {
	$truncated = $description;
}

?>
<div class="vk-summary-row--desc">
	<span class="vk-summary-row__label"><?php esc_html_e( 'Опис:', 'ad-wp' ); ?></span>
	<div class="vk-summary-desc__content">
		<div class="vk-summary-desc__text">
			<?php if ( $needs_toggle ) : ?>
				<span class="vk-summary-desc__truncated"><?php echo wp_kses_post( $truncated ); ?></span>
				<span class="vk-summary-desc__full" aria-hidden="true" hidden><?php echo wp_kses_post( $description ); ?></span>
				<button type="button" class="vk-summary-desc__toggle js-show-more-desc" aria-expanded="false">
					<?php esc_html_e( 'ПОКАЗАТИ ЩЕ', 'ad-wp' ); ?>
				</button>
			<?php else : ?>
				<?php echo wp_kses_post( $description ); ?>
			<?php endif; ?>
		</div>
	</div>
</div>
