<?php
/**
 * The template for displaying 404 pages (Not Found)
 */

get_header(); ?>
<!-- BEGIN of 404 page -->
<div class="default-template default-template--not-found">
    <div class="container">
        <div class="not-found-content">
            <h1><?php _e('404: Сторінку не знайдено', 'ad-wp'); ?></h1>
            <p><?php printf(__('Ми не змогли знайти сторінку, яку ви шукали. Можливо, в посиланні є помилка.%1sСпробуйте скористатися пошуком або поверніться на <a class="label" href="%2s">Головну</a>', 'ad-wp'),'<br>', get_bloginfo('url')); ?>.</p>
        </div>
    </div>
</div>
<!-- END of 404 page -->
<?php get_footer(); ?>
