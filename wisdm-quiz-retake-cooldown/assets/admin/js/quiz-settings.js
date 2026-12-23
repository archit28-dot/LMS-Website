(function ( window ) {
	'use strict';

	var message = window.WISDM_QRC_Admin && window.WISDM_QRC_Admin.cooldownValidationMessage;
	if ( ! message || ! window.fetch || window.__wisdmQuizCooldownFetchWrapped ) {
		return;
	}

	window.__wisdmQuizCooldownFetchWrapped = true;
	var originalFetch = window.fetch.bind( window );

	var hideQuizUpdated = function () {
		var docs = [ document ];
		document.querySelectorAll( 'iframe' ).forEach( function ( frame ) {
			try {
				if ( frame.contentDocument ) {
					docs.push( frame.contentDocument );
				}
			} catch ( error ) {}
		} );

		docs.forEach( function ( doc ) {
			doc.querySelectorAll( '.components-snackbar,.components-notice-list__notice,[role="status"],[aria-live="polite"]' ).forEach( function ( item ) {
				if ( /^Quiz Updated\b/.test( ( item.textContent || '' ).trim() ) ) {
					item.remove();
				}
			} );
		} );
	};

	var removeQuizUpdatedNotice = function () {
		if ( ! window.wp || ! window.wp.data ) {
			return;
		}

		var notices = window.wp.data.select( 'core/notices' );
		if ( ! notices || ! notices.getNotices ) {
			return;
		}

		notices.getNotices().forEach( function ( notice ) {
			if ( 'success' === notice.status && /^Quiz Updated\b/.test( ( notice.content || '' ).trim() ) ) {
				window.wp.data.dispatch( 'core/notices' ).removeNotice( notice.id );
			}
		} );
	};

	window.fetch = function ( input, init ) {
		var requestUrl = 'string' === typeof input ? input : ( input && input.url ) || '';
		var requestMethod = ( init && init.method ) || ( input && input.method ) || 'GET';

		return originalFetch( input, init ).then( function ( response ) {
			if ( 'POST' === requestMethod.toUpperCase() && 400 === response.status && requestUrl.indexOf( '/wp-admin/post.php' ) !== -1 && requestUrl.indexOf( 'meta-box-loader=1' ) !== -1 ) {
				try {
					if ( window.wp && window.wp.data ) {
						window.wp.data.dispatch( 'core/notices' ).createErrorNotice( message, { id: 'wisdm_quiz_cooldown_validation_error', isDismissible: true } );
					}
				} catch ( error ) {}

				if ( ! document.getElementById( 'wisdm-quiz-cooldown-error' ) ) {
					var notice = document.createElement( 'div' );
					notice.id = 'wisdm-quiz-cooldown-error';
					notice.className = 'notice notice-error is-dismissible';
					var text = document.createElement( 'p' );
					text.textContent = message;
					notice.appendChild( text );
					var target = document.querySelector( '#wpbody-content' ) || document.body;
					target.insertBefore( notice, target.firstChild );
				}

				hideQuizUpdated();
				removeQuizUpdatedNotice();
				if ( window.wp && window.wp.data ) {
					var unsubscribe = window.wp.data.subscribe( removeQuizUpdatedNotice );
					window.setTimeout( unsubscribe, 15000 );
				}
				var observer = new MutationObserver( hideQuizUpdated );
				observer.observe( document.body, { childList: true, subtree: true } );
				var interval = window.setInterval( hideQuizUpdated, 100 );
				window.setTimeout( function () {
					observer.disconnect();
					window.clearInterval( interval );
				}, 15000 );
			}

			return response;
		} );
	};
}( window ));
