<?php
/**
 * TT5 Dark Mode — Gutenberg Blocks Registration & FSE Integration
 *
 * Handles:
 * 1. Custom block category registration
 * 2. Block type registration (toggle, mode-content)
 * 3. Shared core script registration (on-demand via viewScript deps)
 * 4. Block patterns for Full Site Editing
 * 5. Editor-side data injection (palette + enableAuto)
 *
 * @package TT5_Dark_Mode
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ─────────────────────────────────────────────────────────────────
// 1. Block Category
// ─────────────────────────────────────────────────────────────────

/**
 * Register a custom block category for TT5 Dark Mode blocks.
 *
 * @since 1.0.0
 * @param array[] $categories Existing block categories.
 * @return array[]
 */
function tt5dm_block_category( $categories ) {
	return array_merge(
		array(
			array(
				'slug'  => 'tt5-dark-mode',
				'title' => __( 'Dark Mode', 'tt5-dark-mode' ),
				'icon'  => 'visibility',
			),
		),
		$categories
	);
}
add_filter( 'block_categories_all', 'tt5dm_block_category' );

// ─────────────────────────────────────────────────────────────────
// 2. Block Registration
// ─────────────────────────────────────────────────────────────────

/**
 * Register all TT5 Dark Mode Gutenberg blocks and shared assets.
 *
 * core.js is registered but NOT enqueued globally.
 * WordPress viewScript mechanism loads it automatically when a toggle
 * block is present on the page (via view.asset.php dependency chain).
 *
 * @since 1.0.0
 */
function tt5dm_register_blocks() {
	if ( ! tt5dm_is_compatible() ) {
		return;
	}

	wp_register_script(
		'tt5dm-core',
		TT5DM_URL . 'assets/js/dark-mode-core.js',
		array(),
		TT5DM_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	$blocks = array( 'toggle', 'mode-content' );

	foreach ( $blocks as $block_name ) {
		$block_dir = TT5DM_DIR . 'blocks/' . $block_name;

		if ( file_exists( $block_dir . '/block.json' ) ) {
			register_block_type( $block_dir );
		}
	}
}
add_action( 'init', 'tt5dm_register_blocks' );

// ─────────────────────────────────────────────────────────────────
// 3. Block Patterns for Full Site Editing
// ─────────────────────────────────────────────────────────────────

/**
 * Register block patterns for TT5 Dark Mode blocks.
 *
 * @since 1.0.0
 */
function tt5dm_register_patterns() {
	if ( ! tt5dm_is_compatible() ) {
		return;
	}

	register_block_pattern_category(
		'tt5-dark-mode',
		array( 'label' => __( 'Dark Mode', 'tt5-dark-mode' ) )
	);

	register_block_pattern(
		'tt5-dark-mode/header-with-toggle',
		array(
			'title'       => __( 'Header with Dark Mode Toggle', 'tt5-dark-mode' ),
			'description' => __( 'A site header row with navigation and an inline dark mode toggle button.', 'tt5-dark-mode' ),
			'categories'  => array( 'tt5-dark-mode', 'header' ),
			'blockTypes'  => array( 'core/template-part/header' ),
			'content'     => '<!-- wp:group {"layout":{"type":"flex","justifyContent":"space-between","flexWrap":"nowrap"}} -->
<div class="wp-block-group">
<!-- wp:site-title {"level":0} /-->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"right"}} -->
<div class="wp-block-group">
<!-- wp:navigation {"layout":{"type":"flex","justifyContent":"right"}} /-->
<!-- wp:tt5-dark-mode/toggle {"variant":"icon-only","showLabel":false,"iconSize":20} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->',
		)
	);

	register_block_pattern(
		'tt5-dark-mode/mode-aware-hero',
		array(
			'title'       => __( 'Mode-Aware Hero Section', 'tt5-dark-mode' ),
			'description' => __( 'A hero section that adapts its content to the visitor\'s dark/light mode preference.', 'tt5-dark-mode' ),
			'categories'  => array( 'tt5-dark-mode', 'featured' ),
			'content'     => '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:tt5-dark-mode/mode-content {"visibleIn":"light"} -->
<!-- wp:heading {"textAlign":"center","level":2} -->
<h2 class="wp-block-heading has-text-align-center">Welcome to the light side</h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">This content is only visible when light mode is active.</p>
<!-- /wp:paragraph -->
<!-- /wp:tt5-dark-mode/mode-content -->
<!-- wp:tt5-dark-mode/mode-content {"visibleIn":"dark"} -->
<!-- wp:heading {"textAlign":"center","level":2} -->
<h2 class="wp-block-heading has-text-align-center">Welcome to the dark side</h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">This content is only visible when dark mode is active.</p>
<!-- /wp:paragraph -->
<!-- /wp:tt5-dark-mode/mode-content -->
<!-- wp:tt5-dark-mode/toggle {"variant":"pill","showLabel":true,"align":"center"} /-->
</div>
<!-- /wp:group -->',
		)
	);

	register_block_pattern(
		'tt5-dark-mode/mode-aware-logo',
		array(
			'title'       => __( 'Mode-Aware Logo', 'tt5-dark-mode' ),
			'description' => __( 'Display a different logo or image depending on the active color mode.', 'tt5-dark-mode' ),
			'categories'  => array( 'tt5-dark-mode' ),
			'content'     => '<!-- wp:group {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-group">
<!-- wp:tt5-dark-mode/mode-content {"visibleIn":"light"} -->
<!-- wp:paragraph -->
<p><strong>[Light mode logo here]</strong></p>
<!-- /wp:paragraph -->
<!-- /wp:tt5-dark-mode/mode-content -->
<!-- wp:tt5-dark-mode/mode-content {"visibleIn":"dark"} -->
<!-- wp:paragraph -->
<p><strong>[Dark mode logo here]</strong></p>
<!-- /wp:paragraph -->
<!-- /wp:tt5-dark-mode/mode-content -->
</div>
<!-- /wp:group -->',
		)
	);
}
add_action( 'init', 'tt5dm_register_patterns' );

// ─────────────────────────────────────────────────────────────────
// 4. Editor Assets
// ─────────────────────────────────────────────────────────────────

/**
 * Inject TT5 Dark Mode configuration data into the block editor.
 *
 * @since 1.0.0 Added enableAuto flag.
 */
function tt5dm_block_editor_assets() {
	if ( ! tt5dm_is_compatible() ) {
		return;
	}

	wp_add_inline_script(
		'wp-blocks',
		sprintf(
			'window.__tt5dmEditor = %s;',
			wp_json_encode(
				array(
					'isBaseDark'    => tt5dm_is_base_dark(),
					'enableAuto'    => tt5dm_is_auto_enabled(),
					'palettes'      => tt5dm_get_palettes(),
					'activePalette' => tt5dm_get_active_dark_palette(),
				)
			)
		),
		'before'
	);
}
add_action( 'enqueue_block_editor_assets', 'tt5dm_block_editor_assets' );
