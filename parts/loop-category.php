<?php
/**
 * Category Card Template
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
$category_image_id = get_term_meta($category_id, 'thumbnail_id', true);
$category_image = $category_image_id ? wp_get_attachment_image_url($category_image_id, 'medium_large') : '';

$brands = array();
$brands_taxonomy = 'product_brand';
$all_brands_count = 0;

if ($category && !is_wp_error($category)) {

    $product_ids = get_posts(array(
            'post_type' => 'product',
            'fields' => 'ids',
            'posts_per_page' => -1,
            'tax_query' => array(
                    array(
                            'taxonomy' => 'product_cat',
                            'field' => 'term_id',
                            'terms' => $category->term_id,
                    ),
            ),
    ));

    if (!empty($product_ids)) {
        $series = get_terms(array(
                'taxonomy' => $brands_taxonomy,
                'hide_empty' => true,
                'object_ids' => $product_ids,
        ));

        if (!is_wp_error($series) && !empty($series)) {
            $series = array_filter($series, function ($term) {
                return $term->parent == 0;
            });

            $all_brands_count = count($series);
            $series = array_slice($series, 0, 6);
        }
    }
}
?>

<div class="category-card">
    <div class="category-card__image-wrapper">
        <?php if ($category_count > 0) : ?>
            <div class="category-card__label category-card__label--mobile">
                <span class="category-card__label-number"><?php echo esc_html($category_count); ?>+</span>
                <span class="category-card__label-text"><?php _e('товарів', 'ad-wp'); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($category_image) : ?>
            <div class="category-card__image">
                <a href="<?php echo esc_url($category_link); ?>" class="category-card__image-link">
                    <img src="<?php echo esc_url($category_image); ?>" alt="<?php echo esc_attr($category_name); ?>"
                         class="category-card__img">
                </a>
            </div>
        <?php endif; ?>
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

            <?php if (!empty($series) && !is_wp_error($series)) : ?>
                <div class="category-card__series-wrapper">
                    <div class="category-card__series">
                        <?php
                        foreach ($series as $series_item) : ?>
                            <?php
                            $brand_link = '#';

                            if (function_exists('get_category_series_url')) {
                                $brand_link = get_category_series_url($category, $series_item);
                            }

                            if ($brand_link === '#' && $brands_taxonomy) {
                                $fallback = get_term_link($series_item->term_id, $brands_taxonomy);
                                $brand_link = !is_wp_error($fallback) ? $fallback : '#';
                            }
                            ?>
                            <a href="<?php echo esc_url($brand_link); ?>" class="category-card__series-item">
                                <?php echo esc_html($series_item->name); ?>
                            </a>
                        <?php
                        endforeach; ?>
                    </div>
                    <?php if ($all_brands_count > 6) :

                        $all_series_link = function_exists('get_category_all_series_url') ? get_category_all_series_url($category) : esc_url($category_link);

                        if (!$all_series_link) {
                            $all_series_link = esc_url($category_link);
                        }

                        ?>
                        <div class="category-card__series-more-wrapper">
                            <a href="<?php echo $all_series_link; ?>" class="category-card__series-more">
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
