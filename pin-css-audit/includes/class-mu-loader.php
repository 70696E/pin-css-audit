<?php
/**
 * Optional must-use loader management.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class MU_Loader {
	private const FILENAME = 'pin-css-audit-loader.php';
	private const MARKER   = 'PIN CSS Audit loader';

	public function register(): void {
		add_action( 'admin_post_pin_css_audit_install_mu', array( $this, 'install' ) );
		add_action( 'admin_post_pin_css_audit_remove_mu', array( $this, 'remove' ) );
	}

	public static function path(): string {
		return trailingslashit( WPMU_PLUGIN_DIR ) . self::FILENAME;
	}

	public static function status(): string {
		if ( ! file_exists( self::path() ) ) {
			return 'absent';
		}
		if ( ! is_readable( self::path() ) ) {
			return 'conflict';
		}
		$content = file_get_contents( self::path() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local known file, read only.
		return is_string( $content ) && str_contains( $content, self::MARKER ) ? 'installed' : 'conflict';
	}

	public function install(): void {
		$this->authorize( 'pin_css_audit_install_mu' );
		if ( 'conflict' === self::status() ) {
			$this->redirect( 'mu_conflict' );
		}

		if ( ! $this->filesystem_ready() ) {
			$this->redirect( 'filesystem' );
		}

		global $wp_filesystem;
		if ( ! $wp_filesystem->is_dir( WPMU_PLUGIN_DIR ) && ! wp_mkdir_p( WPMU_PLUGIN_DIR ) ) {
			$this->redirect( 'filesystem' );
		}

		$plugin_directory = basename( dirname( PIN_CSS_AUDIT_FILE ) );
		$content          = "<?php\n/**\n * Plugin Name: PIN CSS Audit loader\n * Description: Carica PIN CSS & Gutenberg Audit come must-use plugin.\n */\n\nif ( ! defined( 'ABSPATH' ) ) { exit; }\n\n\$pin_css_audit_plugin = WP_PLUGIN_DIR . '/" . addslashes( $plugin_directory ) . "/pin-css-audit.php';\nif ( file_exists( \$pin_css_audit_plugin ) ) {\n\trequire_once \$pin_css_audit_plugin;\n}\n";

		$result = $wp_filesystem->put_contents( self::path(), $content, FS_CHMOD_FILE );
		$this->redirect( $result ? 'mu_installed' : 'filesystem' );
	}

	public function remove(): void {
		$this->authorize( 'pin_css_audit_remove_mu' );
		if ( 'installed' !== self::status() ) {
			$this->redirect( 'mu_conflict' );
		}
		if ( ! $this->filesystem_ready() ) {
			$this->redirect( 'filesystem' );
		}

		global $wp_filesystem;
		$result = $wp_filesystem->delete( self::path(), false, 'f' );
		$this->redirect( $result ? 'mu_removed' : 'filesystem' );
	}

	private function authorize( string $action ): void {
		if ( ! current_user_can( 'activate_plugins' ) || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Non hai i permessi necessari.', 'pin-css-audit' ) );
		}
		check_admin_referer( $action );
	}

	private function filesystem_ready(): bool {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		return WP_Filesystem();
	}

	private function redirect( string $notice ): void {
		wp_safe_redirect( add_query_arg( array( 'page' => 'pin-css-audit', 'tab' => 'settings', 'pin_notice' => $notice ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
