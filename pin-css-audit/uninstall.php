<?php
/**
 * Uninstall routine.
 *
 * @package PIN_CSS_Audit
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$pin_css_audit_settings = get_option( 'pin_css_audit_settings', array() );
if ( empty( $pin_css_audit_settings['retain_data'] ) ) {
	delete_option( 'pin_css_audit_settings' );
	delete_option( 'pin_css_audit_elementor_scan' );
}

