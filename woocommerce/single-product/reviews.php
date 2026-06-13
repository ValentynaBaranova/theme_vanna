<?php
defined('ABSPATH') || exit;

if (empty($product) || !is_a($product, 'WC_Product')) {
    global $product;
}

if (empty($product) || !is_a($product, 'WC_Product')) {
    return;
}

$img_url = get_template_directory_uri() . '/assets/img';
?>

<section id="vk-product-reviews" class="vk-product-section vk-product-section--reviews">
    <div class="vk-reviews-header">
        <h2 class="vk-product-section__title"><?php echo esc_html__('Відгуки', 'ad-wp'); ?></h2>
        <button type="button" class="btn btn-outline  btn--arrow vk-reviews-add-btn js-open-review-modal" aria-label="<?php esc_attr_e('Додати відгук', 'ad-wp'); ?>">
            <img class="icon-arrow" src="<?php echo esc_url($img_url . '/plus.svg'); ?>" width="20" height="20" alt="" aria-hidden="true">
            <?php echo esc_html__('Додати відгук', 'ad-wp'); ?>
        </button>
    </div>

    <?php
    $approved_reviews = get_comments([
        'post_id'  => $product->get_id(),
        'type'     => 'review',
        'status'   => 'approve',
        'orderby'  => 'comment_date',
        'order'    => 'DESC',
    ]);

    $total       = count($approved_reviews);
    $rating_sum  = 0;
    $counts      = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

    foreach ($approved_reviews as $review) {
        $r = intval(get_comment_meta($review->comment_ID, 'rating', true));
        if ($r >= 1 && $r <= 5) {
            $rating_sum += $r;
            $counts[$r]++;
        }
    }

    $avg = $total > 0 ? round($rating_sum / $total, 1) : 0;
    ?>

    <div class="vk-reviews-row<?php echo $total === 0 ? ' vk-reviews-row--empty' : ''; ?>">
        <?php if ($total > 0) : ?>
        <div class="vk-reviews-summary">
            <div class="vk-reviews-summary__bars">
                <?php foreach ([5, 4, 3, 2, 1] as $star) :
                    $pct = $total > 0 ? round($counts[$star] / $total * 100) : 0;
                ?>
                <div class="vk-reviews-summary__bar">
                    <?php echo $star; ?>
                    <span class="vk-reviews-summary__bar-fill">
                        <span class="vk-reviews-summary__bar-fill-inner" style="width: <?php echo $pct; ?>%;"></span>
                    </span>
                    <span class="vk-reviews-summary__bar-label">(<?php echo $counts[$star]; ?>)</span>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="vk-reviews-summary__rating">
                <span class="vk-reviews-summary__value"><?php echo esc_html($avg); ?></span>
                <span class="vk-reviews-summary__stars">
                    <?php for ($s = 1; $s <= 5; $s++) : ?>
                        <i class="<?php echo $s <= round($avg) ? 'fa-solid' : 'fa-regular'; ?> fa-star"></i>
                    <?php endfor; ?>
                </span>
                <span class="vk-reviews-summary__count">
                    <?php echo esc_html__('Оцінки', 'ad-wp'); ?> (<?php echo $total; ?>)
                </span>
            </div>
        </div>
        <?php endif; ?>

        <div class="vk-reviews-cards">
            <?php if ($approved_reviews) : ?>
                <?php foreach ($approved_reviews as $review) :
                    $r    = intval(get_comment_meta($review->comment_ID, 'rating', true));
                    $date = get_comment_date('d.m.Y', $review->comment_ID);
                ?>
                <div class="vk-review-card">
                    <div class="vk-review-card__header">
                        <div class="vk-review-card__stars">
                            <?php for ($s = 1; $s <= 5; $s++) : ?>
                                <i class="<?php echo $s <= $r ? 'fa-solid' : 'fa-regular'; ?> fa-star"></i>
                            <?php endfor; ?>
                        </div>
                        <div class="vk-review-card__author"><?php echo esc_html($review->comment_author); ?></div>
                        <div class="vk-review-card__text"><?php echo nl2br(esc_html($review->comment_content)); ?></div>
                    </div>
                    <div class="vk-review-card__date"><?php echo esc_html($date); ?></div>
                </div>
                <?php endforeach; ?>
            <?php else : ?>
                <p class="vk-reviews-empty"><?php echo esc_html__('Відгуків ще немає. Будьте першим!', 'ad-wp'); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <?php
    $advantages       = get_field('advantages', 'options') ?: [];
    $advantages_title = get_field('advantages_title', 'options') ?: '';
    if (!empty($advantages)) :
    ?>
    <div class="vk-reviews-why-buy">
        <h3 class="vk-product-section__title"><?php echo esc_html($advantages_title ?: __('Чому варто купувати у нас', 'ad-wp')); ?></h3>
        <div class="vk-reviews-why-buy__grid">
            <?php foreach ($advantages as $item) :
                $icon = $item['icon'] ?? null;
                $icon_url = '';
                if (is_array($icon) && !empty($icon['url'])) {
                    $icon_url = $icon['url'];
                } elseif (is_numeric($icon)) {
                    $icon_url = wp_get_attachment_image_url((int) $icon, 'full') ?: '';
                }
                $title = $item['title'] ?? '';
                $text  = $item['text'] ?? '';
                if ($title === '' && $text === '') continue;
            ?>
            <div class="vk-reviews-why-buy__item">
                <?php if ($icon_url) : ?>
                <img src="<?php echo esc_url($icon_url); ?>" alt="" class="vk-reviews-why-buy__icon" width="48" height="48">
                <?php endif; ?>
                <?php if ($title !== '') : ?>
                <h4 class="vk-product-section__title vk-reviews-why-buy__item-title"><?php echo esc_html($title); ?></h4>
                <?php endif; ?>
                <?php if ($text !== '') : ?>
                <p class="vk-reviews-why-buy__item-desc"><?php echo esc_html($text); ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</section>

<div id="vk-review-modal" class="vk-modal" role="dialog" aria-modal="true" aria-labelledby="vk-review-modal-title" aria-hidden="true">
    <div class="vk-modal__backdrop js-close-review-modal"></div>
    <div class="vk-modal__box">
        <h2 id="vk-review-modal-title" class="vk-modal__title"><?php echo esc_html__('Залиште свій відгук', 'ad-wp'); ?></h2>

        <form class="js-review-form" novalidate>
            <?php wp_nonce_field('vk_submit_review', 'vk_review_nonce'); ?>
            <input type="hidden" name="product_id" value="<?php echo esc_attr($product->get_id()); ?>">
            <input type="hidden" class="js-review-rating" name="rating" value="0">

            <div class="vk-review-form__rating">
                <div class="vk-review-form__stars js-review-stars">
                    <?php
                    $star_labels = ['Погано', 'Так собі', 'Нормально', 'Добре', 'Чудово'];
                    foreach ($star_labels as $i => $label) :
                        $rating = $i + 1;
                    ?>
                    <div class="vk-review-form__star-wrap">
                        <button type="button" class="vk-review-form__star js-review-star"
                                data-rating="<?php echo $rating; ?>"
                                aria-label="<?php echo esc_attr($rating . ' — ' . $label); ?>">
                            <i class="fa-regular fa-star" aria-hidden="true"></i>
                        </button>
                        <span class="vk-review-form__star-label"><?php echo esc_html($label); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="vk-review-form__field">
                <input type="text" class="vk-review-form__input js-review-author"
                       name="author" placeholder="<?php esc_attr_e("Вкажіть ваше ім'я", 'ad-wp'); ?>"
                       maxlength="100" autocomplete="name">
            </div>

            <div class="vk-review-form__field">
                <textarea class="vk-review-form__textarea js-review-comment"
                          name="comment" placeholder="<?php esc_attr_e('Вкажіть ваш коментар', 'ad-wp'); ?>"
                          rows="9" maxlength="2000"></textarea>
            </div>

            <div class="vk-review-form__actions">
                <button type="button" class="btn btn-outline js-close-review-modal vk-review-form__cancel">
                    <?php echo esc_html__('Вийти', 'ad-wp'); ?>
                </button>
                <button type="submit" class="btn btn-primary vk-review-form__submit js-review-submit" disabled>
                    <?php echo esc_html__('Надіслати відгук', 'ad-wp'); ?>
                </button>
            </div>

            <div class="vk-review-form__notice js-review-notice" hidden></div>
        </form>
    </div>
</div>
