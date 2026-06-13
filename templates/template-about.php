<?php
/**
 * Template Name: About Page
 */
get_header(); ?>

<?php
$hero_section = get_field('hero_section');
$background_image = $hero_section['background_image'] ?? '';
$page_title = $hero_section['page_title'] ?? '';
$page_page_subtitle = $hero_section['page_subtitle'] ?? '';
$footer_logo_text = get_field('footer_logo_text', 'options');
$logo_id = get_theme_mod('custom_logo');

$about = get_field('about');
$about_title = $about['about_title'] ?? '';
$about_text = $about['about_text'] ?? '';
$about_image_raw = $about['about_image'] ?? '';
$about_image_id = is_array($about_image_raw) ? ($about_image_raw['id'] ?? '') : $about_image_raw;
$about_year = $about['about_year'] ?? '';
$year_text = $about['year_text'] ?? '';

$reliability = get_field('production');
$reliability_title = $reliability['reliability_title'] ?? '';
$reliability_text = $reliability['reliability_text'] ?? '';
$reliability_image_raw = $reliability['reliability_image'] ?? '';
$reliability_image = is_array($reliability_image_raw) ? ($reliability_image_raw['id'] ?? '') : $reliability_image_raw;


$service = get_field('service');
$service_title = $service['title'] ?? '';
$service_text = $service['text'] ?? '';
$service_image_raw = $service['image'] ?? '';
$service_image = is_array($service_image_raw) ? ($service_image_raw['id'] ?? '') : $service_image_raw;
$service_list = $service['list'] ?? [];

$benefits = get_field('Benefits');
$benefits_image_raw = $benefits['benefits_image'] ?? '';
$benefits_image = is_array($benefits_image_raw) ? $benefits_image_raw['id'] : $benefits_image_raw;
$benefits_title = $benefits['benefits_title'] ?? '';
$benefits_text = $benefits['benefits_text'] ?? '';
$benefits_items = $benefits['benefits_items'] ?? [];


$connection = get_field('connection');
$connection_title = $connection['title'] ?? '';
$connection_text_top = $connection['text_top'] ?? '';
$connection_text_bottom = $connection['text_bottom'] ?? '';
$connection_image_raw = $connection['image'] ?? '';
$connection_image = is_array($connection_image_raw) ? ($connection_image_raw['id'] ?? '') : $connection_image_raw;
$connection_list = $connection['list'] ?? [];

if (function_exists('page_breadcrumbs')) {
    page_breadcrumbs();
}
?>
<div class="page-content">
    
        <?php if (!empty($hero_section)) : ?>
            <section class="page-header container">
                <div class="page-header__inner" <?php if (!empty($background_image)) : bg($background_image, 'full_hd'); endif; ?>>
                    <div class="page-header__text">
                        <?php if (!empty($page_title)) : ?>
                            <h1 class="h1"><?php echo esc_html($page_title); ?></h1>
                        <?php endif; ?>
                        <?php if (!empty($page_page_subtitle)) : ?>
                            <p class="sub_title"><?php echo esc_html($page_page_subtitle); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="page-header__logo-col">
                        <a href="<?php echo home_url(); ?>" class="page-header__logo-link">
                            <?php if ($logo_id) :
                                $logo_data = array(
                                        'id' => $logo_id,
                                        'url' => wp_get_attachment_image_url($logo_id, 'full')
                                );
                                display_svg($logo_data, 'page-header__logo-img skip-lazy', 'medium');
                            endif; ?>
                            <?php if (!empty($footer_logo_text)) : ?>
                                <span class="page-header__logo-text"><?php echo esc_html($footer_logo_text); ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </section>
        <?php endif; ?>

    <div class="min-container">

        <?php if (!empty($about)) : ?>
            <section class="about-section">
                <div class="about-section__inner">
                    <div class="about-section__content-wrapper">
                        <?php if (!empty($about_title)) : ?>
                            <h2 class="about-section__title">
                                <?php echo wp_kses_post($about_title); ?>
                            </h2>
                        <?php endif; ?>

                        <?php if (!empty($about_text)) : ?>
                            <div class="about-section__text">
                                <?php echo wp_kses_post($about_text); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($about_year) || !empty($year_text)) : ?>
                            <div class="about-section__year">
                                <?php if (!empty($about_year)) : ?>
                                    <div class="about-section__year-number">
                                        <?php echo esc_html($about_year); ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($year_text)) : ?>
                                    <div class="about-section__year-text">
                                        <?php echo esc_html($year_text); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($about_image_id)) : ?>
                        <div class="about-section__image-wrapper">
                            <?php echo wp_get_attachment_image($about_image_id, 'large', false, ['class' => 'about-section__image']); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($reliability)) : ?>
            <section class="reliability-section">
                <div class="reliability-section__inner">
                    <?php if (!empty($reliability_image)) : ?>
                        <div class="reliability-section__image-wrapper">
                            <?php echo wp_get_attachment_image($reliability_image, 'large', false, ['class' => 'reliability-section__image']); ?>
                        </div>
                    <?php endif; ?>

                    <div class="reliability-section__content">
                        <?php if (!empty($reliability_title)) : ?>
                            <h2 class="page-section__title">
                                <?php echo esc_html($reliability_title); ?>
                            </h2>
                        <?php endif; ?>

                        <?php if (!empty($reliability_text)) : ?>
                            <div class="reliability-section__text">
                                <?php echo wp_kses_post($reliability_text); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($service)) : ?>
            <section class="list-section">
                <div class="list-section__inner">
                    <div class="list-section__content">
                        <?php if (!empty($service_title)) : ?>
                            <h2 class="page-section__title">
                                <?php echo esc_html($service_title); ?>
                            </h2>
                        <?php endif; ?>

                        <?php if (!empty($service_text)) : ?>
                            <div class="list-section__text">
                                <?php echo wp_kses_post($service_text); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($service_list) && is_array($service_list)) : ?>
                            <ul class="list-section__list">
                                <?php foreach ($service_list as $item) :
                                    $item_icon = $item['icon'] ?? '';
                                    $item_content = $item['content'] ?? '';
                                    $item_icon_id = is_array($item_icon) ? ($item_icon['id'] ?? '') : $item_icon;

                                    if (!empty($item_content)) :
                                        ?>
                                        <li class="list-section__list-item">
                                            <?php if (!empty($item_icon_id)) : ?>
                                                <div class="list-section__list-icon">
                                                    <?php echo wp_get_attachment_image($item_icon_id, 'thumbnail', false, ['class' => 'list-section__list-icon-img']); ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="list-section__list-content">
                                                <?php echo wp_kses_post($item_content); ?>
                                            </div>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($service_image)) : ?>
                        <div class="list-section__image-wrapper">
                            <?php echo wp_get_attachment_image($service_image, 'large', false, ['class' => 'list-section__image']); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($benefits)) : ?>
            <section class="benefits-wrapper">
                <div class="benefits-section">
                    <div class="benefits-section__grid">
                        <?php if (!empty($benefits_image)) : ?>
                            <div class="benefits-section__image-wrapper">
                                <?php echo wp_get_attachment_image($benefits_image, 'large', false, ['class' => 'benefits-section__image']); ?>
                                <?php if (!empty($benefits_title)) : ?>
                                    <h2 class="page-section__title">
                                        <?php echo esc_html($benefits_title); ?>
                                    </h2>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>


                            <div class="benefits-section__items">
                                <?php if (!empty($benefits_text)) : ?>
                                    <div class="benefits-section__top-text">
                                        <?php echo wp_kses_post($benefits_text); ?>
                                    </div>
                                <?php endif; ?>

                            <?php if (!empty($benefits_items) && is_array($benefits_items)) : ?>
                                <div class="benefits-section__items-grid">
                                    <?php foreach ($benefits_items as $item) :
                                        $benefit_icon = $item['benefit_icon'] ?? '';
                                        $benefit_title = $item['benefit_title'] ?? '';
                                        $benefit_text = $item['benefit_text'] ?? '';
                                        
                                        if (!empty($benefit_title) || !empty($benefit_text)) :
                                            ?>
                                            <div class="benefits-section__item">
                                                <?php if (!empty($benefit_icon)) : 
                                                    $icon_id = is_array($benefit_icon) ? $benefit_icon['id'] : $benefit_icon;
                                                    ?>
                                                    <div class="benefits-section__item-icon">
                                                        <?php echo wp_get_attachment_image($icon_id, 'thumbnail', false, ['class' => 'benefits-section__item-icon-img']); ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if (!empty($benefit_title)) : ?>
                                                    <h3 class="benefits-section__item-title">
                                                        <?php echo wp_kses_post($benefit_title); ?>
                                                    </h3>
                                                <?php endif; ?>
                                                
                                                <?php if (!empty($benefit_text)) : ?>
                                                    <div class="benefits-section__item-text">
                                                        <?php echo wp_kses_post($benefit_text); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                     </div>
                </div>               
            </section>
        <?php endif; ?>

        <?php if (!empty($connection)) : ?>
            <section class="connection list-section">
                <div class="list-section__inner">
                    <div class="list-section__content">
                        <?php if (!empty($connection_title)) : ?>
                            <h2 class="page-section__title">
                                <?php echo esc_html($connection_title); ?>
                            </h2>
                        <?php endif; ?>
                        <div class="list-section_comtent-wrapper">
                            <?php if (!empty($connection_text_top)) : ?>
                                <div class="list-section__text">
                                    <?php echo wp_kses_post($connection_text_top); ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($connection_list) && is_array($connection_list)) : ?>
                                <ul class="list-section__list">
                                    <?php foreach ($connection_list as $item) :
                                        $item_icon = $item['icon'] ?? '';
                                        $item_content = $item['content'] ?? '';
                                        $item_icon_id = is_array($item_icon) ? ($item_icon['id'] ?? '') : $item_icon;

                                        if (!empty($item_content)) :
                                            ?>
                                            <li class="list-section__list-item">
                                                <?php if (!empty($item_icon_id)) : ?>
                                                    <div class="list-section__list-icon">
                                                        <?php echo wp_get_attachment_image($item_icon_id, 'thumbnail', false, ['class' => 'list-section__list-icon-img']); ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="list-section__list-content">
                                                    <?php echo wp_kses_post($item_content); ?>
                                                </div>
                                            </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <?php if (!empty($connection_text_bottom)) : ?>
                                <div class="list-section__text-bottom">
                                    <?php echo wp_kses_post($connection_text_bottom); ?>
                                </div>
                            <?php endif; ?>
                        </div>    
                    </div>

                    <?php if (!empty($connection_image)) : ?>
                        <div class="list-section__image-wrapper">
                            <?php echo wp_get_attachment_image($connection_image, 'large', false, ['class' => 'list-section__image']); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

    </div>
</div>
<?php get_footer(); ?>