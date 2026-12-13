<?php
/**
 * The "Free vs Pro" tab.
 *
 * @package Easy_Access
 */

namespace Easy_Access\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * An honest list of what this plugin does today and what the separate Pro
 * add-on is planned to add. Nothing here is locked or switched off: every
 * feature of this plugin works fully, and the add-on is a different plugin.
 */
final class Compare_Tab {

	/**
	 * Tab slug.
	 */
	const SLUG = 'compare';

	/**
	 * Registers WordPress hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'easy_access_admin_tabs', array( $this, 'add_tab' ) );
		add_action( 'easy_access_render_tab', array( $this, 'render' ) );
	}

	/**
	 * Appends the tab after the settings tabs.
	 *
	 * @param array $tabs Tab labels keyed by slug.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$tabs[ self::SLUG ] = __( 'Free vs Pro', 'sahl-accessibility' );
		return $tabs;
	}

	/**
	 * Rows of the table: label, in this plugin, planned for Pro.
	 *
	 * @return array[]
	 */
	private function rows() {
		return array(
			array( __( 'Text size and spacing', 'sahl-accessibility' ), true, true ),
			array( __( 'Contrast, night, cream and accent colors', 'sahl-accessibility' ), true, true ),
			array( __( 'Four profiles: Focus, Low vision, Calm, Dyslexia', 'sahl-accessibility' ), true, true ),
			array( __( 'Reading guide and readable font', 'sahl-accessibility' ), true, true ),
			array( __( 'Read aloud with the browser voices', 'sahl-accessibility' ), true, true ),
			array( __( 'Highlight links, stop animations, large cursor', 'sahl-accessibility' ), true, true ),
			array( __( 'Skip to content link', 'sahl-accessibility' ), true, true ),
			array( __( 'English, Spanish, Arabic and Urdu with right-to-left layout', 'sahl-accessibility' ), true, true ),
			array( __( 'Page checker that finds accessibility problems', 'sahl-accessibility' ), false, true ),
			array( __( 'Accessibility statement generator', 'sahl-accessibility' ), false, true ),
			array( __( 'Color-blind filters', 'sahl-accessibility' ), false, true ),
			array( __( 'Voice control and keyboard shortcuts', 'sahl-accessibility' ), false, true ),
			array( __( 'Usage statistics without personal data', 'sahl-accessibility' ), false, true ),
		);
	}

	/**
	 * Prints the table when this tab is open.
	 *
	 * @param string $current_tab Active tab slug.
	 * @return void
	 */
	public function render( $current_tab ) {
		if ( self::SLUG !== $current_tab ) {
			return;
		}

		/**
		 * Address of the Pro add-on's page. Empty until there is one to link to.
		 *
		 * @param string $url Page address.
		 */
		$url = (string) apply_filters( 'easy_access_pro_url', '' );
		?>
		<p class="easy-access-admin__lead">
			<?php esc_html_e( 'Everything ticked in the “This plugin” column works fully in this plugin, with no limits and no trial period. Pro is planned as a separate add-on plugin that you would install next to this one. It does not exist yet, and nothing in this plugin is held back for it.', 'sahl-accessibility' ); ?>
		</p>

		<table class="easy-access-compare">
			<caption class="screen-reader-text"><?php esc_html_e( 'What this plugin includes and what the Pro add-on is planned to add', 'sahl-accessibility' ); ?></caption>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Feature', 'sahl-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'This plugin', 'sahl-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Pro add-on (planned)', 'sahl-accessibility' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $this->rows() as $row ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $row[0] ); ?></th>
						<?php foreach ( array( $row[1], $row[2] ) as $has ) : ?>
							<td class="<?php echo $has ? 'is-yes' : 'is-no'; ?>">
								<span aria-hidden="true"><?php echo $has ? '&#10003;' : '&mdash;'; ?></span>
								<span class="screen-reader-text"><?php echo $has ? esc_html__( 'Included', 'sahl-accessibility' ) : esc_html__( 'Not included', 'sahl-accessibility' ); ?></span>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php if ( '' !== $url ) : ?>
			<p><a class="button" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Learn about the Pro add-on', 'sahl-accessibility' ); ?></a></p>
		<?php endif; ?>
		<?php
	}
}
