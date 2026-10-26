/* Laghavi Performance Insight for WooCommerce — counts one page view on this site (no cookies, nothing sent elsewhere). */
( function () {
	var c = window.lgpiTrack;
	if ( ! c || ! c.url ) { return; }
	if ( c.dnt && ( navigator.doNotTrack === '1' || window.doNotTrack === '1' ) ) { return; }
	if ( navigator.webdriver ) { return; }
	var tz = '';
	try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch ( e ) {}
	var data = JSON.stringify( { t: c.t, i: c.i, r: document.referrer || '', u: location.search || '', w: window.screen ? screen.width : 0, z: tz, co: c.co ? 1 : 0 } );
	try {
		if ( navigator.sendBeacon && navigator.sendBeacon( c.url, new Blob( [ data ], { type: 'application/json' } ) ) ) { return; }
	} catch ( e ) {}
	try {
		fetch( c.url, { method: 'POST', body: data, headers: { 'Content-Type': 'application/json' }, keepalive: true, credentials: 'omit' } );
	} catch ( e ) {}
}() );
