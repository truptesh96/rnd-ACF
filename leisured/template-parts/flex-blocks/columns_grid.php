<?php require(dirname(__DIR__) . '/common/common-section_settings.php'); ?>

<?php
    /*
     * Columns Grid — CSS Grid driven by a few inline variables (styles: assets/css/blocks/columns_grid.css).
     *
     * Grid Layout:
     *  - equal  : Columns (desktop ≥ 1280px) + Mobile Columns (< 992px). Tablet (992–1279px) is
     *             calculated: ~¾ of desktop, never below mobile (4→3, 3→3, 6→5, 2→2).
     *  - fit    : as many columns as fit, each at least Min Card Width — responsive with no breakpoints.
     *  - custom : Column Widths is a grid-template-columns value ("1fr 2fr", "300px 1fr"),
     *             used from 992px; below that the columns stack.
     * Columns Gap / Rows Gap: horizontal / vertical space between columns (any CSS length).
     */
    $grid_clean        = function ( $value ) {
        return trim( str_replace( [ '{', '}', ';', '<', '>', '"' ], '', (string) $value ) );
    };
    $grid_layout       = get_sub_field('grid_layout') ?: 'equal';
    $column_card_class = get_sub_field('column_card_class');
    $grid_vars         = [];

    if ( ( $gap = $grid_clean( get_sub_field('columns_gap') ) ) !== '' ) {
        $grid_vars[] = '--grid-col-gap:' . $gap;
    }
    if ( ( $gap = $grid_clean( get_sub_field('rows_gap') ) ) !== '' ) {
        $grid_vars[] = '--grid-row-gap:' . $gap;
    }

    if ( $grid_layout === 'fit' ) {
        $grid_vars[] = '--grid-min:' . ( $grid_clean( get_sub_field('min_column_width') ) ?: '280px' );
    } elseif ( $grid_layout === 'custom' && ( $template = $grid_clean( get_sub_field('column_widths') ) ) !== '' ) {
        $grid_vars[] = '--grid-tpl:' . $template;
    } else {
        $grid_layout = 'equal';
        $desktop     = max( 1, min( 6, (int) get_sub_field('columns_count') ?: 3 ) );
        $mobile      = max( 1, min( $desktop, (int) get_sub_field('columns_count_mobile') ?: 1 ) );
        $tablet      = max( $mobile, min( $desktop, (int) ceil( $desktop * 0.75 ) ) );
        $grid_vars[] = '--cols-m:' . $mobile;
        $grid_vars[] = '--cols-t:' . $tablet;
        $grid_vars[] = '--cols-d:' . $desktop;
    }
?>

<?php if(have_rows('columns')) :  ?>

<section id="<?php echo esc_attr( $sec_id ); ?>" class="o-flex c-grid c-grid--<?php echo esc_attr( $grid_layout ); ?> <?php echo esc_attr($sec_classes); ?>">
    <div class="o-wrapper c-grid__items wid-100" style="<?php echo esc_attr( implode( ';', $grid_vars ) ); ?>">
        <?php while(have_rows('columns')) : the_row();
            $column_content = get_sub_field('column_content');
        ?>
        <?php if($column_content) : ?>
        <div class="c-grid__col <?php echo esc_attr($column_card_class); ?>">
            <?php echo $column_content; ?>
        </div>
        <?php endif; endwhile; ?>
    </div>
</section>

<?php endif; ?>
