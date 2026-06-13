<?php
/**
 * Anchor tabs under product title.
 *
 * Available variables:
 * @var WC_Product $product
 */

defined('ABSPATH') || exit;

$current_product = (isset($product) && is_a($product, 'WC_Product')) ? $product : null;

if (!$current_product) {
    global $product;
    if (isset($product) && is_a($product, 'WC_Product')) {
        $current_product = $product;
    }
}

if (!$current_product) {
    return;
}

$reviews_count = (int) $current_product->get_review_count();
$tabs = get_field('products_tabs', 'options') ?: [];
$tab_about   = $tabs['about'] ?? '';
$tab_series  = $tabs['series'] ?? '';
$tab_specs   = $tabs['specifications'] ?? '';
$tab_reviews = $tabs['reviews'] ?? '';
$tab_similar = $tabs['similar'] ?? '';
?>

<nav class="vk-product-tabs" aria-label="<?php echo esc_attr__('Навігація по товару', 'ad-wp'); ?>">
    <a class="vk-product-tabs__link is-active" href="#vk-product-about"><?php echo esc_html($tab_about); ?></a>
    <a class="vk-product-tabs__link" href="#vk-product-series"><?php echo esc_html($tab_series); ?></a>
    <a class="vk-product-tabs__link" href="#vk-product-similar"><?php echo esc_html($tab_similar); ?></a>
    <a class="vk-product-tabs__link" href="#vk-product-specs"><?php echo esc_html($tab_specs); ?></a>
    <a class="vk-product-tabs__link" href="#vk-product-reviews">
        <?php echo esc_html($tab_reviews); ?> (<?php echo (int) $reviews_count; ?>)
    </a>
</nav>

