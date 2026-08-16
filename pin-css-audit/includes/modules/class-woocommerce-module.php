<?php
/**
 * WooCommerce diagnostic module.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class WooCommerce_Module implements Module_Interface {
	public function id(): string {
		return 'woocommerce';
	}

	public function label(): string {
		return __( 'WooCommerce', 'pin-css-audit' );
	}

	public function is_detected(): bool {
		return $this->plugin()['active'];
	}

	/** @return array<string, mixed> */
	public function collect(): array {
		$context = array();
		foreach ( array( 'is_woocommerce', 'is_shop', 'is_product', 'is_cart', 'is_checkout', 'is_account_page' ) as $function ) {
			$context[ $function ] = function_exists( $function ) ? (bool) $function() : false;
		}

		return array(
			'plugin'  => $this->plugin(),
			'context' => $context,
			'note'    => __( 'Gli asset WooCommerce possono essere condizionali: confrontare pagine negozio, prodotto, carrello, checkout e account separatamente.', 'pin-css-audit' ),
		);
	}

	/** @return array{active: bool, version: string, file: string} */
	private function plugin(): array {
		return Environment::plugin( array( 'woocommerce/woocommerce.php' ) );
	}
}

