/*-
 * Author: Alin Marcu
 * Author URI: https://deconf.com
 * Copyright 2013 Alin Marcu
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! Array.isArray ) {
	Array.isArray = function ( arg ) {
		return Object.prototype.toString.call( arg ) === "[object Array]";
	};
}

jQuery( window ).on( "resize", function () {
	if ( window.aiwpFrontWidgets && typeof window.aiwpFrontWidgets === "object" ) {
		for ( var key in window.aiwpFrontWidgets ) {
			if ( Object.prototype.hasOwnProperty.call( window.aiwpFrontWidgets, key ) && typeof window.aiwpFrontWidgets[ key ] === "function" ) {
				window.aiwpFrontWidgets[ key ]();
			}
		}
	} else if ( typeof aiwp_drawFrontWidgetChart === "function" && typeof aiwpFrontWidgetData !== "undefined" && Array.isArray( aiwpFrontWidgetData ) ) {
		aiwp_drawFrontWidgetChart( aiwpFrontWidgetData );
	}
} );
