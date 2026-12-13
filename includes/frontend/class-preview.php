<?php
/**
 * Lets the settings screen show the widget with unsaved values.
 *
 * @package Easy_Access
 */

namespace Easy_Access\Frontend;

use Easy_Access\Admin\Settings_Page;
use Easy_Access\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Turns on preview mode for a front-end request.
 *
 * The settings screen shows the site in an iframe. Its address carries a
 * nonce and the form's current values. Only someone who may change the
 * settings gets a preview, and nothing is saved.
 */
final class Preview {

	/**
	 * Query argument that holds the nonce.
	 */
	const QUERY = 'easy_access_preview';

	/**
	 * Nonce action.
	 */
	const ACTION = 'easy_access_preview';

	/**
	 * Whether this request is a preview.
	 *
	 * @var bool
	 */
	private static $active = false;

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
		// Before wp_enqueue_scripts, which reads the settings.
		add_action( 'template_redirect', array( $this, 'maybe_start' ), 1 );
	}

	/**
	 * True while a preview request is being served.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return self::$active;
	}

	/**
	 * Starts preview mode when the request carries a valid nonce.
	 *
	 * @return void
	 */
	public function maybe_start() {
		if ( ! isset( $_GET[ self::QUERY ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_GET[ self::QUERY ] ) );

		/** This filter is documented in includes/admin/class-settings-page.php. */
		$capability = (string) apply_filters( 'easy_access_capability', Settings_Page::CAPABILITY );

		if ( ! wp_verify_nonce( $nonce, self::ACTION ) || ! current_user_can( $capability ) ) {
			return;
		}

		// The values are cleaned by Settings::preview(), so the raw string is safe to parse.
		$raw    = isset( $_GET['ea'] ) ? wp_unslash( $_GET['ea'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$parsed = array();
		parse_str( is_string( $raw ) ? $raw : '', $parsed );
		$input = isset( $parsed[ Settings::OPTION ] ) && is_array( $parsed[ Settings::OPTION ] ) ? $parsed[ Settings::OPTION ] : array();

		$this->settings->preview( $input );
		self::$active = true;

		// A cached copy would show old values. DONOTCACHEPAGE is the shared
		// name page cache plugins read, so it can't carry our prefix.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}
		nocache_headers();

		// The nonce is in the address. Keep it out of the Referer header that
		// links and third-party scripts on the page would otherwise receive,
		// and keep the preview out of search engines.
		if ( ! headers_sent() ) {
			header( 'Referrer-Policy: no-referrer' );
			header( 'X-Robots-Tag: noindex, nofollow' );
		}
		do_action( 'litespeed_control_set_nocache', 'Sahl Accessibility preview' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		add_filter( 'show_admin_bar', '__return_false' );
	}
}
