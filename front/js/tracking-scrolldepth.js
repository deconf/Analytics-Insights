/*-
 * Author: Alin Marcu
 * Author URI: https://deconf.com
 * Copyright 2013 Alin Marcu
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Based on Scroll Depth by Rob Flaherty (MIT/GPL).
 */

"use strict";

( function ( window, document ) {
	var defaults = {
		minHeight: 0,
		elements: [],
		percentage: true,
		userTiming: false,
		pixelDepth: false,
		nonInteraction: true,
		gtmOverride: false,
		dataLayer: "dataLayer"
	};

	var cache = [];
	var scrollEventBound = false;
	var lastPixelDepth = 0;
	var activeScrollHandler = null;
	var supportsPassive = false;

	try {
		var optsTest = Object.defineProperty( {}, "passive", {
			get: function () {
				supportsPassive = true;
				return true;
			}
		} );
		window.addEventListener( "testAiwpPassive", null, optsTest );
		window.removeEventListener( "testAiwpPassive", null, optsTest );
	} catch ( err ) {}

	function extendObj( base, extra ) {
		var out = {};
		var k;
		for ( k in base ) {
			if ( Object.prototype.hasOwnProperty.call( base, k ) ) {
				out[ k ] = base[ k ];
			}
		}
		if ( extra && typeof extra === "object" ) {
			for ( k in extra ) {
				if ( Object.prototype.hasOwnProperty.call( extra, k ) ) {
					out[ k ] = extra[ k ];
				}
			}
		}
		return out;
	}

	function inList( item, arr ) {
		for ( var i = 0; i < arr.length; i++ ) {
			if ( arr[ i ] === item ) {
				return i;
			}
		}
		return -1;
	}

	function getDocHeight() {
		var body = document.body || {};
		var html = document.documentElement || {};
		return Math.max(
			body.scrollHeight || 0,
			body.offsetHeight || 0,
			html.clientHeight || 0,
			html.scrollHeight || 0,
			html.offsetHeight || 0
		);
	}

	function getWinHeight() {
		return window.innerHeight || ( document.documentElement && document.documentElement.clientHeight ) || 0;
	}

	function getScrollTop() {
		return window.pageYOffset || ( document.documentElement && document.documentElement.scrollTop ) || ( document.body && document.body.scrollTop ) || 0;
	}

	function getElemTop( selector ) {
		if ( ! selector ) {
			return null;
		}
		var node = ( typeof selector === "string" ) ? ( document.querySelector ? document.querySelector( selector ) : null ) : selector;
		if ( ! node || ! node.getBoundingClientRect ) {
			return null;
		}
		return node.getBoundingClientRect().top + getScrollTop();
	}

	function throttle( func, wait ) {
		var timeout = null;
		var previous = 0;
		return function () {
			var now = ( new Date() ).getTime();
			if ( ! previous ) {
				previous = now;
			}
			var remaining = wait - ( now - previous );
			var ctx = this;
			var args = arguments;
			if ( remaining <= 0 ) {
				if ( timeout ) {
					clearTimeout( timeout );
					timeout = null;
				}
				previous = now;
				func.apply( ctx, args );
			} else if ( ! timeout ) {
				timeout = setTimeout( function () {
					previous = ( new Date() ).getTime();
					timeout = null;
					func.apply( ctx, args );
				}, remaining );
			}
		};
	}

	function unbindScroll() {
		if ( ! activeScrollHandler ) {
			return;
		}
		if ( window.removeEventListener ) {
			window.removeEventListener( "scroll", activeScrollHandler, supportsPassive ? { passive: true } : false );
		} else if ( window.detachEvent ) {
			window.detachEvent( "onscroll", activeScrollHandler );
		}
		activeScrollHandler = null;
		scrollEventBound = false;
	}

	function aiwpScrollDepth( userOpts ) {
		var startTime = ( new Date() ).getTime();
		var options = extendObj( defaults, userOpts );
		options.elements = ( Object.prototype.toString.call( options.elements ) === "[object Array]" ) ? options.elements.slice( 0 ) : [];

		if ( getDocHeight() < options.minHeight ) {
			return;
		}

		var standardEventHandler = null;
		if ( typeof options.eventHandler === "function" ) {
			standardEventHandler = options.eventHandler;
		} else if ( typeof window[ options.dataLayer ] !== "undefined" && typeof window[ options.dataLayer ].push === "function" && ! options.gtmOverride ) {
			standardEventHandler = function ( data ) {
				window[ options.dataLayer ].push( data );
			};
		}

		function rounded( dist ) {
			return ( Math.floor( dist / 250 ) * 250 ).toString();
		}

		function sendEvent( action, label, scrollDistance, timing ) {
			if ( standardEventHandler ) {
				standardEventHandler( {
					"event": "ScrollDistance",
					"eventCategory": "Scroll Depth",
					"eventAction": action,
					"eventLabel": label,
					"eventValue": 1,
					"eventNonInteraction": options.nonInteraction
				} );
				if ( options.pixelDepth && arguments.length > 2 && scrollDistance > lastPixelDepth ) {
					lastPixelDepth = scrollDistance;
					standardEventHandler( {
						"event": "ScrollDistance",
						"eventCategory": "Scroll Depth",
						"eventAction": "Pixel Depth",
						"eventLabel": rounded( scrollDistance ),
						"eventValue": 1,
						"eventNonInteraction": options.nonInteraction
					} );
				}
				if ( options.userTiming && arguments.length > 3 ) {
					standardEventHandler( {
						"event": "ScrollTiming",
						"eventCategory": "Scroll Depth",
						"eventAction": action,
						"eventLabel": label,
						"eventTiming": timing
					} );
				}
			} else if ( typeof window.gtag === "function" ) {
				window.gtag( "event", action, {
					"event_category": "Scroll Depth",
					"event_label": label,
					"non_interaction": options.nonInteraction
				} );
			}
		}

		function calculateMarks( docHeight ) {
			return [
				[ "25%", parseInt( docHeight * 0.25, 10 ) ],
				[ "50%", parseInt( docHeight * 0.50, 10 ) ],
				[ "75%", parseInt( docHeight * 0.75, 10 ) ],
				[ "100%", docHeight - 5 ]
			];
		}

		function checkMarks( marks, scrollDistance, timing ) {
			for ( var i = 0; i < marks.length; i++ ) {
				var key = marks[ i ][ 0 ];
				var val = marks[ i ][ 1 ];
				if ( inList( key, cache ) === -1 && scrollDistance >= val ) {
					sendEvent( "Percentage", key, scrollDistance, timing );
					cache.push( key );
				}
			}
		}

		function checkElements( elems, scrollDistance, timing ) {
			for ( var i = 0; i < elems.length; i++ ) {
				var elem = elems[ i ];
				if ( inList( elem, cache ) === -1 ) {
					var topPos = getElemTop( elem );
					if ( topPos !== null && scrollDistance >= topPos ) {
						sendEvent( "Elements", String( elem ), scrollDistance, timing );
						cache.push( elem );
					}
				}
			}
		}

		function bindScrollDepth() {
			unbindScroll();
			scrollEventBound = true;
			activeScrollHandler = throttle( function () {
				var docHeight = getDocHeight();
				var scrollDistance = getScrollTop() + getWinHeight();
				var marks = calculateMarks( docHeight );
				var timing = ( new Date() ).getTime() - startTime;

				if ( cache.length >= options.elements.length + ( options.percentage ? 4 : 0 ) ) {
					unbindScroll();
					return;
				}
				if ( options.elements && options.elements.length ) {
					checkElements( options.elements, scrollDistance, timing );
				}
				if ( options.percentage ) {
					checkMarks( marks, scrollDistance, timing );
				}
			}, 500 );

			if ( window.addEventListener ) {
				window.addEventListener( "scroll", activeScrollHandler, supportsPassive ? { passive: true } : false );
			} else if ( window.attachEvent ) {
				window.attachEvent( "onscroll", activeScrollHandler );
			}
		}

		aiwpScrollDepth.reset = function () {
			cache = [];
			lastPixelDepth = 0;
			bindScrollDepth();
		};

		aiwpScrollDepth.addElements = function ( elems ) {
			if ( ! elems || Object.prototype.toString.call( elems ) !== "[object Array]" ) {
				return;
			}
			for ( var i = 0; i < elems.length; i++ ) {
				if ( inList( elems[ i ], options.elements ) === -1 ) {
					options.elements.push( elems[ i ] );
				}
			}
			if ( ! scrollEventBound ) {
				bindScrollDepth();
			}
		};

		aiwpScrollDepth.removeElements = function ( elems ) {
			if ( ! elems || Object.prototype.toString.call( elems ) !== "[object Array]" ) {
				return;
			}
			for ( var i = 0; i < elems.length; i++ ) {
				var idxEl = inList( elems[ i ], options.elements );
				if ( idxEl !== -1 ) {
					options.elements.splice( idxEl, 1 );
				}
				var idxCache = inList( elems[ i ], cache );
				if ( idxCache !== -1 ) {
					cache.splice( idxCache, 1 );
				}
			}
		};

		bindScrollDepth();
	}

	window.aiwpScrollDepth = aiwpScrollDepth;
	if ( window.jQuery ) {
		window.jQuery.scrollDepth = aiwpScrollDepth;
	}
} )( window, document );
