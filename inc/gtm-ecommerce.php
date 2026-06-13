<?php
/**
 * GTM triggers (Custom Event): view_item_list, select_item, view_item, add_to_cart,
 * add_to_wishlist, remove_from_cart, view_cart, begin_checkout, add_shipping_info,
 * add_payment_info, purchase, refund
 *
 * Debug logs  (functions.php):
 * add_filter('vk_gtm_debug', '__return_true');   // enable
 * add_filter('vk_gtm_debug', '__return_false');  // disable
 * add_filter('vk_gtm_item_id_is_sku', '__return_true'); // enable SKU as item_id
 * 
 *
 * @package ad-wp
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('vk_gtm_build_item')) {
    /*
     * @param WC_Product|WC_Product_Variation $product
     * @param int $quantity
     * @param int $index
     * @param string $list_name
     * @param string $list_id
     * @param float $discount
     * @return array
     */
    function vk_gtm_build_item($product, $quantity = 1, $index = 0, $list_name = '', $list_id = '', $discount = 0)
    {
        $id = $product->get_id();
        $sku_raw = $product->get_sku();
        $use_sku_as_item_id = apply_filters('vk_gtm_item_id_is_sku', false, $product);
        $item_id = ($use_sku_as_item_id && $sku_raw !== '') ? (string) $sku_raw : (string) $id;
        $price = (float) ($product->get_price() ?: 0);
        $name = $product->get_name();
        $brand = '';
        $terms = wp_get_post_terms($id, 'product_brand');
        if (!is_wp_error($terms) && !empty($terms)) {
            $brand = $terms[0]->name ?? '';
        }
        $category = '';
        $cats = wp_get_post_terms($id, 'product_cat');
        if (!is_wp_error($cats) && !empty($cats)) {
            $cat_names = array_map(function ($c) {
                return $c->name;
            }, $cats);
            $category = $cat_names[0] ?? '';
        }
        if (!$list_id && $list_name) {
            $list_id = 'list_' . sanitize_title($list_name);
        }
        $list_id = $list_id ?: 'list_default';
        $curr = function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : 'UAH';
        $item = [
            'item_id' => $item_id,
            'item_name' => $name,
            'price' => round($price, 2),
            'currency' => $curr,
            'quantity' => (int) $quantity,
            'item_brand' => $brand,
            'item_category' => $category,
            'item_list_name' => $list_name ?: 'default',
            'item_list_id' => $list_id,
            'index' => $index,
        ];
        if ($sku_raw !== '') {
            $item['sku'] = (string) $sku_raw;
        }
        if ($discount > 0) {
            $item['discount'] = round($discount, 2);
        }
        return apply_filters('vk_gtm_ecommerce_item', $item, $product, $quantity, $index, $list_name);
    }
}

if (!function_exists('vk_gtm_get_cart_items')) {
    /**
     * @param string $list_name
     * @param string $list_id
     * @return array
     */
    function vk_gtm_get_cart_items($list_name = 'Cart', $list_id = 'list_cart')
    {
        if (!WC()->cart) {
            return [];
        }
        $items = [];
        $index = 0;
        foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
            $_product = $cart_item['data'] ?? null;
            if (!$_product || !$_product->exists()) {
                continue;
            }
            $items[] = vk_gtm_build_item($_product, (int) $cart_item['quantity'], $index++, $list_name, $list_id);
        }
        return $items;
    }
}

if (!function_exists('vk_gtm_get_list_context_for_query_vars')) {
    /**
     * @param array $query_vars
     * @return array{name: string, id: string}
     */
    function vk_gtm_get_list_context_for_query_vars($query_vars)
    {
        $defaults = ['name' => 'Product List', 'id' => 'list_shop'];
        if (empty($query_vars) || !is_array($query_vars)) {
            return $defaults;
        }
        if (!empty($query_vars['product_cat'])) {
            $pc = $query_vars['product_cat'];
            if (is_array($pc)) {
                $pc = reset($pc);
            }
            if (is_string($pc) && $pc !== '') {
                $term = get_term_by('slug', $pc, 'product_cat');
                if ($term && !is_wp_error($term)) {
                    return ['name' => $term->name, 'id' => 'list_' . $term->slug];
                }
            }
        }
        if (empty($query_vars['tax_query']) || !is_array($query_vars['tax_query'])) {
            return $defaults;
        }
        $preferred = ['product_cat', 'price_cluster'];
        foreach ($preferred as $tax) {
            foreach ($query_vars['tax_query'] as $key => $clause) {
                if ($key === 'relation' || !is_array($clause) || empty($clause['taxonomy']) || empty($clause['terms'])) {
                    continue;
                }
                if ($clause['taxonomy'] !== $tax) {
                    continue;
                }
                $terms = (array) $clause['terms'];
                $tid = $terms[0];
                $field = $clause['field'] ?? 'term_id';
                $term = null;
                if ($field === 'term_id' || $field === 'term_taxonomy_id') {
                    $term = is_numeric($tid) ? get_term((int) $tid, $tax) : get_term_by('slug', (string) $tid, $tax);
                } else {
                    $term = get_term_by('slug', (string) $tid, $tax);
                }
                if ($term && !is_wp_error($term)) {
                    return ['name' => $term->name, 'id' => 'list_' . $term->slug];
                }
            }
        }

        return $defaults;
    }
}

if (!function_exists('vk_gtm_should_push_view_item_list')) {
    function vk_gtm_should_push_view_item_list()
    {
        if (!is_product_category()) {
            return true;
        }
        $brand = get_query_var('brand');
        $series = get_query_var('series');
        if ($brand && !$series) {
            return false;
        }
        $term = get_queried_object();
        if (!$term instanceof WP_Term || $term->taxonomy !== 'product_cat') {
            return true;
        }
        if ((int) $term->parent !== 0) {
            return true;
        }
        $hub_slugs = apply_filters('vk_gtm_product_cat_hub_slugs', ['mebli-dlia-vannoi']);

        return !in_array($term->slug, $hub_slugs, true);
    }
}

add_action('wp_head', 'vk_gtm_dataLayer_init', 1);

function vk_gtm_dataLayer_init()
{
    if (is_admin() || !function_exists('WC')) {
        return;
    }

    $currency = get_woocommerce_currency();
    $debug = apply_filters('vk_gtm_debug', defined('WP_DEBUG') && WP_DEBUG);

    echo "<script>\n";
    echo "window.dataLayer = window.dataLayer || [];\n";
    if ($debug) {
        echo "var _vkGtmLog=function(e,d){if(console&&console.log)console.log('[GTM Ecommerce] (page load) pushEvent: '+e,d);};\n";
    } else {
        echo "var _vkGtmLog=function(){};\n";
    }

    if ((is_shop() || is_product_category() || is_product_taxonomy()) && vk_gtm_should_push_view_item_list()) {
        $products = [];
        $list_name = 'Product List';
        $list_id = 'list_shop';
        if (is_product_category() || is_product_taxonomy()) {
            $term = get_queried_object();
            if ($term && $term instanceof WP_Term) {
                $list_name = $term->name;
                $list_id = 'list_' . $term->slug;
            }
        }
        $index = 0;
        if (have_posts()) {
            while (have_posts()) {
                the_post();
                $product = wc_get_product(get_the_ID());
                if ($product && $product->exists()) {
                    $products[] = vk_gtm_build_item($product, 1, $index++, $list_name, $list_id);
                }
            }
            rewind_posts();
        }
        if (!empty($products)) {
            $payload = ['event' => 'view_item_list', 'ecommerce' => ['currency' => $currency, 'items' => $products]];
            echo "dataLayer.push(" . wp_json_encode($payload) . ");\n";
            if ($debug) {
                echo "_vkGtmLog('view_item_list'," . wp_json_encode($payload) . ");\n";
            }
        }
    }

    if (is_product()) {
        global $product;
        if ($product && $product->exists()) {
            $item = vk_gtm_build_item($product, 1, 0, 'Product Detail', 'list_product_detail');
            $payload = ['event' => 'view_item', 'ecommerce' => ['currency' => $currency, 'value' => (float) $product->get_price(), 'items' => [$item]]];
            echo "dataLayer.push(" . wp_json_encode($payload) . ");\n";
            if ($debug) echo "_vkGtmLog('view_item'," . wp_json_encode($payload) . ");\n";
        }
    }

    if (is_cart() && WC()->cart && !WC()->cart->is_empty()) {
        $items = vk_gtm_get_cart_items('Cart', 'list_cart');
        $value = (float) WC()->cart->get_cart_contents_total();
        $payload = ['event' => 'view_cart', 'ecommerce' => ['currency' => $currency, 'value' => $value, 'items' => $items]];
        echo "dataLayer.push(" . wp_json_encode($payload) . ");\n";
        if ($debug) echo "_vkGtmLog('view_cart'," . wp_json_encode($payload) . ");\n";
    }

    if (is_checkout() && !is_wc_endpoint_url('order-received')) {
        $items = vk_gtm_get_cart_items('Checkout', 'list_checkout');
        $value = WC()->cart ? (float) WC()->cart->get_total('edit') : 0;
        $payload = ['event' => 'begin_checkout', 'ecommerce' => ['currency' => $currency, 'value' => $value, 'items' => $items]];
        echo "dataLayer.push(" . wp_json_encode($payload) . ");\n";
        if ($debug) echo "_vkGtmLog('begin_checkout'," . wp_json_encode($payload) . ");\n";
    }

    if (is_wc_endpoint_url('order-received')) {
        $order_id = absint(get_query_var('order-received'));
        $order = $order_id ? wc_get_order($order_id) : null;
        if ($order && $order->get_id()) {
            $items = [];
            $index = 0;
            foreach ($order->get_items() as $order_item) {
                $_product = $order_item->get_product();
                if (!$_product) continue;
                $qty = (int) $order_item->get_quantity();
                $subtotal = (float) $order_item->get_subtotal();
                $total = (float) $order_item->get_total();
                $line_discount = $subtotal - $total;
                $discount_per_unit = ($qty > 0 && $line_discount > 0) ? $line_discount / $qty : 0;
                $items[] = vk_gtm_build_item($_product, $qty, $index++, 'Purchase', 'list_purchase', $discount_per_unit);
            }
            $value = (float) $order->get_total();
            $transaction_id = (string) $order->get_order_number();
            $payload = ['event' => 'purchase', 'ecommerce' => ['transaction_id' => $transaction_id, 'value' => $value, 'currency' => $currency, 'items' => $items]];
            echo "dataLayer.push(" . wp_json_encode($payload) . ");\n";
            if ($debug) echo "_vkGtmLog('purchase'," . wp_json_encode($payload) . ");\n";
        }
    }

    echo "</script>\n";
}

add_action('wp_enqueue_scripts', 'vk_gtm_enqueue_ecommerce_script');
function vk_gtm_enqueue_ecommerce_script()
{
    if (is_admin() || !function_exists('WC')) {
        return;
    }
    wp_enqueue_script(
        'vk-gtm-ecommerce',
        get_template_directory_uri() . '/dist/js/gtm.js',
        ['jquery'],
        '1.0',
        true
    );
    $localize = [
        'currency' => get_woocommerce_currency(),
        'debug' => apply_filters('vk_gtm_debug', defined('WP_DEBUG') && WP_DEBUG),
    ];
    if (is_checkout() && !is_wc_endpoint_url('order-received') && WC()->cart && !WC()->cart->is_empty()) {
        $localize['checkout_items'] = vk_gtm_get_cart_items('Checkout', 'list_checkout');
        $localize['checkout_value'] = (float) WC()->cart->get_total('edit');
    }
    wp_localize_script('vk-gtm-ecommerce', 'vkGtmData', $localize);
}

add_action('woocommerce_add_to_cart', 'vk_gtm_store_add_to_cart_data', 10, 6);
function vk_gtm_store_add_to_cart_data($cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data)
{
    $pid = $variation_id ? $variation_id : $product_id;
    $product = wc_get_product($pid);
    if (!$product || !$product->exists()) {
        return;
    }
    $item = vk_gtm_build_item($product, (int) $quantity, 0, 'Cart', 'list_cart');
    $value = (float) $product->get_price() * (int) $quantity;
    $data = [
        'event' => 'add_to_cart',
        'ecommerce' => [
            'currency' => get_woocommerce_currency(),
            'value' => $value,
            'items' => [$item],
        ],
    ];
    if (WC()->session) {
        WC()->session->set('vk_gtm_just_added', $data);
    }
}

add_action('wp_head', 'vk_gtm_maybe_push_just_added', 2);
function vk_gtm_maybe_push_just_added()
{
    if (!function_exists('WC') || !WC()->session) {
        return;
    }
    $data = WC()->session->get('vk_gtm_just_added');
    if (empty($data) || empty($data['event'])) {
        return;
    }
    WC()->session->__unset('vk_gtm_just_added');
    echo "<script>dataLayer = dataLayer || []; dataLayer.push(" . wp_json_encode($data) . ");</script>\n";
}

add_filter('woocommerce_add_to_cart_fragments', 'vk_gtm_add_to_cart_fragment');
function vk_gtm_add_to_cart_fragment($fragments)
{
    if (!WC()->session) {
        return $fragments;
    }
    $data = WC()->session->get('vk_gtm_just_added');
    if (empty($data) || empty($data['event'])) {
        return $fragments;
    }
    WC()->session->__unset('vk_gtm_just_added');
    $fragments['#vk-gtm-atc-payload'] = '<div id="vk-gtm-atc-payload" data-payload="' . esc_attr(wp_json_encode($data)) . '" style="display:none"></div>';
    return $fragments;
}

add_action('wp_footer', 'vk_gtm_atc_container', 1);
function vk_gtm_atc_container()
{
    if (is_admin() || !function_exists('WC')) {
        return;
    }
    echo '<div id="vk-gtm-atc-payload" style="display:none"></div>';
}
