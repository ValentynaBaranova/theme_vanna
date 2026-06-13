<?php
/**
 * Product Card Template
 *
 * @var WC_Product $product
 */

if (!defined('ABSPATH')) {
    exit;
}

global $product;

if (!$product) {
    return;
}

$list_name = 'Product List';
$list_id = 'list_shop';
if (is_front_page()) {
    $list_name = 'Home';
    $list_id = 'list_home';
}
static $loop_product_gtm_index = 0;
$item_index = (isset($args['index']) && is_numeric($args['index'])) ? (int) $args['index'] : $loop_product_gtm_index++;
$gtm_item = function_exists('vk_gtm_build_item') ? vk_gtm_build_item($product, 1, $item_index, $list_name, $list_id) : null;
?>

<div class="product-card"<?php echo $gtm_item ? ' data-gtm-item="' . esc_attr(wp_json_encode($gtm_item)) . '"' : ''; ?>>

    <div class="product-card__content">
        <div class="product-card__image">
            <a href="<?php echo esc_url($product->get_permalink()); ?>" class="product-card__image-link">
                <?php echo $product->get_image('woocommerce_thumbnail', ['class' => 'product-card__img', 'alt' => $product->get_name()]); ?>
            </a>
        </div>

        <h3 class="product-card__title">
            <a href="<?php echo esc_url($product->get_permalink()); ?>" class="product-card__title-link">
                <?php echo esc_html($product->get_name()); ?>
            </a>
        </h3>

        <?php if ($product->get_short_description()) : ?>
            <div class="product-card__description">
                <?php echo wp_kses_post(apply_filters('woocommerce_short_description', $product->get_short_description())); ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="product-card__footer">
        <div class="product-card__price">
            <?php
            if ($product->is_type('variable')) {
                echo wc_price($product->get_variation_price('min', true));
            } else {
                echo wc_price($product->is_on_sale() ? $product->get_sale_price() : $product->get_price());
            }
            ?>
        </div>

        <div class="product-card__actions">
            <?php
            $quantity = isset($args['quantity']) ? (int) $args['quantity'] : 1;           

            $classes = [
                'button',
                'product-card__add-to-cart',
                'btn',
                'btn--arrow',
            ];

            if ( $product->supports( 'ajax_add_to_cart' ) && $product->is_purchasable() && $product->is_in_stock() && $product->is_type( 'simple' ) ) {
                $classes[] = 'add_to_cart_button';
                $classes[] = 'ajax_add_to_cart';
            }

            $attributes = [
                'data-quantity'   => $quantity,
                'data-product_id' => $product->get_id(),
                'data-product_sku'=> $product->get_sku(),
                'aria-label'      => $product->add_to_cart_description(),
                'rel'             => 'nofollow',
            ];

            if ( ! empty( $args['attributes'] ) && is_array( $args['attributes'] ) ) {
                $attributes = array_merge( $attributes, $args['attributes'] );
            }

            $is_variable = $product->is_type( 'variable' );
            $button_url  = $is_variable ? $product->get_permalink() : $product->add_to_cart_url();
            $button_text = $is_variable ? esc_html__( 'Дивитись', 'ad-wp' ) : esc_html__( 'В кошик', 'ad-wp' );

            echo apply_filters(
                'woocommerce_loop_add_to_cart_link',
                sprintf(
                    '<a href="%s" class="%s" %s>%s <img src="%s" alt="" class="icon-arrow" /></a>',
                    esc_url( $button_url ),
                    esc_attr( implode( ' ', $classes ) ),
                    wc_implode_html_attributes( $attributes ),
                    $button_text,
                    esc_url( get_template_directory_uri() . '/assets/img/arrow.png' )
                ),
                $product,
                $args
            );
            ?>
        </div>
    </div>
</div>
