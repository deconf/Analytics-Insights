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
if ( ! class_exists( 'AIWP_Backend_Setup' ) ) {

	final class AIWP_Backend_Setup {

		private $aiwp;

		public function __construct() {
			$this->aiwp = AIWP();
			// Styles & Scripts
			add_action( 'admin_enqueue_scripts', array( $this, 'load_styles_scripts' ) );
			// Site Menu
			add_action( 'admin_menu', array( $this, 'site_menu' ) );
			// Network Menu
			add_action( 'network_admin_menu', array( $this, 'network_menu' ) );
			// Settings link
			add_filter( "plugin_action_links_" . plugin_basename( AIWP_DIR . 'analytics-insights.php' ), array( $this, 'settings_link' ) );
			// Gutenberg Block Editor Assets (WP 5.0+)
			add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_block_editor_assets' ) );
			// Site Health Status Test (WP 5.2+)
			add_filter( 'site_status_tests', array( $this, 'register_site_health_tests' ) );
		}

		/**
		 * Add Site Menu
		 */
		public function site_menu() {
			global $wp_version;
			if ( current_user_can( 'manage_options' ) ) {
				include ( AIWP_DIR . 'admin/settings.php' );
				add_menu_page( __( "Analytics Insights", 'analytics-insights' ), __( "Analytics Insights", 'analytics-insights' ), 'manage_options', 'aiwp_settings', array( 'AIWP_Settings', 'general_settings' ), version_compare( $wp_version, '3.8.0', '>=' ) ? 'dashicons-chart-area' : AIWP_URL . 'admin/images/aiwp-icon.png' );
				add_submenu_page( 'aiwp_settings', __( "General Settings", 'analytics-insights' ), __( "General Settings", 'analytics-insights' ), 'manage_options', 'aiwp_settings', array( 'AIWP_Settings', 'general_settings' ) );
				add_submenu_page( 'aiwp_settings', __( "Backend Settings", 'analytics-insights' ), __( "Backend Settings", 'analytics-insights' ), 'manage_options', 'aiwp_backend_settings', array( 'AIWP_Settings', 'backend_settings' ) );
				add_submenu_page( 'aiwp_settings', __( "Frontend Settings", 'analytics-insights' ), __( "Frontend Settings", 'analytics-insights' ), 'manage_options', 'aiwp_frontend_settings', array( 'AIWP_Settings', 'frontend_settings' ) );
				add_submenu_page( 'aiwp_settings', __( "Tracking Code", 'analytics-insights' ), __( "Tracking Code", 'analytics-insights' ), 'manage_options', 'aiwp_tracking_settings', array( 'AIWP_Settings', 'tracking_settings' ) );
				add_submenu_page( 'aiwp_settings', __( "Errors & Debug", 'analytics-insights' ), __( "Errors & Debug", 'analytics-insights' ), 'manage_options', 'aiwp_errors_debugging', array( 'AIWP_Settings', 'errors_debugging' ) );
			}
		}

		/**
		 * Add Network Menu
		 */
		public function network_menu() {
			global $wp_version;
			if ( current_user_can( 'manage_network_options' ) ) {
				include ( AIWP_DIR . 'admin/settings.php' );
				add_menu_page( __( "Analytics Insights", 'analytics-insights' ), "Analytics Insights", 'manage_network_options', 'aiwp_settings', array( 'AIWP_Settings', 'general_settings_network' ), version_compare( $wp_version, '3.8.0', '>=' ) ? 'dashicons-chart-area' : AIWP_URL . 'admin/images/aiwp-icon.png' );
				add_submenu_page( 'aiwp_settings', __( "General Settings", 'analytics-insights' ), __( "General Settings", 'analytics-insights' ), 'manage_network_options', 'aiwp_settings', array( 'AIWP_Settings', 'general_settings_network' ) );
				add_submenu_page( 'aiwp_settings', __( "Errors & Debug", 'analytics-insights' ), __( "Errors & Debug", 'analytics-insights' ), 'manage_network_options', 'aiwp_errors_debugging', array( 'AIWP_Settings', 'errors_debugging' ) );
			}
		}

		/**
		 * Styles & Scripts conditional loading (based on current URI)
		 *
		 * @param
		 *            $hook
		 */
		public function load_styles_scripts( $hook ) {
			$new_hook = explode( '_page_', $hook );
			if ( isset( $new_hook[1] ) ) {
				$new_hook = '_page_' . $new_hook[1];
			} else {
				$new_hook = $hook;
			}
			/*
			 * AIWP UI (Error Indicator Bubble for Admins)
			 */
			if ( ( current_user_can( 'manage_options' ) || current_user_can( 'manage_network_options' ) ) && AIWP_Tools::get_cache( 'api_errors' ) ) {
				wp_enqueue_script( 'aiwp-backend-ui', plugins_url( 'js/ui' . AIWP_Tools::script_debug_suffix() . '.js', __FILE__ ), array( 'jquery' ), AIWP_CURRENT_VERSION, true );
				/* @formatter:off */
				wp_localize_script( 'aiwp-backend-ui', 'aiwp_ui_data', array(
					'ed_bubble' => '!',
				) );
				/* @formatter:on */
			}
			$view_timeshifts = array();
			if ( $this->aiwp->config->options['switch_profile'] && count( $this->aiwp->config->options['ga4_webstreams_list'] ) > 1 ) {
				$views = array();
				foreach ( $this->aiwp->config->options['ga4_webstreams_list'] as $items ) {
					if ( $items[2] ) {
						$views[$items[1]] = sanitize_text_field( AIWP_Tools::strip_protocol( $items[2] ) );
						if ( isset( $items[4] ) ) {
							$view_timeshifts[$items[1]] = (int) $items[4];
						}
					}
				}
			} else {
				$views = false;
			}
			$default_timeshift = AIWP_Tools::get_time_shift();
			$cache_scope = 'b' . get_current_blog_id() . '_u' . get_current_user_id() . '_' . AIWP_Tools::get_cache_ver();
			/*
			 * Main Dashboard Widgets Styles & Scripts
			 */
			$widgets_hooks = array( 'index.php' );
			if ( in_array( $new_hook, $widgets_hooks ) ) {
				if ( AIWP_Tools::check_roles( $this->aiwp->config->options['access_back'] ) && $this->aiwp->config->options['dashboard_widget'] ) {
					if ( $this->aiwp->config->options['ga_target_geomap'] ) {
						$country_codes = AIWP_Tools::get_countrycodes();
						$country_codes = array_flip($country_codes);
						if ( 'None' !== $this->aiwp->config->options['ga_target_geomap'] && isset( $country_codes[$this->aiwp->config->options['ga_target_geomap']] ) ) {
							$region = sanitize_text_field( $country_codes[$this->aiwp->config->options['ga_target_geomap']] );
						} else {
							$region = false;
						}
					} else {
						$region = false;
					}
					add_action( 'admin_head', array( $this, 'preconnect_google_charts' ), 1 );
					wp_enqueue_style( 'aiwp-backend-item-reports', AIWP_URL . 'admin/css/admin-widgets' . AIWP_Tools::script_debug_suffix() . '.css', null, AIWP_CURRENT_VERSION );
					wp_register_script( 'googlecharts', 'https://www.gstatic.com/charts/loader.js', array(), null );
					wp_enqueue_script( 'aiwp-backend-dashboard-reports', AIWP_URL . 'common/js/reports' . AIWP_Tools::script_debug_suffix() . '.js', array( 'jquery', 'googlecharts' ), AIWP_CURRENT_VERSION, true );
					/* @formatter:off */

					$datelist = array(
						'realtime' => __( "Real-Time", 'analytics-insights' ),
						'today' => __( "Today", 'analytics-insights' ),
						'yesterday' => __( "Yesterday", 'analytics-insights' ),
						'7daysAgo' => sprintf( __( "Last %d Days", 'analytics-insights' ), 7 ),
						'14daysAgo' => sprintf( __( "Last %d Days", 'analytics-insights' ), 14 ),
						'30daysAgo' => sprintf( __( "Last %d Days", 'analytics-insights' ), 30 ),
						'90daysAgo' => sprintf( __( "Last %d Days", 'analytics-insights' ), 90 ),
						'365daysAgo' =>  sprintf( _n( "%s Year", "%s Years", 1, 'analytics-insights' ), __('One', 'analytics-insights') ),
						'1095daysAgo' =>  sprintf( _n( "%s Year", "%s Years", 3, 'analytics-insights' ), __('Three', 'analytics-insights') ),
					);

					$reportlist = array(
						'sessions' => __( "Sessions", 'analytics-insights' ),
						'users' => __( "Users", 'analytics-insights' ),
						'organicSearches' => __( "Engagement", 'analytics-insights' ),
						'pageviews' => __( "Page Views", 'analytics-insights' ),
						'visitBounceRate' => __( "Bounce Rate", 'analytics-insights' ),
						'locations' => __( "Location", 'analytics-insights' ),
						'contentpages' =>  __( "Pages", 'analytics-insights' ),
						'landingpages' => __( "Landing Pages", 'analytics-insights' ),
						'referrers' => __( "Referrers", 'analytics-insights' ),
						'searches' => __( "Searches", 'analytics-insights' ),
						'trafficdetails' => __( "Traffic", 'analytics-insights' ),
						'technologydetails' => __( "Technology", 'analytics-insights' ),
						'events' => __( "Events", 'analytics-insights' ),
						'customdefinitions' => __( "Custom Definitions", 'analytics-insights' ),
						'404errors' => __( "404 Errors", 'analytics-insights' ),
					);

					$customdimlist = array(
						'customdim_author' => rtrim( __( "Authors:", 'analytics-insights' ), ':' ),
						'customdim_pubyear' => rtrim( __( "Publication Year:", 'analytics-insights' ), ':' ),
						'customdim_pubmonth' => rtrim( __( "Publication Month:", 'analytics-insights' ), ':' ),
						'customdim_category' => rtrim( __( "Categories:", 'analytics-insights' ), ':' ),
						'customdim_user' => rtrim( __( "User Type:", 'analytics-insights' ), ':' ),
						'customdim_tag' => rtrim( __( "Tags:", 'analytics-insights' ), ':' ),
					);

					$customdim_opt_map = array(
						'customdim_author' => 'ga_author_dimindex',
						'customdim_pubyear' => 'ga_pubyear_dimindex',
						'customdim_pubmonth' => 'ga_pubyearmonth_dimindex',
						'customdim_category' => 'ga_category_dimindex',
						'customdim_user' => 'ga_user_dimindex',
						'customdim_tag' => 'ga_tag_dimindex',
					);
					$default_customdim = 'customdim_author';
					foreach ( $customdim_opt_map as $cd_slug => $cd_opt ) {
						if ( ! empty( $this->aiwp->config->options[ $cd_opt ] ) ) {
							$default_customdim = $cd_slug;
							break;
						}
					}

					$initial_report = $this->preload_dashboard_report( $datelist, $reportlist, $views, $customdimlist, $default_customdim );

					wp_localize_script( 'aiwp-backend-dashboard-reports', 'aiwpItemData', array(
						'ajaxurl' => admin_url( 'admin-ajax.php' ),
						'security' => wp_create_nonce( 'aiwp_backend_item_reports' ),
						'dateList' => $datelist,
						'reportList' => $reportlist,
						'customDimList' => $customdimlist,
						'defaultCustomDim' => $default_customdim,
						'i18n' => array(
							__( "A JavaScript Error is blocking plugin resources!", 'analytics-insights' ), //0
							__( "Traffic Mediums", 'analytics-insights' ),
							__( "Visitor Type", 'analytics-insights' ),
							__( "Search Engines", 'analytics-insights' ),
							__( "Language", 'analytics-insights' ),
							__( "Sessions", 'analytics-insights' ),
							__( "Users", 'analytics-insights' ),
							__( "Page Views", 'analytics-insights' ),
							__( "Bounce Rate", 'analytics-insights' ),
							__( "Session Duration", 'analytics-insights' ),
							__( "Pages/Session", 'analytics-insights' ),
							__( "Invalid response", 'analytics-insights' ),
							__( "Error:", 'analytics-insights' ),
							__( "Processing data, please check again in a few hours", 'analytics-insights' ),
							__( "report generated by", 'analytics-insights' ), //14
							__( "This plugin needs an authorization:", 'analytics-insights' ) . ' <a href="' . esc_url( menu_page_url( 'aiwp_settings', false ) ) . '">' . __( "authorize the plugin", 'analytics-insights' ) . '</a>.',
							__( "Browser", 'analytics-insights' ), //16
							__( "Operating System", 'analytics-insights' ),
							__( "Screen Resolution", 'analytics-insights' ),
							__( "Mobile Brand", 'analytics-insights' ),
							__( "REFERRALS", 'analytics-insights' ), //20
							__( "KEYWORDS", 'analytics-insights' ),
							__( "SOCIAL", 'analytics-insights' ),
							__( "CAMPAIGN", 'analytics-insights' ),
							__( "DIRECT", 'analytics-insights' ),
							__( "NEW", 'analytics-insights' ), //25
							__( "Organic Search", 'analytics-insights' ),
							__( "Engaged Sessions", 'analytics-insights' ),
							__( "Total Engagement", 'analytics-insights' ),
							__( "Session Duration", 'analytics-insights' ),
							__( "", 'analytics-insights' ),
							__( "Search ...", 'analytics-insights' ), //31
							__( "DESKTOP", 'analytics-insights' ), //32
							__( "MOBILE", 'analytics-insights' ), //33
							__( "TABLET", 'analytics-insights' ), //34
							__( "USERS IN LAST 30 MINUTES", 'analytics-insights' ), //35
						),
						'rtLimitPages' => $this->aiwp->config->options['ga_realtime_pages'],
						'colorVariations' => AIWP_Tools::variations( sanitize_text_field( $this->aiwp->config->options['theme_color'] ) ),
						'region' => $region,
						'mapsApiKey' => apply_filters( 'aiwp_maps_api_key', sanitize_text_field( $this->aiwp->config->options['maps_api_key'] ) ),
						'language' => get_bloginfo( 'language' ),
						'viewList' => $views,
						'scope' => 'admin-widgets',
						'hasDashicons' => (bool) wp_style_is( 'dashicons', 'registered' ),
						'cacheScope' => $cache_scope,
						'timeshift' => $default_timeshift,
						'viewTimeshifts' => $view_timeshifts,
						'initialReport' => $initial_report,
					)

					);
					/* @formatter:on */
				}
			}
			/*
			 * Posts/Pages List Styles & Scripts
			 */
			$contentstats_hooks = array( 'edit.php' );
			if ( in_array( $hook, $contentstats_hooks ) ) {
				$current_pt = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post';
				$allowed_pts = isset( $this->aiwp->config->options['backend_item_post_types'] ) && is_array( $this->aiwp->config->options['backend_item_post_types'] )
					? $this->aiwp->config->options['backend_item_post_types']
					: array( 'post', 'page' );
				if ( AIWP_Tools::check_roles( $this->aiwp->config->options['access_back'] ) && $this->aiwp->config->options['backend_item_reports'] && in_array( $current_pt, $allowed_pts, true ) ) {
					if ( $this->aiwp->config->options['ga_target_geomap'] ) {
						$country_codes = AIWP_Tools::get_countrycodes();
						$country_codes = array_flip($country_codes);
						if ( 'None' !== $this->aiwp->config->options['ga_target_geomap'] && isset( $country_codes[$this->aiwp->config->options['ga_target_geomap']] ) ) {
							$region = sanitize_text_field($country_codes[$this->aiwp->config->options['ga_target_geomap']]);
						} else {
							$region = false;
						}
					} else {
						$region = false;
					}
					wp_enqueue_style( 'aiwp-backend-item-reports', AIWP_URL . 'admin/css/item-reports' . AIWP_Tools::script_debug_suffix() . '.css', null, AIWP_CURRENT_VERSION );
					wp_enqueue_script( 'aiwp-backend-item-reports', AIWP_URL . 'common/js/reports' . AIWP_Tools::script_debug_suffix() . '.js', array( 'jquery' ), AIWP_CURRENT_VERSION, true );
					/* @formatter:off */
					wp_localize_script( 'aiwp-backend-item-reports', 'aiwpItemData', array(
						'ajaxurl' => admin_url( 'admin-ajax.php' ),
						'security' => wp_create_nonce( 'aiwp_backend_item_reports' ),
						'dateList' => array(
							'today' => __( "Today", 'analytics-insights' ),
							'yesterday' => __( "Yesterday", 'analytics-insights' ),
							'7daysAgo' => sprintf( __( "Last %d Days", 'analytics-insights' ), 7 ),
							'14daysAgo' => sprintf( __( "Last %d Days", 'analytics-insights' ), 14 ),
							'30daysAgo' => sprintf( __( "Last %d Days", 'analytics-insights' ), 30 ),
							'90daysAgo' => sprintf( __( "Last %d Days", 'analytics-insights' ), 90 ),
							'365daysAgo' =>  sprintf( _n( "%s Year", "%s Years", 1, 'analytics-insights' ), __('One', 'analytics-insights') ),
							'1095daysAgo' =>  sprintf( _n( "%s Year", "%s Years", 3, 'analytics-insights' ), __('Three', 'analytics-insights') ),
						),
						'reportList' => array(
							'uniquePageviews' => __( "Sessions", 'analytics-insights' ),
							'users' => __( "Users", 'analytics-insights' ),
							'organicSearches' => __( "Engagement", 'analytics-insights' ),
							'pageviews' => __( "Page Views", 'analytics-insights' ),
							'visitBounceRate' => __( "Bounce Rate", 'analytics-insights' ),
							'locations' => __( "Location", 'analytics-insights' ),
							'referrers' => __( "Referrers", 'analytics-insights' ),
							'searches' => __( "Searches", 'analytics-insights' ),
							'trafficdetails' => __( "Traffic", 'analytics-insights' ),
							'technologydetails' => __( "Technology", 'analytics-insights' ),
							'events' => __( "Events", 'analytics-insights' ),
						),
						'customDimList' => false,
						'i18n' => array(
							__( "A JavaScript Error is blocking plugin resources!", 'analytics-insights' ), //0
							__( "Traffic Mediums", 'analytics-insights' ),
							__( "Visitor Type", 'analytics-insights' ),
							__( "Search Engines", 'analytics-insights' ),
							__( "Language", 'analytics-insights' ),
							__( "Sessions", 'analytics-insights' ),
							__( "Users", 'analytics-insights' ),
							__( "Page Views", 'analytics-insights' ),
							__( "Bounce Rate", 'analytics-insights' ),
							__( "Session Duration", 'analytics-insights' ),
							__( "Pages/Session", 'analytics-insights' ),
							__( "Invalid response", 'analytics-insights' ),
							__( "Error:", 'analytics-insights' ),
							__( "Processing data, please check again in a few hours", 'analytics-insights' ),
							__( "report generated by", 'analytics-insights' ), //14
							__( "This plugin needs an authorization:", 'analytics-insights' ) . ' <a href="' . esc_url( menu_page_url( 'aiwp_settings', false ) ) . '">' . __( "authorize the plugin", 'analytics-insights' ) . '</a>.',
							__( "Browser", 'analytics-insights' ), //16
							__( "Operating System", 'analytics-insights' ),
							__( "Screen Resolution", 'analytics-insights' ),
							__( "Mobile Brand", 'analytics-insights' ), //19
							__( "Future Use", 'analytics-insights' ),
							__( "Future Use", 'analytics-insights' ),
							__( "Future Use", 'analytics-insights' ),
							__( "Future Use", 'analytics-insights' ),
							__( "Future Use", 'analytics-insights' ),
							__( "Future Use", 'analytics-insights' ), //25
							__( "Organic Search", 'analytics-insights' ),
							__( "Engaged Sessions", 'analytics-insights' ),
							__( "Total Engagement", 'analytics-insights' ),
							__( "", 'analytics-insights' ),
							__( "", 'analytics-insights' ),
							__( "Search ...", 'analytics-insights' ), //31
						),
						'colorVariations' => AIWP_Tools::variations( $this->aiwp->config->options['theme_color'] ),
						'region' => $region,
						'mapsApiKey' => apply_filters( 'aiwp_maps_api_key', sanitize_text_field( $this->aiwp->config->options['maps_api_key'] ) ),
						'language' => get_bloginfo( 'language' ),
						'viewList' => false,
						'scope' => 'admin-item',
						'hasDashicons' => (bool) wp_style_is( 'dashicons', 'registered' ),
						'chartsLoaderUrl' => 'https://www.gstatic.com/charts/loader.js',
						'cacheScope' => $cache_scope,
						'timeshift' => $default_timeshift,
						)
					);
					/* @formatter:on */
				}
			}
			/*
			 * Settings Styles & Scripts
			 */
			$settings_hooks = array( '_page_aiwp_settings', '_page_aiwp_backend_settings', '_page_aiwp_frontend_settings', '_page_aiwp_tracking_settings', '_page_aiwp_errors_debugging' );
			if ( in_array( $new_hook, $settings_hooks, true ) ) {
				wp_enqueue_style( 'aiwp', AIWP_URL . 'admin/css/aiwp' . AIWP_Tools::script_debug_suffix() . '.css', null, AIWP_CURRENT_VERSION );
				wp_enqueue_style( 'wp-color-picker' );
				wp_enqueue_script( 'wp-color-picker' );
				wp_enqueue_script( 'wp-color-picker-script-handle', plugins_url( 'js/wp-color-picker-script' . AIWP_Tools::script_debug_suffix() . '.js', __FILE__ ), array( 'wp-color-picker' ), AIWP_CURRENT_VERSION, true );
				wp_enqueue_script( 'aiwp-settings', plugins_url( 'js/settings' . AIWP_Tools::script_debug_suffix() . '.js', __FILE__ ), array( 'jquery' ), AIWP_CURRENT_VERSION, true );
			}
		}

		/**
		 * Add "Settings" link in Plugins List
		 *
		 * @param
		 *            $links
		 * @return array
		 */
		public function preconnect_google_charts() {
			echo '<link rel="preconnect" href="https://www.gstatic.com" crossorigin />' . "\n";
		}

		private function preload_dashboard_report( $datelist, $reportlist, $views, $customdimlist = array(), $default_customdim = 'customdim_author' ) {
			if ( empty( $this->aiwp->config->options['token'] ) || empty( $this->aiwp->config->options['webstream_jail'] ) ) {
				return null;
			}
			$hidden_boxes = function_exists( 'get_user_option' ) ? get_user_option( 'metaboxhidden_dashboard' ) : array();
			if ( is_array( $hidden_boxes ) && in_array( 'aiwp-widget', $hidden_boxes, true ) ) {
				return null;
			}
			if ( empty( $_COOKIE['aiwp_wg_default_metric'] ) || empty( $_COOKIE['aiwp_wg_default_dimension'] ) || empty( $_COOKIE['aiwp_wg_default_swmetric'] ) ) {
				$init_report = 'sessions';
				$init_period = '30daysAgo';
				$init_swmetric = 'sessions';
			} else {
				$c_rep = sanitize_text_field( wp_unslash( $_COOKIE['aiwp_wg_default_metric'] ) );
				$c_per = sanitize_text_field( wp_unslash( $_COOKIE['aiwp_wg_default_dimension'] ) );
				$c_swm = sanitize_text_field( wp_unslash( $_COOKIE['aiwp_wg_default_swmetric'] ) );
				$init_report = isset( $reportlist[ $c_rep ] ) ? $c_rep : 'sessions';
				$init_period = isset( $datelist[ $c_per ] ) ? $c_per : 'realtime';
				$init_swmetric = in_array( $c_swm, array( 'sessions', 'users', 'pageviews' ), true ) ? $c_swm : 'sessions';
			}
			if ( 'realtime' === $init_period ) {
				return null;
			}
			if ( is_array( $views ) && ! empty( $views ) ) {
				$c_view = isset( $_COOKIE['aiwp_wg_default_view'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['aiwp_wg_default_view'] ) ) : '';
				if ( $c_view && isset( $views[ $c_view ] ) ) {
					$init_view = $c_view;
				} else {
					$vkeys = array_keys( $views );
					$init_view = $vkeys[0];
				}
				$init_project_id = $init_view;
			} else {
				$init_view = false;
				$init_project_id = $this->aiwp->config->options['webstream_jail'];
			}
			if ( 'today' === $init_period ) {
				$init_from = 'today';
				$init_to = 'today';
			} else if ( 'yesterday' === $init_period ) {
				$init_from = 'yesterday';
				$init_to = 'yesterday';
			} else {
				$init_from = $init_period;
				$init_to = 'yesterday';
			}
			if ( in_array( $init_report, array( 'referrers', 'contentpages', 'landingpages', 'searches' ), true ) ) {
				$init_queries = array( 'channelGrouping', $init_report );
			} else if ( 'events' === $init_report ) {
				$init_queries = array( 'eventssummary', 'events' );
			} else if ( 'customdefinitions' === $init_report ) {
				if ( 'pageviews' === $init_swmetric ) {
					$init_swmetric = 'sessions';
				}
				$c_cdim = isset( $_COOKIE['aiwp_wg_default_customdim'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['aiwp_wg_default_customdim'] ) ) : $default_customdim;
				$init_cdim = ( is_array( $customdimlist ) && isset( $customdimlist[ $c_cdim ] ) ) ? $c_cdim : $default_customdim;
				$init_queries = array( $init_cdim );
			} else if ( '404errors' === $init_report || 'locations' === $init_report ) {
				$init_queries = array( $init_report );
			} else if ( 'trafficdetails' === $init_report ) {
				$init_queries = array( 'channelGrouping', 'medium', 'visitorType', 'source', 'socialNetwork' );
			} else if ( 'technologydetails' === $init_report ) {
				$init_queries = array( 'deviceCategory', 'browser', 'operatingSystem', 'screenResolution', 'mobileDeviceBranding' );
			} else {
				$init_queries = array( $init_report, 'bottomstats' );
			}
			$cache_reader = new AIWP_GAPI_Controller( true );
			$preloaded = $cache_reader->get_from_cache_only( $init_project_id, $init_queries, $init_from, $init_to, '', $init_swmetric );
			if ( ! is_array( $preloaded ) ) {
				return null;
			}
			return array(
				'projectId' => $init_view,
				'from'      => $init_from,
				'to'        => $init_to,
				'query'     => implode( ',', $init_queries ),
				'metric'    => $init_swmetric,
				'data'      => $preloaded,
			);
		}

		public function enqueue_block_editor_assets() {
			if ( ! function_exists( 'register_block_type' ) ) {
				return;
			}
			wp_enqueue_style( 'aiwp-front-widget', AIWP_URL . 'front/css/widgets' . AIWP_Tools::script_debug_suffix() . '.css', null, AIWP_CURRENT_VERSION );
			$theme_color = ( isset( $this->aiwp->config->options['theme_color'] ) && preg_match( '/^#[a-f0-9]{6}$/i', $this->aiwp->config->options['theme_color'] ) )
				? $this->aiwp->config->options['theme_color']
				: '#1d7cf7';
			$editor_dep = wp_script_is( 'wp-block-editor', 'registered' ) ? 'wp-block-editor' : 'wp-editor';
			wp_enqueue_script(
				'aiwp-stats-block-editor',
				plugins_url( 'js/block' . AIWP_Tools::script_debug_suffix() . '.js', __FILE__ ),
				array( 'wp-blocks', 'wp-element', 'wp-components', $editor_dep ),
				AIWP_CURRENT_VERSION,
				true
			);
			wp_localize_script( 'aiwp-stats-block-editor', 'aiwpBlockEditorData', array(
				'themeColor' => $theme_color,
				'i18n'       => array(
					'blockTitle'   => __( 'Analytics Insights Stats', 'analytics-insights' ),
					'blockDesc'    => __( 'Display Google Analytics 4 traffic chart and session totals.', 'analytics-insights' ),
					'panelTitle'   => __( 'Widget Settings', 'analytics-insights' ),
					'titleLabel'   => __( 'Title:', 'analytics-insights' ),
					'defaultTitle' => __( 'Google Analytics Stats', 'analytics-insights' ),
					'displayLbl'   => __( 'Display:', 'analytics-insights' ),
					'disp1'        => __( 'Chart & Totals', 'analytics-insights' ),
					'disp2'        => __( 'Chart', 'analytics-insights' ),
					'disp3'        => __( 'Totals', 'analytics-insights' ),
					'periodLbl'    => __( 'Stats for:', 'analytics-insights' ),
					'last7'        => sprintf( __( 'Last %d Days', 'analytics-insights' ), 7 ),
					'last14'       => sprintf( __( 'Last %d Days', 'analytics-insights' ), 14 ),
					'last30'       => sprintf( __( 'Last %d Days', 'analytics-insights' ), 30 ),
					'anonimLbl'    => __( 'Anonymize stats', 'analytics-insights' ),
					'creditsLbl'   => __( 'Give credits', 'analytics-insights' ),
					'periodCard'   => rtrim( __( 'Period:', 'analytics-insights' ), ':' ),
					'sessionsCard' => rtrim( __( 'Sessions:', 'analytics-insights' ), ':' ),
					'generatedBy'  => __( 'generated by', 'analytics-insights' ),
					'previewNote'  => __( 'Live GA4 statistics load automatically on the frontend.', 'analytics-insights' ),
				),
			) );
		}

		public function register_site_health_tests( $tests ) {
			if ( ! is_array( $tests ) ) {
				return $tests;
			}
			$tests['direct']['aiwp_ga4_status'] = array(
				'label' => __( 'Analytics Insights GA4 Connection', 'analytics-insights' ),
				'test'  => array( $this, 'run_site_health_test' ),
			);
			return $tests;
		}

		public function run_site_health_test() {
			$opts = $this->aiwp->config->options;
			$is_net = ( is_multisite() && ! empty( $opts['network_mode'] ) );
			$settings_url = $is_net ? network_admin_url( 'admin.php?page=aiwp_settings' ) : admin_url( 'admin.php?page=aiwp_settings' );
			$tracking_url = admin_url( 'admin.php?page=aiwp_tracking_settings' );
			$debug_url = $is_net ? network_admin_url( 'admin.php?page=aiwp_errors_debugging' ) : admin_url( 'admin.php?page=aiwp_errors_debugging' );

			$result = array(
				'label'       => __( 'Analytics Insights is connected to Google Analytics 4', 'analytics-insights' ),
				'status'      => 'good',
				'badge'       => array(
					'label' => __( 'Analytics', 'analytics-insights' ),
					'color' => 'blue',
				),
				'description' => '<p>' . esc_html__( 'Your Google Analytics 4 connection, local report cache, and tracking configuration are operating normally.', 'analytics-insights' ) . '</p>',
				'actions'     => '',
				'test'        => 'aiwp_ga4_status',
			);

			$api_error = AIWP_Tools::get_cache( 'api_errors' );
			if ( is_array( $api_error ) && ! empty( $api_error[0] ) ) {
				$err_code = (string) $api_error[0];
				$is_auth_err = in_array( $err_code, array( 'invalid_grant', 'invalid_token', '401', '403' ), true );
				$result['status'] = $is_auth_err ? 'critical' : 'recommended';
				$result['badge']['color'] = $is_auth_err ? 'red' : 'orange';
				$result['label'] = __( 'Analytics Insights detected a Google Analytics API error', 'analytics-insights' );
				$result['description'] = '<p>' . sprintf(
					esc_html__( 'The last Google Analytics API request returned error code %s. Check your authorization status or inspect the error log for details.', 'analytics-insights' ),
					'<code>' . esc_html( $err_code ) . '</code>'
				) . '</p>';
				$result['actions'] = sprintf(
					'<p><a href="%s">%s</a></p>',
					esc_url( $debug_url ),
					esc_html__( 'View Analytics Insights Errors & Debug', 'analytics-insights' )
				);
				return $result;
			}

			$needs_ga4_connection = ( 'ga4tracking' === $opts['tracking_type'] || ! empty( $opts['dashboard_widget'] ) || ! empty( $opts['backend_item_reports'] ) || ! empty( $opts['frontend_item_reports'] ) );
			if ( $needs_ga4_connection && empty( $opts['token'] ) ) {
				$result['status'] = 'recommended';
				$result['badge']['color'] = 'orange';
				$result['label'] = __( 'Analytics Insights is not authorized with Google Analytics', 'analytics-insights' );
				$result['description'] = '<p>' . esc_html__( 'Authorize the plugin to activate automatic GA4 gtag.js tracking and view traffic reports in your WordPress Dashboard.', 'analytics-insights' ) . '</p>';
				$result['actions'] = sprintf(
					'<p><a href="%s">%s</a></p>',
					esc_url( $settings_url ),
					esc_html__( 'Authorize Analytics Insights', 'analytics-insights' )
				);
				return $result;
			}

			if ( ! empty( $opts['token'] ) && empty( $opts['webstream_jail'] ) ) {
				$result['status'] = 'recommended';
				$result['badge']['color'] = 'orange';
				$result['label'] = __( 'No default GA4 Web Data Stream is selected', 'analytics-insights' );
				$result['description'] = '<p>' . esc_html__( 'Analytics Insights is authorized, but no GA4 Web Data Stream has been selected yet.', 'analytics-insights' ) . '</p>';
				$result['actions'] = sprintf(
					'<p><a href="%s">%s</a></p>',
					esc_url( $settings_url ),
					esc_html__( 'Select GA4 Web Data Stream', 'analytics-insights' )
				);
				return $result;
			}

			if ( 'tagmanager' === $opts['tracking_type'] && empty( $opts['web_containerid'] ) ) {
				$result['status'] = 'recommended';
				$result['badge']['color'] = 'orange';
				$result['label'] = __( 'Google Tag Manager Container ID is missing', 'analytics-insights' );
				$result['description'] = '<p>' . esc_html__( 'Tracking Type is set to Tag Manager, but no Web Container ID has been configured.', 'analytics-insights' ) . '</p>';
				$result['actions'] = sprintf(
					'<p><a href="%s">%s</a></p>',
					esc_url( $tracking_url ),
					esc_html__( 'Configure Tracking Code', 'analytics-insights' )
				);
				return $result;
			}

			if ( ! empty( $opts['webstream_jail'] ) && ! empty( $opts['ga4_webstreams_list'] ) ) {
				$stream = AIWP_Tools::get_selected_profile( $opts['ga4_webstreams_list'], $opts['webstream_jail'] );
				if ( is_array( $stream ) && ! empty( $stream[3] ) ) {
					$result['description'] = '<p>' . sprintf(
						esc_html__( 'Connected to GA4 Measurement ID %s.', 'analytics-insights' ),
						'<code>' . esc_html( $stream[3] ) . '</code>'
					) . '</p>';
				}
			}

			return $result;
		}

		public function settings_link( $links ) {
			$settings_link = '<a href="' . esc_url( get_admin_url( null, 'admin.php?page=aiwp_settings' ) ) . '">' . __( "Settings", 'analytics-insights' ) . '</a>';
			array_unshift( $links, $settings_link );
			return $links;
		}
	}
}
