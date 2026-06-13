<?php
if ( ! defined('ABSPATH') ) {
    exit;
}

global $chips_count;
$chips_count++;

if ( ! function_exists( 'flrt_get_group_remove_link' ) ) :
function flrt_get_group_remove_link( array $group_chips ): string {
    if ( count( $group_chips ) === 1 ) {
        return $group_chips[0]['link'];
    }

    $link1 = $group_chips[0]['link'];
    $link2 = $group_chips[1]['link'];

    parse_str( parse_url( $link1, PHP_URL_QUERY ) ?? '', $params1 );
    parse_str( parse_url( $link2, PHP_URL_QUERY ) ?? '', $params2 );

    $filter_keys = array_unique( array_merge(
        array_keys( array_diff_assoc( $params1, $params2 ) ),
        array_keys( array_diff_assoc( $params2, $params1 ) )
    ) );

    if ( ! empty( $filter_keys ) ) {
        foreach ( $filter_keys as $key ) {
            unset( $params1[ $key ] );
        }
        $base  = strtok( $link1, '?' );
        $query = http_build_query( $params1 );
        return $query ? $base . '?' . $query : $base;
    }

    $common = null;
    foreach ( $group_chips as $chip ) {
        $path     = parse_url( $chip['link'], PHP_URL_PATH ) ?? '';
        $segments = array_values( array_filter( explode( '/', $path ) ) );
        $common   = $common === null ? $segments : array_values( array_intersect( $common, $segments ) );
    }

    $parsed = parse_url( $link1 );
    $origin = ( $parsed['scheme'] ?? 'http' ) . '://' . ( $parsed['host'] ?? '' );
    $origin .= isset( $parsed['port'] ) ? ':' . $parsed['port'] : '';
    $query  = isset( $parsed['query'] ) ? '?' . $parsed['query'] : '';

    return $origin . '/' . implode( '/', $common ?? [] ) . '/' . $query;
}
endif;

$chips_labeled_filters = [
    'pa_shyryna' => [ 'label' => 'ширина',       'unit' => 'мм' ],
    'pa_vysota'  => [ 'label' => 'висота тумби', 'unit' => 'мм' ],
    'pa_hlybyna' => [ 'label' => 'глибина',      'unit' => 'мм' ],
];

$reset_chip   = null;
$filter_chips = [];

if ( $chips ) {
    foreach ( $chips as $chip ) {
        if ( $chip['class'] === 'wpc-chip-reset-all' ) {
            $reset_chip = $chip;
            continue;
        }

        $first_class = $chip['class'] ?? '';
        preg_match( '/^wpc-chip-(.+)-[^-]+$/', $first_class, $m );
        $e_name = $m[1] ?? '';

        if ( isset( $chips_labeled_filters[ $e_name ] ) ) {
            $label                    = $chip['label'] ?? '';
            $filter_chips[ $label ][] = $chip;
        } else {
            $filter_chips[] = [ $chip ];
        }
    }
}

$has_chips = $reset_chip || ! empty( $filter_chips );
?>
<ul class="wpc-filter-chips-list wpc-filter-chips-<?php echo esc_attr( $setid . '-' . $chips_count ); ?> wpc-filter-chips-<?php echo esc_attr( $setid ); ?><?php if ( ! $has_chips ) { echo ' wpc-empty-chips-container'; } ?>"
    data-set="<?php echo esc_attr( $setid ); ?>"
    data-setcount="<?php echo esc_attr( $setid . '-' . $chips_count ); ?>">

    <?php if ( $reset_chip ) : ?>
    <li class="wpc-filter-chip wpc-chip-reset-all">
        <a href="<?php echo esc_url( $reset_chip['link'] ); ?>">
            <span class="wpc-chip-content">
                <span class="wpc-filter-chip-name"><?php echo esc_html( $reset_chip['name'] ); ?></span>
                <span class="wpc-chip-remove-icon">&#215;</span>
            </span>
        </a>
    </li>
    <?php endif; ?>

    <?php foreach ( $filter_chips as $label => $group ) :
        $values      = array_map( fn( $c ) => $c['name'], $group );
        $remove_link = flrt_get_group_remove_link( $group );

        $first_class  = $group[0]['class'] ?? '';
        preg_match( '/^wpc-chip-(.+)-[^-]+$/', $first_class, $m );
        $e_name       = $m[1] ?? '';
        $e_name_class = $e_name ? 'wpc-chip-group-' . $e_name : 'wpc-chip-group';
        $filter_config = $chips_labeled_filters[ $e_name ] ?? null;
        $custom_label  = $filter_config['label'] ?? null;
        $custom_unit   = $filter_config['unit']  ?? null;
        $show_label    = $custom_label !== null;
    ?>
        <li class="wpc-filter-chip wpc-filter-chip--group <?php echo esc_attr( $e_name_class ); ?>">
            <a href="<?php echo esc_url( $remove_link ); ?>"
               title="<?php echo esc_attr( sprintf( __( 'Remove %s from results', 'filter-everything' ), '&laquo;' . $label . ': ' . implode( ', ', $values ) . '&raquo;' ) ); ?>">
                <span class="wpc-chip-content">
                    <span class="wpc-filter-chip-name">
                        <?php if ( $show_label ) : ?>
                            <span class="wpc-chip-label"><?php echo esc_html( $custom_label ); ?>: </span>
                        <?php endif; ?>
                        <span class="wpc-chip-values"><?php echo esc_html( implode( ', ', $values ) ); ?><?php if ( $custom_unit ) : ?> <span class="wpc-chip-unit"><?php echo esc_html( $custom_unit ); ?></span><?php endif; ?></span>
                    </span>
                    <span class="wpc-chip-remove-icon">&#215;</span>
                </span>
            </a>
        </li>
    <?php endforeach; ?>

</ul>
