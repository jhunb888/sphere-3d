<?php
/**
 * Plugin Name:       Sphere 3D
 * Plugin URI:        https://jhunb.com/plugins/
 * Description:       A rotating 3D sphere of words, letters, images or icons. Shortcode [sphere3d] and an Elementor widget. Links stay in the page as real HTML.
 * Version:           2.4.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Jhun Barredo
 * Author URI:        https://jhunb.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sphere-3d
 *
 * Copyright (C) 2026 Jhun Barredo (https://jhunb.com/)
 */

defined( 'ABSPATH' ) || exit;

define( 'JBS3D_FILE', __FILE__ );
define( 'JBS3D_VERSION', '2.4.1' );
define( 'JBS3D_MAX_ITEMS', 100 );
define( 'JBS3D_SAMPLE', "WordPress\nSEO\nn8n\nZapier\nMake\nPHP\nElementor\nGA4\nSchema\nHubSpot" );

require __DIR__ . '/includes/failsafe.php';
require __DIR__ . '/includes/render.php';
require __DIR__ . '/includes/settings.php';

function jbs3d_register_assets() {
	wp_register_style( 'sphere-3d', plugins_url( 'assets/sphere.css', JBS3D_FILE ), array(), JBS3D_VERSION );
	wp_register_script( 'sphere-3d', plugins_url( 'assets/sphere.js', JBS3D_FILE ), array(), JBS3D_VERSION, true );
}
add_action( 'init', 'jbs3d_register_assets' );

/**
 * [sphere3d items="WordPress|https://wordpress.org;n8n;SEO" color="#222222" speed="slow" size="500" text="18" count="10"]
 * Anything left out comes from Settings > Sphere 3D.
 */
function jbs3d_shortcode( $atts ) {
	return jbs3d_safe( function () use ( $atts ) {
		return jbs3d_shortcode_output( $atts );
	} );
}

function jbs3d_shortcode_output( $atts ) {
	$atts = shortcode_atts(
		array(
			'items' => '',
			'size'  => '',
			'speed' => '',
			'color' => '',
			'text'  => '',
			'count' => '',
			'bg'     => '',
			'logobg' => '',
			'label' => 'Skills and tools',
		),
		$atts,
		'sphere3d'
	);
	if ( '' !== $atts['items'] ) {
		$items = jbs3d_parse_lines( str_replace( ';', "\n", $atts['items'] ) );
	} else {
		$items         = jbs3d_saved_items();
		$atts['count'] = '' !== $atts['count'] ? $atts['count'] : jbs3d_options()['count'];
	}
	return jbs3d_render( $items, $atts );
}
add_shortcode( 'sphere3d', 'jbs3d_shortcode' );

// Elementor calls this only when it is active, so the widget class is safe to load here.
add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
	require_once __DIR__ . '/includes/class-widget.php';
	$widgets_manager->register( new JBS3D_Widget() );
} );
