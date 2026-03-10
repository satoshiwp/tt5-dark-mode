<?php
/**
 * Toggle block — Server-side render template.
 *
 * v3.2: <button> is now the block root element. Gutenberg's block supports
 *       (border, color, spacing, typography) apply directly to the button,
 *       eliminating the redundant wrapper <div>.
 *
 * Labels are passed to view.js via data attributes (single source of truth).
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block content (empty for this block).
 * @var WP_Block $block      Block instance.
 *
 * @package TT5_Dark_Mode
 * @since   2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$variant    = isset( $attributes['variant'] ) ? $attributes['variant'] : 'pill';
$show_label = isset( $attributes['showLabel'] ) ? (bool) $attributes['showLabel'] : true;
$icon_size  = isset( $attributes['iconSize'] ) ? intval( $attributes['iconSize'] ) : 18;

$valid_variants = array( 'pill', 'icon-only', 'switch' );
if ( ! in_array( $variant, $valid_variants, true ) ) {
	$variant = 'pill';
}

$enable_auto = tt5dm_is_auto_enabled();

// ── SVG icons (Feather-style, stroke-based) ──
$svg_attrs = sprintf(
	'viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"',
	$icon_size
);

$icons = array(
	'sun'  => '<svg ' . $svg_attrs . '>'
		. '<circle cx="12" cy="12" r="5"/>'
		. '<line x1="12" y1="1" x2="12" y2="3"/>'
		. '<line x1="12" y1="21" x2="12" y2="23"/>'
		. '<line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/>'
		. '<line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>'
		. '<line x1="1" y1="12" x2="3" y2="12"/>'
		. '<line x1="21" y1="12" x2="23" y2="12"/>'
		. '<line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/>'
		. '<line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>'
		. '</svg>',
	'moon' => '<svg ' . $svg_attrs . '>'
		. '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>'
		. '</svg>',
);

if ( $enable_auto ) {
	$icons['auto'] = '<svg ' . $svg_attrs . '>'
		. '<circle cx="12" cy="12" r="10"/>'
		. '<path d="M12 2a10 10 0 0 1 0 20V2z" fill="currentColor" opacity="0.5"/>'
		. '</svg>';
}

// ── Labels (single source of truth for i18n) ──
$labels = array(
	'dark'  => esc_html__( 'Dark mode', 'tt5-dark-mode' ),
	'light' => esc_html__( 'Light mode', 'tt5-dark-mode' ),
);

if ( $enable_auto ) {
	$labels['auto'] = esc_html__( 'Auto', 'tt5-dark-mode' );
}

// ── Determine initial display from cookie ──
$pref = isset( $_COOKIE['tt5dm_pref'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['tt5dm_pref'] ) ) : 'auto';
if ( ! in_array( $pref, array( 'auto', 'dark', 'light' ), true ) ) {
	$pref = 'auto';
}

// In two-state mode, resolve 'auto' for initial render.
if ( ! $enable_auto && 'auto' === $pref ) {
	$pref = 'light';
}

$initial_icon_key = 'sun';
if ( 'dark' === $pref ) {
	$initial_icon_key = 'moon';
} elseif ( 'auto' === $pref && $enable_auto ) {
	$initial_icon_key = 'auto';
}

$initial_label_key = ( 'moon' === $initial_icon_key )
	? 'dark'
	: ( 'auto' === $initial_icon_key ? 'auto' : 'light' );

// ── Build label HTML ──
$label_html = '';
if ( $show_label && 'icon-only' !== $variant ) {
	$label_html = sprintf(
		'<span class="tt5dm-block-toggle__label">%s</span>',
		$labels[ $initial_label_key ]
	);
}

// ── Block wrapper attributes → applied directly to <button> ──
$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class' => 'tt5dm-block-toggle tt5dm-block-toggle--' . esc_attr( $variant ),
	)
);

// ── Build button inner HTML ──
if ( 'switch' === $variant ) {
	$button_inner = sprintf(
		'<span class="tt5dm-block-toggle__switch">'
		. '<span class="tt5dm-block-toggle__switch-track">'
		. '<span class="tt5dm-block-toggle__switch-thumb"></span>'
		. '</span>'
		. '%s'
		. '</span>',
		$label_html
	);
} else {
	$icon_data_attrs = sprintf(
		'data-icon-sun="%s" data-icon-moon="%s"',
		esc_attr( $icons['sun'] ),
		esc_attr( $icons['moon'] )
	);
	if ( $enable_auto ) {
		$icon_data_attrs .= sprintf( ' data-icon-auto="%s"', esc_attr( $icons['auto'] ) );
	}

	$button_inner = sprintf(
		'<span class="tt5dm-block-toggle__icon" aria-hidden="true" %s>%s</span>%s',
		$icon_data_attrs,
		$icons[ $initial_icon_key ],
		$label_html
	);
}

// ── Build label data attributes ──
$label_data = sprintf(
	'data-label-dark="%s" data-label-light="%s"',
	esc_attr( $labels['dark'] ),
	esc_attr( $labels['light'] )
);
if ( $enable_auto ) {
	$label_data .= sprintf( ' data-label-auto="%s"', esc_attr( $labels['auto'] ) );
}

// ── Output: <button> is the block root (no wrapper div) ──
printf(
	'<button %s type="button" aria-label="%s" data-tt5dm-toggle="inline" data-variant="%s" data-enable-auto="%s" %s>%s</button>',
	$wrapper_attributes,
	esc_attr__( 'Toggle dark/light mode', 'tt5-dark-mode' ),
	esc_attr( $variant ),
	$enable_auto ? 'true' : 'false',
	$label_data,
	$button_inner
);
