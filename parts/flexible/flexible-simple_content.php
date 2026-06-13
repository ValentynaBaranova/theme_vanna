<?php
$content = get_sub_field('content');

if (!empty($content)) : ?>

    <div class="simple-content">
        <?php echo $content; ?>
    </div>

<?php endif; ?>