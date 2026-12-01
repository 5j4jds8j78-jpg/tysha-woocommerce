/**
 * Nova Poshta city / warehouse picker for the classic WooCommerce checkout.
 *
 * Accessible combobox (ARIA 1.2 pattern): type to search, arrows to move, Enter to pick, Esc to close.
 * Plain JS; jQuery is used only to listen to WooCommerce checkout events.
 */
( function ( $ ) {
	'use strict';

	const cfg = window.uackNp;
	const root = document.getElementById( 'uack-np' );
	if ( ! cfg || ! root ) {
		return;
	}

	const $body = $( document.body );
	const status = root.querySelector( '.uack-np__status' );
	const hidden = {
		cityRef: document.getElementById( 'uack-np-city-ref' ),
		cityName: document.getElementById( 'uack-np-city-name' ),
		whRef: document.getElementById( 'uack-np-warehouse-ref' ),
		whName: document.getElementById( 'uack-np-warehouse-name' ),
	};

	/** Show the block only when our shipping method is selected. */
	function chosenIsNovaPoshta() {
		const inputs = document.querySelectorAll( 'input[name^="shipping_method"]' );
		for ( const input of inputs ) {
			if ( ( input.type === 'radio' && input.checked ) || input.type === 'hidden' ) {
				if ( input.value.indexOf( cfg.methodId ) === 0 ) {
					return true;
				}
			}
		}
		return false;
	}

	function toggle() {
		const isNovaPoshta = chosenIsNovaPoshta();
		root.hidden = ! isNovaPoshta;
		// Street / city / postcode rows are replaced by the warehouse (see "Simplify checkout").
		document.querySelectorAll( '.uack-address-field' ).forEach( ( row ) => {
			row.hidden = isNovaPoshta;
		} );
	}

	/**
	 * Small debounced fetch with cancellation and an in-memory cache.
	 *
	 * @param {string} baseUrl wc-ajax endpoint.
	 * @return {function(Object): Promise<Array>}
	 */
	function makeSearch( baseUrl ) {
		const cache = new Map();
		let controller = null;

		return function ( params ) {
			const url = new URL( baseUrl, window.location.href );
			url.searchParams.set( 'nonce', cfg.nonce );
			Object.keys( params ).forEach( ( key ) => url.searchParams.set( key, params[ key ] ) );

			const key = url.toString();
			if ( cache.has( key ) ) {
				return Promise.resolve( cache.get( key ) );
			}
			if ( controller ) {
				controller.abort();
			}
			controller = new AbortController();

			return fetch( key, { credentials: 'same-origin', signal: controller.signal } )
				.then( ( response ) => response.json() )
				.then( ( json ) => {
					if ( ! json || ! json.success ) {
						throw new Error( 'bad response' );
					}
					cache.set( key, json.data );
					return json.data;
				} );
		};
	}

	/**
	 * Wire one combobox.
	 *
	 * @param {Object}   opts
	 * @param {HTMLInputElement} opts.input
	 * @param {HTMLElement} opts.list
	 * @param {number}   opts.minChars
	 * @param {function(string): Promise<Array>} opts.search
	 * @param {function(Object): string} opts.label
	 * @param {function(Object): string} [opts.hint]
	 * @param {function(Object): void} opts.onPick
	 * @param {function(): void} opts.onEdit
	 */
	function combobox( opts ) {
		const { input, list } = opts;
		let items = [];
		let active = -1;
		let timer = 0;

		function close() {
			list.hidden = true;
			input.setAttribute( 'aria-expanded', 'false' );
			input.removeAttribute( 'aria-activedescendant' );
			active = -1;
		}

		function setActive( index ) {
			const options = list.querySelectorAll( '[role="option"]' );
			options.forEach( ( el, i ) => el.setAttribute( 'aria-selected', i === index ? 'true' : 'false' ) );
			active = index;
			if ( options[ index ] ) {
				input.setAttribute( 'aria-activedescendant', options[ index ].id );
				options[ index ].scrollIntoView( { block: 'nearest' } );
			}
		}

		function message( text ) {
			list.innerHTML = '';
			const li = document.createElement( 'li' );
			li.className = 'uack-np__msg';
			li.textContent = text;
			list.appendChild( li );
			list.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
		}

		function render( results ) {
			items = results;
			list.innerHTML = '';
			if ( ! results.length ) {
				message( cfg.i18n.nothing );
				return;
			}
			results.forEach( ( item, i ) => {
				const li = document.createElement( 'li' );
				li.id = list.id + '-' + i;
				li.setAttribute( 'role', 'option' );
				li.setAttribute( 'aria-selected', 'false' );
				li.textContent = opts.label( item );
				if ( opts.hint ) {
					const small = document.createElement( 'small' );
					small.textContent = opts.hint( item );
					li.appendChild( small );
				}
				// mousedown fires before blur, so the pick is not lost.
				li.addEventListener( 'mousedown', ( event ) => {
					event.preventDefault();
					pick( i );
				} );
				list.appendChild( li );
			} );
			list.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
			status.textContent = cfg.i18n.results.replace( '%d', results.length );
		}

		function pick( index ) {
			const item = items[ index ];
			if ( ! item ) {
				return;
			}
			input.value = opts.label( item );
			close();
			opts.onPick( item );
		}

		function run() {
			const query = input.value.trim();
			if ( query.length < opts.minChars ) {
				close();
				return;
			}
			message( cfg.i18n.loading );
			opts.search( query )
				.then( render )
				.catch( ( error ) => {
					if ( error && error.name === 'AbortError' ) {
						return;
					}
					message( cfg.i18n.error );
				} );
		}

		input.addEventListener( 'input', () => {
			opts.onEdit();
			window.clearTimeout( timer );
			timer = window.setTimeout( run, 250 );
		} );

		input.addEventListener( 'focus', () => {
			if ( opts.minChars === 0 && ! input.value ) {
				run();
			}
		} );

		input.addEventListener( 'keydown', ( event ) => {
			const count = list.querySelectorAll( '[role="option"]' ).length;
			if ( event.key === 'ArrowDown' && count ) {
				event.preventDefault();
				setActive( ( active + 1 ) % count );
			} else if ( event.key === 'ArrowUp' && count ) {
				event.preventDefault();
				setActive( ( active - 1 + count ) % count );
			} else if ( event.key === 'Enter' && ! list.hidden && active >= 0 ) {
				event.preventDefault(); // Do not submit the checkout form.
				pick( active );
			} else if ( event.key === 'Escape' ) {
				close();
			}
		} );

		input.addEventListener( 'blur', () => window.setTimeout( close, 120 ) );
	}

	const cityInput = document.getElementById( 'uack-np-city' );
	const whInput = document.getElementById( 'uack-np-warehouse' );
	const searchCities = makeSearch( cfg.citiesUrl );
	const searchWarehouses = makeSearch( cfg.warehousesUrl );

	function resetWarehouse() {
		hidden.whRef.value = '';
		hidden.whName.value = '';
	}

	combobox( {
		input: cityInput,
		list: document.getElementById( 'uack-np-city-list' ),
		minChars: 2,
		search: ( q ) => searchCities( { q } ),
		label: ( city ) => city.name,
		hint: ( city ) => ( city.area ? cfg.i18n.region.replace( '%s', city.area ) : '' ),
		onEdit: () => {
			hidden.cityRef.value = '';
			hidden.cityName.value = '';
			resetWarehouse();
			whInput.value = '';
			whInput.disabled = true;
		},
		onPick: ( city ) => {
			hidden.cityRef.value = city.ref;
			hidden.cityName.value = city.name;
			resetWarehouse();
			whInput.value = '';
			whInput.disabled = false;
			whInput.focus();
			// Lets the shipping method recalculate a live price for the new city.
			$body.trigger( 'update_checkout' );
		},
	} );

	combobox( {
		input: whInput,
		list: document.getElementById( 'uack-np-warehouse-list' ),
		minChars: 0,
		search: ( q ) => searchWarehouses( { city: hidden.cityRef.value, q } ),
		label: ( wh ) => wh.name,
		onEdit: resetWarehouse,
		onPick: ( wh ) => {
			hidden.whRef.value = wh.ref;
			hidden.whName.value = wh.name;
		},
	} );

	$body.on( 'updated_checkout', toggle );
	$( document ).on( 'change', 'input[name^="shipping_method"]', toggle );
	toggle();
}( window.jQuery ) );
