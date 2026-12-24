/*-
 * Author: Alin Marcu
 * Author URI: https://deconf.com
 * Copyright 2013 Alin Marcu
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

/*
 * Navigation Tabs
 */
jQuery( document ).ready( function () {
	function aiwpExtractTabId( hashStr ) {
		if ( ! hashStr || typeof hashStr !== 'string' ) {
			return null;
		}
		var hashParts = hashStr.split( '#' );
		if ( hashParts.length < 3 || ! hashParts[ 2 ] ) {
			return null;
		}
		var slugParts = hashParts[ 2 ].split( '-' );
		if ( slugParts.length < 2 || slugParts[ 0 ] !== 'aiwp' ) {
			return null;
		}
		var candidate = slugParts[ 1 ];
		return /^[a-z0-9_]+$/i.test( candidate ) ? candidate : null;
	}

	if ( window.location.href.indexOf( "page=aiwp_settings" ) !== -1 && window.history && typeof window.history.replaceState === "function" && ( window.location.search.indexOf( "code=" ) !== -1 || window.location.search.indexOf( "state=" ) !== -1 ) ) {
		var rawParams = window.location.search.replace( /^\?/, "" ).split( "&" );
		var keptParams = [];
		for ( var i = 0; i < rawParams.length; i++ ) {
			if ( rawParams[ i ] && ! /^(code|aiwp_access_code|state|scope)=/i.test( rawParams[ i ] ) ) {
				keptParams.push( rawParams[ i ] );
			}
		}
		var cleanHref = window.location.pathname + ( keptParams.length ? "?" + keptParams.join( "&" ) : "" ) + window.location.hash;
		window.history.replaceState( null, document.title, cleanHref );
	}

	if ( window.location.href.indexOf( "page=aiwp_" ) !== -1 ) {
		var ident = 'basic';
		var fromHash = aiwpExtractTabId( window.location.hash );

		if ( fromHash && jQuery( "#tab-" + fromHash ).length ) {
			ident = fromHash;
		} else if ( window.location.href.indexOf( "page=aiwp_errors_debugging" ) !== -1 ) {
			ident = 'errors';
		}

		jQuery( ".nav-tab-wrapper a" ).each( function () {
			jQuery( this ).removeClass( "nav-tab-active" );
			var targetTab = aiwpExtractTabId( this.hash );
			if ( targetTab ) {
				jQuery( "#aiwp-" + targetTab ).hide();
			}
		} );
		jQuery( "#tab-" + ident ).addClass( "nav-tab-active" );
		jQuery( "#aiwp-" + ident ).show();
	}

	jQuery( 'a[href^="#"]' ).on( "click", function () {
		if ( window.location.href.indexOf( "page=aiwp_" ) !== -1 ) {
			var clickedTab = aiwpExtractTabId( this.hash );
			if ( ! clickedTab ) {
				return;
			}
			jQuery( ".nav-tab-wrapper a" ).each( function () {
				jQuery( this ).removeClass( "nav-tab-active" );
				var targetTab = aiwpExtractTabId( this.hash );
				if ( targetTab ) {
					jQuery( "#aiwp-" + targetTab ).hide();
				}
			} );
			jQuery( this ).addClass( "nav-tab-active" );
			jQuery( "#aiwp-" + clickedTab ).show();
		}
	} );

	jQuery( '.aiwp-role-chip input[type="checkbox"]' ).on( 'change', function () {
		jQuery( this ).closest( '.aiwp-role-chip' ).toggleClass( 'is-checked', this.checked );
	} );

	jQuery( '#aiwp-autodismiss, #aiwp-action' ).delay( 2500 ).fadeTo( 350, 0, function () {
		jQuery( this ).slideUp( 180 );
	} );
} );
	
