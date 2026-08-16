<?php
/**
 * PIN Tools administration pages.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class Admin {
	private Module_Registry $modules;
	private bool $load_assets = false;

	public function __construct( Module_Registry $modules ) {
		$this->modules = $modules;
	}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_head', array( $this, 'print_admin_css' ) );
		add_action( 'admin_footer', array( $this, 'print_admin_js' ), 100 );
		add_action( 'admin_post_pin_css_audit_scan_elementor', array( $this, 'scan_elementor' ) );
	}

	public function menu(): void {
		add_menu_page(
			__( 'PIN Tools', 'pin-css-audit' ),
			__( 'PIN Tools', 'pin-css-audit' ),
			'manage_options',
			'pin-tools',
			array( $this, 'render_hub' ),
			'dashicons-admin-tools',
			80
		);

		add_submenu_page(
			'pin-tools',
			__( 'Dashboard PIN Tools', 'pin-css-audit' ),
			__( 'Dashboard', 'pin-css-audit' ),
			'manage_options',
			'pin-tools',
			array( $this, 'render_hub' )
		);

		add_submenu_page(
			'pin-tools',
			__( 'CSS & Gutenberg Audit', 'pin-css-audit' ),
			__( 'CSS & Gutenberg Audit', 'pin-css-audit' ),
			'manage_options',
			'pin-css-audit',
			array( $this, 'render_audit' )
		);
	}

	public function settings(): void {
		register_setting(
			'pin_css_audit',
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::defaults(),
			)
		);
	}

	public function assets( string $hook ): void {
		if ( ! str_contains( $hook, 'pin-tools' ) && ! str_contains( $hook, 'pin-css-audit' ) ) {
			return;
		}
		if ( 'inline' === Settings::get( 'asset_mode' ) ) {
			$this->load_assets = true;
			return;
		}
		wp_enqueue_style( 'pin-css-audit-admin', PIN_CSS_AUDIT_URL . 'assets/css/admin.css', array(), PIN_CSS_AUDIT_VERSION );
		wp_enqueue_script( 'pin-css-audit-admin', PIN_CSS_AUDIT_URL . 'assets/js/admin.js', array(), PIN_CSS_AUDIT_VERSION, true );
	}

	public function print_admin_css(): void {
		if ( ! $this->load_assets ) {
			return;
		}
		$css = $this->asset_contents( 'assets/css/admin.css' );
		if ( '' !== $css ) {
			printf( '<style id="pin-css-audit-admin-inline-css">%s</style>', $css ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Versioned CSS shipped inside this plugin.
		}
	}

	public function print_admin_js(): void {
		if ( ! $this->load_assets ) {
			return;
		}
		$js = $this->asset_contents( 'assets/js/admin.js' );
		if ( '' !== $js ) {
			printf( '<script id="pin-css-audit-admin-inline-js">%s</script>', str_ireplace( '</script', '<\/script', $js ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Versioned JS shipped inside this plugin.
		}
	}

	public function render_hub(): void {
		$this->guard();
		?>
		<div class="wrap pin-css-audit-admin">
			<h1><?php esc_html_e( 'PIN Tools', 'pin-css-audit' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Raccolta centralizzata degli strumenti tecnici PIN. Questo hub è predisposto perché altri plugin possano aggiungere propri sottomenu.', 'pin-css-audit' ); ?></p>
			<div class="pin-admin-cards">
				<article><h2><?php esc_html_e( 'CSS & Gutenberg Audit', 'pin-css-audit' ); ?></h2><p><?php esc_html_e( 'Confronta fonti CSS, stili globali, Gutenberg e integrazioni senza modificare il rendering.', 'pin-css-audit' ); ?></p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=pin-css-audit' ) ); ?>"><?php esc_html_e( 'Apri lo strumento', 'pin-css-audit' ); ?></a></article>
			</div>
		</div>
		<?php
	}

	public function render_audit(): void {
		$this->guard();
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation only.
		?>
		<div class="wrap pin-css-audit-admin">
			<h1><?php esc_html_e( 'PIN CSS & Gutenberg Audit', 'pin-css-audit' ); ?></h1>
			<?php $this->notice(); ?>
			<?php settings_errors(); ?>
			<nav class="nav-tab-wrapper">
				<?php $this->tab_link( 'overview', __( 'Panoramica', 'pin-css-audit' ), $tab ); ?>
				<?php $this->tab_link( 'compare', __( 'Confronta report', 'pin-css-audit' ), $tab ); ?>
				<?php $this->tab_link( 'elementor', __( 'Scansione Elementor', 'pin-css-audit' ), $tab ); ?>
				<?php $this->tab_link( 'settings', __( 'Impostazioni e MU loader', 'pin-css-audit' ), $tab ); ?>
			</nav>
			<?php
			if ( 'settings' === $tab ) {
				$this->render_settings();
			} elseif ( 'elementor' === $tab ) {
				$this->render_elementor();
			} elseif ( 'compare' === $tab ) {
				$this->render_compare();
			} else {
				$this->render_overview();
			}
			?>
		</div>
		<?php
	}

	private function render_overview(): void {
		$settings  = Settings::get_all();
		$audit_url = add_query_arg( Access::QUERY_ARG, '1', home_url( '/' ) );
		?>
		<section class="pin-admin-section">
			<h2><?php esc_html_e( 'Come iniziare', 'pin-css-audit' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Apri una pagina rappresentativa e attiva l’audit dalla Admin Bar oppure dal collegamento qui sotto.', 'pin-css-audit' ); ?></li>
				<li><?php esc_html_e( 'Esporta il JSON completo: sarà la fotografia di quel contesto.', 'pin-css-audit' ); ?></li>
				<li><?php esc_html_e( 'Apri nell’editor lo stesso contenuto con il parametro di audit e confronta fogli, variabili e valori calcolati.', 'pin-css-audit' ); ?></li>
			</ol>
			<p><a class="button button-primary" href="<?php echo esc_url( $audit_url ); ?>" target="_blank" rel="noreferrer"><?php esc_html_e( 'Analizza la home', 'pin-css-audit' ); ?></a></p>
			<p><strong><?php esc_html_e( 'Visualizzazione:', 'pin-css-audit' ); ?></strong> <?php echo esc_html( 'overlay' === $settings['display_mode'] ? __( 'pulsante flottante', 'pin-css-audit' ) : __( 'report a fondo pagina', 'pin-css-audit' ) ); ?></p>
		</section>
		<section class="pin-admin-section">
			<h2><?php esc_html_e( 'Moduli disponibili', 'pin-css-audit' ); ?></h2>
			<div class="pin-admin-cards">
			<?php foreach ( $this->modules->all() as $module ) : ?>
				<article><h3><?php echo esc_html( $module->label() ); ?></h3><p><span class="pin-status <?php echo $module->is_detected() ? 'is-on' : 'is-off'; ?>"><?php echo $module->is_detected() ? esc_html__( 'Rilevato', 'pin-css-audit' ) : esc_html__( 'Non rilevato', 'pin-css-audit' ); ?></span></p></article>
			<?php endforeach; ?>
			</div>
		</section>
		<section class="pin-admin-section"><h2><?php esc_html_e( 'Confine dell’MVP', 'pin-css-audit' ); ?></h2><p><?php esc_html_e( 'Lo strumento non deregistra né modifica CSS. Gli handle esportati costituiscono la base per una futura lista di decisioni esplicite, verificabili e reversibili.', 'pin-css-audit' ); ?></p></section>
		<?php
	}

	private function render_settings(): void {
		$settings = Settings::get_all();
		$status   = MU_Loader::status();
		$remote_ip = Access::remote_ip();
		$whitelist = is_array( $settings['ip_whitelist'] ) ? $settings['ip_whitelist'] : array();
		$ip_allowed = empty( $whitelist ) || in_array( $remote_ip, $whitelist, true );
		$saved_user = ! empty( $settings['settings_saved_by'] ) ? get_userdata( (int) $settings['settings_saved_by'] ) : false;
		?>
		<section class="pin-admin-section">
			<h2><?php esc_html_e( 'Stato effettivamente memorizzato', 'pin-css-audit' ); ?></h2>
			<div class="pin-admin-cards pin-settings-status">
				<article><h3><?php esc_html_e( 'Accesso guest', 'pin-css-audit' ); ?></h3><p><span class="pin-status <?php echo $settings['guest_enabled'] ? 'is-on' : 'is-off'; ?>"><?php echo $settings['guest_enabled'] ? esc_html__( 'Abilitato', 'pin-css-audit' ) : esc_html__( 'Disabilitato', 'pin-css-audit' ); ?></span></p></article>
				<article><h3><?php esc_html_e( 'Parola chiave', 'pin-css-audit' ); ?></h3><p><span class="pin-status <?php echo ! empty( $settings['guest_keyword_hash'] ) ? 'is-on' : 'is-off'; ?>"><?php echo ! empty( $settings['guest_keyword_hash'] ) ? esc_html__( 'Hash presente', 'pin-css-audit' ) : esc_html__( 'Non configurata', 'pin-css-audit' ); ?></span></p></article>
				<article><h3><?php esc_html_e( 'IP visto da WordPress', 'pin-css-audit' ); ?></h3><p><code><?php echo esc_html( $remote_ip ?: '—' ); ?></code></p><p><span class="pin-status <?php echo $ip_allowed ? 'is-on' : 'is-error'; ?>"><?php echo $ip_allowed ? esc_html__( 'Ammesso dalla whitelist', 'pin-css-audit' ) : esc_html__( 'Non presente in whitelist', 'pin-css-audit' ); ?></span></p></article>
				<article><h3><?php esc_html_e( 'Ultimo salvataggio', 'pin-css-audit' ); ?></h3><p><?php echo ! empty( $settings['settings_saved_at'] ) ? esc_html( (string) $settings['settings_saved_at'] ) : esc_html__( 'Non ancora registrato da questa versione', 'pin-css-audit' ); ?></p><?php if ( $saved_user ) : ?><p><?php echo esc_html( $saved_user->user_login ); ?> (#<?php echo esc_html( (string) $saved_user->ID ); ?>)</p><?php endif; ?></article>
			</div>
			<p><strong><?php esc_html_e( 'Formato URL guest:', 'pin-css-audit' ); ?></strong> <code><?php echo esc_html( home_url( '/?pin-css-audit=LA_TUA_PAROLA_CHIAVE' ) ); ?></code></p>
			<?php if ( $settings['guest_enabled'] && ! empty( $settings['guest_keyword_hash'] ) && ! $ip_allowed ) : ?>
				<p class="notice notice-warning inline"><?php esc_html_e( 'Con la configurazione attuale l’accesso guest da questo IP viene rifiutato, anche usando la parola chiave corretta.', 'pin-css-audit' ); ?></p>
			<?php endif; ?>
		</section>
		<form method="post" action="options.php" class="pin-admin-section">
			<?php settings_fields( 'pin_css_audit' ); ?>
			<h2><?php esc_html_e( 'Attivazione e visualizzazione', 'pin-css-audit' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><?php esc_html_e( 'Modalità report', 'pin-css-audit' ); ?></th><td><select name="<?php echo esc_attr( Settings::OPTION ); ?>[display_mode]"><option value="overlay" <?php selected( $settings['display_mode'], 'overlay' ); ?>><?php esc_html_e( 'Pulsante e pannello overlay', 'pin-css-audit' ); ?></option><option value="bottom" <?php selected( $settings['display_mode'], 'bottom' ); ?>><?php esc_html_e( 'Report aperto a fondo pagina', 'pin-css-audit' ); ?></option></select></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Caricamento interfaccia', 'pin-css-audit' ); ?></th><td><select name="<?php echo esc_attr( Settings::OPTION ); ?>[asset_mode]"><option value="external" <?php selected( $settings['asset_mode'], 'external' ); ?>><?php esc_html_e( 'File CSS/JS esterni (consigliato)', 'pin-css-audit' ); ?></option><option value="inline" <?php selected( $settings['asset_mode'], 'inline' ); ?>><?php esc_html_e( 'CSS/JS inline (compatibilità)', 'pin-css-audit' ); ?></option></select><p class="description"><?php esc_html_e( 'Usa inline solo se proxy, mapping di wp-content o ottimizzatori impediscono il caricamento dei file del plugin.', 'pin-css-audit' ); ?></p></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Includi CSS solo registrato', 'pin-css-audit' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[include_registered]" value="1" <?php checked( $settings['include_registered'] ); ?>> <?php esc_html_e( 'Mostra anche gli handle registrati ma non accodati (la tabella può diventare molto lunga).', 'pin-css-audit' ); ?></label></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Dati alla disinstallazione', 'pin-css-audit' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[retain_data]" value="1" <?php checked( $settings['retain_data'] ); ?>> <?php esc_html_e( 'Conserva impostazioni e ultima scansione quando il plugin viene disinstallato.', 'pin-css-audit' ); ?></label></td></tr>
			</table>
			<h2><?php esc_html_e( 'Accesso guest', 'pin-css-audit' ); ?></h2>
			<p class="description"><?php esc_html_e( 'La parola chiave compare nell’URL e può lasciare tracce nella cronologia o nei log. Il plugin invia no-referrer e no-cache durante l’audit, ma è preferibile usare questa modalità solo temporaneamente.', 'pin-css-audit' ); ?></p>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><?php esc_html_e( 'Abilita guest', 'pin-css-audit' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[guest_enabled]" value="1" <?php checked( $settings['guest_enabled'] ); ?>> <?php esc_html_e( 'Consenti audit non autenticati con parola chiave valida.', 'pin-css-audit' ); ?></label></td></tr>
				<tr><th scope="row"><label for="pin-guest-keyword"><?php esc_html_e( 'Nuova parola chiave', 'pin-css-audit' ); ?></label></th><td><input id="pin-guest-keyword" class="regular-text" type="password" autocomplete="new-password" name="<?php echo esc_attr( Settings::OPTION ); ?>[guest_keyword]"><p class="description"><?php echo ! empty( $settings['guest_keyword_hash'] ) ? esc_html__( 'Una parola chiave è configurata. Lascia vuoto per mantenerla.', 'pin-css-audit' ) : esc_html__( 'Non ancora configurata. Usa una stringa lunga e casuale.', 'pin-css-audit' ); ?></p><label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[clear_guest_keyword]" value="1"> <?php esc_html_e( 'Elimina la parola chiave esistente', 'pin-css-audit' ); ?></label></td></tr>
				<tr><th scope="row"><label for="pin-ip-whitelist"><?php esc_html_e( 'Whitelist IP', 'pin-css-audit' ); ?></label></th><td><textarea id="pin-ip-whitelist" class="large-text code" rows="5" name="<?php echo esc_attr( Settings::OPTION ); ?>[ip_whitelist]"><?php echo esc_textarea( implode( "\n", $settings['ip_whitelist'] ) ); ?></textarea><p class="description"><?php esc_html_e( 'Un IPv4 o IPv6 esatto per riga. Se compilata, parola chiave e IP devono essere entrambi validi. Viene letto REMOTE_ADDR, senza fidarsi degli header proxy.', 'pin-css-audit' ); ?></p></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<section class="pin-admin-section">
			<h2><?php esc_html_e( 'Loader MU opzionale', 'pin-css-audit' ); ?></h2>
			<p><?php esc_html_e( 'Il loader mantiene disponibile il diagnostico anche se il plugin normale viene disattivato. Non trasforma o modifica i contenuti del sito.', 'pin-css-audit' ); ?></p>
			<p><strong><?php esc_html_e( 'Stato:', 'pin-css-audit' ); ?></strong> <?php echo esc_html( $this->mu_status_label( $status ) ); ?></p>
			<?php if ( 'absent' === $status ) : ?>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=pin_css_audit_install_mu' ), 'pin_css_audit_install_mu' ) ); ?>"><?php esc_html_e( 'Installa e attiva il loader MU', 'pin-css-audit' ); ?></a>
			<?php elseif ( 'installed' === $status ) : ?>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=pin_css_audit_remove_mu' ), 'pin_css_audit_remove_mu' ) ); ?>" data-pin-confirm="<?php esc_attr_e( 'Rimuovere il loader MU? Il plugin normale non verrà eliminato.', 'pin-css-audit' ); ?>"><?php esc_html_e( 'Rimuovi il loader MU', 'pin-css-audit' ); ?></a>
			<?php else : ?>
				<p class="notice notice-warning inline"><?php esc_html_e( 'Esiste già un file con lo stesso nome che non è riconosciuto come loader PIN. Non verrà sovrascritto.', 'pin-css-audit' ); ?></p>
			<?php endif; ?>
			<p><code><?php echo esc_html( MU_Loader::path() ); ?></code></p>
		</section>
		<?php
	}

	private function render_compare(): void {
		?>
		<section class="pin-admin-section">
			<h2><?php esc_html_e( 'Confronto frontend ↔ editor Gutenberg', 'pin-css-audit' ); ?></h2>
			<p><?php esc_html_e( 'Seleziona due report JSON completi esportati dal pannello. I file vengono letti soltanto dal browser e non sono caricati sul server.', 'pin-css-audit' ); ?></p>
			<div class="pin-compare-inputs">
				<label><strong><?php esc_html_e( 'Report frontend', 'pin-css-audit' ); ?></strong><input type="file" id="pin-compare-frontend" accept="application/json,.json"></label>
				<label><strong><?php esc_html_e( 'Report editor', 'pin-css-audit' ); ?></strong><input type="file" id="pin-compare-editor" accept="application/json,.json"></label>
			</div>
			<p><button type="button" class="button button-primary" id="pin-run-compare"><?php esc_html_e( 'Confronta', 'pin-css-audit' ); ?></button></p>
			<div id="pin-compare-message" class="notice inline" hidden><p></p></div>
			<div id="pin-compare-results" hidden>
				<div class="pin-admin-table-heading"><h3><?php esc_html_e( 'Differenze rilevate', 'pin-css-audit' ); ?></h3><div><button type="button" class="button" data-pin-admin-export="pin-compare-table" data-format="csv">CSV</button> <button type="button" class="button" data-pin-admin-export="pin-compare-table" data-format="json">JSON</button></div></div>
				<table class="widefat striped" id="pin-compare-table"><thead><tr><th><?php esc_html_e( 'Categoria', 'pin-css-audit' ); ?></th><th><?php esc_html_e( 'Chiave', 'pin-css-audit' ); ?></th><th>Frontend</th><th>Editor</th><th><?php esc_html_e( 'Lettura', 'pin-css-audit' ); ?></th></tr></thead><tbody></tbody></table>
				<p class="description"><?php esc_html_e( '“Diverso” richiede verifica visiva: wrapper e regole intenzionalmente specifiche dell’editor possono produrre differenze legittime.', 'pin-css-audit' ); ?></p>
			</div>
		</section>
		<?php
	}

	private function render_elementor(): void {
		$scan = get_option( Elementor_Module::SCAN_OPTION, array() );
		?>
		<section class="pin-admin-section">
			<h2><?php esc_html_e( 'Inventario Elementor', 'pin-css-audit' ); ?></h2>
			<p><?php esc_html_e( 'La scansione esegue esclusivamente query di lettura sui metadati e salva il risultato diagnostico. Non apre, converte o modifica i contenuti.', 'pin-css-audit' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=pin_css_audit_scan_elementor' ), 'pin_css_audit_scan_elementor' ) ); ?>"><?php esc_html_e( 'Esegui la scansione', 'pin-css-audit' ); ?></a></p>
			<?php if ( ! empty( $scan ) ) : ?>
				<p><strong><?php esc_html_e( 'Ultima scansione:', 'pin-css-audit' ); ?></strong> <?php echo esc_html( (string) $scan['scanned_at'] ); ?></p>
				<?php $this->scan_table( 'pin-elementor-content', __( 'Contenuti costruiti con Elementor', 'pin-css-audit' ), array( 'post_type', 'post_status', 'total' ), $scan['content'] ?? array() ); ?>
				<?php $this->scan_table( 'pin-elementor-templates', __( 'Tipi di template Elementor', 'pin-css-audit' ), array( 'template_type', 'post_status', 'total' ), $scan['templates'] ?? array() ); ?>
				<details class="pin-admin-details"><summary><?php esc_html_e( 'Elenco dettagliato dei contenuti', 'pin-css-audit' ); ?></summary><?php $this->scan_table( 'pin-elementor-content-items', __( 'Contenuti Elementor individuati', 'pin-css-audit' ), array( 'id', 'title', 'post_type', 'post_status' ), $scan['content_items'] ?? array() ); ?></details>
				<details class="pin-admin-details"><summary><?php esc_html_e( 'Elenco dettagliato dei template e condizioni', 'pin-css-audit' ); ?></summary><?php $this->scan_table( 'pin-elementor-template-items', __( 'Template Elementor individuati', 'pin-css-audit' ), array( 'id', 'title', 'template_type', 'post_status', 'conditions' ), $scan['template_items'] ?? array() ); ?></details>
				<p class="description"><?php echo esc_html( sprintf( __( 'Gli elenchi dettagliati sono limitati a %d record per proteggere la pagina amministrativa.', 'pin-css-audit' ), (int) ( $scan['limit'] ?? 5000 ) ) ); ?></p>
			<?php endif; ?>
		</section>
		<?php
	}

	/** @param array<int, string> $columns
	 *  @param array<int, array<string, mixed>> $rows
	 */
	private function scan_table( string $id, string $title, array $columns, array $rows ): void {
		?>
		<div class="pin-admin-table-heading"><h3><?php echo esc_html( $title ); ?></h3><div><button type="button" class="button" data-pin-admin-export="<?php echo esc_attr( $id ); ?>" data-format="csv">CSV</button> <button type="button" class="button" data-pin-admin-export="<?php echo esc_attr( $id ); ?>" data-format="json">JSON</button></div></div>
		<table class="widefat striped" id="<?php echo esc_attr( $id ); ?>"><thead><tr><?php foreach ( $columns as $column ) : ?><th><?php echo esc_html( $column ); ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ( $rows as $row ) : ?><tr><?php foreach ( $columns as $column ) : ?><td><?php echo esc_html( (string) ( $row[ $column ] ?? '' ) ); ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table>
		<?php
	}

	public function scan_elementor(): void {
		$this->guard();
		check_admin_referer( 'pin_css_audit_scan_elementor' );
		Elementor_Module::scan_site();
		wp_safe_redirect( add_query_arg( array( 'page' => 'pin-css-audit', 'tab' => 'elementor', 'pin_notice' => 'scan_complete' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private function tab_link( string $tab, string $label, string $current ): void {
		$url = add_query_arg( array( 'page' => 'pin-css-audit', 'tab' => $tab ), admin_url( 'admin.php' ) );
		printf( '<a class="nav-tab %1$s" href="%2$s">%3$s</a>', $tab === $current ? 'nav-tab-active' : '', esc_url( $url ), esc_html( $label ) );
	}

	private function guard(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Non hai i permessi necessari.', 'pin-css-audit' ) );
		}
	}

	private function mu_status_label( string $status ): string {
		return array(
			'installed' => __( 'installato e attivo', 'pin-css-audit' ),
			'conflict'  => __( 'conflitto con un file esistente', 'pin-css-audit' ),
			'absent'    => __( 'non installato', 'pin-css-audit' ),
		)[ $status ] ?? $status;
	}

	private function notice(): void {
		$notice = isset( $_GET['pin_notice'] ) ? sanitize_key( wp_unslash( $_GET['pin_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Status message only.
		$messages = array(
			'mu_installed'  => __( 'Loader MU installato.', 'pin-css-audit' ),
			'mu_removed'    => __( 'Loader MU rimosso.', 'pin-css-audit' ),
			'mu_conflict'   => __( 'Operazione interrotta: il file MU esistente non è riconosciuto.', 'pin-css-audit' ),
			'filesystem'    => __( 'WordPress non ha potuto scrivere nella cartella mu-plugins. Puoi installare il loader manualmente.', 'pin-css-audit' ),
			'scan_complete' => __( 'Scansione Elementor completata.', 'pin-css-audit' ),
		);
		if ( isset( $messages[ $notice ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', in_array( $notice, array( 'filesystem', 'mu_conflict' ), true ) ? 'warning' : 'success', esc_html( $messages[ $notice ] ) );
		}
	}

	private function asset_contents( string $relative_path ): string {
		$path = PIN_CSS_AUDIT_DIR . ltrim( $relative_path, '/\\' );
		if ( ! is_readable( $path ) ) {
			return '';
		}
		$content = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a fixed local plugin asset.
		return is_string( $content ) ? $content : '';
	}
}
