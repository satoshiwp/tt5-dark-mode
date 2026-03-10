/**
 * TT5 Dark Mode — Toggle Block (Editor Component)
 *
 * v3.2: <button> is the block root — useBlockProps applied directly to it.
 *       Gutenberg's border / color / spacing / typography controls now
 *       target the button element itself, giving users full visual control.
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
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody         = wp.components.PanelBody;
	var SelectControl     = wp.components.SelectControl;
	var ToggleControl     = wp.components.ToggleControl;
	var RangeControl      = wp.components.RangeControl;
	var __                = wp.i18n.__;

	// ── Editor config injected by blocks.php ──
	var editorConfig = window.__tt5dmEditor || {};
	var enableAuto   = Boolean( editorConfig.enableAuto );

	// ── SVG icon factories ──

	function iconSun( size ) {
		return el(
			'svg',
			{
				viewBox: '0 0 24 24',
				xmlns: 'http://www.w3.org/2000/svg',
				width: size,
				height: size,
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: 2,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
			},
			el( 'circle', { cx: 12, cy: 12, r: 5 } ),
			el( 'line', { x1: 12, y1: 1, x2: 12, y2: 3 } ),
			el( 'line', { x1: 12, y1: 21, x2: 12, y2: 23 } ),
			el( 'line', { x1: 4.22, y1: 4.22, x2: 5.64, y2: 5.64 } ),
			el( 'line', { x1: 18.36, y1: 18.36, x2: 19.78, y2: 19.78 } ),
			el( 'line', { x1: 1, y1: 12, x2: 3, y2: 12 } ),
			el( 'line', { x1: 21, y1: 12, x2: 23, y2: 12 } ),
			el( 'line', { x1: 4.22, y1: 19.78, x2: 5.64, y2: 18.36 } ),
			el( 'line', { x1: 18.36, y1: 5.64, x2: 19.78, y2: 4.22 } )
		);
	}

	function iconAuto( size ) {
		return el(
			'svg',
			{
				viewBox: '0 0 24 24',
				xmlns: 'http://www.w3.org/2000/svg',
				width: size,
				height: size,
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: 2,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
			},
			el( 'circle', { cx: 12, cy: 12, r: 10 } ),
			el( 'path', {
				d: 'M12 2a10 10 0 0 1 0 20V2z',
				fill: 'currentColor',
				opacity: 0.5,
			} )
		);
	}

	/**
	 * Choose the appropriate icon and label for the editor preview.
	 *
	 * Two-state mode (enableAuto = false):  sun icon + "Light mode"
	 * Three-state mode (enableAuto = true): auto icon + "Auto"
	 */
	function previewIcon( size ) {
		return enableAuto ? iconAuto( size ) : iconSun( size );
	}

	function previewLabel() {
		return enableAuto
			? __( 'Auto', 'tt5-dark-mode' )
			: __( 'Light mode', 'tt5-dark-mode' );
	}

	// ── Block icon for the inserter ──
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
			d: 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 18V4a8 8 0 0 1 0 16z',
		} )
	);

	// ── Edit component ──

	function EditToggle( props ) {
		var attributes    = props.attributes;
		var setAttributes = props.setAttributes;

		var variant   = attributes.variant;
		var showLabel = attributes.showLabel;
		var iconSize  = attributes.iconSize;

		// useBlockProps applied directly to the <button> — the block root.
		var blockProps = useBlockProps( {
			className: 'tt5dm-block-toggle tt5dm-block-toggle--' + variant,
			type: 'button',
			'aria-label': __( 'Dark mode toggle (preview)', 'tt5-dark-mode' ),
			onClick: function ( e ) {
				e.preventDefault();
			},
		} );

		// ── Build preview content based on variant ──
		var previewContent;

		if ( variant === 'switch' ) {
			previewContent = el(
				'span',
				{ className: 'tt5dm-block-toggle__switch' },
				el(
					'span',
					{ className: 'tt5dm-block-toggle__switch-track' },
					el( 'span', {
						className: 'tt5dm-block-toggle__switch-thumb',
					} )
				),
				showLabel
					? el(
							'span',
							{ className: 'tt5dm-block-toggle__label' },
							previewLabel()
					  )
					: null
			);
		} else {
			var iconElement = el(
				'span',
				{
					className: 'tt5dm-block-toggle__icon',
					'aria-hidden': 'true',
					style: {
						width: iconSize + 'px',
						height: iconSize + 'px',
						display: 'flex',
						alignItems: 'center',
						justifyContent: 'center',
					},
				},
				previewIcon( iconSize )
			);

			var labelElement =
				showLabel && variant !== 'icon-only'
					? el(
							'span',
							{ className: 'tt5dm-block-toggle__label' },
							previewLabel()
					  )
					: null;

			previewContent = el( Fragment, null, iconElement, labelElement );
		}

		// ── Inspector controls ──
		var inspectorPanel = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{
					title: __( 'Toggle Settings', 'tt5-dark-mode' ),
					initialOpen: true,
				},
				el( SelectControl, {
					label: __( 'Style Variant', 'tt5-dark-mode' ),
					value: variant,
					options: [
						{
							label: __( 'Pill (Icon + Label)', 'tt5-dark-mode' ),
							value: 'pill',
						},
						{
							label: __( 'Icon Only', 'tt5-dark-mode' ),
							value: 'icon-only',
						},
						{
							label: __( 'Switch', 'tt5-dark-mode' ),
							value: 'switch',
						},
					],
					onChange: function ( val ) {
						setAttributes( { variant: val } );
					},
				} ),
				variant !== 'switch'
					? el( ToggleControl, {
							label: __( 'Show Label', 'tt5-dark-mode' ),
							checked: showLabel,
							onChange: function ( val ) {
								setAttributes( { showLabel: val } );
							},
					  } )
					: null,
				variant !== 'switch'
					? el( RangeControl, {
							label: __( 'Icon Size (px)', 'tt5-dark-mode' ),
							value: iconSize,
							onChange: function ( val ) {
								setAttributes( { iconSize: val } );
							},
							min: 12,
							max: 36,
							step: 2,
					  } )
					: null
			)
		);

		// <button> is the block root — receives useBlockProps directly.
		return el(
			Fragment,
			null,
			inspectorPanel,
			el( 'button', blockProps, previewContent )
		);
	}

	// ── Register ──
	registerBlockType( 'tt5-dark-mode/toggle', {
		icon: blockIcon,
		edit: EditToggle,
	} );
} )( window.wp );
