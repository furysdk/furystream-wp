( function () {
	var btn = document.getElementById( 'furystream-test' );
	var out = document.getElementById( 'furystream-test-result' );
	if ( ! btn || ! out || ! window.furystreamAdmin ) {
		return;
	}
	btn.addEventListener( 'click', function () {
		var body = new URLSearchParams();
		body.append( 'action', 'furystream_test' );
		body.append( '_wpnonce', window.furystreamAdmin.nonce );
		btn.disabled = true;
		out.textContent = window.furystreamAdmin.testing;
		fetch( window.furystreamAdmin.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( r ) {
				out.textContent = ( r && r.data && r.data.message ) || '';
				out.style.color = r && r.success ? '#1a7f37' : '#b32d2e';
			} )
			.catch( function () {
				out.textContent = window.furystreamAdmin.failed;
				out.style.color = '#b32d2e';
			} )
			.then( function () { btn.disabled = false; } );
	} );
} )();
