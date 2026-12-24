<?php
defined( 'ABSPATH' ) || exit;

/**
 * Runs the sphere's output code. If anything in it fails, the sphere is left
 * out, the rest of the page still loads, and the site owner gets an email.
 */
function jbs3d_safe( callable $work ) {
	$level = ob_get_level();
	try {
		return (string) $work();
	} catch ( \Throwable $e ) {
		while ( ob_get_level() > $level ) {
			ob_end_clean();
		}
		jbs3d_report( $e );
		return '';
	}
}

/** Where alerts go: the address in the settings, or the site's admin email. */
function jbs3d_alert_address() {
	$saved = get_option( 'jbs3d_options', array() );
	$email = is_array( $saved ) ? (string) ( $saved['email'] ?? '' ) : '';
	return '' !== $email ? $email : (string) get_option( 'admin_email' );
}

/** Logs the error and emails it, at most once a day. */
function jbs3d_report( \Throwable $e ) {
	try {
		$detail = $e->getMessage() . ' (' . basename( $e->getFile() ) . ' line ' . $e->getLine() . ')';
		error_log( 'Sphere 3D: ' . $detail ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		if ( get_transient( 'jbs3d_alerted' ) ) {
			return;
		}
		set_transient( 'jbs3d_alerted', 1, DAY_IN_SECONDS );
		wp_mail(
			jbs3d_alert_address(),
			'Sphere 3D error on ' . home_url(),
			"Sphere 3D hit an error and was hidden. The rest of the page still loads.\n\n" .
			'Site: ' . home_url() . "\n" .
			'Error: ' . $detail . "\n" .
			'PHP ' . PHP_VERSION . ', WordPress ' . get_bloginfo( 'version' ) . ', Sphere 3D ' . JBS3D_VERSION . "\n\n" .
			'You will get at most one of these emails a day.'
		);
	} catch ( \Throwable $ignored ) {
		return; // Reporting must never cause a second error.
	}
}

add_action( 'admin_post_jbs3d_test_alert', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'jbs3d_test_alert' );
	$sent = wp_mail( jbs3d_alert_address(), 'Sphere 3D test alert from ' . home_url(), 'This is a test. Error alerts from Sphere 3D will arrive at this address.' );
	wp_safe_redirect( admin_url( 'options-general.php?page=sphere-3d&jbs3d_test=' . ( $sent ? '1' : '0' ) ) );
	exit;
} );
