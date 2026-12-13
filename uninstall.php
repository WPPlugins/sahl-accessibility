<?php
/**
 * Removes everything Sahl Accessibility stored, when the plugin is deleted.
 *
 * Visitor choices live in each visitor's browser (localStorage), so the
 * server has nothing of theirs to clean up.
 *
 * @package Easy_Access
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the plugin's options on the current site.
 *
 * @return void
 */
function easy_access_delete_site_data() {
	delete_option( 'easy_access_settings' );
	delete_option( 'easy_access_version' );
}

if ( is_multisite() ) {
	$easy_access_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $easy_access_site_ids as $easy_access_site_id ) {
		switch_to_blog( (int) $easy_access_site_id );
		easy_access_delete_site_data();
		restore_current_blog();
	}
} else {
	easy_access_delete_site_data();
}
