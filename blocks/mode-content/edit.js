/**
 * TT5 Dark Mode — Mode-Aware Content Block (Editor Component)
 *
 * A container block that shows its inner blocks only in a specific mode
 * (dark or light). In the editor, both are always visible with a badge
 * indicating the target mode.
 *
 * No build step required — uses wp.element.createElement directly.
 *
 * @package TT5_Dark_Mode
 * @since   2.0.0
 */
( function ( wp ) {
	'use strict';

	var el                = wp.element.createElement;
	var Fragment          = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps     = wp.blockEditor.useBlockProps;
	var InnerBlocks       = wp.blockEditor.InnerBlocks;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody         = wp.components.PanelBody;
	var SelectControl     = wp.components.SelectControl;
	var __                = wp.i18n.__;

	// ── Block icon: half-filled circle ──
	var blockIcon = el(
		'svg',
		{
			viewBox: '0 0 24 24',
			xmlns: 'http://www.w3.org/2000/svg',
			width: 24,
			height: 24,
		},
		el( 'path', {
			fill: 'currentColor',
			fillRule: 'evenodd',
			d: 'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zM4 12c0-4.42 3.58-8 8-8v16c-4.42 0-8-3.58-8-8z',
		} )
	);

	// ── Mode labels and icons ──
	var modeConfig = {
		dark: {
			label: '\uD83C\uDF19 ' + __( 'Dark Mode Only', 'tt5-dark-mode' ),
			borderColor: '#7c6dea',
			badgeBg: '#2d2255',
			badgeColor: '#d1d0ea',
		},
		light: {
			label: '\u2600\uFE0F ' + __( 'Light Mode Only', 'tt5-dark-mode' ),
			borderColor: '#e6a817',
			badgeBg: '#fef9e7',
			badgeColor: '#5a4e0a',
		},
	};

	// ── Edit component ──
	function EditModeContent( props ) {
		var attributes    = props.attributes;
		var setAttributes = props.setAttributes;
		var visibleIn     = attributes.visibleIn;
		var config        = modeConfig[ visibleIn ] || modeConfig.dark;

		var blockProps = useBlockProps( {
			className:
				'tt5dm-mode-content-editor tt5dm-mode-content--' + visibleIn,
			style: {
				borderLeft: '3px solid ' + config.borderColor,
				borderRadius: '2px',
				padding: '0',
				position: 'relative',
			},
		} );

		return el(
			Fragment,
			null,

			// Inspector controls
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{
						title: __( 'Visibility', 'tt5-dark-mode' ),
						initialOpen: true,
					},
					el( SelectControl, {
						label: __( 'Show Content In', 'tt5-dark-mode' ),
						value: visibleIn,
						options: [
							{
								label: __( 'Dark Mode', 'tt5-dark-mode' ),
								value: 'dark',
							},
							{
								label: __( 'Light Mode', 'tt5-dark-mode' ),
								value: 'light',
							},
						],
						onChange: function ( val ) {
							setAttributes( { visibleIn: val } );
						},
						help: __(
							'Content inside this block will only be visible when the specified mode is active.',
							'tt5-dark-mode'
						),
					} )
				)
			),

			// Block content
			el(
				'div',
				blockProps,

				// Mode badge
				el(
					'div',
					{
						className: 'tt5dm-mode-content-editor__badge',
						style: {
							padding: '4px 10px',
							fontSize: '11px',
							fontWeight: '600',
							letterSpacing: '0.03em',
							background: config.badgeBg,
							color: config.badgeColor,
							borderBottom:
								'1px solid ' + config.borderColor + '33',
						},
					},
					config.label
				),

				// Inner blocks
				el(
					'div',
					{
						className: 'tt5dm-mode-content-editor__content',
						style: { padding: '16px' },
					},
					el( InnerBlocks, {
						renderAppender: InnerBlocks.ButtonBlockAppender,
					} )
				)
			)
		);
	}

	// ── Register ──
	registerBlockType( 'tt5-dark-mode/mode-content', {
		icon: blockIcon,
		edit: EditModeContent,
		save: function () {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp );
