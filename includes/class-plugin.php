<?php
/**
 * Plugin bootstrap.
 *
 * @package Easy_Access
 */

namespace Easy_Access;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin's parts together. Kept small on purpose: each part
 * registers its own hooks, this class only decides which parts load.
 */
final class Plugin {

	/**
	 * Guards against a second boot if plugins_loaded fires twice in tests.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Shared settings instance.
	 *
	 * @var Settings|null
	 */
	private static $settings = null;

	/**
	 * Starts the plugin. Hooked to plugins_loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		Installer::maybe_upgrade();

		$settings = self::settings();

		( new Cache_Purger() )->hooks();

		if ( is_admin() ) {
			( new Admin\Settings_Page( $settings ) )->hooks();
			( new Admin\Page_Search() )->hooks();
			( new Admin\Compare_Tab() )->hooks();
			add_filter( 'plugin_action_links_' . plugin_basename( EASY_ACCESS_FILE ), array( __CLASS__, 'add_settings_link' ) );
		}

		// wp_enqueue_scripts never fires in wp-admin, so this is safe to add everywhere.
		( new Frontend\Preview( $settings ) )->hooks();
		( new Frontend\Widget_Loader( $settings ) )->hooks();
	}

	/**
	 * Returns the shared settings object, for add-ons that need to read values.
	 *
	 * @return Settings
	 */
	public static function settings() {
		if ( null === self::$settings ) {
			self::$settings = new Settings();
		}
		return self::$settings;
	}

	/**
	 * Adds a Settings link next to Deactivate on the Plugins screen.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public static function add_settings_link( $links ) {
		$url = admin_url( 'admin.php?page=' . Admin\Settings_Page::SLUG );

		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html__( 'Settings', 'sahl-accessibility' ) )
		);

		return $links;
	}
}
