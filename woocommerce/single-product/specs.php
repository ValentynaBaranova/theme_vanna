<?php
defined('ABSPATH') || exit;

if (empty($product) || !is_a($product, 'WC_Product')) {
    global $product;
}
if (empty($product) || !is_a($product, 'WC_Product')) {
    return;
}

$attributes = $product->get_attributes();
if (empty($attributes)) {
    return;
}

$dim_attr_map = [
        'pa_shyryna' => __('Ширина', 'ad-wp'),
        'pa_vysota' => __('Висота', 'ad-wp'),
        'pa_hlybyna' => __('Глибина', 'ad-wp'),
];

/** Sort key: WooCommerce global attribute_id (Products → Attributes). */
$attr_id_by_slug = [];
foreach (wc_get_attribute_taxonomies() as $tax_obj) {
    if (!empty($tax_obj->attribute_name)) {
        $attr_id_by_slug['pa_' . $tax_obj->attribute_name] = (int) $tax_obj->attribute_id;
    }
}

$color_attr_slug = apply_filters('vk_color_attribute_slug', null);
$dims_attr_slug = apply_filters('vk_dimensions_attribute_slug', null);

$first_var_attrs = [];
if ($product->is_type('variable')) {
    $variations = $product->get_available_variations();
    if (!empty($variations)) {
        $first_var_attrs = $variations[0]['attributes'] ?? [];
    }
}

$rows = [];
$fallback_order = 500000;

foreach ($attributes as $attr_slug => $attribute) {
    if ($color_attr_slug && sanitize_title($attr_slug) === sanitize_title('pa_' . $color_attr_slug)) {
        continue;
    }
    if ($color_attr_slug && sanitize_title($attr_slug) === sanitize_title($color_attr_slug)) {
        continue;
    }
    if ($dims_attr_slug && sanitize_title($attr_slug) === sanitize_title('pa_' . $dims_attr_slug)) {
        continue;
    }
    if ($dims_attr_slug && sanitize_title($attr_slug) === sanitize_title($dims_attr_slug)) {
        continue;
    }

    if (isset($dim_attr_map[$attr_slug])) {
        $value = '';
        $attr_key = 'attribute_' . $attr_slug;

        if (!empty($first_var_attrs[$attr_key])) {
            $slug_val = $first_var_attrs[$attr_key];
            if ($attribute->is_taxonomy()) {
                $term = get_term_by('slug', $slug_val, $attr_slug);
                $value = ($term && !is_wp_error($term)) ? $term->name : $slug_val;
            } else {
                $value = $slug_val;
            }
        } else {
            $options = $attribute->get_options();
            if (!empty($options)) {
                if ($attribute->is_taxonomy()) {
                    $term = get_term($options[0], $attr_slug);
                    $value = ($term && !is_wp_error($term)) ? $term->name : '';
                } else {
                    $value = $options[0];
                }
            }
        }

        if ($value !== '') {
            $order = $attr_id_by_slug[$attr_slug] ?? ($fallback_order++);
            $rows[] = ['label' => $dim_attr_map[$attr_slug], 'value' => $value, 'order' => $order];
        }

        continue;
    }

    $label = wc_attribute_label($attr_slug);
    $options = $attribute->get_options();
    $values = [];

    foreach ($options as $option) {
        if ($attribute->is_taxonomy()) {
            $term = get_term($option, $attr_slug);
            if ($term && !is_wp_error($term)) {
                $values[] = $term->name;
            }
        } else {
            $values[] = $option;
        }
    }

    if (!empty($values)) {
        $order = ($attribute->is_taxonomy() && isset($attr_id_by_slug[$attr_slug]))
                ? $attr_id_by_slug[$attr_slug]
                : ($fallback_order++);
        $rows[] = ['label' => $label, 'value' => implode(', ', $values), 'order' => $order];
    }
}

$specs_repeater = get_field('product_specs');
if (!empty($specs_repeater)) {
    $acf_order = 900000;
    foreach ($specs_repeater as $spec) {
        $label = $spec['label'];
        $value = $spec['text'];
        if (!empty($value) && !empty($label)) {
            $rows[] = ['label' => $spec['label'], 'value' => $spec['text'], 'order' => $acf_order++];
        }
    }
}

if (empty($rows)) {
    return;
}

$last_label = __('Зверніть увагу', 'ad-wp'); 


usort($rows, function ($a, $b) use ($last_label) {
    if ($a['label'] === $last_label) {
        return 1;
    }

    if ($b['label'] === $last_label) {
        return -1;
    }

    $oa = $a['order'] ?? 0;
    $ob = $b['order'] ?? 0;
    if ($oa !== $ob) {
        return $oa <=> $ob;
    }

    return strcasecmp($a['label'], $b['label']);
});


$excluded = [
        __('Ширина (діапазон)', 'ad-wp'),
        __('Висота (діапазон)', 'ad-wp'),
        __('Глибина (діапазон)', 'ad-wp'),
];
?>

<?php
$tabs = get_field('products_tabs', 'options') ?: [];
$tab_specs = $tabs['specifications'] ?? '';
?>
<section id="vk-product-specs" class="vk-product-section vk-product-section--specs">
    <h2 class="vk-product-section__title"><?php echo esc_html($tab_specs); ?></h2>
    <div class="vk-specs-table">
        <?php foreach ($rows as $row) :
            $label = $row['label'];
            $value = $row['value'];

            if (in_array($label, $excluded)) {
                continue;
            }
            ?>
            <div class="vk-specs-row">
                <span class="vk-specs-row__label"><?php echo esc_html($row['label']); ?></span>
                <span class="vk-specs-row__value"><?php echo esc_html($row['value']); ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</section>
