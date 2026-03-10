<?php
/**
 * Mode-Content block — Server-side render template.
 *
 * Wraps the inner blocks HTML with a mode-visibility container.
 * Visibility is controlled purely via CSS — no JavaScript required.
 *
 * Available variables:
 * @var array    $attributes Block attributes.
 * @var string   $content    Rendered inner blocks HTML.
 * @var WP_Block $block      Block instance.
 *
 * @package TT5_Dark_Mode
 * @since   2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Don't output anything if there's no inner content.
if ( empty( $content ) ) {
	return;
}

$visible_in = isset( $attributes['visibleIn'] ) ? $attributes['visibleIn'] : 'dark';

// Validate.
if ( ! in_array( $visible_in, array( 'dark', 'light' ), true ) ) {
	$visible_in = 'dark';
}

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class'           => 'tt5dm-mode-content tt5dm-mode-content--' . esc_attr( $visible_in ),
		'data-visible-in' => esc_attr( $visible_in ),
		'aria-hidden'     => 'false',
	)
);

printf(
	'<div %s>%s</div>',
	$wrapper_attributes,
	$content
);
