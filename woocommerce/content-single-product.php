<?php
/**
 * The template for displaying product content in the single-product.php template
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/content-single-product.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.6.0
 */

defined('ABSPATH') || exit;

global $product;

/**
 * Hook: woocommerce_before_single_product.
 *
 * @hooked woocommerce_output_all_notices - 10
 */
do_action('woocommerce_before_single_product');

if (post_password_required()) {
    echo get_the_password_form(); // WPCS: XSS ok.
    return;
}
?>
<?php
if (function_exists('page_breadcrumbs')) {
    page_breadcrumbs();
}
?>
<div class="container">
    <?php
    $gtm_item = function_exists('vk_gtm_build_item') ? vk_gtm_build_item($product, 1, 0, 'Product Detail', 'list_product_detail') : null;
    ?>
    <div id="product-<?php the_ID(); ?>" <?php wc_product_class('', $product); ?><?php echo $gtm_item ? ' data-gtm-item="' . esc_attr(wp_json_encode($gtm_item)) . '"' : ''; ?>>

        <?php
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10);
        ?>

        <div class="vk-product-header">
            <div class="vk-product-header__left">
                <?php woocommerce_template_single_title(); ?>
                <?php wc_get_template('single-product/anchor-tabs.php', array('product' => $product)); ?>
            </div>
            <div class="vk-product-header__right">
                <div class="vk-summary-row__code">
                    <?php
                    $product_id = $product ? $product->get_id() : 0;
                    ?>
                    <span class="vk-summary-row__label"><?php esc_html_e('Код:', 'ad-wp'); ?></span>
                    <span class="vk-summary-row__value-code js-product-sku"><?php echo esc_html($product_id ?: __('N/A', 'woocommerce')); ?></span>
                </div>
                <?php woocommerce_template_single_rating(); ?>
            </div>
        </div>

        <section id="vk-product-about" class="vk-product-about">
            <div class="vk-product-about__gallery">
                <?php
                /**
                 * Hook: woocommerce_before_single_product_summary.
                 *
                 * @hooked woocommerce_show_product_sale_flash - 10
                 * @hooked woocommerce_show_product_images - 20
                 */
                do_action('woocommerce_before_single_product_summary');
                ?>
            </div>

            <div class="summary entry-summary">
                <?php
                $img_url = get_template_directory_uri() . '/assets/img';
                ?>
                <div class="vk-summary-row">
                    <div class="vk-summary-row__code">
                        <?php
                        $product_id = $product ? $product->get_id() : 0;
                        ?>
                        <span class="vk-summary-row__label"><?php esc_html_e('Код:', 'ad-wp'); ?></span>
                        <span class="vk-summary-row__value-code js-product-sku"><?php echo esc_html($product_id ?: __('N/A', 'woocommerce')); ?></span>
                    </div>
                    <div class="vk-summary-row__actions">
                        <?php do_action('vk_summary_row_before_actions'); ?>
                        <!--                        <button type="button" class="vk-summary-row__btn js-add-to-favorites"-->
                        <!--                                aria-label="-->
                        <?php //esc_attr_e('До улюблених', 'ad-wp'); ?><!--">-->
                        <!--                            <img src="-->
                        <?php //echo esc_url($img_url . '/wishlist.svg'); ?><!--" width="20" height="20" alt=""-->
                        <!--                                 aria-hidden="true">-->
                        <!--                            <span>-->
                        <?php //esc_html_e('До улюблених', 'ad-wp'); ?><!--</span>-->
                        <!--                        </button>-->
                        <!--                        <button type="button" class="vk-summary-row__btn js-compare-product"-->
                        <!--                                aria-label="-->
                        <?php //esc_attr_e('Порівняти товар', 'ad-wp'); ?><!--">-->
                        <!--                            <img src="-->
                        <?php //echo esc_url($img_url . '/balance-rounded.svg'); ?><!--" width="20" height="20"-->
                        <!--                                 alt="" aria-hidden="true">-->
                        <!--                            <span>-->
                        <?php //esc_html_e('Порівняти товар', 'ad-wp'); ?><!--</span>-->
                        <!--                        </button>-->
                        <button type="button" class="vk-summary-row__btn js-share-product"
                                aria-label="<?php esc_attr_e('Поділитися', 'ad-wp'); ?>">
                            <img src="<?php echo esc_url($img_url . '/share.svg'); ?>" width="20" height="20" alt=""
                                 aria-hidden="true">
                            <span><?php esc_html_e('Поділитися', 'ad-wp'); ?></span>
                        </button>
                        <?php do_action('vk_summary_row_after_actions'); ?>
                    </div>
                </div>
                <?php
                /**
                 * Hook: woocommerce_single_product_summary.
                 *
                 * @hooked woocommerce_template_single_rating - 10
                 * @hooked woocommerce_template_single_price - 10
                 * @hooked woocommerce_template_single_excerpt - 20
                 * @hooked woocommerce_template_single_add_to_cart - 30
                 * @hooked woocommerce_template_single_meta - 40
                 * @hooked woocommerce_template_single_sharing - 50
                 * @hooked WC_Structured_Data::generate_product_data() - 60
                 */
                do_action('woocommerce_single_product_summary');

                // Restore defaults for other contexts (defensive).
                add_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);
                add_action('woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10);
                ?>
            </div>
        </section>

        <?php
        // Explicit "constructor" sections below.
        ?>

        <div class="vk-product-sections">
            <?php
            wc_get_template('single-product/series.php', array('product' => $product));
            wc_get_template('single-product/specs.php', array('product' => $product));
            wc_get_template('single-product/reviews.php', array('product' => $product));
            wc_get_template('single-product/related.php', array('product' => $product));
            ?>
        </div>
    </div>
</div>

<?php
/* ── Sticky bar ── */
$_sb_img_id = $product->get_image_id();
$_sb_img_src = $_sb_img_id ? wp_get_attachment_image_url($_sb_img_id, [78, 78]) : wc_placeholder_img_src();
$_sb_img_alt = $_sb_img_id ? trim(wp_strip_all_tags(get_post_meta($_sb_img_id, '_wp_attachment_image_alt', true))) : '';

$_sb_has_sale = false;
$_sb_price_old = '';
$_sb_price_current = '';

if ($product->is_type('variable')) {
    $variations = $product->get_available_variations();
    $first_v = !empty($variations) ? $variations[0] : null;
    if ($first_v) {
        $_sb_has_sale = !empty($first_v['vk_savings']) && $first_v['vk_savings'] > 0;
        $_sb_price_old = !empty($first_v['vk_regular_price_html']) ? $first_v['vk_regular_price_html'] : '';
        $_sb_price_current = !empty($first_v['vk_sale_price_html']) ? $first_v['vk_sale_price_html'] : $_sb_price_old;
    }
} else {
    $r = (float)$product->get_regular_price();
    $s = (float)$product->get_sale_price();
    $_sb_has_sale = $s > 0 && $s < $r;
    $_sb_price_old = wc_price($r);
    $_sb_price_current = $_sb_has_sale ? wc_price($s) : $_sb_price_old;
}

$_sb_img_url = get_template_directory_uri() . '/assets/img';
$_sb_reviews_cnt = (int)$product->get_review_count();
$_sb_tabs = get_field('products_tabs', 'options') ?: [];
?>
<div id="vk-sticky-bar" class="vk-sticky-bar" aria-hidden="true">
    <div class="container">
        <div class="vk-sticky-bar__inner">
            <div class="vk-sticky-bar__left">
                <div class="vk-sticky-bar__thumb">
                    <img src="<?php echo esc_url($_sb_img_src); ?>" alt="<?php echo esc_attr($_sb_img_alt); ?>"
                         width="78" height="78" loading="lazy">
                </div>

                <div class="vk-sticky-bar__info">
                    <div class="vk-sticky-bar__name"><?php the_title(); ?></div>
                    <nav class="vk-sticky-bar__tabs" aria-label="<?php esc_attr_e('Навігація по товару', 'ad-wp'); ?>">
                        <a class="vk-sticky-bar__tab is-active"
                           href="#vk-product-about"><?php echo esc_html($_sb_tabs['about'] ?? ''); ?></a>
                        <a class="vk-sticky-bar__tab"
                           href="#vk-product-series"><?php echo esc_html($_sb_tabs['series'] ?? ''); ?></a>
                        <a class="vk-sticky-bar__tab"
                           href="#vk-product-similar"><?php echo esc_html($_sb_tabs['similar'] ?? ''); ?></a>
                        <a class="vk-sticky-bar__tab"
                           href="#vk-product-specs"><?php echo esc_html($_sb_tabs['specifications'] ?? ''); ?></a>
                        <a class="vk-sticky-bar__tab" href="#vk-product-reviews">
                            <?php echo esc_html($_sb_tabs['reviews'] ?? ''); ?> (<?php echo (int)$_sb_reviews_cnt; ?>)
                        </a>
                    </nav>
                </div>
            </div>
            <div class="vk-sticky-bar__actions">
                <div class="vk-sticky-bar__price-block-wrapper">
                    <div class="vk-sticky-bar__price-block <?php echo $_sb_has_sale ? 'has-sale' : ''; ?>">
                        <span class="vk-sticky-bar__price-old" <?php echo !$_sb_has_sale ? 'hidden' : ''; ?>><?php echo wp_kses_post($_sb_price_old); ?></span>
                        <span class="vk-sticky-bar__price-current"><?php echo wp_kses_post($_sb_price_current); ?></span>
                    </div>
                    <button type="button" class="btn btn-solid vk-sticky-bar__buy js-sticky-buy">
                        <img src="<?php echo esc_url($_sb_img_url . '/buy.svg'); ?>" width="16" height="16" alt=""
                             aria-hidden="true">
                        <span><?php esc_html_e('КУПИТИ', 'ad-wp'); ?></span>
                    </button>
                </div>
                <div class="vk-sticky-bar__icons">
                    <!--                    <button type="button" class="vk-sticky-bar__icon-btn js-add-to-favorites" aria-label="-->
                    <?php //esc_attr_e( 'До улюблених', 'ad-wp' ); ?><!--">-->
                    <!--                        <img src="-->
                    <?php //echo esc_url( $_sb_img_url . '/wishlist_gray.svg' ); ?><!--" alt="" aria-hidden="true">-->
                    <!--                    </button>-->
                    <!--                    <button type="button" class="vk-sticky-bar__icon-btn js-compare-product" aria-label="-->
                    <?php //esc_attr_e( 'Порівняти', 'ad-wp' ); ?><!--">-->
                    <!--                        <img src="-->
                    <?php //echo esc_url( $_sb_img_url . '/compare.svg' ); ?><!--" alt="" aria-hidden="true">-->
                    <!--                    </button>-->
                    <button type="button" class="vk-sticky-bar__icon-btn js-share-product"
                            aria-label="<?php esc_attr_e('Поділитися', 'ad-wp'); ?>">
                        <img src="<?php echo esc_url($_sb_img_url . '/share_gray.svg'); ?>" alt="" aria-hidden="true">
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

<?php do_action('woocommerce_after_single_product'); ?>
