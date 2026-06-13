<?php
/**
 * Category Banner Card Template
 *
 * @var WP_Term $category
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!$category || !is_a($category, 'WP_Term')) {
    return;
}

$category_id = $category->term_id;
$category_name = $category->name;
$category_link = get_term_link($category_id, 'product_cat');
$category_count = $category->count;

$furniture_sets = get_field('furniture_sets', 'options') ?: [];
$discount_value = $furniture_sets['discount_value'] ?? '';
$discount_text  = $furniture_sets['discount_text'] ?? '';

$bg_1_raw = $furniture_sets['banner_left'] ?? '';
$bg_2_raw = $furniture_sets['banner_right'] ?? '';


$brands           = array();
$brands_taxonomy  = 'product_brand';
$all_brands_count = 0;

if ($brands_taxonomy && $category && !is_wp_error($category)) {

    $product_ids = get_posts(array(
        'post_type'      => 'product',
        'fields'         => 'ids',
        'posts_per_page' => -1,
        'tax_query'      => array(
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => $category->term_id,
            ),
        ),
    ));

    if (!empty($product_ids)) {
        $brands = get_terms(array(
            'taxonomy'   => $brands_taxonomy,
            'hide_empty' => true,
            'object_ids' => $product_ids,
        ));

        if (!is_wp_error($brands) && !empty($brands)) {
            $all_brands_count = count($brands);
            $brands           = array_slice($brands, 0, 12);
        }
    }
} else {

    $child_categories = get_terms(array(
        'taxonomy'   => 'product_cat',
        'parent'     => $category_id,
        'hide_empty' => false,
    ));

    if (!is_wp_error($child_categories)) {
        $all_brands_count = count($child_categories);
        $brands           = array_slice($child_categories, 0, 12);
        $brands_taxonomy  = 'product_cat';
    }
}

?>
<div class="category-card category-card--banner">
    <div class="category-card__image-wrapper category-card__image-wrapper--banner">
        <?php if ($category_count > 0) : ?>
            <div class="category-card__label category-card__label--mobile">
                <span class="category-card__label-number"><?php echo esc_html($category_count); ?>+</span>
                <span class="category-card__label-text"><?php _e('товарів', 'ad-wp'); ?></span>
            </div>
        <?php endif; ?>

        <a href="<?php echo esc_url($category_link); ?>" class="category-card__banner-images" aria-label="<?php echo esc_attr($category_name); ?>">
            <span class="category-card__banner-bg category-card__banner-bg--left" style="background-image: url('<?php echo esc_url( $bg_1_raw['url'] ); ?>');"></span>
            <span class="category-card__banner-bg category-card__banner-bg--right" style="background-image: url('<?php echo esc_url( $bg_2_raw['url'] ); ?>');"></span>

            <?php if ($discount_value !== '' || $discount_text !== '') : ?>
                <span class="category-card__banner-overlay">
                    <?php if ($discount_value !== '') : ?><p class="h3"><?php echo esc_html($discount_value); ?></p><?php endif; ?>
                    <?php if ($discount_text !== '') : ?><p><?php echo esc_html($discount_text); ?></p><?php endif; ?>
                </span>
            <?php endif; ?>
        </a>
    </div>

    <div class="category-card__content">
        <div class="category-card__content-inner">
            <?php if ($category_count > 0) : ?>
                <div class="category-card__label category-card__label--desktop">
                    <span class="category-card__label-number"><?php echo esc_html($category_count); ?>+</span>
                    <span class="category-card__label-text"><?php _e('товарів', 'ad-wp'); ?></span>
                </div>
            <?php endif; ?>

            <h3 class="category-card__title">
                <a href="<?php echo esc_url($category_link); ?>" class="category-card__title-link">
                    <?php echo esc_html($category_name); ?>
                </a>
            </h3>

            <?php if (!empty($brands) && !is_wp_error($brands)) : ?>
                <div class="category-card__series-wrapper">
                    <div class="category-card__series">
                        <?php foreach ($brands as $brand) : ?>
                            <?php
                            $brand_link = '#';
                            if ($brands_taxonomy === 'product_brand' && $brand->parent) {
                                $parent_brand = get_term($brand->parent, $brands_taxonomy);
                                if ($parent_brand && !is_wp_error($parent_brand) && function_exists('get_category_series_url')) {
                                    $brand_link = get_category_series_url($category, $brand);
                                }
                            }
                            if ($brand_link === '#' && $brands_taxonomy) {
                                $fallback = get_term_link($brand->term_id, $brands_taxonomy);
                                $brand_link = !is_wp_error($fallback) ? $fallback : '#';
                            }
                            ?>
                            <a href="<?php echo esc_url($brand_link); ?>" class="category-card__series-item">
                                <?php echo esc_html($brand->name); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($all_brands_count > 12) : ?>
                        <div class="category-card__series-more-wrapper">
                            <a href="<?php echo esc_url($category_link); ?>" class="category-card__series-more">
                                <?php printf(__('Всі серії (%s)', 'ad-wp'), esc_html($all_brands_count)); ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <a href="<?php echo esc_url($category_link); ?>" class="category-card__button btn btn-solid">
            <?php _e('ДО КАТЕГОРІЇ', 'ad-wp'); ?>
        </a>
    </div>
</div>

