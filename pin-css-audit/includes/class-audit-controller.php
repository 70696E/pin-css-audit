<?php
/**
 * Hooks audit collection into frontend and block editor requests.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

use WP_Admin_Bar;

final class Audit_Controller {
	private Access $access;
	private Collector $collector;
	private Renderer $renderer;
	private bool $rendered = false;

	public function __construct( Access $access, Collector $collector, Renderer $renderer ) {
		$this->access    = $access;
		$this->collector = $collector;
		$this->renderer  = $renderer;
	}

	public function register(): void {
		add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 100 );
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend_assets' ), 999 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_assets' ), 999 );
		add_action( 'wp_footer', array( $this, 'render_frontend' ), 9999 );
		add_action( 'admin_footer', array( $this, 'render_editor' ), 9999 );
		add_action( 'send_headers', array( $this, 'privacy_headers' ) );
	}

	public function frontend_assets(): void {
		if ( $this->access->can_audit() && 'external' === Settings::get( 'asset_mode' ) ) {
			$this->enqueue_assets();
		}
	}

	public function editor_assets(): void {
		if ( $this->access->can_audit() && 'external' === Settings::get( 'asset_mode' ) ) {
			$this->enqueue_assets();
		}
	}

	private function enqueue_assets(): void {
		wp_enqueue_style( 'pin-css-audit-overlay', PIN_CSS_AUDIT_URL . 'assets/css/audit.css', array(), PIN_CSS_AUDIT_VERSION );
		wp_enqueue_script( 'pin-css-audit-runtime', PIN_CSS_AUDIT_URL . 'assets/js/audit.js', array(), PIN_CSS_AUDIT_VERSION, true );
	}

	public function admin_bar( WP_Admin_Bar $bar ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$active = $this->access->can_audit();
		$url    = $active ? remove_query_arg( Access::query_args() ) : $this->access->current_url_with_trigger();
		$bar->add_node(
			array(
				'id'    => 'pin-css-audit',
				'title' => $active ? __( 'PIN CSS Audit: attivo', 'pin-css-audit' ) : __( 'PIN CSS Audit', 'pin-css-audit' ),
				'href'  => esc_url( $url ),
				'meta'  => array( 'title' => $active ? __( 'Disattiva audit', 'pin-css-audit' ) : __( 'Attiva audit', 'pin-css-audit' ) ),
			)
		);
	}

	public function render_frontend(): void {
		if ( ! is_admin() && $this->access->can_audit() ) {
			$this->render( 'frontend' );
		}
	}

	public function render_editor(): void {
		if ( $this->is_block_editor_screen() && $this->access->can_audit() ) {
			$this->render( 'editor' );
		}
	}

	private function render( string $context ): void {
		if ( $this->rendered ) {
			return;
		}
		$this->rendered = true;
		$this->renderer->render( $this->collector->collect( $context ) );
	}

	private function is_block_editor_screen(): bool {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}
		$screen = get_current_screen();
		return $screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor();
	}

	public function privacy_headers(): void {
		if ( ! $this->access->can_audit() ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow, noarchive', true );
		header( 'Referrer-Policy: no-referrer', true );
	}
}
