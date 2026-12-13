<?php
/**
 * Settings screen markup.
 *
 * Variables come from Settings_Page::render().
 *
 * @package Easy_Access
 *
 * @var array                               $tabs        Tab labels keyed by slug.
 * @var string                              $current_tab Active tab slug.
 * @var array                               $fields      Fields on the active tab.
 * @var array                               $values      Current values.
 * @var \Easy_Access\Admin\Field_Renderer   $renderer    Field printer.
 * @var bool                                $show_preview Whether the live preview is shown.
 */

use Easy_Access\Admin\Settings_Page;
use Easy_Access\Settings;

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap easy-access-admin">
	<h1 class="screen-reader-text"><?php esc_html_e( 'Sahl Accessibility', 'sahl-accessibility' ); ?></h1>

	<?php settings_errors(); ?>

	<div class="easy-access-admin__layout">
		<nav class="easy-access-admin__nav" aria-label="<?php esc_attr_e( 'Sahl Accessibility settings', 'sahl-accessibility' ); ?>">
			<p class="easy-access-admin__brand"><?php esc_html_e( 'Sahl Accessibility', 'sahl-accessibility' ); ?></p>
			<ul>
				<?php foreach ( $tabs as $easy_access_slug => $easy_access_label ) : ?>
					<li>
						<a href="<?php echo esc_url( Settings_Page::tab_url( $easy_access_slug ) ); ?>"
							<?php echo $easy_access_slug === $current_tab ? 'aria-current="page"' : ''; ?>>
							<?php echo esc_html( $easy_access_label ); ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<div class="easy-access-admin__main">
			<h2 class="easy-access-admin__title"><?php echo esc_html( $tabs[ $current_tab ] ); ?></h2>

			<?php if ( $fields ) : ?>
				<form method="post" action="options.php" class="easy-access-admin__form">
					<?php settings_fields( Settings_Page::GROUP ); ?>
					<input type="hidden" name="<?php echo esc_attr( Settings::OPTION . '[' . Settings::TAB_KEY . ']' ); ?>" value="<?php echo esc_attr( $current_tab ); ?>">

					<?php
					foreach ( $fields as $easy_access_key => $easy_access_field ) {
						$renderer->row( $easy_access_key, $easy_access_field, $values[ $easy_access_key ] );
					}
					?>

					<?php submit_button( __( 'Save changes', 'sahl-accessibility' ) ); ?>
				</form>
			<?php else : ?>
				<?php
				/**
				 * Prints the body of a tab that has no schema fields, such as a
				 * report screen added by an add-on.
				 *
				 * @param string $current_tab Active tab slug.
				 */
				do_action( 'easy_access_render_tab', $current_tab );
				?>
			<?php endif; ?>
		</div>

		<?php if ( $show_preview ) : ?>
			<aside class="easy-access-preview" aria-labelledby="easy-access-preview-title">
				<h2 id="easy-access-preview-title" class="easy-access-preview__title"><?php esc_html_e( 'Live preview', 'sahl-accessibility' ); ?></h2>
				<div class="easy-access-preview__bar" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'sahl-accessibility' ); ?>">
					<button type="button" class="button easy-access-preview__size" data-size="desktop" aria-pressed="true"><?php esc_html_e( 'Desktop', 'sahl-accessibility' ); ?></button>
					<button type="button" class="button easy-access-preview__size" data-size="phone" aria-pressed="false"><?php esc_html_e( 'Phone', 'sahl-accessibility' ); ?></button>
				</div>
				<div class="easy-access-preview__stage">
					<iframe id="easy-access-preview-frame" class="easy-access-preview__frame" title="<?php esc_attr_e( 'Your site with the Sahl Accessibility widget, using the values in this form', 'sahl-accessibility' ); ?>" tabindex="-1"></iframe>
				</div>
				<p class="easy-access-preview__note" id="easy-access-preview-status" role="status">
					<?php esc_html_e( 'This shows your home page with the values in the form. Nothing is saved until you press Save changes.', 'sahl-accessibility' ); ?>
				</p>
			</aside>
		<?php endif; ?>
	</div>
</div>
