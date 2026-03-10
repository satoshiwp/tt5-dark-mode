<?php
/**
 * Plugin Name:       TT5 Dark Mode
 * Plugin URI:        https://github.com/satoshiwp/tt5-dark-mode
 * Description:       Add dark / light mode switching to Twenty Twenty-Five — plus global focus fixes, shadow presets, and link hover customization. Gutenberg-native, zero dependencies.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Tested up to:      6.9
 * Requires PHP:      7.4
 * Author:            SatoshiWP
 * Author URI:        https://satoshiwp.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tt5-dark-mode
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ─────────────────────────────────────────────────────────────────
// Constants
// ─────────────────────────────────────────────────────────────────
define( 'TT5DM_VERSION', '1.0.0' );
define( 'TT5DM_FILE', __FILE__ );
define( 'TT5DM_DIR', plugin_dir_path( __FILE__ ) );
define( 'TT5DM_URL', plugin_dir_url( __FILE__ ) );

// ─────────────────────────────────────────────────────────────────
// Module loading
// ─────────────────────────────────────────────────────────────────
require_once TT5DM_DIR . 'includes/blocks.php';

// ─────────────────────────────────────────────────────────────────
// 1. Theme compatibility
// ─────────────────────────────────────────────────────────────────

/**
 * Check if the active theme is Twenty Twenty-Five (or a child theme).
 *
 * @since 1.0.0
 * @return bool
 */
function tt5dm_is_compatible() {
	$theme = wp_get_theme();
	return 'twentytwentyfive' === $theme->get_template();
}

// ─────────────────────────────────────────────────────────────────
// 2. Dark palettes (from TT5 official Style Variations)
// ─────────────────────────────────────────────────────────────────

/**
 * Return all available dark palettes.
 *
 * @since 1.0.0
 * @return array
 */
function tt5dm_get_palettes() {
	return array(
		'evening'  => array(
			'label'  => __( 'Evening', 'tt5-dark-mode' ),
			'colors' => array(
				'base'     => '#1B1B1B',
				'contrast' => '#F0F0F0',
				'accent-1' => '#786D0A',
				'accent-2' => '#442369',
				'accent-3' => '#D1D0EA',
				'accent-4' => '#CBCBCB',
				'accent-5' => '#353535',
				'accent-6' => 'rgba(255, 255, 255, 0.2)',
			),
		),
		'twilight' => array(
			'label'  => __( 'Twilight', 'tt5-dark-mode' ),
			'colors' => array(
				'base'     => '#131313',
				'contrast' => '#FFFFFF',
				'accent-1' => '#4B52FF',
				'accent-2' => '#FF7A5C',
				'accent-3' => '#252525',
				'accent-4' => '#FFFFFF',
				'accent-5' => '#252525',
				'accent-6' => 'rgba(255, 255, 255, 0.2)',
			),
		),
		'midnight' => array(
			'label'  => __( 'Midnight', 'tt5-dark-mode' ),
			'colors' => array(
				'base'     => '#4433A6',
				'contrast' => '#79F3B1',
				'accent-1' => '#5644BC',
				'accent-2' => '#372696',
				'accent-3' => '#251D51',
				'accent-4' => '#79F3B1',
				'accent-5' => '#E8B7FF',
				'accent-6' => 'rgba(121, 243, 177, 0.2)',
			),
		),
		'sunrise'  => array(
			'label'  => __( 'Sunrise', 'tt5-dark-mode' ),
			'colors' => array(
				'base'     => '#330616',
				'contrast' => '#FFFFFF',
				'accent-1' => '#F0FDA6',
				'accent-2' => '#DB9AB1',
				'accent-3' => '#C1E4E7',
				'accent-4' => '#DB9AB1',
				'accent-5' => '#4A1628',
				'accent-6' => 'rgba(219, 154, 177, 0.2)',
			),
		),
	);
}

/**
 * Get the admin-selected dark palette.
 *
 * @since 1.0.0
 * @return array
 */
function tt5dm_get_active_dark_palette() {
	$options  = get_option( 'tt5dm_options', array() );
	$selected = isset( $options['palette'] ) ? $options['palette'] : 'evening';
	$palettes = tt5dm_get_palettes();

	$palette = isset( $palettes[ $selected ] ) ? $palettes[ $selected ] : $palettes['evening'];

	/** @since 1.0.0 */
	return apply_filters( 'tt5dm_dark_palette', $palette, $selected );
}

/**
 * TT5 default light palette (hardcoded from theme.json).
 *
 * @since 1.0.0
 * @return array
 */
function tt5dm_get_default_light_palette() {
	return array(
		'base'     => '#FFFFFF',
		'contrast' => '#111111',
		'accent-1' => '#FFEE58',
		'accent-2' => '#F6CFF4',
		'accent-3' => '#503AA8',
		'accent-4' => '#686868',
		'accent-5' => '#FBFAF3',
		'accent-6' => 'color-mix(in srgb, currentColor 20%, transparent)',
	);
}

// ─────────────────────────────────────────────────────────────────
// 3. Luminance detection
// ─────────────────────────────────────────────────────────────────

/**
 * Calculate relative luminance (WCAG 2.1).
 *
 * @since 1.0.0
 * @param string $hex Hex color value.
 * @return float
 */
function tt5dm_hex_luminance( $hex ) {
	$hex = ltrim( $hex, '#' );

	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}

	if ( 6 !== strlen( $hex ) ) {
		return 1.0;
	}

	$r = hexdec( substr( $hex, 0, 2 ) ) / 255;
	$g = hexdec( substr( $hex, 2, 2 ) ) / 255;
	$b = hexdec( substr( $hex, 4, 2 ) ) / 255;

	$r = ( $r <= 0.03928 ) ? $r / 12.92 : pow( ( $r + 0.055 ) / 1.055, 2.4 );
	$g = ( $g <= 0.03928 ) ? $g / 12.92 : pow( ( $g + 0.055 ) / 1.055, 2.4 );
	$b = ( $b <= 0.03928 ) ? $b / 12.92 : pow( ( $b + 0.055 ) / 1.055, 2.4 );

	return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
}

/**
 * Detect whether the active style's base color is dark.
 *
 * @since 1.0.0
 * @return bool
 */
function tt5dm_is_base_dark() {
	static $result = null;
	if ( null !== $result ) {
		return $result;
	}

	$base_color = '#FFFFFF';

	if ( function_exists( 'wp_get_global_settings' ) ) {
		$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );

		if ( is_array( $palette ) ) {
			foreach ( $palette as $entry ) {
				if ( isset( $entry['slug'], $entry['color'] ) && 'base' === $entry['slug'] ) {
					$base_color = $entry['color'];
					break;
				}
			}
		}
	}

	$result = tt5dm_hex_luminance( $base_color ) < 0.4;
	return $result;
}

// ─────────────────────────────────────────────────────────────────
// 4. Helpers
// ─────────────────────────────────────────────────────────────────

/**
 * Whether the three-state (auto/dark/light) cycle is enabled.
 *
 * @since 1.0.0
 * @return bool
 */
function tt5dm_is_auto_enabled() {
	$options = get_option( 'tt5dm_options', array() );
	return ! empty( $options['enable_auto'] );
}

/**
 * Get option defaults for v1.0.0.
 *
 * @since 1.0.0
 * @return array
 */
function tt5dm_get_defaults() {
	return array(
		// Tab 1: Dark Mode.
		'palette'                => 'evening',
		'enable_auto'            => false,

		// Tab 2: Focus & Outline — Global.
		'focus_mode'             => 'focus-visible',
		'focus_global_color'     => '',
		'focus_global_width'     => '',
		'focus_global_style'     => 'solid',
		'focus_global_offset'    => '',

		// Tab 2: Focus & Outline — Buttons.
		'focus_btn_inherit'      => true,
		'focus_btn_color'        => '',
		'focus_btn_offset'       => '',

		// Tab 2: Focus & Outline — Inputs.
		'focus_input_inherit'    => true,
		'focus_input_color'      => '',
		'focus_input_use_shadow' => true,

		// Tab 2: Focus & Outline — Navigation.
		'focus_nav_inherit'      => true,
		'focus_nav_offset'       => '',

		// Tab 2: Focus & Outline — Dark Mode.
		'focus_dark_inherit'     => true,
		'focus_dark_color'       => '',

		// Tab 3: Box Shadow.
		'shadow_natural'         => '0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.08)',
		'shadow_soft'            => '0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -2px rgba(0,0,0,0.1)',
		'shadow_hard'            => '4px 4px 0 0 currentColor',
		'shadow_dark_mode'       => 'inherit',

		// Tab 4: Links & Hover.
		'link_hover_color'       => '',
		'link_underline_style'   => '',
		'link_transition_ms'     => '',
		'btn_hover_mix_percent'  => '',

		// Tab 5: Advanced.
		'custom_css'             => '',

		// Legacy (toggle-specific focus, kept for backward compat).
		'focus_color'            => '',
		'focus_width'            => '',
		'focus_offset'           => '',
	);
}

/**
 * Get merged options with defaults.
 *
 * @since 1.0.0
 * @return array
 */
function tt5dm_get_options() {
	return wp_parse_args( get_option( 'tt5dm_options', array() ), tt5dm_get_defaults() );
}

// ─────────────────────────────────────────────────────────────────
// 5. Frontend: FOUC prevention
// ─────────────────────────────────────────────────────────────────

/**
 * Output inline JS in <head> to prevent FOUC.
 *
 * @since 1.0.0 Added enableAuto flag.
 */
function tt5dm_head_inline_script() {
	if ( ! tt5dm_is_compatible() || is_admin() ) {
		return;
	}

	$is_base_dark = wp_json_encode( tt5dm_is_base_dark() );
	$enable_auto  = wp_json_encode( tt5dm_is_auto_enabled() );
	?>
<script id="tt5dm-init">(function(){var d=document.documentElement,v={auto:1,dark:1,light:1},c=(document.cookie.match(/(?:^|;\s*)tt5dm_pref=([^;]*)/)||[])[1]||'auto',b=<?php echo $is_base_dark; ?>,a=<?php echo $enable_auto; ?>,s=window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches,k;if(!v[c])c='auto';if(!a&&c==='auto'){c=s?'dark':'light'}if(c==='auto'){k=s}else{k=c==='dark'}if(b)k=!k;d.classList.add(k?'tt5-dark-mode':'tt5-light-mode');d.classList.remove(k?'tt5-light-mode':'tt5-dark-mode');window.__tt5dm={pref:c,isBaseDark:b,enableAuto:a}})();</script>
	<?php
}
add_action( 'wp_head', 'tt5dm_head_inline_script', 1 );

// ─────────────────────────────────────────────────────────────────
// 6. Frontend: CSS generation
// ─────────────────────────────────────────────────────────────────

/**
 * Register and enqueue all frontend CSS.
 *
 * @since 1.0.0 Expanded to include focus, shadow, link, and custom CSS.
 */
function tt5dm_enqueue_frontend_css() {
	if ( ! tt5dm_is_compatible() || is_admin() ) {
		return;
	}

	wp_register_style( 'tt5dm-palette', false, array(), TT5DM_VERSION );
	wp_enqueue_style( 'tt5dm-palette' );
	wp_add_inline_style( 'tt5dm-palette', tt5dm_generate_frontend_css() );
}
add_action( 'wp_enqueue_scripts', 'tt5dm_enqueue_frontend_css' );

/**
 * Generate all frontend CSS: palette + focus + links + custom.
 *
 * @since 1.0.0
 * @return string
 */
function tt5dm_generate_frontend_css() {
	$options = tt5dm_get_options();

	$css  = tt5dm_build_palette_css( $options );
	$css .= tt5dm_build_focus_css( $options );
	$css .= tt5dm_build_link_hover_css( $options );
	$css .= tt5dm_build_legacy_focus_css( $options );
	$css .= tt5dm_build_custom_css( $options );

	return $css;
}

/**
 * Build palette CSS variable overrides.
 *
 * @since 1.0.0
 * @param array $options Plugin options.
 * @return string
 */
function tt5dm_build_palette_css( $options ) {
	$is_base_dark = tt5dm_is_base_dark();

	if ( $is_base_dark ) {
		$alt_colors = tt5dm_get_default_light_palette();
		$class      = '.tt5-light-mode';
	} else {
		$dark       = tt5dm_get_active_dark_palette();
		$alt_colors = $dark['colors'];
		$class      = '.tt5-dark-mode';
	}

	$vars = '';
	foreach ( $alt_colors as $slug => $value ) {
		$vars .= sprintf(
			"\t--wp--preset--color--%s: %s;\n",
			sanitize_title( $slug ),
			$value
		);
	}

	$css = "/* TT5 Dark Mode & Customizer v1.0.0 — Palette overrides */\n";
	$css .= "html{$class} body {\n{$vars}}\n";
	$css .= "html.tt5-dark-mode { color-scheme: dark; }\n";
	$css .= "html.tt5-light-mode { color-scheme: light; }\n";
	$css .= "html:not(.tt5-dark-mode):not(.tt5-light-mode) { color-scheme: light dark; }\n";

	return $css;
}

/**
 * Build global focus & outline CSS.
 *
 * Fixes TT5's crude :focus default (no color, no offset, no focus-visible
 * distinction) by providing a comprehensive, customizable focus system.
 *
 * @since 1.0.0
 * @param array $options Plugin options.
 * @return string
 */
function tt5dm_build_focus_css( $options ) {
	$mode = isset( $options['focus_mode'] ) ? $options['focus_mode'] : 'focus-visible';

	// "disabled" = suppress all focus outlines.
	if ( 'disabled' === $mode ) {
		return "\n/* Focus disabled by TT5 Customizer */\n"
			. ":where(.wp-site-blocks) *:focus {\n"
			. "\toutline: none !important;\n"
			. "}\n";
	}

	$css = "\n/* Focus & Outline — Global */\n";

	$color  = ! empty( $options['focus_global_color'] ) ? esc_attr( $options['focus_global_color'] ) : '';
	$width  = ( isset( $options['focus_global_width'] ) && '' !== $options['focus_global_width'] ) ? intval( $options['focus_global_width'] ) : '';
	$style  = ! empty( $options['focus_global_style'] ) ? esc_attr( $options['focus_global_style'] ) : '';
	$offset = ( isset( $options['focus_global_offset'] ) && '' !== $options['focus_global_offset'] ) ? intval( $options['focus_global_offset'] ) : '';

	// Output CSS custom properties on :root.
	$root_vars = '';
	if ( $color ) {
		$root_vars .= "\t--tt5c-focus-color: {$color};\n";
	}
	if ( '' !== $width ) {
		$root_vars .= "\t--tt5c-focus-width: {$width}px;\n";
	}
	if ( $style && 'solid' !== $style ) {
		$root_vars .= "\t--tt5c-focus-style: {$style};\n";
	}
	if ( '' !== $offset ) {
		$root_vars .= "\t--tt5c-focus-offset: {$offset}px;\n";
	}

	if ( $root_vars ) {
		$css .= ":root {\n{$root_vars}}\n";
	}

	// Determine the pseudo-class.
	$pseudo = ( 'focus-visible' === $mode ) ? ':focus-visible' : ':focus';

	// Global focus rule — overrides TT5's crude default.
	$css .= ":where(.wp-site-blocks) *{$pseudo} {\n";
	$css .= "\toutline-color: var(--tt5c-focus-color, var(--wp--preset--color--accent-4));\n";
	$css .= "\toutline-width: var(--tt5c-focus-width, 2px);\n";
	$css .= "\toutline-style: var(--tt5c-focus-style, solid);\n";
	$css .= "\toutline-offset: var(--tt5c-focus-offset, 2px);\n";
	$css .= "}\n";

	// focus-visible mode: suppress :focus (mouse-click) outlines.
	if ( 'focus-visible' === $mode ) {
		$css .= ":where(.wp-site-blocks) *:focus:not(:focus-visible) {\n";
		$css .= "\toutline: none !important;\n";
		$css .= "\tbox-shadow: none !important;\n";
		$css .= "}\n";
	}

	// ── Element-level overrides ──

	// Buttons.
	if ( empty( $options['focus_btn_inherit'] ) ) {
		$btn_rules = '';
		if ( ! empty( $options['focus_btn_color'] ) ) {
			$btn_rules .= "\toutline-color: " . esc_attr( $options['focus_btn_color'] ) . ";\n";
		}
		if ( isset( $options['focus_btn_offset'] ) && '' !== $options['focus_btn_offset'] ) {
			$btn_rules .= "\toutline-offset: " . intval( $options['focus_btn_offset'] ) . "px;\n";
		}

		if ( $btn_rules ) {
			$css .= "\n/* Focus — Buttons */\n";
			$css .= ":where(.wp-site-blocks) button{$pseudo},\n";
			$css .= ":where(.wp-site-blocks) .wp-block-button__link{$pseudo} {\n";
			$css .= $btn_rules;
			$css .= "}\n";
		}
	}

	// Form inputs.
	if ( empty( $options['focus_input_inherit'] ) ) {
		$input_rules = '';
		$input_color = ! empty( $options['focus_input_color'] ) ? esc_attr( $options['focus_input_color'] ) : '';
		$use_shadow  = ! empty( $options['focus_input_use_shadow'] );

		if ( $input_color ) {
			$input_rules .= "\toutline-color: {$input_color};\n";
		}
		if ( $use_shadow && $input_color ) {
			$input_rules .= "\tbox-shadow: 0 0 0 1px {$input_color};\n";
		}

		if ( $input_rules ) {
			$css .= "\n/* Focus — Form inputs */\n";
			$css .= ":where(.wp-site-blocks) input{$pseudo},\n";
			$css .= ":where(.wp-site-blocks) textarea{$pseudo},\n";
			$css .= ":where(.wp-site-blocks) select{$pseudo} {\n";
			$css .= $input_rules;
			$css .= "}\n";
		}
	}

	// Navigation.
	if ( empty( $options['focus_nav_inherit'] ) ) {
		if ( isset( $options['focus_nav_offset'] ) && '' !== $options['focus_nav_offset'] ) {
			$css .= "\n/* Focus — Navigation */\n";
			$css .= ":where(.wp-site-blocks) .wp-block-navigation-item__content{$pseudo} {\n";
			$css .= "\toutline-offset: " . intval( $options['focus_nav_offset'] ) . "px;\n";
			$css .= "}\n";
		}
	}

	// Dark mode focus override.
	if ( empty( $options['focus_dark_inherit'] ) && ! empty( $options['focus_dark_color'] ) ) {
		$css .= "\n/* Focus — Dark Mode override */\n";
		$css .= "html.tt5-dark-mode :where(.wp-site-blocks) *{$pseudo} {\n";
		$css .= "\toutline-color: " . esc_attr( $options['focus_dark_color'] ) . ";\n";
		$css .= "}\n";
	}

	return $css;
}

/**
 * Build link & hover CSS.
 *
 * @since 1.0.0
 * @param array $options Plugin options.
 * @return string
 */
function tt5dm_build_link_hover_css( $options ) {
	$css          = '';
	$rules        = '';
	$hover_rules  = '';

	$hover_color      = ! empty( $options['link_hover_color'] ) ? esc_attr( $options['link_hover_color'] ) : '';
	$underline_style  = ! empty( $options['link_underline_style'] ) ? esc_attr( $options['link_underline_style'] ) : '';
	$transition_ms    = ( isset( $options['link_transition_ms'] ) && '' !== $options['link_transition_ms'] ) ? intval( $options['link_transition_ms'] ) : '';
	$btn_mix_percent  = ( isset( $options['btn_hover_mix_percent'] ) && '' !== $options['btn_hover_mix_percent'] ) ? intval( $options['btn_hover_mix_percent'] ) : '';

	// Transition on all links.
	if ( '' !== $transition_ms && $transition_ms > 0 ) {
		$rules .= "\ttransition: color {$transition_ms}ms ease, text-decoration-color {$transition_ms}ms ease;\n";
	}

	// Link hover color.
	if ( $hover_color ) {
		$hover_rules .= "\tcolor: {$hover_color};\n";
	}

	// Link underline style.
	if ( $underline_style ) {
		if ( 'none' === $underline_style ) {
			$hover_rules .= "\ttext-decoration: none;\n";
		} else {
			$hover_rules .= "\ttext-decoration-style: {$underline_style};\n";
		}
	}

	if ( $rules ) {
		$css .= "\n/* Links — Base */\n";
		$css .= ":where(.wp-site-blocks) a {\n{$rules}}\n";
	}

	if ( $hover_rules ) {
		$css .= "\n/* Links — Hover */\n";
		$css .= ":where(.wp-site-blocks) a:hover {\n{$hover_rules}}\n";
	}

	// Button hover mix percentage.
	if ( '' !== $btn_mix_percent && 85 !== $btn_mix_percent ) {
		$css .= "\n/* Button — Hover mix override */\n";
		$css .= ":where(.wp-site-blocks) .wp-block-button__link:hover {\n";
		$css .= "\tbackground-color: color-mix(in srgb, var(--wp--preset--color--contrast) {$btn_mix_percent}%, transparent) !important;\n";
		$css .= "}\n";
	}

	return $css;
}

/**
 * Build legacy toggle-specific focus CSS variables.
 *
 * Preserved for backward compatibility with v3.2 toggle button focus.
 *
 * @since 1.0.0
 * @param array $options Plugin options.
 * @return string
 */
function tt5dm_build_legacy_focus_css( $options ) {
	$focus_color  = isset( $options['focus_color'] ) ? trim( $options['focus_color'] ) : '';
	$focus_width  = ( isset( $options['focus_width'] ) && '' !== $options['focus_width'] ) ? $options['focus_width'] : '';
	$focus_offset = ( isset( $options['focus_offset'] ) && '' !== $options['focus_offset'] ) ? $options['focus_offset'] : '';

	$vars = '';
	if ( $focus_color ) {
		$vars .= "\t--tt5dm-focus-color: " . esc_attr( $focus_color ) . ";\n";
	}
	if ( '' !== $focus_width ) {
		$vars .= "\t--tt5dm-focus-width: " . intval( $focus_width ) . "px;\n";
	}
	if ( '' !== $focus_offset ) {
		$vars .= "\t--tt5dm-focus-offset: " . intval( $focus_offset ) . "px;\n";
	}

	if ( ! $vars ) {
		return '';
	}

	return "\n/* Toggle button focus overrides (legacy) */\n"
		. ":root {\n{$vars}}\n";
}

/**
 * Build custom CSS.
 *
 * @since 1.0.0
 * @param array $options Plugin options.
 * @return string
 */
function tt5dm_build_custom_css( $options ) {
	$custom = isset( $options['custom_css'] ) ? trim( $options['custom_css'] ) : '';

	if ( ! $custom ) {
		return '';
	}

	return "\n/* TT5 Customizer — User custom CSS */\n{$custom}\n";
}

// ─────────────────────────────────────────────────────────────────
// 7. Shadow presets via theme.json filter
// ─────────────────────────────────────────────────────────────────

/**
 * Inject box-shadow presets into the theme.json data.
 *
 * Fixes the broken "var:preset|shadow|natural" reference in TT5's
 * Noon style variation and adds additional useful presets that
 * appear in the Gutenberg editor's Shadow picker.
 *
 * @since 1.0.0
 * @param WP_Theme_JSON_Data $theme_json The theme.json data object.
 * @return WP_Theme_JSON_Data
 */
function tt5dm_inject_shadow_presets( $theme_json ) {
	if ( ! tt5dm_is_compatible() ) {
		return $theme_json;
	}

	$options = tt5dm_get_options();

	$natural = ! empty( $options['shadow_natural'] )
		? $options['shadow_natural']
		: '0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.08)';

	$soft = ! empty( $options['shadow_soft'] )
		? $options['shadow_soft']
		: '0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -2px rgba(0,0,0,0.1)';

	$hard = ! empty( $options['shadow_hard'] )
		? $options['shadow_hard']
		: '4px 4px 0 0 currentColor';

	$new_data = array(
		'version'  => 3,
		'settings' => array(
			'shadow' => array(
				'presets' => array(
					array(
						'name'   => __( 'Natural', 'tt5-dark-mode' ),
						'slug'   => 'natural',
						'shadow' => $natural,
					),
					array(
						'name'   => __( 'Soft', 'tt5-dark-mode' ),
						'slug'   => 'soft',
						'shadow' => $soft,
					),
					array(
						'name'   => __( 'Hard', 'tt5-dark-mode' ),
						'slug'   => 'hard',
						'shadow' => $hard,
					),
				),
			),
		),
	);

	return $theme_json->update_with( $new_data );
}
add_filter( 'wp_theme_json_data_theme', 'tt5dm_inject_shadow_presets' );

/**
 * Output dark mode shadow adjustments on the frontend.
 *
 * @since 1.0.0
 */
function tt5dm_shadow_dark_mode_css() {
	$options     = tt5dm_get_options();
	$shadow_dark = isset( $options['shadow_dark_mode'] ) ? $options['shadow_dark_mode'] : 'inherit';

	if ( 'inherit' === $shadow_dark ) {
		return;
	}

	$css = '';

	if ( 'darken' === $shadow_dark ) {
		$css .= "html.tt5-dark-mode [class*='has-'] { --wp--preset--shadow--natural: 0 2px 6px rgba(0,0,0,0.4), 0 1px 3px rgba(0,0,0,0.3); }\n";
		$css .= "html.tt5-dark-mode [class*='has-'] { --wp--preset--shadow--soft: 0 6px 12px -2px rgba(0,0,0,0.35), 0 3px 6px -3px rgba(0,0,0,0.3); }\n";
	} elseif ( 'glow' === $shadow_dark ) {
		$css .= "html.tt5-dark-mode [class*='has-'] { --wp--preset--shadow--natural: 0 0 8px rgba(255,255,255,0.08), 0 0 3px rgba(255,255,255,0.06); }\n";
		$css .= "html.tt5-dark-mode [class*='has-'] { --wp--preset--shadow--soft: 0 0 15px rgba(255,255,255,0.06), 0 0 6px rgba(255,255,255,0.04); }\n";
	}

	if ( $css ) {
		wp_add_inline_style( 'tt5dm-palette', "\n/* Shadow — Dark Mode adjustment */\n" . $css );
	}
}
add_action( 'wp_enqueue_scripts', 'tt5dm_shadow_dark_mode_css', 20 );

// ─────────────────────────────────────────────────────────────────
// 8. Admin: Assets
// ─────────────────────────────────────────────────────────────────

/**
 * Enqueue admin CSS and JS only on our settings page.
 *
 * @since 1.0.0
 * @param string $hook Current admin page hook.
 */
function tt5dm_admin_assets( $hook ) {
	if ( 'settings_page_tt5-dark-mode' !== $hook ) {
		return;
	}

	wp_enqueue_style(
		'tt5c-admin',
		TT5DM_URL . 'assets/css/admin.css',
		array(),
		TT5DM_VERSION
	);

	wp_enqueue_script(
		'tt5c-admin',
		TT5DM_URL . 'assets/js/admin.js',
		array(),
		TT5DM_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'tt5dm_admin_assets' );

// ─────────────────────────────────────────────────────────────────
// 9. Admin: Settings registration
// ─────────────────────────────────────────────────────────────────

/**
 * Register all settings, sections, and fields.
 *
 * @since 1.0.0 Complete rewrite with tabbed architecture.
 */
function tt5dm_register_settings() {
	register_setting(
		'tt5dm_settings',
		'tt5dm_options',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'tt5dm_sanitize_options',
			'default'           => tt5dm_get_defaults(),
		)
	);

	// ══════════════════════════════════════════════════════════════
	// TAB 1: Dark Mode
	// ══════════════════════════════════════════════════════════════

	add_settings_section( 'tt5c_dm', __( 'Dark Mode Settings', 'tt5-dark-mode' ), 'tt5dm_section_dark_mode', 'tt5c-tab-darkmode' );
	add_settings_field( 'palette', __( 'Dark Palette', 'tt5-dark-mode' ), 'tt5dm_field_palette', 'tt5c-tab-darkmode', 'tt5c_dm' );
	add_settings_field( 'enable_auto', __( 'Auto Mode', 'tt5-dark-mode' ), 'tt5dm_field_enable_auto', 'tt5c-tab-darkmode', 'tt5c_dm' );

	// ══════════════════════════════════════════════════════════════
	// TAB 2: Focus & Outline
	// ══════════════════════════════════════════════════════════════

	// Global.
	add_settings_section( 'tt5c_focus_global', __( 'Global Focus Behavior', 'tt5-dark-mode' ), 'tt5dm_section_focus_global', 'tt5c-tab-focus' );
	add_settings_field( 'focus_mode', __( 'Focus Mode', 'tt5-dark-mode' ), 'tt5dm_field_focus_mode', 'tt5c-tab-focus', 'tt5c_focus_global' );
	add_settings_field( 'focus_global_color', __( 'Outline Color', 'tt5-dark-mode' ), 'tt5dm_field_focus_global_color', 'tt5c-tab-focus', 'tt5c_focus_global' );
	add_settings_field( 'focus_global_width', __( 'Outline Width', 'tt5-dark-mode' ), 'tt5dm_field_focus_global_width', 'tt5c-tab-focus', 'tt5c_focus_global' );
	add_settings_field( 'focus_global_style', __( 'Outline Style', 'tt5-dark-mode' ), 'tt5dm_field_focus_global_style', 'tt5c-tab-focus', 'tt5c_focus_global' );
	add_settings_field( 'focus_global_offset', __( 'Outline Offset', 'tt5-dark-mode' ), 'tt5dm_field_focus_global_offset', 'tt5c-tab-focus', 'tt5c_focus_global' );

	// Element-level overrides.
	add_settings_section( 'tt5c_focus_elements', __( 'Element-Level Overrides', 'tt5-dark-mode' ), 'tt5dm_section_focus_elements', 'tt5c-tab-focus' );
	add_settings_field( 'focus_btn', __( 'Buttons', 'tt5-dark-mode' ), 'tt5dm_field_focus_btn', 'tt5c-tab-focus', 'tt5c_focus_elements' );
	add_settings_field( 'focus_input', __( 'Form Inputs', 'tt5-dark-mode' ), 'tt5dm_field_focus_input', 'tt5c-tab-focus', 'tt5c_focus_elements' );
	add_settings_field( 'focus_nav', __( 'Navigation', 'tt5-dark-mode' ), 'tt5dm_field_focus_nav', 'tt5c-tab-focus', 'tt5c_focus_elements' );

	// Dark mode.
	add_settings_section( 'tt5c_focus_dark', __( 'Dark Mode Focus', 'tt5-dark-mode' ), 'tt5dm_section_focus_dark', 'tt5c-tab-focus' );
	add_settings_field( 'focus_dark', __( 'Dark Mode Outline', 'tt5-dark-mode' ), 'tt5dm_field_focus_dark', 'tt5c-tab-focus', 'tt5c_focus_dark' );

	// ══════════════════════════════════════════════════════════════
	// TAB 3: Box Shadow
	// ══════════════════════════════════════════════════════════════

	add_settings_section( 'tt5c_shadow_presets', __( 'Shadow Presets', 'tt5-dark-mode' ), 'tt5dm_section_shadow_presets', 'tt5c-tab-shadows' );
	add_settings_field( 'shadow_natural', __( 'Natural', 'tt5-dark-mode' ), 'tt5dm_field_shadow_natural', 'tt5c-tab-shadows', 'tt5c_shadow_presets' );
	add_settings_field( 'shadow_soft', __( 'Soft', 'tt5-dark-mode' ), 'tt5dm_field_shadow_soft', 'tt5c-tab-shadows', 'tt5c_shadow_presets' );
	add_settings_field( 'shadow_hard', __( 'Hard', 'tt5-dark-mode' ), 'tt5dm_field_shadow_hard', 'tt5c-tab-shadows', 'tt5c_shadow_presets' );
	add_settings_field( 'shadow_dark_mode', __( 'Dark Mode Shadows', 'tt5-dark-mode' ), 'tt5dm_field_shadow_dark_mode', 'tt5c-tab-shadows', 'tt5c_shadow_presets' );

	// ══════════════════════════════════════════════════════════════
	// TAB 4: Links & Hover
	// ══════════════════════════════════════════════════════════════

	add_settings_section( 'tt5c_links', __( 'Link & Hover Effects', 'tt5-dark-mode' ), 'tt5dm_section_links', 'tt5c-tab-links' );
	add_settings_field( 'link_hover_color', __( 'Link Hover Color', 'tt5-dark-mode' ), 'tt5dm_field_link_hover_color', 'tt5c-tab-links', 'tt5c_links' );
	add_settings_field( 'link_underline_style', __( 'Hover Underline Style', 'tt5-dark-mode' ), 'tt5dm_field_link_underline_style', 'tt5c-tab-links', 'tt5c_links' );
	add_settings_field( 'link_transition_ms', __( 'Transition Duration', 'tt5-dark-mode' ), 'tt5dm_field_link_transition_ms', 'tt5c-tab-links', 'tt5c_links' );
	add_settings_field( 'btn_hover_mix_percent', __( 'Button Hover Opacity', 'tt5-dark-mode' ), 'tt5dm_field_btn_hover_mix', 'tt5c-tab-links', 'tt5c_links' );
}
add_action( 'admin_init', 'tt5dm_register_settings' );

// ─────────────────────────────────────────────────────────────────
// 10. Admin: Section descriptions
// ─────────────────────────────────────────────────────────────────

/** @since 1.0.0 */
function tt5dm_section_dark_mode() {
	if ( tt5dm_is_base_dark() ) {
		echo '<div class="notice notice-info inline"><p>';
		echo '<strong>' . esc_html__( 'Dark base Style Variation detected', 'tt5-dark-mode' ) . '</strong><br>';
		echo esc_html__( 'The plugin will automatically invert its logic: providing a light mode switch instead of dark mode.', 'tt5-dark-mode' );
		echo '</p></div>';
	}

	echo '<p class="description">';
	esc_html_e( 'Choose the dark palette and configure auto mode. Place the "Dark Mode Toggle" block in your header template via the Site Editor.', 'tt5-dark-mode' );
	echo '</p>';
}

/** @since 1.0.0 */
function tt5dm_section_focus_global() {
	echo '<p class="description">';
	esc_html_e( 'Fix Twenty Twenty-Five\'s crude default focus styles. These settings apply to all interactive elements site-wide. Leave fields empty to use sensible defaults.', 'tt5-dark-mode' );
	echo '</p>';
}

/** @since 1.0.0 */
function tt5dm_section_focus_elements() {
	echo '<p class="description">';
	esc_html_e( 'Override the global focus settings for specific element types. Uncheck "Inherit Global" to reveal per-element controls.', 'tt5-dark-mode' );
	echo '</p>';
}

/** @since 1.0.0 */
function tt5dm_section_focus_dark() {
	echo '<p class="description">';
	esc_html_e( 'Optionally use a different focus outline color when dark mode is active (e.g. a brighter color for better contrast on dark backgrounds).', 'tt5-dark-mode' );
	echo '</p>';
}

/** @since 1.0.0 */
function tt5dm_section_shadow_presets() {
	echo '<p class="description">';
	echo wp_kses(
		__( 'Define box-shadow presets that appear in the Gutenberg editor\'s Shadow picker. Fixes TT5\'s broken <code>var:preset|shadow|natural</code> reference in the Noon style variation.', 'tt5-dark-mode' ),
		array( 'code' => array() )
	);
	echo '</p>';
}

/** @since 1.0.0 */
function tt5dm_section_links() {
	echo '<p class="description">';
	esc_html_e( 'Customize link hover effects and button hover opacity. TT5\'s default is a simple dotted underline with no color change or transition animation.', 'tt5-dark-mode' );
	echo '</p>';
}

// ─────────────────────────────────────────────────────────────────
// 11. Admin: Field renderers — Helpers
// ─────────────────────────────────────────────────────────────────

/**
 * Color swatches used for focus and link color pickers.
 *
 * @since 1.0.0
 * @return array
 */
function tt5dm_get_color_swatches() {
	return array(
		'#007cba' => 'WP Blue',
		'#d63638' => 'WP Red',
		'#00a32a' => 'WP Green',
		'#686868' => 'Accent-4 (default)',
		'#111111' => 'Dark',
		'#FFFFFF' => 'White',
		'#79F3B1' => 'Midnight green',
		'#4B52FF' => 'Twilight blue',
		'#FF7A5C' => 'Twilight coral',
		'#FFEE58' => 'Yellow',
	);
}

/**
 * Render a color text input with swatch presets.
 *
 * @since 1.0.0
 * @param string $name        Option key name.
 * @param string $value       Current value.
 * @param string $placeholder Placeholder text.
 * @param string $description Help text.
 */
function tt5dm_render_color_field( $name, $value, $placeholder = '', $description = '' ) {
	$swatches = tt5dm_get_color_swatches();

	echo '<div class="tt5c-color-field-wrap">';

	// Text input + preview swatch.
	printf(
		'<div class="tt5c-color-input-row">'
		. '<input type="text" name="tt5dm_options[%s]" value="%s" class="regular-text" placeholder="%s" '
		. 'style="max-width:180px;font-family:monospace;" data-tt5c-color>'
		. '<span class="tt5c-color-preview" style="background:%s;"></span>'
		. '</div>',
		esc_attr( $name ),
		esc_attr( $value ),
		esc_attr( $placeholder ),
		esc_attr( $value ?: 'transparent' )
	);

	// Swatch row.
	echo '<div class="tt5c-swatch-row">';
	foreach ( $swatches as $hex => $label ) {
		$border = ( '#FFFFFF' === $hex ) ? 'border:1px solid #ccc;' : '';
		printf(
			'<button type="button" class="tt5c-swatch" data-color="%s" title="%s" style="background:%s;%s"></button>',
			esc_attr( $hex ),
			esc_attr( $label ),
			esc_attr( $hex ),
			$border
		);
	}
	echo '</div>';

	if ( $description ) {
		echo '<p class="description">' . esc_html( $description ) . '</p>';
	}

	echo '</div>';
}

// ─────────────────────────────────────────────────────────────────
// 12. Admin: Field renderers — Tab 1 (Dark Mode)
// ─────────────────────────────────────────────────────────────────

/** @since 1.0.0 */
function tt5dm_field_palette() {
	$options  = tt5dm_get_options();
	$current  = $options['palette'];
	$palettes = tt5dm_get_palettes();

	echo '<fieldset>';
	foreach ( $palettes as $key => $palette ) {
		$checked = checked( $current, $key, false );

		$swatches = '';
		foreach ( $palette['colors'] as $slug => $color ) {
			if ( strpos( $color, 'rgba' ) !== false || strpos( $color, 'color-mix' ) !== false ) {
				continue;
			}
			$swatches .= sprintf(
				'<span style="display:inline-block;width:22px;height:22px;background:%s;border:1px solid rgba(128,128,128,0.3);border-radius:4px;margin-right:4px;vertical-align:middle;" title="%s"></span>',
				esc_attr( $color ),
				esc_attr( $slug )
			);
		}

		printf(
			'<label style="display:flex;align-items:center;gap:10px;margin-bottom:12px;cursor:pointer;">'
			. '<input type="radio" name="tt5dm_options[palette]" value="%s" %s>'
			. '<strong>%s</strong> %s'
			. '</label>',
			esc_attr( $key ),
			$checked,
			esc_html( $palette['label'] ),
			$swatches
		);
	}
	echo '</fieldset>';
	echo '<p class="description">';
	esc_html_e( 'All palettes are sourced from Twenty Twenty-Five official Style Variations.', 'tt5-dark-mode' );
	echo '</p>';
}

/** @since 1.0.0 */
function tt5dm_field_enable_auto() {
	$options = tt5dm_get_options();
	$checked = ! empty( $options['enable_auto'] );

	printf(
		'<label><input type="checkbox" name="tt5dm_options[enable_auto]" value="1" %s> %s</label>',
		checked( $checked, true, false ),
		esc_html__( 'Enable three-state cycle (Auto / Dark / Light)', 'tt5-dark-mode' )
	);
	echo '<p class="description">';
	esc_html_e( 'When enabled, visitors can choose "Auto" to follow their OS dark mode preference.', 'tt5-dark-mode' );
	echo '</p>';
}

// ─────────────────────────────────────────────────────────────────
// 13. Admin: Field renderers — Tab 2 (Focus & Outline)
// ─────────────────────────────────────────────────────────────────

/** @since 1.0.0 */
function tt5dm_field_focus_mode() {
	$options = tt5dm_get_options();
	$current = $options['focus_mode'];

	$modes = array(
		'focus-visible' => __( 'focus-visible — Keyboard only (recommended)', 'tt5-dark-mode' ),
		'focus'         => __( 'focus — Keyboard + mouse click', 'tt5-dark-mode' ),
		'disabled'      => __( 'Disabled — No focus outlines (not recommended)', 'tt5-dark-mode' ),
	);

	echo '<select name="tt5dm_options[focus_mode]">';
	foreach ( $modes as $value => $label ) {
		printf(
			'<option value="%s" %s>%s</option>',
			esc_attr( $value ),
			selected( $current, $value, false ),
			esc_html( $label )
		);
	}
	echo '</select>';
	echo '<p class="description">';
	esc_html_e( 'focus-visible: outlines only appear on keyboard navigation (Tab key), not on mouse clicks. This is the modern UX standard.', 'tt5-dark-mode' );
	echo '</p>';
}

/** @since 1.0.0 */
function tt5dm_field_focus_global_color() {
	$options = tt5dm_get_options();
	tt5dm_render_color_field(
		'focus_global_color',
		$options['focus_global_color'],
		'accent-4',
		__( 'CSS color value. Empty = uses theme accent-4 color.', 'tt5-dark-mode' )
	);
}

/** @since 1.0.0 */
function tt5dm_field_focus_global_width() {
	$options = tt5dm_get_options();
	printf(
		'<input type="number" name="tt5dm_options[focus_global_width]" value="%s" min="1" max="5" step="1" style="width:80px;" placeholder="2"> px',
		esc_attr( $options['focus_global_width'] )
	);
	echo '<p class="description">' . esc_html__( 'Outline thickness. Default: 2px.', 'tt5-dark-mode' ) . '</p>';
}

/** @since 1.0.0 */
function tt5dm_field_focus_global_style() {
	$options = tt5dm_get_options();
	$current = $options['focus_global_style'];
	$styles  = array( 'solid', 'dashed', 'dotted' );

	echo '<select name="tt5dm_options[focus_global_style]">';
	foreach ( $styles as $s ) {
		printf(
			'<option value="%s" %s>%s</option>',
			esc_attr( $s ),
			selected( $current, $s, false ),
			esc_html( $s )
		);
	}
	echo '</select>';
	echo '<p class="description">' . esc_html__( 'Default: solid.', 'tt5-dark-mode' ) . '</p>';
}

/** @since 1.0.0 */
function tt5dm_field_focus_global_offset() {
	$options = tt5dm_get_options();
	printf(
		'<input type="number" name="tt5dm_options[focus_global_offset]" value="%s" min="0" max="10" step="1" style="width:80px;" placeholder="2"> px',
		esc_attr( $options['focus_global_offset'] )
	);
	echo '<p class="description">' . esc_html__( 'Gap between element edge and outline. Default: 2px.', 'tt5-dark-mode' ) . '</p>';
}

/** @since 1.0.0 */
function tt5dm_field_focus_btn() {
	$options = tt5dm_get_options();
	$inherit = ! empty( $options['focus_btn_inherit'] );

	printf(
		'<label><input type="checkbox" name="tt5dm_options[focus_btn_inherit]" value="1" %s class="tt5c-inherit-toggle"> %s</label>',
		checked( $inherit, true, false ),
		esc_html__( 'Inherit global settings', 'tt5-dark-mode' )
	);

	$hidden = $inherit ? ' style="display:none;"' : '';
	echo '<div class="tt5c-element-fields"' . $hidden . '>';

	echo '<div class="tt5c-inline-field"><label>' . esc_html__( 'Color:', 'tt5-dark-mode' ) . '</label>';
	tt5dm_render_color_field( 'focus_btn_color', $options['focus_btn_color'], 'inherit global' );
	echo '</div>';

	echo '<div class="tt5c-inline-field"><label>' . esc_html__( 'Offset:', 'tt5-dark-mode' ) . '</label>';
	printf(
		'<input type="number" name="tt5dm_options[focus_btn_offset]" value="%s" min="0" max="10" step="1" style="width:80px;" placeholder="2"> px',
		esc_attr( $options['focus_btn_offset'] )
	);
	echo '</div>';

	echo '</div>';
}

/** @since 1.0.0 */
function tt5dm_field_focus_input() {
	$options = tt5dm_get_options();
	$inherit = ! empty( $options['focus_input_inherit'] );

	printf(
		'<label><input type="checkbox" name="tt5dm_options[focus_input_inherit]" value="1" %s class="tt5c-inherit-toggle"> %s</label>',
		checked( $inherit, true, false ),
		esc_html__( 'Inherit global settings', 'tt5-dark-mode' )
	);

	$hidden = $inherit ? ' style="display:none;"' : '';
	echo '<div class="tt5c-element-fields"' . $hidden . '>';

	echo '<div class="tt5c-inline-field"><label>' . esc_html__( 'Color:', 'tt5-dark-mode' ) . '</label>';
	tt5dm_render_color_field( 'focus_input_color', $options['focus_input_color'], 'inherit global' );
	echo '</div>';

	printf(
		'<div class="tt5c-inline-field"><label><input type="checkbox" name="tt5dm_options[focus_input_use_shadow]" value="1" %s> %s</label></div>',
		checked( ! empty( $options['focus_input_use_shadow'] ), true, false ),
		esc_html__( 'Also add box-shadow ring (better UX for inputs)', 'tt5-dark-mode' )
	);

	echo '</div>';
}

/** @since 1.0.0 */
function tt5dm_field_focus_nav() {
	$options = tt5dm_get_options();
	$inherit = ! empty( $options['focus_nav_inherit'] );

	printf(
		'<label><input type="checkbox" name="tt5dm_options[focus_nav_inherit]" value="1" %s class="tt5c-inherit-toggle"> %s</label>',
		checked( $inherit, true, false ),
		esc_html__( 'Inherit global settings', 'tt5-dark-mode' )
	);

	$hidden = $inherit ? ' style="display:none;"' : '';
	echo '<div class="tt5c-element-fields"' . $hidden . '>';

	echo '<div class="tt5c-inline-field"><label>' . esc_html__( 'Offset:', 'tt5-dark-mode' ) . '</label>';
	printf(
		'<input type="number" name="tt5dm_options[focus_nav_offset]" value="%s" min="0" max="10" step="1" style="width:80px;" placeholder="4"> px',
		esc_attr( $options['focus_nav_offset'] )
	);
	echo '</div>';

	echo '<p class="description">' . esc_html__( 'TT5 uses 4px offset for parent nav items and 0px for submenu. Customize here.', 'tt5-dark-mode' ) . '</p>';
	echo '</div>';
}

/** @since 1.0.0 */
function tt5dm_field_focus_dark() {
	$options = tt5dm_get_options();
	$inherit = ! empty( $options['focus_dark_inherit'] );

	printf(
		'<label><input type="checkbox" name="tt5dm_options[focus_dark_inherit]" value="1" %s class="tt5c-inherit-toggle"> %s</label>',
		checked( $inherit, true, false ),
		esc_html__( 'Use same color as light mode', 'tt5-dark-mode' )
	);

	$hidden = $inherit ? ' style="display:none;"' : '';
	echo '<div class="tt5c-element-fields"' . $hidden . '>';

	echo '<div class="tt5c-inline-field"><label>' . esc_html__( 'Dark Mode Outline Color:', 'tt5-dark-mode' ) . '</label>';
	tt5dm_render_color_field(
		'focus_dark_color',
		$options['focus_dark_color'],
		'#79F3B1',
		__( 'A brighter color often works better on dark backgrounds.', 'tt5-dark-mode' )
	);
	echo '</div>';

	echo '</div>';
}

// ─────────────────────────────────────────────────────────────────
// 14. Admin: Field renderers — Tab 3 (Box Shadow)
// ─────────────────────────────────────────────────────────────────

/**
 * Render a shadow preset field with live preview.
 *
 * @since 1.0.0
 * @param string $name        Option key.
 * @param string $value       Current value.
 * @param string $description Help text.
 */
function tt5dm_render_shadow_field( $name, $value, $description = '' ) {
	printf(
		'<div class="tt5c-shadow-field">'
		. '<input type="text" name="tt5dm_options[%s]" value="%s" class="large-text" style="font-family:monospace;font-size:13px;" data-tt5c-shadow>'
		. '<div class="tt5c-shadow-preview" style="box-shadow:%s;"></div>'
		. '</div>',
		esc_attr( $name ),
		esc_attr( $value ),
		esc_attr( $value )
	);

	if ( $description ) {
		echo '<p class="description">' . esc_html( $description ) . '</p>';
	}
}

/** @since 1.0.0 */
function tt5dm_field_shadow_natural() {
	$options = tt5dm_get_options();
	tt5dm_render_shadow_field(
		'shadow_natural',
		$options['shadow_natural'],
		__( 'Referenced by TT5 Noon variation (var:preset|shadow|natural). Without this, buttons have no shadow.', 'tt5-dark-mode' )
	);
}

/** @since 1.0.0 */
function tt5dm_field_shadow_soft() {
	$options = tt5dm_get_options();
	tt5dm_render_shadow_field(
		'shadow_soft',
		$options['shadow_soft'],
		__( 'Subtle elevated shadow for cards and containers.', 'tt5-dark-mode' )
	);
}

/** @since 1.0.0 */
function tt5dm_field_shadow_hard() {
	$options = tt5dm_get_options();
	tt5dm_render_shadow_field(
		'shadow_hard',
		$options['shadow_hard'],
		__( 'Sharp geometric shadow for bold design styles.', 'tt5-dark-mode' )
	);
}

/** @since 1.0.0 */
function tt5dm_field_shadow_dark_mode() {
	$options = tt5dm_get_options();
	$current = $options['shadow_dark_mode'];

	$modes = array(
		'inherit' => __( 'Inherit — Use same shadows in dark mode', 'tt5-dark-mode' ),
		'darken'  => __( 'Darken — Deeper, more opaque shadows', 'tt5-dark-mode' ),
		'glow'    => __( 'Glow — Subtle white glow effect', 'tt5-dark-mode' ),
	);

	echo '<select name="tt5dm_options[shadow_dark_mode]">';
	foreach ( $modes as $value => $label ) {
		printf(
			'<option value="%s" %s>%s</option>',
			esc_attr( $value ),
			selected( $current, $value, false ),
			esc_html( $label )
		);
	}
	echo '</select>';
	echo '<p class="description">';
	esc_html_e( 'Standard shadows are barely visible on dark backgrounds. "Darken" increases opacity; "Glow" uses white light.', 'tt5-dark-mode' );
	echo '</p>';
}

// ─────────────────────────────────────────────────────────────────
// 15. Admin: Field renderers — Tab 4 (Links & Hover)
// ─────────────────────────────────────────────────────────────────

/** @since 1.0.0 */
function tt5dm_field_link_hover_color() {
	$options = tt5dm_get_options();
	tt5dm_render_color_field(
		'link_hover_color',
		$options['link_hover_color'],
		'currentColor',
		__( 'TT5 default: no color change on hover. Set a color to add visual feedback.', 'tt5-dark-mode' )
	);
}

/** @since 1.0.0 */
function tt5dm_field_link_underline_style() {
	$options = tt5dm_get_options();
	$current = $options['link_underline_style'];

	$styles = array(
		''       => __( 'Theme default (dotted)', 'tt5-dark-mode' ),
		'solid'  => __( 'Solid', 'tt5-dark-mode' ),
		'dashed' => __( 'Dashed', 'tt5-dark-mode' ),
		'dotted' => __( 'Dotted', 'tt5-dark-mode' ),
		'none'   => __( 'None (remove underline)', 'tt5-dark-mode' ),
	);

	echo '<select name="tt5dm_options[link_underline_style]">';
	foreach ( $styles as $value => $label ) {
		printf(
			'<option value="%s" %s>%s</option>',
			esc_attr( $value ),
			selected( $current, $value, false ),
			esc_html( $label )
		);
	}
	echo '</select>';
	echo '<p class="description">';
	esc_html_e( 'Controls the underline style that appears on link hover.', 'tt5-dark-mode' );
	echo '</p>';
}

/** @since 1.0.0 */
function tt5dm_field_link_transition_ms() {
	$options = tt5dm_get_options();
	printf(
		'<input type="number" name="tt5dm_options[link_transition_ms]" value="%s" min="0" max="1000" step="50" style="width:100px;" placeholder="0"> ms',
		esc_attr( $options['link_transition_ms'] )
	);
	echo '<p class="description">';
	esc_html_e( 'TT5 default: 0 (no animation). Try 150–300ms for smooth hover transitions.', 'tt5-dark-mode' );
	echo '</p>';
}

/** @since 1.0.0 */
function tt5dm_field_btn_hover_mix() {
	$options = tt5dm_get_options();
	printf(
		'<input type="number" name="tt5dm_options[btn_hover_mix_percent]" value="%s" min="50" max="100" step="5" style="width:100px;" placeholder="85"> %%',
		esc_attr( $options['btn_hover_mix_percent'] )
	);
	echo '<p class="description">';
	esc_html_e( 'TT5 uses color-mix() at 85%. Lower values = more transparent hover. Empty = theme default (85%).', 'tt5-dark-mode' );
	echo '</p>';
}

// ─────────────────────────────────────────────────────────────────
// 16. Admin: Settings page (tabbed)
// ─────────────────────────────────────────────────────────────────

/**
 * Add settings page to admin menu.
 *
 * @since 1.0.0 Renamed to TT5 Dark Mode & Customizer.
 */
function tt5dm_add_menu() {
	add_options_page(
		__( 'TT5 Dark Mode & Customizer', 'tt5-dark-mode' ),
		__( 'TT5 Customizer', 'tt5-dark-mode' ),
		'manage_options',
		'tt5-dark-mode',
		'tt5dm_settings_page'
	);
}
add_action( 'admin_menu', 'tt5dm_add_menu' );

/**
 * Render the tabbed settings page.
 *
 * @since 1.0.0 Complete rewrite with tabbed interface.
 */
function tt5dm_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( ! tt5dm_is_compatible() ) {
		echo '<div class="notice notice-error"><p>';
		esc_html_e( 'TT5 Dark Mode & Customizer requires the Twenty Twenty-Five theme (or a child theme) to be active.', 'tt5-dark-mode' );
		echo '</p></div>';
	}
	?>
	<div class="wrap tt5c-wrap">
		<h1><?php esc_html_e( 'TT5 Dark Mode & Customizer', 'tt5-dark-mode' ); ?></h1>

		<nav class="nav-tab-wrapper tt5c-tabs" role="tablist">
			<a href="#dark-mode" class="nav-tab nav-tab-active" data-tab="darkmode" role="tab" aria-selected="true">
				<?php esc_html_e( 'Dark Mode', 'tt5-dark-mode' ); ?>
			</a>
			<a href="#focus" class="nav-tab" data-tab="focus" role="tab" aria-selected="false">
				<?php esc_html_e( 'Focus & Outline', 'tt5-dark-mode' ); ?>
			</a>
			<a href="#shadows" class="nav-tab" data-tab="shadows" role="tab" aria-selected="false">
				<?php esc_html_e( 'Box Shadow', 'tt5-dark-mode' ); ?>
			</a>
			<a href="#links" class="nav-tab" data-tab="links" role="tab" aria-selected="false">
				<?php esc_html_e( 'Links & Hover', 'tt5-dark-mode' ); ?>
			</a>
			<a href="#advanced" class="nav-tab" data-tab="advanced" role="tab" aria-selected="false">
				<?php esc_html_e( 'Advanced', 'tt5-dark-mode' ); ?>
			</a>
		</nav>

		<form method="post" action="options.php">
			<?php settings_fields( 'tt5dm_settings' ); ?>

			<!-- Tab 1: Dark Mode -->
			<div id="tab-darkmode" class="tt5c-tab-panel tt5c-tab-panel--active" role="tabpanel">
				<?php do_settings_sections( 'tt5c-tab-darkmode' ); ?>
			</div>

			<!-- Tab 2: Focus & Outline -->
			<div id="tab-focus" class="tt5c-tab-panel" role="tabpanel">
				<?php do_settings_sections( 'tt5c-tab-focus' ); ?>
			</div>

			<!-- Tab 3: Box Shadow -->
			<div id="tab-shadows" class="tt5c-tab-panel" role="tabpanel">
				<?php do_settings_sections( 'tt5c-tab-shadows' ); ?>
			</div>

			<!-- Tab 4: Links & Hover -->
			<div id="tab-links" class="tt5c-tab-panel" role="tabpanel">
				<?php do_settings_sections( 'tt5c-tab-links' ); ?>
			</div>

			<!-- Tab 5: Advanced -->
			<div id="tab-advanced" class="tt5c-tab-panel" role="tabpanel">
				<h2><?php esc_html_e( 'Custom CSS', 'tt5-dark-mode' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Add custom CSS that will be injected on the frontend. This CSS loads after all plugin styles.', 'tt5-dark-mode' ); ?>
				</p>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'CSS Code', 'tt5-dark-mode' ); ?></th>
						<td>
							<?php $options = tt5dm_get_options(); ?>
							<textarea name="tt5dm_options[custom_css]" rows="12" class="large-text code" style="font-family:monospace;font-size:13px;" placeholder="/* Your custom CSS here */"><?php echo esc_textarea( $options['custom_css'] ); ?></textarea>
							<p class="description">
								<?php esc_html_e( 'Tip: Use html.tt5-dark-mode and html.tt5-light-mode selectors for mode-specific styles.', 'tt5-dark-mode' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<hr>
				<h2><?php esc_html_e( 'Toggle Button Focus (Legacy)', 'tt5-dark-mode' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'These settings control the Dark Mode Toggle button\'s focus outline specifically. They are preserved from v3.2 for backward compatibility. The global Focus & Outline settings (Tab 2) now provide site-wide control.', 'tt5-dark-mode' ); ?>
				</p>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Toggle Outline Color', 'tt5-dark-mode' ); ?></th>
						<td>
							<?php
							tt5dm_render_color_field(
								'focus_color',
								$options['focus_color'],
								'currentColor',
								__( 'Overrides --tt5dm-focus-color for the toggle button only.', 'tt5-dark-mode' )
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Toggle Outline Width', 'tt5-dark-mode' ); ?></th>
						<td>
							<?php
							printf(
								'<input type="number" name="tt5dm_options[focus_width]" value="%s" min="1" max="10" step="1" style="width:80px;" placeholder="2"> px',
								esc_attr( $options['focus_width'] )
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Toggle Outline Offset', 'tt5-dark-mode' ); ?></th>
						<td>
							<?php
							printf(
								'<input type="number" name="tt5dm_options[focus_offset]" value="%s" min="0" max="20" step="1" style="width:80px;" placeholder="2"> px',
								esc_attr( $options['focus_offset'] )
							);
							?>
						</td>
					</tr>
				</table>
			</div>

			<?php submit_button( __( 'Save Settings', 'tt5-dark-mode' ) ); ?>
		</form>

		<hr>
		<details class="tt5c-howto">
			<summary><strong><?php esc_html_e( 'How It Works', 'tt5-dark-mode' ); ?></strong></summary>
			<table class="widefat" style="max-width:700px;margin-top:12px;">
				<tbody>
					<tr><td><strong><?php esc_html_e( 'Core mechanism', 'tt5-dark-mode' ); ?></strong></td><td><?php esc_html_e( 'Overrides theme.json CSS custom properties. All blocks adapt automatically.', 'tt5-dark-mode' ); ?></td></tr>
					<tr><td><strong><?php esc_html_e( 'Zero FOUC', 'tt5-dark-mode' ); ?></strong></td><td><?php esc_html_e( 'Inline script in <head> reads preference before first paint.', 'tt5-dark-mode' ); ?></td></tr>
					<tr><td><strong><?php esc_html_e( 'Shadow presets', 'tt5-dark-mode' ); ?></strong></td><td><?php esc_html_e( 'Injected via wp_theme_json_data_theme filter — available in Gutenberg Shadow picker.', 'tt5-dark-mode' ); ?></td></tr>
					<tr><td><strong><?php esc_html_e( 'Focus fix', 'tt5-dark-mode' ); ?></strong></td><td><?php esc_html_e( 'Replaces TT5\'s crude global :focus with customizable :focus-visible.', 'tt5-dark-mode' ); ?></td></tr>
					<tr><td><strong><?php esc_html_e( 'Persistence', 'tt5-dark-mode' ); ?></strong></td><td><?php esc_html_e( 'User preference saved via cookie.', 'tt5-dark-mode' ); ?></td></tr>
				</tbody>
			</table>
		</details>

		<details class="tt5c-howto" style="margin-top:8px;">
			<summary><strong><?php esc_html_e( 'For Developers', 'tt5-dark-mode' ); ?></strong></summary>
			<pre style="background:#f0f0f1;padding:12px 16px;border-radius:4px;max-width:700px;overflow-x:auto;margin-top:12px;"><code>/* Global focus variables */
:root {
    --tt5c-focus-color:  #007cba;
    --tt5c-focus-width:  2px;
    --tt5c-focus-style:  solid;
    --tt5c-focus-offset: 2px;
}

/* Toggle-specific focus variables (legacy) */
:root {
    --tt5dm-focus-color:  currentColor;
    --tt5dm-focus-width:  2px;
    --tt5dm-focus-offset: 2px;
}

/* Mode-specific selectors */
html.tt5-dark-mode  { /* dark mode active  */ }
html.tt5-light-mode { /* light mode active */ }</code></pre>
			<p class="description" style="margin-top:8px;"><?php esc_html_e( 'CSS custom properties set in Additional CSS take precedence over these settings.', 'tt5-dark-mode' ); ?></p>
		</details>
	</div>
	<?php
}

// ─────────────────────────────────────────────────────────────────
// 17. Admin: Sanitization
// ─────────────────────────────────────────────────────────────────

/**
 * Sanitize all plugin options.
 *
 * @since 1.0.0 Complete rewrite for expanded options.
 * @param array $input Raw form input.
 * @return array Sanitized options.
 */
function tt5dm_sanitize_options( $input ) {
	$defaults = tt5dm_get_defaults();
	$output   = array();

	// Tab 1: Dark Mode.
	$valid_palettes    = array_keys( tt5dm_get_palettes() );
	$output['palette'] = isset( $input['palette'] ) && in_array( $input['palette'], $valid_palettes, true )
		? $input['palette']
		: 'evening';

	$output['enable_auto'] = ! empty( $input['enable_auto'] );

	// Tab 2: Focus & Outline — Global.
	$valid_focus_modes       = array( 'focus-visible', 'focus', 'disabled' );
	$output['focus_mode']    = isset( $input['focus_mode'] ) && in_array( $input['focus_mode'], $valid_focus_modes, true )
		? $input['focus_mode']
		: 'focus-visible';

	$output['focus_global_color'] = isset( $input['focus_global_color'] )
		? sanitize_text_field( trim( $input['focus_global_color'] ) )
		: '';

	$output['focus_global_width'] = '';
	if ( isset( $input['focus_global_width'] ) && '' !== trim( $input['focus_global_width'] ) ) {
		$output['focus_global_width'] = max( 1, min( 5, intval( $input['focus_global_width'] ) ) );
	}

	$valid_focus_styles          = array( 'solid', 'dashed', 'dotted' );
	$output['focus_global_style'] = isset( $input['focus_global_style'] ) && in_array( $input['focus_global_style'], $valid_focus_styles, true )
		? $input['focus_global_style']
		: 'solid';

	$output['focus_global_offset'] = '';
	if ( isset( $input['focus_global_offset'] ) && '' !== trim( $input['focus_global_offset'] ) ) {
		$output['focus_global_offset'] = max( 0, min( 10, intval( $input['focus_global_offset'] ) ) );
	}

	// Tab 2: Focus & Outline — Element overrides.
	$output['focus_btn_inherit'] = ! empty( $input['focus_btn_inherit'] );
	$output['focus_btn_color']   = isset( $input['focus_btn_color'] ) ? sanitize_text_field( trim( $input['focus_btn_color'] ) ) : '';
	$output['focus_btn_offset']  = '';
	if ( isset( $input['focus_btn_offset'] ) && '' !== trim( $input['focus_btn_offset'] ) ) {
		$output['focus_btn_offset'] = max( 0, min( 10, intval( $input['focus_btn_offset'] ) ) );
	}

	$output['focus_input_inherit']    = ! empty( $input['focus_input_inherit'] );
	$output['focus_input_color']      = isset( $input['focus_input_color'] ) ? sanitize_text_field( trim( $input['focus_input_color'] ) ) : '';
	$output['focus_input_use_shadow'] = ! empty( $input['focus_input_use_shadow'] );

	$output['focus_nav_inherit'] = ! empty( $input['focus_nav_inherit'] );
	$output['focus_nav_offset']  = '';
	if ( isset( $input['focus_nav_offset'] ) && '' !== trim( $input['focus_nav_offset'] ) ) {
		$output['focus_nav_offset'] = max( 0, min( 10, intval( $input['focus_nav_offset'] ) ) );
	}

	// Tab 2: Focus & Outline — Dark mode.
	$output['focus_dark_inherit'] = ! empty( $input['focus_dark_inherit'] );
	$output['focus_dark_color']   = isset( $input['focus_dark_color'] ) ? sanitize_text_field( trim( $input['focus_dark_color'] ) ) : '';

	// Tab 3: Box Shadow.
	$output['shadow_natural'] = isset( $input['shadow_natural'] ) ? sanitize_text_field( trim( $input['shadow_natural'] ) ) : $defaults['shadow_natural'];
	$output['shadow_soft']    = isset( $input['shadow_soft'] ) ? sanitize_text_field( trim( $input['shadow_soft'] ) ) : $defaults['shadow_soft'];
	$output['shadow_hard']    = isset( $input['shadow_hard'] ) ? sanitize_text_field( trim( $input['shadow_hard'] ) ) : $defaults['shadow_hard'];

	$valid_shadow_dark         = array( 'inherit', 'darken', 'glow' );
	$output['shadow_dark_mode'] = isset( $input['shadow_dark_mode'] ) && in_array( $input['shadow_dark_mode'], $valid_shadow_dark, true )
		? $input['shadow_dark_mode']
		: 'inherit';

	// Tab 4: Links & Hover.
	$output['link_hover_color'] = isset( $input['link_hover_color'] ) ? sanitize_text_field( trim( $input['link_hover_color'] ) ) : '';

	$valid_underline_styles        = array( '', 'solid', 'dashed', 'dotted', 'none' );
	$output['link_underline_style'] = isset( $input['link_underline_style'] ) && in_array( $input['link_underline_style'], $valid_underline_styles, true )
		? $input['link_underline_style']
		: '';

	$output['link_transition_ms'] = '';
	if ( isset( $input['link_transition_ms'] ) && '' !== trim( $input['link_transition_ms'] ) ) {
		$output['link_transition_ms'] = max( 0, min( 1000, intval( $input['link_transition_ms'] ) ) );
	}

	$output['btn_hover_mix_percent'] = '';
	if ( isset( $input['btn_hover_mix_percent'] ) && '' !== trim( $input['btn_hover_mix_percent'] ) ) {
		$output['btn_hover_mix_percent'] = max( 50, min( 100, intval( $input['btn_hover_mix_percent'] ) ) );
	}

	// Tab 5: Advanced.
	$output['custom_css'] = isset( $input['custom_css'] ) ? wp_strip_all_tags( $input['custom_css'] ) : '';

	// Legacy toggle-specific focus.
	$output['focus_color'] = isset( $input['focus_color'] )
		? sanitize_text_field( trim( $input['focus_color'] ) )
		: '';

	$output['focus_width'] = '';
	if ( isset( $input['focus_width'] ) && '' !== trim( $input['focus_width'] ) ) {
		$output['focus_width'] = max( 1, min( 10, intval( $input['focus_width'] ) ) );
	}

	$output['focus_offset'] = '';
	if ( isset( $input['focus_offset'] ) && '' !== trim( $input['focus_offset'] ) ) {
		$output['focus_offset'] = max( 0, min( 20, intval( $input['focus_offset'] ) ) );
	}

	return $output;
}

// ─────────────────────────────────────────────────────────────────
// 18. Plugin action links
// ─────────────────────────────────────────────────────────────────

/**
 * Add "Settings" link to plugin action links.
 *
 * @since 1.0.0
 * @param array $links Existing links.
 * @return array
 */
function tt5dm_plugin_action_links( $links ) {
	$settings_link = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'options-general.php?page=tt5-dark-mode' ) ),
		esc_html__( 'Settings', 'tt5-dark-mode' )
	);
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( TT5DM_FILE ), 'tt5dm_plugin_action_links' );

// ─────────────────────────────────────────────────────────────────
// 19. Activation / migration / uninstall
// ─────────────────────────────────────────────────────────────────

/**
 * Plugin activation: set defaults, migrate from older versions.
 *
 * @since 1.0.0 Migration from v3.2.0 to v1.0.0 option schema.
 */
function tt5dm_activate() {
	$options = get_option( 'tt5dm_options', false );

	if ( false === $options ) {
		update_option( 'tt5dm_options', tt5dm_get_defaults() );
		return;
	}

	$migrated = false;
	$defaults = tt5dm_get_defaults();

	// Remove deprecated V1 keys.
	foreach ( array( 'show_toggle', 'position' ) as $legacy_key ) {
		if ( isset( $options[ $legacy_key ] ) ) {
			unset( $options[ $legacy_key ] );
			$migrated = true;
		}
	}

	// Add missing keys with defaults.
	foreach ( $defaults as $key => $default ) {
		if ( ! array_key_exists( $key, $options ) ) {
			$options[ $key ] = $default;
			$migrated        = true;
		}
	}

	if ( $migrated ) {
		update_option( 'tt5dm_options', $options );
	}
}
register_activation_hook( TT5DM_FILE, 'tt5dm_activate' );

/**
 * Plugin uninstall: clean up.
 *
 * @since 1.0.0
 */
function tt5dm_uninstall() {
	delete_option( 'tt5dm_options' );
}
register_uninstall_hook( TT5DM_FILE, 'tt5dm_uninstall' );
