<?php
/**
 * Template Name: Simple Page
 */

get_header();

if (function_exists('page_breadcrumbs')) {
    page_breadcrumbs();
}
?>



<div class="page-content simple-page">
    <div class="container">
        <div class="simple-page__container">
            <?php if (have_posts()) : ?>
                <?php while (have_posts()) : the_post(); ?>
                    <?php
                    $page_icon_raw = function_exists('get_field') ? get_field('page_icon') : '';
                    $page_icon_id  = '';

                    if (is_array($page_icon_raw)) {
                        $page_icon_id = $page_icon_raw['id'] ?? ($page_icon_raw['ID'] ?? '');
                    } elseif (is_numeric($page_icon_raw)) {
                        $page_icon_id = (int) $page_icon_raw;
                    }
                    ?>

                    <article id="post-<?php the_ID(); ?>" <?php post_class('single-page'); ?>>
                        <header class="simple-page__header">
                            <?php if (!empty($page_icon_raw)) : ?>
                                <div class="simple-page__icon">
                                    <?php if (!empty($page_icon_id)) : ?>
                                        <?php echo wp_get_attachment_image($page_icon_id, 'thumbnail', false, ['class' => 'simple-page__icon-img']); ?>
                                    <?php else : ?>
                                        <span class="simple-page__icon-custom">
                                            <?php echo wp_kses_post($page_icon_raw); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <h1 class="simple-page__title">
                                <?php the_title(); ?>
                            </h1>
                        </header>

                        <div class="simple-page__content">
                            <?php the_content(); ?>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
get_footer();

