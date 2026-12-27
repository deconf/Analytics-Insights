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

	function aiwpSyncFormTabState( tabId ) {
		if ( ! tabId ) {
			return;
		}
		jQuery( '#aiwp_active_tab' ).val( tabId );
		var $form = jQuery( 'form[name="aiwp_form"]' );
		if ( $form.length ) {
			var rawAction = $form.attr( 'action' ) || '';
			var baseAction = rawAction.split( '#' )[ 0 ];
			if ( baseAction ) {
				$form.attr( 'action', baseAction + '#top#aiwp-' + tabId );
			}
		}
	}

	function aiwpActivateTab( tabId ) {
		jQuery( '.nav-tab-wrapper.aiwp-tabs a' ).each( function () {
			jQuery( this ).removeClass( 'nav-tab-active' );
			var targetTab = aiwpExtractTabId( this.hash );
			if ( targetTab ) {
				jQuery( '#aiwp-' + targetTab ).hide();
			}
		} );
		jQuery( '#tab-' + tabId ).addClass( 'nav-tab-active' );
		jQuery( '#aiwp-' + tabId ).show();
		aiwpSyncFormTabState( tabId );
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

	var $tabWrapper = jQuery( '.nav-tab-wrapper.aiwp-tabs' );
	if ( window.location.href.indexOf( "page=aiwp_" ) !== -1 && $tabWrapper.length ) {
		var defaultTab = ( window.location.href.indexOf( "page=aiwp_errors_debugging" ) !== -1 ) ? 'errors' : 'basic';
		var ident = defaultTab;
		var fromServer = $tabWrapper.attr( 'data-active-tab' );
		var fromHash = aiwpExtractTabId( window.location.hash );

		if ( fromHash && jQuery( "#tab-" + fromHash ).length ) {
			ident = fromHash;
		} else if ( fromServer && /^[a-z0-9_]+$/i.test( fromServer ) && jQuery( "#tab-" + fromServer ).length ) {
			ident = fromServer;
			if ( ( fromHash || ident !== defaultTab ) && window.history && typeof window.history.replaceState === "function" ) {
				window.history.replaceState( null, document.title, window.location.pathname + window.location.search + "#top#aiwp-" + ident );
			}
		}

		aiwpActivateTab( ident );
	}

	jQuery( 'a[href^="#"]' ).on( "click", function () {
		if ( window.location.href.indexOf( "page=aiwp_" ) !== -1 ) {
			var clickedTab = aiwpExtractTabId( this.hash );
			if ( ! clickedTab || ! jQuery( "#tab-" + clickedTab ).length ) {
				return;
			}
			aiwpActivateTab( clickedTab );
		}
	} );

	jQuery( 'form[name="aiwp_form"]' ).on( 'submit', function () {
		if ( $tabWrapper.length ) {
			var currentTab = jQuery( '#aiwp_active_tab' ).val() || aiwpExtractTabId( window.location.hash );
			if ( currentTab && jQuery( '#tab-' + currentTab ).length ) {
				aiwpSyncFormTabState( currentTab );
			}
		}
	} );

	jQuery( '.aiwp-role-chip input[type="checkbox"]' ).on( 'change', function () {
		jQuery( this ).closest( '.aiwp-role-chip' ).toggleClass( 'is-checked', this.checked );
	} );

	var $notices = jQuery( '#aiwp-autodismiss, #aiwp-action' );
	if ( $notices.length ) {
		var purgeStoragePrefix = function ( store, prefix ) {
			try {
				if ( ! store ) {
					return;
				}
				var keysToRemove = [];
				for ( var idx = 0; idx < store.length; idx++ ) {
					var k = store.key( idx );
					if ( k && k.indexOf( prefix ) === 0 ) {
						keysToRemove.push( k );
					}
				}
				for ( var r = 0; r < keysToRemove.length; r++ ) {
					store.removeItem( keysToRemove[ r ] );
				}
			} catch ( err ) {}
		};
		purgeStoragePrefix( window.sessionStorage, 'aiwp_rc_' );
		purgeStoragePrefix( window.localStorage, 'aiwp_fw_' );
	}

	$notices.delay( 2500 ).fadeTo( 350, 0, function () {
		jQuery( this ).slideUp( 180 );
	} );
} );
