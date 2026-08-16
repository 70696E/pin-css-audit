<?php
/**
 * Read-only environment helpers.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class Environment {
	public static function current_post_id(): int {
		$queried = (int) get_queried_object_id();
		if ( $queried > 0 ) {
			return $queried;
		}

		if ( isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only editor context detection.
			return absint( wp_unslash( $_GET['post'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		return 0;
	}

	/** @return array{active: bool, version: string, file: string} */
	public static function plugin( array $candidate_files ): array {
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		foreach ( $candidate_files as $candidate ) {
			if ( ! in_array( $candidate, $active, true ) ) {
				continue;
			}

			$path    = WP_PLUGIN_DIR . '/' . $candidate;
			$headers = file_exists( $path ) ? get_file_data( $path, array( 'Version' => 'Version' ), 'plugin' ) : array();

			return array(
				'active'  => true,
				'version' => isset( $headers['Version'] ) ? (string) $headers['Version'] : '',
				'file'    => $candidate,
			);
		}

		return array( 'active' => false, 'version' => '', 'file' => '' );
	}
}
