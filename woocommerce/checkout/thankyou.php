<?php
/**
 * Thankyou page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/thankyou.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.1.0
 *
 * @var WC_Order $order
 */

defined('ABSPATH') || exit;

if (!$order) {
    return;
}

do_action('woocommerce_before_thankyou', $order->get_id());

if ($order->has_status('failed')) {
    $thanks_title = get_field('failure_title');
    $thanks_text = get_field('failure_text');
    $thanks_banner = get_field('failure_banner');
} elseif ($order->has_status('pending')) {
    $thanks_title = get_field('awaiting_payment_title');
    $thanks_text = get_field('awaiting_payment_text');
    $thanks_banner = get_field('awaiting_payment_banner');
} else {
    $thanks_title = get_field('thanks_title');
    $thanks_text = get_field('thanks_text');
    $thanks_banner = get_field('thanks_banner');
}

if (empty($thanks_banner)) {
    $thanks_banner = get_field('thanks_banner');
}
?>

    <section class="vk-thankyou">
        <div class="vk-thankyou__inner">
            <div class="vk-thankyou__main">
                <?php if ($thanks_title) : ?>
                    <h1 class="vk-thankyou__title"><?php echo esc_html($thanks_title); ?></h1>
                <?php endif; ?>

                <?php if ($thanks_text) : ?>
                    <div class="vk-thankyou__text">
                        <?php echo wp_kses_post($thanks_text); ?>
                    </div>
                <?php endif; ?>

                <div class="vk-thankyou__order-card">
                    <div class="vk-thankyou__order-heading">
                        <span><?php esc_html_e('Замовлення', 'ad-wp'); ?></span>
                    </div>

                    <ul class="vk-thankyou__order-list">
                        <?php if ($order->get_order_number()) : ?>
                            <li>
                                <span class="vk-thankyou__label"><?php esc_html_e('Номер замовлення', 'ad-wp'); ?></span>
                                <span class="vk-thankyou__value"><?php echo esc_html($order->get_order_number()); ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if ($order->get_formatted_order_total()) : ?>
                            <li>
                                <span class="vk-thankyou__label"><?php esc_html_e('Сума замовлення', 'ad-wp'); ?></span>
                                <span class="vk-thankyou__value"><?php echo wp_kses_post($order->get_formatted_order_total()); ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if ($order->get_payment_method_title()) : ?>
                            <li>
                                <span class="vk-thankyou__label"><?php esc_html_e('Оплата', 'ad-wp'); ?></span>
                                <span class="vk-thankyou__value">
							<?php echo wp_kses_post($order->get_payment_method_title()); ?>
						</span>
                            </li>
                        <?php endif; ?>
                        <?php if ($order->get_shipping_method()) : ?>
                            <li>
                                <span class="vk-thankyou__label"><?php esc_html_e('Спосіб доставки', 'ad-wp'); ?></span>
                                <span class="vk-thankyou__value">
							<?php echo wp_kses_post($order->get_shipping_method()); ?>
						</span>
                            </li>
                        <?php endif; ?>
                        <?php if ($order->get_formatted_shipping_address()) : ?>
                            <li>
                                <span class="vk-thankyou__label"><?php esc_html_e('Адреса доставки', 'ad-wp'); ?></span>
                                <span class="vk-thankyou__value">

                            <?php
                            $address = $order->get_address('shipping');
                            $address_parts = [];
                            $address_str[] = !empty($address['address_1']) ? $address['address_1'] : '';
                            $address_str[] = !empty($address['address_2']) ? $address['address_2'] : '';
                            $address_str[] = !empty($order->get_meta('mrkv_ua_shipping_nova-poshta_address_flat')) ? __('кв.') . ' ' . $order->get_meta('mrkv_ua_shipping_nova-poshta_address_flat') : '';
                            $address_str[] = !empty($address['city']) ? $address['city'] : '';

                            echo implode(', ', $address_str);
                            ?>
						</span>
                            </li>
                        <?php endif; ?>
                    </ul>

                </div>
                <?php if ($order->has_status('failed')) : ?>
                    <div class="vk-thankyou__actions">
                        <a href="<?php echo $order->get_checkout_payment_url(); ?>"
                           class="vk-thankyou__btn btn btn-outline">
                            <?php esc_html_e('Спробувати ще раз', 'ad-wp'); ?>
                        </a>
                    </div>
                <?php elseif ($order->has_status('pending')) : ?>
                    <div class="vk-thankyou__actions">
                        <a href="<?php echo $order->get_checkout_payment_url(); ?>"
                           class="vk-thankyou__btn btn btn-outline">
                            <?php esc_html_e('Оплатити замовлення', 'ad-wp'); ?>
                        </a>
                    </div>
                <?php else : ?>
                    <div class="vk-thankyou__actions">
                        <a href="<?php echo esc_url(wc_get_page_permalink('/')); ?>"
                           class="vk-thankyou__btn btn btn-outline">
                            <?php esc_html_e('Продовжити покупки', 'ad-wp'); ?>
                        </a>

                        <?php if (is_user_logged_in()) : ?>
                            <a href="<?php echo esc_url(wc_get_endpoint_url('orders', '', wc_get_page_permalink('myaccount'))); ?>"
                               class="vk-thankyou__btn btn btn-solid">
                                <?php esc_html_e('Перейти в мої замовлення', 'ad-wp'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($thanks_banner) : ?>
                <div class="vk-thankyou__banner">
                    <div class="vk-thankyou__banner-bg"
                         style="background-image: url('<?php echo esc_url($thanks_banner['url']); ?>');"></div>
                </div>
            <?php endif; ?>
        </div>
    </section>

<?php
do_action('woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id());
