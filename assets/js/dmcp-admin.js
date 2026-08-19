/* Digitalindo MCP for Claude AI — Admin JS */
( function () {
	'use strict';

	// Copy-to-clipboard buttons.
	document.querySelectorAll( '.wcc-copy-btn' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var target = document.getElementById( btn.dataset.target );
			if ( ! target ) {
				return;
			}
			navigator.clipboard.writeText( target.textContent.trim() ).then( function () {
				var original = btn.textContent;
				btn.textContent = dmcpAdmin.copied;
				setTimeout( function () {
					btn.textContent = original;
				}, 2000 );
			} );
		} );
	} );

	// Tab switching.
	document.querySelectorAll( '.wcc-tab' ).forEach( function ( tab ) {
		tab.addEventListener( 'click', function () {
			document.querySelectorAll( '.wcc-tab' ).forEach( function ( t ) {
				t.classList.remove( 'active' );
			} );
			document.querySelectorAll( '.wcc-tab-content' ).forEach( function ( c ) {
				c.classList.remove( 'active' );
			} );
			tab.classList.add( 'active' );
			var panel = document.getElementById( 'wcc-tab-' + tab.dataset.tab );
			if ( panel ) {
				panel.classList.add( 'active' );
			}
		} );
	} );
}() );
