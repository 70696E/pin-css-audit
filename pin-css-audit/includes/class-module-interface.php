<?php
/**
 * Diagnostic module contract.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

interface Module_Interface {
	public function id(): string;

	public function label(): string;

	public function is_detected(): bool;

	/** @return array<string, mixed> */
	public function collect(): array;
}

