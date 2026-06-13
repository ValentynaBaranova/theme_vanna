<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}


$brand = get_query_var('brand');
$series = get_query_var('series');
$series_archive = get_query_var('series_archive');
$price_cluster = get_query_var('price_cluster');
$category = get_queried_object();

if ($series) {
    show_template('taxonomy-product_cat-series', ['category' => $category, 'series' => $series], 'templates');
} elseif ($series_archive) {
    show_template('taxonomy-product_cat-series-all', ['category' => $category, 'series_archive' => $series_archive], 'templates');
} elseif ($price_cluster) {
    show_template('taxonomy-price_cluster', ['category' => $category], 'templates');
} elseif ($category && (int)$category->parent === 0 && $category->slug === 'mebli-dlia-vannoi') {
    show_template('taxonomy-product_cat-all', ['category' => $category], 'templates');
} else {
    wc_get_template('archive-product.php');
}
