<?php
add_action('after_setup_theme', function () {
    load_theme_textdomain('ad-wp', get_stylesheet_directory() . '/languages');
});

// ACF Pro Options Page
if (function_exists('acf_add_options_page')) {
    acf_add_options_page([
        'page_title' => __('Theme General Settings', 'ad-wp'),
        'menu_title' => __('Theme Settings', 'ad-wp'),
        'menu_slug' => 'theme-general-settings',
        'capability' => 'edit_posts',
        'redirect' => false
    ]);
}

if (!is_admin()) {
    // Replace @year with the current year
    add_filter(
        'acf/load_value/name=copyright',
        function ($value) {
            return str_replace('@year', date('Y'), $value);
        }
    );
}

add_theme_support('title-tag');

// Add widget support shortcodes
add_filter('widget_text', 'do_shortcode');

// Support for Featured Images
add_theme_support('post-thumbnails');

// Custom Logo
add_theme_support(
    'custom-logo',
    [
        'height' => '150',
        'flex-height' => true,
        'flex-width' => true,
    ]
);

// Add HTML5 elements
add_theme_support(
    'html5',
    [
        'comment-list',
        'search-form',
        'comment-form',
        'gallery',
        'caption',
        'script',
        'style'
    ]
);

// Custom media library's image sizes
add_image_size('full_hd', 1920, 0, ['center', 'center']);
add_image_size('large_high', 1024, 0, false);

add_action('init', function () {
    // Register Navigation Menu
    register_nav_menus([
        'header-menu' => __('Header Menu', 'ad-wp'),
        'footer-menu' => __('Footer Menu', 'ad-wp'),
    ]);
});

// ACF Pro Options Page
if (function_exists('acf_add_options_page')) {
    acf_add_options_page([
        'page_title' => __('Theme General Settings', 'ad-wp'),
        'menu_title' => __('Theme Settings', 'ad-wp'),
        'menu_slug' => 'theme-general-settings',
        'capability' => 'edit_posts',
        'redirect' => false
    ]);
}

if (!is_admin()) {
    // Replace @year with the current year
    add_filter(
        'acf/load_value/name=copyright',
        function ($value) {
            return str_replace('@year', date('Y'), $value);
        }
    );
}


function vk_get_product_category_rewrite_base(): string
{
    if (function_exists('wc_get_permalink_structure')) {
        $p = wc_get_permalink_structure();
        $base = isset($p['category_rewrite_slug']) ? (string) $p['category_rewrite_slug'] : '';
        if ($base !== '') {
            return $base;
        }
    }

    return 'product-category';
}


function vk_composite_product_category_rewrite_rules(): array
{
    $b = preg_quote(vk_get_product_category_rewrite_base(), '#');

    return [
        '^' . $b . '/(.+?)/price/([^/]+)/page/?([0-9]{1,})/?$' => 'index.php?product_cat=$matches[1]&price_cluster=$matches[2]&paged=$matches[3]',
        '^' . $b . '/(.+?)/series/([^/]+)/page/?([0-9]{1,})/?$' => 'index.php?product_cat=$matches[1]&series=$matches[2]&paged=$matches[3]',
        '^' . $b . '/(.+?)/series/page/?([0-9]{1,})/?$' => 'index.php?product_cat=$matches[1]&series_archive=1&paged=$matches[2]',
        '^' . $b . '/(.+?)/price/([^/]+)/?$' => 'index.php?product_cat=$matches[1]&price_cluster=$matches[2]',
        '^' . $b . '/(.+?)/series/([^/]+)/?$' => 'index.php?product_cat=$matches[1]&series=$matches[2]',
        '^' . $b . '/(.+?)/series/?$' => 'index.php?product_cat=$matches[1]&series_archive=1',
    ];
}

add_filter('rewrite_rules_array', function (array $rules): array {
    return vk_composite_product_category_rewrite_rules() + $rules;
}, 0);

const VK_COMPOSITE_REWRITE_RULES_VERSION = 2;

add_action('init', function () {
    $stored = (int) get_option('vk_composite_rewrite_rules_version', 0);
    if ($stored < VK_COMPOSITE_REWRITE_RULES_VERSION) {
        flush_rewrite_rules(false);
        update_option('vk_composite_rewrite_rules_version', VK_COMPOSITE_REWRITE_RULES_VERSION);
    }
}, 20);

add_filter('query_vars', function ($vars) {
    $vars[] = 'series';
    $vars[] = 'series_archive';
    $vars[] = 'price_cluster';

    return $vars;
});

add_action('pre_get_posts', function ($q) {

    if (is_admin() || !$q->is_main_query()) {
        return;
    }

    $series = get_query_var('series');

    if ($series) {

        $tax_query = [
            [
                'taxonomy' => 'product_brand',
                'field' => 'slug',
                'terms' => $series,
            ]
        ];

        // Preserve existing product_cat filtering
        $existing_tax_query = $q->get('tax_query');

        if ( ! array_key_exists( 'relation', $tax_query ) ) {
            $tax_query['relation'] = 'AND';
        }

        if (!empty($existing_tax_query)) {
            $tax_query = array_merge($existing_tax_query, $tax_query);
        }

        $q->set('post_type', 'product');
        $q->set('tax_query', $tax_query);
    }
}, 15);


add_action('save_post_product', 'sync_product_discount_terms');
add_action('woocommerce_update_product', 'sync_product_discount_terms');

function sync_product_discount_terms($product_id)
{
    if (wp_is_post_revision($product_id)) {
        return;
    }

    $product = wc_get_product($product_id);

    if (!$product) {
        return;
    }

    $discount_percent = get_product_discount_percent($product);

    $thresholds = [5, 10, 15, 20, 25, 30, 40, 50, 60, 70];

    $matched_term = '';

    foreach ($thresholds as $threshold) {

        if ($discount_percent >= $threshold) {
            $matched_term = "{$threshold}-off";
        }
    }

    // Assign only one term
    if ($matched_term) {

        wp_set_object_terms(
            $product_id,
            [$matched_term],
            'product_discount',
            false
        );
    } else {

        // Remove terms if no discount
        wp_set_object_terms(
            $product_id,
            [],
            'product_discount',
            false
        );
    }
}

function get_product_discount_percent($product)
{
    $discount = 0;

    // Simple product
    if ($product->is_type('simple')) {

        $regular = (float)$product->get_regular_price();
        $sale = (float)$product->get_sale_price();

        if ($regular > 0 && $sale > 0 && $sale < $regular) {

            $discount = round(
                (($regular - $sale) / $regular) * 100
            );
        }
    } // Variable product
    elseif ($product->is_type('variable')) {

        $discounts = [];

        foreach ($product->get_children() as $variation_id) {

            $variation = wc_get_product($variation_id);

            if (!$variation) {
                continue;
            }

            $regular = (float)$variation->get_regular_price();
            $sale = (float)$variation->get_sale_price();

            if ($regular > 0 && $sale > 0 && $sale < $regular) {

                $discounts[] = round(
                    (($regular - $sale) / $regular) * 100
                );
            }
        }

        if (!empty($discounts)) {
            $discount = max($discounts);
        }
    }

    return $discount;
}


// sync all discount terms
//add_action('admin_init', function () {
//
//    if (!current_user_can('manage_options')) {
//        return;
//    }
//
//    if (!isset($_GET['sync_discount_terms'])) {
//        return;
//    }
//
//    $products = get_posts([
//        'post_type' => 'product',
//        'post_status' => 'any',
//        'posts_per_page' => -1,
//        'fields' => 'ids',
//    ]);
//
//    foreach ($products as $product_id) {
//
//        sync_product_discount_terms($product_id);
//    }
//
//    wp_die('Done');
//});