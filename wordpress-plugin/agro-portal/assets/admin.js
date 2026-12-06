( function () {
	'use strict';
	var button = document.getElementById( 'agro-portal-check' );
	var result = document.getElementById( 'agro-portal-check-result' );
	if ( ! button || ! result ) {
		return;
	}
	button.addEventListener( 'click', function () {
		button.disabled = true;
		result.textContent = '…';
		var body = new URLSearchParams( { action: 'agro_portal_check', nonce: button.getAttribute( 'data-nonce' ) } );
		fetch( window.agroPortalAdmin.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( r ) {
				result.textContent = ( r.success ? '✔ ' : '✖ ' ) + ( r.data && r.data.message ? r.data.message : '' );
			} )
			.catch( function () { result.textContent = '✖ Provera nije uspela.'; } )
			.then( function () { button.disabled = false; } );
	} );
} )();
