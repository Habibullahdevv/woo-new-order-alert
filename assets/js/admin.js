/**
 * Woo New Order Alert - settings page controls.
 * Sound previews, media upload, volume, desktop permission and popup preview.
 */
(function ( $ ) {
	'use strict';

	if ( ! window.wonaAdminData ) {
		return;
	}

	var data         = window.wonaAdminData;
	var previewAudio = null;
	var previewToken = 0;

	function soundSelection() {
		return $( 'input[name="wona_options[sound_selection]"]:checked' ).val() || 'default';
	}

	function selectedSoundUrl() {
		var selection = soundSelection();

		if ( 'custom' === selection ) {
			var custom = String( $( '#wona_custom_sound_url' ).val() || '' ).trim();
			return custom || data.defaultSoundUrl;
		}

		if ( data.soundUrls && data.soundUrls[ selection ] ) {
			return data.soundUrls[ selection ];
		}

		return data.defaultSoundUrl;
	}

	function currentVolume() {
		return Math.max( 0, Math.min( 1, ( Number( $( '#wona_volume' ).val() ) || 0 ) / 100 ) );
	}

	function setStatus( message ) {
		$( '#wona-test-status' ).text( message );
	}

	function setDesktopStatus( message ) {
		$( '#wona-desktop-status' ).text( message );
	}

	function stopPreview() {
		previewToken += 1;

		if ( previewAudio ) {
			try {
				previewAudio.pause();
				previewAudio.currentTime = 0;
			} catch ( error ) {
				/* Ignore browsers that block seek before metadata loads. */
			}
			previewAudio = null;
		}

		$( '.wona-sound-preview.is-playing' ).removeClass( 'is-playing' ).prop( 'disabled', false );
		$( '#wona-test-sound' ).removeClass( 'is-playing' ).prop( 'disabled', false );
		$( '#wona-test-sound .wona-test__label' ).text( data.playTest );
	}

	function playAudio( url, label, $button ) {
		stopPreview();

		var token  = previewToken;
		var sound  = new Audio( url );
		var isMain = $button && $button.is( '#wona-test-sound' );

		sound.volume     = currentVolume();
		previewAudio     = sound;
		var finished     = false;

		if ( $button ) {
			$button.addClass( 'is-playing' ).prop( 'disabled', true );
			if ( isMain ) {
				$button.find( '.wona-test__label' ).text( data.playingShort );
			}
		}

		setStatus( isMain ? data.playing : ( data.soundPreviewTip + ' ' + label ) );

		function finish( ok ) {
			if ( token !== previewToken || finished ) {
				return;
			}

			finished = true;

			if ( $button ) {
				$button.removeClass( 'is-playing' ).prop( 'disabled', false );
				if ( isMain ) {
					$button.find( '.wona-test__label' ).text( data.playTest );
				}
			}

			if ( previewAudio === sound ) {
				previewAudio = null;
			}

			setStatus( ok ? data.played : data.playFailed );
		}

		sound.onended = function () {
			finish( true );
		};

		sound.onerror = function () {
			finish( false );
		};

		try {
			var promise = sound.play();
			if ( promise && typeof promise.catch === 'function' ) {
				promise.catch( function () {
					finish( false );
				} );
			}
		} catch ( error ) {
			finish( false );
		}

		/* Some browsers never fire ended for streams. Fall back when stopped. */
		window.setTimeout( function () {
			if ( ! finished && sound.paused ) {
				finish( true );
			}
		}, 3000 );
	}

	function syncSources() {
		var value = soundSelection();

		$( '.wona-source' ).each( function () {
			var selected = $( this ).find( 'input' ).val() === value;
			$( this ).toggleClass( 'is-selected', selected );
		} );

		$( '#wona-custom-row' ).prop( 'hidden', 'custom' !== value );
	}

	function refreshDesktop() {
		var enabled   = $( '#wona-desktop-toggle' ).is( ':checked' );
		var supported = 'Notification' in window;
		var state     = supported ? window.Notification.permission : 'unsupported';
		var message;

		if ( ! enabled ) {
			message = data.desktopOff || 'Desktop notifications are off.';
		} else if ( 'granted' === state ) {
			message = data.desktopOnTip || 'Desktop alerts are on.';
		} else if ( 'denied' === state ) {
			message = data.desktopDenied || 'Permission was denied.';
		} else if ( 'unsupported' === state ) {
			message = data.desktopUnsupported || 'This browser does not support desktop notifications.';
		} else {
			message = data.desktopOffTip || 'Allow browser permission to enable desktop alerts.';
		}

		setDesktopStatus( message );
		$( '#wona-desktop-allow' ).toggleClass( 'is-granted', 'granted' === state );
		$( '#wona-desktop-glance' )
			.text( enabled ? ( data.on || 'On' ) : ( data.off || 'Off' ) )
			.toggleClass( 'wona-glance__on', enabled )
			.toggleClass( 'wona-glance__off', ! enabled );
	}

	function isSecureNotificationContext() {
		if ( window.isSecureContext ) {
			return true;
		}

		var host = window.location.hostname;
		return host === 'localhost' || host === '127.0.0.1' || host === '[::1]';
	}

	function handlePermission( state ) {
		refreshDesktop();

		if ( 'granted' === state ) {
			setDesktopStatus( data.desktopGranted );
		} else if ( 'denied' === state ) {
			setDesktopStatus( data.desktopDenied );
		} else if ( 'unsupported' === state ) {
			setDesktopStatus( data.desktopUnsupported );
		}
	}

	function requestDesktopPermission( onGranted ) {
		if ( ! ( 'Notification' in window ) ) {
			handlePermission( 'unsupported' );
			return;
		}

		if ( ! isSecureNotificationContext() ) {
			setDesktopStatus( data.desktopInsecure || 'Desktop notifications require HTTPS (or localhost). Open this dashboard on a secure site to use them.' );
			return;
		}

		var done = false;

		function complete( state ) {
			if ( done ) {
				return;
			}
			done = true;
			handlePermission( state );

			if ( 'granted' === state && typeof onGranted === 'function' ) {
				onGranted();
			}
		}

		if ( 'granted' === window.Notification.permission ) {
			complete( 'granted' );
			return;
		}

		if ( 'denied' === window.Notification.permission ) {
			complete( 'denied' );
			return;
		}

		try {
			var result = window.Notification.requestPermission( function ( state ) {
				complete( state || window.Notification.permission || 'default' );
			} );

			if ( result && typeof result.then === 'function' ) {
				result.then( function ( state ) {
					complete( state || window.Notification.permission || 'default' );
				} ).catch( function () {
					complete( window.Notification.permission === 'denied' ? 'denied' : 'default' );
				} );
			}
		} catch ( error ) {
			complete( window.Notification.permission === 'denied' ? 'denied' : 'default' );
		}
	}

	function sendDesktopTest() {
		var title = data.desktopTitle || 'New WooCommerce order';
		var body  = data.desktopTestBody || 'Order #1288 from Ayesha Khan';
		var tag   = 'wona-desktop-test-' + Date.now();
		var full  = {
			body: body,
			tag: tag,
			silent: true
		};

		if ( data.siteIcon ) {
			full.icon = data.siteIcon;
		}

		var note = null;

		try {
			note = new window.Notification( title, full );
		} catch ( error ) {
			try {
				note = new window.Notification( title, { body: body, tag: tag } );
			} catch ( retryError ) {
				try {
					note = new window.Notification( title );
				} catch ( finalError ) {
					setDesktopStatus( data.desktopTestFailed || data.desktopUnsupported );
					return;
				}
			}
		}

		if ( ! note ) {
			setDesktopStatus( data.desktopTestFailed || data.desktopUnsupported );
			return;
		}

		note.onclick = function () {
			window.focus();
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
		}, 8000 );

		setDesktopStatus( data.desktopTestSent );
	}

	function testDesktop() {
		if ( ! $( '#wona-desktop-toggle' ).is( ':checked' ) ) {
			setDesktopStatus( data.desktopOffTip || 'Turn on the toggle and allow browser permission to enable desktop alerts.' );
			return;
		}

		if ( ! ( 'Notification' in window ) ) {
			setDesktopStatus( data.desktopUnsupported );
			return;
		}

		if ( ! isSecureNotificationContext() ) {
			setDesktopStatus( data.desktopInsecure || 'Desktop notifications require HTTPS (or localhost). Open this dashboard on a secure site to use them.' );
			return;
		}

		if ( 'denied' === window.Notification.permission ) {
			setDesktopStatus( data.desktopDenied );
			return;
		}

		if ( 'granted' !== window.Notification.permission ) {
			setDesktopStatus( data.desktopRequesting || 'Requesting browser permission…' );
			requestDesktopPermission( sendDesktopTest );
			return;
		}

		sendDesktopTest();
	}

	$( function () {

		/* Toggle labels. */
		$( '.wona-switch input' ).on( 'change', function () {
			$( this ).siblings( '.wona-switch__text' ).text( this.checked ? ( data.on || 'On' ) : ( data.off || 'Off' ) );
		} );

		/* Volume readout + filled track. */
		function updateVolume() {
			var value = $( '#wona_volume' ).val();
			$( '#wona_volume' ).css( '--wona-volume', value + '%' );
			$( '#wona-volume-value' ).text( value + '%' );
		}

		$( '#wona_volume' ).on( 'input change', updateVolume );
		updateVolume();

		/* Sound source cards + upload row. */
		$( 'input[name="wona_options[sound_selection]"]' ).on( 'change', syncSources );
		syncSources();

		/* Preview any built in tone, or the uploaded file. */
		$( '.wona-sound-preview' ).on( 'click', function ( event ) {
			event.preventDefault();
			event.stopPropagation();

			var $button = $( this );
			var key     = $button.data( 'preview' );
			var url     = data.soundUrls && data.soundUrls[ key ] ? data.soundUrls[ key ] : selectedSoundUrl();

			if ( 'custom' === key && ! String( $( '#wona_custom_sound_url' ).val() || '' ).trim() ) {
				url = data.defaultSoundUrl;
			}

			playAudio( url, $button.data( 'label' ) || key, $button );
		} );

		/* Media library: open, pick, validate, populate. */
		$( '#wona-upload-btn' ).on( 'click', function ( event ) {
			event.preventDefault();

			if ( ! window.wp || ! window.wp.media ) {
				setStatus( data.mediaMissing );
				return;
			}

			var frame = window.wp.media( {
				title: data.mediaTitle,
				button: { text: data.mediaButton },
				library: { type: 'audio' },
				multiple: false
			} );

			frame.on( 'select', function () {
				var attachment = frame.state().get( 'selection' ).first().toJSON();

				if ( ! /\.(mp3|wav)(?:[?#]|$)/i.test( attachment.url ) ) {
					window.alert( data.badType );
					return;
				}

				$( '#wona_custom_sound_url' ).val( attachment.url );
				$( '#wona_custom_sound_id' ).val( attachment.id || 0 );
				$( '#wona-sound-name' ).text( attachment.filename || attachment.url.split( '/' ).pop() );

				$( 'input[name="wona_options[sound_selection]"][value="custom"]' ).prop( 'checked', true ).trigger( 'change' );
				syncSources();
				setStatus( data.customSelected );
			} );

			frame.open();
		} );

		/* Remove: clear the file, fall back to the default tone, close the row. */
		$( '#wona-remove-btn' ).on( 'click', function ( event ) {
			event.preventDefault();

			stopPreview();
			$( '#wona_custom_sound_url, #wona_custom_sound_id' ).val( '' );
			$( '#wona-sound-name' ).text( data.defaultName || '' );
			$( 'input[name="wona_options[sound_selection]"][value="default"]' ).prop( 'checked', true ).trigger( 'change' );
			syncSources();
			setStatus( data.customRemoved );
		} );

		/* Desktop notifications. Permission is only requested from a real click. */
		$( '#wona-desktop-toggle' ).on( 'change', function () {
			if ( this.checked ) {
				requestDesktopPermission();
			} else {
				refreshDesktop();
			}
		} );

		$( '#wona-desktop-allow' ).on( 'click', function ( event ) {
			event.preventDefault();

			if ( ! $( '#wona-desktop-toggle' ).is( ':checked' ) ) {
				setDesktopStatus( data.desktopOffTip || 'Turn on the toggle and allow browser permission to enable desktop alerts.' );
				return;
			}

			requestDesktopPermission();
		} );

		$( '#wona-desktop-test' ).on( 'click', function ( event ) {
			event.preventDefault();
			testDesktop();
		} );

		refreshDesktop();

		/* Sample popup - useful for testing the close button immediately. */
		$( '#wona-preview-popup' ).on( 'click', function () {
			if ( typeof window.wonaPreview === 'function' ) {
				window.wonaPreview();
			} else {
				setStatus( data.previewMissing );
			}
		} );

		/* Main test sound button. */
		$( '#wona-test-sound' ).on( 'click', function ( event ) {
			event.preventDefault();
			playAudio( selectedSoundUrl(), soundSelection(), $( this ) );
		} );
	} );
} )( jQuery );
