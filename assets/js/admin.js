/**
 * TT5 Dark Mode & Customizer — Admin Settings Page Script
 *
 * Handles:
 * 1. Tab switching (vanilla JS, no jQuery)
 * 2. Color swatch → input population
 * 3. Shadow preview live update
 * 4. Inherit checkbox toggle (show/hide element fields)
 *
 * @package TT5_Dark_Mode
 * @since   1.0.0
 */
( function () {
	'use strict';

	// ── Tab switching ──
	var tabs   = document.querySelectorAll( '.tt5c-tabs .nav-tab' );
	var panels = document.querySelectorAll( '.tt5c-tab-panel' );

	function switchTab( tabEl ) {
		var target = tabEl.getAttribute( 'data-tab' );

		tabs.forEach( function ( t ) {
			t.classList.remove( 'nav-tab-active' );
			t.setAttribute( 'aria-selected', 'false' );
		} );
		tabEl.classList.add( 'nav-tab-active' );
		tabEl.setAttribute( 'aria-selected', 'true' );

		panels.forEach( function ( p ) {
			p.classList.remove( 'tt5c-tab-panel--active' );
		} );

		var panel = document.getElementById( 'tab-' + target );
		if ( panel ) {
			panel.classList.add( 'tt5c-tab-panel--active' );
		}

		// Persist tab in URL hash (non-navigating).
		if ( history.replaceState ) {
			history.replaceState( null, '', '#' + target );
		}
	}

	tabs.forEach( function ( tab ) {
		tab.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			switchTab( this );
		} );
	} );

	// Restore tab from URL hash on page load.
	var hash = window.location.hash.replace( '#', '' );
	if ( hash ) {
		var matchTab = document.querySelector( '.tt5c-tabs .nav-tab[data-tab="' + hash + '"]' );
		if ( matchTab ) {
			switchTab( matchTab );
		}
	}

	// ── Color swatch clicking ──
	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.classList.contains( 'tt5c-swatch' ) ) {
			return;
		}

		var color = e.target.getAttribute( 'data-color' );
		if ( ! color ) {
			return;
		}

		// Find the closest color field wrapper.
		var wrap  = e.target.closest( '.tt5c-color-field-wrap' );
		if ( ! wrap ) {
			return;
		}

		var input   = wrap.querySelector( '[data-tt5c-color]' );
		var preview = wrap.querySelector( '.tt5c-color-preview' );

		if ( input ) {
			input.value = color;
			input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		}
		if ( preview ) {
			preview.style.background = color;
		}
	} );

	// Live preview update for color inputs.
	document.addEventListener( 'input', function ( e ) {
		if ( ! e.target.hasAttribute( 'data-tt5c-color' ) ) {
			return;
		}

		var wrap    = e.target.closest( '.tt5c-color-field-wrap' );
		var preview = wrap ? wrap.querySelector( '.tt5c-color-preview' ) : null;

		if ( preview ) {
			preview.style.background = e.target.value || 'transparent';
		}
	} );

	// ── Shadow preview live update ──
	document.addEventListener( 'input', function ( e ) {
		if ( ! e.target.hasAttribute( 'data-tt5c-shadow' ) ) {
			return;
		}

		var field   = e.target.closest( '.tt5c-shadow-field' );
		var preview = field ? field.querySelector( '.tt5c-shadow-preview' ) : null;

		if ( preview ) {
			preview.style.boxShadow = e.target.value || 'none';
		}
	} );

	// ── Inherit checkbox toggle ──
	var inheritToggles = document.querySelectorAll( '.tt5c-inherit-toggle' );

	inheritToggles.forEach( function ( checkbox ) {
		var fields = checkbox.closest( 'td' ).querySelector( '.tt5c-element-fields' );
		if ( ! fields ) {
			return;
		}

		checkbox.addEventListener( 'change', function () {
			fields.style.display = this.checked ? 'none' : 'block';
		} );
	} );

} )();
