<?php
add_action('wp_ajax_product_taxonomy_autocomplete', 'handle_product_taxonomy_autocomplete');
add_action('wp_ajax_nopriv_product_taxonomy_autocomplete', 'handle_product_taxonomy_autocomplete');

function handle_product_taxonomy_autocomplete()
{
    if (empty($_GET['q'])) {
        wp_send_json_success([]);
    }

    $search = sanitize_text_field($_GET['q']);

    if (mb_strlen($search) < 3) {
        wp_send_json_success([]);
    }


    $taxonomies = [
        'product_cat',
    ];

    $results = [];
    $seen = [];

    foreach ($taxonomies as $taxonomy) {
        if (!taxonomy_exists($taxonomy)) {
            continue;
        }

        $terms = get_terms([
            'taxonomy' => $taxonomy,
            'hide_empty' => true,
            'number' => 6,
            'search' => $search,
        ]);

        if (is_wp_error($terms)) {
            continue;
        }

        foreach ($terms as $term) {
            $key = $taxonomy . '|' . $term->term_id;

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;

            $results[] = [
                'id' => $term->term_id,
                'label' => $term->name,
                'taxonomy' => $taxonomy,
                'url' => get_term_link($term),
                'source' => 'term',
            ];
        }
    }

    $product_ids = get_posts([
        'post_type' => 'product',
        'post_status' => 'publish',
        's' => $search,
        'posts_per_page' => 12,
        'fields' => 'ids',
        'no_found_rows' => true,
    ]);

    if (!empty($product_ids)) {
        foreach ($product_ids as $product_id) {
            foreach ($taxonomies as $taxonomy) {
                if (!taxonomy_exists($taxonomy)) {
                    continue;
                }

                $terms = get_the_terms($product_id, $taxonomy);

                if (empty($terms) || is_wp_error($terms)) {
                    continue;
                }

                foreach ($terms as $term) {
                    $key = $taxonomy . '|' . $term->term_id;

                    if (isset($seen[$key])) {
                        continue;
                    }

                    $seen[$key] = true;

                    $results[] = [
                        'id' => $term->term_id,
                        'label' => $term->name,
                        'taxonomy' => $taxonomy,
                        'url' => get_term_link($term),
                        'source' => 'product',
                    ];
                }
            }
        }
    }

    wp_send_json_success($results);
}

add_action('wp_ajax_vk_submit_review', 'vk_handle_submit_review');
add_action('wp_ajax_nopriv_vk_submit_review', 'vk_handle_submit_review');

function vk_handle_submit_review()
{
    check_ajax_referer('vk_submit_review', 'nonce');

    $product_id = intval($_POST['product_id'] ?? 0);
    $rating = intval($_POST['rating'] ?? 0);
    $author = sanitize_text_field($_POST['author'] ?? '');
    $comment = sanitize_textarea_field($_POST['comment'] ?? '');

    if (!$product_id || $rating < 1 || $rating > 5 || !$author || !$comment) {
        wp_send_json_error(['message' => __('Будь ласка, заповніть усі поля.', 'ad-wp')]);
    }

    $product = wc_get_product($product_id);
    if (!$product) {
        wp_send_json_error(['message' => __('Товар не знайдено.', 'ad-wp')]);
    }

    $comment_id = wp_insert_comment([
        'comment_post_ID' => $product_id,
        'comment_author' => $author,
        'comment_author_email' => '',
        'comment_content' => $comment,
        'comment_type' => 'review',
        'comment_approved' => 0,
        'comment_meta' => ['rating' => $rating],
    ]);

    if (!$comment_id || is_wp_error($comment_id)) {
        wp_send_json_error(['message' => __('Не вдалося зберегти відгук. Спробуйте пізніше.', 'ad-wp')]);
    }

    wp_send_json_success(['message' => __('Дякуємо! Ваш відгук прийнято на модерацію.', 'ad-wp')]);
}

add_action('wp_ajax_load_more_products', 'load_more_products');
add_action('wp_ajax_nopriv_load_more_products', 'load_more_products');

function vk_load_more_restore_catalog_sort($q): void
{
    if (empty($GLOBALS['vk_load_more_order_snapshot']) || !($q instanceof \WP_Query)) {
        return;
    }
    if ($q->get('wc_query') !== 'product_query') {
        return;
    }
    $snap = $GLOBALS['vk_load_more_order_snapshot'];
    if (!is_array($snap)) {
        return;
    }
    foreach (['orderby', 'order', 'meta_key'] as $k) {
        if (!array_key_exists($k, $snap)) {
            continue;
        }
        $val = $snap[$k];
        if ($val === null || $val === '') {
            continue;
        }
        $q->set($k, $val);
    }
}

function load_more_products()
{
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'adwp_nonce')) {
        wp_send_json_error(__('Invalid nonce.', 'ad-wp'), 403);
        wp_die();
    }
    $order = $_POST['order'] ?? '';

    $query_vars = $_POST['query'] ?? [];
    if (is_string($query_vars)) {
        $decoded = json_decode(wp_unslash($query_vars), true);
        $query_vars = $decoded ?: [];
    } elseif (is_array($query_vars)) {
        $query_vars = wp_unslash($query_vars);
    }

    $query_vars['paged'] = max(1, intval($_POST['page']));
    $query_vars['page'] = $query_vars['paged'];
    $query_vars['posts_per_page'] = intval($query_vars['posts_per_page'] ?? 12);

    $query_vars['nopaging'] = false;
    $query_vars['ignore_sticky_posts'] = true;
    $query_vars['post_type'] = 'product';
    $query_vars['suppress_filters'] = false;

    $paged_ajax = $query_vars['paged'];
    $per_page = max(1, (int)$query_vars['posts_per_page']);
    if (function_exists('vk_gtm_get_list_context_for_query_vars')) {
        $ctx = vk_gtm_get_list_context_for_query_vars($query_vars);
        $GLOBALS['vk_gtm_archive_list_name'] = $ctx['name'];
        $GLOBALS['vk_gtm_archive_list_id'] = $ctx['id'];
        $GLOBALS['vk_gtm_item_index_offset'] = ($paged_ajax - 1) * $per_page;
    }

    $order_snapshot = [];
    foreach (['orderby', 'order', 'meta_key'] as $k) {
        if (array_key_exists($k, $query_vars)) {
            $order_snapshot[$k] = $query_vars[$k];
        }
    }

    $price_clause_callback = null;
    if ($order && class_exists('WooCommerce') && str_contains($order, 'price')) {
        $price_clause_callback = str_contains($order, 'desc') ? 'order_by_price_desc_post_clauses' : 'order_by_price_asc_post_clauses';
        add_filter('posts_clauses', [WC()->query, $price_clause_callback], 10, 2);
    }

    if ($order_snapshot !== []) {
        $GLOBALS['vk_load_more_order_snapshot'] = $order_snapshot;
        add_action('woocommerce_product_query', 'vk_load_more_restore_catalog_sort', 999);
    }

    $saved_get_catalog = [];
    foreach (['orderby', 'order', 'meta_key'] as $gk) {
        if (array_key_exists($gk, $_GET)) {
            $saved_get_catalog[$gk] = $_GET[$gk];
        }
    }

    try {
        if ($order_snapshot !== []) {
            foreach (['orderby', 'order', 'meta_key'] as $gk) {
                if (!array_key_exists($gk, $order_snapshot)) {
                    continue;
                }
                $val = $order_snapshot[$gk];
                if ($val === null || $val === '') {
                    continue;
                }
                if ($gk === 'orderby' && is_array($val)) {
                    continue;
                }
                $_GET[$gk] = (is_string($val) || is_int($val) || is_float($val))
                    ? (string) $val
                    : $val;
            }
        }

        if (function_exists('WC') && WC() && WC()->query) {
            $ordering = WC()->query->get_catalog_ordering_args();
            if (is_array($ordering)) {
                if (!empty($ordering['orderby'])) {
                    $query_vars['orderby'] = $ordering['orderby'];
                }
                if (!empty($ordering['order'])) {
                    $query_vars['order'] = $ordering['order'];
                }
                if (!empty($ordering['meta_key'])) {
                    $query_vars['meta_key'] = $ordering['meta_key'];
                } else {
                    unset($query_vars['meta_key']);
                }
            }
        }

        if (isset($GLOBALS['vk_load_more_order_snapshot']) && is_array($GLOBALS['vk_load_more_order_snapshot'])) {
            $ref_snap = [];
            foreach (['orderby', 'order', 'meta_key'] as $k) {
                if (array_key_exists($k, $query_vars)) {
                    $ref_snap[$k] = $query_vars[$k];
                }
            }
            $GLOBALS['vk_load_more_order_snapshot'] = $ref_snap;
        }

        $query = new WP_Query($query_vars);
    } finally {
        foreach (['orderby', 'order', 'meta_key'] as $gk) {
            if (array_key_exists($gk, $saved_get_catalog)) {
                $_GET[$gk] = $saved_get_catalog[$gk];
            } else {
                unset($_GET[$gk]);
            }
        }
    }

    if ($order_snapshot !== []) {
        remove_action('woocommerce_product_query', 'vk_load_more_restore_catalog_sort', 999);
        unset($GLOBALS['vk_load_more_order_snapshot']);
    }

    if ($price_clause_callback) {
        remove_filter('posts_clauses', [WC()->query, $price_clause_callback], 10);
    }

    ob_start();
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            show_template('loop-product-archive');
        }
        wp_reset_postdata();
    }

    $html = ob_get_clean();

    unset($GLOBALS['vk_gtm_archive_list_name'], $GLOBALS['vk_gtm_archive_list_id'], $GLOBALS['vk_gtm_item_index_offset']);

    wp_send_json_success([
        'html'      => $html,
        'next_page' => $query_vars['paged'] + 1,
    ]);
    wp_die();
}

add_action('wp_ajax_vk_buy_credit', 'vk_handle_buy_credit');
add_action('wp_ajax_nopriv_vk_buy_credit', 'vk_handle_buy_credit');

function vk_handle_buy_credit()
{
    if (
        !isset($_POST['nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['nonce'])),
            'adwp_nonce'
        )
    ) {
        wp_send_json_error([
            'message' => __('Invalid nonce.', 'ad-wp')
        ], 403);
    }

    $product_id = isset($_POST['productId']) ? absint($_POST['productId']) : 0;
    $variation_id = isset($_POST['variationId']) ? absint($_POST['variationId']) : 0;
    $quantity = isset($_POST['quantity']) ? absint($_POST['quantity']) : 1;
    $is_variable = isset($_POST['isVariable']) && filter_var(wp_unslash($_POST['isVariable']), FILTER_VALIDATE_BOOLEAN);

    if (!$product_id) {
        wp_send_json_error([
            'message' => __('Invalid product.', 'ad-wp')
        ]);
    }

    $product = wc_get_product($variation_id ?: $product_id);

    if (!$product || !$product->is_purchasable() || !$product->is_in_stock()) {
        wp_send_json_error([
            'message' => __('Продукту немає в наявності', 'ad-wp')
        ]);
    }

    if ($is_variable && !$variation_id) {
        wp_send_json_error([
            'message' => __('Будь ласка, оберіть колір', 'ad-wp')
        ]);
    }

    // WC()->cart->empty_cart(); // MAYBE

    $added = WC()->cart->add_to_cart(
        $product_id,
        $quantity,
        $variation_id
    );

    if (!$added) {
        wp_send_json_error([
            'message' => __('Щось пішло не так. Не вдалося додати товар у корзину', 'ad-wp')
        ]);
    }

    wp_send_json_success([
        'redirect' => wc_get_checkout_url(),
    ]);
}