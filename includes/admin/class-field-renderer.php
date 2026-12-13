<?php
/**
 * Prints form controls from the settings schema.
 *
 * @package Easy_Access
 */

namespace Easy_Access\Admin;

use Easy_Access\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a schema entry into its form control.
 *
 * Every value is escaped at the point of output. Labels come from the schema
 * and are escaped too, since an add-on can supply them.
 */
final class Field_Renderer {

	/**
	 * Prints one field row: label, control and help text.
	 *
	 * @param string $key   Setting name.
	 * @param array  $field Field definition.
	 * @param mixed  $value Current value.
	 * @return void
	 */
	public function row( $key, array $field, $value ) {
		$id      = 'easy-access-' . str_replace( '_', '-', $key );
		$help_id = $id . '-help';
		$help    = isset( $field['help'] ) ? $field['help'] : '';
		$grouped = in_array( $field['type'], array( 'multicheck' ), true );

		echo '<div class="easy-access-field easy-access-field--' . esc_attr( $field['type'] ) . '">';

		if ( ! $grouped ) {
			printf( '<label class="easy-access-field__label" for="%s">%s</label>', esc_attr( $id ), esc_html( $field['label'] ) );
		}

		echo '<div class="easy-access-field__control">';
		$this->control( $key, $field, $value, $id, $help ? $help_id : '' );

		if ( $help ) {
			printf( '<p class="description" id="%s">%s</p>', esc_attr( $help_id ), esc_html( $help ) );
		}

		echo '</div></div>';
	}

	/**
	 * Prints the input itself.
	 *
	 * @param string $key     Setting name.
	 * @param array  $field   Field definition.
	 * @param mixed  $value   Current value.
	 * @param string $id      Element id.
	 * @param string $help_id Id of the help text, or empty.
	 * @return void
	 */
	private function control( $key, array $field, $value, $id, $help_id ) {
		$name      = Settings::OPTION . '[' . $key . ']';
		$described = $help_id ? sprintf( ' aria-describedby="%s"', esc_attr( $help_id ) ) : '';

		switch ( $field['type'] ) {
			case 'toggle':
				printf(
					'<input type="checkbox" class="easy-access-switch" id="%1$s" name="%2$s" value="1" role="switch"%3$s%4$s>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( (bool) $value, true, false ),
					$described // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr() above.
				);
				break;

			case 'select':
				printf( '<select id="%1$s" name="%2$s"%3$s>', esc_attr( $id ), esc_attr( $name ), $described ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr() above.
				foreach ( $field['choices'] as $choice => $label ) {
					printf(
						'<option value="%1$s"%2$s>%3$s</option>',
						esc_attr( $choice ),
						selected( (string) $value, (string) $choice, false ),
						esc_html( $label )
					);
				}
				echo '</select>';
				break;

			case 'text':
				printf(
					'<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s" maxlength="%5$d"%6$s>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ),
					isset( $field['max_length'] ) ? (int) $field['max_length'] : 200,
					$described // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr() above.
				);
				break;

			case 'color':
				printf(
					'<input type="text" class="easy-access-color" id="%1$s" name="%2$s" value="%3$s" data-default-color="%4$s"%5$s>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( $field['default'] ),
					$described // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr() above.
				);
				break;

			case 'number':
				printf(
					'<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$d" min="%4$d" max="%5$d" step="%6$d"%7$s>',
					esc_attr( $id ),
					esc_attr( $name ),
					(int) $value,
					(int) $field['min'],
					(int) $field['max'],
					isset( $field['step'] ) ? (int) $field['step'] : 1,
					$described // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr() above.
				);
				if ( ! empty( $field['unit'] ) ) {
					echo ' <span class="easy-access-field__unit">' . esc_html( $field['unit'] ) . '</span>';
				}
				break;

			case 'multicheck':
				$picked = (array) $value;
				printf( '<fieldset%s><legend class="easy-access-field__label">%s</legend>', $described, esc_html( $field['label'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr() above.
				foreach ( $field['choices'] as $choice => $label ) {
					printf(
						'<label class="easy-access-check"><input type="checkbox" name="%1$s[]" value="%2$s"%3$s> %4$s</label>',
						esc_attr( $name ),
						esc_attr( $choice ),
						checked( in_array( (string) $choice, $picked, true ), true, false ),
						esc_html( $label )
					);
				}
				echo '</fieldset>';
				break;

			case 'pages':
				$this->pages_control( $id, $name, (array) $value, $described );
				break;
		}
	}

	/**
	 * Searchable picker for pages, posts and other public content.
	 *
	 * Only the chosen items are printed, as a plain multi-select. That keeps
	 * the stored format (an array of IDs) and works on its own; admin.js adds
	 * the search box and the chips, and finds more content over AJAX, so a
	 * site with thousands of pages never prints them all.
	 *
	 * @param string $id        Element id.
	 * @param string $name      Input name.
	 * @param int[]  $picked    Selected IDs.
	 * @param string $described Prepared aria-describedby attribute.
	 * @return void
	 */
	private function pages_control( $id, $name, array $picked, $described ) {
		$ids   = array_values( array_filter( array_map( 'absint', $picked ) ) );
		$posts = $ids ? get_posts(
			array(
				'post__in'       => $ids,
				'post_type'      => Page_Search::post_types(),
				'post_status'    => 'publish',
				'posts_per_page' => count( $ids ),
				'orderby'        => 'post__in',
			)
		) : array();

		printf(
			'<div class="easy-access-picker" data-nonce="%1$s" data-ajax="%2$s" data-action="%3$s">',
			esc_attr( wp_create_nonce( Page_Search::ACTION ) ),
			esc_url( admin_url( 'admin-ajax.php' ) ),
			esc_attr( Page_Search::ACTION )
		);

		printf( '<select id="%1$s" name="%2$s[]" multiple size="4"%3$s>', esc_attr( $id ), esc_attr( $name ), $described ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr() above.
		foreach ( $posts as $post ) {
			$title = get_the_title( $post );
			printf(
				'<option value="%1$d" data-type="%2$s" selected>%3$s</option>',
				(int) $post->ID,
				esc_attr( Page_Search::type_label( $post->post_type ) ),
				esc_html( '' !== $title ? $title : __( '(no title)', 'sahl-accessibility' ) )
			);
		}
		echo '</select></div>';
	}
}
