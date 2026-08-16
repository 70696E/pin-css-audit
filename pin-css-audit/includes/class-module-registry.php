<?php
/**
 * Registry for optional integration modules.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class Module_Registry {
	/** @var array<string, Module_Interface> */
	private array $modules = array();

	public function register( Module_Interface $module ): void {
		$this->modules[ $module->id() ] = $module;
	}

	/** @return array<string, Module_Interface> */
	public function all(): array {
		return $this->modules;
	}

	/** @return array<int, array<string, mixed>> */
	public function collect(): array {
		$data = array();

		foreach ( $this->modules as $module ) {
			$data[] = array(
				'id'       => $module->id(),
				'label'    => $module->label(),
				'detected' => $module->is_detected(),
				'data'     => $module->collect(),
			);
		}

		return $data;
	}
}

