<?php
/**
 * Minimal bootstrap smoke test, runnable without WordPress.
 *
 * It verifies that every class file can be loaded and the plugin can register
 * its hooks without executing a real request.
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/wordpress-stub/' );

function plugin_dir_path( string $file ): string { return dirname( $file ) . '/'; }
function plugin_dir_url( string $file ): string { return 'https://example.test/wp-content/plugins/pin-css-audit/'; }
function plugin_basename( string $file ): string { return basename( dirname( $file ) ) . '/' . basename( $file ); }
function register_activation_hook( string $file, array $callback ): void {}
function add_action( string $hook, $callback, int $priority = 10 ): void {}
function load_plugin_textdomain( string $domain, bool $deprecated = false, string $path = '' ): bool { return true; }
function do_action( string $hook, ...$args ): void {}
function is_admin(): bool { return false; }

require dirname( __DIR__ ) . '/pin-css-audit.php';

\PIN\CssAudit\Plugin::boot();

if ( ! class_exists( \PIN\CssAudit\Collector::class ) || ! class_exists( \PIN\CssAudit\Elementor_Module::class ) ) {
	throw new RuntimeException( 'Expected plugin classes were not loaded.' );
}

echo "Bootstrap smoke test passed.\n";

