<?php
defined('ABSPATH') || exit;
if (!isset($checkout) || !$checkout instanceof WC_Checkout) {
    $checkout = WC()->checkout();
}
?>

<div class="woocommerce-checkout-review-order">

    <div class="checkout-summary">

        <h3 class="checkout-summary__title">Разом</h3>

        <div class="checkout-summary__row checkout-summary__products">
            <span class="label">
                <?php echo WC()->cart->get_cart_contents_count(); ?> товарів на суму
            </span>
            <span class="value">
                <?php wc_cart_totals_subtotal_html(); ?>
            </span>
        </div>

        <div class="checkout-summary__row checkout-summary__shipping">
            <span class="label">Вартість доставки</span>
            <span class="value">за тарифами перевізника</span>
        </div>
        <div class="checkout-summary__row checkout-summary__total">
            <span class="label">До сплати</span>
            <span class="value" id="checkout-summary-total">
        <?php wc_cart_totals_order_total_html(); ?>
    </span>
        </div>


        <div class="checkout-summary__terms">
            <p>Підтверджуючи замовлення, я приймаю умови:</p>

            <ul>
                <li><a href="/oferta" target="_blank">Договір оферти</a></li>
                <li><a href="/privacy-policy" target="_blank">Політика конфіденційності</a></li>
            </ul>

            <div class="woocommerce-additional-fields">
                <?php if (apply_filters('woocommerce_enable_order_notes_field', 'yes' === get_option('woocommerce_enable_order_comments', 'yes'))) : ?>
                    <div class="woocommerce-additional-fields__field-wrapper">
                        <?php foreach ($checkout->get_checkout_fields('order') as $key => $field) : ?>
                            <?php woocommerce_form_field($key, $field, $checkout->get_value($key)); ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="form-row place-order">
            <?php
            $order_button_text = apply_filters('woocommerce_order_button_text', __('Підтвердити замовлення', 'woocommerce'));
            ?>

            <?php do_action('woocommerce_review_order_before_submit'); ?>

            <button type="submit"
                    class="button alt btn btn-solid"
                    name="woocommerce_checkout_place_order"
                    id="place_order"
                    value="<?php echo esc_attr($order_button_text); ?>"
                    data-value="<?php echo esc_attr($order_button_text); ?>">
                <?php echo esc_html($order_button_text); ?>
            </button>

            <?php do_action('woocommerce_review_order_after_submit'); ?>

            <?php wp_nonce_field('woocommerce-process_checkout', 'woocommerce-process-checkout-nonce'); ?>

        </div>
    </div>
</div>