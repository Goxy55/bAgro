/* Prilagođava visinu iframe-a portala sadržaju. Poruke se prihvataju samo od
   iframe-a čiji je izvor naveden u data-agro-origin. */
( function () {
	'use strict';
	function frames() {
		return Array.prototype.slice.call( document.querySelectorAll( '.agro-portal-embed' ) );
	}
	window.addEventListener( 'message', function ( event ) {
		var data = event.data;
		if ( ! data || data.type !== 'agro-portal:height' || typeof data.height !== 'number' ) {
			return;
		}
		frames().forEach( function ( box ) {
			var iframe = box.querySelector( 'iframe' );
			if ( ! iframe || event.source !== iframe.contentWindow ) {
				return;
			}
			if ( event.origin !== box.getAttribute( 'data-agro-origin' ) ) {
				return;
			}
			var height = Math.max( 400, Math.min( 20000, Math.ceil( data.height ) ) );
			iframe.style.height = height + 'px';
		} );
	} );
} )();
