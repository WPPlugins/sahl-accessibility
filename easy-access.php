<?php
/**
 * Plugin Name:       Sahl Accessibility
 * Description:       A light accessibility toolbar for visitors: text size, spacing, contrast, reading guide and read aloud, with Arabic and Urdu support built in.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Saif Ur Rehman
 * Author URI:        https://devpulse360.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sahl-accessibility
 * Domain Path:       /languages
 *
 * @package Easy_Access
 */

defined( 'ABSPATH' ) || exit;

define( 'EASY_ACCESS_VERSION', '1.0.0' );
define( 'EASY_ACCESS_FILE', __FILE__ );
define( 'EASY_ACCESS_PATH', plugin_dir_path( __FILE__ ) );
define( 'EASY_ACCESS_URL', plugin_dir_url( __FILE__ ) );

require_once EASY_ACCESS_PATH . 'includes/class-autoloader.php';
Easy_Access\Autoloader::register();

register_activation_hook( __FILE__, array( 'Easy_Access\Installer', 'activate' ) );

// Boot on plugins_loaded so a Pro add-on (or anything else) can hook in first.
add_action( 'plugins_loaded', array( 'Easy_Access\Plugin', 'boot' ) );
