<?php
/**
 * Footer
 */

$footer_logo        = get_field('footer_logo', 'options');
$footer_logo_text   = get_field('footer_logo_text', 'options');
$footer_navigation  = get_field('footer_navigation', 'options');
$copyright          = get_field('copyright', 'options');
$bottom_text        = get_field('bottom_text', 'options');
$bottom_images      = get_field('bottom_images', 'options');
$email              = get_field('email', 'options');
$phone              = get_field('phone', 'options');
$contact_emails     = get_field('contact_emails', 'options') ?: [];
$contact_phones     = get_field('contact_phones', 'options') ?: [];
$legal_address      = get_field('legal_address', 'options');
$warehouse_address  = get_field('warehouse_address', 'options');
$socials            = get_field('socials', 'options') ?: [];


function vk_footer_resolve_link($item) {
    if (empty($item)) {
        return null;
    }

    $type = $item['page_category'] ?? '';

    if ($type === 'Категорія' && !empty($item['product_category'])) {
        $term = $item['product_category'];
        $url  = get_term_link($term);

        if (!is_wp_error($url)) {
            return [
                'url'    => $url,
                'title'  => $term->name,
                'target' => '_self',
            ];
        }
    }

    if (!empty($item['link'])) {
        $link = $item['link'];

        return [
            'url'    => $link['url'] ?? '#',
            'title'  => $link['title'] ?? '',
            'target' => $link['target'] ?? '_self',
        ];
    }

    return null;
}

?>

<!-- BEGIN of footer -->
<footer class="footer">
    <div class="footer__top">
        <div class="container">
            <div class="footer__top-grid">
                <div class="footer__col">
                    <div class="footer__col--brand">
                        <?php if (!empty($footer_logo)) : ?>
                            <div class="footer__logo">
                                <?php display_svg($footer_logo, 'footer__logo-img', 'medium'); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($footer_logo_text)) : ?>
                            <div class="footer__logo-text">
                                <?php echo esc_html($footer_logo_text); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="footer__contacts">
                        <?php
                        $phones_data = [];
                        if (!empty($phone)) {
                            $phones_data[] = [
                                'display' => $phone,
                                'href'    => preg_replace('/\s+/', '', $phone),
                            ];
                        }
                        if (!empty($contact_phones)) {
                            foreach ($contact_phones as $item) {
                                $contact_phone = $item['phone'] ?? '';
                                if (empty($contact_phone)) {
                                    continue;
                                }
                                $phones_data[] = [
                                    'display' => $contact_phone,
                                    'href'    => preg_replace('/\s+/', '', $contact_phone),
                                ];
                            }
                        }
                        ?>
                        <?php if (!empty($phones_data)) : ?>
                            <div class="footer__contacts-block">
                                <div class="footer__contacts-label"><?php esc_html_e('Телефон:', 'ad-wp'); ?></div>
                                <div class="footer__contacts-values footer__contacts-values--inline">
                                    <?php foreach ($phones_data as $idx => $p) : ?>
                                        <a href="tel:<?php echo esc_attr(sanitize_number($p['href'])); ?>">
                                            <?php echo esc_html($p['display']); ?>
                                        </a><?php if ($idx < count($phones_data) - 1) : ?>,<span class="footer__contacts-sep"> </span><?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($email) || !empty($contact_emails)) : ?>
                            <div class="footer__contacts-block">
                                <div class="footer__contacts-label"><?php esc_html_e('Email:', 'ad-wp'); ?></div>
                                <div class="footer__contacts-values">
                                    <?php if (!empty($email)) : ?>
                                        <a href="mailto:<?php echo esc_attr($email); ?>">
                                            <?php echo esc_html($email); ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($contact_emails)) : ?>
                                        <?php foreach ($contact_emails as $item) :
                                            $contact_email = $item['contact_email'] ?? '';
                                            if (empty($contact_email)) {
                                                continue;
                                            } ?>
                                            <a href="mailto:<?php echo esc_attr($contact_email); ?>">
                                                <?php echo esc_html($contact_email); ?>
                                            </a>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($legal_address)) : ?>
                            <div class="footer__contacts-block">
                                <div class="footer__contacts-label"><?php esc_html_e('Юридична адреса:', 'ad-wp'); ?></div>
                                <div class="footer__contacts-text">
                                    <?php echo wp_kses_post(nl2br($legal_address)); ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($warehouse_address)) : ?>
                            <div class="footer__contacts-block">
                                <div class="footer__contacts-label"><?php esc_html_e('Магазин-склад:', 'ad-wp'); ?></div>
                                <div class="footer__contacts-text">
                                    <?php echo wp_kses_post(nl2br($warehouse_address)); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($footer_navigation)) : ?>
                    <?php foreach ($footer_navigation as $column) :
                        $column_title = $column['column_title'] ?? '';
                        $links        = $column['links'] ?? [];

                        if (empty($column_title) && empty($links)) {
                            continue;
                        } ?>
                        <div class="footer__col footer__col--nav">
                            <?php if (!empty($column_title)) : ?>
                                <div class="footer__col-title"><?php echo esc_html($column_title); ?></div>
                            <?php endif; ?>

                            <?php if (!empty($links)) : ?>
                                <ul class="footer__links">
                                    <?php
                                    $total_links = count($links);
                                    $displayed   = 0;
                                    foreach ($links as $link_item) :
                                        $resolved = vk_footer_resolve_link($link_item);
                                        if (empty($resolved['url']) || empty($resolved['title'])) {
                                            continue;
                                        }
                                        $displayed++;
                                        if ($displayed <= 7) : ?>
                                            <li>
                                                <a href="<?php echo esc_url($resolved['url']); ?>"
                                                   target="<?php echo esc_attr($resolved['target']); ?>">
                                                    <?php echo esc_html($resolved['title']); ?>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>

                                    <?php if ($total_links > 7) : ?>
                                        <li class="footer__links-more">
                                            +<?php echo esc_html($total_links - 7); ?>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if (has_nav_menu('footer-menu')) : ?>
                    <div class="footer__col footer__col--nav">
                        <nav class="footer__nav">
                            <?php
                            wp_nav_menu([
                                'theme_location' => 'footer-menu',
                                'menu_class'     => 'footer__links',
                                'container'      => false,
                                'depth'          => 1,
                            ]);
                            ?>
                        </nav>
                    </div>
                <?php endif; ?>

                <?php if (!empty($socials)) : ?>
                    <div class="footer__col footer__col--social">
                        <div class="footer__col-title-social"><?php esc_html_e('Ми в соцмережах', 'ad-wp'); ?></div>
                        <div class="footer__socials">
                            <?php foreach ($socials as $social) :
                                $icon  = $social['icon'] ?? null;
                                $url   = $social['social_profile'] ?? '';
                                if (empty($icon) || empty($url)) {
                                    continue;
                                } ?>
                                <a class="footer__social-link"
                                   href="<?php echo esc_url($url); ?>"
                                   target="_blank"
                                   rel="nofollow noopener">
                                    <?php echo wp_get_attachment_image($icon['ID'], 'thumbnail', false, ['class' => 'footer__social-icon']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="footer__bottom">
        <div class="container">
            <div class="footer__bottom-row">
                <?php if (!empty($copyright)) : ?>
                    <div class="footer__bottom-left">
                        <?php echo wp_kses_post(str_replace('@year', date('Y'), $copyright)); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($bottom_text) || !empty($bottom_images)) : ?>
                    <div class="footer__bottom-right">
                        <?php if (!empty($bottom_text)) : ?>
                            <div class="footer__bottom-text">
                                <?php echo wp_kses_post($bottom_text); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($bottom_images)) : ?>
                            <div class="footer__bottom-images">
                                <?php foreach ($bottom_images as $item) :
                                    $image = $item['image'] ?? null;
                                    if (empty($image)) {
                                        continue;
                                    } ?>
                                    <div class="footer__bottom-image">
                                        <?php display_svg($image, 'footer__bottom-img', 'medium'); ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</footer>
<!-- END of footer -->

<?php wp_footer(); ?>
</body>
</html>
