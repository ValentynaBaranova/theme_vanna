<?php
/**
 * Search Results Template
 */


$total = vk_get_flrt_total_for_current_page();
$text = vk_get_found_products_text($total);

get_header(); ?>

<!-- BEGIN of main content -->
<div class="page-content">
    <div class="search-results_wrapper">
        <div class="container">
            <?php if (have_posts()) : ?>
                <h2 class="search-results_wrapper__title">
                    <?php
                    printf(
                            esc_html__('Результати пошуку: "%s"', 'ad-wp'),
                            esc_html(get_search_query())
                    );
                    ?>
                </h2>

                <?php if (class_exists('WooCommerce')) : ?>
                    <?php
                    $has_products = false;
                    $has_posts = false;
                    $product_count = 0;
                    while (have_posts()) : the_post();
                        if (get_post_type() === 'product') {
                            $has_products = true;
                            $product_count++;
                        } else {
                            $has_posts = true;
                        }
                    endwhile;
                    rewind_posts();
                    ?>
                    <?php if ($has_products) : ?>
                        <?php
                        global $wp_query;
                        if (function_exists('wc_set_loop_prop')) {
                            wc_set_loop_prop('is_search', true);
                            wc_set_loop_prop('is_paginated', true);
                            wc_set_loop_prop('total', (int)$product_count);
                            wc_set_loop_prop('total_pages', isset($wp_query->max_num_pages) ? (int)$wp_query->max_num_pages : 1);
                            wc_set_loop_prop('per_page', (int)get_query_var('posts_per_page'));
                            wc_set_loop_prop('current_page', max(1, (int)get_query_var('paged')));
                        }
                        ?>
                        <div class="adwp-products-archive__layout">
                            <aside class="adwp-products-archive__filters">
                                <?php echo do_shortcode('[fe_widget title="Фільтри"]'); ?>
                            </aside>

                            <section class="adwp-products-archive__results">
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
                                    <div class="search-results_wrapper__grid products-grid">
                                        <span class="js-result-count-data" data-text="<?php echo esc_attr($text); ?>"
                                              hidden></span>
                                        <?php while (have_posts()) : the_post(); ?>
                                            <?php
                                            if (get_post_type() === 'product') {
                                                $product = wc_get_product(get_the_ID());
                                                if ($product) {
                                                    show_template('loop-product-archive', ['product' => $product]);
                                                }
                                            }
                                            ?>
                                        <?php endwhile; ?>
                                    </div>
                                    <?php woocommerce_pagination(); ?>
                                </div>
                            </section>
                        </div>
                    <?php else : ?>
                        <div class="search-results_wrapper__list no-results">
                            <?php while (have_posts()) : the_post(); ?>
                                <article class="search-results_wrapper__item">
                                    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                                    <?php the_excerpt(); ?>
                                </article>
                            <?php endwhile; ?>
                        </div>
                    <?php endif; ?>
                <?php else : ?>
                    <div class="search-results_wrapper__list">
                        <?php while (have_posts()) : the_post(); ?>
                            <article class="search-results_wrapper__item">
                                <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                                <?php the_excerpt(); ?>
                            </article>
                        <?php endwhile; ?>
                    </div>

                    <?php
                    the_posts_pagination(array(
                            'mid_size' => 2,
                            'prev_text' => __('← Попередня', 'ad-wp'),
                            'next_text' => __('Наступна →', 'ad-wp'),
                    ));
                    ?>
                <?php endif; ?>
            <?php else : ?>
                <h2 class="search-results_wrapper__title">
                    <?php
                    printf(
                            esc_html__('Результати пошуку: "%s"', 'ad-wp'),
                            esc_html(get_search_query())
                    );
                    ?>
                </h2>
                <p class="search-results_wrapper__text">
                    <?php _e('Знайдено 0 товарів. Спробуйте змінити запит або перегляньте запропоновані товари', 'ad-wp'); ?>
                </p>
                <?php if (class_exists('WooCommerce')) : ?>
                    <?php
                    $suggested_products = wc_get_products(array(
                            'limit' => 4,
                            'status' => 'publish',
                            'orderby' => 'popularity',
                            'order' => 'DESC',
                    ));
                    ?>
                    <?php if (!empty($suggested_products)) : ?>
                        <h3 class="search-results_wrapper__subtitle">
                            <?php _e('Вам може сподобатись', 'ad-wp'); ?>
                        </h3>
                        <div class="search-results_wrapper__grid">
                            <?php foreach ($suggested_products as $product) : ?>
                                <?php
                                if ($product) {
                                    show_template('loop-product-archive', ['product' => $product]);
                                }
                                ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<!-- END of main content -->

<?php get_footer(); ?>
