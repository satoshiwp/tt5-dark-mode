/**
 * TT5 Dark Mode — Core State Manager (Singleton)
 *
 * Provides a shared, reactive state management layer for dark mode.
 * All Gutenberg toggle block instances depend on this module.
 *
 * Architecture:
 * 1. The inline <head> script sets initial class + window.__tt5dm
 * 2. This module enhances __tt5dm with methods: apply(), cycle(), isDark(), getPref()
 * 3. UI components subscribe to state changes via 'tt5dm:change' CustomEvent
 *
 * v3.1: Supports two-state (dark/light) and three-state (auto/dark/light) cycling.
 *
 * @package TT5_Dark_Mode
 * @since   2.0.0
 */
( function () {
	'use strict';

	var VALID_PREFS = { auto: 1, dark: 1, light: 1 };
	var initial     = window.__tt5dm || {};
	var currentPref = VALID_PREFS[ initial.pref ] ? initial.pref : 'auto';
	var isBaseDark  = Boolean( initial.isBaseDark );
	var enableAuto  = Boolean( initial.enableAuto );

	function setCookie( name, value, days ) {
		var d = new Date();
		d.setTime( d.getTime() + days * 86400000 );
		var parts = name + '=' + value +
			';expires=' + d.toUTCString() +
			';path=/;SameSite=Lax';
		if ( location.protocol === 'https:' ) {
			parts += ';Secure';
		}
		document.cookie = parts;
	}

	function systemPrefersDark() {
		return (
			window.matchMedia &&
			window.matchMedia( '(prefers-color-scheme: dark)' ).matches
		);
	}

	/**
	 * Compute whether dark mode should be active for a given preference.
	 * Inverts logic when the theme base is already dark.
	 */
	function computeIsDark( pref ) {
		var dark;
		if ( pref === 'auto' ) {
			dark = systemPrefersDark();
		} else {
			dark = pref === 'dark';
		}
		return isBaseDark ? ! dark : dark;
	}

	/**
	 * Apply a preference: update DOM classes, persist cookie, notify listeners.
	 */
	function applyMode( pref ) {
		var html = document.documentElement;
		var dark = computeIsDark( pref );

		html.classList.toggle( 'tt5-dark-mode', dark );
		html.classList.toggle( 'tt5-light-mode', ! dark );

		currentPref = pref;
		setCookie( 'tt5dm_pref', pref, 365 );

		document.dispatchEvent(
			new CustomEvent( 'tt5dm:change', {
				detail: { pref: pref, isDark: dark },
			} )
		);
	}

	/**
	 * Cycle to the next preference.
	 *
	 * Two-state (default): dark ↔ light.
	 * Three-state (enableAuto): auto → opposite → … → auto.
	 */
	function cyclePref() {
		var next;

		if ( enableAuto ) {
			if ( currentPref === 'auto' ) {
				next = computeIsDark( 'auto' ) ? 'light' : 'dark';
			} else if ( currentPref === 'dark' ) {
				next = 'light';
			} else {
				next = 'auto';
			}
		} else {
			next = computeIsDark( currentPref ) ? 'light' : 'dark';
		}

		applyMode( next );
		return next;
	}

	// System preference change listener.
	if ( window.matchMedia ) {
		try {
			window
				.matchMedia( '(prefers-color-scheme: dark)' )
				.addEventListener( 'change', function () {
					if ( currentPref === 'auto' ) {
						applyMode( 'auto' );
					}
				} );
		} catch ( e ) {
			try {
				window
					.matchMedia( '(prefers-color-scheme: dark)' )
					.addListener( function () {
						if ( currentPref === 'auto' ) {
							applyMode( 'auto' );
						}
					} );
			} catch ( ignore ) {}
		}
	}

	// Public API — use getter functions for live values.
	window.__tt5dm = {
		isBaseDark:    isBaseDark,
		enableAuto:    enableAuto,
		getPref:       function () { return currentPref; },
		isDark:        function () { return computeIsDark( currentPref ); },
		apply:         applyMode,
		cycle:         cyclePref,
		computeIsDark: computeIsDark,
	};
} )();
