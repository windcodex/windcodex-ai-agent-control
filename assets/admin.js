/*
 * AI Agent Control – settings screens.
 * Plain JavaScript, no dependencies. Every screen works without it; this only adds
 * searching, bulk changes, copy buttons and confirmations.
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

	/* ---------- Warn about unsaved changes on the big forms ---------- */
	all( 'form[data-wcac-dirty]' ).forEach( function ( form ) {
		var dirty = false;
		function mark( e ) {
			// Searching and filtering do not change what gets saved.
			if ( e && e.target && e.target.closest && e.target.closest( '[data-wcac-ignore-dirty]' ) ) {
				return;
			}
			dirty = true;
		}
		form.addEventListener( 'input', mark );
		form.addEventListener( 'change', mark );
		form.addEventListener( 'submit', function () {
			dirty = false;
		} );
		window.addEventListener( 'beforeunload', function ( e ) {
			if ( dirty ) {
				e.preventDefault();
				e.returnValue = '';
			}
		} );
	} );
	/* ---------- Section panels (Settings): switch without reloading, so nothing typed is lost ---------- */
	root.addEventListener( 'click', function ( e ) {
		var link = e.target.closest ? e.target.closest( '[data-wcac-panel-link]' ) : null;
		if ( ! link ) {
			return;
		}
		var wrap = link.closest( '.wcac-split' );
		if ( ! wrap ) {
			return;
		}
		e.preventDefault();
		var key = link.getAttribute( 'data-wcac-panel-link' );
		all( '[data-wcac-panel]', wrap ).forEach( function ( panel ) {
			panel.hidden = panel.getAttribute( 'data-wcac-panel' ) !== key;
		} );
		all( '[data-wcac-panel-link]', wrap ).forEach( function ( other ) {
			other.classList.toggle( 'is-active', other === link );
		} );
		all( '[data-wcac-savebar]', wrap ).forEach( function ( bar ) {
			bar.hidden = false;
		} );
		all( '[data-wcac-section-field]', wrap ).forEach( function ( field ) {
			field.value = key; // Saving returns to the section you were in.
		} );
		if ( window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', link.href );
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
	all( '[data-wcac-risk]' ).forEach( function ( select ) {
		select.addEventListener( 'change', function () {
			all( '[data-wcac-riskchip]' ).forEach( function ( chip ) {
				var on = chip.getAttribute( 'data-wcac-riskchip' ) === select.value;
				chip.classList.toggle( 'is-active', on );
				chip.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
		} );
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
	/* ---------- Forms that apply as you type or choose (Activity) ---------- */
	all( '[data-wcac-autosubmit]' ).forEach( function ( form ) {
		var search = form.querySelector( '[data-wcac-autosubmit-search]' );
		var timer = null;
		if ( search ) {
			if ( search.value ) {
				search.focus(); // Back after the page reloaded: carry on typing.
				search.setSelectionRange( search.value.length, search.value.length );
			}
			search.addEventListener( 'input', function () {
				window.clearTimeout( timer );
				timer = window.setTimeout( function () {
					form.submit();
				}, 450 );
			} );
		}
		all( 'select', form ).forEach( function ( select ) {
			select.addEventListener( 'change', function () {
				form.submit();
			} );
		} );
	} );
}() );

/* Save button in the header of every settings card. It stands in for the tab's own Save button:
 * a click is passed on to it, so saving works as before and still saves the whole tab. */
( function () {
	'use strict';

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
}() );
