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
if ( ! class_exists( 'AIWP_Config' ) ) {

	final class AIWP_Config {

		public $options;

		private $secrets_decrypted = false;

		public function __construct() {
			global $wp_version;

			// Per-request timeouts are set directly in AIWP_GAPI_Controller

			/**
			 * Get plugin options
			 */
			$this->get_plugin_options(); // Get plugin options

			/**
			 * Clear expired cache using WP Cron
			 */
			if ( is_admin() && ! wp_next_scheduled( 'aiwp_expired_cache_hook' ) ) {

				/**
				 * WP < 5.3.0 compatibility
				 */
				if ( version_compare( $wp_version, '5.3.0', '>=' ) ) {
					$datetime = new DateTime( 'tomorrow', new DateTimeZone(wp_timezone_string()) );
				} else {
					$datetime = new DateTime( 'tomorrow', new DateTimeZone( AIWP_Tools::timezone_string()) );
				}

				$timestamp = $datetime->getTimestamp();

				wp_schedule_event($timestamp, 'daily', 'aiwp_expired_cache_hook');

			}

			add_action ( 'aiwp_expired_cache_hook', array( $this, 'delete_expired_cache' ) );

		}

		/**
		 * Increase HTTP API request timeout
		 * Default timeout is 5s
		 * @param int $time
		 * @return int
		 */
		public function http_timeout_extend( $time )
		{
			return 30;
		}

		public function delete_expired_cache (){
			AIWP_Tools::delete_expired_cache();
		}


		// Validates data before storing
		public function validate_data( $options ) {
			if ( ! is_array( $options ) ) {
				return array();
			}
			/* @formatter:off */
			$numerics = array(
				'ga_realtime_pages',
				'ga_crossdomain_tracking',
				'ga_author_dimindex',
				'ga_category_dimindex',
				'ga_tag_dimindex',
				'ga_user_dimindex',
				'ga_pubyear_dimindex',
				'ga_pubyearmonth_dimindex',
				'ga4_dims_init',
				'tm_author_var',
				'tm_category_var',
				'tm_tag_var',
				'tm_user_var',
				'tm_pubyear_var',
				'tm_pubyearmonth_var',
				'ga_aff_tracking',
				'ga_hash_tracking',
				'ga_event_tracking',
				'amp_tracking_analytics',
				'amp_tracking_tagmanager',
				'trackingcode_infooter',
				'trackingevents_infooter',
				'superadmin_tracking',
				'ga_pagescrolldepth_tracking',
				'consent_url_passthrough',
				'consent_ads_data_redaction',
				'ga_optout',
				'tm_optout',
				'switch_profile',
				'backend_item_reports',
				'frontend_item_reports',
				'dashboard_widget',
				'user_api',
				'network_mode',
				'api_backoff',
				'cache_ver',
			);
			foreach ( $numerics as $key ) {
				if ( isset( $options[ $key ] ) ) {
					$options[ $key ] = (int) $options[ $key ];
				}
			}

			$texts = array(
				'ga_crossdomain_list',
				'client_id',
				'client_secret',
				'theme_color',
				'ga_target_geomap',
				'ga_cookiedomain',
				'ga_cookiename',
				'pagetitle_404',
				'maps_api_key',
				'web_containerid',
				'amp_containerid',
				'consent_mode',
				'consent_regions',
				'ga_event_affiliates',
				'ecommerce_mode',
				'tracking_type',
				'ga_samesite',
				'webstream_jail',
			);
			foreach ( $texts as $key ) {
				if ( isset( $options[ $key ] ) ) {
					$options[ $key ] = trim( sanitize_text_field( (string) $options[ $key ] ) );
				}
			}
			/* @formatter:on */

			if ( isset( $options['theme_color'] ) && ! preg_match( '/^#[a-f0-9]{6}$/i', $options['theme_color'] ) ) {
				$options['theme_color'] = '#1e73be';
			}
			if ( isset( $options['tracking_type'] ) && ! in_array( $options['tracking_type'], array( 'ga4tracking', 'tagmanager', 'disabled' ), true ) ) {
				$options['tracking_type'] = 'ga4tracking';
			}
			if ( isset( $options['ga_samesite'] ) && ! in_array( $options['ga_samesite'], array( '', 'Strict', 'Lax', 'None' ), true ) ) {
				$options['ga_samesite'] = '';
			}
			if ( isset( $options['consent_mode'] ) && ! in_array( $options['consent_mode'], array( 'disabled', 'advanced', 'basic' ), true ) ) {
				$options['consent_mode'] = 'disabled';
			}
			if ( isset( $options['consent_regions'] ) ) {
				$raw_regions = explode( ',', strtoupper( (string) $options['consent_regions'] ) );
				$clean_regions = array();
				foreach ( $raw_regions as $reg_token ) {
					$reg_token = trim( $reg_token );
					if ( 'EEA' === $reg_token || 'EU' === $reg_token || preg_match( '/^[A-Z]{2}(?:-[A-Z0-9]{1,3})?$/', $reg_token ) ) {
						$clean_regions[] = ( 'EU' === $reg_token ) ? 'EEA' : $reg_token;
					}
				}
				$options['consent_regions'] = implode( ', ', array_values( array_unique( $clean_regions ) ) );
			}
			if ( isset( $options['ga_target_geomap'] ) ) {
				$country_codes = AIWP_Tools::get_countrycodes();
				if ( isset( $country_codes[ $options['ga_target_geomap'] ] ) ) {
					$options['ga_target_geomap'] = $country_codes[ $options['ga_target_geomap'] ];
				} elseif ( ! in_array( $options['ga_target_geomap'], $country_codes, true ) ) {
					$options['ga_target_geomap'] = 'None';
				}
			}
			foreach ( array( 'web_containerid', 'amp_containerid' ) as $cid_key ) {
				if ( isset( $options[ $cid_key ] ) && '' !== $options[ $cid_key ] ) {
					$options[ $cid_key ] = preg_replace( '/[^a-zA-Z0-9\-_]/', '', $options[ $cid_key ] );
				}
			}
			if ( isset( $options['ga_cookiedomain'] ) && '' !== $options['ga_cookiedomain'] ) {
				$options['ga_cookiedomain'] = preg_replace( '/[^a-zA-Z0-9\.\-]/', '', $options['ga_cookiedomain'] );
			}
			if ( isset( $options['ga_cookiename'] ) && '' !== $options['ga_cookiename'] ) {
				$options['ga_cookiename'] = preg_replace( '/[^a-zA-Z0-9_\-]/', '', $options['ga_cookiename'] );
			}
			if ( isset( $options['ga_crossdomain_list'] ) && '' !== $options['ga_crossdomain_list'] ) {
				$raw_domains = explode( ',', $options['ga_crossdomain_list'] );
				$clean_domains = array();
				foreach ( $raw_domains as $dom ) {
					$dom = preg_replace( '/[^a-zA-Z0-9\.\-]/', '', trim( $dom ) );
					if ( '' !== $dom ) {
						$clean_domains[] = $dom;
					}
				}
				$options['ga_crossdomain_list'] = implode( ',', $clean_domains );
			}
			$nested_quantifier_re = '/(?<!\\\\)\)\s*[\*\+\?\{]/';
			if ( isset( $options['pagetitle_404'] ) && empty( $options['pagetitle_404'] ) ) {
				$options['pagetitle_404'] = 'Page Not Found';
			}
			if ( isset( $options['ga_event_affiliates'] ) ) {
				$aff_pat = substr( $options['ga_event_affiliates'], 0, 250 );
				if ( empty( $aff_pat ) || preg_match( $nested_quantifier_re, $aff_pat ) || false === @preg_match( '~(' . str_replace( '~', '\~', $aff_pat ) . ')~i', '' ) ) {
					$options['ga_event_affiliates'] = '/out/';
				} else {
					$options['ga_event_affiliates'] = $aff_pat;
				}
			}


			foreach ( array( 'ga_author_dimindex', 'ga_pubyear_dimindex', 'ga_pubyearmonth_dimindex', 'ga_category_dimindex', 'ga_user_dimindex', 'ga_tag_dimindex' ) as $dim_key ) {
				if ( isset( $options[ $dim_key ] ) && ( $options[ $dim_key ] < 0 || $options[ $dim_key ] > 20 ) ) {
					$options[ $dim_key ] = 0;
				}
			}
			if ( isset( $options['ga_realtime_pages'] ) && ( $options['ga_realtime_pages'] < 1 || $options['ga_realtime_pages'] > 200 ) ) {
				$options['ga_realtime_pages'] = 10;
			}
			if ( isset( $options['ga_cookieexpires'] ) ) { // v4.9
				$options['ga_cookieexpires'] = ( '' !== $options['ga_cookieexpires'] && is_numeric( $options['ga_cookieexpires'] ) ) ? max( 0, (int) $options['ga_cookieexpires'] ) : '';
			}

			$valid_roles = null;
			$wp_roles_obj = null;
			if ( function_exists( 'wp_roles' ) ) {
				$wp_roles_obj = wp_roles();
			} elseif ( class_exists( 'WP_Roles' ) ) {
				global $wp_roles;
				$wp_roles_obj = ( isset( $wp_roles ) && is_object( $wp_roles ) ) ? $wp_roles : new WP_Roles();
			}
			if ( is_object( $wp_roles_obj ) && isset( $wp_roles_obj->roles ) && is_array( $wp_roles_obj->roles ) ) {
				$valid_roles = array_keys( $wp_roles_obj->roles );
			}
			foreach ( array( 'access_front', 'access_back', 'track_exclude' ) as $role_opt ) {
				if ( isset( $options[ $role_opt ] ) ) {
					$clean_roles = array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) $options[ $role_opt ] ) ) ) );
					if ( is_array( $valid_roles ) ) {
						$clean_roles = array_values( array_intersect( $clean_roles, $valid_roles ) );
					}
					$options[ $role_opt ] = $clean_roles;
				}
			}
			if ( isset( $options['backend_item_post_types'] ) ) {
				$clean_pts = array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) $options['backend_item_post_types'] ) ) ) );
				$clean_pts = array_values( array_diff( $clean_pts, array( 'attachment', 'revision', 'nav_menu_item' ) ) );
				$options['backend_item_post_types'] = $clean_pts;
			}
			return $options;
		}

		public function ensure_secrets_decrypted() {
			if ( $this->secrets_decrypted || ! is_array( $this->options ) ) {
				return;
			}
			$this->secrets_decrypted = true;
			if ( ! empty( $this->options['token'] ) ) {
				$this->options['token'] = AIWP_Tools::decrypt_secret( $this->options['token'], true );
			}
			if ( ! empty( $this->options['client_secret'] ) ) {
				$this->options['client_secret'] = AIWP_Tools::decrypt_secret( $this->options['client_secret'], false );
			}
		}

		public function set_plugin_options( $network_settings = false ) {
			$this->ensure_secrets_decrypted();
			// Handle Network Mode
			$options = $this->options;
			$get_network_options = get_site_option( 'aiwp_network_options' );
			$old_network_options = (array) json_decode( $get_network_options );
			if ( is_multisite() ) {
				if ( $network_settings ) { // Retrieve network options, clear blog options, store both to db
					$network_options = array();
					$network_options['token'] = $this->options['token'];
					$options['token'] = false;
					if ( is_network_admin() && function_exists( 'wp_get_current_user' ) && function_exists( 'current_user_can' ) && current_user_can( 'manage_network_options' ) ) {
						$network_options['ga4_webstreams_list'] = $this->options['ga4_webstreams_list'];
						$options['ga4_webstreams_list'] = array();
						$network_options['client_id'] = $this->options['client_id'];
						$options['client_id'] = '';
						$network_options['client_secret'] = $this->options['client_secret'];
						$options['client_secret'] = '';
						$network_options['user_api'] = $this->options['user_api'];
						$options['user_api'] = 0;
						$network_options['network_mode'] = $this->options['network_mode'];
						$network_options['superadmin_tracking'] = $this->options['superadmin_tracking'];
						if ( isset( $this->options['cache_ver'] ) ) {
							$network_options['cache_ver'] = (int) $this->options['cache_ver'];
						}
						if ( isset( $this->options['network_tableid'] ) ) {
							$network_options['network_tableid'] = $this->options['network_tableid'];
						}
						if ( isset( $this->options['network_webstream'] ) ) {
							$network_options['network_webstream'] = $this->options['network_webstream'];
						}
					}
					$merged_options = $this->validate_data( array_merge( $old_network_options, $network_options ) );
					if ( ! empty( $merged_options['token'] ) ) {
						$merged_options['token'] = AIWP_Tools::encrypt_secret( $merged_options['token'] );
					}
					if ( ! empty( $merged_options['client_secret'] ) ) {
						$merged_options['client_secret'] = AIWP_Tools::encrypt_secret( $merged_options['client_secret'] );
					}
					update_site_option( 'aiwp_network_options', wp_json_encode( $merged_options ) );
				}
				if ( $network_settings || ! empty( $this->options['network_mode'] ) ) {
					$options['token'] = false;
					$options['client_id'] = '';
					$options['client_secret'] = '';
					$options['user_api'] = 0;
					$options['ga4_webstreams_list'] = array();
					unset( $options['network_webstream'], $options['network_tableid'] );
				}
			}
			$db_options = $this->validate_data( $options );
			if ( ! empty( $db_options['token'] ) ) {
				$db_options['token'] = AIWP_Tools::encrypt_secret( $db_options['token'] );
			}
			if ( ! empty( $db_options['client_secret'] ) ) {
				$db_options['client_secret'] = AIWP_Tools::encrypt_secret( $db_options['client_secret'] );
			}
			update_option( 'aiwp_options', wp_json_encode( $db_options ) );
		}

		private function get_plugin_options() {
			/*
			 * Get plugin options
			 */
			global $blog_id;
			$raw_options = get_option( 'aiwp_options' );
			if ( ! $raw_options ) {
				$this->option_keys_rename();
				$raw_options = get_option( 'aiwp_options' );
				if ( ! $raw_options ) {
					AIWP_Install::install();
					$raw_options = get_option( 'aiwp_options' );
				}
			}
			$this->options = (array) json_decode( $raw_options );
			$this->secrets_decrypted = false;

			// Maintain Compatibility only when plugin version changes
			$prevver = get_option( 'aiwp_version' );
			if ( AIWP_CURRENT_VERSION != $prevver ) {
				$this->option_keys_rename();
				$this->ensure_secrets_decrypted();
				$this->maintain_compatibility();
			} else {
				foreach ( array( 'access_front', 'access_back', 'track_exclude', 'ga4_webstreams_list' ) as $arr_key ) {
					if ( ! isset( $this->options[ $arr_key ] ) || ! is_array( $this->options[ $arr_key ] ) ) {
						$this->options[ $arr_key ] = array();
					}
				}
				if ( ! isset( $this->options['backend_item_post_types'] ) || ! is_array( $this->options['backend_item_post_types'] ) ) {
					$this->options['backend_item_post_types'] = array( 'post', 'page' );
				}
				if ( ! isset( $this->options['consent_mode'] ) ) {
					$this->options['consent_mode'] = 'disabled';
				}
				if ( empty( $this->options['ga4_dims_init'] ) ) {
					$this->maybe_init_default_dimensions( true );
				}
			}

			// Handle Network Mode
			if ( is_multisite() ) {
				$get_network_options = get_site_option( 'aiwp_network_options' );
				$network_options = $get_network_options ? (array) json_decode( $get_network_options ) : array();
				if ( ! empty( $network_options['network_mode'] ) ) {
					if ( ! is_network_admin() ) {
						$assigned_profile = null;
						$nw_streams = isset( $network_options['network_webstream'] ) ? (array) $network_options['network_webstream'] : array();
						if ( ! empty( $network_options['ga4_webstreams_list'] ) && ! empty( $nw_streams[ $blog_id ] ) ) {
							$assigned_profile = AIWP_Tools::get_selected_profile( $network_options['ga4_webstreams_list'], $nw_streams[ $blog_id ] );
						}
						if ( is_array( $assigned_profile ) && isset( $assigned_profile[1] ) ) {
							$network_options['ga4_webstreams_list'] = array( 0 => $assigned_profile );
							$network_options['webstream_jail'] = $assigned_profile[1];
						} else {
							$network_options['ga4_webstreams_list'] = array();
							$network_options['webstream_jail'] = '';
						}
						unset( $network_options['network_webstream'], $network_options['network_tableid'] );
					}
					$local_cver = isset( $this->options['cache_ver'] ) ? (int) $this->options['cache_ver'] : 0;
					$net_cver = isset( $network_options['cache_ver'] ) ? (int) $network_options['cache_ver'] : 0;
					$this->options = array_merge( $this->options, $network_options );
					$this->options['cache_ver'] = max( $local_cver, $net_cver );
					$this->secrets_decrypted = false;
				} else {
					$this->options['network_mode'] = 0;
				}
			}

			if ( is_admin() ) {
				$this->ensure_secrets_decrypted();
			}
		}

		private function maybe_init_default_dimensions( $persist = false ) {
			$default_dims = array(
				'ga_author_dimindex'       => 1,
				'ga_pubyear_dimindex'      => 2,
				'ga_pubyearmonth_dimindex' => 3,
				'ga_category_dimindex'     => 4,
				'ga_user_dimindex'         => 5,
				'ga_tag_dimindex'          => 6,
			);
			if ( ! empty( $this->options['ga4_dims_init'] ) ) {
				$changed = false;
				foreach ( $default_dims as $dk => $dv ) {
					if ( ! isset( $this->options[ $dk ] ) ) {
						$this->options[ $dk ] = 0;
						$changed = true;
					}
				}
				return $changed;
			}
			$all_disabled = true;
			foreach ( $default_dims as $dk => $dv ) {
				if ( ! empty( $this->options[ $dk ] ) ) {
					$all_disabled = false;
					break;
				}
			}
			if ( $all_disabled ) {
				foreach ( $default_dims as $dk => $dv ) {
					$this->options[ $dk ] = $dv;
				}
			} else {
				foreach ( $default_dims as $dk => $dv ) {
					if ( ! isset( $this->options[ $dk ] ) ) {
						$this->options[ $dk ] = 0;
					}
				}
			}
			$this->options['ga4_dims_init'] = 1;
			if ( $persist ) {
				$this->ensure_secrets_decrypted();
				$this->options['cache_ver'] = time();
				$this->set_plugin_options( false );
			}
			return true;
		}

		private function maintain_compatibility() {

			$flag = false;

			$prevver = get_option( 'aiwp_version' );
			if ( ! $prevver ) {
				$flag = true;
				update_option( 'aiwp_version', AIWP_CURRENT_VERSION );
			} elseif ( AIWP_CURRENT_VERSION != $prevver ) {
				$flag = true;
				update_option( 'aiwp_version', AIWP_CURRENT_VERSION );
				AIWP_Tools::clear_cache();
				if ( is_multisite() ) { // Cleanup errors and cookies on the entire network
					foreach ( AIWP_Tools::get_sites( array( 'number' => apply_filters( 'aiwp_sites_limit', 100 ) ) ) as $blog ) {
						switch_to_blog( $blog['blog_id'] );
						AIWP_Tools::delete_cache( 'api_errors' );
						AIWP_Tools::delete_cache( 'ajax_errors' );
						restore_current_blog();
					}
				} else {
					AIWP_Tools::delete_cache( 'api_errors' );
					AIWP_Tools::delete_cache( 'ajax_errors' );
				}
			}
			AIWP_Tools::delete_cache( 'last_error' ); // removed since 5.8.4
			if ( isset( $this->options['item_reports'] ) ) { // v4.8
				$this->options['backend_item_reports'] = $this->options['item_reports'];
			}
			if ( isset( $this->options['ga_dash_frontend_stats'] ) ) { // v4.8
				$this->options['frontend_item_reports'] = $this->options['ga_dash_frontend_stats'];
			}
			/* @formatter:off */
			$zeros = array( 	'network_mode',
								'ga_enhanced_excludesa',
								'ga_event_tracking',
								'tm_author_var', // v5.0
								'tm_category_var', // v5.0
								'tm_tag_var', // v5.0
								'tm_user_var', // v5.0
								'tm_pubyear_var', // v5.0
								'tm_pubyearmonth_var', // v5.0
								'ga_crossdomain_tracking',
								'api_backoff',  // v4.8.1.3
								'ga_aff_tracking',
								'ga_hash_tracking',
								'switch_profile', // V4.7
								'amp_tracking_analytics', //v5.0
								'amp_tracking_tagmanager', //v5.0
								'consent_url_passthrough', //v6.5.2
								'consent_ads_data_redaction', //v6.5.2
								'trackingcode_infooter', //v5.0
								'trackingevents_infooter', //v5.0
								'superadmin_tracking', //v5.0
								'ga_pagescrolldepth_tracking', //v5.0
								'ga_optout', //v5.2.3
								'frontend_item_reports',
								'tm_optout', //v5.3.1.2
								'cache_ver', //v6.5.2
			);
			foreach ( $zeros as $key ) {
				if ( ! isset( $this->options[$key] ) ) {
					$this->options[$key] = 0;
					$flag = true;
				}
			}

			if ( isset($this->options['ga_dash_tracking']) && 0 == $this->options['ga_dash_tracking'] ) { // v5.0.1
				$this->options['tracking_type'] = 'disabled';
				$flag = true;
			}

			if ( 'ga4tracking' != $this->options['tracking_type'] && 'tagmanager' != $this->options['tracking_type'] && 'disabled' != $this->options['tracking_type'] ) { // v5.8.11
				$this->options['tracking_type'] = 'ga4tracking';
				$flag = true;
			}

			$unsets = array( 	'ga_dash_jailadmins', // v4.7
								'ga_tracking_code',
								'ga_dash_tableid', // v4.9
								'ga_dash_frontend_keywords', // v4.8
								'ga_dash_apikey', // v4.9.1.3
								'ga_dash_adsense', // v5.0
								'ga_dash_frontend_stats', // v4.8
								'item_reports', // v4.8
								'ga_dash_tracking', // v5.0
								'ga_dash_cachetime', // v5.2
								'ga_dash_default_ua', // v5.2
								'ga_dash_hidden', // v5.2
								'ga_with_gtag', // v5.4.4
								'ga_webstreams_list',
								'with_endpoint', // v5.6.1
								'ga_remarketing', // v5.8.11
								'reporting_type', //v6.0
								'tableid_jail', //v6.0
								'ga_profiles_list', //v6.0
								'sites_list_locked', //v6.0.3
								'site_jail', //v6.0.3
								'sites_list', //v6.0.3
								'backend_realtime_report', //v6.0.4
								'ga_dnt_optout', //v6.3.10
								'tm_dnt_optout', //v6.3.10
								'optimize_tracking', //v6.5.2
								'optimize_pagehiding', //v6.5.2
								'optimize_containerid', //v6.5.2
								'ga_speed_samplerate', //v6.5.2
								'ga_anonymize_ip', //v6.5.2
								'ga_event_downloads', //v6.5.2
								'ga_formsubmit_tracking', //v6.5.2
								'tm_pagescrolldepth_tracking', //v6.5.2
								'ga_event_bouncerate', //v6.5.2
								'ga_enhanced_links', //v6.5.2
								'ga_user_samplerate', //v6.5.2
								'ga_event_precision', //v6.5.2
								'ga_force_ssl', //v6.5.2
								'amp_tracking_clientidapi', //v6.5.2
			);
			foreach ( $unsets as $key ) {
				if ( isset( $this->options[$key] ) ) {
					unset( $this->options[$key] );
					$flag = true;
				}
			}

			$empties = array( 	'ga_crossdomain_list',
								'ga_cookiedomain',  // v4.9.4
								'ga_cookiename',  // v4.9.4
								'ga_cookieexpires',  // v4.9.4
								'maps_api_key',  // v4.9.4
								'web_containerid', // v5.0
								'amp_containerid', // v5.0
								'consent_regions', // v6.5.2
								'webstream_jail', // v5.5
								'ga_target_geomap', // v5.5
			);
			foreach ( $empties as $key ) {
				if ( ! isset( $this->options[$key] ) ) {
					$this->options[$key] = '';
					$flag = true;
				}
			}

			$ones = array( 	'backend_item_reports', // v4.8
							'dashboard_widget', // v4.7
			);
			foreach ( $ones as $key ) {
				if ( ! isset( $this->options[$key] ) ) {
					$this->options[$key] = 1;
					$flag = true;
				}
			}

			$arrays = array( 	'access_front',
								'access_back',
								'track_exclude',
								'ga4_webstreams_list',	// v5.5
			);
			foreach ( $arrays as $key ) {
				if ( ! is_array( $this->options[$key] ) ) {
					$this->options[$key] = array();
					$flag = true;
				}
			}
			if ( empty( $this->options['access_front'] ) ) {
				$this->options['access_front'][] = 'administrator';
			}
			if ( empty( $this->options['access_back'] ) ) {
				$this->options['access_back'][] = 'administrator';
			}
			/* @formatter:on */
			if ( ! isset( $this->options['ga_event_affiliates'] ) ) {
				$this->options['ga_event_affiliates'] = '/out/';
				$flag = true;
			}

			if ( ! isset( $this->options['pagetitle_404'] ) ) { // v4.9.4
				$this->options['pagetitle_404'] = 'Page Not Found';
				$flag = true;
			}
			if ( ! isset( $this->options['ecommerce_mode'] ) ) { // v5.0
				$this->options['ecommerce_mode'] = 'disabled';
				$flag = true;
			}
			if ( ! isset( $this->options['ga_realtime_pages'] ) ) { // v5.4
				$this->options['ga_realtime_pages'] = 10;
				$flag = true;
			}
			if ( ! isset( $this->options['theme_color'] ) ) { // v5.5
				$this->options['theme_color'] = '#1e73be';
				$flag = true;
			}

			if ( ! isset( $this->options['ga_samesite'] ) ) { // v6.3.9
				$this->options['ga_samesite'] = '';
				$flag = true;
			}

			if ( ! isset( $this->options['consent_mode'] ) ) { // v6.5.2
				$this->options['consent_mode'] = 'disabled';
				$flag = true;
			}

			if ( $this->maybe_init_default_dimensions( false ) ) { // v6.5.2
				$flag = true;
			}

			if ( ! isset( $this->options['backend_item_post_types'] ) || ! is_array( $this->options['backend_item_post_types'] ) ) { // v6.5.2
				$this->options['backend_item_post_types'] = array( 'post', 'page' );
				$flag = true;
			}

			if ( '' == $this->options['ga_target_geomap'] ) {
				$this->options['ga_target_geomap'] = 'None';
				$flag = true;
			}

			if ( 'None' !== $this->options['ga_target_geomap'] ) {
				$country_codes = AIWP_Tools::get_countrycodes();
				if ( isset( $country_codes[$this->options['ga_target_geomap']] ) ) {
					$this->options['ga_target_geomap'] = $country_codes[$this->options['ga_target_geomap']];
					$flag = true;
				}
			}

			if ( $flag ) {
				$this->options['cache_ver'] = time();
				$this->set_plugin_options( false );
			}

		}

		private function option_keys_rename() {
			/* @formatter:off */
			$batch = array( 	'ga_dash_token' => 'token',
								'ga_dash_clientid' => 'client_id',
								'ga_dash_clientsecret' => 'client_secret',
								'ga_dash_access_front' => 'access_front',
								'ga_dash_access_back' => 'access_back',
								'ga_dash_tracking_type' => 'tracking_type',
								'ga_dash_userapi' => 'user_api',
								'ga_dash_network' => 'network_mode',
								'ga_dash_tableid_network' => 'network_tableid',
								'ga_dash_excludesa' => 'superadmin_tracking',
								'ga_track_exclude' => 'track_exclude',
								'ga_dash_style' => 'theme_color',
			);
			/* @formatter:on */
			if ( is_multisite() ) {
				$options = get_site_option( 'gadash_network_options' );
				if ( $options ) {
					$options = (array) json_decode( $options );
					$options = $this->validate_data( AIWP_Tools::array_keys_rename( $options, $batch ) );
					if ( ! empty( $options['token'] ) ) {
						$options['token'] = AIWP_Tools::encrypt_secret( $options['token'] );
					}
					if ( ! empty( $options['client_secret'] ) ) {
						$options['client_secret'] = AIWP_Tools::encrypt_secret( $options['client_secret'] );
					}
					update_site_option( 'aiwp_network_options', wp_json_encode( $options ) );
					delete_site_option( 'gadash_network_options' );
				}
			}
			$options = get_option( 'gadash_options' );
			if ( $options ) {
				$options = (array) json_decode( $options );
				$options = $this->validate_data( AIWP_Tools::array_keys_rename( $options, $batch ) );
				if ( ! empty( $options['token'] ) ) {
					$options['token'] = AIWP_Tools::encrypt_secret( $options['token'] );
				}
				if ( ! empty( $options['client_secret'] ) ) {
					$options['client_secret'] = AIWP_Tools::encrypt_secret( $options['client_secret'] );
				}
				update_option( 'aiwp_options', wp_json_encode( $options ) );
				delete_option( 'gadash_options' );
			}
		}
	}
}

