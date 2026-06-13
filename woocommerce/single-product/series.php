<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('vk_get_brands_taxonomy')) {
    function vk_get_brands_taxonomy()
    {
        foreach (['product_brand', 'pa_brand', 'yith_product_brand'] as $taxonomy) {
            if (taxonomy_exists($taxonomy)) {
                return $taxonomy;
            }
        }
        return null;
    }
}

if (!function_exists('vk_get_product_brand_series_terms')) {
    function vk_get_product_brand_series_terms($product_id)
    {
        $taxonomy = vk_get_brands_taxonomy();
        if (!$taxonomy) {
            return ['taxonomy' => null, 'brand' => null, 'series' => null];
        }
        $terms = get_the_terms($product_id, $taxonomy);
        if (empty($terms) || is_wp_error($terms)) {
            return ['taxonomy' => $taxonomy, 'brand' => null, 'series' => null];
        }
        $series_term = $terms[0];


        return ['taxonomy' => $taxonomy, 'series' => $series_term];
    }
}

if (!function_exists('vk_get_product_best_category_term')) {
    function vk_get_product_best_category_term($product_id)
    {
        $cats = get_the_terms($product_id, 'product_cat');
        if (empty($cats) || is_wp_error($cats)) {
            return null;
        }
        $best = null;
        $best_depth = -1;
        foreach ($cats as $cat) {
            $depth = count(get_ancestors($cat->term_id, 'product_cat'));
            if ($depth > $best_depth) {
                $best = $cat;
                $best_depth = $depth;
            }
        }
        return $best;
    }
}

global $product;
if (empty($product) || !is_a($product, 'WC_Product')) {
    return;
}

$product_id = (int)$product->get_id();


$product_categories = get_the_terms($product_id, 'product_cat');
$product_categories_ids = [];
if (!empty($product_categories) && is_array($product_categories)) {
    foreach ($product_categories as $product_category) {
        $product_categories_ids[] = $product_category->term_id;
    }
}

// Exclude faucets
// TODO: Remove hardcode
$excluded_categories = [51];

$should_render = array_intersect($product_categories_ids, $excluded_categories) === [];

if ($should_render) :

    $brand_series = vk_get_product_brand_series_terms($product_id);
    $series_term = $brand_series['series'] ?? null;
    $brands_taxonomy = $brand_series['taxonomy'] ?? null;

    $brand_name = __('Juventa', 'ad-wp');
    $series_name = $series_term && is_a($series_term, 'WP_Term') ? $series_term->name : '';
    $title_full = trim($brand_name . ' ' . $series_name);
    $title_full_html = '<span class="vk-series-name">' . esc_html($title_full) . '</span>';

    $best_cat = vk_get_product_best_category_term($product_id);

    $series_link = '';
    if ($best_cat && $series_term && function_exists('get_category_series_url')) {
        $series_link = get_category_series_url($best_cat, $series_term);
    }

    $bg_thumb_url = '';

    $presentation_image = get_term_meta($series_term->term_id, 'presentation_presentation_image', 'true');

    if ($presentation_image && is_numeric($presentation_image)) {
        $bg_thumb_url = wp_get_attachment_image_url($presentation_image, 'full_hd') ?: '';
    }

    if (!$bg_thumb_url) {
        $_bg_terms = array_filter([$series_term], fn($t) => $t && is_a($t, 'WP_Term'));
        $_bg_keys = ['thumbnail_id', 'brand_image', 'image_id'];
        foreach ($_bg_terms as $_t) {
            foreach ($_bg_keys as $_key) {
                $_id = (int)get_term_meta($_t->term_id, $_key, true);
                if ($_id) {
                    $bg_thumb_url = wp_get_attachment_image_url($_id, 'full_hd') ?: '';
                    if ($bg_thumb_url) break 2;
                }
            }
        }
    }

    $cross_cat_products = [];
    if ($series_term && $brands_taxonomy && $best_cat) {
        $cross_query = new WP_Query([
                'post_type' => 'product',
                'posts_per_page' => 8,
                'post__not_in' => [$product_id],
                'tax_query' => [
                        'relation' => 'AND',
                        [
                                'taxonomy' => $brands_taxonomy,
                                'field' => 'term_id',
                                'terms' => $series_term->term_id,
                        ],
                        [
                                'taxonomy' => 'product_cat',
                                'field' => 'term_id',
                                'terms' => $best_cat->term_id,
                                'operator' => 'NOT IN',
                        ],
                ],
        ]);
        if ($cross_query->have_posts()) {
            $count = 0;
            while ($cross_query->have_posts() && $count < 4) {
                $cross_query->the_post();
                $p = wc_get_product(get_the_ID());
                if ($p && $p->is_visible()) {
                    $cross_cat_products[] = $p;
                    $count++;
                }
            }
            wp_reset_postdata();
        }
    }

    $similar_products = [];
    if ($best_cat) {
        $similar_tax_query = [
                [
                        'taxonomy' => 'product_cat',
                        'field' => 'term_id',
                        'terms' => $best_cat->term_id,
                ],
        ];
        if ($series_term && $brands_taxonomy) {
            $similar_tax_query['relation'] = 'AND';
            $similar_tax_query[] = [
                    'taxonomy' => $brands_taxonomy,
                    'field' => 'term_id',
                    'terms' => $series_term->term_id,
                    'operator' => 'NOT IN',
            ];
        }

        $current_shyryna_range = trim($product->get_attribute('pa_shyryna-range'));

        if ($current_shyryna_range) {
            $similar_tax_query[] = [
                    'taxonomy' => 'pa_shyryna-range',
                    'field' => 'name',
                    'terms' => $current_shyryna_range,
            ];
        }

        $similar_query = new WP_Query([
                'post_type' => 'product',
                'posts_per_page' => 32,
                'post__not_in' => [$product_id],
                'tax_query' => $similar_tax_query,
        ]);


        if ($similar_query->have_posts()) {
            $candidates = [];
            while ($similar_query->have_posts()) {
                $similar_query->the_post();
                $p = wc_get_product(get_the_ID());
                if ($p && $p->is_visible()) {
                    $candidates[] = $p;
                }
            }
            wp_reset_postdata();

            $current_shyryna = trim($product->get_attribute('pa_shyryna'));
            usort($candidates, function ($a, $b) use ($current_shyryna) {
                $a_match = $current_shyryna && trim($a->get_attribute('pa_shyryna')) === $current_shyryna;
                $b_match = $current_shyryna && trim($b->get_attribute('pa_shyryna')) === $current_shyryna;
                if ($a_match === $b_match) return 0;
                return $a_match ? -1 : 1;
            });

            $similar_products = array_slice($candidates, 0, 4);
        }
    }

    $tabs = get_field('products_tabs', 'options') ?: [];
    $tab_series = $tabs['series'] ?? '';

    $presentation_src = null;
    foreach (array_filter([
            $series_term && $brands_taxonomy ? "{$brands_taxonomy}_{$series_term->term_id}" : null
    ]) as $pres_ctx) {
        $row = get_field('presentation', $pres_ctx);
        if (!is_array($row)) {
            continue;
        }
        $link = $row['link'] ?? null;
        $video_url = is_array($link) && !empty($link['url'])
                ? (string)$link['url']
                : (is_numeric($link) ? (string)(wp_get_attachment_url((int)$link) ?: '') : '');
        $file = $row['file'] ?? null;
        $pdf_url = is_array($file) && !empty($file['url'])
                ? (string)$file['url']
                : (is_numeric($file) ? (string)(wp_get_attachment_url((int)$file) ?: '') : '');
        if ($pdf_url !== '') {
            $presentation_src = [
                    'text' => (string)($row['text'] ?? ''),
                    'type' => 'pdf',
                    'url' => $pdf_url,
            ];
            break;
        }
        if ($video_url !== '') {
            $presentation_src = [
                    'text' => (string)($row['text'] ?? ''),
                    'type' => 'video',
                    'url' => $video_url,
            ];
            break;
        }
    }
    $pres_text = is_array($presentation_src) ? (string)($presentation_src['text'] ?? '') : '';
    $pres_url = is_array($presentation_src) ? (string)($presentation_src['url'] ?? '') : '';

    $pres_ext = $pres_url ? strtolower((string)get_file_extension($pres_url)) : '';
    $pres_video_exts = ['mp4', 'webm', 'ogv', 'm4v', 'mov'];
    $pres_modal_kind = $pres_url && in_array($pres_ext, $pres_video_exts, true) ? 'video' : 'embed';
    $pres_show_modal = (bool)$pres_url;
    ?>

    <?php if ($series_term && is_a($series_term, 'WP_Term')) : ?>
    <section id="vk-product-series" class="vk-product-section vk-product-section--series">

        <div class="vk-series-header">
            <h2 class="vk-product-section__title">
                <?php echo wp_kses(
                        ($tab_series ? $tab_series . ' ' : '') . $title_full_html,
                        ['span' => ['class' => []]]
                ); ?>
            </h2>
            <?php
            $pres_label = $pres_text ?: __('Переглянути презентацію серії', 'ad-wp');
            $pres_icon = '<img style="width:20px;height:20px;" src="' . esc_url(get_template_directory_uri() . '/assets/img/video_play.svg') . '" width="20" height="20" alt="" aria-hidden="true">';
            ?>
                <button type="button"
                        class="btn btn-outline vk-series-presentation-btn<?php echo $pres_url ? ' js-open-presentation-modal' : ''; ?>"
                        <?php
                        if ($pres_url) :
                            echo ' data-presentation-url="' . esc_url($pres_url) . '"';
                            echo ' data-presentation-kind="' . esc_attr($pres_modal_kind) . '"';
                        else :
                            echo ' disabled';
                        endif;
                        ?>>
                    <?php echo $pres_icon; ?>
                    <?php echo esc_html($pres_label); ?>
                </button>
        </div>

        <div class="vk-series-showcase<?php echo !$bg_thumb_url ? ' vk-series-showcase--no-bg' : ''; ?>"<?php if ($bg_thumb_url) : ?> style="background-image: url('<?php echo esc_url($bg_thumb_url); ?>')"<?php endif; ?>>
            <?php if (!empty($cross_cat_products)) : ?>
                <div class="vk-series-showcase__products">
                    <?php
                    foreach ($cross_cat_products as $cross_product) {
                        $GLOBALS['product'] = $cross_product;
                        show_template('loop-product-series-card', ['product' => $cross_product]);
                    }
                    $GLOBALS['product'] = $product;
                    ?>
                </div>
            <?php elseif (!$bg_thumb_url) : ?>
                <p class="vk-series-showcase__empty"><?php echo esc_html__('Фото серії незабаром', 'ad-wp'); ?></p>
            <?php endif; ?>
        </div>

    </section>

    <?php if ($pres_show_modal) : ?>
        <div id="vk-presentation-modal" class="vk-modal vk-modal--video" role="dialog" aria-modal="true"
             aria-label="<?php esc_attr_e('Презентація серії', 'ad-wp'); ?>" aria-hidden="true">
            <div class="vk-modal__backdrop js-close-presentation-modal"></div>
            <div class="vk-modal__box vk-modal__box--video">
                <button type="button" class="vk-modal__close js-close-presentation-modal"
                        aria-label="<?php esc_attr_e('Закрити', 'ad-wp'); ?>">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"
                         aria-hidden="true">
                        <path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                              stroke-linejoin="round"/>
                    </svg>
                </button>
                <div class="vk-presentation-modal__body">
                    <video class="vk-presentation-video js-presentation-video" controls playsinline hidden></video>
                    <iframe class="vk-presentation-embed js-presentation-embed"
                            title="<?php esc_attr_e('Презентація серії', 'ad-wp'); ?>"
                            loading="lazy"
                            hidden></iframe>
                    <div class="vk-presentation-fallback js-presentation-fallback" hidden>
                        <p class="vk-presentation-fallback__text"><?php echo esc_html__(
                                'Онлайн-перегляд презентації тут недоступний (наприклад, на локальному сервері або без публічного HTTPS). Відкрийте файл у новій вкладці.',
                                'ad-wp'
                        ); ?></p>
                        <a class="btn btn-outline vk-presentation-fallback-link js-presentation-fallback-link"
                           href="<?php echo esc_url($pres_url); ?>"
                           target="_blank" rel="noopener noreferrer"><?php echo esc_html__(
                                'Відкрити файл',
                                'ad-wp'
                        ); ?></a>
                    </div>
                    <p class="vk-presentation-external js-presentation-external-wrap" hidden>
                        <a href="<?php echo esc_url($pres_url); ?>"
                           class="vk-presentation-external-link js-presentation-external-link" target="_blank"
                           rel="noopener noreferrer"><?php echo esc_html__(
                                'Якщо не завантажилось — відкрити файл у новій вкладці',
                                'ad-wp'
                        ); ?></a>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>

<?php endif; ?>

    <?php if (!empty($similar_products)) : ?>
    <section id="vk-product-similar" class="vk-product-section vk-product-section--similar">
        <h2 class="vk-product-section__title"><?php echo esc_html__('Схожі товари', 'ad-wp'); ?></h2>
        <div class="vk-product-series-grid">
            <?php
            foreach ($similar_products as $similar_product) {
                $GLOBALS['product'] = $similar_product;
                show_template('loop-product-archive', ['product' => $similar_product]);
            }
            $GLOBALS['product'] = $product;
            ?>
        </div>
    </section>
<?php endif; ?>
<?php endif; ?>
