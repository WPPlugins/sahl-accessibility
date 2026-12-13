<?php
/**
 * Admin settings screen.
 *
 * @package Easy_Access
 */

namespace Easy_Access\Admin;

use Easy_Access\Frontend\Preview;
use Easy_Access\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The Sahl Accessibility screen in wp-admin: menu entry, tabs, Settings API
 * registration and the admin assets.
 */
final class Settings_Page {

	/**
	 * Menu slug, also used in URLs.
	 */
	const SLUG = 'sahl-accessibility';

	/**
	 * Settings API group name.
	 */
	const GROUP = 'easy_access';

	/**
	 * Who may change the settings. Filterable so an agency can hand it to editors.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Settings store.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Hook suffix returned by add_menu_page(), used to load assets only here.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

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
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// options.php checks this capability on save, not manage_options, so both must agree.
		add_filter( 'option_page_capability_' . self::GROUP, array( $this, 'capability' ) );
	}

	/**
	 * Capability needed for this screen.
	 *
	 * @return string
	 */
	public function capability() {
		/**
		 * Filters who can manage Sahl Accessibility settings.
		 *
		 * @param string $capability Default manage_options.
		 */
		return (string) apply_filters( 'easy_access_capability', self::CAPABILITY );
	}

	/**
	 * Adds the top-level menu entry.
	 *
	 * @return void
	 */
	public function add_menu() {
		$this->hook_suffix = (string) add_menu_page(
			__( 'Sahl Accessibility', 'sahl-accessibility' ),
			__( 'Sahl Accessibility', 'sahl-accessibility' ),
			$this->capability(),
			self::SLUG,
			array( $this, 'render' ),
			'dashicons-universal-access-alt',
			81
		);
	}

	/**
	 * Registers the single option with its sanitize callback.
	 *
	 * @return void
	 */
	public function register_setting() {
		register_setting(
			self::GROUP,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this->settings, 'sanitize' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Tabs in display order, slug => label.
	 *
	 * @return array
	 */
	public function tabs() {
		$tabs = array(
			'general'   => __( 'General', 'sahl-accessibility' ),
			'design'    => __( 'Design', 'sahl-accessibility' ),
			'features'  => __( 'Features', 'sahl-accessibility' ),
			'languages' => __( 'Languages', 'sahl-accessibility' ),
		);

		/**
		 * Lets an add-on append its own tabs.
		 *
		 * @param array $tabs Tab labels keyed by slug.
		 */
		return (array) apply_filters( 'easy_access_admin_tabs', $tabs );
	}

	/**
	 * The tab in the URL, or the first tab when it's missing or unknown.
	 *
	 * @return string
	 */
	public function current_tab() {
		$tabs = $this->tabs();

		// Read-only switch between tabs; nothing is saved here, so no nonce is needed.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		return isset( $tabs[ $tab ] ) ? $tab : (string) key( $tabs );
	}

	/**
	 * Loads the admin CSS and JS on this screen only.
	 *
	 * @param string $hook_suffix Current admin screen.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style(
			'easy-access-admin',
			EASY_ACCESS_URL . 'assets/admin/admin.css',
			array(),
			EASY_ACCESS_VERSION
		);

		wp_enqueue_script(
			'easy-access-admin',
			EASY_ACCESS_URL . 'assets/admin/admin.js',
			array( 'wp-color-picker' ),
			EASY_ACCESS_VERSION,
			true
		);

		wp_add_inline_script(
			'easy-access-admin',
			'window.easyAccessAdmin = ' . wp_json_encode(
				array(
					'previewUrl'   => home_url( '/' ),
					'previewNonce' => wp_create_nonce( Preview::ACTION ),
					'optionName'   => Settings::OPTION,
					'i18n'         => array(
						/* translators: %s: title of a page. */
						'remove'    => __( 'Remove %s', 'sahl-accessibility' ),
						'searching' => __( 'Searching…', 'sahl-accessibility' ),
						'none'      => __( 'Nothing found. Try another word.', 'sahl-accessibility' ),
						/* translators: %d: number of search results. */
						'found'     => __( '%d results. Choose one to hide the widget there.', 'sahl-accessibility' ),
						'foundOne'  => __( '1 result. Choose it to hide the widget there.', 'sahl-accessibility' ),
						'added'     => __( 'Added.', 'sahl-accessibility' ),
						'failed'    => __( 'The search did not work. Reload the page and try again.', 'sahl-accessibility' ),
						'loading'   => __( 'Loading preview…', 'sahl-accessibility' ),
					),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Prints the screen.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( $this->capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to change these settings.', 'sahl-accessibility' ) );
		}

		$tabs        = $this->tabs();
		$current_tab = $this->current_tab();
		$values      = $this->settings->all();
		$renderer    = new Field_Renderer();
		$fields      = array_filter(
			$this->settings->schema(),
			static function ( $field ) use ( $current_tab ) {
				return $field['tab'] === $current_tab;
			}
		);

		// The preview belongs next to settings that change how the widget looks or acts.
		$show_preview = ! empty( $fields );

		require EASY_ACCESS_PATH . 'templates/admin/settings-page.php';
	}

	/**
	 * URL of a tab on this screen.
	 *
	 * @param string $tab Tab slug.
	 * @return string
	 */
	public static function tab_url( $tab ) {
		return add_query_arg(
			array(
				'page' => self::SLUG,
				'tab'  => $tab,
			),
			admin_url( 'admin.php' )
		);
	}
}
