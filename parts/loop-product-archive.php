<?php
/**
 * Product Archive Card Template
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

$is_on_sale = $product->is_on_sale();
$stock_status = $product->get_stock_status();
$is_in_stock = $stock_status === 'instock';

$main_image_id = $product->get_image_id();
$gallery_ids = $product->get_gallery_image_ids();
$has_gallery_image = !empty($gallery_ids) && !empty($gallery_ids[0]);
$gallery_first_image_id = $has_gallery_image ? $gallery_ids[0] : null;

$brands = array();
$brands_taxonomy = 'product_brand';
$all_brands_count = 0;

if ($brands_taxonomy) {
    $product_brands = wp_get_post_terms($product->get_id(), $brands_taxonomy);
    if (!is_wp_error($product_brands) && !empty($product_brands)) {
        $brands = $product_brands;
    }
}

$list_name = 'Product List';
$list_id = 'list_shop';
if (!empty($GLOBALS['vk_gtm_archive_list_name']) && !empty($GLOBALS['vk_gtm_archive_list_id'])) {
    $list_name = $GLOBALS['vk_gtm_archive_list_name'];
    $list_id = $GLOBALS['vk_gtm_archive_list_id'];
} elseif (is_product_category() || is_product_taxonomy()) {
    $term = get_queried_object();
    if ($term && $term instanceof WP_Term) {
        $list_name = $term->name;
        $list_id = 'list_' . $term->slug;
    }
}
global $wp_query;
$base_offset = isset($GLOBALS['vk_gtm_item_index_offset']) ? (int)$GLOBALS['vk_gtm_item_index_offset'] : 0;
$item_index = $base_offset + (isset($wp_query->current_post) ? (int)$wp_query->current_post : 0);
$gtm_item = function_exists('vk_gtm_build_item') ? vk_gtm_build_item($product, 1, $item_index, $list_name, $list_id) : null;
?>

<div class="product-archive-card"<?php echo $gtm_item ? ' data-gtm-item="' . esc_attr(wp_json_encode($gtm_item)) . '"' : ''; ?>>
    <div class="product-archive-card__image-wrapper">
        <?php if ($is_on_sale) :
            $discount_percent = get_product_discount_percent($product);
            ?>
            <div class="product-archive-card__badge">
                -<?php echo esc_html($discount_percent); ?>%
            </div>
        <?php endif; ?>

        <!--        <button type="button" class="product-archive-card__wishlist js-add-to-favorites"-->
        <!--                aria-label="--><?php //echo esc_attr(__('Додати до обраного', 'ad-wp')); ?><!--">-->
        <!--            <img src="-->
        <?php //echo esc_url(get_template_directory_uri() . '/assets/img/wishlist.png'); ?><!--" alt=""-->
        <!--                 class="header__action-icon">-->
        <!--        </button>-->

        <div class="product-archive-card__image">
            <a href="<?php echo esc_url($product->get_permalink()); ?>" class="product-archive-card__image-link">
                <?php if ($main_image_id) : ?>
                    <?php echo wp_get_attachment_image($main_image_id, 'woocommerce_thumbnail', false, ['class' => 'product-archive-card__img product-archive-card__img--main', 'alt' => $product->get_name()]); ?>
                <?php else : ?>
                    <?php echo $product->get_image('woocommerce_thumbnail', ['class' => 'product-archive-card__img product-archive-card__img--main', 'alt' => $product->get_name()]); ?>
                <?php endif; ?>
                <?php if ($has_gallery_image && $gallery_first_image_id) : ?>
                    <?php echo wp_get_attachment_image($gallery_first_image_id, 'woocommerce_thumbnail', false, ['class' => 'product-archive-card__img product-archive-card__img--hover', 'alt' => $product->get_name()]); ?>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <div class="product-archive-card__content">
        <?php if (!empty($brands) && !empty($brands[0])) : ?>
            <div class="product-archive-card__brand">
                <?php echo esc_html($brands[0]->name); ?>
            </div>
        <?php endif; ?>

        <h3 class="product-archive-card__title">
            <a href="<?php echo esc_url($product->get_permalink()); ?>" class="product-archive-card__title-link">
                <?php echo esc_html($product->get_name()); ?>
            </a>
        </h3>

        <div class="product-archive-card__price">
            <?php
            if ($product->is_type('variable')) {
                $regular_price = $product->get_variation_regular_price('min');
                $sale_price = $product->get_variation_sale_price('min');
                $current_price = $product->get_variation_price('min');
            } else {
                $regular_price = $product->get_regular_price();
                $sale_price = $product->get_sale_price();
                $current_price = $product->get_price();
            }
            ?>
            <?php if ($is_on_sale && $sale_price !== '') : ?>
                <span class="product-archive-card__price-old">
                <?php echo wc_price($regular_price); ?>
            </span>
                <span class="product-archive-card__price-current">
                <?php echo wc_price($sale_price); ?>
            </span>
            <?php else : ?>
                <span class="product-archive-card__price-current">
                <?php echo wc_price($current_price); ?>
            </span>
            <?php endif; ?>
        </div>

        <div class="product-archive-card__availability">
            <?php if ($is_in_stock) : ?>
                <i class="fas fa-check-circle"></i>
                <span><?php _e('В наявності', 'ad-wp'); ?></span>
            <?php else : ?>
                <i class="not-in-stock fas fa-circle-xmark"></i>
                <span class="not-in-stock"><?php _e('Немає в наявності', 'ad-wp'); ?></span>
            <?php endif; ?>
        </div>

        <div class="product-archive-card__actions">
            <?php
            $quantity = isset($args['quantity']) ? (int)$args['quantity'] : 1;

            $classes = [
                    'button',
                    'product-archive-card__add-to-cart',
                    'btn',
                    'btn-outline',
            ];

            if ($product->supports('ajax_add_to_cart') && $product->is_purchasable() && $product->is_in_stock() && $product->is_type('simple')) {
                $classes[] = 'add_to_cart_button';
                $classes[] = 'ajax_add_to_cart';
            }

            $attributes = [
                    'data-quantity' => $quantity,
                    'data-product_id' => $product->get_id(),
                    'data-product_sku' => $product->get_sku(),
                    'aria-label' => $product->add_to_cart_description(),
                    'rel' => 'nofollow',
            ];


            if (!empty($args['attributes']) && is_array($args['attributes'])) {
                $attributes = array_merge($attributes, $args['attributes']);
            }

            $is_variable = $product->is_type('variable');
            $button_url = $is_variable ? $product->get_permalink() : $product->add_to_cart_url();
            $button_text = $is_variable ? esc_html__('Переглянути', 'ad-wp') : esc_html__('ДО КОШИКА', 'ad-wp');

            if (!$product->is_purchasable() || !$product->is_in_stock() || !$product->is_visible()) {
                $classes[] = 'disabled';
                $attributes['aria-disabled'] = 'true';
                $button_text = __('Немає в наявності', 'ad-wp');
            }

            echo apply_filters(
                    'woocommerce_loop_add_to_cart_link',
                    sprintf(
                            '<a href="%s" class="%s" %s>%s</a>',
                            esc_url($button_url),
                            esc_attr(implode(' ', $classes)),
                            wc_implode_html_attributes($attributes),
                            $button_text
                    ),
                    $product,
                    $args
            );
            ?>
        </div>
    </div>
</div>
