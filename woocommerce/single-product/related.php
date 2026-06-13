<?php
defined('ABSPATH') || exit;

if (empty($product) || !is_a($product, 'WC_Product')) {
    global $product;
}

if (empty($product) || !is_a($product, 'WC_Product')) {
    return;
}

$product_id      = (int) $product->get_id();
$brand_series    = vk_get_product_brand_series_terms($product_id);
$series_term     = $brand_series['series']   ?? null;
$brand_term      = $brand_series['brand']    ?? null;
$brands_taxonomy = $brand_series['taxonomy'] ?? null;

$brand_name  = $brand_term  && is_a($brand_term,  'WP_Term') ? $brand_term->name  : '';
$series_name = $series_term && is_a($series_term, 'WP_Term') ? $series_term->name : '';
$title_full      = trim($brand_name . ' ' . $series_name);
$title_full_html = '<span class="vk-series-name">' . esc_html($title_full) . '</span>';

$series_products = [];

if ($series_term && $brands_taxonomy) {
    // Find the deepest (most specific) category of the current product
    $cat_terms = get_the_terms($product_id, 'product_cat');
    $cat_term  = null;
    if ($cat_terms && ! is_wp_error($cat_terms)) {
        usort($cat_terms, fn($a, $b) =>
            count(get_ancestors($b->term_id, 'product_cat')) <=>
            count(get_ancestors($a->term_id, 'product_cat'))
        );
        $cat_term = $cat_terms[0];
    }

    $tax_query = [
        'relation' => 'AND',
        [
            'taxonomy' => $brands_taxonomy,
            'field'    => 'term_id',
            'terms'    => $series_term->term_id,
        ],
    ];
    if ($cat_term) {
        $tax_query[] = [
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => $cat_term->term_id,
            'operator' => 'NOT IN',
        ];
    }

    $related_query = new WP_Query([
        'post_type'      => 'product',
        'posts_per_page' => 5,
        'post__not_in'   => [$product_id],
        'tax_query'      => $tax_query,
    ]);
    if ($related_query->have_posts()) {
        $count = 0;
        while ($related_query->have_posts() && $count < 4) {
            $related_query->the_post();
            $p = wc_get_product(get_the_ID());
            if ($p && $p->is_visible()) {
                $series_products[] = $p;
                $count++;
            }
        }
        wp_reset_postdata();
    }
}

if (empty($series_products)) {
    return;
}
?>

<section id="vk-product-related" class="vk-product-section vk-product-section--related">
    <h2 class="vk-product-section__title">
        <?php echo wp_kses(
            sprintf(__('Інші товари серії %s', 'ad-wp'), $title_full_html),
            ['span' => ['class' => []]]
        ); ?>
    </h2>
    <div class="vk-product-series-grid">
        <?php
        foreach ($series_products as $series_product) {
            $GLOBALS['product'] = $series_product;
            show_template('loop-product-archive', ['product' => $series_product]);
        }
        $GLOBALS['product'] = $product;
        ?>
    </div>
</section>
