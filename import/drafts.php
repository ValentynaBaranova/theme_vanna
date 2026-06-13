<?php
// leftovers from one-time imports. maybe useful for the future.


set_time_limit(0);
ini_set('memory_limit', '2048M');

// temporary disable
add_filter('intermediate_image_sizes_advanced', '__return_empty_array');

add_action('init', function () {

    if (!isset($_GET['import-vk123']) || $_GET['import-vk123'] !== '1') {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $file = get_stylesheet_directory() . '/assets/b2b.xml';

    if (!file_exists($file)) {
        wp_die('XML not found');
    }

    $log = [];

    $products = get_posts([
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'tax_query'      => [
            [
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => [51],
            ]
        ],
    ]);

    $offset = isset($_GET['offset']) ? (int) $_GET['offset'] : 0;
    $limit  = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;

    $products = array_slice($products, $offset, $limit);

    $product_map = [];

    foreach ($products as $product_id) {
        $external_id = get_post_meta($product_id, '_external_id', true);

        if ($external_id) {
            $product_map[$external_id] = $product_id;
        }
    }

    $reader = new XMLReader();
    $reader->open($file);

    $imported = 0;
    $skipped  = 0;

    while ($reader->read()) {

        if ($reader->nodeType !== XMLReader::ELEMENT || $reader->name !== 'offer') {
            continue;
        }

        $offer = simplexml_load_string($reader->readOuterXML());

        if (!$offer) {
            continue;
        }

        $external_id = (string) $offer['id'];

        if (empty($product_map[$external_id])) {
            $skipped++;
            continue;
        }

        $product_id = $product_map[$external_id];

        $description = trim((string) $offer->description);

        $product = wc_get_product($product_id);

        if (!empty($description)) {
            $product->set_description($description);

            $product->save();
        }

        echo $product_id . PHP_EOL;

        continue;

        $params = [];

        foreach ($offer->param as $param) {

            $name  = trim((string) $param['name']);
            $value = trim((string) $param);

            if (!$name || !$value) {
                continue;
            }

            $params[$name] = $value;
        }


        $attributes = [];

        $taxonomy_attributes = [
            'Колір'                     => 'pa_color',
            'Вага нетто, кг'            => 'pa_vaha',
            'Країна реєстрації бренду'  => 'pa_brand_country',
            'Країна-виробник'           => 'pa_manufacturer_country',
            'Матеріал' => 'pa_material',
            'Поверхня' => 'pa_poverkhnia',
            'Робочий тиск, bar' => 'pa_robochyi-tysk-bar',
        ];

        foreach ($taxonomy_attributes as $xml_name => $taxonomy) {

            if (empty($params[$xml_name])) {
                continue;
            }

            $value = trim($params[$xml_name]);

            if (!taxonomy_exists($taxonomy)) {
                continue;
            }

            if ($taxonomy === 'pa_vaha') {
                $value = str_replace(',', '.', $value);
                $value = floatval($value);
            }

            $term = term_exists($value, $taxonomy);

            if (!$term) {
                $term = wp_insert_term($value, $taxonomy);
            }

            if (!is_wp_error($term)) {

                wp_set_object_terms(
                    $product_id,
                    [$value],
                    $taxonomy,
                    false
                );

                $attribute = new WC_Product_Attribute();

                $attribute->set_id(
                    wc_attribute_taxonomy_id_by_name($taxonomy)
                );

                $attribute->set_name($taxonomy);

                $attribute->set_options([
                    (int) $term['term_id']
                ]);

                $attribute->set_visible(true);

                $attribute->set_variation(false);

                $attributes[] = $attribute;
            }
        }

        if (!empty($params['Габаритні розміри виробу (ШхГхВ), мм'])) {

            $dimensions = $params['Габаритні розміри виробу (ШхГхВ), мм'];

            preg_match('/(\d+)\D+(\d+)\D+(\d+)/u', $dimensions, $matches);

            if (!empty($matches[1])) {

                $dimension_map = [
                    'pa_shyryna' => $matches[1],
                    'pa_hlybyna' => $matches[2],
                    'pa_vysota'  => $matches[3],
                ];

                foreach ($dimension_map as $taxonomy => $value) {

                    $term = term_exists($value, $taxonomy);

                    if (!$term) {
                        $term = wp_insert_term($value, $taxonomy);
                    }

                    if (!is_wp_error($term)) {

                        wp_set_object_terms(
                            $product_id,
                            [$value],
                            $taxonomy,
                            true
                        );

                        $attribute = new WC_Product_Attribute();

                        $attribute->set_id(
                            wc_attribute_taxonomy_id_by_name($taxonomy)
                        );

                        $attribute->set_name($taxonomy);

                        $attribute->set_options([
                            (int) $term['term_id']
                        ]);

                        $attribute->set_visible(true);

                        $attribute->set_variation(false);

                        $attributes[] = $attribute;
                    }
                }
            }
        }




        if ($product) {
            $log['product_ids'][] = $product_id;

//            $existing_attributes = $product->get_attributes();
//
//            foreach ($attributes as $attribute) {
//                $existing_attributes[$attribute->get_name()] = $attribute;
//            }

            $product->set_attributes($attributes);
            $product->save();
        }

        $skip_specs = [
            'Колір',
            'Вага нетто, кг',
            'Габаритні розміри виробу (ШхГхВ), мм',
            'Матеріал',
            'Поверхня',
            'Робочий тиск, bar',
            'Країна реєстрації бренду',
            'Країна-виробник',
        ];

        $specs = [];

        foreach ($params as $label => $text) {

            if (in_array($label, $skip_specs, true)) {
                continue;
            }

            $specs[] = [
                'label' => $label,
                'text'  => $text,
            ];
        }

        update_field('product_specs', $specs, $product_id);


        if (has_post_thumbnail($product_id)) {

            $log['skipped_images_product_ids'][] = $product_id;

        } else {

            $gallery_ids = [];

            $pictures = [];

            foreach ($offer->picture as $picture) {

                $url = trim((string) $picture);

                if ($url) {
                    $pictures[] = $url;
                }
            }

            foreach ($pictures as $index => $url) {

                $tmp = download_url($url);

                if (is_wp_error($tmp)) {
                    continue;
                }

                $file_array = [
                    'name'     => basename($url),
                    'tmp_name' => $tmp,
                ];

                $attachment_id = media_handle_sideload(
                    $file_array,
                    $product_id
                );

                if (is_wp_error($attachment_id)) {

                    @unlink($tmp);

                    continue;
                }

                if ($index === 0) {

                    set_post_thumbnail(
                        $product_id,
                        $attachment_id
                    );

                } else {

                    $gallery_ids[] = $attachment_id;
                }
            }

            if (!empty($gallery_ids)) {

                update_post_meta(
                    $product_id,
                    '_product_image_gallery',
                    implode(',', $gallery_ids)
                );
            }
        }

        $imported++;
    }

    $reader->close();

    echo '<pre>';
    echo 'Imported: ' . $imported . PHP_EOL;
    echo 'Skipped: ' . $skipped . PHP_EOL;
    echo PHP_EOL;
    print_r($log);
    echo '</pre>';

    exit;
});

add_action('init', 'import_products_once');
function import_products_once()
{
    if (!isset($_GET['import-vk']) || $_GET['import-vk'] !== '1') {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    die();
//
//    $args = [
//        'post_type' => 'product',
//        'posts_per_page' => -1,
//        'fields' => 'ids',
//    ];
//    $query = new WP_Query($args);
//
//    if ($query->have_posts()) {
//        $ids = $query->posts;
//        foreach ($ids as $id) {
//            $product = wc_get_product($id);
//
//            if (!$product) {
//                continue;
//            }
//
//            if ($product->is_type('variable')) {
//                $price = (float)$product->get_variation_regular_price('min');
//
//                if ($price <= 0) {
//                    $price = (float)$product->get_variation_price('min'); // fallback
//                }
//            } else {
//                $price = (float)$product->get_regular_price();
//
//                if ($price <= 0) {
//                    $price = (float)$product->get_price(); // fallback
//                }
//            }
//
//            if (!$price || $price <= 0) {
//                continue;
//            }
//
//            $term_slug = get_price_cluster_slug($price);
//
//
//            if ($term_slug) {
//                wp_set_object_terms($id, [$term_slug], 'price_cluster', false);
//            }
//        }
//    }
//
//    die();

//    $args = [
//      'post_type' => 'product',
//      'posts_per_page' => -1,
//      'fields' => 'ids',
//    ];
//    $query = new WP_Query($args);
//    if ($query->have_posts()) {
//        $ids = $query->posts;
//        foreach ($ids as $id) {
//            wp_delete_post($id, true);
//        }
//    }
//
//    return;

    $file = get_stylesheet_directory() . '/assets/new-import.csv';

    if (!file_exists($file)) {
        die('CSV not found');
    }

    /////
//    $args = [
//        'post_type' => 'product',
//        'posts_per_page' => -1,
//        'fields' => 'ids',
//        'tax_query' => [
//            [
//                'taxonomy' => 'product_cat',
//                'field' => 'term_id',
//                'terms' => [51],
//            ]
//        ]
//    ];
//
//    $query = new WP_Query($args);
//    $ids = $query->posts;
//
//    $products = [];
//
//    foreach ($ids as $id) {
//        $title = get_the_title($id);
//        $products[] = ['id' => $id, 'title' => $title];
//    }
//
//    $rows = array_map('str_getcsv', file($file));
//    $headers = array_map('trim', $rows[0]);
//    unset($rows[0]);
//
//    foreach ($rows as $row) {
//        $data = array_combine($headers, $row);
//        $keys = array_keys($data);
//
//        $number = $data[$keys[0]];
//        $ref = $data['ref'];
//        $name = $data['name'];
//        $category = $data['category'];
//        $price = $data['price'];
//        $brand = $data['brand'];
//
//        $id = null;
//
//        foreach ($products as $product_data) {
//            if ($product_data['title'] === $name) {
//                $id = $product_data['id'];
//
//                break;
//            }
//        }
//
//        if (!$id) {
//            echo 'Product not found: ' . $name . '<br>';
//        }
//
//        $n = str_pad($number, 4, '0', STR_PAD_LEFT);
//        $sku = 'vkf-' . $n;
//
//        $product = wc_get_product($id);
//
//        if (!$product) {
//            echo 'Product not found: ' . $name . '<br>';
//            continue;
//        }
//
//        try {
//            $product->set_sku($sku);
//            $product->save();
//        } catch (\Exception $e) {
//            print_r($e);
//            echo '<br>';
//        }

    /////

//
//        $product = new WC_Product_Simple();
//        $product->set_name($name);
//
//        try {
//            $product->set_sku('vkf-' . $number);
//        } catch (\Exception $e) {
//            print_r($e);
//        }
//
//        $product->save();
//
//        $product_id = $product->get_id();
//
//        $product->set_regular_price(parse_price($price));
//
//        $cats = explode('>', $category);
//        $parent = 51;
//        $term_ids = [];
//
//        foreach ($cats as $cat_name) {
//            $cat_name = trim($cat_name);
//
//            $term = term_exists($cat_name, 'product_cat', $parent);
//
//            if (!$term) {
//                $term = wp_insert_term($cat_name, 'product_cat', [
//                    'parent' => $parent
//                ]);
//            }
//
//            if (is_array($term)) {
//                $term_id = (int)$term['term_id'];
//            } elseif (is_numeric($term)) {
//                $term_id = (int)$term;
//            } else {
//                $term_id = 0;
//            }
//
//            $term_ids[] = $term_id;
//            $parent = $term_id;
//        }
//
//        wp_set_object_terms($product_id, array_merge([16,51], $term_ids), 'product_cat');
//
//        $brand_term = term_exists($brand, 'product_brand');
//        if (!$brand_term) {
//            $brand_term = wp_insert_term($brand, 'product_brand');
//        }
//
//        if (is_array($brand_term)) {
//            $brand_id = (int)$brand_term['term_id'];
//        } elseif (is_numeric($brand_term)) {
//            $brand_id = (int)$brand_term;
//        } else {
//            $brand_id = 0;
//        }
//
//        wp_set_object_terms($product_id, [$brand_id], 'product_brand');
//
//        update_post_meta($product_id, '_external_id', $ref);
//
//        $product->save();
//    }

//    die('Done');
//
//    $rows = array_map('str_getcsv', file($file));
//    $headers = array_map('trim', $rows[1]);
//
//    unset($rows[0], $rows[1]);
//
//    $products = [];


//    foreach ($rows as $row) {
//        $data = array_combine($headers, $row);
//
//        if (empty($data['Product Name'])) {
//            continue;
//        }
//
//        $color = trim($data['Color']);
//        $base_name = trim(str_replace($color, '', $data['Product Name']));
//        $base_name = trim(str_replace(strtolower($color), '', $base_name));
//        $base_name = trim(str_replace(ucfirst($color), '', $base_name));
//        $group_key = md5($base_name . $data['Series']);
//
//        if (!isset($products[$group_key])) {
//            $products[$group_key] = [
//                'base_name' => $base_name,
//                'data' => $data,
//                'variations' => []
//            ];
//        }
//
//        $products[$group_key]['variations'][] = $data;
//    }
//
//    foreach ($products as $group) {
//        $data = $group['data'];
//        $variations = $group['variations'];
//        $is_variable = count($variations) > 1;
//
//        $first_sku = $variations[0]['SKU'];
//        $existing_product_id = wc_get_product_id_by_sku($first_sku);
//
//        if ($existing_product_id) {
//            $product = wc_get_product($existing_product_id);
//
//            if ($product && $product->is_type('variation')) {
//                $product = wc_get_product($product->get_parent_id());
//            }
//        } else {
//            $product = $is_variable ? new WC_Product_Variable() : new WC_Product_Simple();
//        }
//
//        $product->set_name($is_variable ? trim($group['base_name']) : $data['Product Name']);
//        $product->set_description($data['Description']);
//
//        if (!$is_variable) {
//            $product->set_sku($data['SKU']);
//        }
//
//        $product->save();
//        $product_id = $product->get_id();
//
//        update_post_meta($product_id, 'unit_of_measurement', $data['unit of measurement']);
//
//        $cats = explode('>', $data['Category']);
//        $parent = 0;
//        $term_ids = [];
//
//        foreach ($cats as $cat_name) {
//            $cat_name = trim($cat_name);
//
//            $term = term_exists($cat_name, 'product_cat', $parent);
//
//            if (!$term) {
//                $term = wp_insert_term($cat_name, 'product_cat', [
//                    'parent' => $parent
//                ]);
//            }
//
//            if (is_array($term)) {
//                $term_id = (int)$term['term_id'];
//            } elseif (is_numeric($term)) {
//                $term_id = (int)$term;
//            } else {
//                $term_id = 0;
//            }
//
//            $term_ids[] = $term_id;
//            $parent = $term_id;
//        }
//
//        wp_set_object_terms($product_id, $term_ids, 'product_cat');
//
//        $brand = $data['Brand'];
//        $series = $data['Series'];
//
//        $brand_term = term_exists($brand, 'product_brand');
//
//        if (!$brand_term) {
//            $brand_term = wp_insert_term($brand, 'product_brand');
//            error_log(var_export('!$brand_term', true));
//            error_log(var_export($brand_term, true));
//        }
//
//        if (is_array($brand_term)) {
//            $brand_id = (int)$brand_term['term_id'];
//        } elseif (is_numeric($brand_term)) {
//            $brand_id = (int)$brand_term;
//        } else {
//            $brand_id = 0;
//        }
//
//        $series_term = get_terms([
//            'taxonomy' => 'product_brand',
//            'name' => $series,
//            'hide_empty' => false,
//            'parent' => $brand_id,
//        ]);
//
//        if (empty($series_term)) {
//            $series_term = wp_insert_term($series, 'product_brand', [
//                'parent' => $brand_id
//            ]);
//            $series_id = $series_term['term_id'];
//        } else {
//            $series_id = $series_term[0]->term_id;
//        }
//
//        wp_set_object_terms($product_id, [$brand_id, $series_id], 'product_brand');
//
//        $colors = array_unique(array_column($variations, 'Color'));
//        $product_attributes = [];
//
//        $color_tax = 'pa_color';
//
//        $color_term_ids = [];
//
//        foreach ($colors as $color) {
//            $term = term_exists($color, $color_tax);
//
//            if (!$term) {
//                $term = wp_insert_term($color, $color_tax);
//            }
//
//            $color_term_ids[] = (int)(is_array($term) ? $term['term_id'] : $term);
//        }
//
//        wp_set_object_terms($product_id, $color_term_ids, $color_tax);
//
//        $color_attr = new WC_Product_Attribute();
//        $color_attr->set_id(wc_attribute_taxonomy_id_by_name($color_tax));
//        $color_attr->set_name($color_tax);
//        $color_attr->set_options($color_term_ids);
//        $color_attr->set_visible(true);
//        $color_attr->set_variation($is_variable);
//
//        $product_attributes[] = $color_attr;
//
//        $attribute_map = [
//            'Width (mm)' => 'pa_shyryna',
//            'Height (mm)' => 'pa_vysota',
//            'Depth (mm)' => 'pa_glybyna',
//            'т+ум (кг)' => 'pa_vaha',
//            'Material' => 'pa_material',
//            'Mounting Type' => 'pa_typ-montazhu',
//        ];
//
//        foreach ($attribute_map as $csv_key => $taxonomy) {
//            if (empty($data[$csv_key])) {
//                continue;
//            }
//
//            $value = trim($data[$csv_key]);
//            $term = term_exists($value, $taxonomy);
//
//            if (!$term) {
//                $term = wp_insert_term($value, $taxonomy);
//            }
//
//            $term_id = (int)(is_array($term) ? $term['term_id'] : $term);
//
//            wp_set_object_terms($product_id, [$term_id], $taxonomy, true);
//
//            $attr = new WC_Product_Attribute();
//            $attr->set_id(wc_attribute_taxonomy_id_by_name($taxonomy));
//            $attr->set_name($taxonomy);
//            $attr->set_options([$term_id]);
//            $attr->set_visible(true);
//            $attr->set_variation(false);
//
//            $product_attributes[] = $attr;
//        }
//
//        $product->set_attributes($product_attributes);
//        $product->save();
//
//
//        if ($is_variable) {
//            foreach ($variations as $var_data) {
//                $variation_id = wc_get_product_id_by_sku($var_data['SKU']);
//
//                if ($variation_id) {
//                    $variation = new WC_Product_Variation($variation_id);
//                } else {
//                    $variation = new WC_Product_Variation();
//                    $variation->set_parent_id($product_id);
//                }
//
//                $variation->set_sku($var_data['SKU']);
//
//                $price = parse_price($var_data['Price']);
//                $sale_price = parse_price($var_data['Sale Price']);
//                $variation->set_regular_price($price);
//
//                if ($sale_price) {
//                    $variation->set_sale_price($sale_price);
//                }
//
//                if (!empty($var_data['Stock Qty'])) {
//                    $variation->set_stock_quantity((int)$var_data['Stock Qty']);
//                    $variation->set_manage_stock(true);
//                }
//
//                $color = trim($var_data['Color']);
//
//                $term = get_term_by('name', $color, 'pa_color');
//
//                if ($term) {
//                    $variation->set_attributes([
//                        'pa_color' => $term->slug
//                    ]);
//                }
//
//                $variation->save();
//
//                update_post_meta($variation->get_id(), '_global_unique_id', $var_data['barcode']);
//            }
//
//        } else {
//            $price = parse_price($data['Price']);
//            $sale_price = parse_price($data['Sale Price']);
//            $product->set_regular_price($price);
//            if ($sale_price) {
//                $product->set_sale_price($sale_price);
//            }
//
//            if (!empty($data['Stock Qty'])) {
//                $product->set_stock_quantity((int)$data['Stock Qty']);
//                $product->set_manage_stock(true);
//            }
//
//            $product->save();
//
//            update_post_meta($product_id, '_global_unique_id', $data['barcode']);
//        }
//    }

    die('Import completed safely');
}

function parse_price($value)
{
    $value = str_replace([' ', ','], ['', ''], $value);
    return floatval($value);
}


function get_shyryna_range($width)
{
    $width = (int)$width;

    $ranges = [320, 330, 350, 400, 450, 500, 550, 600, 650, 700, 800, 900, 1000];

    // Special case first (so 1100 doesn't get matched to 1000)
    if ($width >= 1080 && $width <= 1280) {
        return '1080-1280';
    }

    $closest = null;
    $min_diff = PHP_INT_MAX;

    foreach ($ranges as $range) {
        $diff = abs($width - $range);

        if ($diff < $min_diff) {
            $min_diff = $diff;
            $closest = $range;
        }
    }

    return (string)$closest;
}

function assign_shyryna_ranges_to_products()
{
    $args = [
        'post_type' => 'product',
        'posts_per_page' => -1,
        'fields' => 'ids',
    ];

    $products = get_posts($args);

    foreach ($products as $product_id) {
        // Get current width terms
        $terms = wp_get_post_terms($product_id, 'pa_shyryna');

        if (empty($terms) || is_wp_error($terms)) {
            continue;
        }

        // Assuming one width per product
        $width_value = $terms[0]->name;

        // Extract numeric value (handles "496 mm" etc.)
        preg_match('/\d+/', $width_value, $matches);

        if (empty($matches)) {
            continue;
        }

        $width = (int)$matches[0];

        $range = get_shyryna_range($width);

        // Assign range term
        wp_set_object_terms($product_id, $range, 'pa_shyryna-range', false);

        $product = wc_get_product($product_id);

        $attributes = $product->get_attributes();

        $term = get_term_by('slug', $range, 'pa_shyryna-range');

        $attr = new WC_Product_Attribute();
        $attr->set_id(wc_attribute_taxonomy_id_by_name('pa_shyryna-range'));
        $attr->set_name('pa_shyryna-range');
        $attr->set_options([$term->term_id]);
        $attr->set_visible(true);
        $attr->set_variation(false);


        $attributes[] = $attr;

        $product->set_attributes($attributes);
        $product->save();
    }
}

add_action('init', function () {
    if (!current_user_can('manage_options')) return;

    if (isset($_GET['qwerqwerqwer']) && $_GET['qwerqwerqwer'] === '1') {
        assign_shyryna_ranges_to_products();
        exit('Done');
    }
});


function get_price_cluster_slug($price)
{
    if ($price >= 4000 && $price < 6000) return 'standart-4-000-6-000';
    if ($price >= 6000 && $price < 10000) return 'komfort-6-000-10-000';
    if ($price >= 10000 && $price < 15000) return 'prestyzh-10-000-15-000';
    if ($price >= 15000) return 'premium-vid-15-000';
    return '';
}




add_action('init', function () {

    if (!isset($_GET['import-vk123']) || $_GET['import-vk123'] !== '1') {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $file = get_stylesheet_directory() . '/assets/b2b.xml';

    if (!file_exists($file)) {
        wp_die('XML not found');
    }

    $log = [];

    $products = get_posts([
        'post_type' => 'product',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'tax_query' => [
            [
                'taxonomy' => 'product_cat',
                'field' => 'term_id',
                'terms' => [51],
            ]
        ],
    ]);

//    $offset = isset($_GET['offset']) ? (int) $_GET['offset'] : 0;
//    $limit  = isset($_GET['limit']) ? (int) $_GET['limit'] : 99999999;
//
//    $products = array_slice($products, $offset, $limit);

    $product_map = [];

    foreach ($products as $product_id) {
        $external_id = get_post_meta($product_id, '_external_id', true);

        if ($external_id) {
            $product_map[$external_id] = $product_id;
        }
        global $wpdb;

        $new_guid = home_url('/?post_type=product&p=' . $product_id);
        $wpdb->update(
            $wpdb->posts,
            [
                'guid' => $new_guid,
            ],
            [
                'ID' => $product_id,
            ]
        );
        echo $wpdb->last_error;
    }

    $reader = new XMLReader();
    $reader->open($file);

    $imported = 0;
    $skipped = 0;

    while ($reader->read()) {

        if ($reader->nodeType !== XMLReader::ELEMENT || $reader->name !== 'offer') {
            continue;
        }

        $offer = simplexml_load_string($reader->readOuterXML());

        if (!$offer) {
            continue;
        }

        $external_id = (string)$offer['id'];

        if (empty($product_map[$external_id])) {
            $skipped++;
            continue;
        }

        $product_id = $product_map[$external_id];

        $description = trim((string)$offer->description);

        $product = wc_get_product($product_id);

        if (!empty($description)) {
            $product->set_description($description);
            $product->save();

            $log['test'] = 'test';
            $log['product_ids'][] = $product_id;
            $log['descriptions'][$product->get_id()] = $product->get_description();

            wp_update_post([
                'ID' => $product_id,
            ]);
        }

        continue;

        $params = [];

        foreach ($offer->param as $param) {

            $name = trim((string)$param['name']);
            $value = trim((string)$param);

            if (!$name || !$value) {
                continue;
            }

            $params[$name] = $value;
        }


        $attributes = [];

        $taxonomy_attributes = [
            'Колір' => 'pa_color',
            'Вага нетто, кг' => 'pa_vaha',
            'Країна реєстрації бренду' => 'pa_brand_country',
            'Країна-виробник' => 'pa_manufacturer_country',
            'Матеріал' => 'pa_material',
            'Поверхня' => 'pa_poverkhnia',
            'Робочий тиск, bar' => 'pa_robochyi-tysk-bar',
        ];

        foreach ($taxonomy_attributes as $xml_name => $taxonomy) {

            if (empty($params[$xml_name])) {
                continue;
            }

            $value = trim($params[$xml_name]);

            if (!taxonomy_exists($taxonomy)) {
                continue;
            }

            if ($taxonomy === 'pa_vaha') {
                $value = str_replace(',', '.', $value);
                $value = floatval($value);
            }

            $term = term_exists($value, $taxonomy);

            if (!$term) {
                $term = wp_insert_term($value, $taxonomy);
            }

            if (!is_wp_error($term)) {

                wp_set_object_terms(
                    $product_id,
                    [$value],
                    $taxonomy,
                    false
                );

                $attribute = new WC_Product_Attribute();

                $attribute->set_id(
                    wc_attribute_taxonomy_id_by_name($taxonomy)
                );

                $attribute->set_name($taxonomy);

                $attribute->set_options([
                    (int)$term['term_id']
                ]);

                $attribute->set_visible(true);

                $attribute->set_variation(false);

                $attributes[] = $attribute;
            }
        }

        if (!empty($params['Габаритні розміри виробу (ШхГхВ), мм'])) {

            $dimensions = $params['Габаритні розміри виробу (ШхГхВ), мм'];

            preg_match('/(\d+)\D+(\d+)\D+(\d+)/u', $dimensions, $matches);

            if (!empty($matches[1])) {

                $dimension_map = [
                    'pa_shyryna' => $matches[1],
                    'pa_hlybyna' => $matches[2],
                    'pa_vysota' => $matches[3],
                ];

                foreach ($dimension_map as $taxonomy => $value) {

                    $term = term_exists($value, $taxonomy);

                    if (!$term) {
                        $term = wp_insert_term($value, $taxonomy);
                    }

                    if (!is_wp_error($term)) {

                        wp_set_object_terms(
                            $product_id,
                            [$value],
                            $taxonomy,
                            true
                        );

                        $attribute = new WC_Product_Attribute();

                        $attribute->set_id(
                            wc_attribute_taxonomy_id_by_name($taxonomy)
                        );

                        $attribute->set_name($taxonomy);

                        $attribute->set_options([
                            (int)$term['term_id']
                        ]);

                        $attribute->set_visible(true);

                        $attribute->set_variation(false);

                        $attributes[] = $attribute;
                    }
                }
            }
        }


        if ($product) {
            $log['product_ids'][] = $product_id;

//            $existing_attributes = $product->get_attributes();
//
//            foreach ($attributes as $attribute) {
//                $existing_attributes[$attribute->get_name()] = $attribute;
//            }

            $product->set_attributes($attributes);
            $product->save();
        }

        $skip_specs = [
            'Колір',
            'Вага нетто, кг',
            'Габаритні розміри виробу (ШхГхВ), мм',
            'Матеріал',
            'Поверхня',
            'Робочий тиск, bar',
            'Країна реєстрації бренду',
            'Країна-виробник',
        ];

        $specs = [];

        foreach ($params as $label => $text) {

            if (in_array($label, $skip_specs, true)) {
                continue;
            }

            $specs[] = [
                'label' => $label,
                'text' => $text,
            ];
        }

        update_field('product_specs', $specs, $product_id);


        if (has_post_thumbnail($product_id)) {

            $log['skipped_images_product_ids'][] = $product_id;

        } else {

            $gallery_ids = [];

            $pictures = [];

            foreach ($offer->picture as $picture) {

                $url = trim((string)$picture);

                if ($url) {
                    $pictures[] = $url;
                }
            }

            foreach ($pictures as $index => $url) {

                $tmp = download_url($url);

                if (is_wp_error($tmp)) {
                    continue;
                }

                $file_array = [
                    'name' => basename($url),
                    'tmp_name' => $tmp,
                ];

                $attachment_id = media_handle_sideload(
                    $file_array,
                    $product_id
                );

                if (is_wp_error($attachment_id)) {

                    @unlink($tmp);

                    continue;
                }

                if ($index === 0) {

                    set_post_thumbnail(
                        $product_id,
                        $attachment_id
                    );

                } else {

                    $gallery_ids[] = $attachment_id;
                }
            }

            if (!empty($gallery_ids)) {

                update_post_meta(
                    $product_id,
                    '_product_image_gallery',
                    implode(',', $gallery_ids)
                );
            }
        }

        $imported++;
    }

    $reader->close();

    echo '<pre>';
    echo 'Imported: ' . $imported . PHP_EOL;
    echo 'Skipped: ' . $skipped . PHP_EOL;
    echo PHP_EOL;
    print_r($log);
    echo '</pre>';

    exit;
});

add_action('init', function () {
    if (!current_user_can('manage_options')) return;

    if (!isset($_GET['vk-import-products']) || $_GET['vk-import-products'] !== '1') return;

    $file = get_stylesheet_directory() . '/assets/dimensions.csv';

    if (!file_exists($file)) {
        die('CSV not found');
    }

    $rows = array_map('str_getcsv', file($file));
    $headers = array_map('trim', $rows[0]);
    unset($rows[0]);

    $log = [];

    $processed_parents = [];
    foreach ($rows as $row) {
        $data = array_combine($headers, $row);
        $keys = array_keys($data);

        $number = trim($data[$keys[0]]);
        $id = (int)trim($data[$keys[1]]);
        $name = trim($data[$keys[2]]);
        $width = trim($data[$keys[3]]);
        $height = trim($data[$keys[4]]);
        $depth = trim($data[$keys[5]]);
        $width_range = trim($data[$keys[6]]);
        $height_range = trim($data[$keys[7]]);
        $depth_range = trim($data[$keys[8]]);

        $ranges = [
            'pa_shyryna-range' => $width_range,
            'pa_vysota-range' => $height_range,
            'pa_hlybyna-range' => $depth_range,
        ];

        $product = wc_get_product($id);
        if (!$product) continue;

        if ($product->is_type('variation')) {
            $parent_id = $product->get_parent_id();

            if (isset($processed_parents[$parent_id])) {
                continue;
            }

            $processed_parents[$parent_id] = true;

            $parent_product = wc_get_product($parent_id);

            $existing_attributes = $parent_product->get_attributes();

            foreach ($ranges as $taxonomy => $attr_range) {
                if (empty($attr_range)) {
                    continue;
                }

                $term = term_exists($attr_range, $taxonomy);

                if (!$term) {
                    $term = wp_insert_term($attr_range, $taxonomy);

                    if (is_wp_error($term)) {
                        $log[] = 'Error creating term ' . $attr_range . ' for product ' . $id;
                        continue;
                    }
                }

                $term_id = (int)(is_array($term) ? $term['term_id'] : $term);

                wp_set_object_terms($parent_id, [$term_id], $taxonomy, false);

                $attr = new WC_Product_Attribute();
                $attr->set_id(wc_attribute_taxonomy_id_by_name($taxonomy));
                $attr->set_name($taxonomy);
                $attr->set_options([$term_id]);
                $attr->set_visible(true);
                $attr->set_variation(false);

                $existing_attributes[$taxonomy] = $attr;
            }

            $parent_product->set_attributes($existing_attributes);
            $parent_product->save();
        } else {
            $existing_attributes = $product->get_attributes();

            foreach ($ranges as $taxonomy => $attr_range) {
                if (empty($attr_range)) {
                    continue;
                }

                $term = term_exists($attr_range, $taxonomy);

                if (!$term) {
                    $term = wp_insert_term($attr_range, $taxonomy);

                    if (is_wp_error($term)) {
                        $log[] = 'Error creating term ' . $attr_range . ' for product ' . $id;
                        continue;
                    }
                }

                $term_id = (int)(is_array($term) ? $term['term_id'] : $term);

                wp_set_object_terms($id, [$term_id], $taxonomy, false);

                $attr = new WC_Product_Attribute();
                $attr->set_id(wc_attribute_taxonomy_id_by_name($taxonomy));
                $attr->set_name($taxonomy);
                $attr->set_options([$term_id]);
                $attr->set_visible(true);
                $attr->set_variation(false);

                $existing_attributes[$taxonomy] = $attr;
            }

            $product->set_attributes($existing_attributes);
            $product->save();
        }
    }

    echo '<pre>';
    foreach ($log as $l) {
        echo $l . PHP_EOL;
    }
    echo '</pre>';

    die();
});

add_action('init', function () {
    if (!current_user_can('manage_options')) return;

    if (!isset($_GET['vk-import-products']) || $_GET['vk-import-products'] !== '1') return;

    $args = [
        'post_type' => 'product',
        'posts_per_page' => -1,
        'post_status' => 'any',
        'fields' => 'ids',
        'tax_query' => [
            [
                'taxonomy' => 'product_cat',
                'field' => 'term_id',
                'terms' => [17],
            ]
        ]
    ];

    $products = get_posts($args);
    $kit = 71;
    $separate = 72;
    $tax = 'pa_z-umyvalnykom';

    foreach ($products as $product_id) {
        $product = wc_get_product($product_id);

        $existing_attributes = $product->get_attributes();

        wp_set_object_terms($product_id, [$kit], $tax, true);

        $attr = new WC_Product_Attribute();
        $attr->set_id(wc_attribute_taxonomy_id_by_name($tax));
        $attr->set_name($tax);
        $attr->set_options([$kit]);
        $attr->set_visible(true);
        $attr->set_variation(false);

        $existing_attributes[$tax] = $attr;

        $product->set_attributes($existing_attributes);
        $product->save();
    }
});