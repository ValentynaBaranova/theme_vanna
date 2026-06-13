<?php
/**
 * Header
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5, user-scalable=yes">
    <meta name="format-detection" content="telephone=no,email=no,url=no">
    <link rel="stylesheet" href="https://use.typekit.net/hgp1asg.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Carlito:ital,wght@0,400;0,700;1,400;1,700&display=swap"
          rel="stylesheet">
    <script>
        (function (d) {
            var config = {
                    kitId: 'hgp1asg',
                    async: true
                },
                h = d.documentElement,
                tk = d.createElement("script"),
                s = d.getElementsByTagName("script")[0];
            tk.src = "https://use.typekit.net/" + config.kitId + ".js";
            tk.async = true;
            s.parentNode.insertBefore(tk, s);
        })(document);
    </script>
    <?php wp_head(); ?>
</head>

<body <?php body_class('admiral'); ?>>
<?php wp_body_open();

$footer_logo_text = get_field('footer_logo_text', 'options');
$phone = get_field('phone', 'options');
$contact_phones = get_field('contact_phones', 'options') ?: [];
$popular_searches = get_field('popular_searches', 'options') ?: [];
$popular_title = get_field('popular_title', 'options') ?: '';
$logo_id = get_theme_mod('custom_logo');
$phones_data = [];
if (!empty($phone)) {
    $phones_data[] = [
            'display' => $phone,
            'href' => preg_replace('/\s+/', '', $phone),
    ];
}
if (!empty($contact_phones) && is_array($contact_phones)) {
    foreach ($contact_phones as $item) {
        $contact_phone = $item['phone'] ?? '';
        if (!empty($contact_phone)) {
            $phones_data[] = [
                    'display' => $contact_phone,
                    'href' => preg_replace('/\s+/', '', $contact_phone),
            ];
        }
    }
}
?>

<header class="header">
    <div class="header__top-bar">
        <div class="container">
            <div class="header__top-bar-row">
                <div class="header__top-bar-left">
                    <?php if (has_nav_menu('header-menu')) : ?>
                        <nav class="header__top-nav">
                            <?php
                            wp_nav_menu(array(
                                    'theme_location' => 'header-menu',
                                    'menu_class' => 'header__top-menu',
                                    'items_wrap' => '<ul id="%1$s" class="%2$s">%3$s</ul>',
                                    'depth' => 1,
                                    'fallback_cb' => false,
                            )); ?>
                        </nav>
                    <?php endif; ?>
                </div>
                <div class="header__top-bar-right">
                    <?php if (!empty($phones_data) && !empty($phones_data[0])) :
                        $has_additional_phones = count($phones_data) > 1;
                        ?>
                        <div class="header__phone-dropdown">
                            <div class="header__phone-wrapper">
                                <a href="tel:<?php echo esc_attr(sanitize_number($phones_data[0]['href'])); ?>"
                                   class="header__phone-main">
                                    <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/phone.png'); ?>" alt="" class="header__phone-icon">
                                    <span><?php echo esc_html($phones_data[0]['display']); ?></span>
                                </a>
                                <?php if ($has_additional_phones) : ?>
                                    <button class="header__phone-toggle" type="button"
                                            aria-label="<?php echo esc_attr(__('Показати інші телефони', 'ad-wp')); ?>">
                                        <i class="fas fa-chevron-down"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <?php if ($has_additional_phones) : ?>
                                <div class="header__phone-dropdown-menu">
                                    <?php foreach (array_slice($phones_data, 1) as $p) : ?>
                                        <a href="tel:<?php echo esc_attr(sanitize_number($p['href'])); ?>" class="header__phone-item">
                                            <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/phone.png'); ?>" alt="" class="header__phone-icon">
                                            <?php echo esc_html($p['display']); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="header__main">
        <div class="container">
            <div class="header__main-row">
                <button type="button" class="header__mobile-menu-toggle js-mobile-menu-toggle" aria-label="Menu">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="header__logo-col">
                    <a href="<?php echo home_url(); ?>" class="header__logo-link">
                        <?php if ($logo_id) :
                            $logo_data = array(
                                    'id' => $logo_id,
                                    'url' => wp_get_attachment_image_url($logo_id, 'full')
                            );
                            display_svg($logo_data, 'header__logo-img skip-lazy', 'medium');
                        endif; ?>
                        <?php if (!empty($footer_logo_text)) : ?>
                            <span class="header__logo-text"><?php echo esc_html($footer_logo_text); ?></span>
                        <?php endif; ?>
                    </a>
                </div>

                <div class="header__search-col<?php echo is_search() ? ' is-search-page' : ''; ?>">
                    <form class="header__search-form" role="search" method="get" action="<?php echo home_url('/'); ?>">
                        <span class="header__search-placeholder" aria-hidden="true">
                            <i class="fas fa-search"></i>
                            <?php if (!is_search()) : ?>
                                <span><?php _e('Пошук', 'ad-wp'); ?></span>
                            <?php endif; ?>
                        </span>
                        <input type="search"
                               class="header__search-input"
                               placeholder=""
                               value="<?php echo get_search_query(); ?>"
                               name="s"
                               autocomplete="off"
                               autocapitalize="off"
                               spellcheck="false">
                        <?php if (!is_search()) : ?>
                            <button type="submit" class="header__search-btn" aria-label="<?php echo esc_attr(__('Знайти', 'ad-wp')); ?>">
                                <?php _e('Знайти', 'ad-wp'); ?>
                            </button>
                        <?php endif; ?>
                    </form>
                    <div class="header__search-popular">
                        <?php if (!empty($popular_title) && !empty($popular_searches) && is_array($popular_searches)) : ?>
                            <div class="header__search-popular-title"><?php echo esc_html($popular_title); ?></div>
                        <?php endif; ?>
                        <div class="header__search-popular-list js-search-popular-list">
                            <?php if (!empty($popular_searches) && is_array($popular_searches)) : ?>
                                <?php foreach ($popular_searches as $item) :
                                    $search_title = $item['search_title'] ?? '';
                                    $search_link = $item['search_link'] ?? '';
                                    if (empty($search_title)) {
                                        continue;
                                    }
                                    $search_url = '#';
                                    if (is_array($search_link)) {
                                        $search_url = $search_link['url'] ?? '#';
                                    } elseif (is_string($search_link) && $search_link) {
                                        $search_url = $search_link;
                                    }
                                    ?>
                                    <a href="<?php echo esc_url($search_url); ?>" class="header__search-popular-item js-search-popular-item">
                                        <span class="header__search-popular-text js-search-popular-item-text"><?php echo esc_html($search_title); ?></span>
                                        <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/arrow-angle.png'); ?>" alt="" class="header__search-popular-icon">
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="header__search-autocomplete js-search-autocomplete">
                        <div class="js-search-autocomplete-list"></div>
                    </div>
                </div>

                <div class="header__actions-col">
                    <div class="header__actions">


                        <?php /* <a href="#" class="header__action-link header__action-link--compare" aria-label="Порівняння">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/compare.png'); ?>" alt="" class="header__action-icon">
                        </a> */ ?>

                        <?php if (class_exists('WooCommerce')) : ?>
                            <button type="button"
                                    class="header__action-link header__action-link--cart js-mini-cart-toggle"
                                    aria-label="<?php echo esc_attr(__('Кошик', 'ad-wp')); ?>">
                                <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/basket.png'); ?>" alt="" class="header__action-icon">
                                <span id="js-cart-count-fragment"><?php if (WC()->cart->get_cart_contents_count() > 0) : ?><span class="header__cart-count"><?php echo WC()->cart->get_cart_contents_count(); ?></span><?php endif; ?></span>
                            </button>
                        <?php endif; ?>

                        <?php /* <a href="#" class="header__action-link header__action-link--wishlist" aria-label="Обране">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/wishlist.png'); ?>" alt="" class="header__action-icon">
                        </a>

                        <a href="#" class="header__action-link header__action-link--account" aria-label="Увійти в кабінет">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/exit.png'); ?>" alt="" class="header__action-icon">
                            <span class="header__account-text">Увійти в кабінет</span>
                        </a> */ ?>


                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php
    $menu_items = get_field('menu_items', 'option');
    if (!empty($menu_items)) :
        ?>
        <div class="header__categories-bar">
            <div class="container">
                <nav class="header__categories-nav">
                    <ul class="header__categories-menu">
                        <?php
                        foreach ($menu_items as $item) {
                            show_template('header-menu-category-item', [
                                    'item'    => $item,
                                    'variant' => 'desktop',
                            ]);
                        }
                        ?>
                    </ul>
                </nav>
            </div>
        </div>
    <?php endif; ?>
</header>

<div class="header__mobile-menu js-mobile-menu">
    <div class="header__mobile-menu-overlay js-mobile-menu-close"></div>
    <div class="header__mobile-menu-content">
        <div class="header__mobile-menu-header">
            <div class="header__mobile-menu-logo">
                <?php if ($logo_id) :
                    $logo_data = array(
                            'id' => $logo_id,
                            'url' => wp_get_attachment_image_url($logo_id, 'full')
                    );
                    display_svg($logo_data, 'header__mobile-menu-logo-img skip-lazy', 'medium');
                endif; ?>
                <?php if (!empty($footer_logo_text)) : ?>
                    <span class="header__mobile-menu-logo-text"><?php echo esc_html($footer_logo_text); ?></span>
                <?php endif; ?>
            </div>
            <button type="button" class="header__mobile-menu-close js-mobile-menu-close" aria-label="<?php echo esc_attr(__('Закрити', 'ad-wp')); ?>">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="header__mobile-menu-body">
            
            <?php if (class_exists('WooCommerce')) : ?>
                <!--
                <div class="header__mobile-menu-section">
                    <a href="<?php echo wc_get_cart_url(); ?>" class="header__mobile-menu-item_top">
                        <i class="fas fa-shopping-bag"></i>
                        <span><?php _e('Кошик', 'ad-wp'); ?></span>
                        <?php if (WC()->cart->get_cart_contents_count() > 0) : ?>
                            <span class="header__mobile-menu-count">(<?php echo WC()->cart->get_cart_contents_count(); ?>)</span>
                        <?php endif; ?>
                    </a>
                    <a href="#" class="header__mobile-menu-item_top">
                        <i class="fas fa-heart"></i>
                        <span>Обране</span>
                        <span class="header__mobile-menu-count">(3)</span>
                    </a>
                    <a href="#" class="header__mobile-menu-item_top">
                        <i class="fas fa-user"></i>
                        <span><?php _e('Особиста інформація', 'ad-wp'); ?></span>
                    </a>
                    <a href="#" class="header__mobile-menu-item_top">
                        <i class="fas fa-list"></i>
                        <span><?php _e('Мої замовлення', 'ad-wp'); ?></span>
                    </a>
                    <a href="#" class="header__mobile-menu-item_top">
                        <i class="fas fa-eye"></i>
                        <span><?php _e('Переглянуті товари', 'ad-wp'); ?></span>
                    </a>
                </div>
                -->
            <?php endif; ?>

            <div class="header__mobile-menu-divider"></div>

            <div class="header__mobile-menu-section">
                <?php
                if (!empty($menu_items) && is_array($menu_items)) {
                    foreach ($menu_items as $item) {
                        show_template('header-menu-category-item', [
                                'item'    => $item,
                                'variant' => 'mobile',
                        ]);
                    }
                }
                ?>
            </div>

            <div class="header__mobile-menu-divider"></div>

            <div class="header__mobile-menu-section">
                <?php if (has_nav_menu('header-menu')) : ?>
                    <?php
                    wp_nav_menu(array(
                            'theme_location' => 'header-menu',
                            'menu_class' => 'header__mobile-menu-nav',
                            'items_wrap' => '<ul class="%2$s">%3$s</ul>',
                            'depth' => 1,
                            'fallback_cb' => false,
                            'link_before' => '<span>',
                            'link_after' => '</span>',
                    ));
                    ?>
                <?php endif; ?>
            </div>

            <div class="header__mobile-menu-divider"></div>
<!--
            <div class="header__mobile-menu-section">
                <a href="#" class="header__mobile-menu-item">
                    <i class="fas fa-arrow-left"></i>
                    <span><?php _e('Вихід', 'ad-wp'); ?></span>
                </a>
            </div>
-->
            <div class="header__mobile-menu-divider"></div>

            <div class="header__mobile-menu-footer">
                <?php if (!empty($phones_data) && !empty($phones_data[0])) : ?>
                    <a href="tel:<?php echo esc_attr(sanitize_number($phones_data[0]['href'])); ?>" class="header__mobile-menu-phone">
                        <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/phone.png'); ?>" alt="" class="header__mobile-menu-phone-icon">
                        <span><?php echo esc_html($phones_data[0]['display']); ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (class_exists('WooCommerce')) : ?>
    <div class="header__mini-cart js-mini-cart">
        <div class="header__mini-cart-overlay js-mini-cart-close"></div>
        <div class="header__mini-cart-content">
            <div class="header__mini-cart-header">
                <h3 class="header__mini-cart-title"><?php _e('Кошик', 'ad-wp'); ?></h3>
                <button type="button" class="header__mini-cart-close js-mini-cart-close" aria-label="<?php echo esc_attr(__('Закрити', 'ad-wp')); ?>">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="header__mini-cart-body">
                <div id="js-mini-cart-fragments">
                    <?php echo function_exists( 'vanna_get_mini_cart_fragment_html' ) ? vanna_get_mini_cart_fragment_html() : ''; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
