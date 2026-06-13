<?php
get_header();

$term = get_queried_object();
$taxonomy = $term->taxonomy;

if ($term instanceof WP_Term) {
    $page_title = $term->name;
    $page_subtitle = wp_strip_all_tags($term->description);
    $term_id = (int)$term->term_id;
} else {
    $page_title = '';
    $page_subtitle = '';
    $term_id = 0;
}

$front_page_id = get_option('page_on_front');
$hero_section = $front_page_id ? (array)get_field('hero_section', $front_page_id) : [];

$info_notices_icon = $hero_section['info_notices_icon'] ?? '';
$info_notices_text = $hero_section['info_notices_text'] ?? '';
$discount_notices = $hero_section['discount_notices'] ?? '';
$discount_notices_value = $hero_section['discount_notices_value'] ?? '';

$seo = $term_id ? (array)get_field('seo_information', $taxonomy . '_' . $term_id) : [];
$seo_title = $seo['seo_title'] ?? '';
$seo_text = $seo['seo_text'] ?? '';
$background = $seo['background'] ?? '';

$fallback_hero_image = get_field('fallback_hero_image', 'option');

if (empty($background)) {
    $background = $fallback_hero_image ?? '';
}

$price_table = get_field('price_table_settings', 'option');
$price_table_title = $price_table['title'] ?? '';
$clusters = $price_table['price_clusters'] ?? [];

$col1 = $price_table['col_cluster'] ?? '';
$col2 = $price_table['col_juventa'] ?? '';
$col3 = $price_table['col_competitors'] ?? '';
$col4 = $price_table['col_economy'] ?? '';

$total = vk_get_flrt_total_for_current_page();
$text = vk_get_found_products_text($total);

if (function_exists('page_breadcrumbs')) {
    page_breadcrumbs();
}
?>

<div class="page-content">
    <div class="container">

        <div class="adwp-products-archive">
            <div class="adwp-products-archive__layout">
                <aside class="adwp-products-archive__filters">
                    <?php echo do_shortcode('[fe_widget show_selected="yes" title="Фільтри" ]'); ?>
                </aside>

                <section class="adwp-products-archive__results series-wrapper">
                    <section class="hero">
                        <div class="hero__inner" <?php if (!empty($background)) : bg($background, 'full_hd'); endif; ?>>
                            <div class="hero__content">
                                <div class="hero__text">
                                    <?php if (!empty($page_title)) : ?>
                                        <h1><?php echo esc_html($page_title); ?></h1>
                                    <?php endif; ?>
                                    <?php if (!empty($page_subtitle)) : ?>
                                        <p class="sub_title"><?php echo esc_html($page_subtitle); ?></p>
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

                    <?php if (woocommerce_product_loop()) : ?>
                        <?php if (function_exists('wc_print_notices')) : ?>
                            <?php wc_print_notices(); ?>
                        <?php endif; ?>

                        <?php if ($taxonomy !== 'product_brand') : ?>

                            <div class="category-info">
                                <div class="category-info__seo">
                                    <div class="seo-section">
                                        <?php if (!empty($seo_title)) : ?>
                                            <h2 class="seo__title">
                                                <?php echo esc_html($seo_title); ?>
                                            </h2>
                                        <?php endif; ?>
                                        <?php if (!empty($seo_text)) : ?>
                                            <div class="seo-section__content">
                                                <?php echo wp_kses_post($seo_text); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if (!empty($price_table) && !empty($clusters)) : ?>
                                    <div class="category-info__compare">
                                        <?php if (!empty($price_table_title)) : ?>
                                            <p class="category-info__compare-title"><?php echo esc_html($price_table_title); ?></p>
                                        <?php endif; ?>
                                        <div class="category-info__table-wrap">
                                            <table class="category-info__table">
                                                <thead>
                                                <tr>
                                                    <th><?php echo esc_html($col1); ?></th>
                                                    <th><?php echo esc_html($col2); ?></th>
                                                    <th><?php echo esc_html($col3); ?></th>
                                                    <th><?php echo esc_html($col4); ?></th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                <?php foreach ($clusters as $cluster_term) :
                                                    $term_obj = is_object($cluster_term) ? $cluster_term : get_term($cluster_term, 'price_cluster');
                                                    if (!$term_obj || is_wp_error($term_obj)) continue;
                                                    $juventa = get_field('juventa_range', 'price_cluster_' . $term_obj->term_id);
                                                    $competitors = get_field('competitors_price_range', 'price_cluster_' . $term_obj->term_id);
                                                    $economy = get_field('economy', 'price_cluster_' . $term_obj->term_id);
                                                    $cluster_name = explode('(', $term_obj->name)[0];
                                                    ?>
                                                    <tr>
                                                        <td><?php echo esc_html(trim($cluster_name)); ?></td>
                                                        <td><?php echo esc_html($juventa); ?></td>
                                                        <td><?php echo esc_html($competitors); ?></td>
                                                        <td class="category-info__table-economy"><?php echo esc_html($economy); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                        <?php endif; ?>

                        <div class="brand-series-products">
                            <div class="brand-series-products__header">
                                <div class="brand-series-products__header-left">
                                    <p class="woocommerce-result-count" role="alert" aria-relevant="all">
                                        <?php echo esc_html($text); ?>
                                    </p>
                                    <?php echo do_shortcode('[fe_chips reset="yes"]'); ?>

                                    <div class="filters-button-wrap">
                                        <?php echo do_shortcode('[fe_open_button title="Фільтри" ]'); ?>
                                    </div>
                                </div>
                                <?php echo do_shortcode('[fe_sort id="2"]'); ?>
                            </div>


                            <div id="products-grid">

                                <div class="brand-series-products__grid products-grid">
                                    <span class="js-result-count-data" data-text="<?php echo esc_attr($text); ?>"
                                          hidden></span>

                                    <?php while (have_posts()) : the_post(); ?>
                                        <?php show_template('loop-product-archive'); ?>
                                    <?php endwhile; ?>
                                </div>

                                <?php

                                global $wp_query;
                                $query_vars = $wp_query->query_vars;
                                $current_page = max(
                                    1,
                                    absint(get_query_var('paged')),
                                    absint(get_query_var('page'))
                                );
                                $max_pages = $wp_query->max_num_pages;

                                if ($current_page < $max_pages) :
                                    ?>
                                    <div class="load-more-wrapper">
                                        <button id="vk-load-more" class="load-more-btn"
                                                data-query="<?php echo esc_attr(wp_json_encode($query_vars)); ?>"
                                                data-current-page="<?php echo $current_page; ?>"
                                                data-max-pages="<?php echo $max_pages; ?>">
                                            <svg width="28" height="29" viewBox="0 0 28 29" fill="none"
                                                 xmlns="http://www.w3.org/2000/svg">
                                                <path d="M26.7802 16.7845C26.5261 16.7091 26.2524 16.7377 26.0193 16.8639C25.7863 16.9902 25.6128 17.2038 25.5371 17.4578C22.5864 27.6149 8.43704 29.0865 3.48188 19.7452C-3.00345 7.14707 13.2843 -4.32407 22.9607 6.01622L19.2724 5.77474C19.141 5.76429 19.0087 5.78029 18.8836 5.82181C18.7584 5.86332 18.6429 5.92951 18.5437 6.01645C18.4446 6.1034 18.3639 6.20934 18.3064 6.32801C18.2489 6.44668 18.2157 6.57567 18.2089 6.70736C18.1917 6.97204 18.2802 7.23276 18.4551 7.43218C18.63 7.63161 18.8769 7.75342 19.1416 7.77084L25.0146 8.15463C25.161 8.15832 25.3066 8.13085 25.4417 8.07404C25.5768 8.01722 25.6982 7.93236 25.7981 7.82508C25.8979 7.71779 25.9737 7.59052 26.0207 7.4517C26.0676 7.31288 26.0845 7.16568 26.0702 7.01984L25.2656 1.18973C25.2248 0.931062 25.0842 0.698711 24.8739 0.542617C24.6637 0.386523 24.4006 0.319147 24.1412 0.35497C23.8818 0.390793 23.6468 0.526955 23.4867 0.734191C23.3266 0.941427 23.2543 1.20319 23.2851 1.46323L23.6113 3.82828C22.0262 2.33791 20.1152 1.23799 18.0302 0.616001C6.19801 -2.9763 -4.22277 9.85274 1.72323 20.6977C3.50275 23.9506 6.49497 26.3692 10.0488 27.4271C13.6026 28.485 17.4303 28.0965 20.6992 26.3463C22.3191 25.4753 23.7501 24.2916 24.9094 22.8638C26.0687 21.436 26.9333 19.7924 27.4531 18.0281C27.4906 17.9023 27.503 17.7703 27.4895 17.6396C27.476 17.509 27.4369 17.3823 27.3744 17.2668C27.3119 17.1513 27.2273 17.0493 27.1253 16.9665C27.0234 16.8837 26.9061 16.8219 26.7802 16.7845Z"
                                                      fill="#353535"/>
                                            </svg>
                                            <span>
                                            <?php _e('Завантажити ще', 'ad-wp') ?>
                                        </span>
                                        </button>
                                    </div>
                                <?php endif; ?>
                                <?php woocommerce_pagination(); ?>
                            </div>
                        </div>

                    <?php else : ?>
                        <?php wc_get_template('loop/no-products-found.php'); ?>
                    <?php endif; ?>

                </section>
            </div>
        </div>
    </div>
</div>

<?php get_footer(); ?>
