<?php
add_theme_support('woocommerce');

add_filter('vk_color_attribute_slug', function () {
    return 'pa_color';
});


add_filter('woocommerce_available_variation', function ($data, $product, $variation) {
    $dims = '';

    $h = $product->get_length();
    $w = $product->get_width();
    $d = $product->get_height();
    if ($h && $w && $d) {
        $dims = $h . '×' . $w . '×' . $d;
    }

    if (!$dims) {
        $h = $variation->get_length();
        $w = $variation->get_width();
        $d = $variation->get_height();
        if ($h && $w && $d) {
            $dims = $h . '×' . $w . '×' . $d;
        }
    }

    if (!$dims) {
        $dims_slug = apply_filters('vk_dimensions_attribute_slug', null);
        $attrs = $data['attributes'] ?? array();
        if ($dims_slug && isset($attrs['attribute_' . $dims_slug])) {
            $dims = str_replace(array('x', 'х'), '×', $attrs['attribute_' . $dims_slug]);
        } else {
            foreach ($attrs as $val) {
                if ($val && preg_match('/\d+[x×х]\d+[x×х]\d+/u', $val)) {
                    $dims = str_replace(array('x', 'х'), '×', $val);
                    break;
                }
            }
        }
    }


    if (!$dims) {
        $dims = vk_get_simple_product_dims($product);
    }

    $data['vk_dimensions'] = $dims;

    $regular = (float)$variation->get_regular_price();
    $sale = (float)$variation->get_sale_price();
    $data['vk_regular_price_html'] = wc_price($regular);
    $data['vk_sale_price_html'] = $sale > 0 ? wc_price($sale) : '';
    $data['vk_savings'] = ($regular > 0 && $sale > 0 && $sale < $regular) ? ($regular - $sale) : 0;
    $data['vk_savings_html'] = $data['vk_savings'] > 0 ? wc_price($data['vk_savings']) : '';
    $data['vk_is_in_stock'] = $variation->is_in_stock();

    return $data;
}, 10, 3);

add_action('wp', function () {
    if (is_product()) {
        remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);
    }
    remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10);
    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);
    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50);
    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10);
    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_price', 10);
    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20);
    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
    add_action('woocommerce_single_product_summary', 'vk_summary_ordered_content', 10);

    remove_action('woocommerce_single_variation', 'woocommerce_single_variation', 10);
    remove_action('woocommerce_single_variation', 'woocommerce_single_variation_add_to_cart_button', 20);
    add_action('woocommerce_single_variation', 'vk_single_variation_content', 10);
    if (function_exists('remove_action')) {
        remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
    }
}, 20);

/**
 * Shared price+buttons block used by both variable and simple product templates.
 *
 * @param array $args {
 *   bool   $has_sale      Whether sale is active.
 *   string $savings_html  Formatted savings amount.
 *   string $regular_html  Formatted regular price.
 *   string $current_html  Formatted current (sale or regular) price.
 *   bool   $is_in_stock   Show "В наявності" badge.
 *   array  $btn_attrs     Extra HTML attributes for the submit button (e.g. ['name'=>'add-to-cart','value'=>'42']).
 * }
 */
function vk_render_price_block(array $args)
{
    $args = wp_parse_args($args, array(
            'has_sale' => false,
            'savings_html' => '',
            'regular_html' => '',
            'current_html' => '',
            'is_in_stock' => true,
            'btn_attrs' => array(),
            'button_tag' => 'button', // button | a
            'button_text' => __('КУПИТИ', 'ad-wp'),
            'button_href' => '',
            'button_class' => 'btn btn-solid vk-summary-add-to-cart',
            'current_price' => null,
            'is_variable' => false,
    ));

    $img_url = get_template_directory_uri() . '/assets/img';
    $extra = '';

    $is_in_stock = $args['is_in_stock'];
    $button_text = $args['button_text'];
    $button_class = $args['button_class'];

    if (!$is_in_stock) {
        $button_text = __('Немає в наявності', 'ad-wp');
        $button_class .= ' disabled not-in-stock';
    }

    foreach ($args['btn_attrs'] as $attr => $val) {
        $extra .= ' ' . esc_attr($attr) . '="' . esc_attr($val) . '"';
    }
    ?>
    <div class="vk-single-variation">
        <div class="vk-summary-price-block <?php echo $args['has_sale'] ? 'vk-summary-price-block--sale' : ''; ?>">
			<span class="vk-summary-price-savings"<?php echo !$args['has_sale'] ? ' style="display:none"' : ''; ?>>
				<?php echo wp_kses_post($args['savings_html']); ?><?php esc_html_e('економія', 'ad-wp'); ?>
			</span>
            <span class="vk-summary-price-old"<?php echo !$args['has_sale'] ? ' style="display:none"' : ''; ?>>
				<?php echo wp_kses_post($args['regular_html']); ?>
			</span>
            <span class="vk-summary-price-current"><?php echo wp_kses_post($args['current_html']); ?></span>
        </div>

        <div class="vk-summary-price-right">

            <div class="product-archive-card__availability vk-summary-availability-inner js-stock-label">
                <?php if ($is_in_stock) : ?>
                    <i class="fas fa-check-circle"></i>
                    <span><?php esc_html_e('В наявності', 'ad-wp'); ?></span>
                <?php else : ?>
                    <i class="not-in-stock fas fa-circle-xmark"></i>
                    <span class="not-in-stock"><?php _e('Немає в наявності', 'ad-wp'); ?></span>
                <?php endif; ?>
            </div>
            <?php if ($is_in_stock) : ?>
                <div class="product-archive-card__availability vk-summary-availability-inner js-not-in-stock"
                     style="display: none;">
                    <i class="not-in-stock fas fa-circle-xmark"></i>
                    <span class="not-in-stock"><?php _e('Немає в наявності', 'ad-wp'); ?></span>
                </div>
            <?php endif; ?>

            <div class="vk-summary-buttons">
                <?php if ($is_in_stock) : ?>
                    <?php if ($args['button_tag'] === 'a') : ?>
                        <a href="<?php echo esc_url($args['button_href']); ?>"
                           class="<?php echo esc_attr($button_class); ?>"<?php echo $extra; // phpcs:ignore ?>>
                            <img src="<?php echo esc_url($img_url . '/buy.svg'); ?>"
                                 style="width: 20px;height: 20px;"
                                 width="20" height="20" alt=""
                                 aria-hidden="true">
                            <?php echo esc_html($button_text); ?>
                        </a>
                    <?php else : ?>
                        <button type="submit"
                                <?php echo !$is_in_stock ? 'disabled' : ''; ?>
                                class="<?php echo esc_attr($button_class); ?>"<?php echo $extra; // phpcs:ignore ?>>
                            <img src="<?php echo esc_url($img_url . '/buy.svg'); ?>" width="20" height="20" alt=""
                                 style="width: 20px;height: 20px;"
                                 aria-hidden="true">
                            <?php echo esc_html($button_text); ?>
                        </button>
                    <?php endif; ?>
                <?php endif; ?>

                <?php
                if (defined('VK_PB_INSTALLMENTS_NUMBER')
                        && VK_PB_INSTALLMENTS_NUMBER > 0
                        && $args['current_price']
                        && $args['current_price'] > 0
                        && $is_in_stock) :
                    $sum = (int)$args['current_price'] / VK_PB_INSTALLMENTS_NUMBER;
                    $sum = round($sum, 2);
                    $text = __('В КРЕДИТ ВІД', 'ad-wp');
                    $text .= ' ' . $sum . '/' . __('міс', 'ad-wp'); ?>

                    <button type="button" class="btn btn-outline vk-summary-credit-btn js-buy-credit-btn"
                            data-is-variable="<?php echo $args['is_variable'] ? 'true' : 'false'; ?>">
                        <?php echo $text; ?>
                    </button>
                <?php endif;

                ?>
            </div>
        </div>
    </div>
    <?php
}

function vk_single_variation_content()
{
    global $product;
    if (!$product || !$product->is_type('variable')) {
        return;
    }
    $variations = $product->get_available_variations();
    $first = !empty($variations) ? $variations[0] : null;
    $savings_html = $first && !empty($first['vk_savings_html']) ? $first['vk_savings_html'] : '';
    $regular_html = $first && !empty($first['vk_regular_price_html']) ? $first['vk_regular_price_html'] : '';
    $sale_html = $first && !empty($first['vk_sale_price_html']) ? $first['vk_sale_price_html'] : ($first && !empty($first['display_price']) ? wc_price($first['display_price']) : $regular_html);
    $has_sale = $first && !empty($first['vk_savings']) && $first['vk_savings'] > 0;

    echo '<div class="woocommerce-variation single_variation" style="display:none"></div>';

    $current_price = $product->is_type('variable') ? $product->get_variation_price('min', false) : $product->get_price();
    vk_render_price_block(array(
            'has_sale' => $has_sale,
            'savings_html' => $savings_html,
            'regular_html' => $regular_html,
            'current_html' => $sale_html ?: $regular_html,
            'is_in_stock' => true,
            'current_price' => $current_price,
            'is_variable' => $product->is_type('variable'),
    ));
    ?>
    <input type="hidden" name="add-to-cart" value="<?php echo absint($product->get_id()); ?>">
    <input type="hidden" name="product_id" value="<?php echo absint($product->get_id()); ?>">
    <input type="hidden" name="variation_id" class="variation_id" value="0">
    <input type="hidden" name="quantity" value="1">
    <?php
}

function vk_get_simple_product_dims($product)
{
    $attributes = $product->get_attributes();
    $dim_h = '';
    $dim_w = '';
    $dim_d = '';

    foreach ($attributes as $attr_name => $attr) {
        $slug = sanitize_title($attr_name);
        if ($attr->is_taxonomy()) {
            $terms = wc_get_product_terms($product->get_id(), $attr_name, array('fields' => 'names'));
            $val = !empty($terms) ? $terms[0] : '';
        } else {
            $opts = $attr->get_options();
            $val = !empty($opts) ? $opts[0] : '';
        }
        if (in_array($slug, array('pa_vysota', 'vysota'), true)) {
            $dim_h = $val;
        }
        if (in_array($slug, array('pa_shyryna', 'shyryna'), true)) {
            $dim_w = $val;
        }
        if (in_array($slug, array('pa_hlybyna', 'hlybyna'), true)) {
            $dim_d = $val;
        }
    }

    if ($dim_h && $dim_w && $dim_d) {
        return $dim_h . '×' . $dim_w . '×' . $dim_d;
    }

    $h = $product->get_length();
    $w = $product->get_width();
    $d = $product->get_height();
    if ($h && $w && $d) {
        return $h . '×' . $w . '×' . $d;
    }

    return '';
}

function vk_simple_product_price_cart($product)
{
    $regular = (float)$product->get_regular_price();
    $sale = (float)$product->get_sale_price();
    $has_sale = $sale > 0 && $sale < $regular;
    $savings = $has_sale ? ($regular - $sale) : 0;

    $regular_html = $regular > 0 ? wc_price($regular) : '';
    $sale_html = $has_sale ? wc_price($sale) : '';
    $savings_html = $savings > 0 ? wc_price($savings) : '';
    $current_html = $sale_html ?: $regular_html;

    $is_in_stock = $product->is_in_stock();
    $product_id = $product->get_id();

    $is_ajax_simple = (
            $product->is_type('simple')
            && $product->is_purchasable()
            && $product->is_in_stock()
            && $product->supports('ajax_add_to_cart')
    );

    $btn_attrs = array();

    if ($is_ajax_simple) {
        $button_href = add_query_arg('add-to-cart', $product_id, wc_get_cart_url());

        $btn_attrs = array(
                'data-quantity' => '1',
                'data-product_id' => (string)$product_id,
                'data-product_sku' => (string)$product->get_sku(),
                'aria-label' => $product->add_to_cart_description(),
                'rel' => 'nofollow',
        );
    } else {
        $button_href = $product->get_permalink();
    }
    ?>
    <div class="vk-summary-price-row">
        <?php do_action('woocommerce_before_add_to_cart_form'); ?>

        <?php
        $current_price = $product->is_type('variable') ? $product->get_variation_price('min', false) : $product->get_price();
        vk_render_price_block(array(
                'has_sale' => $has_sale,
                'savings_html' => $savings_html,
                'regular_html' => $regular_html,
                'current_html' => $current_html,
                'is_in_stock' => $is_in_stock,
                'button_tag' => 'a',
                'button_href' => $button_href,
                'button_class' => $is_ajax_simple
                        ? 'btn btn-solid vk-summary-add-to-cart button add_to_cart_button ajax_add_to_cart'
                        : 'btn btn-solid vk-summary-add-to-cart',
                'btn_attrs' => $btn_attrs,
                'current_price' => $current_price,
                'is_variable' => $product->is_type('variable'),
        ));
        ?>

        <?php do_action('woocommerce_after_add_to_cart_form'); ?>
    </div>
    <?php
}

function vk_summary_ordered_content()
{
    global $product;

    if (!$product) {
        return;
    }

    if ($product->is_type('variable')) {
        vk_render_variable_color_swatches_ui($product);
        ?>
        <div class="vk-summary-row--dims">
            <span class="vk-summary-row__label"><?php esc_html_e('Габарити (ВхШхГ), см', 'ad-wp'); ?></span>
            <span class="vk-summary-row__value vk-summary-dims-value">—</span>
        </div>
        <?php
        woocommerce_template_single_excerpt();
        woocommerce_template_single_add_to_cart();
        return;
    }

    $color_name = '';
    $all_attributes = $product->get_attributes();

    $configured_slug = apply_filters('vk_color_attribute_slug', null);
    $color_slug_candidates = array_filter(array_unique(array(
            $configured_slug ? sanitize_title($configured_slug) : null,
            'pa_color',
    )));

    $found_attr_key = null;
    foreach ($color_slug_candidates as $candidate) {
        foreach ($all_attributes as $attr_name => $attr_obj) {
            if (sanitize_title($attr_name) === $candidate) {
                $found_attr_key = $attr_name;
                break 2;
            }
        }
    }

    if ($found_attr_key) {
        $attr = $all_attributes[$found_attr_key];
        if ($attr->is_taxonomy()) {
            $terms = wc_get_product_terms($product->get_id(), $found_attr_key, array('fields' => 'names'));
            $color_name = !empty($terms) ? $terms[0] : '';
        } else {
            $opts = $attr->get_options();
            $color_name = !empty($opts) ? $opts[0] : '';
        }
    }

    if ($color_name) {
        $img_id = $product->get_image_id();
        $img_src = '';
        if ($img_id) {
            $img_src = wp_get_attachment_image_url($img_id, 'woocommerce_thumbnail');
            if (!$img_src) {
                $img_src = wp_get_attachment_image_url($img_id, 'thumbnail');
            }
            if (!$img_src) {
                $img_src = wp_get_attachment_image_url($img_id, 'full');
            }
        }
        if (!$img_src) {
            $img_src = wc_placeholder_img_src();
        }

        $img_alt = $img_id ? trim(wp_strip_all_tags(get_post_meta($img_id, '_wp_attachment_image_alt', true))) : '';
        if (!$img_alt) {
            $img_alt = $color_name;
        }
        ?>
        <div class="vk-summary-attr vk-summary-attr--color">
            <label class="vk-summary-attr__label">
                <?php echo esc_html__('Колір', 'ad-wp'); ?>:
                <span class="vk-summary-attr__color-name"><?php echo esc_html($color_name); ?></span>
            </label>
            <div class="vk-summary-attr__value">
                <div class="vk-summary-color-thumbs" role="listbox" aria-label="<?php esc_attr_e('Колір', 'ad-wp'); ?>">
                    <div class="vk-summary-color-thumb is-selected" role="option" aria-selected="true">
                        <img src="<?php echo esc_url($img_src); ?>" alt="<?php echo esc_attr($img_alt); ?>" width="80"
                             height="80" loading="eager">
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    $dims_str = vk_get_simple_product_dims($product);
    if ($dims_str) {
        echo '<div class="vk-summary-row--dims">';
        echo '<span class="vk-summary-row__label">' . esc_html__('Габарити (ВхШхГ), см', 'ad-wp') . '</span>';
        echo '<span class="vk-summary-row__value vk-summary-dims-value">' . esc_html($dims_str ?: '—') . '</span>';
        echo '</div>';
    }

    echo '<div class="vk-summary-desc">';
    woocommerce_template_single_excerpt();
    echo '</div>';

    vk_simple_product_price_cart($product);
}

function vk_render_variable_color_swatches_ui($product)
{
    if (!$product || !$product->is_type('variable')) {
        return;
    }

    $available_variations = $product->get_available_variations();
    $attributes = $product->get_variation_attributes();

    if (empty($available_variations) || empty($attributes)) {
        return;
    }

    $configured_slug = apply_filters('vk_color_attribute_slug', null);
    $color_taxonomy = $configured_slug ? sanitize_title($configured_slug) : 'pa_color';

    if (empty($attributes[$color_taxonomy])) {
        // fallback: first attribute
        $attribute_keys = array_keys($attributes);
        if (empty($attribute_keys)) {
            return;
        }
        $color_taxonomy = $attribute_keys[0];
    }

    $items = array();

    foreach ($available_variations as $variation) {
        $attr_key = 'attribute_' . sanitize_title($color_taxonomy);
        $value = isset($variation['attributes'][$attr_key]) ? $variation['attributes'][$attr_key] : '';

        if (!$value || isset($items[$value])) {
            continue;
        }

        $name = $value;
        if (taxonomy_exists($color_taxonomy)) {
            $term = get_term_by('slug', $value, $color_taxonomy);
            if ($term && !is_wp_error($term)) {
                $name = $term->name;
            }
        }

        $img = '';
        if (!empty($variation['image']['thumb_src'])) {
            $img = $variation['image']['thumb_src'];
        } elseif (!empty($variation['image']['src'])) {
            $img = $variation['image']['src'];
        } else {
            $img = wc_placeholder_img_src();
        }

        $items[$value] = array(
                'name' => $name,
                'img' => $img,
        );
    }

    if (empty($items)) {
        return;
    }

    $first_key = array_key_first($items);
    ?>
    <div class="vk-summary-attr vk-summary-attr--color vk-variable-swatches">
        <label class="vk-summary-attr__label">
            <?php echo esc_html__('Колір', 'ad-wp'); ?>:
            <span class="vk-summary-attr__color-name"><?php echo esc_html($items[$first_key]['name']); ?></span>
        </label>

        <div class="vk-summary-attr__value">
            <div class="vk-summary-color-thumbs" role="listbox"
                 aria-label="<?php esc_attr_e('Виберіть колір', 'ad-wp'); ?>">
                <?php foreach ($items as $value => $item) : ?>
                    <button
                            type="button"
                            class="vk-summary-color-thumb <?php echo $value === $first_key ? 'is-selected' : ''; ?>"
                            data-value="<?php echo esc_attr($value); ?>"
                            data-name="<?php echo esc_attr($item['name']); ?>"
                            role="option"
                            aria-selected="<?php echo $value === $first_key ? 'true' : 'false'; ?>"
                    >
                        <img src="<?php echo esc_url($item['img']); ?>" alt="<?php echo esc_attr($item['name']); ?>"
                             width="80" height="80" loading="lazy">
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
}

array_map(function ($file) {
    $file = "/inc/woocommerce/{$file}.php";
    if (!locate_template($file, true, true)) {
        echo sprintf(__('Error locating <code>%s</code> for inclusion.', 'revise'), $file);
    }
}, [
        'ajax',
]);

function get_product_cat_slug_path($term)
{
    $slugs = [];

    $ancestors = get_ancestors($term->term_id, 'product_cat');
    $ancestors = array_reverse($ancestors);

    foreach ($ancestors as $ancestor_id) {
        $ancestor = get_term($ancestor_id, 'product_cat');
        if (!is_wp_error($ancestor)) {
            $slugs[] = $ancestor->slug;
        }
    }

    $slugs[] = $term->slug;

    return implode('/', $slugs);
}

function build_category_composite_url($category_term, array $segments)
{

    if (!$category_term || empty($segments)) {
        return '';
    }

    $category_path = get_product_cat_slug_path($category_term);

    $path = '/product-category/' . $category_path . '/';

    foreach ($segments as $segment) {
        $path .= trim($segment, '/') . '/';
    }

    return home_url($path);
}

function get_category_series_url($category_term, $series_term)
{
    return build_category_composite_url(
            $category_term,
            [
                    'series',
                    $series_term->slug,
            ]
    );
}


function vk_get_series_image_attachment_for_category($series_term, $category_term)
{
    $series_term_id = 0;
    if ($series_term && is_a($series_term, 'WP_Term')) {
        $series_term_id = (int)$series_term->term_id;
    } elseif (is_numeric($series_term)) {
        $series_term_id = (int)$series_term;
    }

    if (!$series_term_id) {
        return 0;
    }

    $category_term_id = 0;
    if ($category_term && is_a($category_term, 'WP_Term')) {
        $category_term_id = (int)$category_term->term_id;
    } elseif (is_numeric($category_term)) {
        $category_term_id = (int)$category_term;
    }

    if ($category_term_id && function_exists('get_field')) {
        $rows = get_field('series_image', 'product_brand_' . $series_term_id);
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $row_cat = isset($row['category']) ? (int)$row['category'] : 0;
                if ($row_cat !== $category_term_id || empty($row['image'])) {
                    continue;
                }
                $img = $row['image'];
                $id = 0;
                if (is_array($img)) {
                    $id = !empty($img['ID']) ? (int)$img['ID'] : (!empty($img['id']) ? (int)$img['id'] : 0);
                } elseif (is_numeric($img)) {
                    $id = (int)$img;
                }
                if ($id) {
                    return $id;
                }
            }
        }
    }

    return (int)get_term_meta($series_term_id, 'thumbnail_id', true);
}


function get_category_all_series_url($category_term)
{
    if (!$category_term || is_wp_error($category_term)) {
        return '';
    }

    return build_category_composite_url(
            $category_term,
            [
                    'series',
            ]
    );
}

function get_category_price_cluster_url($category_term, $price_cluster_term)
{
    return build_category_composite_url(
            $category_term,
            [
                    'price/' . $price_cluster_term->slug,
            ]
    );
}

add_filter('wpseo_breadcrumb_links', function ($links) {

    if (is_tax('product_cat')) {

        $queried_term = get_queried_object();

        if (!$queried_term || !is_a($queried_term, 'WP_Term')) {
            return $links;
        }

        $top_level_term = $queried_term;

        while ((int)$top_level_term->parent !== 0) {

            $parent_term = get_term($top_level_term->parent, 'product_cat');

            if (!$parent_term || is_wp_error($parent_term)) {
                break;
            }

            $top_level_term = $parent_term;
        }

        $top_level_link = get_term_link($top_level_term);

        if (is_wp_error($top_level_link)) {
            return $links;
        }

        $series_slug = (string)get_query_var('series');
        $series_archive = (bool)get_query_var('series_archive');
        $price_cluster = get_query_var('price_cluster');

        $home_link = (isset($links[0]) && is_array($links[0]))
                ? $links[0]
                : [
                        'url' => home_url('/'),
                        'text' => __('Головна', 'ad-wp'),
                ];

        $chain = [$home_link];

        $chain[] = [
                'url' => $top_level_link,
                'text' => __('Категорії', 'ad-wp'),
        ];

        $ancestor_ids = array_reverse(
                get_ancestors($queried_term->term_id, 'product_cat')
        );

        foreach ($ancestor_ids as $ancestor_id) {

            if ((int)$ancestor_id === (int)$top_level_term->term_id) {
                continue;
            }

            $ancestor = get_term($ancestor_id, 'product_cat');

            if (!$ancestor || is_wp_error($ancestor)) {
                continue;
            }

            $ancestor_link = get_term_link($ancestor);

            if (is_wp_error($ancestor_link)) {
                continue;
            }

            $chain[] = [
                    'url' => $ancestor_link,
                    'text' => $ancestor->name,
            ];
        }

        $queried_link = get_term_link($queried_term);

        if (is_wp_error($queried_link)) {
            return $links;
        }

        $chain[] = [
                'url' => $queried_link,
                'text' => $queried_term->name,
        ];

        // Price cluster archive
        if (!empty($price_cluster)) {

            $price_cluster_term = get_term_by(
                    'slug',
                    $price_cluster,
                    'price_cluster'
            );

            if ($price_cluster_term && !is_wp_error($price_cluster_term)) {

                $chain[] = [
                        'url' => '',
                        'text' => $price_cluster_term->name,
                ];
            }

            return $chain;
        }

        // /category/series/
        if ($series_archive && empty($series_slug)) {

            $chain[] = [
                    'url' => '',
                    'text' => sprintf(
                            __('Серії %s', 'ad-wp'),
                            $queried_term->name
                    ),
            ];

            return $chain;
        }

        // /category/series/leo/
        if (!empty($series_slug)) {

            $series_term = get_term_by(
                    'slug',
                    $series_slug,
                    'product_brand'
            );

            if (!$series_term || is_wp_error($series_term)) {
                return $chain;
            }

            if (function_exists('get_category_all_series_url')) {

                $chain[] = [
                        'url' => get_category_all_series_url($queried_term),
                        'text' => sprintf(
                                __('Серії %s', 'ad-wp'),
                                $queried_term->name
                        ),
                ];
            }

            $chain[] = [
                    'url' => '',
                    'text' => $series_term->name,
            ];

            return $chain;
        }

        return $chain;
    }

    if (!is_singular('product')) {
        return $links;
    }

    global $post;

    $new_links = [];
    $new_links[] = $links[0]; // Home

    $terms = get_the_terms($post->ID, 'product_cat');
    if (empty($terms) || is_wp_error($terms)) {
        return $links;
    }

    $deepest = null;
    $max_depth = -1;

    foreach ($terms as $term) {
        $depth = count(get_ancestors($term->term_id, 'product_cat'));
        if ($depth > $max_depth) {
            $max_depth = $depth;
            $deepest = $term;
        }
    }

    if (!$deepest) {
        return $links;
    }

    $ancestors = array_reverse(
            get_ancestors($deepest->term_id, 'product_cat')
    );

    foreach ($ancestors as $ancestor_id) {
        $ancestor = get_term($ancestor_id, 'product_cat');
        if (!is_wp_error($ancestor)) {
            $ancestor_text = ((int)$ancestor->parent === 0)
                    ? __('Категорії', 'ad-wp')
                    : $ancestor->name;
            $new_links[] = [
                    'url' => get_term_link($ancestor),
                    'text' => $ancestor_text,
            ];
        }
    }

    $deepest_text = ((int)$deepest->parent === 0)
            ? __('Категорії', 'ad-wp')
            : $deepest->name;
    $new_links[] = [
            'url' => get_term_link($deepest),
            'text' => $deepest_text,
    ];

    $price_terms = get_the_terms($post->ID, 'price_cluster');
    if (!empty($price_terms) && !is_wp_error($price_terms)) {

        $price_cluster = $price_terms[0];

        if (function_exists('get_category_price_cluster_url')) {
            $new_links[] = [
                    'url' => get_category_price_cluster_url($deepest, $price_cluster),
                    'text' => $price_cluster->name,
            ];
        }
    }

    $new_links[] = [
            'url' => '',
            'text' => get_the_title($post),
    ];

    return $new_links;
});

/**
 * @return string
 */
function vanna_get_mini_cart_fragment_html()
{
    if (!class_exists('WooCommerce') || !WC()->cart) {
        return '';
    }
    ob_start();
    if (WC()->cart->is_empty()) {
        echo '<p class="header__mini-cart-empty">' . esc_html__('Ваш кошик порожній', 'ad-wp') . '</p>';
    } else {
        echo '<div class="header__mini-cart-items">';
        foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
            $_product = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);
            $product_id = apply_filters('woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key);
            if (!$_product || !$_product->exists() || $cart_item['quantity'] <= 0) {
                continue;
            }
            $product_permalink = apply_filters('woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink($cart_item) : '', $cart_item, $cart_item_key);
            $gtm_item = function_exists('vk_gtm_build_item') ? vk_gtm_build_item($_product, (int)$cart_item['quantity'], 0, 'Cart', 'list_cart') : null; ?>
            <div class="header__mini-cart-item"<?php echo $gtm_item ? ' data-gtm-item="' . esc_attr(wp_json_encode($gtm_item)) . '"' : ''; ?>>
                <div class="header__mini-cart-item-image">
                    <?php
                    $thumbnail = apply_filters('woocommerce_cart_item_thumbnail', $_product->get_image(), $cart_item, $cart_item_key);
                    if (!$product_permalink) {
                        echo $thumbnail;
                    } else {
                        printf('<a href="%s">%s</a>', esc_url($product_permalink), $thumbnail);
                    }
                    ?>
                </div>
                <div class="header__mini-cart-item-details">
                    <div class="header__mini-cart-item-name">
                        <?php
                        if (!$product_permalink) {
                            echo wp_kses_post(apply_filters('woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key) . '&nbsp;');
                        } else {
                            echo wp_kses_post(apply_filters('woocommerce_cart_item_name', sprintf('<a href="%s">%s</a>', esc_url($product_permalink), $_product->get_name()), $cart_item, $cart_item_key));
                        }
                        ?>
                    </div>
                    <div class="header__mini-cart-item-meta">
                        <?php echo wc_get_formatted_cart_item_data($cart_item); ?>
                        <div class="header__mini-cart-item-quantity">
                            <?php echo esc_html($cart_item['quantity']); ?>
                            × <?php echo apply_filters('woocommerce_cart_item_price', WC()->cart->get_product_price($_product), $cart_item, $cart_item_key); ?>
                        </div>
                    </div>
                </div>
                <div class="header__mini-cart-item-remove">
                    <a href="#"
                       class="header__mini-cart-remove-link"
                       aria-label="<?php echo esc_attr__('Remove this item', 'woocommerce'); ?>"
                       data-product_id="<?php echo esc_attr($product_id); ?>"
                       data-product_sku="<?php echo esc_attr($_product->get_sku()); ?>"
                       data-cart_item_key="<?php echo esc_attr($cart_item_key); ?>">
                        ×
                    </a>
                </div>
            </div>
            <?php
        }
        echo '</div>';
    }
    if (!WC()->cart->is_empty()) {
        ?>
        <div class="header__mini-cart-footer">
            <div class="header__mini-cart-total">
                <strong><?php _e('Разом:', 'ad-wp'); ?></strong>
                <span><?php echo WC()->cart->get_cart_total(); ?></span>
            </div>
            <div class="header__mini-cart-buttons">
                <?php /*
                <a href="<?php echo esc_url(wc_get_cart_url()); ?>" class="header__mini-cart-button header__mini-cart-button--view"> 
                    <?php _e('Переглянути кошик', 'ad-wp'); ?>
                </a>
                */ ?>
                <a href="<?php echo esc_url(wc_get_checkout_url()); ?>"
                   class="header__mini-cart-button header__mini-cart-button--checkout">
                    <?php _e('Оформити замовлення', 'ad-wp'); ?>
                </a>
            </div>
        </div>
        <?php
    }
    return ob_get_clean();
}


add_filter('woocommerce_add_to_cart_fragments', function ($fragments) {
    if (!function_exists('vanna_get_mini_cart_fragment_html')) {
        return $fragments;
    }
    $fragments['#js-mini-cart-fragments'] = '<div id="js-mini-cart-fragments">' . vanna_get_mini_cart_fragment_html() . '</div>';
    $count = class_exists('WooCommerce') && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    $fragments['#js-cart-count-fragment'] = $count > 0
            ? '<span id="js-cart-count-fragment"><span class="header__cart-count">' . $count . '</span></span>'
            : '<span id="js-cart-count-fragment"></span>';
    return $fragments;
});

add_filter('woocommerce_update_order_review_fragments', function ($fragments) {
    if (!WC()->cart) {
        return $fragments;
    }
    ob_start();
    wc_cart_totals_order_total_html();
    $total_html = ob_get_clean();
    $fragments['#checkout-summary-total'] =
            '<span class="value" id="checkout-summary-total">' . $total_html . '</span>';
    return $fragments;
});

add_action('wp_ajax_vanna_remove_cart_item', 'vanna_ajax_remove_cart_item');
add_action('wp_ajax_nopriv_vanna_remove_cart_item', 'vanna_ajax_remove_cart_item');

function vanna_ajax_remove_cart_item()
{
    check_ajax_referer('adwp_nonce', 'nonce');
    if (!isset($_POST['cart_item_key']) || !class_exists('WooCommerce')) {
        wp_send_json_error();
    }
    $key = sanitize_text_field(wp_unslash($_POST['cart_item_key']));
    WC()->cart->remove_cart_item($key);
    wp_send_json_success([
            'html' => vanna_get_mini_cart_fragment_html(),
            'count' => WC()->cart->get_cart_contents_count(),
    ]);
}

add_action('woocommerce_shipping_init', 'init_vk_delivery_shipping_method');

function init_vk_delivery_shipping_method()
{

    class WC_VK_Delivery_Shipping extends WC_Shipping_Method
    {
        public function __construct($instance_id = 0)
        {
            $this->id = 'vk_delivery';
            $this->instance_id = absint($instance_id);

            $this->method_title = __('VK Delivery', 'ad-wp');
            $this->method_description = __('Delivery by Vanna-Kimnata courier', 'ad-wp');

            $this->supports = [
                    'shipping-zones',
                    'instance-settings',
                    'instance-settings-modal',
            ];

            $this->init();

            $this->enabled = $this->get_option('enabled');
            $this->title = $this->get_option('title');

            add_action(
                    'woocommerce_update_options_shipping_' . $this->id . '_' . $this->instance_id,
                    [$this, 'process_admin_options']
            );
        }

        public function init()
        {
            $this->init_instance_form_fields();
            $this->init_settings();

            $this->title = $this->get_option('title');

            add_action(
                    'woocommerce_update_options_shipping_' . $this->id,
                    [$this, 'process_admin_options']
            );
        }

        public function init_instance_form_fields()
        {
            $this->instance_form_fields = [

                    'enabled' => [
                            'title' => __('Enable', 'ad-wp'),
                            'type' => 'checkbox',
                            'default' => 'yes'
                    ],

                    'title' => [
                            'title' => __('Title', 'ad-wp'),
                            'type' => 'text',
                            'default' => __('Delivery by Vanna-Kimnata courier', 'ad-wp'),
                    ],

                    'cost' => [
                            'title' => __('Cost', 'ad-wp'),
                            'type' => 'price',
                            'default' => '0'
                    ],

            ];
        }

        public function calculate_shipping($package = [])
        {
            if ($this->enabled !== 'yes') {
                return;
            }

            $cost = $this->get_option('cost');

            $rate = [
                    'id' => $this->id . ':' . $this->instance_id,
                    'label' => $this->title,
                    'cost' => $cost,
            ];

            $this->add_rate($rate);
        }
    }
}

add_filter('woocommerce_shipping_methods', 'add_vk_delivery_shipping_method');

function add_vk_delivery_shipping_method($methods)
{
    $methods['vk_delivery'] = 'WC_VK_Delivery_Shipping';
    return $methods;
}

add_action('woocommerce_cart_calculate_fees', 'vk_local_pickup_discount');

function vk_local_pickup_discount($cart)
{
    if (is_admin() && !defined('DOING_AJAX')) {
        return;
    }

    foreach ($cart->get_fees() as $fee) {
        if (strpos($fee->name, 'Local pickup discount') !== false) {
            return;
        }
    }

    $chosen_methods = WC()->session->get('chosen_shipping_methods');

    if (empty($chosen_methods)) {
        return;
    }

    $chosen = $chosen_methods[0];

    if (0 === strpos($chosen, 'local_pickup')) {
        list($method_id, $instance_id) = explode(':', $chosen);

        $settings = get_option("woocommerce_local_pickup_{$instance_id}_settings");

        $percent = isset($settings['pickup_discount']) ? floatval($settings['pickup_discount']) : 0;

        if ($percent <= 0) {
            return;
        }

        $subtotal = $cart->get_subtotal();
        $discount = wc_format_decimal($subtotal * ($percent / 100));

        $cart->add_fee(
                sprintf(__('Local pickup discount (%s%%)', 'ad-wp'), $percent),
                -$discount
        );
    }
}

add_filter('woocommerce_shipping_instance_form_fields_local_pickup', function ($fields) {

    $fields['pickup_discount'] = array(
            'title' => 'Скидка (%)',
            'type' => 'number',
            'description' => 'Вкажіть відсоток знижки при виборі самовивозу',
            'default' => '0',
            'desc_tip' => true,
    );

    return $fields;

});

add_filter('woocommerce_cart_shipping_method_full_label', 'vk_local_pickup_chip', 10, 2);

function vk_local_pickup_chip($label, $method)
{
    if ($method->method_id === 'local_pickup') {

        $instance_id = $method->instance_id;

        $settings = get_option("woocommerce_local_pickup_{$instance_id}_settings");

        $discount = isset($settings['pickup_discount']) ? $settings['pickup_discount'] : '';

        if ($discount) {
            $chip = '<span class="pickup-discount-chip">' . "−" . esc_html($discount) . '%</span>';
        }

        $label .= ' ' . $chip;

        $text = sprintf(
                __('By choosing local pickup you receive an extra %s discount.', 'ad-wp'),
                '<strong>' . esc_html($discount) . '%</strong>'
        );
        $address = get_field('warehouse_address_short', 'option');

        $extra = '
        <div class="pickup-extra-info">
            <p class="pickup-highlight">
                ' . wp_kses_post($text) . '
            </p>

            <p class="pickup-address">
                <strong>' . __('Address', 'ad-wp') . ':</strong>
                <span>
                    ' . wp_kses_post($address) . '
                </span>
            </p>
        </div>';

        $label .= $extra;
    }

    return $label;
}

add_filter('woocommerce_checkout_fields', 'vk_minimal_checkout_fields');

function vk_minimal_checkout_fields($fields)
{
    $allowed_billing = [
            'billing_first_name',
            'billing_last_name',
            'billing_phone',
            'billing_email'
    ];

    foreach ($fields['billing'] as $key => $field) {
        if (!in_array($key, $allowed_billing)) {
            unset($fields['billing'][$key]);
        }
    }

    $fields['shipping'] = [];

    unset($fields['order']['order_comments']);

    $fields['billing']['billing_phone']['required'] = true;
    $fields['billing']['billing_phone']['label'] = __('Phone number', 'ad-wp');
    $fields['billing']['billing_email']['required'] = true;
    $fields['billing']['billing_email']['label'] = __('Email address', 'ad-wp');

    $fields['order']['newsletter'] = [
            'type' => 'checkbox',
            'label' => __('I agree to receive information about promotions by email', 'ad-wp'),
            'required' => false,
    ];

    return $fields;
}

add_filter('woocommerce_cart_needs_shipping_address', '__return_false');

add_filter('woocommerce_add_error', function ($message) {

    $message = str_replace('Оплата ', '', $message);

    return $message;

});

add_action('init', function () {
    add_filter('wpseo_canonical', function ($canonical) {
        if (is_product_category() && is_paged()) {
            return get_term_link(get_queried_object());
        }

        if (is_home() && is_paged()) {
            return get_permalink(get_option('page_for_posts'));
        }

        return $canonical;
    });
});

add_filter('wpc_filters_checkbox_term_html', 'add_urls_to_price_clusters', 10, 4);
function add_urls_to_price_clusters($html, $link_attributes, $term, $filter)
{
    if ($filter['e_name'] === 'price_cluster') {
        $queried_object = get_queried_object();
        $url = get_category_price_cluster_url($queried_object, $term);
        if ($url) {
            $html = '<a class="js-filter-link" href="' . $url . '">' . ' ' . $term->name . '</a>';
        }
    }
    return $html;
}

add_filter('wc_add_to_cart_message_html', '__return_empty_string');

add_filter('woocommerce_default_catalog_orderby', function () {
    return 'price';
});


add_filter('posts_search', function ($search, $wp_query) {
    global $wpdb;

    if (!$wp_query->is_search() || !$wp_query->is_main_query() || is_admin()) {
        return $search;
    }

    $raw = $wp_query->get('s');
    if (!is_string($raw)) {
        return $search;
    }

    $term = trim(wp_strip_all_tags($raw));
    if ($term === '' || !ctype_digit($term)) {
        return $search;
    }

    $maybe_id = absint($term);
    if ($maybe_id < 1) {
        return $search;
    }

    $post = get_post($maybe_id);
    if (!$post || $post->post_status !== 'publish') {
        return $search;
    }

    $product_id = null;
    if ($post->post_type === 'product') {
        $product_id = $maybe_id;
    } elseif ($post->post_type === 'product_variation') {
        $parent = get_post((int) $post->post_parent);
        if ($parent && $parent->post_type === 'product' && $parent->post_status === 'publish') {
            $product_id = (int) $parent->ID;
        }
    }

    if (!$product_id) {
        return $search;
    }

    $id_clause = $wpdb->prepare(
        "({$wpdb->posts}.ID = %d AND {$wpdb->posts}.post_type = 'product' AND {$wpdb->posts}.post_status = 'publish')",
        $product_id
    );

    if ($search === '') {
        return ' AND (' . $id_clause . ') ';
    }

    $search .= ' OR ' . $id_clause;

    return $search;
}, 10, 2);

add_action('woocommerce_product_options_general_product_data', 'add_readonly_product_field');
function add_readonly_product_field()
{
    woocommerce_wp_text_input(array(
            'id' => '_external_id',
            'label' => 'External ID',
            'type' => 'text',
            'custom_attributes' => array(
                    'readonly' => 'readonly',
            ),
    ));
}
