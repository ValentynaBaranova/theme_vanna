<?php
/**
 * Template Name: Juventa Page
 */

get_header(); ?>
 
 <?php
 $hero_section = get_field('hero_section');
 $background_image = $hero_section['background_image'] ?? '';
 $page_title = $hero_section['page_title'] ?? '';
 $page_page_subtitle = $hero_section['page_subtitle'] ?? '';

 
 $about = get_field('about');
 $about_title = $about['about_title'] ?? '';
 $about_text = $about['about_text'] ?? '';
 $about_image_raw = $about['about_image'] ?? '';
 $about_image_id = is_array($about_image_raw) ? ($about_image_raw['id'] ?? '') : $about_image_raw;
 $about_counter = $about['counter'] ?? [];

 $history = get_field('history');
 $history_title = $history['title'] ?? '';
 $history_image_raw = $history['image'] ?? '';
 $history_image = is_array($history_image_raw) ? ($history_image_raw['id'] ?? '') : $history_image_raw;
 $history_list = $history['list'] ?? [];
 
  
 $design = get_field('design');
 $design_title = $design['title'] ?? '';
 $design_text = $design['text'] ?? '';
 $design_text_top = $design['text_top'] ?? '';
 $design_text_bottom = $design['text_bottom'] ?? '';
 $design_image_raw = $design['image'] ?? '';
 $design_image = is_array($design_image_raw) ? ($design_image_raw['id'] ?? '') : $design_image_raw;
 $design_list = $design['list'] ?? [];

$materials = get_field('materials');
$materials_title = $materials['title'] ?? '';
$materials_text = $materials['text'] ?? '';
$materials_image_raw = $materials['image'] ?? '';
$materials_image = is_array($materials_image_raw) ? ($materials_image_raw['id'] ?? '') : $materials_image_raw;
$materials_certificate = $materials['certificate'] ?? [];
$materials_certificate_image_raw = $materials_certificate['certificate_image'] ?? '';
$materials_certificate_image = is_array($materials_certificate_image_raw)
    ? ($materials_certificate_image_raw['id'] ?? '')
    : $materials_certificate_image_raw;
$materials_certificate_link = $materials_certificate['certificate_link'] ?? [];
$materials_certificate_text = $materials_certificate['certificate_text'] ?? '';

$technologies = get_field('technologies');
$technologies_title = $technologies['title'] ?? '';
$technologies_slider = $technologies['slider'] ?? [];

$trust = get_field('trust');
$trust_title = $trust['title'] ?? '';
$trust_text = $trust['text'] ?? '';
$trust_text_top = $trust['text_top'] ?? '';
$trust_text_bottom = $trust['text_bottom'] ?? '';
$trust_image_raw = $trust['image'] ?? '';
$trust_image = is_array($trust_image_raw) ? ($trust_image_raw['id'] ?? '') : $trust_image_raw;
$trust_list = $trust['list'] ?? [];
 

$video_presentation = get_field('video_presentation');
$video_title = $video_presentation['video_title'] ?? '';
$video_link_raw = $video_presentation['video_link'] ?? '';
if (is_array($video_link_raw) && !empty($video_link_raw['url'])) {
    $video_link = $video_link_raw['url'];
} elseif (is_numeric($video_link_raw)) {
    $video_link = wp_get_attachment_url((int) $video_link_raw) ?: '';
} else {
    $video_link = is_string($video_link_raw) ? $video_link_raw : '';
}
$play_icon_raw = $video_presentation['play_icon'] ?? '';
$play_icon_id = is_array($play_icon_raw) ? ($play_icon_raw['id'] ?? 0) : (int) $play_icon_raw;
$video_seo_link = $video_presentation['link'];

$our_philosophy = get_field('our_philosophy');
$our_philosophy_title = $our_philosophy['title'] ?? '';
$our_philosophy_text = $our_philosophy['text'] ?? '';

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
                 </div>
             </section>
         <?php endif; ?>

         <?php if (!empty($about)) : ?>
             <section class="about-section juventa min-container">
                 <div class="about-section__inner">
                    <?php if (!empty($about_image_id)) : ?>
                         <div class="about-section__image-wrapper">
                             <?php echo wp_get_attachment_image($about_image_id, 'large', false, ['class' => 'about-section__image']); ?>
                         </div>
                    <?php endif; ?>


                     <div class="about-section__content-wrapper">                        
                         <?php if (!empty($about_title)) : ?>
                             <h2 class="page-section__title" >
                                 <?php echo wp_kses_post($about_title); ?>
                             </h2>
                         <?php endif; ?>
 
                         <?php if (!empty($about_text)) : ?>
                             <div class="about-section__text">
                                 <?php echo wp_kses_post($about_text); ?>
                             </div>
                         <?php endif; ?>
 
                        <?php if (!empty($about_counter) && is_array($about_counter)) : ?>
                            <div class="counter">
                                <?php foreach ($about_counter as $index => $item) :
                                    $counter_number_raw = $item['counter_number'] ?? '';
                                    $counter_symbol_after = $item['counter_symbol_after'] ?? '';
                                    $counter_text = $item['counter_text'] ?? '';
                                    $counter_number_string = is_numeric($counter_number_raw)
                                        ? (string) $counter_number_raw
                                        : preg_replace('/[^0-9\.\-]/', '', (string) $counter_number_raw);
                                    $counter_number_string = trim($counter_number_string);
                                    $counter_decimals = 0;
                                    if ($counter_number_string !== '' && strpos($counter_number_string, '.') !== false) {
                                        $decimal_part = rtrim(substr(strrchr($counter_number_string, '.'), 1), '0');
                                        $counter_decimals = strlen($decimal_part);
                                    }

                                    if ($counter_number_string === '' && $counter_symbol_after === '' && $counter_text === '') {
                                        continue;
                                    }
                                    ?>
                                    <div class="counter-item">
                                        <div class="counter-value">
                                            <?php if ($counter_number_string !== '') : ?>
                                                <span class="counter-number js-counter"
                                                      data-target="<?php echo esc_attr($counter_number_string); ?>"
                                                      data-decimals="<?php echo esc_attr((string) $counter_decimals); ?>"
                                                      data-duration="1200">
                                                    <?php echo esc_html(number_format(0, $counter_decimals, '.', '')); ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($counter_symbol_after !== '') : ?>
                                                <span class="counter-symbol"><?php echo esc_html($counter_symbol_after); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($counter_text !== '') : ?>
                                            <div class="counter-text"><?php echo esc_html($counter_text); ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                     </div>
 
                 </div>
             </section>
         <?php endif; ?>
 

         <?php if (!empty($history)) : ?>
             <section class="connection list-section  min-container">
                 <div class="list-section__inner">
                     <div class="list-section__content">
                         <?php if (!empty($history_title)) : ?>
                             <h2 class="page-section__title">
                                 <?php echo esc_html($history_title); ?>
                             </h2>
                         <?php endif; ?>
                         <div class="list-section_comtent-wrapper">
                             <?php if (!empty($history_text_top)) : ?>
                                 <div class="list-section__text">
                                     <?php echo wp_kses_post($history_text_top); ?>
                                 </div>
                             <?php endif; ?>
 
                             <?php if (!empty($history_list) && is_array($history_list)) : ?>
                                 <ul class="list-section__list">
                                     <?php foreach ($history_list as $item) :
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
                     </div>
 
                     <?php if (!empty($history_image)) : ?>
                         <div class="list-section__image-wrapper">
                             <?php echo wp_get_attachment_image($history_image, 'large', false, ['class' => 'list-section__image']); ?>
                         </div>
                     <?php endif; ?>
                 </div>
             </section>
         <?php endif; ?>

        <?php if (!empty($technologies)) : ?>
            <section class="page-slider min-container">
                <div class="page-slider__inner">
                <button type="button" class="page-slider__arrow js-page-slider-next" aria-label="<?php esc_attr_e('Next slide', 'vanna-kimnata'); ?>">
                                <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/slider_arrow_right.png'); ?>" alt="">
                            </button>
                        <?php endif; ?>
                    <div class="page-slider__header">
                        <?php if (!empty($technologies_title)) : ?>
                            <h2 class="page-section__title"><?php echo esc_html($technologies_title); ?></h2>
                        <?php endif; ?>

                    </div>

                    <?php if (!empty($technologies_slider) && is_array($technologies_slider)) : ?>
                        <div class="page-slider__viewport js-page-slider">
                            <div class="page-slider__track js-page-slider-track">
                                <?php foreach ($technologies_slider as $item) :
                                    $slide_title = $item['title'] ?? '';
                                    $slide_text = $item['text'] ?? '';
                                    $slide_image_raw = $item['image'] ?? '';
                                    $slide_image = is_array($slide_image_raw) ? ($slide_image_raw['id'] ?? '') : $slide_image_raw;
                                    if (empty($slide_title) && empty($slide_text) && empty($slide_image)) {
                                        continue;
                                    }
                                    ?>
                                    <article class="page-slider__slide js-page-slide">
                                        <?php if (!empty($slide_image)) : ?>
                                            <div class="page-slider__media">
                                                <?php echo wp_get_attachment_image($slide_image, 'large', false, ['class' => 'page-slider__image']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($slide_title)) : ?>
                                            <h3 class="page-slider__slide-title"><?php echo esc_html($slide_title); ?></h3>
                                        <?php endif; ?>
                                        <?php if (!empty($slide_text)) : ?>
                                            <div class="page-slider__slide-text">
                                                <?php echo wp_kses_post($slide_text); ?>
                                            </div>
                                        <?php endif; ?>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                            <?php if (!empty($technologies_slider) && is_array($technologies_slider)) : ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($materials)) : ?>
            <section class="info-block min-container">
                <div class="info-block__inner min-container">
                    <?php if (!empty($materials_image)) : ?>
                        <div class="info-block__image-wrapper">
                            <?php echo wp_get_attachment_image($materials_image, 'large', false, ['class' => 'info-block__image']); ?>
                        </div>
                    <?php endif; ?>

                    <div class="info-block__content">
                        <?php if (!empty($materials_title)) : ?>
                            <h2 class="page-section__title"><?php echo esc_html($materials_title); ?></h2>
                        <?php endif; ?>

                        <div class="info-block__content-wrapper">
                            <?php if (!empty($materials_text)) : ?>
                                <div class="info-block__text">
                                    <?php echo wp_kses_post($materials_text); ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($materials_certificate_image) || !empty($materials_certificate_text) || !empty($materials_certificate_link)) : ?>
                                <div class="info-block__certificate">
                                    <?php if (!empty($materials_certificate_image)) : ?>
                                        <div class="info-block__certificate-image">
                                            <?php echo wp_get_attachment_image($materials_certificate_image, 'medium', false, ['class' => 'info-block__certificate-img']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="info-block__certificate-body">
                                        <?php if (!empty($materials_certificate_link) && !empty($materials_certificate_link['url'])) : ?>
                                            <a class="info-block__certificate-link"
                                            href="<?php echo esc_url($materials_certificate_link['url']); ?>"
                                            target="<?php echo esc_attr($materials_certificate_link['target'] ?? '_self'); ?>"
                                            rel="noopener noreferrer">
                                                <?php echo esc_html($materials_certificate_text); ?>
                                            </a>
                                        <?php endif; ?>
                                        <img src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/img/arrow.png" alt="" class="icon-arrow" />
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($design)) : ?>
             <section class="list-section min-container">
                 <div class="list-section__inner">
                     <div class="list-section__content">
                         <?php if (!empty($design_title)) : ?>
                             <h2 class="page-section__title">
                                 <?php echo esc_html($design_title); ?>
                             </h2>
                         <?php endif; ?>
 
                         <?php if (!empty($design_text_top)) : ?>
                                 <div class="list-section__text">
                                     <?php echo wp_kses_post($design_text_top); ?>
                                 </div>
                             <?php endif; ?>
 
                         <?php if (!empty($design_list) && is_array($design_list)) : ?>
                             <ul class="list-section__list">
                                 <?php foreach ($design_list as $item) :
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
                         <?php if (!empty($design_text_bottom)) : ?>
                                 <div class="list-section__text-bottom">
                                     <?php echo wp_kses_post($design_text_bottom); ?>
                                 </div>
                             <?php endif; ?>
                     </div>
 
                     <?php if (!empty($design_image)) : ?>
                         <div class="list-section__image-wrapper">
                             <?php echo wp_get_attachment_image($design_image, 'large', false, ['class' => 'list-section__image']); ?>
                         </div>
                     <?php endif; ?>
                 </div>
             </section>
         <?php endif; ?>

        <?php if (!empty($our_philosophy_title) || !empty($our_philosophy_text)) : ?>
            <section class="philosophy-section min-container">
                <div class="philosophy-section__inner ">
                    <?php if (!empty($our_philosophy_title)) : ?>
                        <h2 class="page-section__title"><?php echo esc_html($our_philosophy_title); ?></h2>
                    <?php endif; ?>
                    <?php if (!empty($our_philosophy_text)) : ?>
                        <div class="philosophy-section__text">
                            <?php echo wp_kses_post($our_philosophy_text); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($trust)) : ?>
            <section class="list-section trust">
                <div class="min-container">
                <div class="list-section__inner">
                    <div class="list-section__content">
                        <?php if (!empty($trust_title)) : ?>
                            <h2 class="page-section__title">
                                <?php echo esc_html($trust_title); ?>
                            </h2>
                        <?php endif; ?>
                        <div class="list-section_comtent-wrapper">
                            <?php if (!empty($trust_text_top)) : ?>
                                <div class="list-section__text">
                                    <?php echo wp_kses_post($trust_text_top); ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($trust_list) && is_array($trust_list)) : ?>
                                <ul class="list-section__list">
                                    <?php foreach ($trust_list as $item) :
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

                            <?php if (!empty($trust_text_bottom)) : ?>
                                <div class="list-section__text-bottom">
                                    <?php echo wp_kses_post($trust_text_bottom); ?>
                                </div>
                            <?php endif; ?>
                        </div>    
                    </div>

                    <?php if (!empty($trust_image)) : ?>
                        <div class="list-section__image-wrapper">
                            <?php echo wp_get_attachment_image($trust_image, 'large', false, ['class' => 'list-section__image']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($video_link)) : ?>
            <section class="video-wrapper video-section min-container">
                <?php if ($video_title) : ?>
                    <h2 class="page-section__title"><?= esc_html($video_title); ?></h2>
                <?php endif; ?>

                <div class="video-section__embed js-video-embed">
                    <video class="video-section__video js-video-player" playsinline preload="metadata">
                        <source src="<?php echo esc_url($video_link); ?>" type="video/mp4">
                    </video>
                    <button type="button" class="video-section__play-overlay js-video-play-overlay" aria-label="<?php esc_attr_e('Відтворити відео', 'vanna-kimnata'); ?>">
                        <?php if ($play_icon_id) : ?>
                            <?php echo wp_get_attachment_image($play_icon_id, 'medium', false, ['class' => 'video-section__play-icon', 'alt' => '']); ?>
                        <?php else : ?>
                            <span class="video-section__play-icon-placeholder"></span>
                        <?php endif; ?>
                    </button>
                </div>

                <?php if (!empty($video_seo_link)) : ?>
                    <div class="video-section__link-wrapper">
                        <a href="<?php echo $video_seo_link['url'] ?: '#'; ?>"
                           class="video-section__link"
                           target="<?php echo $video_seo_link['target'] ?: '_self'; ?>">
                            <?php echo $video_seo_link['title'] ?: ''; ?>
                        </a>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?> 
 </div>
 <?php get_footer(); ?>