<div class="c-social o-flex">
	<?php 
    if(have_rows('social_links', 'option')) {
        while(have_rows('social_links', 'option')) {
            the_row();
            $social_link = get_sub_field('social_link');
            $icon_code = get_sub_field('icon_code');
            ?>
            <a href="<?php echo $social_link['url']; ?>" target="_blank" class="c-social__item">
                <?php if($icon_code): ?>
                  <i class="c-social__icon" aria-hidden="true"><?php echo $icon_code; ?></i>
                <?php endif; ?>
                  <?php if($social_link['title']): ?>
                  <span class="c-social__text u-sr-text"><?php echo $social_link['title']; ?></span>
                <?php endif; ?>
            </a>
        <?php
        }
    }
?>
</div>