<?php
/**
 * Template Name: Home Page
 */
get_header(); ?>

<?php

$hero_section = get_field('hero_section');
$background_image = $hero_section['background_image'] ?? '';
$page_title = $hero_section['page_title'] ?? '';
$page_page_subtitle = $hero_section['page_subtitle'] ?? '';
$info_notices_icon = $hero_section['info_notices_icon'] ?? '';
$info_notices_text = $hero_section['info_notices_text'] ?? '';
$discount_notices = $hero_section['discount_notices'] ?? '';
$discount_notices_value = $hero_section['discount_notices_value'] ?? '';

$top_products = get_field('top_products');
$section_title = $top_products['section_title'] ?? '';
$products_count = $top_products['products_count'] ?? 4;
$products_type = $top_products['products_type'] ?? 'recent';
$product_category = $top_products['product_category'] ?? '';
$select_custom_products = $top_products['select_custom_products'] ?? [];

$benefits = get_field('Benefits');
$benefits_image_raw = $benefits['benefits_image'] ?? '';
$benefits_image = is_array($benefits_image_raw) ? $benefits_image_raw['id'] : $benefits_image_raw;
$benefits_title = $benefits['benefits_title'] ?? '';
$benefits_items = $benefits['benefits_items'] ?? [];

$category_title = get_field('category_title');
$select_custom_category = get_field('select_custom_category') ?? [];


$production = get_field('production');
$reliability_title = $production['reliability_title'] ?? '';
$reliability_text = $production['reliability_text'] ?? '';
$reliability_proofs = $production['reliability_proofs'] ?? [];
$certificate = $production['certificate'] ?? [];
$certificate_image_raw = $certificate['certificate_image'] ?? '';
$certificate_image = is_array($certificate_image_raw) ? $certificate_image_raw['id'] : $certificate_image_raw;
$certificate_link = $certificate['certificate_link'] ?? [];
$certificate_text = $certificate['certificate_text'] ?? [];
$advantages_title = $production['advantages_title'] ?? '';
$advantages = $production['advantages'] ?? [];

$video_presentation = get_field('video_presentation');
$video_title = $video_presentation['video_title'] ?? '';
$video_link_raw = $video_presentation['video_link'] ?? '';
if (is_array($video_link_raw) && !empty($video_link_raw['url'])) {
    $video_link = $video_link_raw['url'];
} elseif (is_numeric($video_link_raw)) {
    $video_link = wp_get_attachment_url((int)$video_link_raw) ?: '';
} else {
    $video_link = is_string($video_link_raw) ? $video_link_raw : '';
}
$play_icon_raw = $video_presentation['play_icon'] ?? '';
$play_icon_id = is_array($play_icon_raw) ? ($play_icon_raw['id'] ?? 0) : (int)$play_icon_raw;
$video_seo_link = $video_presentation['link'];

$promotion = get_field('promotion');
$promotion_title = $promotion['promotion_title'] ?? '';
$promotion_image_raw = $promotion['promotion_image'] ?? '';
$promotion_image = is_array($promotion_image_raw) ? $promotion_image_raw : (is_numeric($promotion_image_raw) ? ['url' => wp_get_attachment_image_url((int)$promotion_image_raw, 'large')] : '');
$promotion_number = $promotion['promotion_number'] ?? '';
$promotion_before = $promotion['promotion_before'] ?? '';
$promotion_text = $promotion['promotion_text'] ?? '';

$blog_group = get_field('blog_group');
$blog_title = $blog_group['blog_title'] ?? '';
$blog_title_link = $blog_group['blog_title_link'] ?? '';
$blog_link = $blog_group['blog_link'] ?? '';
$select_custom_posts = $blog_group['select_custom_posts'] ?? [];

$map = get_field('map');
$map_title = $map['map_title'] ?? '';
$view_more_map = $map['view_more_map'] ?? '';
$map_icon_raw = $map['map_icon'] ?? '';
$map_icon = is_array($map_icon_raw) ? $map_icon_raw['id'] : $map_icon_raw;
$map_data = $map['map_data'] ?? '';
$map_link = $map['map_link'] ?? '';


$legal_address = get_field('legal_address', 'options');
$warehouse_address = get_field('warehouse_address', 'options');
$contact_phones = get_field('contact_phones', 'options') ?: [];
$phone = get_field('phone', 'options');

$seo_content = get_field('seo_content');
$seo_title = $seo_content['seo_title'] ?? '';
$seo_text = $seo_content['seo_text'] ?? '';

?>

<!-- BEGIN of main content -->
<div class="page-content">

    <?php if (!empty($hero_section)) : ?>

        <section class="hero container">
            <div class="hero__inner" <?php if (!empty($background_image)) : bg($background_image, 'full_hd'); endif; ?>>
                <div class="hero__content">
                    <div class="hero__text">
                        <?php if (!empty($page_title)) : ?>
                            <h1 class="h1"><?php echo esc_html($page_title); ?></h1>
                        <?php endif; ?>
                        <?php if (!empty($page_page_subtitle)) : ?>
                            <p class="sub_title"><?php echo esc_html($page_page_subtitle); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="hero__notices-wrapper hero__notices-wrapper--desktop">
                        <?php if (!empty($info_notices_text) || !empty($info_notices_icon)) : ?>
                            <div class="hero__notices">
                                <div class="hero__notice">
                                    <?php if (!empty($info_notices_icon)) : ?>
                                        <div class="hero__notice-icon">
                                            <?php display_svg($info_notices_icon, 'hero__notice-icon-img', 'medium'); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($info_notices_text)) : ?>
                                        <div class="hero__notice-text">
                                            <?php echo wp_kses_post($info_notices_text); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>


                        <div class="hero__discount">

                            <?php if (!empty($discount_notices_value)) : ?>
                                <p class="discount-value"><?php echo wp_kses_post($discount_notices_value); ?></p>
                            <?php endif; ?>


                            <?php if (!empty($discount_notices)) : ?>
                                <?php echo wp_kses_post($discount_notices); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <?php if (!empty($info_notices_text) || !empty($info_notices_icon) || !empty($discount_notices)) : ?>
            <div class="hero__notices-wrapper hero__notices-wrapper--mobile">
                <?php if (!empty($info_notices_text) || !empty($info_notices_icon)) : ?>
                    <div class="hero__notices">
                        <div class="hero__notice">
                            <?php if (!empty($info_notices_icon)) : ?>
                                <div class="hero__notice-icon">
                                    <?php display_svg($info_notices_icon, 'hero__notice-icon-img', 'medium'); ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($info_notices_text)) : ?>
                                <div class="hero__notice-text">
                                    <?php echo wp_kses_post($info_notices_text); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="hero__discount">

                    <?php if (!empty($discount_notices_value)) : ?>
                        <p class="discount-value"><?php echo wp_kses_post($discount_notices_value); ?></p>
                    <?php endif; ?>


                    <?php if (!empty($discount_notices)) : ?>
                        <?php echo wp_kses_post($discount_notices); ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>


    <?php if (!empty($top_products) && class_exists('WooCommerce')) : ?>
        <section class="products-section container">
            <?php if (!empty($section_title)) : ?>
                <h2 class="section__title"><?php echo esc_html($section_title); ?></h2>
            <?php endif; ?>

            <div class="products-section__grid">
                <?php
                $products = [];
                $custom_products = [];
                $custom_product_ids = [];

                if (!empty($select_custom_products) && is_array($select_custom_products)) {
                    foreach ($select_custom_products as $row) {
                        $selected_product = $row['select_product'] ?? '';
                        if (empty($selected_product)) {
                            continue;
                        }

                        $product_id = is_object($selected_product) ? ($selected_product->ID ?? 0) : (int)$selected_product;
                        if (!$product_id) {
                            continue;
                        }

                        $product = wc_get_product($product_id);
                        if ($product) {
                            $custom_products[] = $product;
                            $custom_product_ids[] = $product_id;
                        }
                    }
                }

                $custom_products = array_slice($custom_products, 0, intval($products_count));

                if (count($custom_products) < intval($products_count)) {
                    $args = array(
                            'limit' => intval($products_count),
                            'status' => 'publish',
                            'stock_status' => 'instock',
                    );

                    switch ($products_type) {
                        case 'featured':
                            $args['featured'] = true;
                            $args['orderby'] = 'date';
                            $args['order'] = 'DESC';
                            break;
                        case 'on_sale':
                            $args['orderby'] = 'date';
                            $args['order'] = 'DESC';
                            break;
                        case 'best_selling':
                            $args['orderby'] = 'popularity';
                            $args['order'] = 'DESC';
                            break;
                        case 'recent':
                        default:
                            $args['orderby'] = 'date';
                            $args['order'] = 'DESC';
                            break;
                    }

                    if (!empty($product_category)) {
                        $args['category'] = array($product_category->slug);
                    }

                    if (!empty($custom_product_ids)) {
                        $args['exclude'] = $custom_product_ids;
                    }

                    $fallback_products = wc_get_products($args);

                    if ($products_type === 'on_sale' && !empty($fallback_products)) {
                        $fallback_products = array_filter($fallback_products, function ($product) {
                            return $product->is_on_sale();
                        });
                        $fallback_products = array_slice($fallback_products, 0, intval($products_count));
                    }

                    $products = array_merge($custom_products, $fallback_products);
                    $products = array_slice($products, 0, intval($products_count));

                    if (count($products) < intval($products_count)) {
                        $remaining = intval($products_count) - count($products);
                        $extra_args = $args;
                        if (isset($extra_args['category'])) {
                            unset($extra_args['category']);
                        }

                        $used_ids = array_map(function ($product) {
                            return $product ? $product->get_id() : 0;
                        }, $products);
                        $used_ids = array_filter($used_ids);
                        if (!empty($used_ids)) {
                            $extra_args['exclude'] = $used_ids;
                        }

                        $extra_args['limit'] = intval($products_count);
                        $extra_products = wc_get_products($extra_args);

                        if ($products_type === 'on_sale' && !empty($extra_products)) {
                            $extra_products = array_filter($extra_products, function ($product) {
                                return $product->is_on_sale();
                            });
                        }

                        $extra_products = array_slice($extra_products, 0, $remaining);
                        $products = array_merge($products, $extra_products);
                    }
                } else {
                    $products = $custom_products;
                }

                if (!empty($products)) :
                    foreach ($products as $product) :
                        global $product;
                        show_template('loop-product', ['product' => $product]);
                    endforeach;
                endif;
                ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($benefits)) : ?>
        <section class="benefits-section">
            <div class="container">
                <div class="benefits-section__grid">
                    <?php if (!empty($benefits_image)) : ?>
                        <div class="benefits-section__image-wrapper">
                            <?php echo wp_get_attachment_image($benefits_image, 'large', false, ['class' => 'benefits-section__image']); ?>
                            <?php if (!empty($benefits_title)) : ?>
                                <div class="benefits-section__image-text">
                                    <?php echo esc_html($benefits_title); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($benefits_items) && is_array($benefits_items)) : ?>
                        <div class="benefits-section__items">
                            <div class="benefits-section__items-grid">
                                <?php foreach ($benefits_items as $item) :
                                    $benefit_icon = $item['benefit_icon'] ?? '';
                                    $benefit_title = $item['benefit_title'] ?? '';
                                    $benefit_text = $item['benefit_text'] ?? '';

                                    if (!empty($benefit_title) || !empty($benefit_text)) :
                                        ?>
                                        <div class="benefits-section__item">
                                            <?php if (!empty($benefit_icon)) :
                                                $icon_id = is_array($benefit_icon) ? $benefit_icon['id'] : $benefit_icon;
                                                ?>
                                                <div class="benefits-section__item-icon">
                                                    <?php echo wp_get_attachment_image($icon_id, 'thumbnail', false, ['class' => 'benefits-section__item-icon-img']); ?>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($benefit_title)) : ?>
                                                <h3 class="benefits-section__item-title">
                                                    <?php echo wp_kses_post($benefit_title); ?>
                                                </h3>
                                            <?php endif; ?>

                                            <?php if (!empty($benefit_text)) : ?>
                                                <div class="benefits-section__item-text">
                                                    <?php echo wp_kses_post($benefit_text); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (class_exists('WooCommerce')) : ?>
        <section class="categories-section container">
            <h2 class="section__title"><?php echo esc_html($category_title); ?></h2>
            <div class="categories-section__grid">
                <?php
                $categories = [];

                if (!empty($select_custom_category) && is_array($select_custom_category)) {
                    foreach ($select_custom_category as $row) {
                        $selected = $row['select_category'] ?? null;

                        if (empty($selected)) {
                            continue;
                        }

                        if ($selected instanceof WP_Term) {
                            $term = $selected;
                        } elseif (is_numeric($selected)) {
                            $term = get_term((int)$selected, 'product_cat');
                        } elseif (is_array($selected) && !empty($selected['term_id'])) {
                            $term = get_term((int)$selected['term_id'], 'product_cat');
                        } else {
                            $term = null;
                        }

                        if ($term && !is_wp_error($term)) {
                            $categories[$term->term_id] = $term;
                        }
                    }
                }

                if (empty($categories)) {
                    $parent_category = get_term_by('slug', 'mebli-dlia-vannoi', 'product_cat');

                    if ($parent_category && !is_wp_error($parent_category)) {
                        $fallback_categories = get_terms(array(
                                'taxonomy' => 'product_cat',
                                'parent' => $parent_category->term_id,
                                'hide_empty' => true,
                                'number' => 4,
                                'orderby' => 'count',
                                'order' => 'DESC',
                        ));

                        if (!empty($fallback_categories) && !is_wp_error($fallback_categories)) {
                            foreach ($fallback_categories as $cat) {
                                $categories[$cat->term_id] = $cat;
                            }
                        }
                    }
                }

                if (!empty($categories)) :
                    foreach ($categories as $category) :
                        show_template('loop-category', ['category' => $category]);
                    endforeach;
                endif;
                ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($production)) : ?>
        <section class="production-section">
            <div class="container">
                <div class="production-section__grid">
                    <div class="production-section__reliability">
                        <?php if (!empty($reliability_title)) : ?>
                            <h2 class="production-section__reliability-title">
                                <?php echo esc_html($reliability_title); ?>
                            </h2>
                        <?php endif; ?>

                        <?php if (!empty($reliability_text)) : ?>
                            <div class="production-section__reliability-text">
                                <?php echo wp_kses_post($reliability_text); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($reliability_proofs) && is_array($reliability_proofs)) : ?>
                            <div class="production-section__proofs">
                                <div class="production-section__proofs-grid">
                                    <?php foreach ($reliability_proofs as $proof) :
                                        $proof_title = $proof['proof_title'] ?? '';
                                        $proof_image_raw = $proof['proof_image'] ?? '';
                                        $proof_image = is_array($proof_image_raw) ? $proof_image_raw['id'] : $proof_image_raw;

                                        if (!empty($proof_title) || !empty($proof_image)) :
                                            ?>
                                            <div class="production-section__proof">

                                                <?php if (!empty($proof_title)) : ?>
                                                    <div class="production-section__proof-title">
                                                        <?php echo esc_html($proof_title); ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($proof_image)) : ?>
                                                    <div class="production-section__proof-image">
                                                        <?php echo wp_get_attachment_image($proof_image, 'medium', false, ['class' => 'production-section__proof-img']); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($certificate_image) || !empty($certificate_link)) : ?>
                            <div class="production-section__certificate">
                                <?php if (!empty($certificate_image)) : ?>
                                    <div class="production-section__certificate-image">
                                        <?php echo wp_get_attachment_image($certificate_image, 'medium', false, ['class' => 'production-section__certificate-img']); ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($certificate_link)) :
                                    $certificate_url = is_array($certificate_link) ? $certificate_link['url'] : $certificate_link;
                                    ?>
                                    <a href="<?php echo esc_url($certificate_url); ?>"
                                       class="production-section__certificate-link btn btn--arrow">
                                        <?php echo esc_html($certificate_text); ?>
                                        <img src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/img/arrow_white.png"
                                             alt="" class="icon-arrow icon-arrow--white"/>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="production-section__advantages">
                        <?php if (!empty($advantages_title)) : ?>
                            <h2 class="production-section__advantages-title">
                                <?php echo esc_html($advantages_title); ?>
                            </h2>
                        <?php endif; ?>

                        <?php if (!empty($advantages) && is_array($advantages)) : ?>
                            <div class="production-section__advantages-list">
                                <?php foreach ($advantages as $advantage) :
                                    $advantage_icon_raw = $advantage['advantage_icon'] ?? '';
                                    $advantage_icon_id = '';
                                    if (!empty($advantage_icon_raw)) {
                                        if (is_array($advantage_icon_raw) && !empty($advantage_icon_raw['id'])) {
                                            $advantage_icon_id = intval($advantage_icon_raw['id']);
                                        } elseif (is_numeric($advantage_icon_raw)) {
                                            $advantage_icon_id = intval($advantage_icon_raw);
                                        }
                                    }
                                    $advantage_title = $advantage['advantage_title'] ?? '';
                                    $advantage_text = $advantage['advantage_text'] ?? '';

                                    if (!empty($advantage_title) || !empty($advantage_text)) :
                                        ?>
                                        <div class="production-section__advantage">
                                            <?php if (!empty($advantage_icon_id) && wp_attachment_is_image($advantage_icon_id)) : ?>
                                                <div class="production-section__advantage-icon">
                                                    <?php echo wp_get_attachment_image($advantage_icon_id, 'medium', false, ['class' => 'production-section__advantage-icon-img']); ?>
                                                </div>
                                            <?php endif; ?>

                                            <div class="production-section__advantage-content">
                                                <?php if (!empty($advantage_title)) : ?>
                                                    <h3 class="production-section__advantage-title">
                                                        <?php echo esc_html($advantage_title); ?>
                                                    </h3>
                                                <?php endif; ?>

                                                <?php if (!empty($advantage_text)) : ?>
                                                    <div class="production-section__advantage-text">
                                                        <?php echo wp_kses_post($advantage_text); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>


    <?php if (!empty($video_link)) : ?>
        <section class="video-section">
            <div class="container">

                <?php if ($video_title) : ?>
                    <h2 class="section__title"><?= esc_html($video_title); ?></h2>
                <?php endif; ?>

                <div class="video-section__embed js-video-embed">
                    <video class="video-section__video js-video-player" playsinline preload="metadata">
                        <source src="<?php echo esc_url($video_link); ?>" type="video/mp4">
                    </video>
                    <button type="button" class="video-section__play-overlay js-video-play-overlay"
                            aria-label="<?php esc_attr_e('Відтворити відео', 'vanna-kimnata'); ?>">
                        <?php if ($play_icon_id) : ?>
                            <?php echo wp_get_attachment_image($play_icon_id, 'medium', false, ['class' => 'video-section__play-icon', 'alt' => '']); ?>
                        <?php else : ?>
                            <span class="video-section__play-icon-placeholder"></span>
                        <?php endif; ?>
                    </button>
                </div>
                <!--
                <?php if (!empty($video_seo_link)) : ?>
                    <div class="video-section__link-wrapper">
                        <a href="<?php echo $video_seo_link['url'] ?: '#'; ?>"
                           class="video-section__link"
                           target="<?php echo $video_seo_link['target'] ?: '_self'; ?>">
                            <?php echo $video_seo_link['title'] ?: ''; ?>
                        </a>
                    </div>
                <?php endif; ?>
                -->

            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($promotion) && (!empty($promotion_image) || !empty($promotion_number) || !empty($promotion_text))) :
        $promotion_link = $promotion['promotion_link'] ?? '';
        ?>
        <section class="promotion-section">
            <div class="container">
                <?php if (!empty($promotion_title)) : ?>
                    <h2 class="section__title"><?php echo esc_html($promotion_title); ?></h2>
                <?php endif; ?>
                <?php if (!empty($promotion_link)) : ?>
                <a href="<?php echo $promotion_link['url'] ?: '#'; ?>"
                   style="text-decoration: none"
                   target="<?php echo $promotion_link['target'] ?: '_self'; ?>"
                   title="<?php echo esc_attr($promotion_link['title'] ?: ''); ?>">
                    <?php endif; ?>
                    <div class="promotion-section__banner<?php echo empty($promotion_image) ? ' promotion-section__banner--no-image' : ''; ?>" <?php if (!empty($promotion_image)) : bg($promotion_image, 'large'); endif; ?>>
                        <div class="promotion-section__overlay">
                            <?php if (!empty($promotion_number)) : ?>
                                <p class="promotion-section__number"><?php echo esc_html($promotion_number); ?>
                                    <?php if (!empty($promotion_before)) : ?>
                                        <span class="promotion-section__before"><?php echo esc_html($promotion_before); ?></span>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($promotion_text)) : ?>
                                <p class="promotion-section__text"><?php echo esc_html($promotion_text); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (!empty($promotion_link)) : ?>
                </a>
            <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php
    if (false) :
        $custom_posts = [];
        $custom_post_ids = [];

        if (!empty($select_custom_posts) && is_array($select_custom_posts)) {
            foreach ($select_custom_posts as $row) {
                $selected_post = $row['select_post'] ?? '';
                if (empty($selected_post)) {
                    continue;
                }

                $post_id = is_object($selected_post) ? ($selected_post->ID ?? 0) : (int)$selected_post;
                if (!$post_id) {
                    continue;
                }

                $post = get_post($post_id);
                if ($post instanceof WP_Post) {
                    $custom_posts[] = $post;
                    $custom_post_ids[] = $post_id;
                }
            }
        }

        $custom_posts = array_slice($custom_posts, 0, 4);

        if (count($custom_posts) < 4) {
            $fallback_query = new WP_Query(array(
                    'post_type' => 'post',
                    'posts_per_page' => 4,
                    'post_status' => 'publish',
                    'orderby' => 'date',
                    'order' => 'DESC',
                    'post__not_in' => $custom_post_ids,
            ));

            $fallback_posts = $fallback_query->posts;
            $posts = array_merge($custom_posts, $fallback_posts);
            $posts = array_slice($posts, 0, 4);
        } else {
            $posts = $custom_posts;
        }

        if (!empty($posts)) :
            ?>
            <section class="posts-section">
                <div class="container">

                    <div class="posts-section__header">

                        <?php if (!empty($blog_group['blog_title'])) : ?>
                            <h2 class="section__title">
                                <?php echo esc_html($blog_group['blog_title']); ?>
                            </h2>
                        <?php endif; ?>


                        <?php if (!empty($blog_link)) :
                            $blog_url = is_array($blog_link) ? $blog_link['url'] : $blog_link;
                            ?>
                            <a href="<?php echo esc_url($blog_url); ?>" class="posts-section__link btn btn--arrow">
                                <?php echo esc_html($blog_title_link); ?>
                                <img src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/img/arrow.png" alt=""
                                     class="icon-arrow"/>
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="posts-section__grid">
                        <?php
                        $post_index = 0;
                        $total_posts = count($posts);
                        foreach ($posts as $post) :
                            global $post;
                            setup_postdata($post);
                            if ($post_index === 0) {
                                show_template('loop-post', ['post' => $post, 'size' => 'large']);
                            } else {
                                if ($post_index === 1) {
                                    echo '<div class="posts-section__small-posts">';
                                }
                                show_template('loop-post', ['post' => $post, 'size' => 'small']);
                                if ($post_index === $total_posts - 1) {
                                    echo '</div>';
                                }
                            }
                            $post_index++;
                        endforeach;
                        wp_reset_postdata();
                        ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!empty($map_data) || !empty($legal_address) || !empty($warehouse_address) || !empty($contact_phones) || !empty($contact_emails)) : ?>
        <section class="map-section">
            <div class="container">
                <?php if (!empty($map_title)) : ?>
                    <h2 class="section__title">
                        <?php echo esc_html($map_title); ?>
                    </h2>
                <?php endif; ?>

                <?php if (!empty($map_data)) :
                    $map_search_url = '#';
                    if (preg_match('/src=["\']([^"\']+)["\']/', $map_data, $matches)) {
                        $iframe_src = $matches[1];
                        if (strpos($iframe_src, 'google.com/maps/embed') !== false) {
                            if (preg_match('/!1s([^!]+)/', $iframe_src, $location_matches)) {
                                $location = urldecode($location_matches[1]);
                                $map_search_url = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($location);
                            } else {
                                $map_search_url = 'https://www.google.com/maps';
                            }
                        } else {
                            $map_search_url = $iframe_src;
                        }
                    }
                    ?>
                    <div class="map-section__map-wrapper">
                        <?php
                        $map_iframe = $map_data;
                        $map_iframe = preg_replace('/width=["\'][^"\']*["\']/', 'width="100%"', $map_iframe);
                        $map_iframe = preg_replace('/height=["\'][^"\']*["\']/', 'height="100%"', $map_iframe);
                        $map_iframe = preg_replace('/<iframe/', '<iframe class="map-section__map"', $map_iframe);
                        $allowed_html = array(
                                'iframe' => array(
                                        'src' => array(),
                                        'width' => array(),
                                        'height' => array(),
                                        'style' => array(),
                                        'allowfullscreen' => array(),
                                        'loading' => array(),
                                        'referrerpolicy' => array(),
                                        'class' => array(),
                                ),
                        );
                        echo wp_kses($map_iframe, $allowed_html);
                        ?>

                        <?php if (!empty($legal_address) || !empty($warehouse_address) || !empty($contact_phones) || !empty($contact_emails)) : ?>
                            <div class="map-section__info">
                                <?php if (!empty($legal_address)) : ?>
                                    <div class="map-section__info-item">
                                        <h3 class="map-section__info-title"><?php _e('Юридична адреса', 'ad-wp'); ?></h3>
                                        <div class="map-section__info-text">
                                            <?php echo wp_kses_post($legal_address); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($warehouse_address)) : ?>
                                    <div class="map-section__info-item">
                                        <h3 class="map-section__info-title"><?php _e('Магазин-склад', 'ad-wp'); ?></h3>
                                        <div class="map-section__info-text">
                                            <?php echo wp_kses_post($warehouse_address); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($contact_phones) || !empty($phone) || !empty($contact_emails)) : ?>
                                    <div class="map-section__info-item">
                                        <h3 class="map-section__info-title"><?php _e('Зв\'язок', 'ad-wp'); ?></h3>
                                        <div class="map-section__info-text">
                                            <?php if (!empty($phone)) : ?>
                                                <div class="map-section__contact-item">
                                                    <a href="tel:<?php echo esc_attr(sanitize_number($phone)); ?>"
                                                       class="map-section__contact-link">
                                                        <?php echo esc_html($phone); ?>
                                                    </a>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($contact_phones) && is_array($contact_phones)) : ?>
                                                <?php foreach ($contact_phones as $contact_phone) : ?>
                                                    <?php if (!empty($contact_phone['phone'])) : ?>
                                                        <div class="map-section__contact-item">
                                                            <a href="tel:<?php echo esc_attr(sanitize_number($contact_phone['phone'])); ?>"
                                                               class="map-section__contact-link">
                                                                <?php echo esc_html($contact_phone['phone']); ?>
                                                            </a>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            <?php endif; ?>

                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($view_more_map) && !empty($map_link['url'])) : ?>
                            <a href="<?php echo esc_url($map_link['url']); ?>"
                               target="<?php echo esc_attr($map_link['target'] ?: '_blank'); ?>"
                               rel="noopener noreferrer"
                               class="map-section__view-more btn btn-solid">

                                <?php if (!empty($map_icon)) : ?>
                                    <?php echo wp_get_attachment_image(
                                            $map_icon,
                                            'thumbnail',
                                            false,
                                            ['class' => 'map-section__view-more-icon']
                                    ); ?>
                                <?php endif; ?>

                                <span class="map-section__view-more-text">
                                        <?php echo esc_html($view_more_map); ?>
                                    </span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($seo_content)) : ?>
        <section class="seo-section">
            <div class="container">
                <?php if (!empty($seo_title)) : ?>
                    <h2 class="section__title"><?php echo esc_html($seo_title); ?></h2>
                <?php endif; ?>
                <div class="seo-section__content">
                    <?php echo wp_kses_post($seo_text); ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

</div>
<!-- END of main content -->

<?php get_footer(); ?>
