<?php
defined('ABSPATH') || exit;

global $product;

if (!wc_review_ratings_enabled()) {
    return;
}

$rating_count = $product->get_rating_count();
$review_count = $product->get_review_count();
$average = round((float)$product->get_average_rating(), 1);
if ($review_count > 0) : ?>
    <div class="vk-product-rating">
        <p class="vk-product-rating__label"><?php echo esc_html__('Оцінка користувачів:', 'ad-wp'); ?></p>
        <div class="vk-product-rating__row">
            <span class="vk-product-rating__stars"
                  aria-label="<?php echo esc_attr(sprintf(__('Рейтинг: %s з 5', 'ad-wp'), $average)); ?>">
            <?php for ($s = 1; $s <= 5; $s++) : ?>
                <i class="<?php echo $s <= round($average) ? 'fa-solid' : 'fa-regular'; ?> fa-star"
                   aria-hidden="true"></i>
            <?php endfor; ?>
        </span>

            <?php if ($rating_count > 0) : ?>
                <?php
                $tabs = get_field('products_tabs', 'options') ?: [];
                $tab_reviews = $tabs['reviews'] ?? '';
                $reviews_aria = $tab_reviews ? sprintf('%s (%d)', $tab_reviews, $review_count) : sprintf(__('%s відгуків', 'ad-wp'), $review_count);
                ?>
                <span class="vk-product-rating__avg"><?php echo esc_html($average); ?></span>
                <a href="#vk-product-reviews" class="vk-product-rating__reviews"
                   aria-label="<?php echo esc_attr($reviews_aria); ?>">
                    <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/message-text.svg'); ?>"
                         aria-hidden="true">
                    <span>(<?php echo esc_html($review_count); ?>)</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>