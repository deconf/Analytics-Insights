/*-
 * Author: Alin Marcu
 * Author URI: https://deconf.com
 * Copyright 2013 Alin Marcu
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

"use strict";

if ( ! Array.isArray ) {
	Array.isArray = function ( arg ) {
		return Object.prototype.toString.call( arg ) === "[object Array]";
	};
}

( function () {
	var chartsReady = false;
	var chartsLoading = false;
	var chartQueue = [];
	var redrawCallbacks = {};
	var resizeTimer = null;
	var memWidgetCache = {};

	function onEvent( target, evtName, handler ) {
		if ( ! target ) {
			return;
		}
		if ( target.addEventListener ) {
			target.addEventListener( evtName, handler, false );
		} else if ( target.attachEvent ) {
			target.attachEvent( "on" + evtName, handler );
		}
	}

	function onDomReady( fn ) {
		if ( document.readyState && document.readyState !== "loading" ) {
			fn();
		} else if ( document.addEventListener ) {
			document.addEventListener( "DOMContentLoaded", fn, false );
		} else {
			onEvent( window, "load", fn );
		}
	}

	function addClass( el, cls ) {
		if ( ! el ) {
			return;
		}
		if ( el.classList ) {
			el.classList.add( cls );
		} else if ( ( " " + el.className + " " ).indexOf( " " + cls + " " ) === -1 ) {
			el.className = ( el.className ? el.className + " " : "" ) + cls;
		}
	}

	function removeClass( el, cls ) {
		if ( ! el ) {
			return;
		}
		if ( el.classList ) {
			el.classList.remove( cls );
		} else if ( el.className ) {
			el.className = ( " " + el.className + " " ).replace( new RegExp( " " + cls + " ", "g" ), " " ).replace( /^\s+|\s+$/g, "" );
		}
	}

	function setText( el, txt ) {
		if ( ! el ) {
			return;
		}
		if ( typeof el.textContent !== "undefined" ) {
			el.textContent = txt;
		} else {
			el.innerText = txt;
		}
	}

	function postFormAjax( url, params, onSuccess, onError ) {
		var pairs = [];
		for ( var key in params ) {
			if ( Object.prototype.hasOwnProperty.call( params, key ) ) {
				pairs.push( encodeURIComponent( key ) + "=" + encodeURIComponent( String( params[ key ] ) ) );
			}
		}
		var xhr = new XMLHttpRequest();
		xhr.open( "POST", url, true );
		xhr.setRequestHeader( "Content-Type", "application/x-www-form-urlencoded; charset=UTF-8" );
		xhr.onreadystatechange = function () {
			if ( xhr.readyState !== 4 ) {
				return;
			}
			if ( xhr.status >= 200 && xhr.status < 300 ) {
				var raw = xhr.responseText || "";
				var parsed = raw;
				try {
					parsed = JSON.parse( raw );
				} catch ( err ) {
					parsed = raw.replace( /^\s+|\s+$/g, "" );
				}
				onSuccess( parsed );
			} else {
				onError();
			}
		};
		xhr.onerror = function () {
			onError();
		};
		xhr.send( pairs.join( "&" ) );
	}

	function flushCharts() {
		chartsReady = true;
		chartsLoading = false;
		while ( chartQueue.length ) {
			( chartQueue.shift() )();
		}
	}

	function initCoreChartPackage() {
		if ( typeof google !== "undefined" && google.visualization && google.visualization.AreaChart ) {
			flushCharts();
			return;
		}
		try {
			var loadPromise = google.charts.load( "current", { "packages": [ "corechart" ] } );
			if ( loadPromise && typeof loadPromise.then === "function" ) {
				loadPromise.then( flushCharts, function () {
					if ( typeof google !== "undefined" && google.visualization && google.visualization.AreaChart ) {
						flushCharts();
					} else {
						chartsLoading = false;
					}
				} );
			}
			google.charts.setOnLoadCallback( flushCharts );
		} catch ( err ) {
			try {
				if ( typeof google !== "undefined" && google.visualization && google.visualization.AreaChart ) {
					flushCharts();
				} else if ( typeof google !== "undefined" && google.charts && typeof google.charts.setOnLoadCallback === "function" ) {
					google.charts.setOnLoadCallback( flushCharts );
				} else {
					chartsLoading = false;
				}
			} catch ( innerErr ) {
				chartsLoading = false;
			}
		}
	}

	function findExistingChartsScript() {
		var scripts = document.getElementsByTagName( "script" );
		for ( var i = 0; i < scripts.length; i++ ) {
			var src = scripts[ i ].getAttribute( "src" ) || scripts[ i ].src || "";
			if ( src && src.indexOf( "gstatic.com/charts/loader.js" ) !== -1 ) {
				return scripts[ i ];
			}
		}
		return null;
	}

	function whenCoreChartReady( fn ) {
		if ( chartsReady || ( typeof google !== "undefined" && google.visualization && google.visualization.AreaChart ) ) {
			chartsReady = true;
			fn();
			return;
		}
		chartQueue.push( fn );
		if ( chartsLoading ) {
			return;
		}
		if ( typeof google !== "undefined" && google.charts ) {
			chartsLoading = true;
			initCoreChartPackage();
			return;
		}
		var existingScript = findExistingChartsScript();
		chartsLoading = true;
		if ( existingScript ) {
			var ticks = 0;
			var poll = setInterval( function () {
				ticks++;
				if ( chartsReady ) {
					clearInterval( poll );
					return;
				}
				if ( typeof google !== "undefined" && google.charts ) {
					clearInterval( poll );
					initCoreChartPackage();
				} else if ( ticks >= 100 ) {
					clearInterval( poll );
					chartsLoading = false;
				}
			}, 100 );
			if ( existingScript.addEventListener ) {
				existingScript.addEventListener( "load", function () {
					clearInterval( poll );
					if ( typeof google !== "undefined" && google.charts ) {
						initCoreChartPackage();
					}
				} );
			}
			return;
		}
		var s = document.createElement( "script" );
		s.type = "text/javascript";
		s.async = true;
		s.src = "https://www.gstatic.com/charts/loader.js";
		s.onload = function () {
			if ( typeof google !== "undefined" && google.charts ) {
				initCoreChartPackage();
			} else {
				chartsLoading = false;
			}
		};
		s.onerror = function () {
			chartsLoading = false;
		};
		( document.head || document.getElementsByTagName( "head" )[ 0 ] || document.body ).appendChild( s );
	}

	function getNowSec() {
		return Math.floor( ( new Date() ).getTime() / 1000 );
	}

	function computeWidgetTtl( timeshift ) {
		var ga4Local = getNowSec() + ( parseInt( timeshift, 10 ) || 0 );
		var toMidnight = 86400 - ( ( ( ga4Local % 86400 ) + 86400 ) % 86400 );
		if ( toMidnight < 60 ) {
			toMidnight = 60;
		}
		return ( toMidnight > 21600 ) ? 21600 : toMidnight;
	}

	function widgetCacheGet( key ) {
		var nowUtc = getNowSec();
		var mem = memWidgetCache[ key ];
		if ( mem ) {
			if ( mem.e > nowUtc && Array.isArray( mem.d ) ) {
				return mem.d;
			}
			delete memWidgetCache[ key ];
		}
		try {
			if ( window.localStorage ) {
				var raw = window.localStorage.getItem( key );
				if ( raw ) {
					var parsed = JSON.parse( raw );
					if ( parsed && parsed.e > nowUtc && Array.isArray( parsed.d ) ) {
						memWidgetCache[ key ] = parsed;
						return parsed.d;
					}
					window.localStorage.removeItem( key );
				}
			}
		} catch ( err ) {}
		return null;
	}

	function widgetCacheSet( key, cacheVer, response, timeshift, displayMode ) {
		if ( ! Array.isArray( response ) ) {
			return;
		}
		if ( displayMode !== "3" && ( ! Array.isArray( response[ 0 ] ) || response[ 0 ].length <= 1 ) ) {
			return;
		}
		var isAllZero = true;
		if ( Array.isArray( response[ 0 ] ) && response[ 0 ].length > 1 ) {
			for ( var zi = 1; zi < response[ 0 ].length; zi++ ) {
				if ( ( parseFloat( response[ 0 ][ zi ][ 1 ] ) || 0 ) > 0 ) {
					isAllZero = false;
					break;
				}
			}
		} else {
			var totNum = parseFloat( String( response[ 1 ] || "0" ).replace( /[^0-9.-]/g, "" ) ) || 0;
			isAllZero = ( totNum <= 0 );
		}
		var nowUtc = getNowSec();
		var ttl = computeWidgetTtl( timeshift );
		if ( isAllZero && ttl > 300 ) {
			ttl = 300;
		}
		var payload = {
			e: nowUtc + ttl,
			t: nowUtc,
			d: response
		};
		memWidgetCache[ key ] = payload;
		try {
			if ( window.localStorage ) {
				var verPrefix = "aiwp_fw_" + cacheVer + "|";
				var toRemove = [];
				var validEntries = [];
				var i, k, itemRaw, itemObj;
				for ( i = 0; i < window.localStorage.length; i++ ) {
					k = window.localStorage.key( i );
					if ( k && k.indexOf( "aiwp_fw_" ) === 0 && k !== key ) {
						if ( k.indexOf( verPrefix ) !== 0 ) {
							toRemove.push( k );
						} else {
							itemRaw = window.localStorage.getItem( k );
							itemObj = itemRaw ? JSON.parse( itemRaw ) : null;
							if ( ! itemObj || ! itemObj.e || itemObj.e <= nowUtc ) {
								toRemove.push( k );
							} else {
								validEntries.push( { k: k, t: itemObj.t || 0 } );
							}
						}
					}
				}
				for ( i = 0; i < toRemove.length; i++ ) {
					window.localStorage.removeItem( toRemove[ i ] );
				}
				if ( validEntries.length >= 10 ) {
					validEntries.sort( function ( a, b ) {
						return a.t - b.t;
					} );
					while ( validEntries.length >= 10 ) {
						window.localStorage.removeItem( validEntries.shift().k );
					}
				}
				window.localStorage.setItem( key, JSON.stringify( payload ) );
			}
		} catch ( err ) {}
	}

	function monotoneCubicPath( pts ) {
		var n = pts.length, i, dx = [], dy = [], m = [], tangents = [], d = [];
		if ( n < 2 ) {
			return null;
		}
		if ( n === 2 ) {
			return "M" + pts[ 0 ][ 0 ].toFixed( 2 ) + "," + pts[ 0 ][ 1 ].toFixed( 2 ) + " L" + pts[ 1 ][ 0 ].toFixed( 2 ) + "," + pts[ 1 ][ 1 ].toFixed( 2 );
		}
		for ( i = 0; i < n - 1; i++ ) {
			var dxi = pts[ i + 1 ][ 0 ] - pts[ i ][ 0 ];
			if ( dxi <= 0 ) {
				return null;
			}
			var dyi = pts[ i + 1 ][ 1 ] - pts[ i ][ 1 ];
			dx.push( dxi );
			dy.push( dyi );
			m.push( dyi / dxi );
		}
		tangents.push( m[ 0 ] );
		for ( i = 1; i < n - 1; i++ ) {
			if ( m[ i - 1 ] * m[ i ] <= 0 ) {
				tangents.push( 0 );
			} else {
				var w1 = 2 * dx[ i ] + dx[ i - 1 ], w2 = dx[ i ] + 2 * dx[ i - 1 ];
				tangents.push( ( w1 + w2 ) / ( w1 / m[ i - 1 ] + w2 / m[ i ] ) );
			}
		}
		tangents.push( m[ n - 2 ] );
		for ( i = 0; i < n - 1; i++ ) {
			if ( m[ i ] === 0 ) {
				tangents[ i ] = 0;
				tangents[ i + 1 ] = 0;
			} else {
				var alpha = tangents[ i ] / m[ i ], beta = tangents[ i + 1 ] / m[ i ], s = alpha * alpha + beta * beta;
				if ( s > 9 ) {
					var tau = 3 / Math.sqrt( s );
					tangents[ i ] = tau * alpha * m[ i ];
					tangents[ i + 1 ] = tau * beta * m[ i ];
				}
			}
		}
		d.push( "M" + pts[ 0 ][ 0 ].toFixed( 2 ) + "," + pts[ 0 ][ 1 ].toFixed( 2 ) );
		for ( i = 0; i < n - 1; i++ ) {
			var h = dx[ i ] / 3;
			d.push(
				"C" + ( pts[ i ][ 0 ] + h ).toFixed( 2 ) + "," + ( pts[ i ][ 1 ] + tangents[ i ] * h ).toFixed( 2 ) +
				" " + ( pts[ i + 1 ][ 0 ] - h ).toFixed( 2 ) + "," + ( pts[ i + 1 ][ 1 ] - tangents[ i + 1 ] * h ).toFixed( 2 ) +
				" " + pts[ i + 1 ][ 0 ].toFixed( 2 ) + "," + pts[ i + 1 ][ 1 ].toFixed( 2 )
			);
		}
		return d.join( " " );
	}

	function enhanceAreaChart( containerId, mainColor ) {
		var container = document.getElementById( containerId );
		if ( ! container ) {
			return;
		}
		var svg = container.getElementsByTagName( "svg" )[ 0 ];
		if ( ! svg ) {
			return;
		}
		var ns = "http://www.w3.org/2000/svg";
		var defs = svg.getElementsByTagName( "defs" )[ 0 ];
		if ( ! defs ) {
			defs = document.createElementNS( ns, "defs" );
			svg.insertBefore( defs, svg.firstChild );
		}
		var gradId = "aiwp-front-grad-" + containerId;
		var existingGrad = document.getElementById( gradId );
		if ( existingGrad && existingGrad.parentNode ) {
			existingGrad.parentNode.removeChild( existingGrad );
		}
		var grad = document.createElementNS( ns, "linearGradient" );
		grad.setAttribute( "id", gradId );
		grad.setAttribute( "x1", "0%" );
		grad.setAttribute( "y1", "0%" );
		grad.setAttribute( "x2", "0%" );
		grad.setAttribute( "y2", "100%" );

		var stops = [
			{ offset: "0%", opacity: "0.60" },
			{ offset: "45%", opacity: "0.30" },
			{ offset: "82%", opacity: "0.15" },
			{ offset: "100%", opacity: "0.05" }
		];
		for ( var s = 0; s < stops.length; s++ ) {
			var st = document.createElementNS( ns, "stop" );
			st.setAttribute( "offset", stops[ s ].offset );
			st.setAttribute( "stop-color", mainColor );
			st.setAttribute( "stop-opacity", stops[ s ].opacity );
			grad.appendChild( st );
		}
		defs.appendChild( grad );

		var plotGroup = svg.querySelector ? ( svg.querySelector( "g[clip-path]" ) || svg ) : svg;
		var paths = plotGroup.getElementsByTagName( "path" );
		var areaPath = null, strokePath = null;
		for ( var p = 0; p < paths.length; p++ ) {
			var fillAttr = paths[ p ].getAttribute( "fill" );
			var strokeAttr = paths[ p ].getAttribute( "stroke" );
			var sw = parseFloat( paths[ p ].getAttribute( "stroke-width" ) || "0" );
			if ( strokeAttr === "none" && fillAttr && fillAttr !== "none" && fillAttr !== "transparent" ) {
				areaPath = paths[ p ];
			} else if ( fillAttr === "none" && strokeAttr && strokeAttr !== "none" && sw >= 1.5 ) {
				strokePath = paths[ p ];
			}
		}
		if ( areaPath ) {
			areaPath.setAttribute( "fill", "url(#" + gradId + ")" );
			areaPath.setAttribute( "fill-opacity", "1" );
		}
		if ( strokePath && strokePath.getAttribute( "data-aiwp-smooth" ) !== "1" ) {
			var rawD = ( strokePath.getAttribute( "d" ) || "" ).replace( /^\s+|\s+$/g, "" );
			if ( /^M[-0-9.,\sL]+$/.test( rawD ) && rawD.split( "M" ).length === 2 ) {
				var nums = rawD.match( /-?\d+(?:\.\d+)?/g );
				if ( nums && nums.length >= 6 && nums.length % 2 === 0 ) {
					var pts = [];
					for ( var k = 0; k < nums.length; k += 2 ) {
						pts.push( [ parseFloat( nums[ k ] ), parseFloat( nums[ k + 1 ] ) ] );
					}
					var smoothTop = monotoneCubicPath( pts );
					if ( smoothTop ) {
						strokePath.setAttribute( "d", smoothTop );
						strokePath.setAttribute( "stroke-linecap", "round" );
						strokePath.setAttribute( "stroke-linejoin", "round" );
						strokePath.setAttribute( "data-aiwp-smooth", "1" );
						if ( areaPath ) {
							var areaNums = ( areaPath.getAttribute( "d" ) || "" ).match( /-?\d+(?:\.\d+)?/g );
							if ( areaNums && areaNums.length >= 6 ) {
								var yBase = -Infinity;
								for ( var ay = 1; ay < areaNums.length; ay += 2 ) {
									var yv = parseFloat( areaNums[ ay ] );
									if ( yv > yBase ) {
										yBase = yv;
									}
								}
								if ( isFinite( yBase ) ) {
									areaPath.setAttribute(
										"d",
										smoothTop +
										" L" + pts[ pts.length - 1 ][ 0 ].toFixed( 2 ) + "," + yBase.toFixed( 2 ) +
										" L" + pts[ 0 ][ 0 ].toFixed( 2 ) + "," + yBase.toFixed( 2 ) + " Z"
									);
								}
							}
						}
					}
				}
			}
		}
	}

	function drawWidgetChart( chartDomId, rows, mainColor, isAnonim ) {
		var targetEl = document.getElementById( chartDomId );
		if ( ! targetEl ) {
			return;
		}
		var data = google.visualization.arrayToDataTable( rows );
		var allZero = true;
		for ( var rIdx = 1; rIdx < rows.length; rIdx++ ) {
			if ( ( parseFloat( rows[ rIdx ][ 1 ] ) || 0 ) > 0 ) {
				allZero = false;
				break;
			}
		}
		var vAxisOpts = {
			textPosition: "in",
			minValue: 0,
			viewWindow: { min: 0 },
			baselineColor: "#e2e8f0",
			gridlines: { color: "#f1f5f9", count: 4 },
			minorGridlines: { count: 0 },
			textStyle: { color: "#64748b", fontSize: 10 }
		};
		if ( allZero ) {
			vAxisOpts.maxValue = isAnonim ? 100 : 4;
		}
		if ( isAnonim ) {
			vAxisOpts.format = "#'%'";
		}
		var options = {
			legend: { position: "none" },
			backgroundColor: "transparent",
			lineWidth: 2.5,
			pointSize: ( rows.length <= 16 ) ? 4.5 : 3,
			areaOpacity: 0.2,
			colors: [ mainColor ],
			tooltip: { textStyle: { color: "#334155", fontSize: 11 } },
			chartArea: { width: "99%", height: "90%" },
			hAxis: {
				textPosition: "none",
				baselineColor: "#e2e8f0",
				gridlines: { color: "transparent" }
			},
			vAxis: vAxisOpts
		};
		var chart = new google.visualization.AreaChart( targetEl );
		if ( isAnonim ) {
			var formatter = new google.visualization.NumberFormat( { suffix: "%", fractionDigits: 2 } );
			formatter.format( data, 1 );
		}
		google.visualization.events.addListener( chart, "ready", function () {
			enhanceAreaChart( chartDomId, mainColor );
		} );
		google.visualization.events.addListener( chart, "select", function () {
			chart.setSelection( [] );
			enhanceAreaChart( chartDomId, mainColor );
		} );
		chart.draw( data, options );
	}

	function initWidget( el ) {
		if ( ! el || el.getAttribute( "data-aiwp-init" ) === "1" ) {
			return;
		}
		var rawWidgetNum = el.getAttribute( "data-widget-num" );
		var blockDomId = el.getAttribute( "data-widget-id" );
		var blockSig = el.getAttribute( "data-block-sig" );
		var widgetNum = rawWidgetNum ? parseInt( rawWidgetNum, 10 ) : 0;
		var isBlock = Boolean( ! widgetNum && blockDomId && blockSig );

		if ( ! widgetNum && ! isBlock ) {
			return;
		}
		el.setAttribute( "data-aiwp-init", "1" );

		var domSuffix = isBlock ? blockDomId : String( widgetNum );
		var ajaxUrl = el.getAttribute( "data-ajax-url" );
		var mainColor = el.getAttribute( "data-color" ) || "#1d7cf7";
		var isAnonim = el.getAttribute( "data-anonim" ) === "1";
		var displayMode = el.getAttribute( "data-display" ) || "1";
		var periodVal = el.getAttribute( "data-period" ) || "7daysAgo";
		var timeshift = parseInt( el.getAttribute( "data-timeshift" ) || "0", 10 ) || 0;
		var cacheVer = el.getAttribute( "data-cache-ver" ) || "v1";
		var errMsg = el.getAttribute( "data-err-msg" ) || "This report is unavailable";
		var chartDomId = "aiwp-widgetchart-" + domSuffix;
		var totalsDomId = "aiwp-widgettotals-" + domSuffix;
		var cacheIdent = isBlock ? "blk" : ( "w" + widgetNum );
		var cacheKey = "aiwp_fw_" + cacheVer + "|" + cacheIdent + "|" + periodVal + "|" + ( isAnonim ? "1" : "0" ) + "|" + displayMode;

		if ( displayMode !== "3" ) {
			whenCoreChartReady( function () {} );
		}

		function findSessionValEl() {
			var tEl = document.getElementById( totalsDomId );
			return ( tEl && tEl.querySelector ) ? tEl.querySelector( ".aiwp-front-sessions-val" ) : null;
		}

		function showWidgetError( code ) {
			var valEl = findSessionValEl();
			if ( valEl ) {
				removeClass( valEl, "aiwp-val-loading" );
				setText( valEl, "-" );
			}
			var errTarget = document.getElementById( chartDomId );
			if ( ! errTarget ) {
				errTarget = document.getElementById( totalsDomId );
				removeClass( errTarget, "aiwp-front-widgettotals" );
			}
			if ( errTarget ) {
				var suffix = ( typeof code !== "undefined" && code !== "" ) ? " (" + String( code ) + ")" : "";
				addClass( errTarget, "aiwp-widget-error" );
				setText( errTarget, errMsg + suffix );
			}
		}

		function applyWidgetData( response ) {
			var valEl = findSessionValEl();
			if ( valEl ) {
				var totalVal = ( null == response[ 1 ] ) ? 0 : response[ 1 ];
				removeClass( valEl, "aiwp-val-loading" );
				setText( valEl, String( totalVal ) );
			}
			if ( document.getElementById( chartDomId ) && Array.isArray( response[ 0 ] ) && response[ 0 ].length > 1 ) {
				var cachedRows = response[ 0 ];
				whenCoreChartReady( function () {
					drawWidgetChart( chartDomId, cachedRows, mainColor, isAnonim );
				} );
				redrawCallbacks[ domSuffix ] = function () {
					if ( chartsReady && document.getElementById( chartDomId ) ) {
						drawWidgetChart( chartDomId, cachedRows, mainColor, isAnonim );
					}
				};
				window.aiwpFrontWidgets = redrawCallbacks;
			}
		}

		var cachedWidgetResp = widgetCacheGet( cacheKey );
		if ( cachedWidgetResp !== null ) {
			applyWidgetData( cachedWidgetResp );
			return;
		}

		var postParams = isBlock
			? { action: "ajax_frontwidget_report", aiwp_block: 1, period: periodVal, display: displayMode, anonim: isAnonim ? 1 : 0, sig: blockSig }
			: { action: "ajax_frontwidget_report", aiwp_number: widgetNum };

		postFormAjax(
			ajaxUrl,
			postParams,
			function ( response ) {
				if ( ! ( ! isNaN( parseFloat( response ) ) && isFinite( response ) ) && Array.isArray( response ) ) {
					widgetCacheSet( cacheKey, cacheVer, response, timeshift, displayMode );
					applyWidgetData( response );
				} else {
					showWidgetError( response );
				}
			},
			function () {
				showWidgetError( "" );
			}
		);
	}

	function initAllWidgets() {
		if ( ! document.querySelectorAll ) {
			return;
		}
		var nodes = document.querySelectorAll( ".aiwp-front-widget[data-widget-num], .aiwp-front-widget[data-widget-id]" );
		for ( var i = 0; i < nodes.length; i++ ) {
			initWidget( nodes[ i ] );
		}
	}

	window.aiwpInitFrontWidgets = initAllWidgets;
	onDomReady( initAllWidgets );

	onEvent( window, "resize", function () {
		if ( resizeTimer ) {
			clearTimeout( resizeTimer );
		}
		resizeTimer = setTimeout( function () {
			for ( var key in redrawCallbacks ) {
				if ( Object.prototype.hasOwnProperty.call( redrawCallbacks, key ) && typeof redrawCallbacks[ key ] === "function" ) {
					redrawCallbacks[ key ]();
				}
			}
		}, 150 );
	} );
} )();
