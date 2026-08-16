<?php
/**
 * Plugin Name: PIN CSS Audit loader
 * Description: Carica PIN CSS & Gutenberg Audit come must-use plugin.
 *
 * Copiare questo file in wp-content/mu-plugins soltanto se l'installazione
 * automatica dalla pagina impostazioni non è disponibile.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pin_css_audit_plugin = WP_PLUGIN_DIR . '/pin-css-audit/pin-css-audit.php';
if ( file_exists( $pin_css_audit_plugin ) ) {
	require_once $pin_css_audit_plugin;
}

