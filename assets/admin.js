/*
 * AI Agent Control – settings screens.
 * Plain JavaScript, no dependencies. Every screen works without it; this only adds
 * searching, bulk changes, copy buttons, confirmations and tab switching without a reload.
 */
( function () {
	'use strict';

	var root = document.querySelector( '.wcac-wrap' );
	if ( ! root ) {
		return;
	}

	function all( selector, scope ) {
		return Array.prototype.slice.call( ( scope || root ).querySelectorAll( selector ) );
	}

	var shown = window.location.href.split( '#' )[0]; // The address of what is on screen.

	/* ---------- Live "N of M granted" per section ---------- */
	function updateCounts( scope ) {
		all( '[data-wcac-section]', scope ).forEach( function ( section ) {
			var label = section.querySelector( '[data-wcac-granted]' );
			if ( ! label ) {
				return;
			}
			var rows = all( '[data-wcac-row]', section );
			var granted = rows.filter( function ( row ) {
				var on = row.querySelector( 'input[type="radio"]:checked' );
				return on && 'none' !== on.value;
			} ).length;
			label.textContent = granted + ' of ' + rows.length + ' granted';
		} );
	}

	/* ---------- Everything that is wired to the elements on screen. Runs again after each swap. ---------- */
	function setUp() {
		/* ---------- Search and filter for tool lists ---------- */
		all( '[data-wcac-filter]' ).forEach( function ( box ) {
			var search = box.querySelector( '[data-wcac-search]' );
			var provider = box.querySelector( '[data-wcac-provider]' );
			var risk = box.querySelector( '[data-wcac-risk]' );
			var source = box.querySelector( '[data-wcac-source]' );
			var grantf = box.querySelector( '[data-wcac-grantfilter]' );
			var counter = box.querySelector( '[data-wcac-visible-count]' );
			var rows = all( '[data-wcac-row]', box );
			var sections = all( '[data-wcac-section]', box );

			function apply() {
				var term = search ? search.value.trim().toLowerCase() : '';
				var visible = 0;

				rows.forEach( function ( row ) {
					var show = true;
					if ( term && row.getAttribute( 'data-name' ).indexOf( term ) === -1 ) {
						show = false;
					}
					if ( show && provider && provider.value && row.getAttribute( 'data-provider' ) !== provider.value ) {
						show = false;
					}
					if ( show && risk && risk.value && row.getAttribute( 'data-risk' ) !== risk.value ) {
						show = false;
					}
					if ( show && source && source.value && row.getAttribute( 'data-source' ) !== source.value ) {
						show = false;
					}
					if ( show && grantf && grantf.value ) {
						var picked = row.querySelector( 'input[type="radio"]:checked' );
						var isOn = !! picked && 'none' !== picked.value;
						if ( ( 'on' === grantf.value ) !== isOn ) {
							show = false;
						}
					}
					row.hidden = ! show;
					if ( show ) {
						visible++;
					}
				} );

				sections.forEach( function ( section ) {
					var any = all( '[data-wcac-row]:not([hidden])', section ).length > 0;
					section.hidden = ! any;
					// While searching, open the sections that matched so results are visible.
					if ( any && ( term || ( provider && provider.value ) || ( risk && risk.value ) || ( source && source.value ) || ( grantf && grantf.value ) ) ) {
						section.open = true;
					}
				} );

				if ( counter ) {
					counter.textContent = visible + ' / ' + rows.length;
				}
			}

			[ search, provider, risk, source, grantf ].forEach( function ( el ) {
				if ( el ) {
					el.addEventListener( 'input', apply );
					el.addEventListener( 'change', apply );
				}
			} );
			apply();
			updateCounts( box );
			box.addEventListener( 'change', function ( e ) {
				if ( e.target && 'radio' === e.target.type ) {
					updateCounts( box );
				}
			} );
		} );

		/* ---------- Set permissions in bulk ---------- */
		function setRow( row, mode ) {
			var max = row.getAttribute( 'data-max' ) || 'write';
			var value = 'none';
			if ( 'grant' === mode ) {
				value = max;
			} else if ( 'read' === mode && 'read' === max ) {
				value = 'read';
			}
			var radio = row.querySelector( 'input[type="radio"][value="' + value + '"]' );
			if ( radio && ! radio.checked ) {
				radio.checked = true;
				radio.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
		}

		all( '[data-wcac-bulk]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function ( e ) {
				// The buttons live inside <summary>; do not fold the section.
				e.preventDefault();
				e.stopPropagation();
				var section = button.closest( '[data-wcac-section]' );
				if ( ! section ) {
					return;
				}
				var mode = button.getAttribute( 'data-wcac-bulk' );
				all( '[data-wcac-row]:not([hidden])', section ).forEach( function ( row ) {
					setRow( row, mode );
				} );
			} );
		} );

		all( '[data-wcac-bulk-all]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var form = button.closest( 'form' );
				if ( ! form ) {
					return;
				}
				all( '[data-wcac-row]:not([hidden])', form ).forEach( function ( row ) {
					setRow( row, button.getAttribute( 'data-wcac-bulk-all' ) );
				} );
			} );
		} );

		/* ---------- The date box shows only when "A date I choose" is picked ---------- */
		all( '[data-wcac-expiry]' ).forEach( function ( select ) {
			var custom = select.parentNode.querySelector( '[data-wcac-expiry-custom]' );
			if ( custom ) {
				var show = function () {
					custom.hidden = 'custom' !== select.value;
				};
				select.addEventListener( 'change', show );
				show();
			}
		} );

		/* ---------- A long list shows a part at a time (Activity) ---------- */
		all( '[data-wcac-more]' ).forEach( function ( box ) {
			var step = parseInt( box.getAttribute( 'data-wcac-more' ), 10 );
			var items = all( 'details', box );
			if ( items.length <= step || box.querySelector( '.wcac-showmore' ) ) {
				return;
			}
			var shownCount = step;
			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'button wcac-showmore';
			button.textContent = box.getAttribute( 'data-wcac-more-label' );
			box.insertBefore( button, box.querySelector( '.wcac-tablefoot' ) );
			function paint() {
				items.forEach( function ( item, i ) {
					item.hidden = i >= shownCount;
				} );
				// A day heading goes when none of its calls show.
				all( '.wcac-alog-day', box ).forEach( function ( heading ) {
					var first = heading.nextElementSibling;
					heading.hidden = !! first && first.hidden;
				} );
				button.hidden = shownCount >= items.length;
			}
			button.addEventListener( 'click', function () {
				shownCount += step;
				paint();
			} );
			paint();
		} );

		/* ---------- Search the pages to share (Knowledge) ---------- */
		all( '[data-wcac-pick-search]' ).forEach( function ( input ) {
			input.addEventListener( 'input', function () {
				var term = input.value.trim().toLowerCase();
				all( '[data-wcac-pick]', input.form ).forEach( function ( row ) {
					row.hidden = !! term && row.getAttribute( 'data-wcac-pick' ).indexOf( term ) === -1;
				} );
			} );
		} );

		/* ---------- "Selected:" label for profile cards ---------- */
		all( '[data-wcac-profiles]' ).forEach( function ( box ) {
			var label = box.querySelector( '[data-wcac-selected]' );
			function sync() {
				var on = box.querySelector( 'input[type="radio"]:checked' );
				if ( label && on ) {
					label.textContent = on.getAttribute( 'data-wcac-name' ) || on.value;
				}
			}
			box.addEventListener( 'change', sync );
			sync();
		} );

		/* ---------- Copy buttons ---------- */
		all( '[data-wcac-copy]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var field = document.querySelector( button.getAttribute( 'data-wcac-copy' ) );
				if ( ! field ) {
					return;
				}
				var original = button.textContent;
				function done() {
					button.textContent = button.getAttribute( 'data-wcac-copied' ) || 'Copied';
					window.setTimeout( function () {
						button.textContent = original;
					}, 1600 );
				}
				if ( navigator.clipboard && window.isSecureContext ) {
					navigator.clipboard.writeText( field.value ).then( done );
				} else {
					field.select();
					try {
						document.execCommand( 'copy' );
						done();
					} catch ( err ) {
						/* Nothing else to try; the field is selected so the user can copy it. */
					}
				}
			} );
		} );
		all( '.wcac-copy' ).forEach( function ( field ) {
			field.addEventListener( 'focus', function () {
				field.select();
			} );
		} );

		/* ---------- Confirm before risky buttons ---------- */
		all( 'form[data-wcac-confirm]' ).forEach( function ( form ) {
			form.addEventListener( 'submit', function ( e ) {
				if ( ! window.confirm( form.getAttribute( 'data-wcac-confirm' ) ) ) {
					e.preventDefault();
				}
			} );
		} );
		all( '[data-wcac-risk]' ).forEach( function ( select ) {
			select.addEventListener( 'change', function () {
				all( '[data-wcac-riskchip]' ).forEach( function ( chip ) {
					var on = chip.getAttribute( 'data-wcac-riskchip' ) === select.value;
					chip.classList.toggle( 'is-active', on );
					chip.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				} );
			} );
		} );
		/* ---------- Forms that apply as you type or choose (Activity) ---------- */
		all( '[data-wcac-autosubmit]' ).forEach( function ( form ) {
			var search = form.querySelector( '[data-wcac-autosubmit-search]' );
			var timer = null;
			if ( search ) {
				if ( search.value ) {
					search.focus( { preventScroll: true } ); // Back after the page reloaded: carry on typing.
					search.setSelectionRange( search.value.length, search.value.length );
				}
				search.addEventListener( 'input', function () {
					window.clearTimeout( timer );
					timer = window.setTimeout( function () {
						form.requestSubmit();
					}, 450 );
				} );
			}
			all( 'select', form ).forEach( function ( select ) {
				select.addEventListener( 'change', function () {
					form.requestSubmit();
				} );
			} );
		} );
	}

	/* ---------- Warn about unsaved changes on the big forms ---------- */
	function markTouched( e ) {
		// Searching and filtering do not change what gets saved.
		if ( ! e.target.closest || e.target.closest( '[data-wcac-ignore-dirty]' ) ) {
			return;
		}
		var form = e.target.form || e.target.closest( 'form' );
		if ( form && form.hasAttribute( 'data-wcac-dirty' ) ) {
			form.setAttribute( 'data-wcac-touched', '' );
		}
	}
	function unsaved() {
		return !! root.querySelector( 'form[data-wcac-touched]' );
	}
	root.addEventListener( 'input', markTouched );
	root.addEventListener( 'change', markTouched );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( unsaved() ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );

	/* ---------- Help menu in the header ---------- */
	function helpMenu( open ) {
		var button = root.querySelector( '[data-wcac-help]' );
		if ( ! button ) {
			return;
		}
		button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		root.querySelector( '#wcac-help-menu' ).hidden = ! open;
	}
	document.addEventListener( 'click', function ( e ) {
		var button = e.target.closest ? e.target.closest( '[data-wcac-help]' ) : null;
		if ( button ) {
			helpMenu( 'true' !== button.getAttribute( 'aria-expanded' ) );
		} else if ( ! e.target.closest || ! e.target.closest( '.wcac-help-head' ) ) {
			helpMenu( false );
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		var button = root.querySelector( '[data-wcac-help][aria-expanded="true"]' );
		if ( 'Escape' === e.key && button ) {
			helpMenu( false );
			button.focus();
		}
	} );

	/* ---------- AI app tabs on the Connection page ---------- */
	root.addEventListener( 'click', function ( e ) {
		var tab = e.target.closest ? e.target.closest( '[data-wcac-apptab-link]' ) : null;
		if ( ! tab ) {
			return;
		}
		var wrap = tab.closest( '[data-wcac-apptabs]' );
		if ( ! wrap ) {
			return;
		}
		var key = tab.getAttribute( 'data-wcac-apptab-link' );
		all( '[data-wcac-apptab]', wrap ).forEach( function ( panel ) {
			panel.hidden = panel.getAttribute( 'data-wcac-apptab' ) !== key;
		} );
		all( '[data-wcac-apptab-link]', wrap ).forEach( function ( other ) {
			var on = other === tab;
			other.classList.toggle( 'is-active', on );
			other.setAttribute( 'aria-selected', on ? 'true' : 'false' );
		} );
	} );
	/* ---------- Tools: risk chips filter the list, and a rating you set stands out ---------- */
	root.addEventListener( 'click', function ( e ) {
		var chip = e.target.closest ? e.target.closest( '[data-wcac-riskchip]' ) : null;
		if ( ! chip ) {
			return;
		}
		var select = document.querySelector( '[data-wcac-risk]' );
		if ( ! select ) {
			return;
		}
		var value = chip.getAttribute( 'data-wcac-riskchip' );
		select.value = select.value === value ? '' : value;
		select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	} );
	root.addEventListener( 'change', function ( e ) {
		if ( e.target.matches && e.target.matches( '.wcac-rate select' ) ) {
			e.target.classList.toggle( 'is-set', 'default' !== e.target.value );
		}
	} );
	/* ---------- Tools: jump to the tools nobody has rated ---------- */
	root.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '[data-wcac-show-unrated]' ) : null;
		if ( ! btn ) {
			return;
		}
		var select = document.querySelector( '[data-wcac-source]' );
		if ( ! select ) {
			return;
		}
		select.value = 'unrated';
		select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		select.scrollIntoView( { behavior: 'smooth', block: 'center' } );
	} );
	/* ---------- Move between tabs without reloading the page ----------
	 * The server draws every screen as before. A click fetches that screen and swaps in its header, tabs
	 * and content. Anything unexpected (signed out, server error) falls back to a normal page load. */
	var latest = 0;

	function sameScreen( url ) {
		var now = new URL( shown );
		var next = url.searchParams;
		// AI access and Knowledge are separate menu pages, so moving between them loads normally.
		return url.origin === now.origin && url.pathname === now.pathname && next.get( 'page' ) === now.searchParams.get( 'page' ) &&
			! next.has( 'action' ) && ! next.has( '_wpnonce' ) &&
			( 'knowledge' === next.get( 'tab' ) ) === ( 'knowledge' === now.searchParams.get( 'tab' ) );
	}

	function mayLeave() {
		if ( unsaved() && ! window.confirm( root.getAttribute( 'data-wcac-leave' ) ) ) {
			return false;
		}
		all( 'form[data-wcac-touched]' ).forEach( function ( form ) {
			form.removeAttribute( 'data-wcac-touched' );
		} );
		return true;
	}

	/* Screens are fetched before they are needed, so a click shows them at once. A screen shown from
	 * this store is checked against the server straight after, and updated if anything has changed. */
	var store = {};
	var touched = false; // Whether the screen has been used since it was drawn.
	var FRESH = 60000; // Older copies are not shown.

	function request( href ) {
		var entry = { at: Date.now(), html: null };
		entry.done = window.fetch( href, { credentials: 'same-origin' } ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( 'HTTP ' + response.status );
			}
			return response.text();
		} ).then( function ( html ) {
			entry.html = html;
			entry.at = Date.now();
			return html;
		} );
		entry.done.catch( function () {
			if ( store[ href ] === entry ) {
				delete store[ href ];
			}
		} );
		store[ href ] = entry;
		return entry;
	}

	function stored( href ) {
		var entry = store[ href ];
		return entry && ( null === entry.html || Date.now() - entry.at < FRESH ) ? entry : null;
	}

	function address( link ) {
		var url = new URL( link.href );
		url.hash = '';
		return sameScreen( url ) ? url.href : '';
	}

	// The tabs on screen are fetched one after another, once the page itself is ready.
	var warming = false;
	function warm() {
		if ( warming ) {
			return;
		}
		var next = null;
		all( '.wcac-tab, .wcac-sidenav a' ).some( function ( link ) {
			var href = '#' === link.getAttribute( 'href' ).charAt( 0 ) ? '' : address( link );
			if ( href && href !== shown && ! stored( href ) ) {
				next = href;
			}
			return null !== next;
		} );
		if ( next ) {
			warming = true;
			request( next ).done.then( function () {
				warming = false;
				warm();
			}, function () {
				warming = false;
			} );
		}
	}

	function parse( html ) {
		return new window.DOMParser().parseFromString( html, 'text/html' );
	}

	function content( doc ) {
		var page = doc.querySelector( '.wcac-wrap .wcac-page' );
		return page ? page.outerHTML : '';
	}

	/* Time words such as "5 seconds" carry an invisible mark. They are left out when two copies of a
	 * screen are compared, and brought up to date in place, so the screen is not drawn again for them. */
	function steady( html ) {
		return html.replace( /\u2063[^\u2063]*\u2063/g, '' );
	}

	function timeTexts( node ) {
		var walker = document.createTreeWalker( node, window.NodeFilter.SHOW_TEXT );
		var found = [];
		while ( walker.nextNode() ) {
			if ( -1 !== walker.currentNode.nodeValue.indexOf( '\u2063' ) ) {
				found.push( walker.currentNode );
			}
		}
		return found;
	}

	function retime( doc ) {
		var old = timeTexts( root.querySelector( '.wcac-page' ) );
		var fresh = timeTexts( doc.querySelector( '.wcac-wrap .wcac-page' ) );
		if ( old.length === fresh.length ) {
			old.forEach( function ( text, i ) {
				text.nodeValue = fresh[ i ].nodeValue;
			} );
		}
	}

	function draw( doc, url, push, quiet ) {
		var swaps = [ '.wcac-top', '.wcac-tabs', '.wcac-page' ].map( function ( selector ) {
			var old = root.querySelector( selector );
			var fresh = doc.querySelector( '.wcac-wrap ' + selector );
			if ( ! old !== ! fresh ) {
				throw new Error( 'Different screen' );
			}
			return [ old, fresh ];
		} );

		// Letters typed while the results were on their way are kept.
		var focused = document.activeElement;
		var typed = focused && focused.matches && focused.matches( '[data-wcac-autosubmit-search]' ) ? focused.value : null;

		// The page keeps its place: hold the height, so a shorter screen cannot pull it back up.
		root.style.minHeight = Math.max( 0, window.innerHeight - root.getBoundingClientRect().top ) + 'px';

		swaps.forEach( function ( pair ) {
			if ( pair[0] ) {
				pair[0].replaceWith( document.adoptNode( pair[1] ) );
			}
		} );
		document.title = doc.title;
		if ( push ) {
			window.history.pushState( null, '', url.href );
		}
		shown = url.href.split( '#' )[0];
		touched = false;
		setUp();
		document.dispatchEvent( new window.CustomEvent( 'wcac:content' ) );

		var search = null === typed ? null : root.querySelector( '[data-wcac-autosubmit-search]' );
		if ( search ) {
			if ( search.value !== typed ) {
				search.value = typed;
				search.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			}
			search.focus( { preventScroll: true } );
			search.setSelectionRange( typed.length, typed.length );
		}
		var anchor = ! quiet && url.hash ? document.getElementById( url.hash.slice( 1 ) ) : null;
		if ( anchor ) {
			anchor.scrollIntoView();
		}
		warm();
	}

	function load( url, push ) {
		var mine = ++latest;
		var href = url.href.split( '#' )[0];
		var ready = stored( href );

		function fail() {
			if ( mine === latest ) {
				window.location.assign( url.href );
			}
		}

		if ( ready && null !== ready.html ) {
			try {
				var doc = parse( ready.html );
				var before = content( doc );
				draw( doc, url, push );
			} catch ( error ) {
				fail();
				return;
			}
			request( href ).done.then( function ( html ) {
				var now = parse( html );
				if ( mine === latest && ! content( now ) ) {
					fail(); // Signed out, for example: let the browser show what the server says.
				} else if ( mine === latest && ! touched && steady( content( now ) ) !== steady( before ) ) {
					draw( now, url, false, true );
				} else if ( mine === latest ) {
					retime( now );
				}
			}, function () {} );
			return;
		}

		var main = root.querySelector( '.wcac-page' );
		main.classList.add( 'is-loading' );
		main.setAttribute( 'aria-busy', 'true' );
		( ready || request( href ) ).done.then( function ( html ) {
			if ( mine === latest ) { // Otherwise a later click has taken over.
				draw( parse( html ), url, push );
			}
		} ).catch( fail );
	}

	[ 'pointerdown', 'keydown', 'input' ].forEach( function ( type ) {
		root.addEventListener( type, function () {
			touched = true;
		} );
	} );

	// Pointing at a link is a good sign it is about to be clicked.
	[ 'pointerover', 'focusin' ].forEach( function ( type ) {
		root.addEventListener( type, function ( e ) {
			var link = e.target.closest ? e.target.closest( 'a[href]' ) : null;
			if ( ! link || '#' === link.getAttribute( 'href' ).charAt( 0 ) || link.hasAttribute( 'download' ) ) {
				return;
			}
			var href = address( link );
			if ( href && href !== shown && ! stored( href ) ) {
				request( href );
			}
		} );
	} );

	root.addEventListener( 'click', function ( e ) {
		if ( e.defaultPrevented || 0 !== e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
			return;
		}
		var link = e.target.closest ? e.target.closest( 'a[href]' ) : null;
		if ( ! link || ( link.target && '_self' !== link.target ) || link.hasAttribute( 'download' ) || '#' === link.getAttribute( 'href' ).charAt( 0 ) ) {
			return;
		}
		var url = new URL( link.href );
		if ( ! sameScreen( url ) ) {
			return;
		}
		e.preventDefault();
		if ( ! mayLeave() ) {
			return;
		}
		if ( link.matches( '.wcac-tab, .wcac-sidenav a' ) ) {
			all( 'a', link.parentNode ).forEach( function ( other ) {
				other.classList.toggle( 'is-active', other === link ); // Answer the click at once.
			} );
		}
		load( url, true );
	} );

	/* ---------- Save in place ----------
	 * The form posts to the same handler as before. The screen it redirects to is drawn here, and its
	 * message is shown as a small card. Without this script the form posts and reloads as usual. */
	var busy = false;
	var pressed = null; // The visible button that was used.
	root.addEventListener( 'click', function ( e ) {
		var button = e.target.closest ? e.target.closest( 'button' ) : null;
		if ( button && button.offsetParent ) {
			pressed = button;
		}
	}, true );

	var card = document.createElement( 'div' );
	card.className = 'wcac-toast';
	card.setAttribute( 'role', 'status' );
	card.setAttribute( 'aria-live', 'polite' );
	root.appendChild( card );
	var cardTimer = null;

	function toast( message, state ) {
		window.clearTimeout( cardTimer );
		card.className = 'wcac-toast';
		card.textContent = '';
		if ( ! message ) {
			return;
		}
		function add( parent, tag, name, text ) {
			var node = document.createElement( tag );
			node.className = 'wcac-toast-' + name;
			node.textContent = text || '';
			parent.appendChild( node );
			return node;
		}
		// The first sentence is the heading, the rest sits under it.
		var two = String( message ).match( /^([^.!?]+)[.!?]\s+(.+)$/ );
		add( card, 'span', 'icon' ).setAttribute( 'aria-hidden', 'true' );
		var body = add( card, 'span', 'body' );
		add( body, 'span', 'title', two ? two[1] : message );
		if ( two ) {
			add( body, 'span', 'note', two[2] );
		}
		function hide() {
			window.clearTimeout( cardTimer );
			card.classList.remove( 'wcac-toast-show' );
		}
		if ( 'info' !== state ) {
			var close = add( card, 'button', 'close' );
			close.type = 'button';
			close.setAttribute( 'aria-label', root.getAttribute( 'data-wcac-close' ) );
			close.addEventListener( 'click', hide );
		}
		if ( 'success' === state ) {
			add( card, 'span', 'bar' );
			cardTimer = window.setTimeout( hide, 3000 );
		}
		card.className = 'wcac-toast wcac-toast-' + state;
		void card.offsetHeight;
		card.classList.add( 'wcac-toast-show' );
	}

	function openFolds() {
		return all( '.wcac-page details' ).map( function ( fold ) {
			return fold.open;
		} );
	}

	function send( form ) {
		var button = pressed;
		var folds = openFolds();
		var from = shown;
		busy = true;
		latest++; // A tab still on its way must not replace what is being saved.
		if ( button ) {
			button.disabled = true;
			button.classList.add( 'is-busy' );
		}
		toast( root.getAttribute( form.hasAttribute( 'data-wcac-dirty' ) ? 'data-wcac-saving' : 'data-wcac-working' ), 'info' );

		window.fetch( form.getAttribute( 'action' ), { method: 'POST', body: new window.FormData( form ), credentials: 'same-origin' } ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( 'HTTP ' + response.status );
			}
			return response.text().then( function ( html ) {
				var url = new URL( response.url );
				var doc = parse( html );
				if ( ! sameScreen( url ) || ! content( doc ) ) {
					window.location.assign( url.href );
					return;
				}
				var note = doc.querySelector( '.wcac-wrap .wcac-page > .wcac-notice[role="status"]' );
				var message = note ? note.textContent.trim() : '';
				var state = note && note.classList.contains( 'is-error' ) ? 'error' : 'success';
				if ( note ) {
					note.remove();
				}
				url.searchParams.delete( 'wcac_notice' );
				store = {}; // Every stored screen is now out of date.
				var same = place( url.href ) === place( from );
				draw( doc, url, false );
				window.history.replaceState( null, '', url.href );
				if ( same ) {
					all( '.wcac-page details' ).forEach( function ( fold, i ) {
						if ( folds[ i ] ) {
							fold.open = true;
						}
					} );
				}
				toast( message, state );
			} );
		} ).catch( function () {
			toast( root.getAttribute( 'data-wcac-failed' ), 'error' );
		} ).then( function () {
			busy = false;
			if ( button ) {
				button.disabled = false;
				button.classList.remove( 'is-busy' );
			}
		} );
	}

	function place( url ) {
		var p = new URL( url ).searchParams;
		return p.get( 'tab' ) + '|' + p.get( 'section' );
	}

	// Search and filter forms show their results in place, and saving forms save in place.
	root.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		if ( e.defaultPrevented ) {
			return;
		}
		if ( 'get' !== ( form.getAttribute( 'method' ) || 'get' ).toLowerCase() ) {
			var action = form.querySelector( 'input[name="action"]' );
			var touchedForm = form.hasAttribute( 'data-wcac-touched' );
			form.removeAttribute( 'data-wcac-touched' );
			// Stopping and resuming also change the admin bar, so those reload the page.
			if ( ! action || /^wcac_(stop|resume)_all$/.test( action.value ) || -1 === ( form.getAttribute( 'action' ) || '' ).indexOf( 'admin-post.php' ) ) {
				return;
			}
			e.preventDefault();
			if ( busy ) {
				return;
			}
			if ( mayLeave() ) { // Asks first if another form on screen has unsaved changes.
				send( form );
			} else if ( touchedForm ) {
				form.setAttribute( 'data-wcac-touched', '' );
			}
			return;
		}
		var url = new URL( form.getAttribute( 'action' ) || shown, shown );
		url.search = new URLSearchParams( new window.FormData( form ) ).toString();
		if ( ! sameScreen( url ) ) {
			return;
		}
		e.preventDefault();
		if ( mayLeave() ) {
			load( url, true );
		}
	} );

	window.addEventListener( 'popstate', function () {
		var url = new URL( window.location.href );
		if ( url.href.split( '#' )[0] === shown ) {
			return; // Only a jump within the page.
		}
		if ( ! sameScreen( url ) ) {
			window.location.reload();
			return;
		}
		if ( ! mayLeave() ) {
			window.history.pushState( null, '', shown );
			return;
		}
		load( url, false );
	} );

	setUp();
	if ( 'complete' === document.readyState ) {
		warm();
	} else {
		window.addEventListener( 'load', warm );
	}
}() );

/* Save button in the header of every settings card. It stands in for the tab's own Save button:
 * a click is passed on to it, so saving works as before and still saves the whole tab. */
( function () {
	'use strict';

	function addButtons() {
	Array.prototype.forEach.call( document.querySelectorAll( '.wcac-savebar' ), function ( bar ) {
		var save = bar.querySelector( 'button[type="submit"].button-primary' );
		var form = save && save.form;
		if ( ! form ) {
			return;
		}
		var added = 0;
		Array.prototype.forEach.call( form.querySelectorAll( '.wcac-card' ), function ( card ) {
			var head = card.querySelector( '.wcac-card-head' );
			var fields = card.querySelectorAll( 'input:not([type="hidden"]):not([readonly]), select, textarea:not([readonly])' );
			var own = Array.prototype.some.call( fields, function ( field ) {
				return field.form === form;
			} );
			if ( ! head || ! own ) {
				return;
			}
			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'button button-primary wc-head-save';
			button.textContent = save.textContent.trim();
			button.addEventListener( 'click', function () {
				save.click();
			} );
			head.appendChild( button );
			added++;
		} );
		if ( added ) {
			bar.style.display = 'none';
		}
	} );
	}

	addButtons();
	document.addEventListener( 'wcac:content', addButtons );
}() );

/* Tooltips on warnings: hovering works by itself; this adds tap to open, a way to close, and "+ more". */
( function () {
	function shut( except ) {
		Array.prototype.forEach.call( document.querySelectorAll( '.wcac-tip.is-open' ), function ( tip ) {
			if ( tip !== except ) {
				tip.classList.remove( 'is-open' );
			}
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var at = e.target.closest ? e.target : e.target.parentNode;
		var name = at.closest( '.wcac-tip-name' );
		var more = at.closest( '[data-wcac-tips-more]' );
		shut( at.closest( '.wcac-tip' ) );
		if ( more ) {
			more.closest( '.wcac-tips' ).classList.add( 'is-all' );
		}
		if ( name ) {
			name.parentNode.classList.toggle( 'is-open' );
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		var active = document.activeElement;
		if ( 'Escape' === e.key ) {
			shut( null );
			if ( active && active.closest && active.closest( '.wcac-tip' ) ) {
				active.blur();
			}
		}
	} );
}() );
