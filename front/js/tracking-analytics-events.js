/*-
 * Author: Alin Marcu
 * Author URI: https://deconf.com
 * Copyright 2013 Alin Marcu
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

"use strict";

function aiwpSafeRegExp( pattern ) {
	try {
		return new RegExp( pattern, 'i' );
	} catch ( err ) {
		return null;
	}
}

function aiwp_send_event( category, action, label, extraParams ) {
	if ( typeof aiwpUAEventsData === 'undefined' || ! aiwpUAEventsData.options || ! aiwpUAEventsData.options[ 'global_site_tag' ] || typeof gtag !== 'function' ) {
		return;
	}
	var payload = {
		'event_category': category,
		'event_label': label
	};
	if ( extraParams && typeof extraParams === 'object' ) {
		for ( var k in extraParams ) {
			if ( Object.prototype.hasOwnProperty.call( extraParams, k ) && extraParams[ k ] !== '' && extraParams[ k ] !== null && typeof extraParams[ k ] !== 'undefined' ) {
				payload[ k ] = extraParams[ k ];
			}
		}
	}
	gtag( 'event', action, payload );
}

( function ( window, document ) {
	function onDomReady( fn ) {
		if ( document.readyState && document.readyState !== 'loading' ) {
			fn();
		} else if ( document.addEventListener ) {
			document.addEventListener( 'DOMContentLoaded', fn, false );
		} else if ( window.attachEvent ) {
			window.attachEvent( 'onload', fn );
		}
	}

	function findAnchorTarget( node ) {
		while ( node && node !== document ) {
			if ( node.nodeType === 1 && node.tagName && node.tagName.toLowerCase() === 'a' ) {
				return node;
			}
			node = node.parentNode;
		}
		return null;
	}

	function getCleanLinkText( el ) {
		var txt = ( typeof el.textContent === 'string' ) ? el.textContent : ( el.innerText || '' );
		txt = txt.replace( /\s+/g, ' ' ).replace( /^\s+|\s+$/g, '' );
		return ( txt.length > 100 ) ? txt.substring( 0, 100 ) : txt;
	}

	function initGranularScrollDepth() {
		var milestones = [ 25, 50, 75 ];
		var fired = {};
		var firedCount = 0;
		var timeout = null;
		var previous = 0;
		var supportsPassive = false;

		try {
			var optsTest = Object.defineProperty( {}, 'passive', {
				get: function () {
					supportsPassive = true;
					return true;
				}
			} );
			window.addEventListener( 'testAiwpPassive', null, optsTest );
			window.removeEventListener( 'testAiwpPassive', null, optsTest );
		} catch ( err ) {}

		var listenerOpts = supportsPassive ? { passive: true } : false;

		function getDocHeight() {
			var b = document.body || {};
			var h = document.documentElement || {};
			return Math.max( b.scrollHeight || 0, b.offsetHeight || 0, h.clientHeight || 0, h.scrollHeight || 0, h.offsetHeight || 0 );
		}

		function getWinHeight() {
			return window.innerHeight || ( document.documentElement && document.documentElement.clientHeight ) || 0;
		}

		function getScrollTop() {
			return window.pageYOffset || ( document.documentElement && document.documentElement.scrollTop ) || ( document.body && document.body.scrollTop ) || 0;
		}

		function unbind() {
			if ( timeout ) {
				clearTimeout( timeout );
				timeout = null;
			}
			if ( window.removeEventListener ) {
				window.removeEventListener( 'scroll', onScroll, listenerOpts );
			} else if ( window.detachEvent ) {
				window.detachEvent( 'onscroll', onScroll );
			}
		}

		function checkScroll() {
			var docHeight = getDocHeight();
			if ( docHeight <= 0 ) {
				return;
			}
			var scrollDistance = getScrollTop() + getWinHeight();
			for ( var i = 0; i < milestones.length; i++ ) {
				var pct = milestones[ i ];
				if ( ! fired[ pct ] && scrollDistance >= Math.floor( docHeight * ( pct / 100 ) ) ) {
					fired[ pct ] = true;
					firedCount++;
					aiwp_send_event( 'Scroll Depth', 'scroll', pct + '%', {
						'percent_scrolled': pct
					} );
				}
			}
			if ( firedCount >= milestones.length ) {
				unbind();
			}
		}

		function onScroll() {
			var now = ( new Date() ).getTime();
			if ( ! previous ) {
				previous = now;
			}
			var remaining = 500 - ( now - previous );
			if ( remaining <= 0 ) {
				if ( timeout ) {
					clearTimeout( timeout );
					timeout = null;
				}
				previous = now;
				checkScroll();
			} else if ( ! timeout ) {
				timeout = setTimeout( function () {
					previous = ( new Date() ).getTime();
					timeout = null;
					checkScroll();
				}, remaining );
			}
		}

		if ( window.addEventListener ) {
			window.addEventListener( 'scroll', onScroll, listenerOpts );
		} else if ( window.attachEvent ) {
			window.attachEvent( 'onscroll', onScroll );
		}
	}

	onDomReady( function () {
		var opts = ( typeof aiwpUAEventsData !== 'undefined' && aiwpUAEventsData.options ) ? aiwpUAEventsData.options : null;
		if ( ! opts ) {
			return;
		}

		var affReg = ( opts[ 'event_affiliates' ] && opts[ 'aff_tracking' ] )
			? aiwpSafeRegExp( '(' + opts[ 'event_affiliates' ] + ')' )
			: null;

		var rootDomain = opts[ 'root_domain' ] || '';

		function handleDocumentClick( ev ) {
			var e = ev || window.event;
			var el = findAnchorTarget( e.target || e.srcElement );
			if ( ! el ) {
				return;
			}

			var href = ( typeof el.href === 'string' ) ? el.href : '';
			var rawHref = el.getAttribute( 'href' ) || '';
			if ( ! href && ! rawHref ) {
				return;
			}

			var linkMeta = {
				'link_url': href || rawHref,
				'link_text': getCleanLinkText( el )
			};

			if ( opts[ 'event_tracking' ] ) {
				if ( /^mailto:/i.test( rawHref ) ) {
					aiwp_send_event(
						el.getAttribute( 'data-vars-ga-category' ) || 'email',
						el.getAttribute( 'data-vars-ga-action' ) || 'email_click',
						el.getAttribute( 'data-vars-ga-label' ) || rawHref,
						linkMeta
					);
					return;
				}
				if ( /^tel:/i.test( rawHref ) ) {
					aiwp_send_event(
						el.getAttribute( 'data-vars-ga-category' ) || 'telephone',
						el.getAttribute( 'data-vars-ga-action' ) || 'tel_click',
						el.getAttribute( 'data-vars-ga-label' ) || rawHref,
						linkMeta
					);
					return;
				}
			}

			if ( affReg && href && href.match( affReg ) ) {
				aiwp_send_event(
					el.getAttribute( 'data-vars-ga-category' ) || 'affiliates',
					el.getAttribute( 'data-vars-ga-action' ) || 'affiliate_click',
					el.getAttribute( 'data-vars-ga-label' ) || href,
					linkMeta
				);
			}

			var linkHost = ( typeof el.hostname === 'string' ) ? el.hostname.toLowerCase().replace( /^\.|\.$/g, '' ) : '';
			var curHost = ( window.location && window.location.hostname ) ? window.location.hostname.toLowerCase() : '';
			var cleanRoot = rootDomain.toLowerCase().replace( /^\.|\.$/g, '' );
			var isSameDomainHash = ( ! linkHost && rawHref.indexOf( '://' ) === -1 ) ||
				( curHost && linkHost === curHost ) ||
				( cleanRoot && ( linkHost === cleanRoot || ( linkHost.length > cleanRoot.length && linkHost.slice( -( cleanRoot.length + 1 ) ) === '.' + cleanRoot ) ) );

			if ( opts[ 'hash_tracking' ] && el.hash && el.hash.length > 1 && isSameDomainHash ) {
				aiwp_send_event(
					el.getAttribute( 'data-vars-ga-category' ) || 'hashmark',
					el.getAttribute( 'data-vars-ga-action' ) || 'hash_click',
					el.getAttribute( 'data-vars-ga-label' ) || href,
					linkMeta
				);
			}
		}

		if ( opts[ 'event_tracking' ] || affReg || ( rootDomain && opts[ 'hash_tracking' ] ) ) {
			if ( document.addEventListener ) {
				document.addEventListener( 'click', handleDocumentClick, false );
			} else if ( document.attachEvent ) {
				document.attachEvent( 'onclick', handleDocumentClick );
			}
		}

		if ( opts[ 'ga_pagescrolldepth_tracking' ] ) {
			initGranularScrollDepth();
		}
	} );
} )( window, document );
