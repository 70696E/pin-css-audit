<?php
/**
 * Plugin settings.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class Settings {
	public const OPTION = 'pin_css_audit_settings';

	/** @return array<string, mixed> */
	public static function defaults(): array {
		return array(
			'display_mode'       => 'overlay',
			'asset_mode'         => 'external',
		'guest_enabled'      => false,
		'guest_keyword_hash' => '',
		'ip_whitelist'       => array(),
		'include_registered' => false,
		'retain_data'        => true,
		'settings_saved_at'  => '',
		'settings_saved_by'  => 0,
	);
	}

	public static function activate(): void {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults(), '', false );
		}
	}

	/** @return array<string, mixed> */
	public static function get_all(): array {
		$value = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $value ) ? $value : array(), self::defaults() );
	}

	/** @return mixed */
	public static function get( string $key ) {
		$settings = self::get_all();
		return $settings[ $key ] ?? null;
	}

	/** @param mixed $input */
	public static function sanitize( $input ): array {
		$current = self::get_all();
		$input   = is_array( $input ) ? $input : array();
		$mode    = isset( $input['display_mode'] ) ? sanitize_key( (string) $input['display_mode'] ) : 'overlay';
		$asset_mode = isset( $input['asset_mode'] ) ? sanitize_key( (string) $input['asset_mode'] ) : 'external';
		$raw_ips = isset( $input['ip_whitelist'] ) ? (string) $input['ip_whitelist'] : '';
		$ips     = preg_split( '/[\s,;]+/', $raw_ips, -1, PREG_SPLIT_NO_EMPTY ) ?: array();
		$valid   = array();
		$invalid = array();

		foreach ( $ips as $ip ) {
			$ip = trim( $ip );
			if ( false !== filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				$valid[] = $ip;
			} else {
				$invalid[] = $ip;
			}
		}

		if ( ! empty( $invalid ) ) {
			add_settings_error(
				self::OPTION,
				'pin_css_audit_invalid_ip',
				sprintf(
					/* translators: %s: invalid IP values. */
					__( 'Questi valori non sono IP validi e non sono stati salvati: %s', 'pin-css-audit' ),
					implode( ', ', $invalid )
				),
				'warning'
			);
		}

		$keyword_hash = (string) $current['guest_keyword_hash'];
		$keyword      = isset( $input['guest_keyword'] ) ? trim( (string) $input['guest_keyword'] ) : '';

		if ( ! empty( $input['clear_guest_keyword'] ) ) {
			$keyword_hash = '';
		} elseif ( '' !== $keyword ) {
			$keyword_hash = wp_hash_password( $keyword );
		}

		if ( ! empty( $input['guest_enabled'] ) && '' === $keyword_hash ) {
			add_settings_error(
				self::OPTION,
				'pin_css_audit_missing_keyword',
				__( 'L’accesso guest risulta selezionato, ma non è presente alcuna parola chiave: le richieste guest resteranno bloccate.', 'pin-css-audit' ),
				'warning'
			);
		}

		return array(
			'display_mode'       => in_array( $mode, array( 'overlay', 'bottom' ), true ) ? $mode : 'overlay',
			'asset_mode'         => in_array( $asset_mode, array( 'external', 'inline' ), true ) ? $asset_mode : 'external',
			'guest_enabled'      => ! empty( $input['guest_enabled'] ),
			'guest_keyword_hash' => $keyword_hash,
			'ip_whitelist'       => array_values( array_unique( $valid ) ),
			'include_registered' => ! empty( $input['include_registered'] ),
			'retain_data'        => ! empty( $input['retain_data'] ),
			'settings_saved_at'  => current_time( 'mysql' ),
			'settings_saved_by'  => get_current_user_id(),
		);
	}
}
