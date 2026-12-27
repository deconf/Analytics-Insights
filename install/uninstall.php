<?php
/**
 * Author: Alin Marcu
 * Author URI: https://deconf.com
 * Copyright 2013 Alin Marcu
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) )
	exit();

class AIWP_Uninstall {

	public static function uninstall() {
		global $wpdb;
		$cache_prefix = AIWP_Tools::esc_like( '_aiwp_cache_' ) . '%';
		$site_cache_prefix = AIWP_Tools::esc_like( '_site_aiwp_cache_' ) . '%';
		$lock_prefix = AIWP_Tools::esc_like( '_aiwp_lock_' ) . '%';
		if ( is_multisite() ) { // Cleanup Network install
			foreach ( AIWP_Tools::get_sites( array( 'number' => apply_filters( 'aiwp_sites_limit', 100 ) ) ) as $blog ) {
				switch_to_blog( $blog['blog_id'] );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $cache_prefix, $site_cache_prefix, $lock_prefix ) );
				delete_option( 'aiwp_options' );
				delete_option( 'aiwp_version' );
				restore_current_blog();
			}
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s", $site_cache_prefix ) );
			delete_site_option( 'aiwp_network_options' );
		} else { // Cleanup Single install
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $cache_prefix, $site_cache_prefix, $lock_prefix ) );
			delete_option( 'aiwp_options' );
			delete_option( 'aiwp_version' );
		}
		AIWP_Tools::unset_cookie( 'default_metric' );
		AIWP_Tools::unset_cookie( 'default_dimension' );
		AIWP_Tools::unset_cookie( 'default_view' );
		AIWP_Tools::unset_cookie( 'default_swmetric' );

		$timestamp = wp_next_scheduled( 'aiwp_expired_cache_hook' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'aiwp_expired_cache_hook' );
		}
	}
}
