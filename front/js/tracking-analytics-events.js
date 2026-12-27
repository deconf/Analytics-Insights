/*-
 * Author: Alin Marcu
 * Author URI: https://deconf.com
 * Copyright 2013 Alin Marcu
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

"use strict";

var aiwpRedirectLink;
var aiwpRedirectCalled = false;
var aiwpDefaultPrevented = false;

function aiwpSafeRegExp( pattern ) {
	try {
		return new RegExp( pattern, 'i' );
	} catch ( err ) {
		return null;
	}
}

function aiwpRedirect() {
	if ( aiwpRedirectCalled ) {
		return;
	}
	aiwpRedirectCalled = true;
	if ( aiwpDefaultPrevented === false ) {
		if ( typeof aiwpRedirectLink === 'string' && ( /^https?:\/\//i.test( aiwpRedirectLink ) || /^\/(?!\/)/.test( aiwpRedirectLink ) ) ) {
			document.location.href = aiwpRedirectLink;
		}
	} else {
		aiwpDefaultPrevented = false;
	}
}

function aiwp_send_event( category, action, label, withCallBack ) {
	if ( aiwpUAEventsData.options[ 'global_site_tag' ] && typeof gtag === 'function' ) {
		var payload = {
			'event_category': category,
			'event_label': label
		};
		if ( aiwpUAEventsData.options[ 'event_bouncerate' ] ) {
			payload.non_interaction = 1;
		}
		if ( withCallBack ) {
			payload.event_callback = aiwpRedirect;
		}
		gtag( 'event', action, payload );
	}
}

( function () {
	function onDomReady( fn ) {
		if ( document.readyState && document.readyState !== 'loading' ) {
			fn();
		} else if ( document.addEventListener ) {
			document.addEventListener( 'DOMContentLoaded', fn, false );
		} else if ( window.attachEvent ) {
			window.attachEvent( 'onload', fn );
		}
	}

	function findTrackedTarget( node ) {
		while ( node && node !== document ) {
			if ( node.nodeType === 1 && node.tagName ) {
				var t = node.tagName.toLowerCase();
				if ( t === 'a' ) {
					return node;
				}
				if ( ( t === 'input' || t === 'button' ) && ( node.getAttribute( 'type' ) || node.type || '' ).toLowerCase() === 'submit' ) {
					return node;
				}
			}
			node = node.parentNode;
		}
		return null;
	}

	onDomReady( function () {
		var opts = ( typeof aiwpUAEventsData !== 'undefined' && aiwpUAEventsData.options ) ? aiwpUAEventsData.options : null;
		if ( ! opts ) {
			return;
		}

		var downloadsReg = opts[ 'event_downloads' ]
			? aiwpSafeRegExp( '.*\\.(' + opts[ 'event_downloads' ] + ')(\\?.*)?$' )
			: null;

		var affReg = ( opts[ 'event_affiliates' ] && opts[ 'aff_tracking' ] )
			? aiwpSafeRegExp( '(' + opts[ 'event_affiliates' ] + ')' )
			: null;

		var rootDomain = opts[ 'root_domain' ] || '';

		function preparePrecisionRedirect( el, ev ) {
			aiwpRedirectCalled = false;
			aiwpRedirectLink = el.href;
			if ( el.target !== '_blank' && opts[ 'event_precision' ] ) {
				if ( ev.defaultPrevented || ev.returnValue === false ) {
					aiwpDefaultPrevented = true;
					aiwpRedirectCalled = false;
				}
				return true;
			}
			aiwpRedirectCalled = true;
			aiwpDefaultPrevented = false;
			return false;
		}

		function handleDocumentClick( ev ) {
			var e = ev || window.event;
			var el = findTrackedTarget( e.target || e.srcElement );
			if ( ! el ) {
				return;
			}
			var tag = ( el.tagName || '' ).toLowerCase();

			if ( tag === 'input' || tag === 'button' ) {
				if ( opts[ 'event_formsubmit' ] ) {
					var fCat = el.getAttribute( 'data-vars-ga-category' ) || 'form';
					var fAct = el.getAttribute( 'data-vars-ga-action' ) || 'submit';
					var fLbl = el.getAttribute( 'data-vars-ga-label' ) || el.name || el.value;
					aiwp_send_event( fCat, fAct, fLbl, false );
				}
				return;
			}

			var href = ( typeof el.href === 'string' ) ? el.href : '';
			var rawHref = el.getAttribute( 'href' ) || '';
			if ( ! href && ! rawHref ) {
				return;
			}

			var delayRedirect = false;
			var isDownload = Boolean( downloadsReg && href && href.match( downloadsReg ) );

			if ( opts[ 'event_tracking' ] ) {
				if ( isDownload ) {
					aiwp_send_event(
						el.getAttribute( 'data-vars-ga-category' ) || 'download',
						el.getAttribute( 'data-vars-ga-action' ) || 'click',
						el.getAttribute( 'data-vars-ga-label' ) || href,
						false
					);
				}
				if ( /^mailto/i.test( rawHref ) ) {
					aiwp_send_event(
						el.getAttribute( 'data-vars-ga-category' ) || 'email',
						el.getAttribute( 'data-vars-ga-action' ) || 'send',
						el.getAttribute( 'data-vars-ga-label' ) || href,
						false
					);
				}
				if ( /^tel/i.test( rawHref ) ) {
					aiwp_send_event(
						el.getAttribute( 'data-vars-ga-category' ) || 'telephone',
						el.getAttribute( 'data-vars-ga-action' ) || 'call',
						el.getAttribute( 'data-vars-ga-label' ) || href,
						false
					);
				}
				if ( rootDomain && /^http/i.test( rawHref ) && ! isDownload && href.indexOf( rootDomain ) === -1 && href.indexOf( '://' ) > -1 ) {
					var useOutboundCb = preparePrecisionRedirect( el, e );
					aiwp_send_event(
						el.getAttribute( 'data-vars-ga-category' ) || 'outbound',
						el.getAttribute( 'data-vars-ga-action' ) || 'click',
						el.getAttribute( 'data-vars-ga-label' ) || href,
						useOutboundCb
					);
					if ( useOutboundCb ) {
						delayRedirect = true;
					}
				}
			}

			if ( affReg && href.match( affReg ) ) {
				var useAffCb = preparePrecisionRedirect( el, e );
				aiwp_send_event(
					el.getAttribute( 'data-vars-ga-category' ) || 'affiliates',
					el.getAttribute( 'data-vars-ga-action' ) || 'click',
					el.getAttribute( 'data-vars-ga-label' ) || href,
					useAffCb
				);
				if ( useAffCb ) {
					delayRedirect = true;
				}
			}

			if ( rootDomain && opts[ 'hash_tracking' ] && el.hash && ( href.indexOf( rootDomain ) !== -1 || href.indexOf( '://' ) === -1 ) ) {
				aiwp_send_event(
					el.getAttribute( 'data-vars-ga-category' ) || 'hashmark',
					el.getAttribute( 'data-vars-ga-action' ) || 'click',
					el.getAttribute( 'data-vars-ga-label' ) || href,
					false
				);
			}

			if ( delayRedirect ) {
				if ( e.preventDefault ) {
					e.preventDefault();
				} else {
					e.returnValue = false;
				}
				setTimeout( aiwpRedirect, opts[ 'event_timeout' ] );
			}
		}

		if ( opts[ 'event_tracking' ] || affReg || ( rootDomain && opts[ 'hash_tracking' ] ) || opts[ 'event_formsubmit' ] ) {
			if ( document.addEventListener ) {
				document.addEventListener( 'click', handleDocumentClick, false );
			} else if ( document.attachEvent ) {
				document.attachEvent( 'onclick', handleDocumentClick );
			}
		}

		var scrollFn = window.aiwpScrollDepth || ( window.jQuery && window.jQuery.scrollDepth );
		if ( opts[ 'ga_pagescrolldepth_tracking' ] && typeof scrollFn === 'function' ) {
			scrollFn( {
				percentage: true,
				userTiming: false,
				pixelDepth: false,
				gtmOverride: true,
				nonInteraction: true
			} );
		}
	} );
} )();
