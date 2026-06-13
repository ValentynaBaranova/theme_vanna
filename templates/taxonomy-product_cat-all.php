<?php
/**
 * Template for top-level product category page.
 */

get_header();

$parent_category = $category;

while ($parent_category && $parent_category->parent) {
    $parent_category = get_term($parent_category->parent, 'product_cat');
}
$children = get_terms([
        'taxonomy' => 'product_cat',
        'parent' => $parent_category->term_id,
        'hide_empty' => false
]);

$furniture_set_child = null;
foreach ($children as $child_term) {
    if (get_field('furniture_set', $child_term)) {
        $furniture_set_child = $child_term;
        break;
    }
}

$seo_information = get_field('seo_information', 'product_cat_' . $parent_category->term_id);
$category_seo_title = $seo_information['seo_title'] ?? '';
$category_seo_text = $seo_information['seo_text'] ?? '';

if (function_exists('page_breadcrumbs')) {
    page_breadcrumbs();
}
?>

<!-- BEGIN of main content -->
<div class="page-content">
    <?php if (class_exists('WooCommerce')) : ?>
        <section class="categories-section-wrapper">
            <div class="container">
                <h1><?php esc_html_e('Категорії', 'ad-wp'); ?></h1>
                <div class="categories-section__grid">
                    <?php
                    if ($parent_category && !is_wp_error($parent_category)) :
                        $grid_term_args = array(
                                'taxonomy' => 'product_cat',
                                'parent' => $parent_category->term_id,
                                'hide_empty' => true,
                                'orderby' => 'menu_order',
                                'order' => 'ASC',
                        );
                        if ($furniture_set_child) {
                            $grid_term_args['exclude'] = array((int)$furniture_set_child->term_id);
                        }
                        $categories = get_terms($grid_term_args);

                        if (!empty($categories) && !is_wp_error($categories)) :
                            foreach ($categories as $category) :
                                show_template('loop-category', ['category' => $category]);
                            endforeach;
                        endif;
                    endif;
                    ?>
                </div>

                <?php if ($furniture_set_child && $furniture_set_child->count > 0) : ?>
                    <div class="categories-section__single">
                        <?php show_template('loop-category-banner', ['category' => $furniture_set_child]); ?>
                    </div>
                <?php endif; ?>

                <div class="seo-content-wrapper">
                    <?php if (!empty($category_seo_title)) : ?>
                        <h2 class="seo__title">
                            <?php echo esc_html($category_seo_title); ?>
                        </h2>
                    <?php endif; ?>
                    <?php if (!empty($category_seo_text)) : ?>
                        <div class="seo-section__content">
                            <?php echo wp_kses_post($category_seo_text); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>
<!-- END of main content -->

<?php get_footer(); ?>
