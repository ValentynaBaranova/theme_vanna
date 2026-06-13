(function ($) {
    'use strict';

    const DEBUG = typeof vkGtmData !== 'undefined' && !!vkGtmData.debug;
    if (DEBUG && typeof console !== 'undefined' && console.log) {
        console.log('[GTM Ecommerce] script loaded');
    }
    const currency = (typeof vkGtmData !== 'undefined' && vkGtmData.currency) ? vkGtmData.currency : 'UAH';

    function log(label, data) {
        if (DEBUG && console && console.log) {
            console.log('[GTM Ecommerce]', label, data !== undefined ? data : '');
        }
    }

    function pushEvent(eventName, ecommerce) {
        if (typeof window.dataLayer === 'undefined') {
            window.dataLayer = [];
        }
        const payload = { event: eventName, ecommerce: ecommerce || {} };
        window.dataLayer.push(payload);
        log('pushEvent: ' + eventName, payload);
    }

    $(document).ready(function () {

        function handleAddToCartPayload() {
            log('add_to_cart handler invoked');
            const $payload = $('#vk-gtm-atc-payload');
            if (!$payload.length) {
                log('add_to_cart: #vk-gtm-atc-payload not found');
                return;
            }
            const rawPayload = $payload.data('payload') || $payload.attr('data-payload');
            if (!rawPayload) {
                log('add_to_cart: no data-payload in #vk-gtm-atc-payload');
                return;
            }
            try {
                const data = typeof rawPayload === 'string' ? JSON.parse(rawPayload) : rawPayload;
                if (data && data.event && data.ecommerce) {
                    pushEvent(data.event, data.ecommerce);
                } else {
                    log('add_to_cart: invalid payload structure', data);
                }
            } catch (e) {
                console.warn('[GTM Ecommerce] add_to_cart parse error', e);
            }
        }

        let addToCartTimer = null;
        $(document.body).on('added_to_cart wc_fragments_refreshed', function (ev) {
            clearTimeout(addToCartTimer);
            addToCartTimer = setTimeout(function () {
                log(ev.type + ' triggered');
                handleAddToCartPayload();
            }, 200);
        });

        $(document).on('click', '.product-archive-card__image-link, .product-archive-card__title-link, .product-card__image-link, .product-card__title-link', function (e) {
            log('select_item: product link clicked');
            const $card = $(this).closest('.product-archive-card, .product-card');
            if (!$card.length) {
                log('select_item: card not found');
                return;
            }
            const itemData = $card.data('gtm-item') || $card.attr('data-gtm-item');
            if (!itemData) {
                log('select_item: no data-gtm-item on card');
                return;
            }
            try {
                const item = typeof itemData === 'string' ? JSON.parse(itemData) : itemData;
                pushEvent('select_item', {
                    currency: currency,
                    item_list_name: item.item_list_name || 'Product List',
                    items: [item]
                });
            } catch (err) {
                console.warn('[GTM Ecommerce] select_item parse error', err);
            }
        });

        $(document).on('click', '.header__mini-cart-remove-link', function (e) {
            log('remove_from_cart: remove link clicked');
            const $item = $(this).closest('.header__mini-cart-item');
            if (!$item.length) {
                log('remove_from_cart: cart item not found');
                return;
            }
            const itemData = $item.attr('data-gtm-item');
            if (!itemData) {
                log('remove_from_cart: no data-gtm-item on cart item');
                return;
            }
            try {
                const item = JSON.parse(itemData);
                const value = (item.price || 0) * (item.quantity || 1);
                pushEvent('remove_from_cart', {
                    currency: currency,
                    value: value,
                    items: [item]
                });
            } catch (err) {
                console.warn('[GTM Ecommerce] remove_from_cart parse error', err);
            }
        });

        $(document).on('click', '.js-add-to-favorites, .product-archive-card__wishlist', function (e) {
            log('add_to_wishlist: wishlist button clicked');
            const $card = $(this).closest('.product-archive-card, .product');
            let item = null;
            if ($card.length) {
                const itemData = $card.attr('data-gtm-item') || $card.data('gtm-item');
                if (itemData) {
                    try {
                        item = typeof itemData === 'string' ? JSON.parse(itemData) : itemData;
                    } catch (err) {}
                }
            }
            if (!item && $card.length && $card.find('[data-product_id]').length) {
                const pid = $card.find('[data-product_id]').first().data('product_id');
                if (pid) {
                    item = { item_id: String(pid), item_name: '', price: 0, quantity: 1, item_list_name: 'Wishlist' };
                    log('add_to_wishlist: using fallback item from data-product_id', pid);
                }
            }
            if (item) {
                pushEvent('add_to_wishlist', {
                    currency: currency,
                    value: (item.price || 0) * (item.quantity || 1),
                    items: [item]
                });
            } else {
                log('add_to_wishlist: no item data found, event not sent');
            }
        });

        $(document.body).on('change', 'input[name^="shipping_method"], #shipping_method input, .woocommerce-shipping-methods input', function () {
            log('add_shipping_info: shipping method changed');
            if (!$('form.checkout').length || window._vkGtmShippingFired) {
                log('add_shipping_info: skipped (no checkout form or already fired)');
                return;
            }
            window._vkGtmShippingFired = true;
            const shippingTier = $(this).closest('li').find('label').first().text().trim() || $(this).siblings('label').text().trim() || '';
            const items = (typeof vkGtmData !== 'undefined' && Array.isArray(vkGtmData.checkout_items)) ? vkGtmData.checkout_items : [];
            const value = (typeof vkGtmData !== 'undefined' && typeof vkGtmData.checkout_value === 'number') ? vkGtmData.checkout_value : 0;
            log('add_shipping_info: shippingTier=' + shippingTier + ', items=' + items.length + ', value=' + value);
            if (items.length) {
                const ecom = { currency: currency, value: value, items: items };
                if (shippingTier) ecom.shipping_tier = shippingTier;
                pushEvent('add_shipping_info', ecom);
            } else {
                log('add_shipping_info: no checkout_items, event not sent');
            }
        });

        $(document.body).on('change', 'input[name="payment_method"]', function () {
            log('add_payment_info: payment method changed');
            if (!$('form.checkout').length || window._vkGtmPaymentFired) {
                log('add_payment_info: skipped (no checkout form or already fired)');
                return;
            }
            window._vkGtmPaymentFired = true;
            const paymentType = $(this).closest('.wc_payment_method').find('label').first().text().trim() || $(this).siblings('label').text().trim() || '';
            const items = (typeof vkGtmData !== 'undefined' && Array.isArray(vkGtmData.checkout_items)) ? vkGtmData.checkout_items : [];
            const value = (typeof vkGtmData !== 'undefined' && typeof vkGtmData.checkout_value === 'number') ? vkGtmData.checkout_value : 0;
            log('add_payment_info: paymentType=' + paymentType + ', items=' + items.length + ', value=' + value);
            if (items.length) {
                const ecom = { currency: currency, value: value, items: items };
                if (paymentType) ecom.payment_type = paymentType;
                pushEvent('add_payment_info', ecom);
            } else {
                log('add_payment_info: no checkout_items, event not sent');
            }
        });

        window.vkGtmPushViewItemListFromHtml = function (htmlString) {
            if (!htmlString || typeof htmlString !== 'string') {
                return;
            }
            const $wrap = $('<div>').append($.parseHTML(htmlString, document, true));
            const items = [];
            $wrap.find('.product-archive-card').each(function () {
                const raw = $(this).attr('data-gtm-item');
                if (!raw) {
                    return;
                }
                try {
                    items.push(typeof raw === 'string' ? JSON.parse(raw) : raw);
                } catch (err) {
                    console.warn('[GTM Ecommerce] view_item_list (load more) parse error', err);
                }
            });
            if (!items.length) {
                return;
            }
            const finger = items
                .map(function (i) {
                    return i && i.item_id != null ? String(i.item_id) : '';
                })
                .join('\0');
            if (window._vkGtmLastViewListFinger === finger) {
                log('view_item_list (load more): skipped duplicate batch');
                return;
            }
            window._vkGtmLastViewListFinger = finger;
            pushEvent('view_item_list', {currency: currency, items: items});
        };
    });
})(jQuery);
