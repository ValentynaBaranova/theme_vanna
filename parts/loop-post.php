<?php
/**
 * Post Card Template
 *
 * @var WP_Post $post
 * @var string $size - 'large' or 'small' (default: 'small')
 */

if (!defined('ABSPATH')) {
    exit;
}

global $post;

if (!$post) {
    return;
}

$size = isset($args['size']) ? $args['size'] : 'small';
$is_large = $size === 'large';

$post_id = $post->ID;
$post_title = get_the_title($post_id);
$post_link = get_permalink($post_id);
$post_date = get_the_date('j F Y', $post_id);
$post_excerpt = get_the_excerpt($post_id);
$post_image_id = get_post_thumbnail_id($post_id);
$post_image = $post_image_id ? wp_get_attachment_image_url($post_image_id, $is_large ? 'large' : 'medium') : '';

$categories = get_the_category($post_id);
$category_name = !empty($categories) ? $categories[0]->name : '';

?>

<div class="post-card post-card--<?php echo esc_attr($size); ?>">
    <?php if ($post_image) : ?>
        <div class="post-card__image">
<!--            <a href="--><?php //echo esc_url($post_link); ?><!--" class="post-card__image-link">-->
                <img src="<?php echo esc_url($post_image); ?>" alt="<?php echo esc_attr($post_title); ?>" class="post-card__img">
<!--            </a>-->
        </div>
    <?php endif; ?>

    <div class="post-card__content">
        <?php if (!empty($category_name)) : ?>
            <div class="post-card__category">
                <?php echo esc_html($category_name); ?>
            </div>
        <?php endif; ?>

        <h3 class="post-card__title">
<!--            <a href="--><?php //echo esc_url($post_link); ?><!--" class="post-card__title-link">-->
                <?php echo esc_html($post_title); ?>
<!--            </a>-->
        </h3>

        <div class="post-card__meta">
            <i class="fas fa-calendar"></i>
            <span class="post-card__date"><?php echo esc_html($post_date); ?></span>
        </div>

        <?php if ($is_large && !empty($post_excerpt)) : ?>
            <div class="post-card__excerpt">
                <?php echo wp_kses_post($post_excerpt); ?>
            </div>
        <?php endif; ?>
    </div>
</div>
