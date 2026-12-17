/**
 * Woo New Order Alert - popup stack, sound player and 5s poller.
 * Desktop notifications are optional and only shown when permission is granted.
 */
(function () {
	'use strict';

	if ( ! window.wonaData ) {
		return;
	}

	var cfg         = window.wonaData;
	var storageKey  = 'wona_last_order_id';
	var lastOrderId = 0;
	var seen        = {};
	var polling     = false;
	var audio       = null;
	var unlocked    = false;

	/* ------------------------------------------------------------------ */
	/* Small DOM helpers                                                   */
	/* ------------------------------------------------------------------ */

	function el( tag, className, text ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( text !== undefined && text !== null ) {
			node.textContent = String( text );
		}
		return node;
	}

	function icon( paths, className ) {
		var ns = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS( ns, 'svg' );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'fill', 'none' );
		svg.setAttribute( 'stroke', 'currentColor' );
		svg.setAttribute( 'stroke-width', '1.9' );
		svg.setAttribute( 'stroke-linecap', 'round' );
		svg.setAttribute( 'stroke-linejoin', 'round' );
		svg.setAttribute( 'class', className || 'wona-icon' );
		svg.setAttribute( 'aria-hidden', 'true' );

		paths.forEach( function ( d ) {
			var path = document.createElementNS( ns, 'path' );
			path.setAttribute( 'd', d );
			svg.appendChild( path );
		} );

		return svg;
	}

	function closestClass( node, className, root ) {
		while ( node && node !== root ) {
			if ( node.classList && node.classList.contains( className ) ) {
				return node;
			}
			node = node.parentNode;
		}
		return null;
	}

	function container() {
		var node = document.getElementById( 'wona-notifications' );
		if ( ! node ) {
			node = el( 'div', 'wona-container' );
			node.id = 'wona-notifications';
			node.setAttribute( 'aria-live', 'polite' );
			node.setAttribute( 'aria-atomic', 'false' );
			document.body.appendChild( node );
		}
		return node;
	}

	function initials( name ) {
		var parts = String( name || '' ).trim().split( /\s+/ ).filter( Boolean );
		if ( ! parts.length ) {
			return '?';
		}
		return ( parts[ 0 ][ 0 ] + ( parts[ 1 ] ? parts[ 1 ][ 0 ] : '' ) ).toUpperCase();
	}

	function persist() {
		try {
			window.localStorage.setItem( storageKey, String( lastOrderId ) );
		} catch ( e ) {
			/* Storage may be disabled; alerts still work in this tab. */
		}
	}

	function post( action, extra, callback ) {
		var body = 'action=' + encodeURIComponent( action ) + '&nonce=' + encodeURIComponent( cfg.nonce );

		for ( var key in extra ) {
			if ( Object.prototype.hasOwnProperty.call( extra, key ) ) {
				body += '&' + encodeURIComponent( key ) + '=' + encodeURIComponent( extra[ key ] );
			}
		}

		var xhr = new XMLHttpRequest();
		xhr.open( 'POST', cfg.ajaxUrl, true );
		xhr.setRequestHeader( 'Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8' );

		xhr.onreadystatechange = function () {
			if ( xhr.readyState !== 4 ) {
				return;
			}
			if ( xhr.status < 200 || xhr.status >= 300 ) {
				callback( null );
				return;
			}
			try {
				var response = JSON.parse( xhr.responseText );
				callback( response && response.success ? response.data : null );
			} catch ( e ) {
				callback( null );
			}
		};

		xhr.send( body );
	}

	/* ------------------------------------------------------------------ */
	/* Sound                                                               */
	/* ------------------------------------------------------------------ */

	function getAudio() {
		if ( ! audio ) {
			audio = new Audio( cfg.soundUrl );
			audio.preload = 'auto';
		}
		return audio;
	}

	function setVolume() {
		getAudio().volume = Math.max( 0, Math.min( 1, ( Number( cfg.volume ) || 0 ) / 100 ) );
	}

	function unlockAudio() {
		if ( unlocked || ! cfg.soundEnabled ) {
			return;
		}
		unlocked = true;

		var sound = getAudio();
		var target = Math.max( 0, Math.min( 1, ( Number( cfg.volume ) || 0 ) / 100 ) );
		sound.volume = 0;

		try {
			var promise = sound.play();
			if ( promise && typeof promise.then === 'function' ) {
				promise.then(
					function () {
						sound.pause();
						sound.currentTime = 0;
						sound.volume = target;
					},
					function () {
						sound.volume = target;
					}
				);
			} else {
				sound.pause();
				sound.currentTime = 0;
				sound.volume = target;
			}
		} catch ( e ) {
			sound.volume = target;
		}
	}

	function playSound() {
		if ( ! cfg.soundEnabled || ! unlocked ) {
			return;
		}

		var sound = getAudio();
		sound.currentTime = 0;
		setVolume();

		try {
			var promise = sound.play();
			if ( promise && typeof promise.catch === 'function' ) {
				promise.catch( function () {
					showHint();
				} );
			}
		} catch ( e ) {
			showHint();
		}
	}

	function showHint( message, modifier ) {
		var host = container();
		var className = modifier ? '.wona-hint.' + modifier : '.wona-hint';

		if ( host.querySelector( className ) ) {
			return;
		}

		var hint = el( 'div', modifier ? 'wona-hint ' + modifier : 'wona-hint' );
		hint.appendChild( icon( [ 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9', 'M10 21h4' ], 'wona-icon' ) );
		hint.appendChild( el( 'span', null, message || 'Click the dashboard once to enable alert sounds.' ) );
		host.appendChild( hint );

		window.setTimeout( function () {
			if ( hint.parentNode ) {
				hint.parentNode.removeChild( hint );
			}
		}, 6000 );
	}

	function createDesktopNotification( title, options ) {
		var note = null;

		try {
			note = new window.Notification( title, options );
		} catch ( error ) {
			try {
				var minimal = { body: options.body || '' };
				if ( options.tag ) {
					minimal.tag = options.tag;
				}
				note = new window.Notification( title, minimal );
			} catch ( retryError ) {
				return null;
			}
		}

		return note;
	}

	function showDesktop( order ) {
		if ( ! cfg.desktopEnabled || ! ( 'Notification' in window ) ) {
			return;
		}

		var strings = cfg.strings || {};

		var host = window.location.hostname;
		var secure = window.isSecureContext || host === 'localhost' || host === '127.0.0.1' || host === '[::1]';
		if ( ! secure ) {
			showHint( strings.desktopInsecure || 'Desktop notifications require HTTPS (or localhost).', 'wona-hint--desktop' );
			return;
		}

		if ( 'granted' !== window.Notification.permission ) {
			if ( 'default' === window.Notification.permission ) {
				showHint( strings.desktopHint || 'Allow desktop alerts in WooCommerce Order Notifications.', 'wona-hint--desktop' );
			}
			return;
		}

		var body = strings.desktopBody || 'Order %1$s from %2$s · %3$s';
		body = body
			.replace( '%1$s', function () { return String( order.number || '' ); } )
			.replace( '%2$s', function () { return String( order.customer || '' ); } )
			.replace( '%3$s', function () { return String( order.total || '' ); } );

		var options = {
			body: body,
			tag: 'wona-order-' + ( order.id || order.number || Date.now() ),
			silent: true
		};

		if ( cfg.siteIcon ) {
			options.icon = cfg.siteIcon;
		}

		var note = createDesktopNotification( strings.desktopTitle || 'New WooCommerce order', options );

		if ( ! note ) {
			return;
		}

		note.onclick = function () {
			window.focus();
			if ( order.edit_url && '#' !== order.edit_url ) {
				var tab = window.open( order.edit_url, '_blank' );
				if ( tab ) {
					tab.focus();
				}
			}
			try {
				note.close();
			} catch ( error ) {
				/* Ignore close errors. */
			}
		};

		window.setTimeout( function () {
			try {
				note.close();
			} catch ( error ) {
				/* Ignore close errors. */
			}
		}, 10000 );
	}

	/* ------------------------------------------------------------------ */
	/* Popup - rebuilt from scratch                                        */
	/* ------------------------------------------------------------------ */

	function showPopup( order ) {
		var host = container();
		var duration = Number( cfg.popupDuration ) || 10000;

		var card = el( 'div', 'wona-popup' );
		card.setAttribute( 'role', 'status' );
		card.setAttribute( 'aria-label', 'New order ' + order.number );
		card.style.setProperty( '--wona-duration', duration + 'ms' );

		card.appendChild( el( 'span', 'wona-popup__accent' ) );

		var body = el( 'div', 'wona-popup__body' );

		/* Header row: live badge + dismiss control. */
		var head = el( 'div', 'wona-popup__head' );
		var badge = el( 'span', 'wona-badge' );
		badge.appendChild( el( 'span', 'wona-badge__dot' ) );
		badge.appendChild( el( 'span', null, 'New Order' ) );

		var closeButton = el( 'button', 'wona-close' );
		closeButton.type = 'button';
		closeButton.title = 'Dismiss';
		closeButton.setAttribute( 'aria-label', 'Dismiss notification' );
		closeButton.appendChild( icon( [ 'M18 6 6 18', 'm6 6 12 12' ], 'wona-icon' ) );

		head.appendChild( badge );
		head.appendChild( closeButton );
		body.appendChild( head );

		/* Order number. */
		var orderBlock = el( 'div', 'wona-order' );
		orderBlock.appendChild( el( 'span', 'wona-order__label', 'Order' ) );
		orderBlock.appendChild( el( 'strong', 'wona-order__number', '#' + order.number ) );
		body.appendChild( orderBlock );

		/* Customer with initials avatar. */
		var customer = el( 'div', 'wona-customer' );
		var avatar = el( 'span', 'wona-avatar', initials( order.customer ) );
		var customerCopy = el( 'span', 'wona-customer__copy' );
		customerCopy.appendChild( el( 'span', 'wona-customer__label', 'Customer' ) );
		customerCopy.appendChild( el( 'strong', 'wona-customer__name', order.customer ) );
		customer.appendChild( avatar );
		customer.appendChild( customerCopy );
		body.appendChild( customer );

		/* Total + status. */
		var figures = el( 'div', 'wona-figures' );
		var totalBlock = el( 'div', 'wona-total' );
		totalBlock.appendChild( el( 'span', 'wona-total__label', 'Order total' ) );
		totalBlock.appendChild( el( 'strong', 'wona-total__value', order.total ) );
		figures.appendChild( totalBlock );
		figures.appendChild( el( 'span', 'wona-status', order.status || 'New' ) );
		body.appendChild( figures );

		/* Footer. */
		var foot = el( 'div', 'wona-popup__foot' );
		foot.appendChild( el( 'span', 'wona-popup__meta', order.items + ' item' + ( Number( order.items ) === 1 ? '' : 's' ) + ' \u00b7 ' + order.time ) );

		var link = el( 'a', 'wona-popup__link' );
		link.href = order.edit_url || '#';
		link.appendChild( document.createTextNode( 'View order' ) );
		link.appendChild( icon( [ 'M5 12h14', 'm12 5 7 7-7 7' ], 'wona-icon' ) );
		foot.appendChild( link );
		body.appendChild( foot );

		card.appendChild( body );

		var progress = el( 'div', 'wona-progress' );
		progress.appendChild( el( 'span', 'wona-progress__bar' ) );
		card.appendChild( progress );

		host.insertBefore( card, host.firstChild );

		/* Keep the stack readable during a burst of orders. */
		var cards = host.querySelectorAll( '.wona-popup' );
		if ( cards.length > 6 ) {
			host.removeChild( cards[ cards.length - 1 ] );
		}

		var timer = 0;
		var dismissed = false;

		function dismiss() {
			if ( dismissed ) {
				return;
			}
			dismissed = true;
			window.clearTimeout( timer );

			if ( ! card.parentNode ) {
				return;
			}
			card.classList.add( 'wona-popup--closing' );
			window.setTimeout( function () {
				if ( card.parentNode ) {
					card.parentNode.removeChild( card );
				}
			}, 240 );
		}

		/* Two independent paths to the same guarded dismiss(): a direct
		   listener on the button and one delegated click on the stack. */
		card.wonaDismiss = dismiss;
		closeButton.wonaDismiss = dismiss;
		closeButton.addEventListener( 'click', dismiss );

		timer = window.setTimeout( dismiss, duration );
	}

	/* ------------------------------------------------------------------ */
	/* Polling + public helpers                                            */
	/* ------------------------------------------------------------------ */

	function applyResult( data ) {
		if ( ! data ) {
			return;
		}

		var maxId = parseInt( data.max_id, 10 ) || 0;
		if ( maxId > lastOrderId ) {
			lastOrderId = maxId;
			persist();
		}

		if ( ! data.orders || ! data.orders.length ) {
			return;
		}

		data.orders.forEach( function ( order ) {
			var id = parseInt( order.id, 10 );
			if ( ! id || seen[ id ] ) {
				return;
			}
			seen[ id ] = true;
			showPopup( order );
			playSound();
			showDesktop( order );
		} );
	}

	function poll() {
		if ( polling ) {
			return;
		}
		polling = true;
		post( 'wona_check_orders', { last_order_id: lastOrderId }, function ( data ) {
			polling = false;
			applyResult( data );
		} );
	}

	window.wonaPreview = function () {
		showPopup( {
			number: '1288',
			customer: 'Ayesha Khan',
			total: '$249.00',
			status: 'Processing',
			items: 3,
			time: 'just now',
			edit_url: '#'
		} );
	};

	/** Small console helper for verifying dismiss behaviour after an update. */
	window.wonaDebug = {
		selfTest: function () {
			var host = container();
			var before = host.querySelectorAll( '.wona-popup' ).length;
			window.wonaPreview();

			var card = host.querySelector( '.wona-popup' );
			var button = card ? card.querySelector( '.wona-close' ) : null;
			if ( ! button ) {
				return { ok: false, reason: 'Close button not found.' };
			}

			button.click();
			var ok = card.classList.contains( 'wona-popup--closing' ) || ! card.parentNode;
			return { ok: ok, popupsBefore: before, popupsAfter: host.querySelectorAll( '.wona-popup' ).length };
		},
		closeAll: function () {
			var host = container();
			var cards = host.querySelectorAll( '.wona-popup' );
			for ( var i = 0; i < cards.length; i++ ) {
				if ( typeof cards[ i ].wonaDismiss === 'function' ) {
					cards[ i ].wonaDismiss();
				}
			}
			return cards.length;
		},
		testDesktop: function () {
			if ( ! cfg.desktopEnabled ) {
				return 'Desktop notifications are off. Enable the setting and save.';
			}
			if ( ! ( 'Notification' in window ) ) {
				return 'This browser does not support desktop notifications.';
			}

			var host = window.location.hostname;
			var secure = window.isSecureContext || host === 'localhost' || host === '127.0.0.1' || host === '[::1]';
			if ( ! secure ) {
				return 'Desktop notifications require HTTPS (or localhost).';
			}

			if ( 'granted' !== window.Notification.permission ) {
				return 'Permission is ' + window.Notification.permission + '. Click "Allow in browser" on the settings page.';
			}

			showDesktop( {
				id: 0,
				number: '1288',
				customer: 'Ayesha Khan',
				total: '$249.00',
				edit_url: '#'
			} );
			return 'Test notification sent (check your OS notification area / Do Not Disturb).';
		}
	};

	function handleStackClick( event ) {
		var host = event.currentTarget || container();
		var closer = closestClass( event.target, 'wona-close', host );
		if ( closer && typeof closer.wonaDismiss === 'function' ) {
			closer.wonaDismiss();
		}
	}

	function start() {
		container().addEventListener( 'click', handleStackClick );

		try {
			lastOrderId = parseInt( window.localStorage.getItem( storageKey ), 10 ) || 0;
		} catch ( e ) {
			lastOrderId = 0;
		}

		if ( lastOrderId ) {
			poll();
		} else {
			post( 'wona_get_state', {}, function ( data ) {
				lastOrderId = data ? parseInt( data.last_order_id, 10 ) || 0 : 0;
				persist();
				poll();
			} );
		}

		window.setInterval( poll, Number( cfg.interval ) || 5000 );

		[ 'click', 'keydown', 'touchstart' ].forEach( function ( eventName ) {
			document.addEventListener( eventName, unlockAudio, { once: true, passive: true } );
		} );

		window.addEventListener( 'storage', function ( event ) {
			if ( event.key === storageKey && event.newValue ) {
				var value = parseInt( event.newValue, 10 ) || 0;
				if ( value > lastOrderId ) {
					lastOrderId = value;
				}
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
