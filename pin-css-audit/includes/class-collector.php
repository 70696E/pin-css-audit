<?php
/**
 * Server-side diagnostic data collector.
 *
 * @package PIN_CSS_Audit
 */

declare(strict_types=1);

namespace PIN\CssAudit;

use WP_Styles;

final class Collector {
	private Module_Registry $modules;

	public function __construct( Module_Registry $modules ) {
		$this->modules = $modules;
	}

	/** @return array<string, mixed> */
	public function collect( string $context ): array {
		$report = array(
			'schema_version' => 1,
			'generated_at'   => current_time( 'c' ),
			'context'        => $context,
			'page'           => $this->page(),
			'environment'    => $this->environment(),
			'theme'          => $this->theme(),
			'global_styles'  => $this->global_styles(),
			'styles'         => $this->styles(),
			'blocks'         => $this->blocks(),
			'modules'        => $this->modules->collect(),
		);

		$report['findings'] = Findings::evaluate( $report );
		return $report;
	}

	/** @return array<string, mixed> */
	private function page(): array {
		$url = home_url( '/' );
		if ( isset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] ) ) {
			$scheme = is_ssl() ? 'https://' : 'http://';
			$url    = $scheme . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) . wp_unslash( $_SERVER['REQUEST_URI'] );
		}

		$url = remove_query_arg( Access::query_args(), $url );

		$post_id = Environment::current_post_id();

		return array(
			'url'       => esc_url_raw( $url ),
			'post_id'   => $post_id,
			'post_type' => (string) ( get_post_type( $post_id ) ?: '' ),
			'is_admin'  => is_admin(),
		);
	}

	/** @return array<string, mixed> */
	private function environment(): array {
		return array(
			'wordpress' => get_bloginfo( 'version' ),
			'php'       => PHP_VERSION,
			'multisite' => is_multisite(),
			'locale'    => determine_locale(),
			'debug'     => defined( 'WP_DEBUG' ) && WP_DEBUG,
		);
	}

	/** @return array<string, mixed> */
	private function theme(): array {
		$theme  = wp_get_theme();
		$parent = $theme->parent();
		$files  = array();

		foreach ( array( 'theme.json', 'editor-style.css', 'style-editor.css', 'style.css' ) as $file ) {
			$files[ $file ] = array(
				'child'  => file_exists( trailingslashit( get_stylesheet_directory() ) . $file ),
				'parent' => file_exists( trailingslashit( get_template_directory() ) . $file ),
			);
		}

		$features = array();
		foreach ( array( 'align-wide', 'wp-block-styles', 'responsive-embeds', 'editor-styles', 'custom-line-height', 'custom-spacing', 'custom-units' ) as $feature ) {
			$features[ $feature ] = current_theme_supports( $feature );
		}
		$global_settings = function_exists( 'wp_get_global_settings' ) ? wp_get_global_settings() : array();

		return array(
			'name'          => $theme->get( 'Name' ),
			'version'       => $theme->get( 'Version' ),
			'stylesheet'    => $theme->get_stylesheet(),
			'template'      => $theme->get_template(),
			'is_child'      => false !== $parent,
			'parent_name'   => $parent ? $parent->get( 'Name' ) : '',
			'parent_version' => $parent ? $parent->get( 'Version' ) : '',
			'is_block_theme' => function_exists( 'wp_is_block_theme' ) && wp_is_block_theme(),
			'has_theme_json' => function_exists( 'wp_theme_has_theme_json' ) && wp_theme_has_theme_json(),
			'files'         => $files,
			'features'      => $features,
			'feature_details' => $this->theme_feature_details( is_array( $global_settings ) ? $global_settings : array() ),
			'templates'     => $this->theme_templates(),
			'directories'   => current_user_can( 'manage_options' ) ? array(
				'stylesheet' => get_stylesheet_directory(),
				'template'   => get_template_directory(),
			) : array(),
		);
	}

	/** @param array<string, mixed> $global_settings
	 *  @return array<int, array<string, mixed>>
	 */
	private function theme_feature_details( array $global_settings ): array {
		$catalog = array(
			'align-wide'              => array( 'path' => array( 'layout' ), 'description' => __( 'Abilita i controlli di allineamento largo e a piena larghezza per i blocchi compatibili.', 'pin-css-audit' ) ),
			'wp-block-styles'         => array( 'path' => null, 'description' => __( 'Dichiara che il tema usa gli stili predefiniti e opinionati forniti dai blocchi WordPress.', 'pin-css-audit' ) ),
			'responsive-embeds'       => array( 'path' => null, 'description' => __( 'Abilita il comportamento responsive per video e altri contenuti incorporati.', 'pin-css-audit' ) ),
			'editor-styles'           => array( 'path' => null, 'description' => __( 'Dichiara che il tema fornisce fogli di stile destinati anche al contenuto dell’editor.', 'pin-css-audit' ) ),
			'editor-color-palette'    => array( 'path' => array( 'color', 'palette' ), 'description' => __( 'Registra una palette di colori selezionabile dagli utenti nell’editor.', 'pin-css-audit' ) ),
			'editor-gradient-presets' => array( 'path' => array( 'color', 'gradients' ), 'description' => __( 'Registra preset di gradiente selezionabili nell’editor.', 'pin-css-audit' ) ),
			'editor-font-sizes'       => array( 'path' => array( 'typography', 'fontSizes' ), 'description' => __( 'Registra dimensioni tipografiche con nome e slug.', 'pin-css-audit' ) ),
			'custom-line-height'      => array( 'path' => array( 'typography', 'lineHeight' ), 'description' => __( 'Consente di modificare l’interlinea nei blocchi che supportano il controllo.', 'pin-css-audit' ) ),
			'custom-spacing'          => array( 'path' => array( 'spacing' ), 'description' => __( 'Abilita controlli di spaziatura come padding, margini o block gap.', 'pin-css-audit' ) ),
			'custom-units'            => array( 'path' => array( 'spacing', 'units' ), 'description' => __( 'Definisce le unità CSS disponibili nei controlli di dimensione e spaziatura.', 'pin-css-audit' ) ),
		);

		$details = array();
		foreach ( $catalog as $feature => $definition ) {
			$php_value = get_theme_support( $feature );
			$effective = null !== $definition['path'] ? $this->array_path( $global_settings, $definition['path'] ) : null;
			$details[] = array(
				'feature'     => $feature,
				'php_active'  => current_theme_supports( $feature ),
				'php_value'   => false === $php_value ? null : $php_value,
				'effective'   => $effective,
				'description' => $definition['description'],
			);
		}
		return $details;
	}

	/** @param array<string, mixed> $data
	 *  @param array<int, string> $path
	 *  @return mixed
	 */
	private function array_path( array $data, array $path ) {
		$value = $data;
		foreach ( $path as $key ) {
			if ( ! is_array( $value ) || ! array_key_exists( $key, $value ) ) {
				return null;
			}
			$value = $value[ $key ];
		}
		return $value;
	}

	/** @return array<int, array{origin: string, file: string}> */
	private function theme_templates(): array {
		$locations = array( 'templates', 'block-templates', 'parts', 'block-template-parts' );
		$roots = array( 'child' => get_stylesheet_directory() );
		if ( get_template_directory() !== get_stylesheet_directory() ) {
			$roots['parent'] = get_template_directory();
		}

		$result = array();
		foreach ( $roots as $origin => $root ) {
			foreach ( $locations as $location ) {
				$directory = trailingslashit( $root ) . $location;
				if ( ! is_dir( $directory ) ) {
					continue;
				}
				try {
					$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $directory, \FilesystemIterator::SKIP_DOTS ) );
					foreach ( $iterator as $file ) {
						if ( count( $result ) >= 250 || ! $file->isFile() || ! in_array( strtolower( $file->getExtension() ), array( 'html', 'json' ), true ) ) {
							continue;
						}
						$relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( trailingslashit( $root ) ) ) );
						$result[] = array( 'origin' => $origin, 'file' => $relative );
					}
				} catch ( \UnexpectedValueException $exception ) {
					continue;
				}
			}
		}
		return $result;
	}

	/** @return array<string, mixed> */
	private function global_styles(): array {
		if ( ! function_exists( 'wp_get_global_stylesheet' ) ) {
			return array( 'available' => false );
		}

		$variables = (string) wp_get_global_stylesheet( array( 'variables' ) );
		$presets   = (string) wp_get_global_stylesheet( array( 'presets' ) );
		$styles    = (string) wp_get_global_stylesheet( array( 'styles' ) );
		$full      = (string) wp_get_global_stylesheet();
		$settings = function_exists( 'wp_get_global_settings' ) ? wp_get_global_settings() : array();
		$sections = array(
			'variables' => $this->css_section( 'variables', __( 'Variabili', 'pin-css-audit' ), $variables ),
			'presets'   => $this->css_section( 'presets', __( 'Preset', 'pin-css-audit' ), $presets ),
			'styles'    => $this->css_section( 'styles', __( 'Stili', 'pin-css-audit' ), $styles ),
			'full'      => $this->css_section( 'full', __( 'CSS completo risultante', 'pin-css-audit' ), $full ),
		);

		return array(
			'available'          => true,
			'presets_bytes'      => strlen( $presets ),
			'presets_sha256'     => hash( 'sha256', $presets ),
			'stylesheet_bytes'   => strlen( $full ),
			'stylesheet_sha256'  => hash( 'sha256', $full ),
			'settings_top_level' => is_array( $settings ) ? array_keys( $settings ) : array(),
			'sections'            => $sections,
			'explanation'        => __( 'Il CSS globale è il risultato della fusione fra valori core, tema e personalizzazioni utente; non equivale al solo file theme.json.', 'pin-css-audit' ),
		);
	}

	/** @return array<string, mixed> */
	private function css_section( string $id, string $label, string $css ): array {
		$matches = array();
		preg_match_all( '/--[a-zA-Z0-9_-]+(?=\s*:)/', $css, $matches );
		$properties = isset( $matches[0] ) ? array_values( array_unique( $matches[0] ) ) : array();
		sort( $properties );

		return array(
			'id'                => $id,
			'label'             => $label,
			'bytes'             => strlen( $css ),
			'sha256'            => hash( 'sha256', $css ),
			'rule_blocks'       => substr_count( $css, '{' ),
			'custom_properties' => $properties,
			'css'               => $css,
		);
	}

	/** @return array<int, array<string, mixed>> */
	private function styles(): array {
		global $wp_styles;

		if ( ! $wp_styles instanceof WP_Styles ) {
			return array();
		}

		$handles = array_values( array_unique( array_merge( $wp_styles->queue, $wp_styles->done ) ) );
		if ( Settings::get( 'include_registered' ) ) {
			$handles = array_values( array_unique( array_merge( $handles, array_keys( $wp_styles->registered ) ) ) );
		}

		$rows = array();
		foreach ( $handles as $handle ) {
			if ( str_starts_with( (string) $handle, 'pin-css-audit' ) || ! isset( $wp_styles->registered[ $handle ] ) ) {
				continue;
			}

			$style  = $wp_styles->registered[ $handle ];
			$extra  = is_array( $style->extra ?? null ) ? $style->extra : array();
			$inline = array_merge( (array) ( $extra['before'] ?? array() ), (array) ( $extra['after'] ?? array() ) );
			$src    = is_string( $style->src ) ? $style->src : '';

			$rows[] = array(
				'handle'       => (string) $handle,
				'src'          => $src,
				'origin'       => $this->style_origin( $src, (string) $handle ),
				'dependencies' => array_values( (array) $style->deps ),
				'version'      => is_scalar( $style->ver ) ? (string) $style->ver : '',
				'media'        => is_string( $style->args ) ? $style->args : 'all',
				'registered'   => true,
				'enqueued'     => in_array( $handle, $wp_styles->queue, true ),
				'printed'      => in_array( $handle, $wp_styles->done, true ),
				'inline_bytes' => strlen( implode( "\n", array_map( 'strval', $inline ) ) ),
			);
		}

		return $rows;
	}

	private function style_origin( string $src, string $handle ): string {
		$value = strtolower( $src . ' ' . $handle );
		$map   = array(
			'PIN CSS Audit'  => array( 'pin-css-audit' ),
			'Elementor'      => array( 'elementor' ),
			'GenerateBlocks' => array( 'generateblocks', 'generate-blocks' ),
			'GeneratePress'  => array( 'generatepress', 'gp-premium' ),
			'WooCommerce'    => array( 'woocommerce', 'wc-' ),
			'Tutor LMS'      => array( 'tutor' ),
			'WordPress Core' => array( '/wp-includes/', '/wp-admin/', 'wp-block-' ),
		);

		foreach ( $map as $origin => $needles ) {
			foreach ( $needles as $needle ) {
				if ( str_contains( $value, $needle ) ) {
					return $origin;
				}
			}
		}

		if ( str_contains( $value, '/themes/' ) ) {
			return __( 'Tema', 'pin-css-audit' );
		}
		if ( str_contains( $value, '/plugins/' ) ) {
			return __( 'Plugin', 'pin-css-audit' );
		}

		return '' === $src ? __( 'Inline o generato', 'pin-css-audit' ) : __( 'Altro', 'pin-css-audit' );
	}

	/** @return array<int, array{name: string, count: int}> */
	private function blocks(): array {
		$post_id = Environment::current_post_id();
		$post    = $post_id > 0 ? get_post( $post_id ) : null;
		$counts  = array();

		if ( ! $post || ! has_blocks( $post->post_content ) ) {
			return array();
		}

		$walk = static function ( array $blocks ) use ( &$walk, &$counts ): void {
			foreach ( $blocks as $block ) {
				$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
				if ( '' !== $name ) {
					$counts[ $name ] = ( $counts[ $name ] ?? 0 ) + 1;
				}
				if ( ! empty( $block['innerBlocks'] ) ) {
					$walk( $block['innerBlocks'] );
				}
			}
		};
		$walk( parse_blocks( $post->post_content ) );

		ksort( $counts );
		$result = array();
		foreach ( $counts as $name => $count ) {
			$result[] = array( 'name' => $name, 'count' => $count );
		}
		return $result;
	}
}
