<?php require(dirname(__DIR__) . '/common/common-section_settings.php'); ?>

<?php $items = get_sub_field('items'); $faqs_style = get_sub_field('faqs_style'); $faqs_open_settings = get_sub_field('faqs_open_settings'); /* * Normalise select/checkbox values (string, array of values, or value/label arrays) to a class string */ $faqs_to_classes = static function ($v) { if (!is_array($v)) { return is_scalar($v) ? (string) $v : ''; } $out = []; foreach ($v as $i) { $i = is_array($i) ? ($i['value'] ?? '') : $i; if (is_scalar($i) && $i !== '') { $out[] = (string) $i; } } return implode(' ', $out); }; $faqs_open_settings = $faqs_to_classes($faqs_open_settings); $faqs_style = $faqs_to_classes($faqs_style); /* * Add FAQ classes */ if ($faqs_open_settings) { $sec_classes .= ' ' . $faqs_open_settings; } if ($faqs_style) { $sec_classes .= ' ' . $faqs_style; } /* * Section ID */ $section_id = $sec_id ? $sec_id : 'block' . get_row_index(); ?>

<section id="<?php echo esc_attr($section_id); ?>" class="o-flex c-block c-faqs <?php echo esc_attr(trim($sec_classes)); ?>  " >
    <?php
    if ($items) :
        $faq_entities = [];

        foreach ($items as $item) :
            $question = isset($item['heading']) ? trim(wp_strip_all_tags($item['heading'])) : '';
            $answer = isset($item['description']) ? trim(wp_strip_all_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', $item['description']))) : '';

            if ($question && $answer) :
                $faq_entities[] = [
                    '@type' => 'Question',
                    'name' => html_entity_decode($question, ENT_QUOTES, 'UTF-8'),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => html_entity_decode($answer, ENT_QUOTES, 'UTF-8'),
                    ],
                ];
            endif;
        endforeach;

        if ($faq_entities) :
            $faq_schema = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $faq_entities,
            ];
    ?>
    <script type="application/ld+json"><?php echo wp_json_encode($faq_schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
    <?php
        endif;
    endif;
    ?>
    <div class="o-wrapper wid-100">
        <div class="o-flex c-faqs__wrap">
            <?php get_template_part( 'template-parts/common/common', 'headings', [ 'headingClass' =>
            'e-head', 'subHeadingClass' => 'c-img-text__title u-sm-hide fs30', 'contentClass' => 'fs16' ] ); ?>
            <?php if ($items) : ?>
            <div class="o-flex c-faqs__items">
                <?php foreach ($items as $index =>
                $item) : ?>
                <?php $question_id = $section_id . '-question-' . ($index + 1); $answer_id = $section_id . '-answer-' . ($index + 1); ?>
                <div class="c-faqs__item">
                    <button type="button" id="<?php echo esc_attr($question_id); ?>" class="c-faqs__question" aria-expanded="false" aria-controls="<?php echo esc_attr($answer_id); ?> " >
                        <span class="c-faqs__question-text">
                            <?php echo ($item['heading']); ?>
                        </span>
                        <span class="c-faqs__question-icon c-icn--plus" aria-hidden="true" >
                        </span>
                    </button>
                    <div id="<?php echo esc_attr($answer_id); ?>
                        " class="c-faqs__answer" role="region" aria-labelledby="
                        <?php echo esc_attr($question_id); ?>
                        " aria-hidden="true" >
                        <?php echo wp_kses_post($item['description']); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>