<?php
/**
 * Class autoloader.
 *
 * @package Easy_Access
 */

namespace Easy_Access;

defined( 'ABSPATH' ) || exit;

/**
 * Loads plugin classes on demand, following the WordPress file naming rule.
 *
 * Easy_Access\Admin\Settings_Page lives in includes/admin/class-settings-page.php.
 * A dozen files don't justify Composer and a vendor folder, so this small map
 * does the job.
 */
final class Autoloader {

	/**
	 * Namespace prefix this loader is responsible for.
	 */
	const PREFIX = __NAMESPACE__ . '\\';

	/**
	 * Registers the loader with PHP.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Requires the file for a class, if the class belongs to this plugin.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function load( $class_name ) {
		if ( 0 !== strpos( $class_name, self::PREFIX ) ) {
			return;
		}

		$parts = explode( '\\', substr( $class_name, strlen( self::PREFIX ) ) );
		$class = array_pop( $parts );
		$dir   = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$file  = EASY_ACCESS_PATH . 'includes/' . $dir . 'class-' . str_replace( '_', '-', strtolower( $class ) ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
