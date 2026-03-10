/**
 * TT5 Dark Mode — Toggle Block (Frontend View Script)
 *
 * Initializes all inline toggle block instances on the frontend.
 * Depends on dark-mode-core.js for shared state management.
 *
 * v3.1: Supports two-state (dark/light) and three-state (auto/dark/light).
 *       Labels read from DOM data attributes (render.php = single source of truth).
 *
 * @package TT5_Dark_Mode
 * @since   2.0.0
 */
( function () {
	'use strict';

	var core = window.__tt5dm;

	// Defensive: abort if core.js failed to load or is still the FOUC stub.
	if ( ! core || typeof core.cycle !== 'function' ) {
		return;
	}

	/**
	 * Read localized labels from button data attributes.
	 */
	function readLabels( button ) {
		return {
			dark:  button.getAttribute( 'data-label-dark' )  || 'Dark mode',
			light: button.getAttribute( 'data-label-light' ) || 'Light mode',
			auto:  button.getAttribute( 'data-label-auto' )  || 'Auto',
		};
	}

	/**
	 * Determine icon key and label text for a given state.
	 */
	function getIconAndLabel( pref, isDark, labels, enableAuto ) {
		if ( enableAuto && pref === 'auto' ) {
			return { iconKey: 'auto', label: labels.auto };
		}
		return isDark
			? { iconKey: 'moon', label: labels.dark }
			: { iconKey: 'sun',  label: labels.light };
	}

	/**
	 * Initialize a single inline toggle button.
	 * Returns a destroy function for cleanup (SPA-safe).
	 */
	function initToggle( button ) {
		var variant        = button.getAttribute( 'data-variant' ) || 'pill';
		var enableAuto     = button.getAttribute( 'data-enable-auto' ) === 'true';
		var iconContainer  = button.querySelector( '.tt5dm-block-toggle__icon' );
		var labelContainer = button.querySelector( '.tt5dm-block-toggle__label' );
		var labels         = readLabels( button );

		function updateUI() {
			var pref = core.getPref();
			var dark = core.isDark();
			var info = getIconAndLabel( pref, dark, labels, enableAuto );

			// Update SVG icon.
			if ( iconContainer ) {
				var svgHtml = iconContainer.getAttribute( 'data-icon-' + info.iconKey );
				if ( svgHtml ) {
					iconContainer.innerHTML = svgHtml;
				}
			}

			// Update text label.
			if ( labelContainer ) {
				labelContainer.textContent = info.label;
			}

			// ARIA.
			button.setAttribute( 'aria-label', info.label );

			// Switch variant: toggle thumb position.
			if ( variant === 'switch' ) {
				button.classList.toggle(
					'tt5dm-block-toggle--active',
					dark
				);
			}
		}

		function onClick() {
			core.cycle();
		}

		button.addEventListener( 'click', onClick );
		document.addEventListener( 'tt5dm:change', updateUI );
		updateUI();

		// Return cleanup function for SPA-like navigation scenarios.
		return function destroy() {
			button.removeEventListener( 'click', onClick );
			document.removeEventListener( 'tt5dm:change', updateUI );
		};
	}

	// Track destroy functions for all initialized toggles.
	var destroyFns = [];

	function init() {
		// Clean up any previously initialized toggles (SPA re-navigation).
		for ( var d = 0; d < destroyFns.length; d++ ) {
			destroyFns[ d ]();
		}
		destroyFns = [];

		var buttons = document.querySelectorAll(
			'[data-tt5dm-toggle="inline"]'
		);
		for ( var i = 0; i < buttons.length; i++ ) {
			destroyFns.push( initToggle( buttons[ i ] ) );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
