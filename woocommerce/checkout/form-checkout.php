<?php
/**
 * Checkout Form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-checkout.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

if (!defined("ABSPATH")) {
    exit();
}

do_action('woocommerce_before_checkout_form', $checkout);

if (
        !$checkout->is_registration_enabled() &&
        $checkout->is_registration_required() &&
        !is_user_logged_in()
) {
    echo esc_html(
            apply_filters(
                    'woocommerce_checkout_must_be_logged_in_message',
                    __('You must be logged in to checkout.', 'woocommerce')
            )
    );
    return;
}
?>

<div class="checkout-page">

    <h1><?php echo esc_html(get_the_title(wc_get_page_id('checkout'))); ?></h1>

    <form name="checkout" method="post" class="checkout woocommerce-checkout"
          action="<?php echo esc_url(wc_get_checkout_url()); ?>" enctype="multipart/form-data"
          aria-label="<?php echo esc_attr__('Checkout', 'woocommerce'); ?>">
        <div class="checkout-grid">
            <div class="checkout-left">
                <div class="checkout-block">
                    <?php woocommerce_order_review(); ?>
                </div>

                <div class="checkout-block">
                    <?php do_action('woocommerce_checkout_billing'); ?>
                </div>

                <div class="checkout-block">
                    <?php do_action('woocommerce_checkout_shipping'); ?>
                </div>

                <div class="checkout-block">
                    <?php woocommerce_checkout_payment(); ?>
                </div>
            </div>

            <div class="checkout-right">
                <?php wc_get_template('checkout/summary.php'); ?>
            </div>
        </div>
    </form>

    <?php do_action('woocommerce_after_checkout_form', $checkout); ?>
</div>
