<?php
define('VK_PB_INSTALLMENTS_NUMBER', 3);

function adwp_theme_enqueue_scripts()
{
    if (!is_admin()) {
        // Disable gutenberg built-in styles
        wp_dequeue_style('wp-block-library');

        wp_enqueue_style('main.css', get_template_directory_uri() . '/dist/css/main.css');
        wp_enqueue_script('main.js', get_template_directory_uri() . '/dist/js/main.js', ['jquery'], false, true);

        wp_localize_script(
            'main.js',
            'ajax_object',
            [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('adwp_nonce'),
                'is_checkout' => function_exists('is_checkout') && is_checkout(),
                'i18n' => [
                    'review' => [
                        'sending' => __('Надсилаємо…', 'ad-wp'),
                        'error' => __('Сталася помилка. Спробуйте пізніше.', 'ad-wp'),
                        'submit_label' => __('Надіслати відгук', 'ad-wp'),
                    ],
                    'generic' => [
                        'copied_to_clipboard' => __('Посилання скопійовано', 'ad-wp'),
                    ]
                ],
            ]
        );
    }
}

add_action('wp_enqueue_scripts', 'adwp_theme_enqueue_scripts');


add_filter('use_block_editor_for_post_type', '__return_false');


add_action('wp', function () {
    include_once 'inc/acf-placeholder.php';
}, PHP_INT_MAX);

array_map(function ($file) {
    $file = "/inc/{$file}.php";
    if (!locate_template($file, true, true)) {
        echo sprintf(__('Error locating <code>%s</code> for inclusion.', 'ad-wp'), $file);
    }
}, [
    'CreateLazyImg',
    'helpers',
    'seo',
    'taxonomies',
    'theme-customizations',
    'tiny-mce',
    'gtm-ecommerce',
    'woo-customizations',
]);

add_filter('use_widgets_block_editor', '__return_false');

add_action('widgets_init', function () {
    register_sidebar(array(
        'name' => __('Shop Sidebar', 'ad-wp'),
        'id' => 'shop-sidebar',
        'description' => __('Sidebar for shop filters and sorting widgets', 'ad-wp'),
        'before_widget' => '<div id="%1$s" class="widget %2$s">',
        'after_widget' => '</div>',
        'before_title' => '<h3 class="widget-title">',
        'after_title' => '</h3>',
    ));
});

// Apply lazyload to whole page content
if (class_exists('theme\CreateLazyImg')) {
    add_action(
        'template_redirect',
        function () {
            ob_start(function ($html) {
                $lazy = new theme\CreateLazyImg;
                $buffer = $lazy->ignoreScripts($html);
                $buffer = $lazy->ignoreNoscripts($buffer);

                $html = $lazy->lazyloadImages($html, $buffer);
                $html = $lazy->lazyloadPictures($html, $buffer);
                $html = $lazy->lazyloadBackgroundImages($html, $buffer);

                return $html;
            });
        }
    );
}

add_filter('woocommerce_currency_symbol', function ($symbol, $currency) {
    if ($currency === 'UAH') {
        $symbol = 'грн';
    }
    return $symbol;
}, 10, 2);


function my_product_breadcrumbs()
{
    if (!is_product()) return;

    $product_id = get_queried_object_id();
    echo '<div class="breadcrumbs-wrapper">';
    echo '<nav class="breadcrumbs container" aria-label="Breadcrumbs">';
    echo '<a href="' . esc_url(home_url('/')) . '">Головна</a>';

    $cats = get_the_terms($product_id, 'product_cat');
    if ($cats && !is_wp_error($cats)) {

        $deepest = null;
        $maxDepth = -1;

        foreach ($cats as $t) {
            $depth = 0;
            $p = $t;
            while ($p->parent) {
                $p = get_term($p->parent, 'product_cat');
                if (!$p || is_wp_error($p)) break;
                $depth++;
            }
            if ($depth > $maxDepth) {
                $maxDepth = $depth;
                $deepest = $t;
            }
        }

        if ($deepest) {
            $chain = array_reverse(get_ancestors($deepest->term_id, 'product_cat'));
            foreach ($chain as $parent_id) {
                $term = get_term($parent_id, 'product_cat');
                if ($term && !is_wp_error($term)) {
                    $term_label = ((int)$term->parent === 0)
                        ? __('Категорії', 'ad-wp')
                        : $term->name;
                    echo ' <span class="sep">&#8213;</span> ';
                    echo '<a href="' . esc_url(get_term_link($term)) . '">' . esc_html($term_label) . '</a>';
                }
            }

            $deepest_label = ((int)$deepest->parent === 0)
                ? __('Категорії', 'ad-wp')
                : $deepest->name;
            echo ' <span class="sep">&#8213;</span> ';
            echo '<a href="' . esc_url(get_term_link($deepest)) . '">' . esc_html($deepest_label) . '</a>';
        }
    }

    $clusters = get_the_terms($product_id, 'price_cluster');
    if ($clusters && !is_wp_error($clusters)) {
        $cluster = $clusters[0];
        echo ' <span class="sep">&#8213;</span> ';
        echo '<a href="' . esc_url(get_term_link($cluster)) . '">' . esc_html($cluster->name) . '</a>';
    }

    echo '</nav>';
    echo '</div>';
}

function page_breadcrumbs()
{
    if (function_exists('yoast_breadcrumb')) {
        echo '<div class="site-breadcrumbs">';
        echo '<div class="container site-breadcrumbs__container">';
        yoast_breadcrumb('<nav class="breadcrumbs">', '</nav>');
        echo '</div>';
        echo '</div>';
    }
}

remove_action('woocommerce_thankyou', 'woocommerce_order_details_table', 10);
remove_action('woocommerce_thankyou', 'woocommerce_customer_details', 20);
remove_action('woocommerce_no_products_found', 'flrt_add_selected_terms_above_the_top');
remove_action('woocommerce_before_shop_loop', 'flrt_add_selected_terms_above_the_top', 5);

add_action('pre_get_posts', function ($query) {
    if (!$query->is_main_query() || !$query->is_search() || is_admin()) return;
    if (!class_exists('\FilterEverything\Filter\Container')) return;

    try {
        $queried = \FilterEverything\Filter\Container::instance()
            ->getWpManager()
            ->getQueryVar('queried_values');

        if (empty($queried)) return;

        $tax_conditions = [];
        foreach ($queried as $filter) {
            if ($filter['entity'] === 'taxonomy' && !empty($filter['values'])) {
                $tax_conditions[] = [
                    'taxonomy' => $filter['e_name'],
                    'field' => 'slug',
                    'terms' => array_values($filter['values']),
                ];
            }
        }

        if (empty($tax_conditions)) return;

        $existing = (array)$query->get('tax_query');
        $tax_query = array_merge(['relation' => 'AND'], $existing, $tax_conditions);
        $query->set('tax_query', $tax_query);

    } catch (\Exception $e) {
    }
}, 20);

add_filter('woocommerce_pagination_args', function ($args) {
    $args['prev_text'] = '&lsaquo;';
    $args['next_text'] = '&rsaquo;';

    return $args;
});

add_filter('vk_gtm_debug', '__return_false');

add_action('init', function () {
    if (!current_user_can('manage_options')) return;

    if (!isset($_GET['vk-import-products']) || $_GET['vk-import-products'] !== '1') return;

    $args = [
        'post_type' => 'product',
        'posts_per_page' => -1,
        'post_status' => 'any',
        'fields' => 'ids',
        'tax_query' => [
            'relation' => 'AND',
            [
                'taxonomy' => 'product_cat',
                'field' => 'term_id',
                'terms' => [17],
            ],
            [
                'taxonomy' => 'product_brand',
                'field' => 'slug',
                'terms' => ['leo', 'amadeo', 'florida', 'susie', 'trinity', 'utah', 'tessera', 'ozon', 'manhattan', 'vanessa'],
            ]
        ]
    ];

    $products = get_posts($args);
    $one = 79;
    $two = 80;
    $doors = 651;
    $tax = 'pa_kilkist-shufliad';

    foreach ($products as $product_id) {
        $product = wc_get_product($product_id);

        $existing_attributes = $product->get_attributes();

        wp_set_object_terms($product_id, [$doors], $tax, true);

        $attr = new WC_Product_Attribute();
        $attr->set_id(wc_attribute_taxonomy_id_by_name($tax));
        $attr->set_name($tax);
        $attr->set_options([$doors]);
        $attr->set_visible(true);
        $attr->set_variation(false);

        $existing_attributes[$tax] = $attr;

        $product->set_attributes($existing_attributes);
        $product->save();
    }
});