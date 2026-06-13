<?php
get_header(); ?>

<!-- BEGIN of main content -->
<div class="default-template">
    <div class="container">
        <?php if (have_posts()) : ?>
            <?php while (have_posts()) :
                the_post(); ?>
                <?php the_content(); ?>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
</div>
<!-- END of main content -->

<?php get_footer(); ?>
