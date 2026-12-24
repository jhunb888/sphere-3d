<?php
defined( 'ABSPATH' ) || exit;

/** Saved look and behaviour, with defaults for anything not set. */
function jbs3d_options() {
	$saved = get_option( 'jbs3d_options', array() );
	return array_merge(
		array(
			'count' => '',
			'color' => '',
			'speed' => 'normal',
			'size'  => 400,
			'text'  => '',
			'bg'     => '',
			'logobg' => 'no',
			'email'  => '',
		),
		is_array( $saved ) ? $saved : array()
	);
}

function jbs3d_sanitize_options( $in ) {
	$in    = is_array( $in ) ? $in : array();
	$count = (int) ( $in['count'] ?? 0 );
	$text  = (int) ( $in['text'] ?? 0 );
	$speed = $in['speed'] ?? '';
	return array(
		'count' => $count > 0 ? min( JBS3D_MAX_ITEMS, $count ) : '',
		'color' => (string) sanitize_hex_color( $in['color'] ?? '' ),
		'speed' => in_array( $speed, array( 'off', 'slow', 'normal', 'fast' ), true ) ? $speed : 'normal',
		'size'  => max( 160, min( 900, (int) ( $in['size'] ?? 400 ) ?: 400 ) ),
		'text'  => $text > 0 ? max( 10, min( 48, $text ) ) : '',
		'bg'     => (string) sanitize_hex_color( $in['bg'] ?? '' ),
		'email'  => (string) sanitize_email( $in['email'] ?? '' ),
		'logobg' => ! empty( $in['logobg'] ) && 'no' !== $in['logobg'] ? 'yes' : 'no',
	);
}

add_action( 'admin_menu', function () {
	$hook = add_options_page( 'Sphere 3D', 'Sphere 3D', 'manage_options', 'sphere-3d', 'jbs3d_settings_page' );
	add_action( 'load-' . $hook, function () {
		add_action( 'admin_enqueue_scripts', function () {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wp-color-picker' );
			wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$("#jbs3d-color,#jbs3d-bg").wpColorPicker();});' );
		} );
	} );
} );

add_action( 'admin_init', function () {
	register_setting( 'jbs3d', 'jbs3d_items', array(
		'type'              => 'string',
		// Plain text only: no HTML can be saved.
		'sanitize_callback' => 'sanitize_textarea_field',
	) );
	register_setting( 'jbs3d', 'jbs3d_options', array(
		'type'              => 'array',
		'sanitize_callback' => 'jbs3d_sanitize_options',
	) );
} );

/** True for colours that need a dark background to be readable. */
function jbs3d_is_light( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) ) {
		return false;
	}
	return ( 299 * hexdec( substr( $hex, 0, 2 ) ) + 587 * hexdec( substr( $hex, 2, 2 ) ) + 114 * hexdec( substr( $hex, 4, 2 ) ) ) / 1000 > 160;
}

function jbs3d_settings_page() {
	$o     = jbs3d_options();
	$words = trim( (string) get_option( 'jbs3d_items', '' ) );
	$words = '' !== $words ? $words : JBS3D_SAMPLE;
	$total = count( jbs3d_parse_lines( $words ) );
	?>
	<div class="wrap">
		<h1>Sphere 3D</h1>
		<p class="description">Version <?php echo esc_html( JBS3D_VERSION ); ?> &middot; Created by <a href="https://jhunb.com/" target="_blank" rel="noopener">Jhun Barredo</a></p>
		<p>A rotating 3D sphere of your words, skills, tools or logos. Visitors can drag or swipe to turn it, and it pauses when they point at a word. The words stay in the page as normal text and links, so search engines can read them.</p>
		<h2>How to use it</h2>
		<ol>
			<li>Type your words below, <strong>one per line</strong>.</li>
			<li>Pick the color, speed and size, then click <strong>Save Changes</strong>. Check the preview at the bottom.</li>
			<li>Paste <code>[sphere3d]</code> into a page or post, or in Elementor drag the <strong>Sphere 3D</strong> widget onto the page.</li>
		</ol>
		<h2>Line format</h2>
		<p><code>Label | link | image address</code> &mdash; only the label is required.</p>
		<table class="widefat striped" style="max-width:760px">
			<thead><tr><th>You want</th><th>Type this</th></tr></thead>
			<tbody>
				<tr><td>A word</td><td><code>SEO</code></td></tr>
				<tr><td>A word that links</td><td><code>WordPress | https://wordpress.org</code></td></tr>
				<tr><td>A logo</td><td><code>GoHighLevel | https://example.com/logo.png</code></td></tr>
				<tr><td>A logo that links</td><td><code>GoHighLevel | https://example.com/page/ | https://example.com/logo.png</code></td></tr>
			</tbody>
		</table>
		<p class="description">A logo is shown instead of the word. The label still names it for screen readers. To get an image address, open <strong>Media</strong>, click the image and use <strong>Copy URL to clipboard</strong>.</p>
		<?php if ( isset( $_GET['jbs3d_test'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification -- display only. ?>
			<div class="notice notice-<?php echo '1' === $_GET['jbs3d_test'] ? 'success' : 'error'; // phpcs:ignore ?>"><p><?php echo '1' === $_GET['jbs3d_test'] ? 'Test email handed to your server. Check your inbox and spam folder.' : 'Your server could not send the email. An SMTP plugin usually fixes this.'; // phpcs:ignore ?></p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'jbs3d' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="jbs3d-items">Words</label></th>
					<td>
						<textarea id="jbs3d-items" name="jbs3d_items" rows="12" class="large-text code"><?php echo esc_textarea( $words ); ?></textarea>
						<p class="description">One per line, in the format <code>Label | link | image address</code> (examples above). You have <?php echo (int) $total; ?> now (up to <?php echo (int) JBS3D_MAX_ITEMS; ?>).</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="jbs3d-count">How many to show</label></th>
					<td><input id="jbs3d-count" type="number" min="1" max="<?php echo (int) JBS3D_MAX_ITEMS; ?>" name="jbs3d_options[count]" value="<?php echo esc_attr( $o['count'] ); ?>" class="small-text">
					<p class="description">Leave empty to show all. A number shows the first ones in your list.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="jbs3d-color">Text color</label></th>
					<td><input id="jbs3d-color" type="text" name="jbs3d_options[color]" value="<?php echo esc_attr( $o['color'] ); ?>">
					<p class="description">Leave empty to match your theme's text color.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="jbs3d-bg">Background color</label></th>
					<td><input id="jbs3d-bg" type="text" name="jbs3d_options[bg]" value="<?php echo esc_attr( $o['bg'] ); ?>">
					<p class="description">Leave empty for a clear background, so your page shows through and matches your theme. Use <strong>Clear</strong> in the color picker to empty it again.</p></td>
				</tr>
				<tr>
					<th scope="row">Logos</th>
					<td><label><input type="checkbox" name="jbs3d_options[logobg]" value="yes" <?php checked( $o['logobg'], 'yes' ); ?>> Put a white backing behind logos</label>
					<p class="description">Turn this on if a dark logo is hard to see on a dark page.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="jbs3d-speed">Speed</label></th>
					<td><select id="jbs3d-speed" name="jbs3d_options[speed]">
						<?php foreach ( array( 'off' => 'Still (drag to turn)', 'slow' => 'Slow', 'normal' => 'Normal', 'fast' => 'Fast' ) as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $o['speed'], $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select></td>
				</tr>
				<tr>
					<th scope="row"><label for="jbs3d-size">Sphere size (px)</label></th>
					<td><input id="jbs3d-size" type="number" min="160" max="900" name="jbs3d_options[size]" value="<?php echo esc_attr( $o['size'] ); ?>" class="small-text">
					<p class="description">The largest width. It shrinks to fit phones.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="jbs3d-text">Text size (px)</label></th>
					<td><input id="jbs3d-text" type="number" min="10" max="48" name="jbs3d_options[text]" value="<?php echo esc_attr( $o['text'] ); ?>" class="small-text">
					<p class="description">Leave empty to use your theme's size.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="jbs3d-email">Email error alerts to</label></th>
					<td><input id="jbs3d-email" type="email" name="jbs3d_options[email]" value="<?php echo esc_attr( $o['email'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
					<p class="description">If the sphere ever fails, it is hidden, your page still loads, and you get one email a day. Leave empty to use the site's admin email.
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=jbs3d_test_alert' ), 'jbs3d_test_alert' ) ); ?>">Send a test email</a> (save first if you changed the address).</p></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2>Preview</h2>
		<p>This shows your saved settings. Save to update it.</p>
		<div style="max-width:<?php echo (int) $o['size']; ?>px;padding:16px;border:1px solid #c3c4c7;background:<?php echo jbs3d_is_light( $o['color'] ) ? '#1d2327' : '#fff'; ?>;">
			<?php echo jbs3d_shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in jbs3d_render(). ?>
		</div>
		<p class="description">To change one sphere only: <code>[sphere3d items="SEO;n8n;PHP" color="#ffffff" speed="slow" size="500" text="18" count="10" bg="#111111" logobg="yes"]</code> Use <code>bg="clear"</code> for no background.</p>
	</div>
	<?php
}

add_filter( 'plugin_row_meta', function ( $meta, $file ) {
	if ( plugin_basename( JBS3D_FILE ) === $file ) {
		$meta[] = '<a href="' . esc_url( admin_url( 'options-general.php?page=sphere-3d' ) ) . '">How to use</a>';
	}
	return $meta;
}, 10, 2 );

add_filter( 'plugin_action_links_' . plugin_basename( JBS3D_FILE ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=sphere-3d' ) ) . '">Settings</a>' );
	return $links;
} );
