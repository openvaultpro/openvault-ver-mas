<?php
/**
 * Plugin Name:       OpenVault Read More
 * Plugin URI:        https://openvault.pro/plugins/openvault-ver-mas
 * Description:       Adds a "Read more" button after the first paragraph of any element with the <code>more</code> class and hides the rest until clicked. Works with Elementor v3/v4, the block editor, WPBakery, Beaver Builder and WPML.
 * Version:           1.6.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            OpenVault
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       openvault-read-more
 * Elementor tested up to: 4.3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OPENVAULT_READ_MORE_VERSION', '1.6.1' );
define( 'OPENVAULT_READ_MORE_URL', plugin_dir_url( __FILE__ ) );
define( 'OPENVAULT_READ_MORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'OPENVAULT_READ_MORE_OPTION', 'openvault_read_more_options' );
define( 'OPENVAULT_READ_MORE_LEGACY_OPTION', 'openvault_read_more_options' );

/**
 * Default options.
 */
function openvault_read_more_defaults() {
	return array(
		'label_more'           => 'Read more...',
		'label_less'           => 'Read less',
		'toggle_mode'          => 'toggle',  // toggle | one_way
		'cut_mode'             => 'paragraphs', // paragraphs | lines
		'paragraphs_shown'     => '1',
		'lines_shown'          => '3',

		// Underline.
		'underline_enabled'    => '1',
		'color_mode'           => 'hex',     // hex | elementor
		'color_hex'            => '#7ED321',
		'color_elementor'      => 'accent',
		'thickness'            => '0.22',
		'thickness_hover'      => '0.32',

		// Text color.
		'text_color_mode'            => 'inherit', // inherit | hex | elementor
		'text_color_hex'             => '#000000',
		'text_color_elementor'       => 'primary',

		// Text color (hover). "inherit" here means "same as base text color".
		'text_color_hover_mode'      => 'inherit', // inherit | hex | elementor
		'text_color_hover_hex'       => '#000000',
		'text_color_hover_elementor' => 'accent',

		// Typography.
		'font_weight'          => '700',
		'font_style'           => 'italic',  // italic | normal

		// Spacing.
		'padding'              => '0 0 0.05em 0',
		'margin_left'          => '0.15em',

		// Animation.
		'animation'            => '1',

		// Pre-collapse (anti-FOUC).
		'precollapse_enabled'  => '1',
		'preview_height'       => '12',  // em
	);
}

/**
 * Get merged options, with migration from v1.2.0 legacy fields.
 */
function openvault_read_more_get_options() {
	$opts = get_option( OPENVAULT_READ_MORE_OPTION, null );
	if ( null === $opts ) {
		// Settings saved by the openvault-ver-mas builds before 1.6.0.
		$opts = get_option( OPENVAULT_READ_MORE_LEGACY_OPTION, array() );
	}
	$opts = wp_parse_args( is_array( $opts ) ? $opts : array(), openvault_read_more_defaults() );

	// Migrate v1.2.0 -> v1.3.0: legacy "color" field becomes "color_hex".
	if ( ! empty( $opts['color'] ) && empty( $opts['_migrated_v130'] ) ) {
		$opts['color_hex']      = $opts['color'];
		$opts['color_mode']     = 'hex';
		$opts['_migrated_v130'] = '1';
	}

	// Migrate v1.2.0 text_color: empty=inherit, hex=hex.
	if ( isset( $opts['text_color'] ) && empty( $opts['_migrated_text_v130'] ) ) {
		if ( $opts['text_color'] === '' ) {
			$opts['text_color_mode'] = 'inherit';
		} else {
			$opts['text_color_mode'] = 'hex';
			$opts['text_color_hex']  = $opts['text_color'];
		}
		$opts['_migrated_text_v130'] = '1';
	}

	return $opts;
}

/**
 * Read color globals (system + custom) from the active Elementor kit.
 *
 * @return array<int, array{id:string,title:string,color:string,group:string}>
 */
function openvault_read_more_get_elementor_globals() {
	$kit_id = (int) get_option( 'elementor_active_kit' );
	if ( ! $kit_id ) {
		return array();
	}

	$settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
	if ( ! is_array( $settings ) ) {
		return array();
	}

	$out = array();
	foreach ( array( 'system_colors' => 'system', 'custom_colors' => 'custom' ) as $key => $group ) {
		if ( empty( $settings[ $key ] ) || ! is_array( $settings[ $key ] ) ) {
			continue;
		}
		foreach ( $settings[ $key ] as $c ) {
			if ( empty( $c['_id'] ) ) {
				continue;
			}
			$out[] = array(
				'id'    => (string) $c['_id'],
				'title' => isset( $c['title'] ) && $c['title'] !== '' ? (string) $c['title'] : (string) $c['_id'],
				'color' => isset( $c['color'] ) ? (string) $c['color'] : '',
				'group' => $group,
			);
		}
	}
	return $out;
}

/**
 * Resolve a stored color into a CSS color value.
 */
function openvault_read_more_resolve_color( $mode, $hex, $global_id, $fallback = '#7ED321' ) {
	if ( $mode === 'elementor' && $global_id !== '' ) {
		$safe = preg_replace( '/[^a-z0-9_-]/i', '', $global_id );
		if ( $safe !== '' ) {
			return 'var(--e-global-color-' . $safe . ')';
		}
	}
	if ( $mode === 'inherit' ) {
		return 'inherit';
	}
	$clean = sanitize_hex_color( $hex );
	return $clean ?: $fallback;
}

/**
 * Anti-FOUC: a tiny inline script in <head> so the CSS pre-collapse rule
 * (html.ovm-js .more) is active from the first paint. Without JS the class is
 * never added and the content shows fully (graceful degradation).
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		$opts = openvault_read_more_get_options();
		if ( $opts['precollapse_enabled'] !== '1' ) {
			return;
		}
		wp_register_script( 'openvault-read-more-head', false, array(), OPENVAULT_READ_MORE_VERSION, false );
		wp_enqueue_script( 'openvault-read-more-head' );
		wp_add_inline_script( 'openvault-read-more-head', "document.documentElement.classList.add('ovm-js');" );
	},
	1
);

/**
 * WPML string registration (translations come from translate.wordpress.org).
 */
add_action(
	'init',
	static function () {
		$opts = openvault_read_more_get_options();
		do_action( 'wpml_register_single_string', 'openvault-read-more', 'label_more', $opts['label_more'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
		do_action( 'wpml_register_single_string', 'openvault-read-more', 'label_less', $opts['label_less'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
	}
);

/**
 * Enqueue frontend assets.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		$opts = openvault_read_more_get_options();

		wp_register_style( 'openvault-read-more', OPENVAULT_READ_MORE_URL . 'assets/read-more.css', array(), OPENVAULT_READ_MORE_VERSION );
		wp_register_script( 'openvault-read-more', OPENVAULT_READ_MORE_URL . 'assets/read-more.js', array(), OPENVAULT_READ_MORE_VERSION, true );

		// Resolve colors (hex or Elementor global var).
		$underline_color  = openvault_read_more_resolve_color( $opts['color_mode'], $opts['color_hex'], $opts['color_elementor'], '#7ED321' );
		$text_color       = openvault_read_more_resolve_color( $opts['text_color_mode'], $opts['text_color_hex'], $opts['text_color_elementor'], 'inherit' );

		// Hover text color: when set to "inherit" we want the hover to keep
		// the same color as the non-hover state. We achieve that by passing
		// the already-resolved base text color through, so the CSS hover
		// rule resolves to the same value and produces no visible change.
		if ( $opts['text_color_hover_mode'] === 'inherit' ) {
			$text_color_hover = $text_color;
		} else {
			$text_color_hover = openvault_read_more_resolve_color( $opts['text_color_hover_mode'], $opts['text_color_hover_hex'], $opts['text_color_hover_elementor'], $text_color );
		}

		$thickness       = floatval( $opts['thickness'] ) . 'em';
		$thickness_hover = floatval( $opts['thickness_hover'] ) . 'em';

		// Underline disabled -> transparent + zero thickness.
		if ( $opts['underline_enabled'] !== '1' ) {
			$underline_color = 'transparent';
			$thickness       = '0';
			$thickness_hover = '0';
		}

		$font_weight = preg_replace( '/[^0-9a-z]/i', '', $opts['font_weight'] );
		$font_style  = in_array( $opts['font_style'], array( 'italic', 'normal' ), true ) ? $opts['font_style'] : 'italic';
		$padding     = preg_replace( '/[^0-9a-z\.\s%\-]/i', '', $opts['padding'] );
		$margin_left = preg_replace( '/[^0-9a-z\.\-%]/i', '', $opts['margin_left'] );

		$preview_height = floatval( $opts['preview_height'] ) . 'em';

		$css = ':root{'
			. '--ovm-color:' . $underline_color . ';'
			. '--ovm-underline-thickness:' . $thickness . ';'
			. '--ovm-underline-thickness-hover:' . $thickness_hover . ';'
			. '--ovm-text-color:' . $text_color . ';'
			. '--ovm-text-color-hover:' . $text_color_hover . ';'
			. '--ovm-font-weight:' . $font_weight . ';'
			. '--ovm-font-style:' . $font_style . ';'
			. '--ovm-padding:' . $padding . ';'
			. '--ovm-margin-left:' . $margin_left . ';'
			. '--ovm-preview-height:' . $preview_height . ';'
			. '}';

		// Anti-FOUC pre-collapse: only active when JS has confirmed it can run
		// (the head inline script below adds html.ovm-js) AND the option is on.
		if ( $opts['precollapse_enabled'] === '1' ) {
			$css .= 'html.ovm-js .more:not(.ovm-ready){max-height:var(--ovm-preview-height);overflow:hidden;position:relative;}';
		}

		wp_add_inline_style( 'openvault-read-more', $css );

		// Resolve labels: WPML > custom > gettext default > English source.
		$defaults   = openvault_read_more_defaults();
		$label_more = $opts['label_more'] === $defaults['label_more']
			? __( 'Read more...', 'openvault-read-more' )
			: $opts['label_more'];
		$label_less = $opts['label_less'] === $defaults['label_less']
			? __( 'Read less', 'openvault-read-more' )
			: $opts['label_less'];

		$label_more = apply_filters( 'wpml_translate_single_string', $label_more, 'openvault-read-more', 'label_more' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
		$label_less = apply_filters( 'wpml_translate_single_string', $label_less, 'openvault-read-more', 'label_less' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.

		/** Filter the "Read more..." button label. */
		$label_more = apply_filters( 'openvault_read_more_label_more', $label_more );
		/** Filter the "Read less" button label. */
		$label_less = apply_filters( 'openvault_read_more_label_less', $label_less );

		wp_localize_script(
			'openvault-read-more',
			'openvaultReadMore',
			array(
				'labelMore'  => $label_more,
				'labelLess'  => $label_less,
				'toggleMode' => $opts['toggle_mode'] === 'one_way' ? 'one_way' : 'toggle',
				'cut'        => $opts['cut_mode'] === 'lines' ? 'lines' : 'paragraphs',
				'paragraphs' => max( 1, absint( $opts['paragraphs_shown'] ) ),
				'lines'      => max( 1, absint( $opts['lines_shown'] ) ),
				'animation'  => $opts['animation'] === '1' ? 1 : 0,
			)
		);

		wp_enqueue_style( 'openvault-read-more' );
		wp_enqueue_script( 'openvault-read-more' );
	}
);

/**
 * Elementor: a switch in the Text Editor widget that adds the "more" class,
 * so nobody has to type it. Only runs when Elementor is active.
 */
add_action(
	'elementor/element/text-editor/section_editor/before_section_end',
	static function ( $element ) {
		$element->add_control(
			'openvault_read_more',
			array(
				'label'        => __( 'Read more button', 'openvault-read-more' ),
				'type'         => 'switcher',
				'return_value' => 'more',
				'prefix_class' => '', // The wrapper gets the class "more" itself.
				'separator'    => 'before',
				'description'  => __( 'Shows the first paragraph and hides the rest behind a "Read more..." button. Same as adding the CSS class "more".', 'openvault-read-more' ),
			)
		);
		$element->add_control(
			'openvault_read_more_cut',
			array(
				'label'     => __( 'What stays visible', 'openvault-read-more' ),
				'type'      => 'select',
				'default'   => '',
				'options'   => array(
					''           => __( 'As in the settings', 'openvault-read-more' ),
					'paragraphs' => __( 'Paragraphs', 'openvault-read-more' ),
					'lines'      => __( 'Lines', 'openvault-read-more' ),
				),
				'condition' => array( 'openvault_read_more' => 'more' ),
			)
		);
		$element->add_control(
			'openvault_read_more_count',
			array(
				'label'     => __( 'How many', 'openvault-read-more' ),
				'type'      => 'number',
				'min'       => 1,
				'max'       => 50,
				'default'   => 1,
				'condition' => array(
					'openvault_read_more'      => 'more',
					'openvault_read_more_cut!' => '',
				),
			)
		);
	}
);

add_action(
	'elementor/frontend/widget/before_render',
	static function ( $widget ) {
		if ( 'text-editor' !== $widget->get_name() ) {
			return;
		}
		$settings = $widget->get_settings_for_display();
		$cut      = isset( $settings['openvault_read_more_cut'] ) ? $settings['openvault_read_more_cut'] : '';
		if ( empty( $settings['openvault_read_more'] ) || ! in_array( $cut, array( 'paragraphs', 'lines' ), true ) ) {
			return;
		}
		$count = isset( $settings['openvault_read_more_count'] ) ? min( 50, max( 1, absint( $settings['openvault_read_more_count'] ) ) ) : 1;
		$widget->add_render_attribute( '_wrapper', 'class', 'ovm-' . $cut . '-' . $count );
	}
);

/* ============================================================
 * Admin: settings page
 * ============================================================ */

add_action(
	'admin_menu',
	static function () {
		add_options_page(
			__( 'OpenVault Read More', 'openvault-read-more' ),
			__( 'OpenVault Read More', 'openvault-read-more' ),
			'manage_options',
			'openvault-read-more',
			'openvault_read_more_render_settings_page'
		);
	}
);

add_action(
	'admin_init',
	static function () {
		register_setting(
			'openvault_read_more_settings_group',
			OPENVAULT_READ_MORE_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'openvault_read_more_sanitize_options',
				'default'           => openvault_read_more_defaults(),
			)
		);
	}
);

function openvault_read_more_sanitize_options( $input ) {
	$d   = openvault_read_more_defaults();
	$out = array();

	$out['label_more']           = isset( $input['label_more'] ) ? sanitize_text_field( $input['label_more'] ) : $d['label_more'];
	$out['label_less']           = isset( $input['label_less'] ) ? sanitize_text_field( $input['label_less'] ) : $d['label_less'];
	$out['toggle_mode']          = ( isset( $input['toggle_mode'] ) && $input['toggle_mode'] === 'one_way' ) ? 'one_way' : 'toggle';
	$out['cut_mode']             = ( isset( $input['cut_mode'] ) && $input['cut_mode'] === 'lines' ) ? 'lines' : 'paragraphs';
	$out['paragraphs_shown']     = isset( $input['paragraphs_shown'] ) ? (string) min( 20, max( 1, absint( $input['paragraphs_shown'] ) ) ) : $d['paragraphs_shown'];
	$out['lines_shown']          = isset( $input['lines_shown'] ) ? (string) min( 50, max( 1, absint( $input['lines_shown'] ) ) ) : $d['lines_shown'];

	$out['underline_enabled']    = ! empty( $input['underline_enabled'] ) ? '1' : '0';
	$out['color_mode']           = ( isset( $input['color_mode'] ) && $input['color_mode'] === 'elementor' ) ? 'elementor' : 'hex';
	$out['color_hex']            = isset( $input['color_hex'] ) ? ( sanitize_hex_color( $input['color_hex'] ) ?: $d['color_hex'] ) : $d['color_hex'];
	$out['color_elementor']      = isset( $input['color_elementor'] ) ? preg_replace( '/[^a-z0-9_-]/i', '', $input['color_elementor'] ) : $d['color_elementor'];

	$out['thickness']            = isset( $input['thickness'] ) ? (string) max( 0, floatval( $input['thickness'] ) ) : $d['thickness'];
	$out['thickness_hover']      = isset( $input['thickness_hover'] ) ? (string) max( 0, floatval( $input['thickness_hover'] ) ) : $d['thickness_hover'];

	$out['text_color_mode']            = ( isset( $input['text_color_mode'] ) && in_array( $input['text_color_mode'], array( 'inherit', 'hex', 'elementor' ), true ) ) ? $input['text_color_mode'] : 'inherit';
	$out['text_color_hex']             = isset( $input['text_color_hex'] ) ? ( sanitize_hex_color( $input['text_color_hex'] ) ?: $d['text_color_hex'] ) : $d['text_color_hex'];
	$out['text_color_elementor']       = isset( $input['text_color_elementor'] ) ? preg_replace( '/[^a-z0-9_-]/i', '', $input['text_color_elementor'] ) : $d['text_color_elementor'];

	$out['text_color_hover_mode']      = ( isset( $input['text_color_hover_mode'] ) && in_array( $input['text_color_hover_mode'], array( 'inherit', 'hex', 'elementor' ), true ) ) ? $input['text_color_hover_mode'] : 'inherit';
	$out['text_color_hover_hex']       = isset( $input['text_color_hover_hex'] ) ? ( sanitize_hex_color( $input['text_color_hover_hex'] ) ?: $d['text_color_hover_hex'] ) : $d['text_color_hover_hex'];
	$out['text_color_hover_elementor'] = isset( $input['text_color_hover_elementor'] ) ? preg_replace( '/[^a-z0-9_-]/i', '', $input['text_color_hover_elementor'] ) : $d['text_color_hover_elementor'];

	$out['font_weight']          = isset( $input['font_weight'] ) ? preg_replace( '/[^0-9a-z]/i', '', $input['font_weight'] ) : $d['font_weight'];
	$out['font_style']           = ( isset( $input['font_style'] ) && in_array( $input['font_style'], array( 'italic', 'normal' ), true ) ) ? $input['font_style'] : $d['font_style'];
	$out['padding']              = isset( $input['padding'] ) ? sanitize_text_field( $input['padding'] ) : $d['padding'];
	$out['margin_left']          = isset( $input['margin_left'] ) ? sanitize_text_field( $input['margin_left'] ) : $d['margin_left'];
	$out['animation']            = ! empty( $input['animation'] ) ? '1' : '0';

	$out['precollapse_enabled']  = ! empty( $input['precollapse_enabled'] ) ? '1' : '0';
	$out['preview_height']       = isset( $input['preview_height'] ) ? (string) max( 0, floatval( $input['preview_height'] ) ) : $d['preview_height'];

	// Re-register WPML strings.
	do_action( 'wpml_register_single_string', 'openvault-read-more', 'label_more', $out['label_more'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
	do_action( 'wpml_register_single_string', 'openvault-read-more', 'label_less', $out['label_less'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.

	return $out;
}

function openvault_read_more_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts    = openvault_read_more_get_options();
	$globals = openvault_read_more_get_elementor_globals();
	$opt     = OPENVAULT_READ_MORE_OPTION;
	?>
	<div class="wrap ov-suite">
		<div class="ov-suite-head"><span class="ov-suite-logo"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#c8ff3e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 2 2 7l10 5 10-5-10-5ZM2 17l10 5 10-5M2 12l10 5 10-5"/></svg></span><div><p class="ov-suite-eyebrow">OpenVault</p><h1><?php esc_html_e( 'OpenVault Read More', 'openvault-read-more' ); ?></h1></div></div>
		<hr class="wp-header-end">
		<p class="description">
			<?php esc_html_e( 'Customize the button shown in elements with the "more" class. To translate its texts, use WPML → String Translation (domain: openvault-read-more).', 'openvault-read-more' ); ?>
		</p>

		<?php if ( empty( $globals ) ) : ?>
			<div class="notice notice-info inline">
				<p><?php esc_html_e( 'No Elementor Global Colors were found in the active kit. Only the "Custom color" option is available.', 'openvault-read-more' ); ?></p>
			</div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'openvault_read_more_settings_group' ); ?>

			<h2><?php esc_html_e( 'Texts', 'openvault-read-more' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="openvault_read_more_label_more"><?php esc_html_e( '"Read more" text', 'openvault-read-more' ); ?></label></th>
					<td><input id="openvault_read_more_label_more" type="text" name="<?php echo esc_attr( $opt ); ?>[label_more]" value="<?php echo esc_attr( $opts['label_more'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="openvault_read_more_label_less"><?php esc_html_e( '"Read less" text', 'openvault-read-more' ); ?></label></th>
					<td><input id="openvault_read_more_label_less" type="text" name="<?php echo esc_attr( $opt ); ?>[label_less]" value="<?php echo esc_attr( $opts['label_less'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Behavior', 'openvault-read-more' ); ?></th>
					<td>
						<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[toggle_mode]" value="toggle" <?php checked( $opts['toggle_mode'], 'toggle' ); ?>> <?php esc_html_e( 'Toggle (Read more / Read less)', 'openvault-read-more' ); ?></label><br>
						<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[toggle_mode]" value="one_way" <?php checked( $opts['toggle_mode'], 'one_way' ); ?>> <?php esc_html_e( 'Expand only (the button disappears)', 'openvault-read-more' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'What stays visible', 'openvault-read-more' ); ?></th>
					<td>
						<label style="display:inline-block;min-width:8em;margin-bottom:6px"><input type="radio" name="<?php echo esc_attr( $opt ); ?>[cut_mode]" value="paragraphs" <?php checked( $opts['cut_mode'], 'paragraphs' ); ?>> <?php esc_html_e( 'Paragraphs', 'openvault-read-more' ); ?></label>
						<input id="openvault_read_more_paragraphs_shown" type="number" min="1" max="20" step="1" name="<?php echo esc_attr( $opt ); ?>[paragraphs_shown]" value="<?php echo esc_attr( $opts['paragraphs_shown'] ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'Paragraphs shown', 'openvault-read-more' ); ?>"><br>
						<label style="display:inline-block;min-width:8em;margin-bottom:6px"><input type="radio" name="<?php echo esc_attr( $opt ); ?>[cut_mode]" value="lines" <?php checked( $opts['cut_mode'], 'lines' ); ?>> <?php esc_html_e( 'Lines', 'openvault-read-more' ); ?></label>
						<input id="openvault_read_more_lines_shown" type="number" min="1" max="50" step="1" name="<?php echo esc_attr( $opt ); ?>[lines_shown]" value="<?php echo esc_attr( $opts['lines_shown'] ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'Lines shown', 'openvault-read-more' ); ?>">
						<p class="description"><?php esc_html_e( 'Paragraphs: shows the first paragraphs and hides the rest. Lines: cuts the text after that many lines, ending in "…" and the button. Override it per element with the class ovm-paragraphs-2 or ovm-lines-3 next to "more".', 'openvault-read-more' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Underline', 'openvault-read-more' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable underline', 'openvault-read-more' ); ?></th>
					<td>
						<label>
							<input id="openvault_read_more_underline_enabled" type="checkbox" name="<?php echo esc_attr( $opt ); ?>[underline_enabled]" value="1" <?php checked( $opts['underline_enabled'], '1' ); ?>>
							<?php esc_html_e( 'Show a highlighter-style underline under the button', 'openvault-read-more' ); ?>
						</label>
					</td>
				</tr>
				<tr class="ovm-row-underline">
					<th scope="row"><?php esc_html_e( 'Underline color', 'openvault-read-more' ); ?></th>
					<td>
						<label><input type="radio" class="ovm-color-mode" data-target="color" name="<?php echo esc_attr( $opt ); ?>[color_mode]" value="hex" <?php checked( $opts['color_mode'], 'hex' ); ?>> <?php esc_html_e( 'Custom color', 'openvault-read-more' ); ?></label>
						<label style="margin-left:1em;"><input type="radio" class="ovm-color-mode" data-target="color" name="<?php echo esc_attr( $opt ); ?>[color_mode]" value="elementor" <?php checked( $opts['color_mode'], 'elementor' ); ?> <?php disabled( empty( $globals ) ); ?>> <?php esc_html_e( 'Elementor Global Color', 'openvault-read-more' ); ?></label>

						<div class="ovm-color-field" data-mode="hex" style="margin-top:8px;">
							<input id="openvault_read_more_color_hex" type="color" name="<?php echo esc_attr( $opt ); ?>[color_hex]" value="<?php echo esc_attr( $opts['color_hex'] ); ?>">
						</div>

						<div class="ovm-color-field" data-mode="elementor" style="margin-top:8px;">
							<?php echo wp_kses( openvault_read_more_render_globals_select( $opt . '[color_elementor]', 'openvault_read_more_color_elementor', $globals, $opts['color_elementor'] ), openvault_read_more_globals_select_kses() ); ?>
						</div>
					</td>
				</tr>
				<tr class="ovm-row-underline">
					<th scope="row"><label for="openvault_read_more_thickness"><?php esc_html_e( 'Thickness (em)', 'openvault-read-more' ); ?></label></th>
					<td><input id="openvault_read_more_thickness" type="number" step="0.01" min="0" name="<?php echo esc_attr( $opt ); ?>[thickness]" value="<?php echo esc_attr( $opts['thickness'] ); ?>" class="small-text"></td>
				</tr>
				<tr class="ovm-row-underline">
					<th scope="row"><label for="openvault_read_more_thickness_hover"><?php esc_html_e( 'Hover thickness (em)', 'openvault-read-more' ); ?></label></th>
					<td><input id="openvault_read_more_thickness_hover" type="number" step="0.01" min="0" name="<?php echo esc_attr( $opt ); ?>[thickness_hover]" value="<?php echo esc_attr( $opts['thickness_hover'] ); ?>" class="small-text"></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Button typography', 'openvault-read-more' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Text color', 'openvault-read-more' ); ?></th>
					<td>
						<label><input type="radio" class="ovm-color-mode" data-target="text_color" name="<?php echo esc_attr( $opt ); ?>[text_color_mode]" value="inherit" <?php checked( $opts['text_color_mode'], 'inherit' ); ?>> <?php esc_html_e( 'Inherit', 'openvault-read-more' ); ?></label>
						<label style="margin-left:1em;"><input type="radio" class="ovm-color-mode" data-target="text_color" name="<?php echo esc_attr( $opt ); ?>[text_color_mode]" value="hex" <?php checked( $opts['text_color_mode'], 'hex' ); ?>> <?php esc_html_e( 'Custom color', 'openvault-read-more' ); ?></label>
						<label style="margin-left:1em;"><input type="radio" class="ovm-color-mode" data-target="text_color" name="<?php echo esc_attr( $opt ); ?>[text_color_mode]" value="elementor" <?php checked( $opts['text_color_mode'], 'elementor' ); ?> <?php disabled( empty( $globals ) ); ?>> <?php esc_html_e( 'Elementor Global Color', 'openvault-read-more' ); ?></label>

						<div class="ovm-text_color-field" data-mode="hex" style="margin-top:8px;">
							<input id="openvault_read_more_text_color_hex" type="color" name="<?php echo esc_attr( $opt ); ?>[text_color_hex]" value="<?php echo esc_attr( $opts['text_color_hex'] ); ?>">
						</div>

						<div class="ovm-text_color-field" data-mode="elementor" style="margin-top:8px;">
							<?php echo wp_kses( openvault_read_more_render_globals_select( $opt . '[text_color_elementor]', 'openvault_read_more_text_color_elementor', $globals, $opts['text_color_elementor'] ), openvault_read_more_globals_select_kses() ); ?>
						</div>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Text color (hover)', 'openvault-read-more' ); ?></th>
					<td>
						<label><input type="radio" class="ovm-color-mode" data-target="text_color_hover" name="<?php echo esc_attr( $opt ); ?>[text_color_hover_mode]" value="inherit" <?php checked( $opts['text_color_hover_mode'], 'inherit' ); ?>> <?php esc_html_e( 'Same as the base color', 'openvault-read-more' ); ?></label>
						<label style="margin-left:1em;"><input type="radio" class="ovm-color-mode" data-target="text_color_hover" name="<?php echo esc_attr( $opt ); ?>[text_color_hover_mode]" value="hex" <?php checked( $opts['text_color_hover_mode'], 'hex' ); ?>> <?php esc_html_e( 'Custom color', 'openvault-read-more' ); ?></label>
						<label style="margin-left:1em;"><input type="radio" class="ovm-color-mode" data-target="text_color_hover" name="<?php echo esc_attr( $opt ); ?>[text_color_hover_mode]" value="elementor" <?php checked( $opts['text_color_hover_mode'], 'elementor' ); ?> <?php disabled( empty( $globals ) ); ?>> <?php esc_html_e( 'Elementor Global Color', 'openvault-read-more' ); ?></label>

						<div class="ovm-text_color_hover-field" data-mode="hex" style="margin-top:8px;">
							<input id="openvault_read_more_text_color_hover_hex" type="color" name="<?php echo esc_attr( $opt ); ?>[text_color_hover_hex]" value="<?php echo esc_attr( $opts['text_color_hover_hex'] ); ?>">
						</div>

						<div class="ovm-text_color_hover-field" data-mode="elementor" style="margin-top:8px;">
							<?php echo wp_kses( openvault_read_more_render_globals_select( $opt . '[text_color_hover_elementor]', 'openvault_read_more_text_color_hover_elementor', $globals, $opts['text_color_hover_elementor'] ), openvault_read_more_globals_select_kses() ); ?>
						</div>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="openvault_read_more_font_weight"><?php esc_html_e( 'Font weight', 'openvault-read-more' ); ?></label></th>
					<td>
						<select id="openvault_read_more_font_weight" name="<?php echo esc_attr( $opt ); ?>[font_weight]">
							<?php foreach ( array( '300', '400', '500', '600', '700', '800', '900' ) as $w ) : ?>
								<option value="<?php echo esc_attr( $w ); ?>" <?php selected( $opts['font_weight'], $w ); ?>><?php echo esc_html( $w ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Style', 'openvault-read-more' ); ?></th>
					<td>
						<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[font_style]" value="italic" <?php checked( $opts['font_style'], 'italic' ); ?>> <?php esc_html_e( 'Italic', 'openvault-read-more' ); ?></label>
						<label style="margin-left:1em;"><input type="radio" name="<?php echo esc_attr( $opt ); ?>[font_style]" value="normal" <?php checked( $opts['font_style'], 'normal' ); ?>> <?php esc_html_e( 'Normal', 'openvault-read-more' ); ?></label>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Spacing', 'openvault-read-more' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="openvault_read_more_padding"><?php esc_html_e( 'Button padding', 'openvault-read-more' ); ?></label></th>
					<td>
						<input id="openvault_read_more_padding" type="text" name="<?php echo esc_attr( $opt ); ?>[padding]" value="<?php echo esc_attr( $opts['padding'] ); ?>" class="regular-text">
						<p class="description"><?php esc_html_e( 'CSS shorthand syntax. E.g. "0 0 0.05em 0".', 'openvault-read-more' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="openvault_read_more_margin_left"><?php esc_html_e( 'Gap before the button', 'openvault-read-more' ); ?></label></th>
					<td>
						<input id="openvault_read_more_margin_left" type="text" name="<?php echo esc_attr( $opt ); ?>[margin_left]" value="<?php echo esc_attr( $opts['margin_left'] ); ?>" class="regular-text" style="width:8em">
						<p class="description"><?php esc_html_e( 'The button\'s margin-left. E.g. "0.15em".', 'openvault-read-more' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Animation', 'openvault-read-more' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Fade in on expand', 'openvault-read-more' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[animation]" value="1" <?php checked( $opts['animation'], '1' ); ?>> <?php esc_html_e( 'Enable', 'openvault-read-more' ); ?></label></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Initial load (anti-FOUC)', 'openvault-read-more' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Pre-collapse with CSS', 'openvault-read-more' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[precollapse_enabled]" value="1" <?php checked( $opts['precollapse_enabled'], '1' ); ?>>
							<?php esc_html_e( 'Limit the widget height until the script processes it, to avoid a jump on load', 'openvault-read-more' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Adds a class to <html> from the head and applies max-height to .more until the script splits it. If the browser does not run JavaScript, the full content is shown (no hidden text).', 'openvault-read-more' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="openvault_read_more_preview_height"><?php esc_html_e( 'Preview height (em)', 'openvault-read-more' ); ?></label></th>
					<td>
						<input id="openvault_read_more_preview_height" type="number" step="0.5" min="0" name="<?php echo esc_attr( $opt ); ?>[preview_height]" value="<?php echo esc_attr( $opts['preview_height'] ); ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'Approximate height of the first paragraph before the script runs. Raise it if a long first paragraph looks cut off during the initial flash.', 'openvault-read-more' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>
	</div>

	<?php
}

/**
 * Render a <select> populated with Elementor global colors.
 */
/**
 * Tags allowed in the markup returned by openvault_read_more_render_globals_select().
 *
 * @return array
 */
function openvault_read_more_globals_select_kses() {
	return array(
		'em'       => array(),
		'span'     => array( 'class' => true, 'style' => true ),
		'select'   => array( 'id' => true, 'name' => true ),
		'optgroup' => array( 'label' => true ),
		'option'   => array( 'value' => true, 'data-color' => true, 'selected' => true ),
	);
}

function openvault_read_more_render_globals_select( $name, $id, $globals, $current ) {
	if ( empty( $globals ) ) {
		return '<em>' . esc_html__( 'There are no Global Colors in the active Elementor kit.', 'openvault-read-more' ) . '</em>';
	}
	$html  = '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
	$last_group = '';
	foreach ( $globals as $g ) {
		if ( $g['group'] !== $last_group ) {
			if ( $last_group !== '' ) {
				$html .= '</optgroup>';
			}
			$label = $g['group'] === 'system'
				? esc_html__( 'System', 'openvault-read-more' )
				: esc_html__( 'Custom', 'openvault-read-more' );
			$html .= '<optgroup label="' . $label . '">';
			$last_group = $g['group'];
		}
		$swatch = $g['color']
			? '<span class="ovm-global-swatch" style="background:' . esc_attr( $g['color'] ) . '"></span>'
			: '';
		$html  .= '<option value="' . esc_attr( $g['id'] ) . '" data-color="' . esc_attr( $g['color'] ) . '"' . selected( $current, $g['id'], false ) . '>'
			. esc_html( $g['title'] )
			. ( $g['color'] ? ' (' . esc_html( strtoupper( $g['color'] ) ) . ')' : '' )
			. '</option>';
	}
	if ( $last_group !== '' ) {
		$html .= '</optgroup>';
	}
	$html .= '</select>';
	return $html;
}

/**
 * Convenience link from plugins list.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		$url      = admin_url( 'options-general.php?page=openvault-read-more' );
		$settings = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'openvault-read-more' ) . '</a>';
		array_unshift( $links, $settings );
		return $links;
	}
);

// Same header and accents as the rest of the OpenVault suite.
add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( 'settings_page_openvault-read-more' === $hook ) {
			wp_enqueue_style( 'openvault-suite', plugins_url( 'assets/ov-suite.css', __FILE__ ), array(), '1.0.0' );
			wp_enqueue_style( 'openvault-read-more-admin', OPENVAULT_READ_MORE_URL . 'assets/admin.css', array(), OPENVAULT_READ_MORE_VERSION );
			wp_enqueue_script( 'openvault-read-more-admin', OPENVAULT_READ_MORE_URL . 'assets/admin.js', array(), OPENVAULT_READ_MORE_VERSION, true );
		}
	}
);
