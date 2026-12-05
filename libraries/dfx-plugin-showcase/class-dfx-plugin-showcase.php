<?php
/**
 * The catalog of the author's other plugins, shown in a tab of each plugin's settings page.
 *
 * Only the newest bundled copy of this file is loaded (see load.php).
 *
 * @package DFX_Plugin_Showcase
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prints the catalog bundled in catalog.json as plugin cards.
 *
 * No network: the list ships with each plugin and is refreshed with its releases. The only
 * external resources are the plugin icons, served by WordPress.org (ps.w.org), as in WordPress's
 * own plugin installer.
 */
final class DFX_Plugin_Showcase {

	private const VERSION = '1.1.0';

	private const SCHEMA = 1;

	/**
	 * Cache key used by copies before 1.1.0, which downloaded the catalog. Deleted on render.
	 */
	private const LEGACY_TRANSIENT = 'dfx_plugin_showcase_catalog';

	/**
	 * English texts, used when the catalog has none for the user's language.
	 */
	private const STRINGS = array(
		'label'     => 'More plugins',
		'intro'     => 'Other plugins by the same author that may be useful to you.',
		'install'   => 'Install',
		'details'   => 'More details',
		'active'    => 'Active',
		'installed' => 'Installed',
		'empty'     => 'There are no other plugins to show right now.',
	);

	/**
	 * The single instance.
	 *
	 * @var DFX_Plugin_Showcase|null
	 */
	private static $instance = null;

	/**
	 * The catalog for this request.
	 *
	 * @var array|null
	 */
	private $catalog = null;

	/**
	 * Returns the single instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * The tab's label.
	 */
	public function label(): string {
		return $this->text( 'label', $this->catalog() );
	}

	/**
	 * Prints the catalog.
	 *
	 * @param array $args See dfx_plugin_showcase_render().
	 */
	public function render( array $args ): void {
		$catalog = $this->catalog();
		$exclude = array_map( 'strval', (array) ( $args['exclude'] ?? array() ) );
		$plugins = array();

		foreach ( $catalog['plugins'] as $plugin ) {
			if ( ! in_array( $plugin['id'], $exclude, true ) ) {
				$plugins[] = $plugin;
			}
		}

		$can_install = current_user_can( 'install_plugins' );

		if ( $can_install ) {
			add_thickbox();
		}

		$this->print_styles();

		echo '<div class="dfx-showcase">';
		echo '<p class="dfx-showcase-intro">' . esc_html( $this->text( 'intro', $catalog ) ) . '</p>';

		if ( array() === $plugins ) {
			echo '<p>' . esc_html( $this->text( 'empty', $catalog ) ) . '</p></div>';
			return;
		}

		echo '<div class="dfx-showcase-grid">';

		foreach ( $plugins as $plugin ) {
			$this->render_card( $plugin, $catalog, $can_install );
		}

		echo '</div></div>';
	}

	/**
	 * Prints one plugin's card.
	 *
	 * @param array $plugin      Catalog entry.
	 * @param array $catalog     The catalog, for its texts.
	 * @param bool  $can_install Whether the user may install plugins.
	 */
	private function render_card( array $plugin, array $catalog, bool $can_install ): void {
		$status      = $this->status( $plugin );
		$description = $this->localized( $plugin['description'] );

		echo '<div class="dfx-showcase-card">';

		if ( '' !== $plugin['icon'] ) {
			echo '<img class="dfx-showcase-icon" src="' . esc_url( $plugin['icon'] ) . '" alt="" width="64" height="64" loading="lazy" />';
		}

		echo '<div class="dfx-showcase-body">';
		echo '<h3>' . esc_html( $plugin['name'] ) . '</h3>';

		if ( '' !== $description ) {
			echo '<p>' . esc_html( $description ) . '</p>';
		}

		echo '<p class="dfx-showcase-actions">';

		if ( '' !== $status ) {
			echo '<span class="dfx-showcase-status">' . esc_html( $this->text( $status, $catalog ) ) . '</span> ';
		} elseif ( $can_install && '' !== $plugin['wporg'] ) {
			$url = add_query_arg(
				array(
					'tab'       => 'plugin-information',
					'plugin'    => $plugin['wporg'],
					'TB_iframe' => 'true',
					'width'     => 772,
					'height'    => 600,
				),
				self_admin_url( 'plugin-install.php' )
			);

			echo '<a class="button thickbox open-plugin-details-modal" href="' . esc_url( $url ) . '">' . esc_html( $this->text( 'install', $catalog ) ) . '</a> ';
		}

		echo '<a href="' . esc_url( $plugin['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $this->text( 'details', $catalog ) ) . '</a>';
		echo '</p></div></div>';
	}

	/**
	 * Whether the plugin is active or installed here: '' when it is neither.
	 *
	 * @param array $plugin Catalog entry.
	 * @return string 'active', 'installed' or ''.
	 */
	private function status( array $plugin ): string {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$status = '';

		foreach ( array_keys( get_plugins() ) as $file ) {
			if ( ! in_array( dirname( $file ), $plugin['dirs'], true ) ) {
				continue;
			}

			if ( is_plugin_active( $file ) ) {
				return 'active';
			}

			$status = 'installed';
		}

		return $status;
	}

	/**
	 * The catalog bundled with this copy, read once per request. The first render also deletes
	 * the catalog that older copies downloaded and cached.
	 *
	 * @return array{strings: array, plugins: array}
	 */
	private function catalog(): array {
		if ( null === $this->catalog ) {
			delete_transient( self::LEGACY_TRANSIENT );
			$this->catalog = $this->bundled();
		}

		return $this->catalog;
	}

	/**
	 * The catalog bundled with this copy.
	 *
	 * @return array{strings: array, plugins: array}
	 */
	private function bundled(): array {
		$json = is_readable( __DIR__ . '/catalog.json' ) ? (string) file_get_contents( __DIR__ . '/catalog.json' ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.

		return $this->parse( $json ) ?? array(
			'strings' => array(),
			'plugins' => array(),
		);
	}

	/**
	 * Parses and validates a catalog. Anything unexpected in an entry drops the entry, and
	 * only https URLs are kept.
	 *
	 * @param string $json Catalog JSON.
	 * @return array{strings: array, plugins: array}|null Null when it is not a catalog.
	 */
	private function parse( string $json ): ?array {
		$data = json_decode( $json, true );

		if ( ! is_array( $data ) || self::SCHEMA !== ( $data['schema'] ?? null ) || ! isset( $data['plugins'] ) || ! is_array( $data['plugins'] ) ) {
			return null;
		}

		$plugins = array();

		foreach ( $data['plugins'] as $entry ) {
			if ( ! is_array( $entry ) || empty( $entry['id'] ) || empty( $entry['name'] ) || ! $this->is_https( $entry['url'] ?? '' ) ) {
				continue;
			}

			$id    = sanitize_key( (string) $entry['id'] );
			$wporg = isset( $entry['wporg'] ) ? sanitize_key( (string) $entry['wporg'] ) : '';
			$dirs  = isset( $entry['dirs'] ) && is_array( $entry['dirs'] ) ? $entry['dirs'] : array_filter( array( $wporg, '' !== $wporg ? $wporg . '-premium' : '' ) );

			$plugins[] = array(
				'id'          => $id,
				'name'        => sanitize_text_field( (string) $entry['name'] ),
				'description' => $this->texts( $entry['description'] ?? array() ),
				'url'         => (string) $entry['url'],
				'icon'        => $this->is_https( $entry['icon'] ?? '' ) ? (string) $entry['icon'] : '',
				'wporg'       => $wporg,
				'dirs'        => array_values( array_map( 'sanitize_file_name', array_map( 'strval', $dirs ) ) ),
			);
		}

		$strings = array();

		foreach ( ( isset( $data['strings'] ) && is_array( $data['strings'] ) ? $data['strings'] : array() ) as $lang => $texts ) {
			$strings[ sanitize_key( (string) $lang ) ] = $this->texts( $texts );
		}

		return array(
			'strings' => $strings,
			'plugins' => $plugins,
		);
	}

	/**
	 * Keeps the string values of a map, as plain text.
	 *
	 * @param mixed $texts Language or key => text.
	 * @return array<string, string>
	 */
	private function texts( $texts ): array {
		$clean = array();

		foreach ( is_array( $texts ) ? $texts : array() as $key => $text ) {
			if ( is_string( $text ) ) {
				$clean[ sanitize_key( (string) $key ) ] = sanitize_text_field( $text );
			}
		}

		return $clean;
	}

	/**
	 * Whether a value is an https URL.
	 *
	 * @param mixed $url Value.
	 */
	private function is_https( $url ): bool {
		return is_string( $url ) && 'https' === wp_parse_url( $url, PHP_URL_SCHEME );
	}

	/**
	 * One of the tab's texts, in the user's language when the catalog has it.
	 *
	 * @param string $key     Key of self::STRINGS.
	 * @param array  $catalog The catalog.
	 */
	private function text( string $key, array $catalog ): string {
		foreach ( $this->languages() as $lang ) {
			if ( ! empty( $catalog['strings'][ $lang ][ $key ] ) ) {
				return $catalog['strings'][ $lang ][ $key ];
			}
		}

		return self::STRINGS[ $key ] ?? '';
	}

	/**
	 * A text from a language => text map, in the user's language, else English, else any.
	 *
	 * @param array<string, string> $texts Language => text.
	 */
	private function localized( array $texts ): string {
		foreach ( array_merge( $this->languages(), array( 'en' ) ) as $lang ) {
			if ( ! empty( $texts[ $lang ] ) ) {
				return $texts[ $lang ];
			}
		}

		return (string) reset( $texts );
	}

	/**
	 * The user's language keys, most specific first: es_es, es.
	 *
	 * @return string[]
	 */
	private function languages(): array {
		$locale = strtolower( function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale() );

		return array_unique( array( sanitize_key( $locale ), substr( $locale, 0, 2 ) ) );
	}

	/**
	 * Queues the tab's styles, once. They are inline CSS on a handle with no file, so WordPress
	 * prints them in the page head, or in the footer when the tab is rendered after the head.
	 */
	private function print_styles(): void {
		if ( wp_style_is( 'dfx-plugin-showcase', 'enqueued' ) ) {
			return;
		}

		wp_register_style( 'dfx-plugin-showcase', false, array(), self::VERSION );
		wp_enqueue_style( 'dfx-plugin-showcase' );
		wp_add_inline_style(
			'dfx-plugin-showcase',
			'.dfx-showcase-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:16px;margin-top:12px}'
			. '.dfx-showcase-card{display:flex;gap:14px;align-items:flex-start;background:#fff;border:1px solid #dcdcde;border-radius:4px;padding:16px}'
			. '.dfx-showcase-icon{flex:none;width:64px;height:64px;border-radius:4px}'
			. '.dfx-showcase-body h3{margin:0 0 6px;font-size:14px}'
			. '.dfx-showcase-body p{margin:0 0 10px}'
			. '.dfx-showcase-actions{display:flex;gap:12px;align-items:center;flex-wrap:wrap}'
			. '.dfx-showcase-status{color:#00a32a;font-weight:600}'
		);
	}
}
