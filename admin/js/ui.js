/*-
 * Author: Alin Marcu
 * Author URI: https://deconf.com
 * Copyright 2013 Alin Marcu
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

"use strict";

jQuery( document ).ready( function () {

	var aiwp_ui = {
		action : 'aiwp_dismiss_notices',
		aiwp_security_dismiss_notices : aiwp_ui_data.security
	};

	jQuery( "#aiwp-notice .notice-dismiss" ).on( "click", function () {
		jQuery.post( aiwp_ui_data.ajaxurl, aiwp_ui );
	} );

	if ( aiwp_ui_data.ed_bubble !== '' ) {
		var $badgeCount = jQuery( '<span class="pending-count" style="padding:0 7px;"></span>' ).text( String( aiwp_ui_data.ed_bubble ) );
		var $badgeWrap = jQuery( '<span class="awaiting-mod count-1"></span>' ).append( $badgeCount );
		jQuery( '#toplevel_page_aiwp_settings li > a[href*="page=aiwp_errors_debugging"]' ).append( ' ' ).append( $badgeWrap );
	}

} );
