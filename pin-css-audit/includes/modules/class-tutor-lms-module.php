<?php
/**
 * Tutor LMS diagnostic module.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class Tutor_LMS_Module implements Module_Interface {
	public function id(): string {
		return 'tutor-lms';
	}

	public function label(): string {
		return __( 'Tutor LMS e Tutor LMS Pro', 'pin-css-audit' );
	}

	public function is_detected(): bool {
		return $this->tutor()['active'] || $this->tutor_pro()['active'];
	}

	/** @return array<string, mixed> */
	public function collect(): array {
		$post_type = get_post_type( Environment::current_post_id() );

		return array(
			'tutor_lms'     => $this->tutor(),
			'tutor_lms_pro' => $this->tutor_pro(),
			'post_type'     => $post_type ?: '',
			'note'          => __( 'Tutor LMS usa viste differenti per corso, lezione, quiz e dashboard: ogni contesto va fotografato separatamente.', 'pin-css-audit' ),
		);
	}

	/** @return array{active: bool, version: string, file: string} */
	private function tutor(): array {
		return Environment::plugin( array( 'tutor/tutor.php' ) );
	}

	/** @return array{active: bool, version: string, file: string} */
	private function tutor_pro(): array {
		return Environment::plugin( array( 'tutor-pro/tutor-pro.php', 'tutor-lms-pro/tutor-lms-pro.php' ) );
	}
}
