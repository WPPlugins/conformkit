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

		// ACSD - Not disabled: WordPress would save it as empty. A bad address left behind goes back to the saved one.
		var input = field.querySelector( 'input' );
		if ( field.hidden && input && ! input.validity.valid ) {
			input.value = input.defaultValue;
		}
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

/* ACSD - Tabs of the main page: one form, panels switched here; the referer keeps the tab after saving. */
( function () {
	'use strict';

	var nav = document.querySelector( '[data-ck-tabs]' );
	if ( ! nav ) {
		return;
	}
	var tabs    = nav.querySelectorAll( '[data-ck-tab]' );
	var panels  = document.querySelectorAll( '[data-ck-panel]' );
	var referer = document.querySelector( '#conformkit-settings-form input[name="_wp_http_referer"]' );
	var save    = document.querySelector( '.ck-save' );

	function show( name, push ) {
		for ( var i = 0; i < panels.length; i++ ) {
			panels[ i ].hidden = panels[ i ].getAttribute( 'data-ck-panel' ) !== name;
		}
		for ( var j = 0; j < tabs.length; j++ ) {
			if ( tabs[ j ].getAttribute( 'data-ck-tab' ) === name ) {
				tabs[ j ].setAttribute( 'aria-current', 'page' );
			} else {
				tabs[ j ].removeAttribute( 'aria-current' );
			}
		}
		if ( save ) {
			save.hidden = 'advanced' === name;
		}
		var url = new URL( window.location.href );
		url.searchParams.set( 'tab', name );
		url.searchParams.delete( 'settings-updated' );
		if ( push && window.history.replaceState ) {
			window.history.replaceState( null, '', url );
		}
		if ( referer ) {
			referer.value = url.pathname + url.search;
		}
	}

	for ( var k = 0; k < tabs.length; k++ ) {
		tabs[ k ].addEventListener( 'click', function ( e ) {
			e.preventDefault();
			show( this.getAttribute( 'data-ck-tab' ), true );
		} );
	}

	// ACSD - Dot on a tab with unsaved changes (+ text for screen readers).
	var l10n = window.conformkitAdmin || {};
	for ( var p = 0; p < panels.length; p++ ) {
		panels[ p ].addEventListener( 'change', function () {
			var tab = nav.querySelector( '[data-ck-tab="' + this.getAttribute( 'data-ck-panel' ) + '"]' );
			if ( tab && ! tab.classList.contains( 'is-dirty' ) ) {
				tab.classList.add( 'is-dirty' );
				var sr = document.createElement( 'span' );
				sr.className   = 'screen-reader-text';
				sr.textContent = ' ' + ( l10n.unsaved || 'unsaved changes' );
				tab.appendChild( sr );
			}
		} );
	}

	// ACSD - An invalid field in a hidden panel: show the panel.
	var form = document.getElementById( 'conformkit-settings-form' );
	if ( form ) {
		form.addEventListener( 'invalid', function ( e ) {
			var el    = e.target;
			var panel = el.closest ? el.closest( '[data-ck-panel]' ) : null;
			if ( panel && panel.hidden ) {
				show( panel.getAttribute( 'data-ck-panel' ), true );
			}
		}, true );
	}

	var current = nav.querySelector( '[data-ck-tab][aria-current]' );
	show( current ? current.getAttribute( 'data-ck-tab' ) : 'display', false );
} )();

/* ACSD - Live preview of a placement: follows the "How it looks" select. */
( function () {
	'use strict';

	var selects = document.querySelectorAll( '[data-ck-mode]' );
	for ( var i = 0; i < selects.length; i++ ) {
		selects[ i ].addEventListener( 'change', function () {
			var box = document.querySelector( '[data-ck-preview="' + this.getAttribute( 'data-ck-mode' ) + '"]' );
			if ( box ) {
				box.setAttribute( 'data-mode', this.value );
			}
		} );
	}
} )();

/* ACSD - Copy buttons for shortcodes. */
( function () {
	'use strict';

	var l10n = window.conformkitAdmin || { copied: 'Copied', copy: 'Copy' };

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '[data-ck-copy]' ) : null;
		if ( ! btn ) {
			return;
		}
		var text  = btn.getAttribute( 'data-ck-copy' );
		var label = btn.querySelector( '[data-ck-copy-label]' );
		function done() {
			btn.classList.add( 'is-copied' );
			if ( label ) {
				label.textContent = l10n.copied;
			}
			btn.setAttribute( 'title', l10n.copied );
			window.setTimeout( function () {
				btn.classList.remove( 'is-copied' );
				if ( label ) {
					label.textContent = l10n.copy;
				}
			}, 1600 );
		}
		function fallback() {
			var area   = document.createElement( 'textarea' );
			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.opacity  = '0';
			document.body.appendChild( area );
			area.select();
			try {
				document.execCommand( 'copy' );
				done();
			} catch ( err ) {}
			document.body.removeChild( area );
		}
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done, fallback );
			return;
		}
		fallback();
	} );
} )();

/* ACSD - "Add page" adds one more address field (up to data-max); "Preview" opens its details. */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( e ) {
		var add = e.target.closest ? e.target.closest( '[data-ck-add-url]' ) : null;
		if ( add ) {
			var box = add.form ? add.form.querySelector( '[data-ck-urls]' ) : null;
			if ( ! box ) {
				return;
			}
			var max    = parseInt( box.getAttribute( 'data-max' ) || '10', 10 );
			var fields = box.querySelectorAll( 'input' );
			if ( fields.length >= max ) {
				return;
			}
			var field   = fields[ fields.length - 1 ].cloneNode( false );
			field.value = '';
			box.appendChild( field );
			field.focus();
			return;
		}
		var open = e.target.closest ? e.target.closest( '[data-ck-open]' ) : null;
		if ( open ) {
			var target = document.getElementById( open.getAttribute( 'data-ck-open' ) );
			if ( target && 'DETAILS' === target.tagName ) {
				target.open = true;
			}
		}
	} );
} )();

/* ACSD - Country rules: show only what the chosen country asks for; a part whose switch is on stays visible. */
( function () {
	'use strict';

	var select = document.querySelector( '[data-ck-country-select]' );
	if ( ! select ) {
		return;
	}
	var parts = document.querySelectorAll( '[data-ck-country]' );
	var label = document.querySelector( '[data-ck-label]' );

	function sync() {
		for ( var i = 0; i < parts.length; i++ ) {
			var codes = parts[ i ].getAttribute( 'data-ck-country' ).split( ' ' );
			var keep  = document.getElementById( parts[ i ].getAttribute( 'data-ck-keep' ) || '' );
			parts[ i ].hidden = -1 === codes.indexOf( select.value ) && ! ( keep && keep.checked );
		}
		if ( label ) {
			label.placeholder = label.getAttribute( '' === select.value || 'FR' === select.value ? 'data-ck-label-fr' : 'data-ck-label' );
		}
	}

	select.addEventListener( 'change', sync );
} )();

/* ACSD - An invalid field in a closed box (settings and setup wizard): open it, so the browser can report it (else Save does nothing). */
( function () {
	'use strict';

	var forms = document.querySelectorAll( '#conformkit-settings-form, #conformkit-setup-form' );

	function open( e ) {
		var box = e.target.parentNode;
		while ( box && box !== e.currentTarget ) {
			if ( box.hidden ) {
				box.hidden = false;
			}
			box = box.parentNode;
		}
	}

	for ( var i = 0; i < forms.length; i++ ) {
		forms[ i ].addEventListener( 'invalid', open, true );
	}
} )();
