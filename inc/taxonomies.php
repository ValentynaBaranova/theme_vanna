<?php
add_action('init', function () {

    register_taxonomy(
        'price_cluster',
        ['product'],
        [
            'labels' => [
                'name' => __('Price Clusters', 'ad-wp'),
                'singular_name' => __('Price Cluster', 'ad-wp'),
                'search_items' => __('Search Price Clusters', 'ad-wp'),
                'all_items' => __('All Price Clusters', 'ad-wp'),
                'edit_item' => __('Edit Price Cluster', 'ad-wp'),
                'update_item' => __('Update Price Cluster', 'ad-wp'),
                'add_new_item' => __('Add New Price Cluster', 'ad-wp'),
                'new_item_name' => __('New Price Cluster', 'ad-wp'),
                'menu_name' => __('Price Clusters', 'ad-wp'),
            ],

            'hierarchical' => true, // just for UI
            'public' => true,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_rest' => true,

            'rewrite' => [
                'slug' => 'price',
                'with_front' => false,
                'hierarchical' => false,
            ],

            // Capabilities (optional hardening)
            'capabilities' => [
                'manage_terms' => 'manage_product_terms',
                'edit_terms' => 'edit_product_terms',
                'delete_terms' => 'delete_product_terms',
                'assign_terms' => 'assign_product_terms',
            ],
        ]
    );

    register_taxonomy(
        'product_discount',
        ['product'],
        [
            'labels' => [
                'name' => __('Product discounts', 'ad-wp'),
                'singular_name' => __('Product discount', 'ad-wp'),
                'search_items' => __('Search Product discounts', 'ad-wp'),
                'all_items' => __('All Product discounts', 'ad-wp'),
                'edit_item' => __('Edit Product discount', 'ad-wp'),
                'update_item' => __('Update Product discount', 'ad-wp'),
                'add_new_item' => __('Add New Product discount', 'ad-wp'),
                'new_item_name' => __('New Product discount', 'ad-wp'),
                'menu_name' => __('Product discounts', 'ad-wp'),
            ],

            'hierarchical' => true, // just for UI
            'public' => false,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_rest' => true,
            'has_archive' => false,

            'rewrite' => false,

            // Capabilities (optional hardening)
            'capabilities' => [
                'manage_terms' => 'manage_product_terms',
                'edit_terms' => 'edit_product_terms',
                'delete_terms' => 'delete_product_terms',
                'assign_terms' => 'assign_product_terms',
            ],
        ]
    );

});
