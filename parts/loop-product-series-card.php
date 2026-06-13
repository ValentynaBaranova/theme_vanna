<?php
/**
 * Series showcase product card
 *
 * @var WC_Product $product
 */

defined('ABSPATH') || exit;

if (empty($product) || !is_a($product, 'WC_Product')) {
    global $product;
}
if (!$product) {
    return;
}

$img_url = get_template_directory_uri() . '/assets/img';

$img_id  = $product->get_image_id();
$img_src = $img_id
    ? wp_get_attachment_image_url($img_id, 'woocommerce_thumbnail')
    : wc_placeholder_img_src('woocommerce_thumbnail');

$price_html = '';
if ($product->is_type('variable')) {
    /** @var WC_Product_Variable $product */
    $variations  = $product->get_available_variations();
    $first_price = null;
    foreach ($variations as $v) {
        $vp = wc_get_product($v['variation_id']);
        if ($vp) {
            $sale = $vp->get_sale_price();
            $reg  = $vp->get_regular_price();
            $first_price = $sale ?: $reg;
            break;
        }
    }
    if ($first_price !== null) {
        $price_html = wc_price($first_price);
    } else {
        $price_html = $product->get_price_html();
    }
} else {
    $sale = $product->get_sale_price();
    $reg  = $product->get_regular_price();
    $price_html = wc_price($sale ?: $reg);
}

$permalink = get_permalink($product->get_id());
$name      = $product->get_name();
?>
<article class="vk-series-card">
    <a href="<?php echo esc_url($permalink); ?>" class="vk-series-card__img-wrap" tabindex="-1" aria-hidden="true">
        <img src="<?php echo esc_url($img_src); ?>"
             alt="<?php echo esc_attr($name); ?>"
             width="124" height="124"
             loading="lazy">
    </a>
    <div class="vk-series-card__body">
        <div class="vk-series-card__content">
            <a href="<?php echo esc_url($permalink); ?>" class="vk-series-card__name">
                <?php echo esc_html($name); ?>
            </a>
            <div class="vk-series-card__price"><?php echo $price_html; ?></div>
        </div>
        <a href="<?php echo esc_url($permalink); ?>" class="btn btn-outline btn--arrow vk-series-card__btn">
            <?php echo esc_html__('Переглянути', 'ad-wp'); ?>
            <img class="icon-arrow" src="<?php echo esc_url($img_url . '/arrow.png'); ?>" width="16" height="16" alt="" aria-hidden="true">
        </a>
    </div>
</article>
