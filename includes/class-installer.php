<?php
/**
 * Activation and version upgrades.
 *
 * @package Easy_Access
 */

namespace Easy_Access;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the stored data in step with the plugin version.
 *
 * Settings are not written on activation. Settings::all() fills gaps from the
 * defaults, so a fresh site works without a database row, and network
 * activation on multisite needs no loop over every site.
 */
final class Installer {

	/**
	 * Option that records which plugin version last touched this site.
	 */
	const VERSION_OPTION = 'easy_access_version';

	/**
	 * Activation hook.
	 *
	 * @return void
	 */
	public static function activate() {
		self::maybe_upgrade();
	}

	/**
	 * Runs once per site after the plugin files change version.
	 *
	 * Must not touch translated strings: it runs on plugins_loaded, before
	 * translations are ready.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		$stored = get_option( self::VERSION_OPTION );

		if ( EASY_ACCESS_VERSION === $stored ) {
			return;
		}

		// Data migrations go here when a release changes the settings shape,
		// guarded by version_compare( $stored, 'x.y.z', '<' ).

		// 0.4.0 added the Readable font tool. A saved list of tools would
		// otherwise leave it switched off until the admin visits Features.
		if ( $stored && version_compare( (string) $stored, '0.4.0', '<' ) ) {
			$saved = get_option( Settings::OPTION );
			if ( is_array( $saved ) && isset( $saved['tools'] ) && is_array( $saved['tools'] ) && ! in_array( 'readable_font', $saved['tools'], true ) ) {
				$saved['tools'][] = 'readable_font';
				update_option( Settings::OPTION, $saved );
			}
		}

		update_option( self::VERSION_OPTION, EASY_ACCESS_VERSION, true );
	}
}
