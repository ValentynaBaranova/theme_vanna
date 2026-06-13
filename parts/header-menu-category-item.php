<?php
defined('ABSPATH') || exit;

$item = $item ?? [];
$variant = $variant ?? 'desktop';

$product_category = $item['product_category'] ?? null;
$item_label = $item['item_label'] ?? '';
$submenu_display_mode = !empty($item['submenu_display_mode']);

if (empty($product_category)) {
    return;
}

$query_args = [
        'post_type' => 'product',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'tax_query' => [
                [
                        'taxonomy' => 'product_cat',
                        'field' => 'term_id',
                        'terms' => (int)$product_category->term_id,
                ],
        ],
];
$query = new WP_Query($query_args);
if (!$query->have_posts()) {
    return;
}

$product_ids = $query->posts;
$term_ids = [];

foreach ($product_ids as $product_id) {
    if (!$submenu_display_mode) {
        $terms = wp_get_post_terms($product_id, 'product_brand');
        if (!empty($terms) && !is_wp_error($terms)) {
            foreach ($terms as $term) {

                if (!isset($term_ids[$term->term_id])) {
                    $term_ids[$term->term_id] = 0;
                }
                $term_ids[$term->term_id]++;

            }
        }
    } else {
        $terms = wp_get_post_terms($product_id, 'product_cat');
        if (!empty($terms) && !is_wp_error($terms)) {
            foreach ($terms as $term) {
                if ($term->parent === $product_category->term_id) {
                    if (!isset($term_ids[$term->term_id])) {
                        $term_ids[$term->term_id] = 0;
                    }
                    $term_ids[$term->term_id]++;
                }
            }
        }
    }
}

$brands = !$submenu_display_mode ? get_terms([
        'taxonomy' => 'product_brand',
        'include' => array_keys($term_ids),
        'orderby' => 'menu_order',
]) : [];

$child_categories = $submenu_display_mode ? get_terms([
        'taxonomy' => 'product_cat',
        'include' => array_keys($term_ids),
        'orderby' => 'menu_order',
]) : [];

if (!$submenu_display_mode && !empty($brands) && is_array($brands) && function_exists('get_field')) {
    $series_categories_order = get_field('series_categories', 'product_cat_' . (int) $product_category->term_id);
    if (!empty($series_categories_order) && is_array($series_categories_order)) {
        $by_series_id = [];
        foreach ($brands as $b) {
            if (is_a($b, 'WP_Term')) {
                $by_series_id[(int) $b->term_id] = $b;
            }
        }
        $ordered_brands = [];
        foreach ($series_categories_order as $ordered_term) {
            $tid = is_object($ordered_term) && isset($ordered_term->term_id)
                    ? (int) $ordered_term->term_id
                    : (int) $ordered_term;
            if ($tid && isset($by_series_id[$tid])) {
                $ordered_brands[] = $by_series_id[$tid];
                unset($by_series_id[$tid]);
            }
        }
        foreach ($by_series_id as $remaining) {
            $ordered_brands[] = $remaining;
        }
        $brands = $ordered_brands;
    }
}

$has_series = !$submenu_display_mode && !empty($brands);
$has_child_categories = $submenu_display_mode && !empty($child_categories);
$terms = $submenu_display_mode ? $child_categories : $brands;
$taxonomy = $submenu_display_mode ? 'product_cat' : 'product_brand';

if ($has_series || $has_child_categories) {
    foreach ($terms as $term) {
        $term->product_count = $term_ids[$term->term_id] ?? 0;
    }
}

$label_text = $item_label ?: $product_category->name;
$footer_arrow = get_template_directory_uri() . '/assets/img/arrow_white.png';

if ($variant === 'mobile') {
    echo '<div class="header__mobile-menu-category header__category-item">';
} else {
    echo '<li class="header__category-item">';
}
?>
    <a href="#"
       class="header__category-link<?php echo $variant === 'mobile' ? ' header__mobile-menu-item header__mobile-menu-item--category' : ''; ?>">
        <span><?php echo esc_html($label_text); ?></span>
        <i class="fas fa-chevron-down"></i>
    </a>
    <div class="header__category-dropdown">
        <?php if ($has_series || $has_child_categories) :
            $terms_count = count($terms);
            ?>
            <div class="header__dropdown-label">
                <?php echo $has_series ? esc_html__('Серії', 'ad-wp') : esc_html__('Категорії', 'ad-wp'); ?>
            </div>
            <ul class="header__subcategories-list">
                <?php
                $i = 0;
                foreach ($terms as $term) :
                    if ($i >= 7) {
                        break;
                    }

                    if ($taxonomy === 'product_brand') {
                        $parent_term = get_term($term->parent, $taxonomy);
                        $link = get_category_series_url($product_category, $term);
                    } else {
                        $link = get_term_link($term->term_id, $taxonomy);
                    }
                    if (is_wp_error($link)) {
                        $link = '#';
                    }
                    ?>
                    <li class="header__subcategory-item">
                        <a href="<?php echo esc_url($link); ?>"
                           class="header__subcategory-link">
                            <span class="header__subcategory-name"><?php echo esc_html($term->name); ?></span>
                            <span class="header__subcategory-count"><?php echo (int)($term->product_count ?? 0); ?></span>
                        </a>
                    </li>
                    <?php
                    $i++;
                endforeach;
                if ($terms_count > $i) :
                    $remaining_count = $terms_count - $i;
                    ?>
                    <li class="header__subcategory-item header__subcategory-more">
                        <?php
                        if ($has_series) {
                            $all_brands_link = '#';
                            $first_hidden_series = $terms[$i] ?? null;
                            if ($first_hidden_series && $taxonomy === 'product_brand') {
                                if (function_exists('get_category_all_series_url')) {
                                    $all_brands_link = get_category_all_series_url($product_category);
                                }
                            }
                            if ($all_brands_link === '#' || $all_brands_link === '') {
                                $all_brands_link = get_term_link($product_category->term_id);
                                if (is_wp_error($all_brands_link)) {
                                    $all_brands_link = '#';
                                }
                            }
                            ?>
                            <a href="<?php echo esc_url($all_brands_link); ?>"
                               class="header__subcategory-more-text">
                                <?php
                                //                                printf(
                                //                                    '+%d %s',
                                //                                    (int) $remaining_count,
                                //                                    esc_html(_n('серія', 'серії', $remaining_count, 'ad-wp'))
                                //                                );
                                echo __('Всі серії', 'ad-wp') . ' (+' . $remaining_count . ')';
                                ?>
                            </a>
                            <?php
                        } else {
                            ?>
                            <span class="header__subcategory-more-text">
                                <?php
                                printf(
                                        '+%d %s',
                                        (int)$remaining_count,
                                        esc_html(_n('категорія', 'категорії', $remaining_count, 'ad-wp'))
                                );
                                ?>
                            </span>
                            <?php
                        }
                        ?>
                    </li>
                <?php endif; ?>
            </ul>
        <?php endif; ?>

        <div class="header__dropdown-footer">
            <?php
            $cat_link = get_term_link($product_category->term_id);
            if (is_wp_error($cat_link)) {
                $cat_link = '#';
            }
            ?>
            <a href="<?php echo esc_url($cat_link); ?>"
               class="header__category-all-link btn btn--arrow<?php echo $variant === 'mobile' ? ' header__category-all-link--mobile' : ''; ?>">
                <?php esc_html_e('До категорії', 'ad-wp'); ?>
                <img src="<?php echo esc_url($footer_arrow); ?>" alt="" class="icon-arrow"/>
            </a>
        </div>
    </div>
<?php
echo $variant === 'mobile' ? '</div>' : '</li>';
