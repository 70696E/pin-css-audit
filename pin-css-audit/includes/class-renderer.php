<?php
/**
 * Frontend and editor report renderer.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class Renderer {
	/** @param array<string, mixed> $report */
	public function render( array $report ): void {
		$mode      = (string) Settings::get( 'display_mode' );
		$theme     = $report['theme'];
		$inline_assets = 'inline' === Settings::get( 'asset_mode' );
		$audit_css     = $inline_assets ? $this->asset_contents( 'assets/css/audit.css' ) : '';
		$audit_js      = $inline_assets ? $this->asset_contents( 'assets/js/audit.js' ) : '';
		?>
		<?php if ( '' !== $audit_css ) : ?><style id="pin-css-audit-inline-css"><?php echo $audit_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Versioned CSS shipped inside this plugin. ?></style><?php endif; ?>
		<button type="button" id="pin-css-audit-launcher" class="pin-css-audit-launcher" aria-controls="pin-css-audit-panel" aria-expanded="false">
			<span aria-hidden="true">CSS</span>
			<span class="screen-reader-text"><?php esc_html_e( 'Apri PIN CSS Audit', 'pin-css-audit' ); ?></span>
		</button>
		<aside id="pin-css-audit-panel" class="pin-css-audit-panel pin-css-audit-mode-<?php echo esc_attr( $mode ); ?>" aria-label="<?php esc_attr_e( 'PIN CSS Audit', 'pin-css-audit' ); ?>" hidden>
			<header class="pin-css-audit-header">
				<div>
					<strong>PIN CSS &amp; Gutenberg Audit</strong>
					<small><?php echo esc_html( ucfirst( (string) $report['context'] ) ); ?> · <?php echo esc_html( (string) $report['generated_at'] ); ?></small>
				</div>
				<div class="pin-css-audit-header-actions">
					<button type="button" data-pin-download-report><?php esc_html_e( 'JSON completo', 'pin-css-audit' ); ?></button>
					<button type="button" data-pin-close aria-label="<?php esc_attr_e( 'Chiudi', 'pin-css-audit' ); ?>">×</button>
				</div>
			</header>

			<div class="pin-css-audit-content">
				<section>
					<h2><?php esc_html_e( 'Lettura guidata', 'pin-css-audit' ); ?></h2>
					<p class="pin-css-audit-help"><?php esc_html_e( 'Un avviso segnala qualcosa da verificare, non un’autorizzazione a rimuovere CSS. Prima di intervenire confronta più pagine e controlla dipendenze e regressioni visive.', 'pin-css-audit' ); ?></p>
					<div class="pin-css-audit-findings">
						<?php foreach ( $report['findings'] as $finding ) : ?>
							<article class="pin-css-audit-finding is-<?php echo esc_attr( $finding['severity'] ); ?>">
								<h3><?php echo esc_html( $finding['title'] ); ?></h3>
								<p><b><?php esc_html_e( 'Osservazione:', 'pin-css-audit' ); ?></b> <?php echo esc_html( $finding['observation'] ); ?></p>
								<p><b><?php esc_html_e( 'Significato:', 'pin-css-audit' ); ?></b> <?php echo esc_html( $finding['meaning'] ); ?></p>
								<p><b><?php esc_html_e( 'Verifica consigliata:', 'pin-css-audit' ); ?></b> <?php echo esc_html( $finding['action'] ); ?></p>
							</article>
						<?php endforeach; ?>
					</div>
				</section>

				<section>
					<h2><?php esc_html_e( 'Tema e stili globali', 'pin-css-audit' ); ?></h2>
					<dl class="pin-css-audit-facts">
						<dt><?php esc_html_e( 'Tema attivo', 'pin-css-audit' ); ?></dt><dd><?php echo esc_html( $theme['name'] . ' ' . $theme['version'] ); ?></dd>
						<dt><?php esc_html_e( 'Parent', 'pin-css-audit' ); ?></dt><dd><?php echo esc_html( $theme['parent_name'] ?: '—' ); ?></dd>
						<dt>theme.json</dt><dd><?php echo $theme['has_theme_json'] ? esc_html__( 'Rilevato', 'pin-css-audit' ) : esc_html__( 'Non rilevato', 'pin-css-audit' ); ?></dd>
						<dt>editor-styles</dt><dd><?php echo $theme['features']['editor-styles'] ? esc_html__( 'Attivo', 'pin-css-audit' ) : esc_html__( 'Non dichiarato', 'pin-css-audit' ); ?></dd>
						<dt><?php esc_html_e( 'Global stylesheet', 'pin-css-audit' ); ?></dt><dd><?php echo esc_html( number_format_i18n( (int) ( $report['global_styles']['stylesheet_bytes'] ?? 0 ) ) ); ?> byte</dd>
						<?php if ( ! empty( $theme['directories'] ) ) : ?><dt><?php esc_html_e( 'Directory tema attivo', 'pin-css-audit' ); ?></dt><dd><code><?php echo esc_html( $theme['directories']['stylesheet'] ); ?></code></dd><dt><?php esc_html_e( 'Directory parent', 'pin-css-audit' ); ?></dt><dd><code><?php echo esc_html( $theme['directories']['template'] ); ?></code></dd><?php endif; ?>
					</dl>
					<h3><?php esc_html_e( 'File significativi del tema', 'pin-css-audit' ); ?></h3>
					<div class="pin-css-audit-table-wrap"><table id="pin-css-audit-theme-files"><thead><tr><th><?php esc_html_e( 'File', 'pin-css-audit' ); ?></th><th><?php esc_html_e( 'Tema attivo/child', 'pin-css-audit' ); ?></th><th><?php esc_html_e( 'Parent', 'pin-css-audit' ); ?></th></tr></thead><tbody><?php foreach ( $theme['files'] as $filename => $presence ) : ?><tr><td><code><?php echo esc_html( $filename ); ?></code></td><td><?php echo $presence['child'] ? esc_html__( 'Presente', 'pin-css-audit' ) : esc_html__( 'Assente', 'pin-css-audit' ); ?></td><td><?php echo $presence['parent'] ? esc_html__( 'Presente', 'pin-css-audit' ) : esc_html__( 'Assente', 'pin-css-audit' ); ?></td></tr><?php endforeach; ?></tbody></table></div>
				</section>

				<section>
					<div class="pin-css-audit-section-heading">
						<h2><?php esc_html_e( 'Funzionalità e supporti Gutenberg', 'pin-css-audit' ); ?></h2>
						<div><button type="button" data-pin-export-table="pin-css-audit-features" data-format="csv">CSV</button> <button type="button" data-pin-export-table="pin-css-audit-features" data-format="json">JSON</button></div>
					</div>
					<p class="pin-css-audit-help"><?php esc_html_e( 'La colonna PHP mostra ciò che il tema dichiara con add_theme_support(). “Valore effettivo” mostra invece quanto risulta dalle impostazioni globali fuse. Attivo non garantisce parità visiva; non dichiarato via PHP non significa necessariamente assente.', 'pin-css-audit' ); ?></p>
					<div class="pin-css-audit-table-wrap">
						<table id="pin-css-audit-features">
							<thead><tr><th><?php esc_html_e( 'Funzionalità', 'pin-css-audit' ); ?></th><th>PHP</th><th><?php esc_html_e( 'Valore PHP registrato', 'pin-css-audit' ); ?></th><th><?php esc_html_e( 'Valore effettivo', 'pin-css-audit' ); ?></th><th><?php esc_html_e( 'Cosa significa', 'pin-css-audit' ); ?></th></tr></thead>
							<tbody><?php foreach ( $theme['feature_details'] as $feature ) : ?><tr><td><code><?php echo esc_html( $feature['feature'] ); ?></code></td><td><?php echo $feature['php_active'] ? esc_html__( 'Attivo', 'pin-css-audit' ) : esc_html__( 'Non dichiarato', 'pin-css-audit' ); ?></td><td><pre class="pin-css-audit-value"><?php echo esc_html( $this->format_value( $feature['php_value'] ) ); ?></pre></td><td><pre class="pin-css-audit-value"><?php echo esc_html( $this->format_value( $feature['effective'] ) ); ?></pre></td><td><?php echo esc_html( $feature['description'] ); ?></td></tr><?php endforeach; ?></tbody>
						</table>
					</div>
				</section>

				<?php if ( ! empty( $theme['templates'] ) ) : ?>
				<section>
					<div class="pin-css-audit-section-heading"><h2><?php esc_html_e( 'Template e parti del tema', 'pin-css-audit' ); ?></h2><div><button type="button" data-pin-export-table="pin-css-audit-theme-templates" data-format="csv">CSV</button> <button type="button" data-pin-export-table="pin-css-audit-theme-templates" data-format="json">JSON</button></div></div>
					<p class="pin-css-audit-help"><?php esc_html_e( 'File HTML o JSON trovati nelle cartelle templates, block-templates, parts e block-template-parts del child e del parent.', 'pin-css-audit' ); ?></p>
					<div class="pin-css-audit-table-wrap"><table id="pin-css-audit-theme-templates"><thead><tr><th><?php esc_html_e( 'Origine', 'pin-css-audit' ); ?></th><th><?php esc_html_e( 'File', 'pin-css-audit' ); ?></th></tr></thead><tbody><?php foreach ( $theme['templates'] as $template ) : ?><tr><td><?php echo esc_html( $template['origin'] ); ?></td><td><code><?php echo esc_html( $template['file'] ); ?></code></td></tr><?php endforeach; ?></tbody></table></div>
				</section>
				<?php endif; ?>

				<?php if ( ! empty( $report['global_styles']['available'] ) ) : ?>
				<section>
					<h2><?php esc_html_e( 'CSS generato da wp_get_global_stylesheet()', 'pin-css-audit' ); ?></h2>
					<p class="pin-css-audit-help"><?php echo esc_html( $report['global_styles']['explanation'] ); ?> <?php esc_html_e( 'Il contenuto seguente è soltanto visualizzato come testo: non viene applicato alla pagina.', 'pin-css-audit' ); ?></p>
					<p class="pin-css-audit-help"><?php esc_html_e( 'La visualizzazione leggibile è una formattazione euristica eseguita nel browser. Il sorgente originale resta invariato. Copia e download usano la versione attualmente visualizzata.', 'pin-css-audit' ); ?></p>
					<div class="pin-css-audit-global-sections">
					<?php foreach ( $report['global_styles']['sections'] as $css_section ) : ?>
						<details>
							<summary><strong><?php echo esc_html( $css_section['label'] ); ?></strong> — <?php echo esc_html( number_format_i18n( (int) $css_section['bytes'] ) ); ?> byte · <?php echo esc_html( number_format_i18n( (int) $css_section['rule_blocks'] ) ); ?> <?php esc_html_e( 'blocchi di regole', 'pin-css-audit' ); ?> · <?php echo esc_html( number_format_i18n( count( $css_section['custom_properties'] ) ) ); ?> custom properties</summary>
							<div class="pin-css-audit-css-actions"><button type="button" data-pin-toggle-css="pin-css-global-<?php echo esc_attr( $css_section['id'] ); ?>" aria-pressed="false"><?php esc_html_e( 'Visualizza leggibile', 'pin-css-audit' ); ?></button> <button type="button" data-pin-copy-css="pin-css-global-<?php echo esc_attr( $css_section['id'] ); ?>"><?php esc_html_e( 'Copia CSS', 'pin-css-audit' ); ?></button> <button type="button" data-pin-download-css="pin-css-global-<?php echo esc_attr( $css_section['id'] ); ?>" data-filename="pin-global-<?php echo esc_attr( $css_section['id'] ); ?>.css"><?php esc_html_e( 'Scarica .css', 'pin-css-audit' ); ?></button> <span class="pin-css-audit-css-mode" data-pin-css-mode-for="pin-css-global-<?php echo esc_attr( $css_section['id'] ); ?>"><?php esc_html_e( 'Versione: originale', 'pin-css-audit' ); ?></span></div>
							<p><code>SHA-256: <?php echo esc_html( $css_section['sha256'] ); ?></code></p>
							<?php if ( ! empty( $css_section['custom_properties'] ) ) : ?><details><summary><?php esc_html_e( 'Custom properties dichiarate', 'pin-css-audit' ); ?></summary><pre class="pin-css-audit-properties"><?php echo esc_html( implode( "\n", $css_section['custom_properties'] ) ); ?></pre></details><?php endif; ?>
							<pre id="pin-css-global-<?php echo esc_attr( $css_section['id'] ); ?>" class="pin-css-audit-css-source"><?php echo esc_html( $css_section['css'] ); ?></pre>
						</details>
					<?php endforeach; ?>
					</div>
				</section>
				<?php endif; ?>

				<section>
					<div class="pin-css-audit-section-heading">
						<h2><?php esc_html_e( 'Handle CSS osservati da WordPress', 'pin-css-audit' ); ?></h2>
						<div><button type="button" data-pin-export-table="pin-css-audit-server-styles" data-format="csv">CSV</button> <button type="button" data-pin-export-table="pin-css-audit-server-styles" data-format="json">JSON</button></div>
					</div>
					<div class="pin-css-audit-table-wrap">
						<table id="pin-css-audit-server-styles">
							<thead><tr><th>Handle</th><th><?php esc_html_e( 'Origine', 'pin-css-audit' ); ?></th><th>URL</th><th><?php esc_html_e( 'Versione', 'pin-css-audit' ); ?></th><th>Media</th><th><?php esc_html_e( 'Stato', 'pin-css-audit' ); ?></th><th>Inline</th><th><?php esc_html_e( 'Dipendenze', 'pin-css-audit' ); ?></th></tr></thead>
							<tbody>
							<?php foreach ( $report['styles'] as $style ) : ?>
								<tr>
									<td><code><?php echo esc_html( $style['handle'] ); ?></code></td>
									<td><?php echo esc_html( $style['origin'] ); ?></td>
									<td class="pin-css-audit-url"><?php echo esc_html( $style['src'] ?: '—' ); ?></td>
									<td><?php echo esc_html( $style['version'] ?: '—' ); ?></td>
									<td><?php echo esc_html( $style['media'] ?: 'all' ); ?></td>
									<td><?php echo $style['printed'] ? esc_html__( 'Stampato', 'pin-css-audit' ) : ( $style['enqueued'] ? esc_html__( 'In coda', 'pin-css-audit' ) : esc_html__( 'Registrato', 'pin-css-audit' ) ); ?></td>
									<td><?php echo esc_html( (string) $style['inline_bytes'] ); ?> B</td>
									<td><?php echo esc_html( implode( ', ', $style['dependencies'] ) ?: '—' ); ?></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</section>

				<section>
					<div class="pin-css-audit-section-heading">
						<h2><?php esc_html_e( 'Fogli rilevati nel browser', 'pin-css-audit' ); ?></h2>
						<div><button type="button" data-pin-export-table="pin-css-audit-runtime-styles" data-format="csv">CSV</button> <button type="button" data-pin-export-table="pin-css-audit-runtime-styles" data-format="json">JSON</button></div>
					</div>
					<p class="pin-css-audit-help"><?php esc_html_e( 'Questa tabella è compilata dal browser e include anche tag style, fogli caricati dinamicamente e il contenuto dell’iframe Gutenberg quando accessibile.', 'pin-css-audit' ); ?></p>
					<div class="pin-css-audit-table-wrap">
						<table id="pin-css-audit-runtime-styles"><thead><tr><th><?php esc_html_e( 'Contesto', 'pin-css-audit' ); ?></th><th><?php esc_html_e( 'Tipo', 'pin-css-audit' ); ?></th><th>URL/ID</th><th><?php esc_html_e( 'Regole leggibili', 'pin-css-audit' ); ?></th><th>Media</th><th><?php esc_html_e( 'Disabilitato', 'pin-css-audit' ); ?></th></tr></thead><tbody></tbody></table>
					</div>
				</section>

				<section>
					<h2><?php esc_html_e( 'Valori calcolati su elementi campione', 'pin-css-audit' ); ?></h2>
					<p class="pin-css-audit-help"><?php esc_html_e( 'Servono per confrontare lo stesso tipo di elemento fra frontend ed editor. Differenze di markup possono comunque essere intenzionali.', 'pin-css-audit' ); ?></p>
					<div class="pin-css-audit-table-wrap"><table id="pin-css-audit-computed"><thead><tr><th><?php esc_html_e( 'Contesto', 'pin-css-audit' ); ?></th><th><?php esc_html_e( 'Elemento', 'pin-css-audit' ); ?></th><th>font-family</th><th>font-size</th><th>line-height</th><th>color</th><th>background</th><th>max-width</th></tr></thead><tbody></tbody></table></div>
				</section>

				<section>
					<h2><?php esc_html_e( 'Moduli', 'pin-css-audit' ); ?></h2>
					<div class="pin-css-audit-modules">
					<?php foreach ( $report['modules'] as $module ) : ?>
						<details>
							<summary><?php echo esc_html( $module['label'] ); ?> — <?php echo $module['detected'] ? esc_html__( 'rilevato', 'pin-css-audit' ) : esc_html__( 'non rilevato', 'pin-css-audit' ); ?></summary>
							<pre><?php echo esc_html( wp_json_encode( $module['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ); ?></pre>
						</details>
					<?php endforeach; ?>
					</div>
				</section>
			</div>
		</aside>
		<script type="application/json" id="pin-css-audit-data"><?php echo wp_json_encode( $report, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON hex encoding makes this script-data safe. ?></script>
		<?php if ( '' !== $audit_js ) : ?><script id="pin-css-audit-runtime-inline"><?php echo str_ireplace( '</script', '<\/script', $audit_js ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Versioned JS shipped inside this plugin. ?></script><?php endif; ?>
		<style id="pin-css-audit-critical-css">
			#pin-css-audit-launcher.pin-css-audit-launcher{all:initial!important;position:fixed!important;right:18px!important;bottom:18px!important;left:auto!important;top:auto!important;z-index:2147483646!important;display:flex!important;align-items:center!important;justify-content:center!important;width:52px!important;height:52px!important;margin:0!important;padding:0!important;border:2px solid #fff!important;border-radius:50%!important;background:#0b5fff!important;box-shadow:0 8px 28px rgba(0,0,0,.3)!important;color:#fff!important;font:700 13px/1 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif!important;cursor:pointer!important}
			#pin-css-audit-panel.pin-css-audit-panel[hidden]{display:none!important}
			#pin-css-audit-panel.pin-css-audit-mode-overlay:not([hidden]){position:fixed!important;inset:28px!important;z-index:2147483645!important;display:flex!important;flex-direction:column!important;overflow:hidden!important;margin:0!important;border:1px solid #334155!important;border-radius:10px!important;background:#f8fafc!important;box-shadow:0 24px 70px rgba(0,0,0,.45)!important;color:#172033!important}
			#pin-css-audit-panel.pin-css-audit-mode-bottom:not([hidden]){position:relative!important;display:flex!important;flex-direction:column!important;min-height:500px!important;margin:40px 20px!important;background:#f8fafc!important;color:#172033!important}
			#pin-css-audit-panel .pin-css-audit-header{flex:0 0 auto!important}
			#pin-css-audit-panel .pin-css-audit-content{overflow:auto!important}
			#pin-css-audit-panel [data-pin-fallback-notice]{margin:12px!important;padding:10px!important;border-left:4px solid #d97706!important;background:#fff7ed!important;color:#7c2d12!important;font:600 13px/1.4 sans-serif!important}
			@media(max-width:782px){#pin-css-audit-panel.pin-css-audit-mode-overlay:not([hidden]){inset:8px!important}}
		</style>
		<script id="pin-css-audit-fallback-js">
		(function(){
			'use strict';
			function installFallback(){
				var launcher=document.getElementById('pin-css-audit-launcher');
				var panel=document.getElementById('pin-css-audit-panel');
				if(!launcher||!panel||launcher.dataset.pinBound==='full'){return;}
				if(document.body){document.body.appendChild(launcher);document.body.appendChild(panel);}
				launcher.dataset.pinBound='fallback';
				var content=panel.querySelector('.pin-css-audit-content');
				if(content&&!panel.querySelector('[data-pin-fallback-notice]')){
					var notice=document.createElement('p');
					notice.setAttribute('data-pin-fallback-notice','');
					notice.textContent='Modalità di emergenza attiva: il JavaScript completo del pannello non è stato eseguito. Verificare cache, ottimizzazione asset, CSP e URL del file audit.js.';
					content.insertBefore(notice,content.firstChild);
				}
				var toggle=function(){var open=panel.hasAttribute('hidden');if(open){panel.removeAttribute('hidden');}else{panel.setAttribute('hidden','');}launcher.setAttribute('aria-expanded',open?'true':'false');};
				launcher.__pinCssFallbackToggle=toggle;
				launcher.addEventListener('click',toggle);
				var close=panel.querySelector('[data-pin-close]');
				if(close){var closeHandler=function(){panel.setAttribute('hidden','');launcher.setAttribute('aria-expanded','false');};close.__pinCssFallbackClose=closeHandler;close.addEventListener('click',closeHandler);}
			}
			function schedule(){window.setTimeout(installFallback,250);}
			if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',schedule,{once:true});}else{schedule();}
		}());
		</script>
		<?php
	}

	private function asset_contents( string $relative_path ): string {
		$path = PIN_CSS_AUDIT_DIR . ltrim( $relative_path, '/\\' );
		if ( ! is_readable( $path ) ) {
			return '';
		}
		$content = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a fixed local plugin asset.
		return is_string( $content ) ? $content : '';
	}

	/** @param mixed $value */
	private function format_value( $value ): string {
		if ( null === $value ) {
			return '—';
		}
		if ( is_bool( $value ) ) {
			return $value ? 'true' : 'false';
		}
		if ( is_scalar( $value ) ) {
			return (string) $value;
		}
		$json = wp_json_encode( $value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		return is_string( $json ) ? $json : '—';
	}
}
