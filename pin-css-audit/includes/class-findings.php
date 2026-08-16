<?php
/**
 * Human-readable diagnostic rules.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

final class Findings {
	/** @param array<string, mixed> $report
	 *  @return array<int, array<string, string>>
	 */
	public static function evaluate( array $report ): array {
		$findings = array();
		$styles   = $report['styles'] ?? array();
		$theme    = $report['theme'] ?? array();

		if ( empty( $theme['features']['editor-styles'] ) ) {
			$findings[] = self::item(
				'warning',
				__( 'Editor styles non dichiarati', 'pin-css-audit' ),
				__( 'Il tema non dichiara il supporto editor-styles.', 'pin-css-audit' ),
				__( 'Questo non prova una differenza visiva, ma rende meno probabile che il CSS del tema sia portato correttamente nell’editor.', 'pin-css-audit' ),
				__( 'Confrontare i valori calcolati sui blocchi campione e verificare add_editor_style() o enqueue_block_assets.', 'pin-css-audit' )
			);
		}

		if ( count( $styles ) > 25 ) {
			$findings[] = self::item(
				'notice',
				__( 'Molti fogli di stile nella pagina', 'pin-css-audit' ),
				sprintf( __( 'WordPress segnala %d handle CSS in questo contesto.', 'pin-css-audit' ), count( $styles ) ),
				__( 'Il numero da solo non indica un errore, ma aumenta il costo dell’analisi della cascata e può segnalare asset condizionali caricati troppo ampiamente.', 'pin-css-audit' ),
				__( 'Raggruppare per origine e ripetere l’audit su più tipi di pagina prima di decidere cosa rimuovere.', 'pin-css-audit' )
			);
		}

		$srcs = array();
		foreach ( $styles as $style ) {
			$src = isset( $style['src'] ) ? preg_replace( '/[?&]ver=[^&]+/', '', (string) $style['src'] ) : '';
			if ( '' !== $src ) {
				$srcs[ $src ][] = (string) $style['handle'];
			}
		}
		foreach ( $srcs as $src => $handles ) {
			if ( count( $handles ) > 1 ) {
				$findings[] = self::item(
					'warning',
					__( 'Sorgente CSS ripetuta', 'pin-css-audit' ),
					sprintf( __( 'La stessa sorgente compare con gli handle: %s.', 'pin-css-audit' ), implode( ', ', $handles ) ),
					__( 'Due handle possono produrre richieste o regole duplicate e rendere l’ordine della cascata meno evidente.', 'pin-css-audit' ),
					__( 'Controllare dipendenze e ordine di stampa prima di deregistrare qualsiasi handle.', 'pin-css-audit' )
				);
			}
		}

		$elementor_assets = array_filter(
			$styles,
			static fn( array $style ): bool => 'Elementor' === ( $style['origin'] ?? '' )
		);
		if ( ! empty( $elementor_assets ) ) {
			$findings[] = self::item(
				'notice',
				__( 'CSS Elementor presente', 'pin-css-audit' ),
				sprintf( __( 'Sono stati osservati %d handle attribuiti a Elementor.', 'pin-css-audit' ), count( $elementor_assets ) ),
				__( 'La presenza è un dato, non ancora la prova che gli asset siano inutili: header, footer o widget globali possono richiederli.', 'pin-css-audit' ),
				__( 'Incrociare questo risultato con la scansione contenuti e con pagine campione prive di widget Elementor.', 'pin-css-audit' )
			);
		}

		if ( empty( $theme['has_theme_json'] ) ) {
			$findings[] = self::item(
				'info',
				__( 'Tema senza theme.json', 'pin-css-audit' ),
				__( 'Il tema attivo e il parent non espongono un theme.json.', 'pin-css-audit' ),
				__( 'Per un tema classico è una configurazione valida: WordPress può comunque generare preset e stili globali core.', 'pin-css-audit' ),
				__( 'Valutare un theme.json nel child solo se serve centralizzare token e parità con Gutenberg.', 'pin-css-audit' )
			);
		}

		if ( empty( $findings ) ) {
			$findings[] = self::item(
				'info',
				__( 'Nessuna anomalia evidente lato server', 'pin-css-audit' ),
				__( 'Le regole di base non hanno trovato segnali forti.', 'pin-css-audit' ),
				__( 'Questo non equivale a una certificazione di parità visiva.', 'pin-css-audit' ),
				__( 'Esaminare anche la raccolta runtime e confrontare editor e frontend.', 'pin-css-audit' )
			);
		}

		return $findings;
	}

	/** @return array<string, string> */
	private static function item( string $severity, string $title, string $observation, string $meaning, string $action ): array {
		return compact( 'severity', 'title', 'observation', 'meaning', 'action' );
	}
}

