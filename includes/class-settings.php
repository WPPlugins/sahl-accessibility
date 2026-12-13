<?php
/**
 * Settings schema, defaults and sanitizing.
 *
 * @package Easy_Access
 */

namespace Easy_Access;

defined( 'ABSPATH' ) || exit;

/**
 * One place that knows every setting.
 *
 * The schema drives three things: default values, the admin form, and
 * sanitizing. Adding a setting means adding one array entry here, nothing
 * else. Everything is stored in a single option so the front end costs one
 * autoloaded row.
 */
final class Settings {

	/**
	 * Option name in wp_options.
	 */
	const OPTION = 'easy_access_settings';

	/**
	 * Hidden form key that tells sanitize() which tab was submitted.
	 */
	const TAB_KEY = '_tab';

	/**
	 * Languages the widget ships with. Arabic and Urdu read right to left.
	 */
	const LANGUAGES = array( 'en', 'es', 'ar', 'ur' );

	/**
	 * Built on first use, after translations are loaded.
	 *
	 * @var array|null
	 */
	private $schema = null;

	/**
	 * Saved values merged with defaults, cached for the request.
	 *
	 * @var array|null
	 */
	private $values = null;

	/**
	 * Clears the cache whenever the option changes, even if something else saved it.
	 */
	public function __construct() {
		add_action( 'update_option_' . self::OPTION, array( $this, 'flush' ) );
		add_action( 'add_option_' . self::OPTION, array( $this, 'flush' ) );
	}

	/**
	 * Every field, keyed by setting name.
	 *
	 * Field keys: tab, type, label, default, plus per type: help, choices,
	 * min, max, step, unit, max_length, placeholder, section.
	 *
	 * @return array
	 */
	public function schema() {
		if ( null === $this->schema ) {
			/**
			 * Lets an add-on register its own fields. New fields need a tab
			 * from the easy_access_admin_tabs filter and one of the types
			 * sanitize_field() understands.
			 *
			 * @param array $schema Field definitions keyed by setting name.
			 */
			$this->schema = apply_filters( 'easy_access_settings_schema', $this->base_schema() );
		}
		return $this->schema;
	}

	/**
	 * Default value for every field.
	 *
	 * @return array
	 */
	public function defaults() {
		return wp_list_pluck( $this->schema(), 'default' );
	}

	/**
	 * All values: what is saved, with defaults filling the gaps.
	 *
	 * @return array
	 */
	public function all() {
		if ( null === $this->values ) {
			$saved        = get_option( self::OPTION, array() );
			$this->values = wp_parse_args( is_array( $saved ) ? $saved : array(), $this->defaults() );
		}
		return $this->values;
	}

	/**
	 * One value, or null for a key that doesn't exist.
	 *
	 * @param string $key Setting name.
	 * @return mixed
	 */
	public function get( $key ) {
		$values = $this->all();
		return array_key_exists( $key, $values ) ? $values[ $key ] : null;
	}

	/**
	 * Drops the request cache.
	 *
	 * @return void
	 */
	public function flush() {
		$this->values = null;
	}

	/**
	 * Uses unsaved values for the rest of this request. Nothing is stored.
	 *
	 * The live preview on the settings screen loads the site with the form's
	 * current values this way. The values go through the same cleaning as a
	 * real save, and fields on other tabs keep what is stored.
	 *
	 * @param array $input Raw form values, as options.php would receive them.
	 * @return void
	 */
	public function preview( array $input ) {
		$this->values = $this->sanitize( $input );
	}

	/**
	 * Sanitize callback for register_setting().
	 *
	 * The admin saves one tab at a time. Fields on other tabs keep their
	 * stored value, and an unchecked box on the submitted tab really means
	 * "off", because browsers send nothing for it. Without a tab marker
	 * (update_option() from code, or WordPress running this callback a
	 * second time on first save) missing keys keep their current value.
	 *
	 * @param mixed $input Raw value, already unslashed by options.php.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$current = $this->all();
		$schema  = $this->schema();
		$tab     = isset( $input[ self::TAB_KEY ] ) ? sanitize_key( $input[ self::TAB_KEY ] ) : '';
		$clean   = array();

		foreach ( $schema as $key => $field ) {
			$on_this_tab = ( '' === $tab || $field['tab'] === $tab );

			if ( ! $on_this_tab || ( '' === $tab && ! array_key_exists( $key, $input ) ) ) {
				$clean[ $key ] = $current[ $key ];
				continue;
			}

			$clean[ $key ] = $this->sanitize_field( $field, isset( $input[ $key ] ) ? $input[ $key ] : null );
		}

		return $this->enforce_rules( $clean );
	}

	/**
	 * Cleans one value by its field type. Anything unexpected falls back to the default.
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Submitted value, or null when the browser sent nothing.
	 * @return mixed
	 */
	public function sanitize_field( array $field, $value ) {
		switch ( $field['type'] ) {
			case 'toggle':
				return ! empty( $value );

			case 'select':
				$value = is_scalar( $value ) ? (string) $value : '';
				return array_key_exists( $value, $field['choices'] ) ? $value : $field['default'];

			case 'text':
				$value = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
				return isset( $field['max_length'] ) ? mb_substr( $value, 0, $field['max_length'] ) : $value;

			case 'color':
				$color = is_string( $value ) ? sanitize_hex_color( $value ) : '';
				return $color ? strtoupper( $color ) : $field['default'];

			case 'number':
				if ( ! is_numeric( $value ) ) {
					return $field['default'];
				}
				return (int) min( $field['max'], max( $field['min'], (int) $value ) );

			case 'multicheck':
				// Intersect against the choice keys, which also keeps the schema order.
				$picked = array_map( 'strval', array_filter( (array) $value, 'is_scalar' ) );
				return array_values( array_intersect( array_keys( $field['choices'] ), $picked ) );

			case 'pages':
				$ids = array_filter( array_map( 'absint', (array) $value ) );
				return array_values( array_unique( $ids ) );
		}

		return $field['default'];
	}

	/**
	 * Rules that span more than one field.
	 *
	 * @param array $values Sanitized values.
	 * @return array
	 */
	private function enforce_rules( array $values ) {
		// The widget has to speak at least one language.
		if ( empty( $values['languages'] ) ) {
			$values['languages'] = array( 'en' );
		}

		// A default language the visitor can't pick makes no sense.
		if ( 'auto' !== $values['default_language'] && ! in_array( $values['default_language'], $values['languages'], true ) ) {
			$values['default_language'] = 'auto';
		}

		return $values;
	}

	/**
	 * The plugin's own fields.
	 *
	 * @return array
	 */
	private function base_schema() {
		$languages = array(
			'en' => __( 'English', 'sahl-accessibility' ),
			'es' => __( 'Spanish (Español)', 'sahl-accessibility' ),
			'ar' => __( 'Arabic (العربية)', 'sahl-accessibility' ),
			'ur' => __( 'Urdu (اردو)', 'sahl-accessibility' ),
		);

		return array(

			// General.
			'enabled'              => array(
				'tab'     => 'general',
				'type'    => 'toggle',
				'label'   => __( 'Show on site', 'sahl-accessibility' ),
				'help'    => __( 'Turn off to hide the widget from visitors without deactivating the plugin.', 'sahl-accessibility' ),
				'default' => true,
			),
			'tab_position'         => array(
				'tab'     => 'general',
				'type'    => 'select',
				'label'   => __( 'Edge tab position', 'sahl-accessibility' ),
				'choices' => array(
					'right' => __( 'Right', 'sahl-accessibility' ),
					'left'  => __( 'Left', 'sahl-accessibility' ),
				),
				'default' => 'right',
			),
			'tab_label'            => array(
				'tab'         => 'general',
				'type'        => 'text',
				'label'       => __( 'Tab label', 'sahl-accessibility' ),
				'help'        => __( 'Leave empty to use "Access", translated into the visitor\'s language.', 'sahl-accessibility' ),
				'placeholder' => __( 'Access', 'sahl-accessibility' ),
				'max_length'  => 24,
				'default'     => '',
			),
			'show_quick_bar'       => array(
				'tab'     => 'general',
				'type'    => 'toggle',
				'label'   => __( 'Show quick bar', 'sahl-accessibility' ),
				'help'    => __( 'Tapping the tab first shows four shortcuts. Off means the tab opens the full drawer.', 'sahl-accessibility' ),
				'default' => true,
			),
			'skip_link'            => array(
				'tab'     => 'general',
				'type'    => 'toggle',
				'label'   => __( 'Skip to content link', 'sahl-accessibility' ),
				'help'    => __( 'Adds a link at the very top that keyboard users can use to jump past the menu. It stays hidden until it gets focus, and is skipped if your theme already has one.', 'sahl-accessibility' ),
				'default' => true,
			),
			'hidden_pages'         => array(
				'tab'     => 'general',
				'type'    => 'pages',
				'label'   => __( 'Hide on pages', 'sahl-accessibility' ),
				'help'    => __( 'The widget will not show on the pages you pick. Search by title, then choose a result.', 'sahl-accessibility' ),
				'default' => array(),
			),

			// Design.
			'accent_color'         => array(
				'tab'     => 'design',
				'type'    => 'color',
				'label'   => __( 'Accent color', 'sahl-accessibility' ),
				'help'    => __( 'Used as a fill behind dark text. Pick a light, bright color so labels stay readable.', 'sahl-accessibility' ),
				'default' => '#DAFF3D',
			),
			'panel_theme'          => array(
				'tab'     => 'design',
				'type'    => 'select',
				'label'   => __( 'Panel theme', 'sahl-accessibility' ),
				'choices' => array(
					'dark'  => __( 'Dark', 'sahl-accessibility' ),
					'light' => __( 'Light', 'sahl-accessibility' ),
				),
				'default' => 'dark',
			),
			'tab_shape'            => array(
				'tab'     => 'design',
				'type'    => 'select',
				'label'   => __( 'Tab shape', 'sahl-accessibility' ),
				'choices' => array(
					'edge'  => __( 'Edge (docked to the side)', 'sahl-accessibility' ),
					'round' => __( 'Round button', 'sahl-accessibility' ),
				),
				'default' => 'edge',
			),
			'corner_radius'        => array(
				'tab'     => 'design',
				'type'    => 'number',
				'label'   => __( 'Corner radius', 'sahl-accessibility' ),
				'min'     => 0,
				'max'     => 32,
				'step'    => 2,
				'unit'    => 'px',
				'default' => 16,
			),
			'heading_font'         => array(
				'tab'     => 'design',
				'type'    => 'select',
				'label'   => __( 'Heading font', 'sahl-accessibility' ),
				'choices' => array(
					'theme'  => __( 'Match my theme', 'sahl-accessibility' ),
					'system' => __( 'System font', 'sahl-accessibility' ),
				),
				'default' => 'theme',
			),

			// Features.
			'profiles'             => array(
				'tab'     => 'features',
				'type'    => 'multicheck',
				'label'   => __( 'Profiles', 'sahl-accessibility' ),
				'choices' => array(
					'focus'      => __( 'Focus', 'sahl-accessibility' ),
					'low_vision' => __( 'Low vision', 'sahl-accessibility' ),
					'calm'       => __( 'Calm', 'sahl-accessibility' ),
					'dyslexia'   => __( 'Dyslexia', 'sahl-accessibility' ),
				),
				'default' => array( 'focus', 'low_vision', 'calm', 'dyslexia' ),
			),
			'reading'              => array(
				'tab'     => 'features',
				'type'    => 'multicheck',
				'label'   => __( 'Reading', 'sahl-accessibility' ),
				'choices' => array(
					'reading_guide' => __( 'Reading guide', 'sahl-accessibility' ),
					'read_aloud'    => __( 'Read aloud', 'sahl-accessibility' ),
					'text_size'     => __( 'Text size', 'sahl-accessibility' ),
					'spacing'       => __( 'Spacing', 'sahl-accessibility' ),
				),
				'default' => array( 'reading_guide', 'read_aloud', 'text_size', 'spacing' ),
			),
			'tools'                => array(
				'tab'     => 'features',
				'type'    => 'multicheck',
				'label'   => __( 'Tools', 'sahl-accessibility' ),
				'choices' => array(
					'colors'          => __( 'Colors', 'sahl-accessibility' ),
					'highlight_links' => __( 'Highlight links', 'sahl-accessibility' ),
					'stop_animations' => __( 'Stop animations', 'sahl-accessibility' ),
					'large_cursor'    => __( 'Large cursor', 'sahl-accessibility' ),
					'readable_font'   => __( 'Readable font', 'sahl-accessibility' ),
				),
				'default' => array( 'colors', 'highlight_links', 'stop_animations', 'large_cursor', 'readable_font' ),
			),

			// Languages.
			'languages'            => array(
				'tab'     => 'languages',
				'type'    => 'multicheck',
				'label'   => __( 'Available languages', 'sahl-accessibility' ),
				'help'    => __( 'Spanish, Arabic and Urdu still need a review by native speakers.', 'sahl-accessibility' ),
				'choices' => $languages,
				'default' => self::LANGUAGES,
			),
			'default_language'     => array(
				'tab'     => 'languages',
				'type'    => 'select',
				'label'   => __( 'Default language', 'sahl-accessibility' ),
				'help'    => __( 'Auto detect follows the site language, then the browser.', 'sahl-accessibility' ),
				'choices' => array( 'auto' => __( 'Auto detect', 'sahl-accessibility' ) ) + $languages,
				'default' => 'auto',
			),
			'show_language_switch' => array(
				'tab'     => 'languages',
				'type'    => 'toggle',
				'label'   => __( 'Show language switch', 'sahl-accessibility' ),
				'default' => true,
			),
			'follow_multilingual'  => array(
				'tab'     => 'languages',
				'type'    => 'toggle',
				'label'   => __( 'Follow WPML or Polylang', 'sahl-accessibility' ),
				'help'    => __( 'When a translation plugin is active, the widget uses the language of the page being viewed.', 'sahl-accessibility' ),
				'default' => true,
			),
			'auto_rtl'             => array(
				'tab'     => 'languages',
				'type'    => 'toggle',
				'label'   => __( 'Right to left for Arabic and Urdu', 'sahl-accessibility' ),
				'help'    => __( 'Flips the panel layout when a right-to-left language is active.', 'sahl-accessibility' ),
				'default' => true,
			),
		);
	}
}
