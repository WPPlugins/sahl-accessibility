<?php
/**
 * Clears page caches after the settings change.
 *
 * @package Easy_Access
 */

namespace Easy_Access;

defined( 'ABSPATH' ) || exit;

/**
 * The widget config is printed into every page, so a cached page keeps
 * showing the old position, label or features after an admin saves.
 *
 * Only cache plugins with a documented purge call are handled here. A host
 * level cache (a CDN, a server cache) has to be cleared on the host's side,
 * or by hooking easy_access_purge_cache.
 */
final class Cache_Purger {

	/**
	 * Registers WordPress hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		// update_option_* only fires when the value changed, add_option_* covers the first save.
		add_action( 'update_option_' . Settings::OPTION, array( $this, 'purge' ) );
		add_action( 'add_option_' . Settings::OPTION, array( $this, 'purge' ) );
	}

	/**
	 * Asks each known cache plugin to drop its stored pages.
	 *
	 * @return void
	 */
	public function purge() {
		// LiteSpeed Cache documents this action for other plugins.
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}

		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}

		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}

		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}

		/**
		 * Runs after the known cache plugins were asked to purge. Hook a host
		 * or cache plugin that isn't covered above.
		 */
		do_action( 'easy_access_purge_cache' );
	}
}
