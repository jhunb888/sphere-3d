<?php
defined( 'ABSPATH' ) || exit;

/** Turns "Label | link | image URL" lines into items. */
function jbs3d_parse_lines( $text ) {
	$items = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$parts = array_pad( array_map( 'trim', explode( '|', $line, 3 ) ), 3, '' );
		if ( '' === $parts[0] && '' === $parts[2] ) {
			continue;
		}
		// "Label | image address" is a logo without a link.
		if ( '' === $parts[2] && preg_match( '/\.(png|jpe?g|gif|webp|avif|svg)(\?\S*)?$/i', $parts[1] ) ) {
			$parts[2] = $parts[1];
			$parts[1] = '';
		}
		$items[] = array(
			'label' => sanitize_text_field( $parts[0] ),
			'url'   => $parts[1],
			'image' => $parts[2],
		);
	}
	return array_slice( $items, 0, JBS3D_MAX_ITEMS );
}

/** The list from the settings page, or a sample so a new sphere is not empty. */
function jbs3d_saved_items() {
	$items = jbs3d_parse_lines( get_option( 'jbs3d_items', '' ) );
	return $items ? $items : jbs3d_parse_lines( JBS3D_SAMPLE );
}

/**
 * Prints the items as a normal list of links. The script then places them on a
 * sphere; without JavaScript visitors and search engines still get the list.
 *
 * Each item: label, url, image, new_tab, and icon (HTML produced by Elementor's
 * own icon renderer only, never typed in by a user).
 */
function jbs3d_render( array $items, array $args = array() ) {
	if ( ! $items ) {
		return '';
	}
	wp_enqueue_style( 'sphere-3d' );
	wp_enqueue_script( 'sphere-3d' );

	// Anything not set on this sphere comes from the settings page.
	$saved = jbs3d_options();
	foreach ( array( 'size', 'speed', 'color', 'text', 'bg', 'logobg' ) as $key ) {
		if ( '' === (string) ( $args[ $key ] ?? '' ) ) {
			$args[ $key ] = $saved[ $key ];
		}
	}
	$count = (int) ( $args['count'] ?? 0 );
	$count = $count > 0 ? min( $count, JBS3D_MAX_ITEMS ) : JBS3D_MAX_ITEMS;

	$size  = max( 160, min( 900, (int) $args['size'] ) );
	$speed = in_array( $args['speed'], array( 'off', 'slow', 'normal', 'fast' ), true ) ? $args['speed'] : 'normal';
	$color = sanitize_hex_color( $args['color'] );
	$text  = (int) $args['text'];
	$style = '--jbs3d-size:' . $size . 'px;' . ( $color ? '--jbs3d-color:' . $color . ';' : '' )
		. ( $text > 0 ? '--jbs3d-text:' . max( 10, min( 48, $text ) ) . 'px;' : '' );
	// "clear" is not a color, so it gives no background even when one is saved.
	$bg = sanitize_hex_color( $args['bg'] );
	if ( $bg ) {
		$style .= '--jbs3d-bg:' . $bg . ';';
	}
	$classes = 'jbs3d' . ( $bg ? ' jbs3d--boxed' : '' ) . ( 'yes' === $args['logobg'] ? ' jbs3d--logobg' : '' );
	$tints = array( '#4285F4', '#DB4437', '#C98A00', '#0F9D58', '#8E44D6', '#D9541E' );

	$html = '';
	foreach ( array_slice( array_values( $items ), 0, $count ) as $i => $item ) {
		$label = (string) ( $item['label'] ?? '' );
		$class = 'jbs3d__item';
		if ( ! empty( $item['icon'] ) ) {
			$face = '<span class="jbs3d__icon" aria-hidden="true">' . $item['icon'] . '</span><span class="jbs3d__sr">' . esc_html( $label ) . '</span>';
		} elseif ( ! empty( $item['image'] ) && esc_url( $item['image'] ) ) {
			$face = '<img src="' . esc_url( $item['image'] ) . '" alt="' . esc_attr( $label ) . '" loading="lazy">';
		} else {
			$face = esc_html( $label );
			if ( mb_strlen( $label ) <= 2 ) {
				$class .= ' jbs3d__item--letter';
			}
		}

		$url = esc_url( $item['url'] ?? '' );
		if ( $url ) {
			$target = empty( $item['new_tab'] ) ? '' : ' target="_blank" rel="noopener"';
			$face   = '<a href="' . $url . '"' . $target . '>' . $face . '</a>';
		} else {
			$face = '<span>' . $face . '</span>';
		}
		$html .= '<li class="' . $class . '" style="--jbs3d-tint:' . $tints[ $i % count( $tints ) ] . '">' . $face . '</li>';
	}

	return '<div class="' . $classes . '" data-speed="' . esc_attr( $speed ) . '" style="' . esc_attr( $style ) . '">'
		. '<ul class="jbs3d__list" aria-label="' . esc_attr( $args['label'] ?? 'Sphere' ) . '">' . $html . '</ul></div>';
}
