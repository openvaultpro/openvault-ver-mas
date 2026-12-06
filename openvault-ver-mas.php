<?php
/**
 * Plugin Name:       OpenVault Ver Más
 * Plugin URI:        https://openvault.pro/plugins/openvault-ver-mas
 * Description:       Adds a "Read more" button after the first paragraph of Elementor widgets with the <code>more</code> class and hides the rest until clicked. Works with Elementor v3/v4 and WPML.
 * Version:           1.5.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            OpenVault
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       openvault-ver-mas
 * Domain Path:       /languages
 * Elementor tested up to: 4.3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OVM_VERSION', '1.5.2' );
define( 'OVM_URL', plugin_dir_url( __FILE__ ) );
define( 'OVM_PATH', plugin_dir_path( __FILE__ ) );
define( 'OVM_OPTION', 'ovm_options' );

/**
 * Default options.
 */
function ovm_defaults() {
	return array(
		'label_more'           => 'Ver más...',
		'label_less'           => 'Ver menos',
		'toggle_mode'          => 'toggle',  // toggle | one_way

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
function ovm_get_options() {
	$opts = get_option( OVM_OPTION, array() );
	$opts = wp_parse_args( is_array( $opts ) ? $opts : array(), ovm_defaults() );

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
function ovm_get_elementor_globals() {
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
function ovm_resolve_color( $mode, $hex, $global_id, $fallback = '#7ED321' ) {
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
 * Anti-FOUC: print a tiny inline script as early as possible in <head> so
 * the CSS pre-collapse rule (html.ovm-js .more) is active from the first
 * paint. Without JS the class is never added and the content shows fully
 * (graceful degradation, no orphan hidden text).
 */
add_action(
	'wp_head',
	static function () {
		$opts = ovm_get_options();
		if ( $opts['precollapse_enabled'] !== '1' ) {
			return;
		}
		echo "<script>document.documentElement.classList.add('ovm-js');</script>\n";
	},
	1
);

/**
 * Translations + WPML string registration.
 */
add_action(
	'init',
	static function () {
		load_plugin_textdomain(
			'openvault-ver-mas',
			false,
			dirname( plugin_basename( __FILE__ ) ) . '/languages'
		);

		$opts = ovm_get_options();
		do_action( 'wpml_register_single_string', 'openvault-ver-mas', 'label_more', $opts['label_more'] );
		do_action( 'wpml_register_single_string', 'openvault-ver-mas', 'label_less', $opts['label_less'] );
	}
);

/**
 * Enqueue frontend assets.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		$opts = ovm_get_options();

		wp_register_style( 'ovm', OVM_URL . 'assets/ver-mas.css', array(), OVM_VERSION );
		wp_register_script( 'ovm', OVM_URL . 'assets/ver-mas.js', array(), OVM_VERSION, true );

		// Resolve colors (hex or Elementor global var).
		$underline_color  = ovm_resolve_color( $opts['color_mode'], $opts['color_hex'], $opts['color_elementor'], '#7ED321' );
		$text_color       = ovm_resolve_color( $opts['text_color_mode'], $opts['text_color_hex'], $opts['text_color_elementor'], 'inherit' );

		// Hover text color: when set to "inherit" we want the hover to keep
		// the same color as the non-hover state. We achieve that by passing
		// the already-resolved base text color through, so the CSS hover
		// rule resolves to the same value and produces no visible change.
		if ( $opts['text_color_hover_mode'] === 'inherit' ) {
			$text_color_hover = $text_color;
		} else {
			$text_color_hover = ovm_resolve_color( $opts['text_color_hover_mode'], $opts['text_color_hover_hex'], $opts['text_color_hover_elementor'], $text_color );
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

		wp_add_inline_style( 'ovm', $css );

		// Resolve labels: WPML > custom > gettext default > Spanish source.
		$defaults   = ovm_defaults();
		$label_more = $opts['label_more'] === $defaults['label_more']
			? __( 'Ver más...', 'openvault-ver-mas' )
			: $opts['label_more'];
		$label_less = $opts['label_less'] === $defaults['label_less']
			? __( 'Ver menos', 'openvault-ver-mas' )
			: $opts['label_less'];

		$label_more = apply_filters( 'wpml_translate_single_string', $label_more, 'openvault-ver-mas', 'label_more' );
		$label_less = apply_filters( 'wpml_translate_single_string', $label_less, 'openvault-ver-mas', 'label_less' );

		/** Filter the "Ver más..." button label. */
		$label_more = apply_filters( 'ovm_label_more', $label_more );
		/** Filter the "Ver menos" button label. */
		$label_less = apply_filters( 'ovm_label_less', $label_less );

		wp_localize_script(
			'ovm',
			'OVM',
			array(
				'labelMore'  => $label_more,
				'labelLess'  => $label_less,
				'toggleMode' => $opts['toggle_mode'] === 'one_way' ? 'one_way' : 'toggle',
				'animation'  => $opts['animation'] === '1' ? 1 : 0,
			)
		);

		wp_enqueue_style( 'ovm' );
		wp_enqueue_script( 'ovm' );
	}
);

/* ============================================================
 * Admin: settings page
 * ============================================================ */

add_action(
	'admin_menu',
	static function () {
		add_options_page(
			__( 'OpenVault Ver Más', 'openvault-ver-mas' ),
			__( 'OpenVault Ver Más', 'openvault-ver-mas' ),
			'manage_options',
			'openvault-ver-mas',
			'ovm_render_settings_page'
		);
	}
);

add_action(
	'admin_init',
	static function () {
		register_setting(
			'ovm_settings_group',
			OVM_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'ovm_sanitize_options',
				'default'           => ovm_defaults(),
			)
		);
	}
);

function ovm_sanitize_options( $input ) {
	$d   = ovm_defaults();
	$out = array();

	$out['label_more']           = isset( $input['label_more'] ) ? sanitize_text_field( $input['label_more'] ) : $d['label_more'];
	$out['label_less']           = isset( $input['label_less'] ) ? sanitize_text_field( $input['label_less'] ) : $d['label_less'];
	$out['toggle_mode']          = ( isset( $input['toggle_mode'] ) && $input['toggle_mode'] === 'one_way' ) ? 'one_way' : 'toggle';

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
	do_action( 'wpml_register_single_string', 'openvault-ver-mas', 'label_more', $out['label_more'] );
	do_action( 'wpml_register_single_string', 'openvault-ver-mas', 'label_less', $out['label_less'] );

	return $out;
}

function ovm_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts    = ovm_get_options();
	$globals = ovm_get_elementor_globals();
	$opt     = OVM_OPTION;
	?>
	<div class="wrap ov-suite">
		<div class="ov-suite-head"><span class="ov-suite-logo"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#c8ff3e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 2 2 7l10 5 10-5-10-5ZM2 17l10 5 10-5M2 12l10 5 10-5"/></svg></span><div><p class="ov-suite-eyebrow">OpenVault</p><h1><?php esc_html_e( 'OpenVault Ver Más', 'openvault-ver-mas' ); ?></h1></div></div>
		<hr class="wp-header-end">
		<p class="description">
			<?php esc_html_e( 'Personaliza el botón que aparece en widgets Elementor con clase "more". Para traducir los textos, usa WPML → Traducción de cadenas (dominio: openvault-ver-mas).', 'openvault-ver-mas' ); ?>
		</p>

		<?php if ( empty( $globals ) ) : ?>
			<div class="notice notice-info inline">
				<p><?php esc_html_e( 'No se han detectado Global Colors de Elementor en el kit activo. Solo está disponible la opción "Color personalizado".', 'openvault-ver-mas' ); ?></p>
			</div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'ovm_settings_group' ); ?>

			<h2><?php esc_html_e( 'Textos', 'openvault-ver-mas' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ovm_label_more"><?php esc_html_e( 'Texto "Ver más"', 'openvault-ver-mas' ); ?></label></th>
					<td><input id="ovm_label_more" type="text" name="<?php echo esc_attr( $opt ); ?>[label_more]" value="<?php echo esc_attr( $opts['label_more'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ovm_label_less"><?php esc_html_e( 'Texto "Ver menos"', 'openvault-ver-mas' ); ?></label></th>
					<td><input id="ovm_label_less" type="text" name="<?php echo esc_attr( $opt ); ?>[label_less]" value="<?php echo esc_attr( $opts['label_less'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Comportamiento', 'openvault-ver-mas' ); ?></th>
					<td>
						<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[toggle_mode]" value="toggle" <?php checked( $opts['toggle_mode'], 'toggle' ); ?>> <?php esc_html_e( 'Alternar (Ver más / Ver menos)', 'openvault-ver-mas' ); ?></label><br>
						<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[toggle_mode]" value="one_way" <?php checked( $opts['toggle_mode'], 'one_way' ); ?>> <?php esc_html_e( 'Solo expandir (botón desaparece)', 'openvault-ver-mas' ); ?></label>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Subrayado', 'openvault-ver-mas' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Activar subrayado', 'openvault-ver-mas' ); ?></th>
					<td>
						<label>
							<input id="ovm_underline_enabled" type="checkbox" name="<?php echo esc_attr( $opt ); ?>[underline_enabled]" value="1" <?php checked( $opts['underline_enabled'], '1' ); ?>>
							<?php esc_html_e( 'Mostrar subrayado tipo marcador bajo el botón', 'openvault-ver-mas' ); ?>
						</label>
					</td>
				</tr>
				<tr class="ovm-row-underline">
					<th scope="row"><?php esc_html_e( 'Color del subrayado', 'openvault-ver-mas' ); ?></th>
					<td>
						<label><input type="radio" class="ovm-color-mode" data-target="color" name="<?php echo esc_attr( $opt ); ?>[color_mode]" value="hex" <?php checked( $opts['color_mode'], 'hex' ); ?>> <?php esc_html_e( 'Color personalizado', 'openvault-ver-mas' ); ?></label>
						<label style="margin-left:1em;"><input type="radio" class="ovm-color-mode" data-target="color" name="<?php echo esc_attr( $opt ); ?>[color_mode]" value="elementor" <?php checked( $opts['color_mode'], 'elementor' ); ?> <?php disabled( empty( $globals ) ); ?>> <?php esc_html_e( 'Global Color de Elementor', 'openvault-ver-mas' ); ?></label>

						<div class="ovm-color-field" data-mode="hex" style="margin-top:8px;">
							<input id="ovm_color_hex" type="color" name="<?php echo esc_attr( $opt ); ?>[color_hex]" value="<?php echo esc_attr( $opts['color_hex'] ); ?>">
						</div>

						<div class="ovm-color-field" data-mode="elementor" style="margin-top:8px;">
							<?php echo wp_kses( ovm_render_globals_select( $opt . '[color_elementor]', 'ovm_color_elementor', $globals, $opts['color_elementor'] ), ovm_globals_select_kses() ); ?>
						</div>
					</td>
				</tr>
				<tr class="ovm-row-underline">
					<th scope="row"><label for="ovm_thickness"><?php esc_html_e( 'Grosor (em)', 'openvault-ver-mas' ); ?></label></th>
					<td><input id="ovm_thickness" type="number" step="0.01" min="0" name="<?php echo esc_attr( $opt ); ?>[thickness]" value="<?php echo esc_attr( $opts['thickness'] ); ?>" class="small-text"></td>
				</tr>
				<tr class="ovm-row-underline">
					<th scope="row"><label for="ovm_thickness_hover"><?php esc_html_e( 'Grosor en hover (em)', 'openvault-ver-mas' ); ?></label></th>
					<td><input id="ovm_thickness_hover" type="number" step="0.01" min="0" name="<?php echo esc_attr( $opt ); ?>[thickness_hover]" value="<?php echo esc_attr( $opts['thickness_hover'] ); ?>" class="small-text"></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Tipografía del botón', 'openvault-ver-mas' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Color del texto', 'openvault-ver-mas' ); ?></th>
					<td>
						<label><input type="radio" class="ovm-color-mode" data-target="text_color" name="<?php echo esc_attr( $opt ); ?>[text_color_mode]" value="inherit" <?php checked( $opts['text_color_mode'], 'inherit' ); ?>> <?php esc_html_e( 'Heredar', 'openvault-ver-mas' ); ?></label>
						<label style="margin-left:1em;"><input type="radio" class="ovm-color-mode" data-target="text_color" name="<?php echo esc_attr( $opt ); ?>[text_color_mode]" value="hex" <?php checked( $opts['text_color_mode'], 'hex' ); ?>> <?php esc_html_e( 'Color personalizado', 'openvault-ver-mas' ); ?></label>
						<label style="margin-left:1em;"><input type="radio" class="ovm-color-mode" data-target="text_color" name="<?php echo esc_attr( $opt ); ?>[text_color_mode]" value="elementor" <?php checked( $opts['text_color_mode'], 'elementor' ); ?> <?php disabled( empty( $globals ) ); ?>> <?php esc_html_e( 'Global Color de Elementor', 'openvault-ver-mas' ); ?></label>

						<div class="ovm-text_color-field" data-mode="hex" style="margin-top:8px;">
							<input id="ovm_text_color_hex" type="color" name="<?php echo esc_attr( $opt ); ?>[text_color_hex]" value="<?php echo esc_attr( $opts['text_color_hex'] ); ?>">
						</div>

						<div class="ovm-text_color-field" data-mode="elementor" style="margin-top:8px;">
							<?php echo wp_kses( ovm_render_globals_select( $opt . '[text_color_elementor]', 'ovm_text_color_elementor', $globals, $opts['text_color_elementor'] ), ovm_globals_select_kses() ); ?>
						</div>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Color del texto (hover)', 'openvault-ver-mas' ); ?></th>
					<td>
						<label><input type="radio" class="ovm-color-mode" data-target="text_color_hover" name="<?php echo esc_attr( $opt ); ?>[text_color_hover_mode]" value="inherit" <?php checked( $opts['text_color_hover_mode'], 'inherit' ); ?>> <?php esc_html_e( 'Mismo que el color base', 'openvault-ver-mas' ); ?></label>
						<label style="margin-left:1em;"><input type="radio" class="ovm-color-mode" data-target="text_color_hover" name="<?php echo esc_attr( $opt ); ?>[text_color_hover_mode]" value="hex" <?php checked( $opts['text_color_hover_mode'], 'hex' ); ?>> <?php esc_html_e( 'Color personalizado', 'openvault-ver-mas' ); ?></label>
						<label style="margin-left:1em;"><input type="radio" class="ovm-color-mode" data-target="text_color_hover" name="<?php echo esc_attr( $opt ); ?>[text_color_hover_mode]" value="elementor" <?php checked( $opts['text_color_hover_mode'], 'elementor' ); ?> <?php disabled( empty( $globals ) ); ?>> <?php esc_html_e( 'Global Color de Elementor', 'openvault-ver-mas' ); ?></label>

						<div class="ovm-text_color_hover-field" data-mode="hex" style="margin-top:8px;">
							<input id="ovm_text_color_hover_hex" type="color" name="<?php echo esc_attr( $opt ); ?>[text_color_hover_hex]" value="<?php echo esc_attr( $opts['text_color_hover_hex'] ); ?>">
						</div>

						<div class="ovm-text_color_hover-field" data-mode="elementor" style="margin-top:8px;">
							<?php echo wp_kses( ovm_render_globals_select( $opt . '[text_color_hover_elementor]', 'ovm_text_color_hover_elementor', $globals, $opts['text_color_hover_elementor'] ), ovm_globals_select_kses() ); ?>
						</div>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ovm_font_weight"><?php esc_html_e( 'Peso de fuente', 'openvault-ver-mas' ); ?></label></th>
					<td>
						<select id="ovm_font_weight" name="<?php echo esc_attr( $opt ); ?>[font_weight]">
							<?php foreach ( array( '300', '400', '500', '600', '700', '800', '900' ) as $w ) : ?>
								<option value="<?php echo esc_attr( $w ); ?>" <?php selected( $opts['font_weight'], $w ); ?>><?php echo esc_html( $w ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Estilo', 'openvault-ver-mas' ); ?></th>
					<td>
						<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[font_style]" value="italic" <?php checked( $opts['font_style'], 'italic' ); ?>> <?php esc_html_e( 'Cursiva', 'openvault-ver-mas' ); ?></label>
						<label style="margin-left:1em;"><input type="radio" name="<?php echo esc_attr( $opt ); ?>[font_style]" value="normal" <?php checked( $opts['font_style'], 'normal' ); ?>> <?php esc_html_e( 'Normal', 'openvault-ver-mas' ); ?></label>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Espaciado', 'openvault-ver-mas' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ovm_padding"><?php esc_html_e( 'Padding del botón', 'openvault-ver-mas' ); ?></label></th>
					<td>
						<input id="ovm_padding" type="text" name="<?php echo esc_attr( $opt ); ?>[padding]" value="<?php echo esc_attr( $opts['padding'] ); ?>" class="regular-text">
						<p class="description"><?php esc_html_e( 'Sintaxis CSS shorthand. Ej: "0 0 0.05em 0".', 'openvault-ver-mas' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ovm_margin_left"><?php esc_html_e( 'Separación con el texto previo', 'openvault-ver-mas' ); ?></label></th>
					<td>
						<input id="ovm_margin_left" type="text" name="<?php echo esc_attr( $opt ); ?>[margin_left]" value="<?php echo esc_attr( $opts['margin_left'] ); ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'margin-left del botón. Ej: "0.15em".', 'openvault-ver-mas' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Animación', 'openvault-ver-mas' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Fade al expandir', 'openvault-ver-mas' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[animation]" value="1" <?php checked( $opts['animation'], '1' ); ?>> <?php esc_html_e( 'Activar', 'openvault-ver-mas' ); ?></label></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Carga inicial (anti-FOUC)', 'openvault-ver-mas' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Pre-colapsar desde CSS', 'openvault-ver-mas' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[precollapse_enabled]" value="1" <?php checked( $opts['precollapse_enabled'], '1' ); ?>>
							<?php esc_html_e( 'Limitar la altura del widget antes de que el JS lo procese para evitar el salto al cargar', 'openvault-ver-mas' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Inyecta una clase en <html> desde el head y aplica max-height al .more hasta que el JS lo divide. Si el navegador no ejecuta JS, el contenido se muestra completo (sin texto oculto).', 'openvault-ver-mas' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ovm_preview_height"><?php esc_html_e( 'Altura previa (em)', 'openvault-ver-mas' ); ?></label></th>
					<td>
						<input id="ovm_preview_height" type="number" step="0.5" min="0" name="<?php echo esc_attr( $opt ); ?>[preview_height]" value="<?php echo esc_attr( $opts['preview_height'] ); ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'Altura aproximada del primer párrafo antes del procesado JS. Subir si el primer párrafo es largo y se ve cortado durante el flash inicial.', 'openvault-ver-mas' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>
	</div>

	<style>
		.ovm-color-field, .ovm-text_color-field, .ovm-text_color_hover-field { display: none; }
		.ovm-color-field.is-active, .ovm-text_color-field.is-active, .ovm-text_color_hover-field.is-active { display: block; }
		.ovm-row-underline.is-disabled { opacity: 0.4; pointer-events: none; }
		.ovm-global-swatch {
			display: inline-block; width: 14px; height: 14px; border-radius: 50%;
			vertical-align: middle; margin-right: 6px; border: 1px solid rgba(0,0,0,0.15);
		}
	</style>

	<script>
	(function () {
		function syncColorMode(target) {
			var radios = document.querySelectorAll('.ovm-color-mode[data-target="' + target + '"]');
			var current = '';
			radios.forEach(function (r) { if (r.checked) current = r.value; });
			var fields = document.querySelectorAll('.ovm-' + target + '-field');
			fields.forEach(function (f) {
				f.classList.toggle('is-active', f.dataset.mode === current);
			});
		}
		function syncUnderline() {
			var on = document.getElementById('ovm_underline_enabled').checked;
			document.querySelectorAll('.ovm-row-underline').forEach(function (r) {
				r.classList.toggle('is-disabled', !on);
			});
		}
		document.querySelectorAll('.ovm-color-mode').forEach(function (r) {
			r.addEventListener('change', function () { syncColorMode(r.dataset.target); });
		});
		document.getElementById('ovm_underline_enabled').addEventListener('change', syncUnderline);
		syncColorMode('color');
		syncColorMode('text_color');
		syncColorMode('text_color_hover');
		syncUnderline();
	})();
	</script>
	<?php
}

/**
 * Render a <select> populated with Elementor global colors.
 */
/**
 * Tags allowed in the markup returned by ovm_render_globals_select().
 *
 * @return array
 */
function ovm_globals_select_kses() {
	return array(
		'em'       => array(),
		'span'     => array( 'class' => true, 'style' => true ),
		'select'   => array( 'id' => true, 'name' => true ),
		'optgroup' => array( 'label' => true ),
		'option'   => array( 'value' => true, 'data-color' => true, 'selected' => true ),
	);
}

function ovm_render_globals_select( $name, $id, $globals, $current ) {
	if ( empty( $globals ) ) {
		return '<em>' . esc_html__( 'No hay Global Colors en el kit activo de Elementor.', 'openvault-ver-mas' ) . '</em>';
	}
	$html  = '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
	$last_group = '';
	foreach ( $globals as $g ) {
		if ( $g['group'] !== $last_group ) {
			if ( $last_group !== '' ) {
				$html .= '</optgroup>';
			}
			$label = $g['group'] === 'system'
				? esc_html__( 'Sistema', 'openvault-ver-mas' )
				: esc_html__( 'Personalizados', 'openvault-ver-mas' );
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
		$url      = admin_url( 'options-general.php?page=openvault-ver-mas' );
		$settings = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Ajustes', 'openvault-ver-mas' ) . '</a>';
		array_unshift( $links, $settings );
		return $links;
	}
);

// Same header and accents as the rest of the OpenVault suite.
add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( 'settings_page_openvault-ver-mas' === $hook ) {
			wp_enqueue_style( 'openvault-suite', plugins_url( 'assets/ov-suite.css', __FILE__ ), array(), '1.0.0' );
		}
	}
);
