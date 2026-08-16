<?php
/**
 * Plugin Name:       PIN CSS & Gutenberg Audit
 * Description:       Diagnostica didattica e read-only della coerenza CSS tra frontend, editor Gutenberg, temi e plugin.
 * Version:           0.1.6
 * Requires at least: 6.3
 * Requires PHP:      8.0
 * Author:            PIN
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pin-css-audit
 * Domain Path:       /languages
 */

declare(strict_types=1);

namespace PIN\CssAudit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PIN_CSS_AUDIT_VERSION', '0.1.6' );
define( 'PIN_CSS_AUDIT_FILE', __FILE__ );
define( 'PIN_CSS_AUDIT_DIR', plugin_dir_path( __FILE__ ) );
define( 'PIN_CSS_AUDIT_URL', plugin_dir_url( __FILE__ ) );

$pin_css_audit_files = array(
	'includes/class-settings.php',
	'includes/class-access.php',
	'includes/class-environment.php',
	'includes/class-module-interface.php',
	'includes/class-module-registry.php',
	'includes/modules/class-generatepress-module.php',
	'includes/modules/class-elementor-module.php',
	'includes/modules/class-woocommerce-module.php',
	'includes/modules/class-tutor-lms-module.php',
	'includes/class-collector.php',
	'includes/class-findings.php',
	'includes/class-renderer.php',
	'includes/class-audit-controller.php',
	'includes/class-mu-loader.php',
	'includes/class-admin.php',
	'includes/class-plugin.php',
);

foreach ( $pin_css_audit_files as $pin_css_audit_file ) {
	require_once PIN_CSS_AUDIT_DIR . $pin_css_audit_file;
}

register_activation_hook( __FILE__, array( Settings::class, 'activate' ) );
add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );
