<?php
/**
 * Template for product category
 *
 * @var WP_Term $category
 * @var string $series_archive
 */

get_header();

$term = ($category && is_a($category, 'WP_Term')) ? $category : get_queried_object();
$term_id = ($term && is_a($term, 'WP_Term')) ? (int)$term->term_id : 0;

$front_page_id = (int)get_option('page_on_front');
$hero_section = $front_page_id ? get_field('hero_section', $front_page_id) : get_field('hero_section');

$additional_information = $term_id ? get_field('additional_information', 'product_cat_' . $term_id) : null;
$term_bg_url = $additional_information['background'] ?? '';
$background_image = $term_bg_url ?: ($hero_section['background_image'] ?? '');

$page_title = ($term && is_a($term, 'WP_Term')) ? $term->name : '';
$page_page_subtitle = ($term && is_a($term, 'WP_Term')) ? wp_strip_all_tags((string)$term->description) : '';
$info_notices_icon = $hero_section['info_notices_icon'] ?? '';
$info_notices_text = $hero_section['info_notices_text'] ?? '';
$discount_notices = $hero_section['discount_notices'] ?? '';
$discount_notices_value = $hero_section['discount_notices_value'] ?? '';


$brands_taxonomy = 'product_brand';

$series_items = array();


$child_series = get_terms(array(
        'taxonomy' => $brands_taxonomy,
        'hide_empty' => true,
        'parent' => 0,
        'orderby' => 'menu_order',
));

foreach ($child_series as $series) {

    $products = get_posts(array(
            'post_type' => 'product',
            'fields' => 'ids',
            'posts_per_page' => 1,
            'tax_query' => array(
                    array(
                            'taxonomy' => 'product_cat',
                            'field' => 'term_id',
                            'terms' => $category->term_id,
                    ),
                    array(
                            'taxonomy' => $brands_taxonomy,
                            'field' => 'term_id',
                            'terms' => $series->term_id,
                    ),
            ),
    ));

    if (!empty($products)) {
        $series_items[] = array(
                'series' => $series
        );
    }
}

if ($term_id && !empty($series_items) && function_exists('get_field')) {
    $series_categories_order = get_field('series_categories', 'product_cat_' . $term_id);
    if (!empty($series_categories_order) && is_array($series_categories_order)) {
        $by_series_id = array();
        foreach ($series_items as $item) {
            if (!empty($item['series']) && is_a($item['series'], 'WP_Term')) {
                $by_series_id[(int) $item['series']->term_id] = $item;
            }
        }
        $ordered_items = array();
        foreach ($series_categories_order as $ordered_term) {
            $tid = is_object($ordered_term) && isset($ordered_term->term_id)
                    ? (int) $ordered_term->term_id
                    : (int) $ordered_term;
            if ($tid && isset($by_series_id[$tid])) {
                $ordered_items[] = $by_series_id[$tid];
                unset($by_series_id[$tid]);
            }
        }
        foreach ($by_series_id as $remaining) {
            $ordered_items[] = $remaining;
        }
        $series_items = $ordered_items;
    }
}


if (function_exists('page_breadcrumbs')) {
    page_breadcrumbs();
}

?>

<!-- BEGIN of main content -->
<div class="page-content">
    <div class="series-wrapper">
        <section class="hero container">
            <div class="hero__inner" <?php if (!empty($background_image)) : bg($background_image, 'full_hd'); endif; ?>>
                <div class="hero__content">
                    <div class="hero__text">
                        <?php if (!empty($page_title)) : ?>
                            <h1><?php echo esc_html($page_title); ?></h1>
                        <?php endif; ?>
                        <?php if (!empty($page_page_subtitle)) : ?>
                            <p class="sub_title"><?php echo esc_html($page_page_subtitle); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="hero__notices-wrapper hero__notices-wrapper--desktop">
                        <?php if (!empty($info_notices_text) || !empty($info_notices_icon)) : ?>
                            <div class="hero__notices">
                                <div class="hero__notice">
                                    <?php if (!empty($info_notices_icon)) : ?>
                                        <div class="hero__notice-icon">
                                            <?php display_svg($info_notices_icon, 'hero__notice-icon-img', 'medium'); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($info_notices_text)) : ?>
                                        <div class="hero__notice-text">
                                            <?php echo wp_kses_post($info_notices_text); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>


                        <div class="hero__discount">

                            <?php if (!empty($discount_notices_value)) : ?>
                                <p class="discount-value"><?php echo wp_kses_post($discount_notices_value); ?></p>
                            <?php endif; ?>


                            <?php if (!empty($discount_notices)) : ?>
                                <?php echo wp_kses_post($discount_notices); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <?php if (!empty($info_notices_text) || !empty($info_notices_icon) || !empty($discount_notices)) : ?>
            <div class="hero__notices-wrapper hero__notices-wrapper--mobile">
                <?php if (!empty($info_notices_text) || !empty($info_notices_icon)) : ?>
                    <div class="hero__notices">
                        <div class="hero__notice">
                            <?php if (!empty($info_notices_icon)) : ?>
                                <div class="hero__notice-icon">
                                    <?php display_svg($info_notices_icon, 'hero__notice-icon-img', 'medium'); ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($info_notices_text)) : ?>
                                <div class="hero__notice-text">
                                    <?php echo wp_kses_post($info_notices_text); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="hero__discount">

                    <?php if (!empty($discount_notices_value)) : ?>
                        <p class="discount-value"><?php echo wp_kses_post($discount_notices_value); ?></p>
                    <?php endif; ?>


                    <?php if (!empty($discount_notices)) : ?>
                        <?php echo wp_kses_post($discount_notices); ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <section class="series-section container">
            <h2 class="section__title"><?php _e('Доступні серії', 'ad-wp'); ?></h2>
            <?php if (!empty($series_items)) : ?>
                <div class="series-section__grid">
                    <?php foreach ($series_items as $item) : ?>
                        <?php
                        $series_term = $item['series'];
                        $category_term = ($category && is_a($category, 'WP_Term')) ? $category : null;
                        $series_image_id = vk_get_series_image_attachment_for_category($series_term, $category_term);

                        $series_image = $series_image_id ? wp_get_attachment_image_url($series_image_id, 'medium_large') : '';
                        if (!$series_image) {
                            $series_image = function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src('medium') : '';
                        }
                        $series_link = function_exists('get_category_series_url')
                                ? get_category_series_url($category, $series_term)
                                : '#';
                        ?>
                        <article class="series-card">
                            <a href="<?php echo esc_url($series_link); ?>" class="series-card__image-link">
                                <?php if ($series_image) : ?>
                                    <img src="<?php echo esc_url($series_image); ?>"
                                         alt="<?php echo esc_attr($series_term->name); ?>" class="series-card__image">
                                <?php endif; ?>
                            </a>
                            <div class="series-card__content">
                                <h3 class="series-card__title">
                                    <a href="<?php echo esc_url($series_link); ?>" class="series-card__title-link">
                                        <?php echo esc_html($series_term->name); ?>
                                    </a>
                                </h3>
                                <a href="<?php echo esc_url($series_link); ?>"
                                   class="series-card__link  btn btn--arrow">
                                    <span><?php _e('Переглянути товари', 'ad-wp'); ?></span>
                                    <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/arrow.png'); ?>"
                                         alt="" class="icon-arrow">
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>
</div>
<!-- END of main content -->

<?php get_footer(); ?>
