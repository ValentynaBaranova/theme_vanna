<?php
/**
 * Template Name: Contact Page
 */

get_header(); ?>

<!-- BEGIN of main content -->
<div class="page-content">
    <?php if (have_rows('flexible')): ?>
        <?php while (have_rows('flexible')): the_row(); ?>
            <?php get_template_part('parts/flexible/flexible-', get_row_layout()); ?>
        <?php endwhile; ?>
    <?php endif; ?>
</div>
<!-- END of main content -->

<?php get_footer(); ?>
