<?php
/**
 * @package ad-wp
 */

if (!defined('ABSPATH')) {
    exit;
}


//  ALT/Title 

add_action('init', function () {
    register_post_meta(
        'attachment',
        '_vk_manual_img_title',
        [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => static function () {
                return current_user_can('upload_files');
            },
        ]
    );
});

function vk_image_seo_reset_counter()
{
    unset($GLOBALS['vk_page_image_seo_index']);
}

add_action('template_redirect', 'vk_image_seo_reset_counter', 0);

function vk_image_seo_next_index()
{
    if (!isset($GLOBALS['vk_page_image_seo_index'])) {
        $GLOBALS['vk_page_image_seo_index'] = 0;
    }
    $GLOBALS['vk_page_image_seo_index']++;

    return (int) $GLOBALS['vk_page_image_seo_index'];
}

function vk_image_seo_get_domain_label()
{
    $host = wp_parse_url(home_url(), PHP_URL_HOST);
    $label = is_string($host) ? $host : '';
    if (defined('VK_IMAGE_SEO_DOMAIN_LABEL') && is_string(VK_IMAGE_SEO_DOMAIN_LABEL) && VK_IMAGE_SEO_DOMAIN_LABEL !== '') {
        $label = VK_IMAGE_SEO_DOMAIN_LABEL;
    }

    return (string) apply_filters('vk_image_seo_domain_label', $label);
}

/**
 * @param string|null $content_context
 */
function vk_image_seo_is_enabled($content_context = null)
{
    if (is_admin() && !wp_doing_ajax()) {
        return false;
    }
    if (is_feed()) {
        return false;
    }
    if ($content_context !== null) {
        $skip_contexts = ['rss', 'comment_text_rss'];
        if (in_array((string) $content_context, $skip_contexts, true)) {
            return false;
        }
    }

    return (bool) apply_filters('vk_image_seo_enabled', true);
}

function vk_image_seo_resolve_shop_heading()
{
    $title = '';
    if (function_exists('woocommerce_page_title')) {
        $title = (string) woocommerce_page_title(false);
    }
    if ($title === '' && function_exists('wc_get_page_id')) {
        $sid = wc_get_page_id('shop');
        if ($sid > 0) {
            $title = get_the_title($sid);
        }
    }

    return $title;
}

function vk_image_seo_get_page_heading()
{
    $title = '';

    if (function_exists('is_product') && is_product()) {
        $title = get_the_title();
    } elseif (function_exists('is_shop') && is_shop()) {
        $title = vk_image_seo_resolve_shop_heading();
    } elseif (is_singular()) {
        $title = get_the_title();
    } elseif (is_category() || is_tag() || is_tax()) {
        $title = single_term_title('', false);
    } elseif (is_post_type_archive()) {
        $title = post_type_archive_title('', false);
    } elseif (is_home() && !is_front_page()) {
        $title = single_post_title('', false);
    } elseif (is_search()) {
        $title = sprintf(
            __('Пошук: %s', 'ad-wp'),
            get_search_query()
        );
    } else {
        $title = get_bloginfo('name');
    }

    $title = wp_strip_all_tags((string) $title);
    if ($title === '') {
        $title = get_bloginfo('name');
    }

    return apply_filters('vk_image_seo_page_heading', $title);
}

/**
 * @return array
 */
function vk_image_seo_compute_generated_pair($attachment_id)
{
    $attachment_id = (int) $attachment_id;
    $n = vk_image_seo_next_index();
    $heading = vk_image_seo_get_page_heading();
    $domain = vk_image_seo_get_domain_label();
    $pair = vk_image_seo_build_alt_title($n, $heading, $domain);
    $manual_title = $attachment_id > 0
        ? (string) get_post_meta($attachment_id, '_vk_manual_img_title', true)
        : '';

    return [
        'alt' => $pair['alt'],
        'title_generated' => $pair['title'],
        'manual_title' => $manual_title,
    ];
}

function vk_image_seo_build_alt_title($n, $heading, $domain)
{
    $photo = __('фото', 'ad-wp');
    $sep = ' – ';

    if ($n <= 1) {
        $alt = $domain !== ''
            ? $heading . $sep . $domain
            : $heading;
        $title = $heading;
    } else {
        $suffix = $sep . $photo . ' ' . $n;
        $alt = $domain !== ''
            ? $heading . $sep . $domain . $suffix
            : $heading . $suffix;
        $title = $heading . $suffix;
    }

    return [
        'alt' => $alt,
        'title' => $title,
    ];
}

function vk_image_seo_is_decorative_skip(array $attr)
{
    $class = isset($attr['class']) ? (string) $attr['class'] : '';

    return (bool) preg_match('/\b(vk-img-seo--skip|img-seo-skip)\b/', $class);
}

function vk_image_seo_attachment_id_from_arg($attachment)
{
    if (is_object($attachment) && isset($attachment->ID)) {
        return (int) $attachment->ID;
    }

    return (int) $attachment;
}

function vk_filter_attachment_image_seo_attrs($attr, $attachment, $size)
{
    if (!vk_image_seo_is_enabled()) {
        return $attr;
    }

    if (!is_array($attr)) {
        $attr = [];
    }

    $attachment_id = vk_image_seo_attachment_id_from_arg($attachment);
    if ($attachment_id <= 0) {
        return $attr;
    }

    if (apply_filters('vk_image_seo_skip_attachment', false, $attachment_id, $attr)) {
        return $attr;
    }

    if (vk_image_seo_is_decorative_skip($attr)) {
        return $attr;
    }

    $seo = vk_image_seo_compute_generated_pair($attachment_id);

    $has_alt = isset($attr['alt']) && $attr['alt'] !== '';

    if (!$has_alt) {
        $attr['alt'] = $seo['alt'];
    }

    if ($seo['manual_title'] !== '') {
        $attr['title'] = $seo['manual_title'];
    } elseif (empty($attr['title'])) {
        $attr['title'] = $seo['title_generated'];
    }

    return $attr;
}

add_filter('wp_get_attachment_image_attributes', 'vk_filter_attachment_image_seo_attrs', 99, 3);

function vk_image_seo_content_img_tag($filtered_image, $context, $attachment_id)
{
    if (!vk_image_seo_is_enabled($context)) {
        return $filtered_image;
    }

    if (preg_match('/\b(vk-img-seo--skip|img-seo-skip)\b/', $filtered_image)) {
        return $filtered_image;
    }

    $attachment_id = (int) $attachment_id;

    if ($attachment_id > 0 && apply_filters('vk_image_seo_skip_attachment', false, $attachment_id, [])) {
        return $filtered_image;
    }

    $seo = vk_image_seo_compute_generated_pair($attachment_id);

    $has_non_empty_alt = false;
    if (preg_match('/\salt\s*=\s*(\'|")(?P<av>.*?)\1/is', $filtered_image, $m)) {
        $has_non_empty_alt = trim((string) $m['av']) !== '';
    }

    if ($has_non_empty_alt) {
        return $filtered_image;
    }

    if ($attachment_id > 0 && (string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true) !== '') {
        return $filtered_image;
    }

    $title = $seo['manual_title'] !== '' ? $seo['manual_title'] : $seo['title_generated'];

    return vk_image_seo_img_tag_set_attrs($filtered_image, $seo['alt'], $title);
}

add_filter('wp_content_img_tag', 'vk_image_seo_content_img_tag', 25, 3);

function vk_image_seo_img_tag_set_attrs($tag, $alt, $title)
{
    $alt = esc_attr($alt);
    $title = esc_attr($title);

    foreach (['alt' => $alt, 'title' => $title] as $name => $val) {
        $pattern = '/\s' . preg_quote($name, '/') . '\s*=\s*(["\'])(.*?)\1/is';
        if (preg_match($pattern, $tag)) {
            $tag = preg_replace($pattern, ' ' . $name . '="' . $val . '"', $tag, 1);
        } else {
            $tag = preg_replace('#<img#i', '<img ' . $name . '="' . $val . '"', $tag, 1);
        }
    }

    return $tag;
}




//  JSON-LD

if (!defined('WPSEO_VERSION')) {
    return;
}

/**
 * @param array $arr
 * @return array
 */
function vk_schema_array_deep_filter($arr)
{
    if (!is_array($arr)) {
        return $arr;
    }
    foreach ($arr as $k => $v) {
        if (is_array($v)) {
            $arr[$k] = vk_schema_array_deep_filter($v);
            if ($arr[$k] === []) {
                unset($arr[$k]);
            }
        } elseif ($v === null || $v === '') {
            unset($arr[$k]);
        }
    }
    return $arr;
}

function vk_schema_get_company_name()
{
    $name = 'VANNA KIMNATA';
    if (class_exists('WPSEO_Options')) {
        $yoast = WPSEO_Options::get('company_name');
        if (is_string($yoast) && $yoast !== '') {
            $name = wp_strip_all_tags($yoast);
        }
    }
    return (string) apply_filters('vk_schema_company_name', $name);
}

function vk_schema_default_organization_extra()
{
     $defaults = [
        'legalName' => 'ФОП Орешко В.А.',
        'areaServed' => 'UA',
        'priceRange' => '₴₴',
        'address' => [
            '@type' => 'PostalAddress',
            'addressCountry' => 'UA',
            'addressLocality' => 'Київ',
            'postalCode' => '02005',
            'streetAddress' => 'вул. Євгена Маланюка, 114Б',
        ],
        'openingHoursSpecification' => [
            [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'opens' => '09:00',
                'closes' => '18:00',
            ],
            [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => 'Saturday',
                'opens' => '10:00',
                'closes' => '15:00',
            ],
        ],
        'contactPoint' => [
            [
                '@type' => 'ContactPoint',
                'contactType' => 'customer service',
                'telephone' => '+380442907790',
                'email' => 'sales@vanna-kimnata.com',
                'availableLanguage' => ['uk', 'ru'],
            ],
            [
                '@type' => 'ContactPoint',
                'contactType' => 'B2B sales',
                'telephone' => '+380673822100',
                'email' => 'v.oreshko@ukr.net',
                'availableLanguage' => ['uk', 'ru'],
            ],
        ],
        'acceptedPaymentMethod' => [
            [
                '@type' => 'PaymentMethod',
                'paymentMethodType' => 'https://schema.org/ByBankTransferInAdvance',
                'name' => 'Безготівковий переказ',
            ],
            ['@type' => 'PaymentService', 'name' => 'LiqPay'],
            'Credit Card',
            [
                '@type' => 'PaymentMethod',
                'paymentMethodType' => 'https://schema.org/COD',
                'name' => 'Післяплата / накладений платіж',
            ],
        ],
        'brand' => [
            ['@type' => 'Brand', 'name' => 'JUVENTA'],
            ['@type' => 'Brand', 'name' => 'BOTTICELLI'],
        ],
        'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name' => 'Каталог товарів',
            'url' => home_url('/ua/'),
            'itemListElement' => [
                [
                    '@type' => 'OfferCatalog',
                    'name' => 'Меблі для ванної кімнати',
                    'url' => home_url('/ua/mebel-dlya-vannoy/'),
                ],
                [
                    '@type' => 'OfferCatalog',
                    'name' => 'Меблі для дому',
                    'url' => home_url('/ua/mebel-dlya-doma/'),
                ],
                [
                    '@type' => 'OfferCatalog',
                    'name' => 'Дитячі меблі',
                    'url' => home_url('/ua/detskaya-mebel/'),
                ],
            ],
        ],
        'hasMerchantReturnPolicy' => [
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => 'UA',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays' => 14,
            'returnMethod' => [
                'https://schema.org/ReturnByMail',
                'https://schema.org/ReturnInStore',
            ],
            'returnFees' => 'https://schema.org/ReturnShippingFees',
            'url' => (string) apply_filters('vk_schema_return_policy_url', home_url('/ua/return_policy')),
        ],
    ];

    return vk_schema_array_deep_filter(
        apply_filters('vk_schema_organization_defaults', $defaults)
    );
}

function vk_yoast_schema_organization($data)
{
    if (!is_array($data)) {
        return $data;
    }

    $base = vk_schema_default_organization_extra();
    $extra = apply_filters('vk_schema_organization_extra', []);
    $merged_extra = vk_schema_array_deep_filter(array_replace_recursive($base, is_array($extra) ? $extra : []));

    $data = array_replace_recursive($data, $merged_extra);

    $types = isset($data['@type']) ? $data['@type'] : 'Organization';
    if (!is_array($types)) {
        $types = [$types];
    }
    if (!in_array('OnlineStore', $types, true)) {
        $types[] = 'OnlineStore';
    }
    $data['@type'] = count($types) === 1 ? $types[0] : $types;

    return $data;
}

add_filter('wpseo_schema_organization', 'vk_yoast_schema_organization', 10, 1);

function vk_yoast_schema_website($data, $context = null)
{
    if (!is_array($data)) {
        return $data;
    }
    $data['inLanguage'] = apply_filters('vk_schema_website_language', 'uk-UA', $data, $context);
    return $data;
}

add_filter('wpseo_schema_website', 'vk_yoast_schema_website', 10, 2);

/**
 * @param array $graph
 * @param mixed $context
 * @return array
 */
function vk_schema_strip_breadcrumb_faq_from_graph($graph, $context = null)
{
    if (!is_array($graph)) {
        return $graph;
    }
    $strip = ['BreadcrumbList', 'FAQPage'];
    $out = [];
    foreach ($graph as $piece) {
        if (!is_array($piece) || empty($piece['@type'])) {
            $out[] = $piece;
            continue;
        }
        $t = $piece['@type'];
        $types = is_array($t) ? $t : [$t];
        $remove = false;
        foreach ($strip as $st) {
            if (in_array($st, $types, true)) {
                $remove = true;
                break;
            }
        }
        if (!$remove) {
            $out[] = $piece;
        }
    }

    return $out;
}

add_filter('wpseo_schema_graph', 'vk_schema_strip_breadcrumb_faq_from_graph', 5, 2);

function vk_schema_graph_has_product(array $graph)
{
    foreach ($graph as $piece) {
        if (!is_array($piece) || empty($piece['@type'])) {
            continue;
        }
        $t = $piece['@type'];
        $types = is_array($t) ? $t : [$t];
        if (in_array('Product', $types, true)) {
            return true;
        }
    }
    return false;
}

/**
 * @param WC_Product $product
 * @return array
 */
function vk_schema_product_gtin_fields($product)
{
    if (!$product instanceof WC_Product) {
        return [];
    }
    $raw = get_post_meta($product->get_id(), '_global_unique_id', true);
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $digits = preg_replace('/\D/', '', $raw);
    $len = strlen($digits);
    $map = [
        8 => 'gtin8',
        12 => 'gtin12',
        13 => 'gtin13',
        14 => 'gtin14',
    ];
    if (isset($map[$len])) {
        return [$map[$len] => $digits];
    }
    return [];
}

function vk_schema_get_product_brand_name($product_id)
{
    $terms = get_the_terms((int) $product_id, 'product_brand');
    if (is_wp_error($terms) || empty($terms)) {
        return '';
    }
    foreach ($terms as $t) {
        if ((int) $t->parent === 0) {
            return (string) $t->name;
        }
    }
    return (string) $terms[0]->name;
}

function vk_schema_get_product_image_urls($product)
{
    if (!$product instanceof WC_Product) {
        return [];
    }
    $ids = [];
    $thumb = $product->get_image_id();
    if ($thumb) {
        $ids[] = (int) $thumb;
    }
    foreach ($product->get_gallery_image_ids() as $gid) {
        $gid = (int) $gid;
        if ($gid && !in_array($gid, $ids, true)) {
            $ids[] = $gid;
        }
    }
    $urls = [];
    foreach ($ids as $aid) {
        $u = wp_get_attachment_image_url($aid, 'full');
        if ($u) {
            $urls[] = $u;
        }
    }

    return $urls;
}

function vk_schema_product_availability_url($product)
{
    if (!$product instanceof WC_Product) {
        return 'https://schema.org/InStock';
    }
    $status = $product->get_stock_status();
    $map = [
        'instock' => 'https://schema.org/InStock',
        'outofstock' => 'https://schema.org/OutOfStock',
        'onbackorder' => 'https://schema.org/BackOrder',
    ];
    return $map[$status] ?? 'https://schema.org/InStock';
}

function vk_schema_build_product_jsonld($product, $context = null)
{
    if (!$product instanceof WC_Product) {
        return null;
    }

    $url = get_permalink($product->get_id());
    if (!$url) {
        return null;
    }
    if (is_object($context) && !empty($context->canonical)) {
        $url = (string) $context->canonical;
    }

    $images = vk_schema_get_product_image_urls($product);
    if (!$images) {
        return null;
    }

    $sku = $product->get_sku();
    $product_id_str = $sku !== '' ? (string) $sku : (string) $product->get_id();

    $desc = (string) $product->get_short_description();
    if ($desc === '') {
        $desc = (string) $product->get_description();
    }
    $desc = wp_strip_all_tags($desc);
    if (strlen($desc) > 5000) {
        $desc = substr($desc, 0, 4997) . '…';
    }

//    $brand_name = vk_schema_get_product_brand_name($product->get_id());
    $price = $product->get_price();
    if ($price === '' || $price === null) {
        return null;
    }

    $valid_until = gmdate('Y-m-d', strtotime('+1 day'));

    $data = [
        '@type' => 'Product',
        '@id' => trailingslashit($url) . '#product',
        'name' => $product->get_name(),
        'sku' => $product_id_str,
        'image' => $images,
        'description' => $desc !== '' ? $desc : $product->get_name(),
        'offers' => [
            '@type' => 'Offer',
            'url' => $url,
            'priceCurrency' => get_woocommerce_currency(),
            'price' => wc_format_decimal((float) $price, wc_get_price_decimals()),
            'priceValidUntil' => $valid_until,
            'availability' => vk_schema_product_availability_url($product),
            'seller' => [
                '@type' => 'Organization',
                'name' => vk_schema_get_company_name(),
            ],
        ],
    ];

    $data = array_merge($data, vk_schema_product_gtin_fields($product));

//    if ($brand_name !== '') {
//        $data['brand'] = [
//            '@type' => 'Brand',
//            'name' => $brand_name,
//        ];
//    }

    return apply_filters('vk_schema_product_data', $data, $product, $context);
}

function vk_yoast_schema_graph_append_product($graph, $context)
{
    if (!is_array($graph) || !function_exists('is_product') || !is_product()) {
        return $graph;
    }
    if (!function_exists('wc_get_product')) {
        return $graph;
    }

    if (vk_schema_graph_has_product($graph)) {
        return $graph;
    }

    global $product;
    if (!$product instanceof WC_Product) {
        $product = wc_get_product(get_queried_object_id());
    }
    if (!$product instanceof WC_Product) {
        return $graph;
    }

    $piece = vk_schema_build_product_jsonld($product, $context);
    if (!is_array($piece)) {
        return $graph;
    }

    $graph[] = $piece;
    return $graph;
}

add_filter('wpseo_schema_graph', 'vk_yoast_schema_graph_append_product', 20, 2);
