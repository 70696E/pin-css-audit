<?php
/**
 * Audit request authorization.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class Access {
	public const QUERY_ARG        = 'pin-css-audit';
	public const LEGACY_QUERY_ARG = 'pin_css_audit';

	/** @return array<int, string> */
	public static function query_args(): array {
		return array( self::QUERY_ARG, self::LEGACY_QUERY_ARG );
	}

	public function is_requested(): bool {
		foreach ( self::query_args() as $query_arg ) {
			if ( isset( $_GET[ $query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only diagnostic trigger.
				return true;
			}
		}
		return false;
	}

	public function can_audit(): bool {
		if ( ! $this->is_requested() ) {
			return false;
		}

		if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
			return true;
		}

		$settings = Settings::get_all();
		if ( empty( $settings['guest_enabled'] ) || empty( $settings['guest_keyword_hash'] ) ) {
			return false;
		}

		$keyword = $this->request_keyword();
		if ( '' === $keyword || ! wp_check_password( $keyword, (string) $settings['guest_keyword_hash'] ) ) {
			return false;
		}

		$whitelist = is_array( $settings['ip_whitelist'] ) ? $settings['ip_whitelist'] : array();
		if ( empty( $whitelist ) ) {
			return true;
		}

		return in_array( self::remote_ip(), $whitelist, true );
	}

	public function current_url_with_trigger(): string {
		$scheme = is_ssl() ? 'https://' : 'http://';
		$host   = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
		$url    = $scheme . $host . $uri;

		return add_query_arg( self::QUERY_ARG, '1', remove_query_arg( self::query_args(), $url ) );
	}

	public static function remote_ip(): string {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}

	private function request_keyword(): string {
		foreach ( self::query_args() as $query_arg ) {
			if ( isset( $_GET[ $query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Compared against a password hash, never rendered.
				return trim( wp_unslash( (string) $_GET[ $query_arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}
		return '';
	}
}
