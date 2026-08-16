<?php
/**
 * Elementor diagnostic module.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class Elementor_Module implements Module_Interface {
	public const SCAN_OPTION = 'pin_css_audit_elementor_scan';

	public function id(): string {
		return 'elementor';
	}

	public function label(): string {
		return __( 'Elementor e Elementor Pro', 'pin-css-audit' );
	}

	public function is_detected(): bool {
		return $this->elementor()['active'] || $this->elementor_pro()['active'];
	}

	/** @return array<string, mixed> */
	public function collect(): array {
		$post_id = Environment::current_post_id();

		return array(
			'elementor'          => $this->elementor(),
			'elementor_pro'      => $this->elementor_pro(),
			'current_post_id'    => $post_id,
			'current_post_built' => $post_id > 0 && 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true ),
			'document_type'      => $post_id > 0 ? (string) get_post_meta( $post_id, '_elementor_template_type', true ) : '',
			'note'               => __( 'La presenza del plugin non prova che una pagina dipenda da Elementor: verificare metadati, template Theme Builder e asset effettivamente caricati.', 'pin-css-audit' ),
		);
	}

	/** @return array{active: bool, version: string, file: string} */
	private function elementor(): array {
		return Environment::plugin( array( 'elementor/elementor.php' ) );
	}

	/** @return array{active: bool, version: string, file: string} */
	private function elementor_pro(): array {
		return Environment::plugin( array( 'elementor-pro/elementor-pro.php' ) );
	}

	/** @return array<string, mixed> */
	public static function scan_site(): array {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.post_type, p.post_status, COUNT(DISTINCT p.ID) AS total
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
				WHERE pm.meta_key = %s AND pm.meta_value = %s
				GROUP BY p.post_type, p.post_status
				ORDER BY p.post_type, p.post_status",
				'_elementor_edit_mode',
				'builder'
			),
			ARRAY_A
		);

		$templates = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.meta_value AS template_type, p.post_status, COUNT(DISTINCT p.ID) AS total
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
				WHERE pm.meta_key = %s AND pm.meta_value <> ''
				GROUP BY pm.meta_value, p.post_status
				ORDER BY pm.meta_value, p.post_status",
				'_elementor_template_type'
			),
			ARRAY_A
		);

		$content_items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT p.ID AS id, p.post_title AS title, p.post_type, p.post_status
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
				WHERE pm.meta_key = %s AND pm.meta_value = %s
				ORDER BY p.post_type, p.post_title
				LIMIT %d",
				'_elementor_edit_mode',
				'builder',
				5000
			),
			ARRAY_A
		);

		$template_items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT p.ID AS id, p.post_title AS title, pm.meta_value AS template_type, p.post_status
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
				WHERE pm.meta_key = %s AND pm.meta_value <> ''
				ORDER BY pm.meta_value, p.post_title
				LIMIT %d",
				'_elementor_template_type',
				5000
			),
			ARRAY_A
		);

		foreach ( $template_items as &$template_item ) {
			$conditions                  = get_post_meta( (int) $template_item['id'], '_elementor_conditions', true );
			$template_item['conditions'] = is_array( $conditions ) ? wp_json_encode( $conditions, JSON_UNESCAPED_UNICODE ) : (string) $conditions;
		}
		unset( $template_item );

		$result = array(
			'scanned_at'    => current_time( 'mysql' ),
			'content'       => is_array( $rows ) ? $rows : array(),
			'templates'     => is_array( $templates ) ? $templates : array(),
			'content_items' => is_array( $content_items ) ? $content_items : array(),
			'template_items'=> is_array( $template_items ) ? $template_items : array(),
			'limit'         => 5000,
		);

		update_option( self::SCAN_OPTION, $result, false );
		return $result;
	}
}
