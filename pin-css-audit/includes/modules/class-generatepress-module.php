<?php
/**
 * GeneratePress and GenerateBlocks diagnostic module.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class GeneratePress_Module implements Module_Interface {
	public function id(): string {
		return 'generatepress';
	}

	public function label(): string {
		return __( 'GeneratePress e GenerateBlocks', 'pin-css-audit' );
	}

	public function is_detected(): bool {
		$theme = wp_get_theme();
		return 'generatepress' === $theme->get_stylesheet() || 'generatepress' === $theme->get_template() || $this->generateblocks()['active'];
	}

	/** @return array<string, mixed> */
	public function collect(): array {
		$theme = wp_get_theme();

		return array(
			'generatepress_theme' => 'generatepress' === $theme->get_template(),
			'generatepress_child' => 'generatepress' === $theme->get_template() && 'generatepress' !== $theme->get_stylesheet(),
			'gp_premium'          => Environment::plugin( array( 'gp-premium/gp-premium.php' ) ),
			'generateblocks'      => $this->generateblocks(),
			'note'                => __( 'Confrontare container, larghezze, spaziature e tipografia del Customizer con i valori osservati nell’editor.', 'pin-css-audit' ),
		);
	}

	/** @return array{active: bool, version: string, file: string} */
	private function generateblocks(): array {
		return Environment::plugin( array( 'generateblocks/plugin.php', 'generateblocks/generate-blocks.php' ) );
	}
}

