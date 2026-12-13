<?php
/**
 * Decides where the visitor widget loads and hands it its config.
 *
 * @package Easy_Access
 */

namespace Easy_Access\Frontend;

use Easy_Access\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues the widget assets on public pages and passes the settings to
 * JavaScript as one JSON object. Nothing loads when the widget is off or
 * the page is on the hidden list.
 */
final class Widget_Loader {

	/**
	 * Script and style handle.
	 */
	const HANDLE = 'easy-access-widget';

	/**
	 * Settings store.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings store.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Registers WordPress hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Whether the widget belongs on the current request.
	 *
	 * @return bool
	 */
	public function should_load() {
		// The settings screen's preview shows the widget whatever the saved switches say.
		if ( Preview::is_active() ) {
			return true;
		}

		$load = (bool) $this->settings->get( 'enabled' );

		// Feeds, embeds and REST have no page for a toolbar to sit on.
		if ( $load && ( is_feed() || is_embed() || wp_is_json_request() ) ) {
			$load = false;
		}

		if ( $load ) {
			$page = $this->current_page_id();
			if ( $page ) {
				$hidden = array_map( 'intval', (array) $this->settings->get( 'hidden_pages' ) );
				$load   = ! in_array( $page, $hidden, true );
			}
		}

		/**
		 * Last word on loading the widget, e.g. to hide it on checkout.
		 *
		 * @param bool $load Whether the widget loads on this request.
		 */
		return (bool) apply_filters( 'easy_access_should_load', $load );
	}

	/**
	 * ID of the page being viewed, for the "Hide on pages" list.
	 *
	 * The blog page and the WooCommerce shop page are archives, not single
	 * pages, so WordPress doesn't report them as the queried post. They are
	 * looked up here so hiding them works like any other page.
	 *
	 * @return int Page or post ID, or 0 when the request isn't tied to one.
	 */
	private function current_page_id() {
		if ( is_singular() ) {
			return (int) get_queried_object_id();
		}

		if ( is_home() && ! is_front_page() ) {
			return (int) get_option( 'page_for_posts' );
		}

		if ( function_exists( 'is_shop' ) && function_exists( 'wc_get_page_id' ) && is_shop() ) {
			return max( 0, (int) wc_get_page_id( 'shop' ) );
		}

		return 0;
	}

	/**
	 * Enqueues the widget when it should load.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! $this->should_load() ) {
			return;
		}

		wp_enqueue_style(
			self::HANDLE,
			EASY_ACCESS_URL . 'assets/widget/widget.css',
			array(),
			EASY_ACCESS_VERSION
		);

		wp_enqueue_style(
			self::HANDLE . '-features',
			EASY_ACCESS_URL . 'assets/widget/features.css',
			array( self::HANDLE ),
			EASY_ACCESS_VERSION
		);

		wp_enqueue_script(
			self::HANDLE,
			EASY_ACCESS_URL . 'assets/widget/widget.js',
			array(),
			EASY_ACCESS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		// The code that applies the visitor's choices to the page. It waits for the widget script.
		wp_enqueue_script(
			self::HANDLE . '-features',
			EASY_ACCESS_URL . 'assets/widget/features.js',
			array( self::HANDLE ),
			EASY_ACCESS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_add_inline_script(
			self::HANDLE,
			'window.easyAccessConfig = ' . wp_json_encode( $this->client_config() ) . ';',
			'before'
		);
	}

	/**
	 * Settings the widget needs, in the shape the JavaScript reads.
	 *
	 * Only what the visitor UI uses goes out. Hidden page IDs and anything
	 * admin-only stay on the server.
	 *
	 * @return array
	 */
	public function client_config() {
		$s = $this->settings;

		$config = array(
			'version'   => EASY_ACCESS_VERSION,
			'position'  => $s->get( 'tab_position' ),
			// Empty means "use the word for Access in the visitor's language", which the script knows.
			'label'     => (string) $s->get( 'tab_label' ),
			'langBase'  => EASY_ACCESS_URL . 'assets/widget/lang/',
			'quickBar'  => (bool) $s->get( 'show_quick_bar' ),
			'skipLink'  => (bool) $s->get( 'skip_link' ),
			// In the settings preview the widget opens by itself and keeps nothing in the visitor's storage.
			'preview'   => Preview::is_active(),
			'design'    => array(
				'accent'      => $s->get( 'accent_color' ),
				'theme'       => $s->get( 'panel_theme' ),
				'shape'       => $s->get( 'tab_shape' ),
				'radius'      => (int) $s->get( 'corner_radius' ),
				'headingFont' => $s->get( 'heading_font' ),
			),
			'features'  => array(
				'profiles' => array_values( (array) $s->get( 'profiles' ) ),
				'reading'  => array_values( (array) $s->get( 'reading' ) ),
				'tools'    => array_values( (array) $s->get( 'tools' ) ),
			),
			'languages' => array(
				'available'     => array_values( (array) $s->get( 'languages' ) ),
				'default'       => $s->get( 'default_language' ),
				'showSwitch'    => (bool) $s->get( 'show_language_switch' ),
				'autoRtl'       => (bool) $s->get( 'auto_rtl' ),
				'siteLocale'    => $this->page_locale(),
				'siteDirection' => is_rtl() ? 'rtl' : 'ltr',
			),
		);

		/**
		 * Filters the config sent to the widget script.
		 *
		 * @param array $config Widget config.
		 */
		return (array) apply_filters( 'easy_access_client_config', $config );
	}

	/**
	 * Locale of the page being viewed.
	 *
	 * WPML and Polylang both filter the locale for the current page, so
	 * determine_locale() already follows them. When the admin turns that off,
	 * fall back to the site's own language.
	 *
	 * @return string
	 */
	private function page_locale() {
		if ( $this->settings->get( 'follow_multilingual' ) ) {
			return determine_locale();
		}

		// WordPress stores an empty WPLANG for US English.
		$site_locale = (string) get_option( 'WPLANG' );
		return '' !== $site_locale ? $site_locale : 'en_US';
	}
}
