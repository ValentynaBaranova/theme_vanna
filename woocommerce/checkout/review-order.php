<?php
/**
 * Custom checkout order summary
 */

defined( 'ABSPATH' ) || exit;

$order_total = WC()->cart ? WC()->cart->get_total( 'edit' ) : 0;
?>

<div class="checkout-order">
	<div class="checkout-order__header">
		<h3><?php esc_html_e( 'Замовлення', 'ad-wp' ); ?></h3>
		<div class="checkout-order__total-label">
			<span><?php esc_html_e( 'На суму:', 'ad-wp' ); ?></span>
			<span class="checkout-order__total-value">
				<?php echo wc_price( $order_total ); ?>
			</span>
		</div>
	</div>

	<div class="checkout-order__list">
		<?php
		do_action( 'woocommerce_review_order_before_cart_contents' );

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );

			if ( ! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				continue;
			}

			$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
			?>

			<div class="checkout-order__item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
				<div class="checkout-order__thumb">
					<?php
					$thumbnail = apply_filters(
						'woocommerce_cart_item_thumbnail',
						$_product->get_image( 'woocommerce_thumbnail' ),
						$cart_item,
						$cart_item_key
					);

					if ( $product_permalink ) {
						printf( '<a href="%s">%s</a>', esc_url( $product_permalink ), $thumbnail );
					} else {
						echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>

				<div class="checkout-order__info">

					<div class="checkout-order__name">
						<?php
						$product_name = apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key );
						if ( $product_permalink ) {
							printf( '<a href="%s">%s</a>', esc_url( $product_permalink ), wp_kses_post( $product_name ) );
						} else {
							echo wp_kses_post( $product_name );
						}
						?>
					</div>

					<div class="checkout-order__qty">
						<?php
						echo apply_filters(
							'woocommerce_checkout_cart_item_quantity',
							sprintf( '%s×', $cart_item['quantity'] ),
							$cart_item,
							$cart_item_key
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						?>
					</div>
				</div>

				<div class="checkout-order__price">
					<?php
					echo apply_filters(
						'woocommerce_cart_item_subtotal',
						WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ),
						$cart_item,
						$cart_item_key
					); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				</div>
			</div>
			<?php
		}

		do_action( 'woocommerce_review_order_after_cart_contents' );
		?>
	</div>
</div>
