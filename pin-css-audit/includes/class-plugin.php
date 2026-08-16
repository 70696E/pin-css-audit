<?php
/**
 * Plugin bootstrap.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class Plugin {
	private static bool $booted = false;

	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}

		self::$booted = true;

		load_plugin_textdomain( 'pin-css-audit', false, dirname( plugin_basename( PIN_CSS_AUDIT_FILE ) ) . '/languages' );

		$registry = new Module_Registry();
		$registry->register( new GeneratePress_Module() );
		$registry->register( new Elementor_Module() );
		$registry->register( new WooCommerce_Module() );
		$registry->register( new Tutor_LMS_Module() );

		/**
		 * Fires while diagnostic modules are being registered.
		 *
		 * Modules must implement Module_Interface. This filter deliberately runs
		 * after the bundled modules are registered so site-specific integrations
		 * can add or replace modules from a separate plugin.
		 *
		 * @param Module_Registry $registry Module registry.
		 */
		do_action( 'pin_css_audit_register_modules', $registry );

		$access    = new Access();
		$collector = new Collector( $registry );
		$renderer  = new Renderer();

		( new Audit_Controller( $access, $collector, $renderer ) )->register();

		if ( is_admin() ) {
			( new Admin( $registry ) )->register();
			( new MU_Loader() )->register();
		}
	}
}
