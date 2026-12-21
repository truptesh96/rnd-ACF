<?php
    /*
     * Service Areas — content source:
     *  - Inside a Flexible Content row: each field uses the row value, and falls back to
     *    Site Options (Service Areas - Global tab) when the row field is empty.
     *  - Outside a row (e.g. get_template_part from a template): Site Options only.
     * Both locations clone the same "Service Areas - Clone" group without a name prefix,
     * so the field names are identical (options are stored as options_service_areas_*).
     */
    $in_row = (bool) get_row_layout();

    if ($in_row) {
        require(dirname(__DIR__) . '/common/common-section_settings.php');
    } else {
        $sec_id      = $args['sec_id'] ?? 'service-areas';
        $sec_classes = trim(($args['sec_classes'] ?? '') . ' anim'); // fade in on scroll, same as rows

        // Outside a row the per-post CSS bundle won't contain this layout — load it directly.
        $block_css = get_template_directory() . '/assets/css/blocks/service_areas.css';
        if (file_exists($block_css)) {
            wp_enqueue_style('leisured-block-service_areas', get_template_directory_uri() . '/assets/css/blocks/service_areas.css', ['leisured-style'], (string) filemtime($block_css));
        }
    }

    $sa_field = function ($name) use ($in_row) {
        $value = $in_row ? get_sub_field($name) : null;
        return !empty($value) ? $value : get_field($name, 'option');
    };

    $heading   = $sa_field('service_areas_heading');
    $map_image = $sa_field('service_areas_map_image');
    $items     = $sa_field('service_areas_items');
    $cta       = $sa_field('service_areas_cta');

    // Heading tag follows the source the heading came from.
    $heading_from_row = $in_row && get_sub_field('service_areas_heading');
    $heading_tag      = $heading_from_row ? get_sub_field('service_areas_heading_tag') : get_field('service_areas_heading_tag', 'option');

    $allowed_tags = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span'];
    $heading_tag  = in_array($heading_tag, $allowed_tags, true) ? $heading_tag : 'h2';
    $items        = is_array($items) ? $items : [];

    if (!$heading && !$map_image && !$items && !$cta) {
        return;
    }
?>

<section id="<?php echo esc_attr($sec_id); ?>" class="o-flex c-block c-imgContent c-serviceAreas <?php echo esc_attr($sec_classes); ?>">

    <div class="o-wrapper mt-auto wid-100">
        <div class="o-flex c-imgContent__wrap c-serviceAreas__wrap">

            <?php if ($map_image) : ?>
                <div class="c-media c-serviceAreas__media">
                    <?php
                    // Image ID/array (if field becomes an Image field) or WYSIWYG markup.
                    if (is_numeric($map_image) || is_array($map_image)) {
                        $img_id = is_array($map_image) ? ($map_image['ID'] ?? 0) : (int) $map_image;
                        echo custom_lazy_image($img_id, 'full', ['class' => 'c-serviceAreas__img']);
                    } else {
                        echo wp_kses_post($map_image);
                    }
                    ?>
                </div>
            <?php endif; ?>

            <div class="c-content o-flex is-column c-serviceAreas__content">

                <?php if ($heading) : ?>
                    <div class="c-content__head">
                        <<?php echo ($heading_tag); ?> class="e-head c-serviceAreas__head">
                            <?php echo ($heading); ?>
                        </<?php echo ($heading_tag); ?>>
                    </div>
                <?php endif; ?>

                <?php if ($items) : ?>
                    <ul class="c-serviceAreas__list">
                        <?php foreach ($items as $item) :
                            $link = $item['service_areas_item'] ?? null;
                            if (empty($link['url'])) continue;
                            $target = !empty($link['target']) ? $link['target'] : '_self';
                        ?>
                            <li class="c-serviceAreas__item">
                                <a href="<?php echo esc_url($link['url']); ?>" target="<?php echo esc_attr($target); ?>"<?php echo $target === '_blank' ? ' rel="noopener"' : ''; ?>>
                                    <?php echo ($link['title'] ?: $link['url']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if ($cta) : ?>
                    <a href="<?php echo esc_url($cta['url']); ?>" class="c-btn c-serviceAreas__cta" target="<?php echo esc_attr(!empty($cta['target']) ? $cta['target'] : '_self'); ?>"<?php echo (!empty($cta['target']) && $cta['target'] === '_blank') ? ' rel="noopener"' : ''; ?>>
                        <?php echo ($cta['title'] ?: $cta['url']); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
