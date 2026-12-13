<?php
/**
 * Search behind the "Hide on pages" picker.
 *
 * @package Easy_Access
 */

namespace Easy_Access\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Answers the picker's AJAX search with up to 20 published pages, posts or
 * other public content that match, so a site with thousands of pages never
 * has to print them all into one list.
 */
final class Page_Search {

	/**
	 * AJAX action and nonce action.
	 */
	const ACTION = 'easy_access_search_pages';

	/**
	 * Most results one search returns.
	 */
	const LIMIT = 20;

	/**
	 * Registers WordPress hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'handle' ) );
	}

	/**
	 * Post types a visitor can see on the front end, without media.
	 *
	 * @return string[]
	 */
	public static function post_types() {
		$types = get_post_types( array( 'public' => true ) );
		unset( $types['attachment'] );
		return array_values( $types );
	}

	/**
	 * Short label for a post's type, e.g. "Page" or "Product".
	 *
	 * @param string $post_type Post type name.
	 * @return string
	 */
	public static function type_label( $post_type ) {
		$object = get_post_type_object( $post_type );
		return $object ? $object->labels->singular_name : $post_type;
	}

	/**
	 * Sends the search results as JSON.
	 *
	 * @return void
	 */
	public function handle() {
		check_ajax_referer( self::ACTION, 'nonce' );

		/** This filter is documented in includes/admin/class-settings-page.php. */
		$capability = (string) apply_filters( 'easy_access_capability', Settings_Page::CAPABILITY );

		if ( ! current_user_can( $capability ) ) {
			wp_send_json_error( null, 403 );
		}

		$term  = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$query = new \WP_Query(
			array(
				'post_type'              => self::post_types(),
				'post_status'            => 'publish',
				's'                      => $term,
				'posts_per_page'         => self::LIMIT,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$found = array();
		foreach ( $query->posts as $post ) {
			$title   = get_the_title( $post );
			$found[] = array(
				'id'    => (int) $post->ID,
				'title' => '' !== $title ? $title : __( '(no title)', 'sahl-accessibility' ),
				'type'  => self::type_label( $post->post_type ),
			);
		}

		wp_send_json_success( array( 'results' => $found ) );
	}
}
