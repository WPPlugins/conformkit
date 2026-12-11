/* ACSD - Campul de URL apare doar la "pagina proprie". */
( function () {
	'use strict';

	var radios = document.querySelectorAll( '[data-conformkit-target]' );
	var field  = document.getElementById( 'conformkit-custom-url' );
	if ( ! field || ! radios.length ) {
		return;
	}

	function sync() {
		var custom   = document.querySelector( '[data-conformkit-target][value="custom"]' );
		field.hidden = ! ( custom && custom.checked );
	}

	for ( var i = 0, n = radios.length; i < n; i++ ) {
		radios[ i ].addEventListener( 'change', sync );
	}

	sync();
} )();

/* ACSD - Comutatoarele: pornit = se văd opțiunile; oprit = selectul de mod se dezactivează (se trimite "off"). */
( function () {
	'use strict';

	var switches = document.querySelectorAll( '[data-conformkit-switch]' );

	function sync( sw ) {
		var box = document.getElementById( sw.getAttribute( 'aria-controls' ) );
		if ( ! box ) {
			return;
		}
		box.hidden = ! sw.checked;
		var off = box.querySelectorAll( '[data-conformkit-off-disable]' );
		for ( var j = 0, m = off.length; j < m; j++ ) {
			off[ j ].disabled = ! sw.checked;
		}
	}

	// ACSD - Rows shown while at least one of their switches is on.
	function rows() {
		var deps = document.querySelectorAll( '[data-conformkit-any]' );
		for ( var k = 0, p = deps.length; k < p; k++ ) {
			var ids = deps[ k ].getAttribute( 'data-conformkit-any' ).split( ' ' );
			var on  = false;
			for ( var q = 0; q < ids.length; q++ ) {
				var el = document.getElementById( ids[ q ] );
				on     = on || ( el && el.checked );
			}
			deps[ k ].hidden = ! on;
		}
	}

	for ( var i = 0, n = switches.length; i < n; i++ ) {
		switches[ i ].addEventListener( 'change', function () {
			sync( this );
			rows();
		} );
	}
} )();
