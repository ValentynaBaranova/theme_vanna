import './plugins/lazyload.js';
import $ from 'jquery';

$(document).on('ready', function () {
    $('a[href^="#"]').not('.header__mini-cart-remove-link').on('click', function (event) {
        const targetId = $(this).attr('href');
        if (targetId.length < 2) return;
        event.preventDefault();

        const targetElement = $(targetId);

        if (targetElement.length) {
            const header = $('header.header');
            const targetPosition =
                targetElement.offset().top - header.get(0).clientHeight;

            $('html, body').animate(
                {
                    scrollTop: targetPosition,
                },
                500
            );
        }
    });

    $('.header__phone-toggle').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $dropdown = $(this)
            .closest('.header__phone-dropdown')
            .find('.header__phone-dropdown-menu');
        const isActive = $dropdown.hasClass('active');

        $('.header__phone-dropdown-menu').removeClass('active');
        $('.header__phone-toggle').removeClass('active');

        if (!isActive) {
            $dropdown.addClass('active');
            $(this).addClass('active');
        }
    });

    $(document).on('click', function (e) {
        if (!$(e.target).closest('.header__phone-dropdown').length) {
            $('.header__phone-dropdown-menu').removeClass('active');
            $('.header__phone-toggle').removeClass('active');
        }
    });

    const initHeaderSearch = () => {
        let scrollLockY = 0;
        let isScrollLocked = false;

        const lockPageScroll = () => {
            if (isScrollLocked) return;
            scrollLockY = window.scrollY || window.pageYOffset || document.documentElement.scrollTop || 0;
            $('html, body').addClass('search-overlay-open');
            $('body').css({
                position: 'fixed',
                top: `-${scrollLockY}px`,
                left: '0',
                right: '0',
                width: '100%',
            });
            isScrollLocked = true;
        };

        const unlockPageScroll = () => {
            if (!isScrollLocked) return;
            $('html, body').removeClass('search-overlay-open');
            $('body').css({
                position: '',
                top: '',
                left: '',
                right: '',
                width: '',
            });
            window.scrollTo(0, scrollLockY);
            isScrollLocked = false;
        };

        $('.header__search-col').each(function () {
            const $col = $(this);
            const $input = $col.find('.header__search-input');
            const $form = $col.find('form');
            if (!$input.length) return;

            const popularList = $col.find('.js-search-popular-list');
            const autocompleteWrap = $col.find('.js-search-autocomplete');
            const autocompleteList = $col.find('.js-search-autocomplete-list');

            let isEmptySearch = true;

            const updateValueState = () => {
                const hasValue = String($input.val() || '').trim().length > 0;
                const valueLength = String($input.val() || '').trim().length;
                const isQueryReady = valueLength >= 3;
                const wasQueryReady = $col.hasClass('is-query-ready');
                $col.toggleClass('has-value', hasValue);
                $col.toggleClass('is-query-ready', isQueryReady);
                $input.attr('autocomplete', 'off');

                if (!wasQueryReady && isQueryReady) {
                    setTimeout(() => {
                        const el = $input.get(0);
                        if (!el) return;
                        try {
                            el.focus({preventScroll: true});
                            const length = el.value.length;
                            el.setSelectionRange(length, length);
                        } catch (e) {
                            el.focus();
                        }
                    }, 0);
                }

                const value = $input.val();

                return {hasValue, isQueryReady, value};
            };

            let request;
            let debounceTimer = null;
            const AUTOCOMPLETE_DEBOUNCE_MS = 250;
            const escapeHtml = (str) => $('<div>').text(String(str || '')).html();
            const escapeRegExp = (str) => String(str || '').replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

            const highlightLabel = (label, query) => {
                const text = String(label || '');
                const q = String(query || '').trim();

                if (!q) {
                    return escapeHtml(text);
                }

                const regex = new RegExp(escapeRegExp(q), 'ig');
                let result = '';
                let lastIndex = 0;
                let match = regex.exec(text);

                while (match) {
                    const start = match.index;
                    const end = start + match[0].length;

                    result += escapeHtml(text.slice(lastIndex, start));
                    result += `<span class="js-search-popular-item-match">${escapeHtml(text.slice(start, end))}</span>`;
                    lastIndex = end;
                    match = regex.exec(text);
                }

                result += escapeHtml(text.slice(lastIndex));
                return result;
            };

            function updateAutoComplete({hasValue, isQueryReady, value}) {
                if (debounceTimer) {
                    clearTimeout(debounceTimer);
                    debounceTimer = null;
                }

                if (request) {
                    request.abort();
                }

                const clearAutocomplete = () => {
                    $col.removeClass('has-autocomplete');
                    if (autocompleteList.length) {
                        autocompleteList.empty();
                    }
                };

                if (!autocompleteWrap.length || !autocompleteList.length) {
                    return;
                }

                if (!isQueryReady) {
                    clearAutocomplete();
                } else {
                    debounceTimer = setTimeout(() => {
                        request = $.ajax({
                            url: ajax_object.ajax_url,
                            type: 'GET',
                            dataType: 'json',
                            headers: {
                                'X-WP-Nonce': ajax_object.nonce,
                            },
                            data: {
                                q: value,
                                action: 'product_taxonomy_autocomplete',
                            },
                            beforeSend: function () {
                            },
                            success: function (result) {
                                const items = result && result.success && Array.isArray(result.data) ? result.data : [];
                                if (!items.length) {
                                    clearAutocomplete();
                                    return;
                                }

                                const html = items
                                    .map((item) => {
                                        const url = item && item.url ? String(item.url) : '#';
                                        const label = item && item.label ? String(item.label) : '';
                                        const safeUrl = escapeHtml(url);
                                        const highlightedLabel = highlightLabel(label, value);

                                        return `
                                            <a href="${safeUrl}" class="js-search-popular-item">
                                                <span class="header__search-popular-text js-search-popular-item-text">${highlightedLabel}</span>
                                            </a>
                                        `;
                                    })
                                    .join('');

                                autocompleteList.html(html);
                                $col.addClass('has-autocomplete');
                            },
                            complete: function () {
                                request = null;
                            }
                        });
                    }, AUTOCOMPLETE_DEBOUNCE_MS);
                }
            }

            $col.off('focusin.headerSearch').on('focusin.headerSearch', function () {
                $col.addClass('is-focused');
                lockPageScroll();
                const {hasValue, isQueryReady} = updateValueState();
                isEmptySearch = !hasValue;
                if (hasValue) {
                    $col.addClass('hide-popular');
                } else {
                    $col.removeClass('hide-popular');
                }
            });

            $col.off('focusout.headerSearch').on('focusout.headerSearch', function (e) {
                if ($(e.relatedTarget).closest($col).length) return;
                $col.removeClass('is-focused');
                unlockPageScroll();
                const {hasValue, isQueryReady} = updateValueState();
                isEmptySearch = !hasValue;
                $col.removeClass('has-autocomplete');
            });

            $input.off('input.headerSearch').on('input.headerSearch', function (e) {
                const {hasValue, isQueryReady, value} = updateValueState();
                isEmptySearch = !hasValue;

                if (hasValue) {
                    $col.addClass('hide-popular');
                } else {
                    $col.removeClass('hide-popular');
                }

                updateAutoComplete({hasValue, isQueryReady, value});
            });

            $form.off('submit.headerSearch').on('submit.headerSearch', function (e) {
                if (isEmptySearch) {
                    e.preventDefault();
                } else {
                    $col.addClass('is-submitting has-value');
                }
            });

            popularList.off('click.headerSearch', '.js-search-popular-item').on('click.headerSearch', '.js-search-popular-item', function (e) {
                const item = $(e.currentTarget);
                const hash = item.attr('href');
                const text = item.find('.js-search-popular-item-text').text();
                if (hash && hash.indexOf('#') === -1) {
                    $input.val(text);
                } else {
                    e.preventDefault();
                    $input.val(text).trigger('input');
                }
            });
        });
    };

    initHeaderSearch();

    const initSingleProductAnchorTabs = () => {
        const $tabs = $('.vk-product-tabs');
        if (!$tabs.length) return;

        const $links = $tabs.find('.vk-product-tabs__link[href^="#"]');
        if (!$links.length) return;

        const sections = [];
        $links.each(function () {
            const href = $(this).attr('href');
            if (!href || href.length < 2) return;
            const $section = $(href);
            if ($section.length) {
                sections.push($section.get(0));
            }
        });

        const setActive = (hash) => {
            if (!hash) return;
            $links.removeClass('is-active');
            $links.filter(`[href="${hash}"]`).addClass('is-active');
        };

        if (window.location.hash) {
            setActive(window.location.hash);
        }

        $links.on('click', function () {
            const href = $(this).attr('href');
            setActive(href);
        });

        if ('IntersectionObserver' in window && sections.length) {
            const observer = new IntersectionObserver(
                (entries) => {
                    const visible = entries
                        .filter((e) => e.isIntersecting)
                        .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];

                    if (visible && visible.target && visible.target.id) {
                        setActive(`#${visible.target.id}`);
                    }
                },
                {
                    root: null,
                    threshold: [0.2, 0.35, 0.5, 0.65],
                }
            );

            sections.forEach((el) => observer.observe(el));
        }
    };

    initSingleProductAnchorTabs();

    // Mini cart
    $('.js-mini-cart-toggle').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $('.js-mini-cart').addClass('active');
        $('body').css('overflow', 'hidden');
    });

    $('.js-mini-cart-close').on('click', function (e) {
        e.preventDefault();
        $('.js-mini-cart').removeClass('active');
        $('body').css('overflow', '');
    });

    $('.header__mini-cart-overlay').on('click', function () {
        $('.js-mini-cart').removeClass('active');
        $('body').css('overflow', '');
    });

    $(document.body).on('added_to_cart', function (e, fragments, cart_hash) {
        if (fragments && typeof fragments === 'object') {
            if (fragments['#js-mini-cart-fragments']) {
                $('#js-mini-cart-fragments').replaceWith(fragments['#js-mini-cart-fragments']);
            }
            if (fragments['#js-cart-count-fragment']) {
                $('#js-cart-count-fragment').replaceWith(fragments['#js-cart-count-fragment']);
            }
        } else {
            location.reload();
        }
    });

    $(document).on('click', '.header__mini-cart-remove-link', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $btn = $(this);
        const cartItemKey = $btn.data('cart_item_key');
        const ajaxUrl = typeof window.ajax_object !== 'undefined' ? window.ajax_object.ajax_url : (typeof ajax_object !== 'undefined' ? ajax_object.ajax_url : null);
        const nonce = typeof window.ajax_object !== 'undefined' ? window.ajax_object.nonce : (typeof ajax_object !== 'undefined' ? ajax_object.nonce : '');
        if (!cartItemKey || !ajaxUrl) return;
        $.post(ajaxUrl, {
            action: 'vanna_remove_cart_item',
            nonce: nonce,
            cart_item_key: cartItemKey
        }).done(function (res) {
            if (res.success && res.data && res.data.html !== undefined) {
                $('#js-mini-cart-fragments').html(res.data.html);
            }
            if (res.success && res.data && typeof res.data.count !== 'undefined') {
                const $wrap = $('#js-cart-count-fragment');
                if (res.data.count > 0) {
                    $wrap.html('<span class="header__cart-count">' + res.data.count + '</span>');
                } else {
                    $wrap.empty();
                }
            }
        });
    });

    $('.header__category-link').on('click', function (e) {
        const inMobileDrawer = $(this).closest('.js-mobile-menu').length > 0;
        if (inMobileDrawer || $(window).width() <= 767) {
            e.preventDefault();
            const $item = $(this).closest('.header__category-item');
            const $dropdown = $item.find('.header__category-dropdown');

            if ($dropdown.length) {
                const wasActive = $item.hasClass('active');
                const $group = $item.closest('ul.header__categories-menu, .header__mobile-menu-section');
                $group.find('.header__category-item').removeClass('active');
                if (!wasActive) {
                    $item.addClass('active');
                }
            } else if (!inMobileDrawer) {
                window.location.href = $(this).attr('href');
            }
        }
    });

    $('.js-mobile-menu-toggle').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $('.js-mobile-menu').addClass('active');
        $('body').css('overflow', 'hidden');
    });

    $('.js-mobile-menu-close').on('click', function (e) {
        e.preventDefault();
        $('.js-mobile-menu').removeClass('active');
        $('body').css('overflow', '');
    });

    $('.header__mobile-menu-overlay').on('click', function () {
        $('.js-mobile-menu').removeClass('active');
        $('body').css('overflow', '');
    });

    $(document).on('click', '.js-video-play-overlay', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $embed = $(this).closest('.js-video-embed');
        const video = $embed.find('.js-video-player')[0];
        if (video) {
            video.play();
            video.setAttribute('controls', 'controls');
            $embed.addClass('is-playing');
        }
    });

    const animateCounter = ($el) => {
        if ($el.data('animated')) return;
        const target = parseFloat($el.data('target'));
        if (Number.isNaN(target)) return;

        const decimals = parseInt($el.data('decimals'), 10) || 0;
        const duration = parseInt($el.data('duration'), 10) || 1200;
        const startTime = performance.now();
        $el.data('animated', true);

        const step = (now) => {
            const progress = Math.min((now - startTime) / duration, 1);
            const value = target * progress;
            $el.text(value.toFixed(decimals));
            if (progress < 1) {
                requestAnimationFrame(step);
            }
        };

        requestAnimationFrame(step);
    };

    const initCounters = () => {
        const $counters = $('.js-counter');
        if (!$counters.length) return;

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            animateCounter($(entry.target));
                            observer.unobserve(entry.target);
                        }
                    });
                },
                {threshold: 0.4}
            );

            $counters.each(function () {
                observer.observe(this);
            });
            return;
        }

        const onScroll = () => {
            $counters.each(function () {
                const rect = this.getBoundingClientRect();
                if (rect.top < window.innerHeight * 0.7 && rect.bottom > 0) {
                    animateCounter($(this));
                }
            });
        };

        $(window).on('scroll', onScroll);
        onScroll();
    };

    const initMediaSliders = () => {
        $('.js-page-slider').each(function () {
            const $viewport = $(this);

            if ($viewport.data('initialized')) return;
            $viewport.data('initialized', true);

            const $track = $viewport.find('.js-page-slider-track');
            const $next = $viewport
                .closest('.page-slider')
                .find('.js-page-slider-next');

            if (!$track.length) return;

            let isAnimating = false;

            const getGap = () => {
                const gap = parseFloat($track.css('gap'));
                return Number.isFinite(gap) ? gap : 0;
            };

            const getSlideWidth = () => {
                const el = $track.find('.js-page-slide').eq(0)[0];
                if (!el) return 0;
                return el.getBoundingClientRect().width;
            };

            const getStep = () => {
                const w = getSlideWidth();
                if (!w) return 0;
                return w + getGap();
            };

            const ensureSlides = () => {
                const step = getStep();
                if (!step) return;

                const viewportWidth = $viewport.innerWidth();
                const minSlides = Math.ceil(viewportWidth / step) + 2;

                const $currentSlides = $track.find('.js-page-slide');
                if ($currentSlides.length >= minSlides) return;

                $currentSlides.each(function () {
                    const $s = $(this);
                    if (!$s.data('isBase')) $s.data('isBase', true);
                });

                const $baseSlides = $track.find('.js-page-slide').filter(function () {
                    return $(this).data('isBase') === true;
                });

                let count = $currentSlides.length;
                while (count < minSlides) {
                    const $clones = $baseSlides.clone(false);
                    $track.append($clones);
                    count += $clones.length;
                }
            };

            ensureSlides();
            $track.css('transform', 'translateX(0)');

            $(window).on('load', function () {
                ensureSlides();
            });

            const moveNext = () => {
                if (isAnimating) return;
                isAnimating = true;

                ensureSlides();
                const step = getStep();

                if (!step) {
                    isAnimating = false;
                    return;
                }

                $track.css('transition', 'transform 0.35s ease');
                $track.css('transform', `translateX(-${step}px)`);

                $track.one('transitionend', function (event) {
                    if (
                        event.originalEvent &&
                        event.originalEvent.propertyName !== 'transform'
                    )
                        return;

                    $track.css('transition', 'none');

                    $track.append($track.find('.js-page-slide').first());

                    $track.css('transform', 'translateX(0)');

                    $track[0].offsetHeight;

                    requestAnimationFrame(() => {
                        $track.css('transition', 'transform 0.35s ease');
                        isAnimating = false;
                    });
                });
            };

            $next.off('click.pageSlider').on('click.pageSlider', moveNext);

            $(window).on('resize.pageSlider', function () {
                ensureSlides();
            });
        });
    };

    initCounters();
    initMediaSliders();

    const initVariationColorSwatches = () => {
        const $form = $('.variations_form.cart');
        if (!$form.length) return;

        const $colorThumbs = $('.vk-variable-swatches .vk-summary-color-thumb');
        const $colorName = $('.vk-variable-swatches .vk-summary-attr__color-name');
        const $colorSelect = $form.find('.variations select[name="attribute_pa_color"]');

        if (!$colorThumbs.length || !$colorSelect.length) return;

        const options = $colorSelect.find('option');
        const firstOption = options.first();
        const firstOptionValue = firstOption.val();

        const updateFromSelect = () => {
            const val = $colorSelect.val();

            $colorThumbs.removeClass('is-selected').attr('aria-selected', 'false');

            if (!val) return;

            const $thumb = $colorThumbs.filter(`[data-value="${val}"]`);
            if ($thumb.length) {
                $thumb.addClass('is-selected').attr('aria-selected', 'true');
                $colorName.text($thumb.data('name') || '');
            }
        };

        $colorThumbs.on('click', function () {
            const $btn = $(this);
            const val = $btn.data('value');

            if (!val) return;

            $colorSelect.val(val).trigger('change');
        });

        $colorSelect.on('change', updateFromSelect);
        $form.on('woocommerce_update_variation_values reset_data found_variation', updateFromSelect);

        if (firstOptionValue) {
            $colorSelect.val(firstOptionValue).trigger('change');
        }

        updateFromSelect();
    };

    const initVariationDimsDisplay = () => {
        const $form = $('.variations_form.cart');
        if (!$form.length) return;

        const $dimsValue = $('.vk-summary-dims-value');
        if (!$dimsValue.length) return;

        const getFirstVariationDims = () => {
            const variations = $form.data('product_variations');
            if (variations && variations.length && variations[0] && variations[0].vk_dimensions) {
                return variations[0].vk_dimensions;
            }
            return '';
        };

        const updateDims = (variation) => {
            const dims = variation && variation.vk_dimensions ? variation.vk_dimensions : getFirstVariationDims();
            $dimsValue.text(dims || '—');
        };

        $form.on('found_variation', function (e, variation) {
            updateDims(variation);
        });

        $form.on('reset_data', function () {
            updateDims(null);
        });

        updateDims(null);
    };

    const productIdUpdateHandler = () => {
        const $form = $('.variations_form.cart');
        if (!$form.length) return;

        const idContainer = $('.js-product-sku');

        if (!idContainer.length) return;

        const updateProductId = (variation) => {
            if (!variation) return;
            const variationId = variation?.variation_id;
            if (!variationId) return;
            idContainer.text(variationId);
        }

        $form.on('found_variation', function (e, variation) {
            updateProductId(variation);
        });

        $form.on('reset_data', function () {
            const variations = $form.data('product_variations');
            if (!variations) return;
            const variation = variations[0];
            if (!variation) return;
            updateProductId(variation);
        });
    }

    productIdUpdateHandler();

    const initVariationPriceBlock = () => {
        const $form = $('.variations_form.cart');
        if (!$form.length) return;

        const $wrap = $('.vk-single-variation');
        if (!$wrap.length) return;

        const updatePriceBlock = (variation) => {
            const $savings = $wrap.find('.vk-summary-price-savings');
            const $old = $wrap.find('.vk-summary-price-old');
            const $current = $wrap.find('.vk-summary-price-current');
            const $availability = $wrap.find('.js-stock-label');
            const $notInStockLabel = $wrap.find('.js-not-in-stock');
            const buttons = $('.vk-summary-buttons');

            if (!variation) return;

            const hasSale = variation.vk_savings > 0;

            if ($savings.length) {
                if (hasSale && variation.vk_savings_html) {
                    $savings.html(variation.vk_savings_html + ' економія').show();
                } else {
                    $savings.hide();
                }
            }

            if ($old.length) {
                if (hasSale && variation.vk_regular_price_html) {
                    $old.html(variation.vk_regular_price_html).show();
                } else {
                    $old.hide();
                }
            }

            $wrap.find('.vk-summary-price-block').toggleClass('vk-summary-price-block--sale', hasSale);

            if ($current.length) {
                $current.html(variation.vk_sale_price_html || variation.vk_regular_price_html || variation.price_html || '');
            }

            if ($availability.length) {
                $availability.toggle(variation.vk_is_in_stock !== false);
                $notInStockLabel.toggle(variation.vk_is_in_stock === false);
                buttons.toggle(variation.vk_is_in_stock !== false);
            }

            $wrap.css('display', 'flex');
        };

        $form.on('found_variation', function (e, variation) {
            updatePriceBlock(variation);
        });

        $form.on('reset_data', function () {
            const variations = $form.data('product_variations');
            if (variations && variations[0]) {
                updatePriceBlock(variations[0]);
            }
        });

        const variations = $form.data('product_variations');
        if (variations && variations[0]) {
            updatePriceBlock(variations[0]);
        }
    };

    initVariationColorSwatches();
    initVariationDimsDisplay();
    initVariationPriceBlock();

    const initStickyBar = () => {
        const $bar = $('#vk-sticky-bar');
        const about = document.getElementById('vk-product-about');
        if (!$bar.length || !about) return;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                const isAbove = !entry.isIntersecting && entry.boundingClientRect.top < 0;
                $bar.toggleClass('is-visible', isAbove).attr('aria-hidden', isAbove ? 'false' : 'true');
            });
        }, {threshold: 0});
        observer.observe(about);

        const sectionIds = [
            'vk-product-about',
            'vk-product-series',
            'vk-product-specs',
            'vk-product-reviews',
            'vk-product-related',
        ];
        const $tabs = $bar.find('.vk-sticky-bar__tab');
        const sectionObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    $tabs.removeClass('is-active');
                    $tabs.filter(`[href="#${entry.target.id}"]`).addClass('is-active');
                }
            });
        }, {rootMargin: '-20% 0px -75% 0px', threshold: 0});

        sectionIds.forEach((id) => {
            const el = document.getElementById(id);
            if (el) sectionObserver.observe(el);
        });

        const $form = $('.variations_form.cart');
        if ($form.length) {
            const $priceOld = $bar.find('.vk-sticky-bar__price-old');
            const $priceCurrent = $bar.find('.vk-sticky-bar__price-current');
            const $priceBlock = $bar.find('.vk-sticky-bar__price-block');

            $form.on('found_variation', function (e, variation) {
                const hasSale = variation && variation.vk_savings > 0;
                $priceBlock.toggleClass('has-sale', hasSale);
                if (hasSale && variation.vk_regular_price_html) {
                    $priceOld.html(variation.vk_regular_price_html).removeAttr('hidden');
                } else {
                    $priceOld.attr('hidden', true);
                }
                if (variation.vk_sale_price_html || variation.vk_regular_price_html) {
                    $priceCurrent.html(variation.vk_sale_price_html || variation.vk_regular_price_html);
                }
            });

            const $barThumbImg = $bar.find('.vk-sticky-bar__thumb img');
            $form.on('found_variation', function (e, variation) {
                if (variation && variation.image && variation.image.src) {
                    $barThumbImg.attr('src', variation.image.thumb_src || variation.image.src);
                }
            });
        }

        $bar.on('click', '.js-sticky-buy', function (e) {
            e.preventDefault();
            const $form = $('.vk-summary-add-to-cart').first().closest('form.cart');
            if ($form.length) {
                $form.submit();
            }
        });
    };

    initStickyBar();

    $(document).on('click', '.js-show-more-desc', function () {
        const $btn = $(this);
        const $block = $btn.closest('.vk-summary-desc__text');
        const $truncated = $block.find('.vk-summary-desc__truncated');
        const $full = $block.find('.vk-summary-desc__full');
        $truncated.hide();
        $full.removeAttr('hidden').attr('aria-hidden', 'false');
        $btn.hide();
    });

    const $modal = $('#vk-review-modal');
    const $stars = $modal.find('.js-review-stars .vk-review-form__star');
    const $ratingInput = $modal.find('.js-review-rating');
    const $authorInput = $modal.find('.js-review-author');
    const $commentInput = $modal.find('.js-review-comment');
    const $submitBtn = $modal.find('.js-review-submit');
    const $notice = $modal.find('.js-review-notice');

    const updateSubmitState = () => {
        const rating = parseInt($ratingInput.val(), 10);
        const author = String($authorInput.val() || '').trim();
        const comment = String($commentInput.val() || '').trim();
        $submitBtn.prop('disabled', !(rating > 0 && author.length > 0 && comment.length > 0));
    };

    const resetForm = () => {
        $ratingInput.val(0);
        $authorInput.val('');
        $commentInput.val('');
        $stars.find('i').removeClass('fa-solid fa-star').addClass('fa-regular fa-star');
        $submitBtn.prop('disabled', true);
        $notice.prop('hidden', true).text('').removeClass('vk-review-form__notice--error');
    };

    $stars.on('mouseenter', function () {
        const hovered = parseInt($(this).data('rating'), 10);
        $stars.each(function (i) {
            $(this).find('i').removeClass('fa-solid fa-regular')
                .addClass(i < hovered ? 'fa-solid' : 'fa-regular');
        });
    });

    $modal.find('.js-review-stars').on('mouseleave', function () {
        const current = parseInt($ratingInput.val(), 10);
        $stars.each(function (i) {
            $(this).find('i').removeClass('fa-solid fa-regular')
                .addClass(i < current ? 'fa-solid' : 'fa-regular');
        });
    });

    $stars.on('click', function () {
        const rating = parseInt($(this).data('rating'), 10);
        $ratingInput.val(rating);
        $stars.each(function (i) {
            $(this).find('i').removeClass('fa-solid fa-regular')
                .addClass(i < rating ? 'fa-solid' : 'fa-regular');
        });
        updateSubmitState();
    });

    $authorInput.add($commentInput).on('input', updateSubmitState);

    $modal.find('.js-review-form').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const rating = $ratingInput.val();
        const author = $authorInput.val().trim();
        const comment = $commentInput.val().trim();

        if (!rating || !author || !comment) return;

        const i18nReview = ajax_object && ajax_object.i18n && ajax_object.i18n.review
            ? ajax_object.i18n.review
            : {};

        const sendingText = i18nReview.sending;
        const errorText = i18nReview.error;
        const submitLabel = i18nReview.submit_label;

        $submitBtn.prop('disabled', true).text(sendingText);
        $notice.prop('hidden', true).text('').removeClass('vk-review-form__notice--error');

        $.post(ajax_object.ajax_url, {
            action: 'vk_submit_review',
            nonce: $form.find('[name="vk_review_nonce"]').val(),
            product_id: $form.find('[name="product_id"]').val(),
            rating,
            author,
            comment,
        })
            .done(function (res) {
                if (res.success) {
                    $notice.prop('hidden', false).text(res.data.message);
                    setTimeout(() => {
                        $modal.removeClass('is-open').attr('aria-hidden', 'true');
                        resetForm();
                    }, 2000);
                } else {
                    $notice.prop('hidden', false)
                        .addClass('vk-review-form__notice--error')
                        .text(res.data.message || errorText);
                    $submitBtn.prop('disabled', false).text(submitLabel);
                }
            })
            .fail(function () {
                $notice.prop('hidden', false)
                    .addClass('vk-review-form__notice--error')
                    .text(errorText);
                $submitBtn.prop('disabled', false).text(submitLabel);
            });
    });

    $(document).on('click', '.js-open-review-modal', function () {
        $modal.addClass('is-open').attr('aria-hidden', 'false');
    });

    $(document).on('click', '.js-close-review-modal', function () {
        $modal.removeClass('is-open').attr('aria-hidden', 'true');
    });

    $modal.on('keydown', function (e) {
        if (e.key === 'Escape') {
            $modal.removeClass('is-open').attr('aria-hidden', 'true');
        }
    });

    $(document).on('click', '.js-open-presentation-modal', function (e) {
        e.preventDefault();
        const $btn = $(this);
        const url = $btn.attr('data-presentation-url') || $btn.attr('data-video-url');
        const kind = $btn.attr('data-presentation-kind') || 'embed';
        const $presModal = $('#vk-presentation-modal');
        const presVideo = $presModal.find('.js-presentation-video')[0];
        const presEmbed = $presModal.find('.js-presentation-embed')[0];
        const presFallback = $presModal.find('.js-presentation-fallback')[0];
        const presFbLink = $presModal.find('.js-presentation-fallback-link')[0];
        const $extWrap = $presModal.find('.js-presentation-external-wrap');
        const $extLink = $presModal.find('.js-presentation-external-link');
        if (!url || !$presModal.length) {
            return;
        }

        function absolutePresentationUrl(u) {
            if (!u) return '';
            if (/^https?:\/\//i.test(u)) return u;
            if (u.indexOf('//') === 0) return window.location.protocol + u;
            if (u.charAt(0) === '/') return window.location.origin + u;
            return `${window.location.origin}/${String(u).replace(/^\.\//, '')}`;
        }

        function presentationFileExt(u) {
            try {
                const pathname = new URL(u, window.location.href).pathname;
                const dot = pathname.lastIndexOf('.');
                return dot >= 0 ? pathname.slice(dot + 1).toLowerCase() : '';
            } catch (err) {
                return '';
            }
        }

        function hostBlocksOnlineOfficeViewers(abs) {
            try {
                const h = new URL(abs).hostname;
                return h === 'localhost' || h === '127.0.0.1' || h.endsWith('.local');
            } catch (err) {
                return true;
            }
        }

        /** @returns {{ mode: 'iframe', src: string } | { mode: 'fallback' }} */
        function embedPresentationTarget(u) {
            const abs = absolutePresentationUrl(u);
            const lower = String(u).toLowerCase();
            const yt = lower.match(
                /(?:youtube\.com\/(?:watch\?(?:[^#&]*&)?v=|embed\/)|youtu\.be\/)([a-z0-9_-]{6,})/i
            );
            if (yt && yt[1]) {
                return { mode: 'iframe', src: `https://www.youtube.com/embed/${yt[1]}?rel=0` };
            }
            const ext = presentationFileExt(u);
            if (ext === 'pdf') {
                return { mode: 'iframe', src: abs };
            }
            const officeExts = [
                'ppt',
                'pptx',
                'pps',
                'ppsx',
                'doc',
                'docx',
                'xls',
                'xlsx',
                'odp',
                'ods',
                'odt',
            ];
            if (officeExts.includes(ext) && hostBlocksOnlineOfficeViewers(abs)) {
                return { mode: 'fallback' };
            }
            if (officeExts.includes(ext)) {
                return {
                    mode: 'iframe',
                    src: `https://view.officeapps.live.com/op/embed.aspx?src=${encodeURIComponent(abs)}`,
                };
            }
            if (!hostBlocksOnlineOfficeViewers(abs)) {
                return { mode: 'iframe', src: abs };
            }
            return { mode: 'fallback' };
        }

        const absUrl = absolutePresentationUrl(url);

        if (kind === 'video' && presVideo) {
            if (presEmbed) {
                presEmbed.hidden = true;
                presEmbed.src = 'about:blank';
            }
            if (presFallback) presFallback.hidden = true;
            $extWrap.prop('hidden', true);
            presVideo.hidden = false;
            presVideo.src = url;
        } else if (presEmbed) {
            if (presVideo) {
                presVideo.hidden = true;
                presVideo.pause();
                presVideo.removeAttribute('src');
                presVideo.load();
            }
            const target = embedPresentationTarget(url);
            if (target.mode === 'fallback' && presFallback) {
                presEmbed.hidden = true;
                presEmbed.src = 'about:blank';
                presFallback.hidden = false;
                if (presFbLink) {
                    const href = absUrl || url;
                    if (href) presFbLink.setAttribute('href', href);
                }
                $extWrap.prop('hidden', true);
            } else {
                if (presFallback) presFallback.hidden = true;
                presEmbed.hidden = false;
                presEmbed.src = target.src;
                const isYt = target.src.indexOf('youtube.com/embed') !== -1;
                if (isYt) {
                    $extWrap.prop('hidden', true);
                } else {
                    $extWrap.prop('hidden', false);
                    $extLink.attr('href', absUrl || url);
                }
            }
        } else if (presVideo) {
            if (presFallback) presFallback.hidden = true;
            $extWrap.prop('hidden', true);
            presVideo.hidden = false;
            presVideo.src = url;
        }

        $presModal.addClass('is-open').attr('aria-hidden', 'false');
    });

    $(document).on('click', '.js-close-presentation-modal', function () {
        const $presModal = $('#vk-presentation-modal');
        const presVideo = $presModal.find('.js-presentation-video')[0];
        const presEmbed = $presModal.find('.js-presentation-embed')[0];
        const presFallback = $presModal.find('.js-presentation-fallback')[0];
        if (presVideo) {
            presVideo.pause();
            presVideo.removeAttribute('src');
            presVideo.load();
            presVideo.hidden = true;
        }
        if (presEmbed) {
            presEmbed.src = 'about:blank';
            presEmbed.hidden = true;
        }
        if (presFallback) presFallback.hidden = true;
        $presModal.find('.js-presentation-external-wrap').prop('hidden', true);
        $presModal.removeClass('is-open').attr('aria-hidden', 'true');
    });

    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $('#vk-presentation-modal').hasClass('is-open')) {
            $('.js-close-presentation-modal').first().trigger('click');
        }
    });

    initCounters();
    initMediaSliders();

    (function () {
        function bindHeightVar(selector, cssVar) {
            const $el = $(selector);
            if (!$el.length) return;

            let lastHeight = 0;

            function update() {
                const height = Math.ceil($el.outerHeight());

                if (height !== lastHeight) {
                    lastHeight = height;
                    $el[0].style.setProperty(cssVar, `${height}px`);
                    document.body.style.setProperty(cssVar, `${height}px`);
                }
            }

            update();

            $(window).on('resize orientationchange', function () {
                window.requestAnimationFrame(update);
            });

            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(update);
            }

            if ('ResizeObserver' in window) {
                const observer = new ResizeObserver(update);
                observer.observe($el[0]);
            }
        }

        bindHeightVar('header', '--header-height');
        bindHeightVar('.header__categories-bar', '--categories-bar-height');
    })();

    (function () {
        const grid = document.getElementById('products-grid');
        const counter = document.querySelector('.woocommerce-result-count');
        if (!grid || !counter) return;

        const observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                if (mutation.type === 'childList') {
                    const data = grid.querySelector('.js-result-count-data');
                    if (data) counter.textContent = data.dataset.text;
                }
            });
        });

        observer.observe(grid, {childList: true});
    })();

    (function () {
        document.querySelectorAll('.wpc-filter-collapsible.wpc-closed').forEach(function (el) {
            el.classList.replace('wpc-closed', 'wpc-opened');
        });
    })();

    (function () {
        document.querySelectorAll('.wpc-widget-close-container').forEach(function (header) {
            const wrap = header.closest('.wpc-filters-widget-content');
            if (!wrap) return;
            const applyItem = wrap.querySelector('.wpc-filters-widget-controls-one');
            if (applyItem) header.appendChild(applyItem);
        });
    })();

    (function () {
        const $grid = $('#products-grid');
        const $btn = $('#vk-load-more');
        if (!$btn.length || !$grid.length) return;

        let loadedPage = parseInt($btn.attr('data-current-page'), 10) || 1;
        const initialServerPage = loadedPage;
        const maxPages = parseInt($btn.attr('data-max-pages'), 10) || 1;

        let initialQuery = {};
        try {
            initialQuery = JSON.parse($btn.attr('data-query') || '{}');
        } catch (err) {
            console.error('Invalid load more query JSON', err);
        }

        function vkPaginationPageFromHref(href) {
            if (!href) return null;
            try {
                const u = new URL(href, window.location.origin);
                const pathMatch = u.pathname.match(/\/page\/(\d+)\/?$/i);
                if (pathMatch) {
                    return parseInt(pathMatch[1], 10);
                }
                const paged = u.searchParams.get('paged');
                if (paged) {
                    return parseInt(paged, 10);
                }
            } catch (e) {
                return null;
            }
            return null;
        }

        function vkNeutralizeMergedPaginationPages(initialP, mergedThrough) {
            const $pag = $grid.find('.woocommerce-pagination');
            if (!$pag.length) return;

            $pag.find('a.page-numbers').each(function () {
                const $a = $(this);
                const n = vkPaginationPageFromHref($a.attr('href'));
                if (n === null || n <= initialP || n > mergedThrough) {
                    return;
                }
                const cls = ($a.attr('class') || '') + ' vk-pagination-inline-merged';
                const $span = $('<span>', { class: cls.trim(), text: $a.text() });
                $a.replaceWith($span);
            });

            $pag.find('.page-numbers.current').removeClass('current');
            const $mark = $pag
                .find('.page-numbers')
                .filter(function () {
                    return $(this).text().trim() === String(mergedThrough);
                })
                .first();
            if ($mark.length) {
                $mark.addClass('current');
            }
        }

        $btn.off('click.vkLoadMore').on('click.vkLoadMore', function (e) {
            e.preventDefault();
            if (loadedPage >= maxPages) return;

            const requestPage = loadedPage + 1;
            const urlParams = new URLSearchParams(window.location.search);

            $.ajax({
                url: ajax_object.ajax_url,
                type: 'POST',
                data: {
                    action: 'load_more_products',
                    query: JSON.stringify(
                        Object.assign({}, initialQuery, {
                            paged: requestPage,
                            page: requestPage,
                        })
                    ),
                    page: requestPage,
                    order: urlParams.get('ordr'),
                    nonce: ajax_object.nonce,
                },
                beforeSend: function (jqXHR, settings) {
                    $btn.addClass('loading');
                },
                success: function (response) {
                    const data = response && response.data;
                    if (data && data.html) {
                        $grid.find('.products-grid').append(data.html);
                        if (typeof window.vkGtmPushViewItemListFromHtml === 'function') {
                            window.vkGtmPushViewItemListFromHtml(data.html);
                        }
                        loadedPage = requestPage;
                        $btn.attr('data-current-page', String(loadedPage));
                        vkNeutralizeMergedPaginationPages(initialServerPage, loadedPage);
                    }
                    if (loadedPage >= maxPages || !data || !data.html) {
                        $btn.hide();
                    }
                },
                complete: function () {
                    $btn.removeClass('loading');
                }
            });
        });
    })();

    (function () {
        $(document).on('click', 'a.js-filter-link', function (e) {
            const href = $(this).attr('href');
            if (!href) return;
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();

            window.location.href = href;
        });
    })();

    (function () {
        $(document).on('click', '.js-share-product', async function (e) {
            const button = $(e.currentTarget);

            const shareData = {
                title: document.title,
                url: window.location.href
            };

            if (navigator.share) {
                try {
                    await navigator.share(shareData);
                } catch (err) {
                    console.log('Share cancelled');
                }
            } else if (navigator.clipboard) {
                try {
                    await navigator.clipboard.writeText(shareData.url);
                    const message = ajax_object.i18n.generic.copied_to_clipboard ? ajax_object.i18n.generic.copied_to_clipboard : 'Посилання скопійовано';
                    alert(message + '!');
                } catch (err) {
                    console.error('Copy failed');
                }
            } else {
                prompt('Copy this link:', shareData.url);
            }
        });
    })();


    // Handle Product credit button
    (() => {
        const creditButton = $('.js-buy-credit-btn');
        if (!creditButton.length) return;

        creditButton.on('click', function (e) {
            e.preventDefault();

            const button = $(this);

            const isVariable = button.data('is-variable');
            const addToCartButton = button.closest('.summary').find('.vk-summary-add-to-cart');

            const productData = {
                productId: isVariable
                    ? $('input[name="product_id"]').val()
                    : addToCartButton.data('product_id'),

                variationId: isVariable
                    ? $('input[name="variation_id"]').val()
                    : null,

                quantity: isVariable
                    ? $('input[name="quantity"]').val()
                    : addToCartButton.data('quantity'),

                isVariable: isVariable,
            };

            $.ajax({
                url: ajax_object.ajax_url,
                type: 'POST',
                data: {
                    action: 'vk_buy_credit',
                    nonce: ajax_object.nonce,
                    ...productData,
                },
                beforeSend() {
                    button.attr('disabled', 'disabled');
                },
                success(response) {
                    if (!response.success) {
                        alert(response.data?.message || 'Something went wrong');
                        return;
                    }

                    if (response.data?.redirect) {
                        localStorage.setItem('vk_buy_credit', '1');
                        window.location.href = response.data.redirect;
                    }
                },
                error() {
                    alert('Something went wrong');
                },
                complete() {
                    button.removeAttr('disabled');
                }
            });
        });
    })();

    // Handle payment method change if credit
    (() => {
        if (ajax_object && ajax_object.is_checkout === '1') {
            const isCredit = localStorage.getItem('vk_buy_credit');
            if (isCredit === '1') {
                const radio = $('#payment_method_morkva-liqpay');
                if (radio.length) {
                    radio.prop('checked', true);
                    radio.trigger('change');
                    localStorage.removeItem('vk_buy_credit');
                }
            }
        }
    })()
});

