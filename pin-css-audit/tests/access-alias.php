<?php
/**
 * Verifies canonical and legacy guest query parameters.
 */

declare(strict_types=1);

$pin_test_option = array(
	'guest_enabled'      => true,
	'guest_keyword_hash' => password_hash( 'MIAKEY', PASSWORD_DEFAULT ),
	'ip_whitelist'       => array( '203.0.113.7' ),
);

function get_option( string $name, $default = false ) { global $pin_test_option; return $pin_test_option; }
function wp_parse_args( $args, $defaults = array() ): array { return array_merge( $defaults, $args ); }
function is_user_logged_in(): bool { return false; }
function current_user_can( string $capability ): bool { return false; }
function wp_unslash( $value ) { return $value; }
function wp_check_password( string $password, string $hash ): bool { return password_verify( $password, $hash ); }
function sanitize_text_field( string $value ): string { return $value; }

require dirname( __DIR__ ) . '/includes/class-settings.php';
require dirname( __DIR__ ) . '/includes/class-access.php';

$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
$access = new \PIN\CssAudit\Access();

$_GET = array( 'pin-css-audit' => 'MIAKEY' );
if ( ! $access->can_audit() ) {
	throw new RuntimeException( 'Canonical query parameter was rejected.' );
}

$_GET = array( 'pin_css_audit' => 'MIAKEY' );
if ( ! $access->can_audit() ) {
	throw new RuntimeException( 'Legacy query parameter was rejected.' );
}

$_GET = array( 'pin-css-audit' => 'WRONG' );
if ( $access->can_audit() ) {
	throw new RuntimeException( 'Invalid keyword was accepted.' );
}

echo "Guest access aliases test passed.\n";

