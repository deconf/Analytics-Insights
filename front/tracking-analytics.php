<?php
/**
 * Author: Alin Marcu
 * Author URI: https://deconf.com
 * Copyright 2017 Alin Marcu
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) )
	exit();
if ( ! class_exists( 'AIWP_Tracking_Analytics_Base' ) ) {

	class AIWP_Tracking_Analytics_Base {

		protected $aiwp;

		protected $gaid;

		protected $mid;

		public function __construct() {
			$this->aiwp = AIWP();
			if ( $this->aiwp->config->options['webstream_jail'] ) {
				$webstream = AIWP_Tools::get_selected_profile( $this->aiwp->config->options['ga4_webstreams_list'], $this->aiwp->config->options['webstream_jail'] );
				if ( isset( $webstream[3] ) ){
					$this->mid = sanitize_text_field( $webstream[3] );
				} else {
					$this->mid = '';
				}
			} else {
				$this->mid = '';
			}
			if( 'ga4tracking' == $this->aiwp->config->options ['tracking_type'] ){
				$this->gaid = $this->mid;
			}
		}

		protected function build_custom_dimensions() {
			$custom_dimensions = array();
			if ( $this->aiwp->config->options['ga_author_dimindex'] && ( is_single() || is_page() ) ) {
				global $post;
				$author_id = $post->post_author;
				$author_name = get_the_author_meta( 'display_name', $author_id );
				$index = (int) $this->aiwp->config->options['ga_author_dimindex'];
				$custom_dimensions[$index] = sanitize_text_field( $author_name );
			}
			if ( $this->aiwp->config->options['ga_pubyear_dimindex'] && is_single() ) {
				global $post;
				$date = get_the_date( 'Y', $post->ID );
				$index = (int) $this->aiwp->config->options['ga_pubyear_dimindex'];
				$custom_dimensions[$index] = (int) $date;
			}
			if ( $this->aiwp->config->options['ga_pubyearmonth_dimindex'] && is_single() ) {
				global $post;
				$date = get_the_date( 'Y-m', $post->ID );
				$index = (int) $this->aiwp->config->options['ga_pubyearmonth_dimindex'];
				$custom_dimensions[$index] = sanitize_text_field( $date );
			}
			if ( $this->aiwp->config->options['ga_category_dimindex'] && is_category() ) {
				$fields = array();
				$index = (int) $this->aiwp->config->options['ga_category_dimindex'];
				$custom_dimensions[$index] = sanitize_text_field( single_tag_title( '', false ) );
			}
			if ( $this->aiwp->config->options['ga_category_dimindex'] && is_single() ) {
				global $post;
				$categories = get_the_category( $post->ID );
				foreach ( $categories as $category ) {
					$index = (int) $this->aiwp->config->options['ga_category_dimindex'];
					$custom_dimensions[$index] = sanitize_text_field( $category->name );
					break;
				}
			}
			if ( $this->aiwp->config->options['ga_tag_dimindex'] && is_single() ) {
				global $post;
				$fields = array();
				$post_tags_list = '';
				$post_tags_array = get_the_tags( $post->ID );
				if ( $post_tags_array ) {
					foreach ( $post_tags_array as $tag ) {
						$post_tags_list .= sanitize_text_field( $tag->name ) . ', ';
					}
				}
				$post_tags_list = rtrim( $post_tags_list, ', ' );
				if ( $post_tags_list ) {
					$index = (int) $this->aiwp->config->options['ga_tag_dimindex'];
					$custom_dimensions[$index] = sanitize_text_field( $post_tags_list );
				}
			}
			if ( $this->aiwp->config->options['ga_user_dimindex'] ) {
				$fields = array();
				$index = (int) $this->aiwp->config->options['ga_user_dimindex'];
				$custom_dimensions[$index] = is_user_logged_in() ? 'registered' : 'guest';
			}
			return $custom_dimensions;
		}

		protected function is_event_tracking( $with_pagescrolldepth = true ) {
			if ( $this->aiwp->config->options['ga_event_tracking'] || $this->aiwp->config->options['ga_aff_tracking'] || $this->aiwp->config->options['ga_hash_tracking'] || $this->aiwp->config->options['ga_formsubmit_tracking'] ) {
				return true;
			}
			if ( $this->aiwp->config->options['ga_pagescrolldepth_tracking'] && $with_pagescrolldepth ) {
				return true;
			}
			return false;
		}
	}
}
if ( ! class_exists( 'AIWP_Tracking_Analytics_Common' ) ) {

	class AIWP_Tracking_Analytics_Common extends AIWP_Tracking_Analytics_Base {

		protected $commands;

		public function __construct() {
			parent::__construct();
		}

		/**
		 * Styles & Scripts load
		 */
		public function load_scripts() {
			if ( $this->is_event_tracking() ) {

				if ( $this->aiwp->config->options['amp_tracking_analytics'] && AIWP_Tools::is_amp() ) {
					return;
				}

				global $wp_version;
				$can_defer = ( function_exists( 'wp_script_add_data' ) && version_compare( $wp_version, '6.3', '>=' ) );
				$in_footer = (bool) $this->aiwp->config->options['trackingevents_infooter'];
				$events_deps = array();

				if ( $this->aiwp->config->options['ga_pagescrolldepth_tracking'] ) {
					wp_enqueue_script( 'aiwp-pagescrolldepth-tracking', AIWP_URL . 'front/js/tracking-scrolldepth' . AIWP_Tools::script_debug_suffix() . '.js', array(), AIWP_CURRENT_VERSION, $in_footer );
					if ( $can_defer ) {
						wp_script_add_data( 'aiwp-pagescrolldepth-tracking', 'strategy', 'defer' );
					}
					$events_deps[] = 'aiwp-pagescrolldepth-tracking';
				}

				$root_domain = AIWP_Tools::get_root_domain();
				wp_enqueue_script( 'aiwp-tracking-analytics-events', AIWP_URL . 'front/js/tracking-analytics-events' . AIWP_Tools::script_debug_suffix() . '.js', $events_deps, AIWP_CURRENT_VERSION, $in_footer );
				if ( $can_defer ) {
					wp_script_add_data( 'aiwp-tracking-analytics-events', 'strategy', 'defer' );
				}

				/* @formatter:off */
				wp_localize_script( 'aiwp-tracking-analytics-events', 'aiwpUAEventsData', array(
					'options' => array(
						'event_tracking' => $this->aiwp->config->options['ga_event_tracking'],
						'event_downloads' => sanitize_text_field($this->aiwp->config->options['ga_event_downloads']),
						'event_bouncerate' => $this->aiwp->config->options['ga_event_bouncerate'],
						'aff_tracking' => $this->aiwp->config->options['ga_aff_tracking'],
						'event_affiliates' =>  sanitize_text_field($this->aiwp->config->options['ga_event_affiliates']),
						'hash_tracking' =>  $this->aiwp->config->options ['ga_hash_tracking'],
						'root_domain' => sanitize_text_field( $root_domain ),
						'event_timeout' => apply_filters( 'aiwp_analyticsevents_timeout', 100 ),
						'event_precision' => $this->aiwp->config->options['ga_event_precision'],
						'event_formsubmit' =>  $this->aiwp->config->options ['ga_formsubmit_tracking'],
						'ga_pagescrolldepth_tracking' => $this->aiwp->config->options['ga_pagescrolldepth_tracking'],
						'global_site_tag' => 'ga4tracking' == $this->aiwp->config->options ['tracking_type'],
					),
				)
				);
				/* @formatter:on */
			}
		}

		/**
		 * Sanitizes the output of commands in the tracking code
		 * @param string $value
		 * @return string
		 */
		protected function filter( $value, $is_dim = false ) {
			if ( is_bool( $value ) ) {
				return $value ? 'true' : 'false';
			}
			if ( ( 'true' === $value || 'false' === $value ) && ! $is_dim ) {
				return $value;
			}
			if ( is_numeric( $value ) && ! $is_dim ) {
				return (string) ( 0 + $value );
			}
			if ( is_string( $value ) && ( ( '[' === substr( $value, 0, 1 ) && ']' === substr( $value, -1 ) ) || ( '{' === substr( $value, 0, 1 ) && '}' === substr( $value, -1 ) ) ) ) {
				$decoded = json_decode( $value, true );
				if ( null !== $decoded ) {
					return wp_json_encode( $decoded, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
				}
			}
			return wp_json_encode( (string) $value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		}

		/**
		 * Retrieves the commands
		 */
		public function get() {
			return $this->commands;
		}

		/**
		 * Stores the commands
		 * @param array $commands
		 */
		public function set( $commands ) {
			$this->commands = $commands;
		}

		/**
		 * Formats the command before being added to the commands
		 * @param string $command
		 * @param array $fields
		 * @param string $fieldsobject
		 * @return array
		 */
		public function prepare( $command, $fields, $fieldsobject = null ) {
			return array( 'command' => $command, 'fields' => $fields, 'fieldsobject' => $fieldsobject );
		}

		/**
		 * Adds a formatted command to commands
		 * @param string $command
		 * @param array $fields
		 * @param string $fieldsobject
		 */
		protected function add( $command, $fields, $fieldsobject = null ) {
			$this->commands[] = $this->prepare( $command, $fields, $fieldsobject );
		}
	}
}

if ( ! class_exists( 'AIWP_Tracking_GlobalSiteTag' ) ) {

	class AIWP_Tracking_GlobalSiteTag extends AIWP_Tracking_Analytics_Common {

		public function __construct() {
			parent::__construct();

			add_action( 'wp_enqueue_scripts', array( $this, 'load_scripts' ) );

			if ( $this->aiwp->config->options['trackingcode_infooter'] ) {
				add_action( 'wp_footer', array( $this, 'output' ), 99 );
			} else {
				add_action( 'wp_head', array( $this, 'output' ), 99 );
			}
		}

		/**
		 * Builds the commands based on user's options
		 */
		private function build_commands() {
			$fields = array();
			$fieldsobject = array();
			$fields['trackingId'] = sanitize_text_field( $this->gaid );
			$custom_dimensions = $this->build_custom_dimensions();

			if ( ! empty( $this->aiwp->config->options['ga_cookiedomain'] ) ) {
				$fieldsobject['cookie_domain'] = sanitize_text_field( $this->aiwp->config->options['ga_cookiedomain'] );
			}
			if ( ! empty( $this->aiwp->config->options['ga_cookiename'] ) ) {
				$fieldsobject['cookie_name'] = sanitize_text_field( $this->aiwp->config->options['ga_cookiename'] );
			}
			if ( ! empty( $this->aiwp->config->options['ga_cookieexpires'] ) ) {
				$fieldsobject['cookie_expires'] = (int) $this->aiwp->config->options['ga_cookieexpires'];
			}

			switch ( $this->aiwp->config->options['ga_samesite'] ) { // make sure we have a valid request
				case 'Strict' :
					$fieldsobject['cookie_flags'] = 'SameSite=Strict';
					break;
				case 'Lax' :
					$fieldsobject['cookie_flags'] = 'SameSite=Lax';
					break;
				case 'None' :
					$fieldsobject['cookie_flags'] = 'SameSite=None;Secure';
					break;
			}

			if ( $this->aiwp->config->options['ga_crossdomain_tracking'] && '' != $this->aiwp->config->options['ga_crossdomain_list'] ) {
				$raw_domains = explode( ',', sanitize_text_field( $this->aiwp->config->options['ga_crossdomain_list'] ) );
				$clean_domains = array();
				foreach ( $raw_domains as $dom ) {
					$dom = preg_replace( '/[^a-zA-Z0-9\.\-]/', '', trim( $dom ) );
					if ( '' !== $dom ) {
						$clean_domains[] = $dom;
					}
				}
				if ( ! empty( $clean_domains ) ) {
					$fieldsobject['linker'] = wp_json_encode( array( 'domains' => $clean_domains ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
				}
			}
			if ( $this->aiwp->config->options['ga_enhanced_links'] ) {
				$fieldsobject['link_attribution'] = 'true';
			}
			if ( 100 != $this->aiwp->config->options['ga_user_samplerate'] ) {
				$fieldsobject['sample_rate'] = (int) $this->aiwp->config->options['ga_user_samplerate'];
			}
			if ( ! empty( $custom_dimensions ) ) {
				$cmap = array();
				foreach ( $custom_dimensions as $index => $value ) {
					$idx_int = (int) $index;
					$cmap[ 'dimension' . $idx_int ] = 'aiwp_dim_' . $idx_int;
				}
				$fieldsobject['custom_map'] = wp_json_encode( $cmap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
			}

			$this->add( 'config', $fields, $fieldsobject );

			if ( ! empty( $custom_dimensions ) ) {
				$fields = array();
				$fieldsobject = array();
				$fields['event_name'] = 'aiwp_dimensions';
				foreach ( $custom_dimensions as $index => $value ) {
					$fieldsobject['aiwp_dim_' . (int) $index] = $value;
				}
				$this->add( 'event', $fields, $fieldsobject );
			}

			do_action( 'aiwp_gtag_commands', $this );
		}

		/**
		 * Outputs the Google Analytics tracking code
		 */
		public function output() {
			if ( AIWP_Tools::is_amp() ) {
				return;
			}
			$this->commands = array();
			$this->build_commands();
			$trackingcode = '';
			foreach ( $this->commands as $set ) {
				$command = preg_replace( '/[^a-zA-Z0-9_\.]/', '', (string) $set['command'] );
				$fields = '';
				foreach ( $set['fields'] as $fieldkey => $fieldvalue ) {
					$fieldvalue = $this->filter( $fieldvalue );
					$fields .= ", " . $fieldvalue;
				}
				if ( $set['fieldsobject'] ) {
					$fieldsobject = ", {\n\t";
					foreach ( $set['fieldsobject'] as $fieldkey => $fieldvalue ) {
						if ( false === strpos( $fieldkey, 'aiwp_' ) ) {
							$fieldvalue = $this->filter( $fieldvalue );
						} else {
							$fieldvalue = $this->filter( $fieldvalue, true );
						}
						$fieldkey = $this->filter( $fieldkey );
						$fieldsobject .= $fieldkey . ": " . $fieldvalue . ", \n\t";
					}
					$fieldsobject = rtrim( $fieldsobject, ", \n\t" );
					$fieldsobject .= "\n  }";
					$trackingcode .= "  gtag('" . $command . "'" . $fields . $fieldsobject . ");\n";
				} else {
					$trackingcode .= "  gtag('" . $command . "'" . $fields . ");\n";
				}
			}
			$tracking_script_path = apply_filters( 'aiwp_gtag_script_path', 'https://www.googletagmanager.com/gtag/js' );
			if ( $this->aiwp->config->options['ga_optout'] ) {
				AIWP_Tools::load_view( 'front/views/analytics-optout-code.php', array( 'gaid' => $this->gaid, 'gaOptout' => $this->aiwp->config->options['ga_optout'] ) );
			}
			$consent_mode = isset( $this->aiwp->config->options['consent_mode'] ) ? $this->aiwp->config->options['consent_mode'] : 'disabled';
			$consent_default_js = AIWP_Tools::build_consent_default_js( $this->aiwp->config->options );
			AIWP_Tools::load_view(
				'front/views/analytics-code.php',
				array(
					'trackingcode'         => $trackingcode,
					'tracking_script_path' => $tracking_script_path,
					'gaid'                 => $this->gaid,
					'consent_mode'         => $consent_mode,
					'consent_default_js'   => $consent_default_js,
				)
			);
		}
	}
}

//***************************************************************************************************************************


if ( ! class_exists( 'AIWP_Tracking_GA4_AMP' ) ) {

	class AIWP_Tracking_GA4_AMP extends AIWP_Tracking_Analytics_Base {

		private $config;

		public function __construct() {
			parent::__construct();
			add_filter( 'amp_post_template_data', array( $this, 'load_scripts' ) );
			// For all AMP modes, AMP plugin version >=1.3.
			//add_action( 'amp_print_analytics', array( $this, 'output' ) );
			// For AMP Standard and Transitional, AMP plugin version <1.3.
			add_action( 'wp_footer', array( $this, 'output' ) );
			// For AMP Reader, AMP plugin version <1.3.
			add_action( 'amp_post_template_footer', array( $this, 'output' ) );
			add_filter( 'the_content', array( $this, 'add_data_attributes' ), 999, 1 );
		}

		private function get_link_event_data( $link ) {
			if ( empty( $link ) ) {
				return false;
			}
			if ( $this->aiwp->config->options['ga_event_tracking'] ) {
				// on changes adjust the substr() length parameter
				if ( substr( $link, 0, 7 ) === "mailto:" ) {
					return array( 'mail', 'send', $link );
				}
				// on changes adjust the substr() length parameter
				if ( substr( $link, 0, 4 ) === "tel:" ) {
					return array( 'telephone', 'call', $link );
				}
				// Add download data-vars
				$dl_regex = '~.*\.(?:' . str_replace( '~', '\~', $this->aiwp->config->options['ga_event_downloads'] ) . ')(\?.*)?$~i';
				if ( $this->aiwp->config->options['ga_event_downloads'] && @preg_match( $dl_regex, $link, $matches ) ) {
					return array( 'download', 'click', $link );
				}
			}
			if ( $this->aiwp->config->options['ga_hash_tracking'] ) {
				// Add hashmark data-vars
				$root_domain = AIWP_Tools::get_root_domain();
				if ( $root_domain && ( strpos( $link, $root_domain ) > - 1 || strpos( $link, '://' ) === false ) && strpos( $link, '#' ) > - 1 ) {
					return array( 'hashmark', 'click', $link );
				}
			}
			if ( $this->aiwp->config->options['ga_aff_tracking'] ) {
				// Add affiliate data-vars
				if ( strpos( $link, $this->aiwp->config->options['ga_event_affiliates'] ) > - 1 ) {
					return array( 'affiliates', 'click', $link );
				}
			}
			if ( $this->aiwp->config->options['ga_event_tracking'] ) {
				// Add outbound data-vars
				$root_domain = AIWP_Tools::get_root_domain();
				if ( $root_domain && strpos( $link, $root_domain ) === false && strpos( $link, '://' ) > - 1 ) {
					return array( 'outbound', 'click', $link );
				}
			}
			return false;
		}

		public function add_data_attributes( $content ) {
			if ( AIWP_Tools::is_amp() && $this->is_event_tracking() ) {
				$dom = AIWP_Tools::get_dom_from_content( $content );
				if ( $dom ) {
					$links = $dom->getElementsByTagName( 'a' );
					foreach ( $links as $item ) {
						$data_attributes = $this->get_link_event_data( $item->getAttribute( 'href' ) );
						if ( $data_attributes ) {
							if ( ! $item->hasAttribute( 'data-vars-ga-category' ) ) {
								$item->setAttribute( 'data-vars-ga-category', $data_attributes[0] );
							}
							if ( ! $item->hasAttribute( 'data-vars-ga-action' ) ) {
								$item->setAttribute( 'data-vars-ga-action', $data_attributes[1] );
							}
							if ( ! $item->hasAttribute( 'data-vars-ga-label' ) ) {
								$item->setAttribute( 'data-vars-ga-label', $data_attributes[2] );
							}
						}
					}
					if ( $this->aiwp->config->options['ga_formsubmit_tracking'] ) {
						$form_submits = $dom->getElementsByTagName( 'input' );
						foreach ( $form_submits as $item ) {
							if ( $item->getAttribute( 'type' ) == 'submit' ) {
								if ( ! $item->hasAttribute( 'data-vars-ga-category' ) ) {
									$item->setAttribute( 'data-vars-ga-category', 'form' );
								}
								if ( ! $item->hasAttribute( 'data-vars-ga-action' ) ) {
									$item->setAttribute( 'data-vars-ga-action', 'submit' );
								}
								if ( ! $item->hasAttribute( 'data-vars-ga-label' ) ) {
									$label = 'submit';
									if ( $item->getAttribute( 'value' ) ) {
										$label = $item->getAttribute( 'value' );
									}
									if ( $item->getAttribute( 'name' ) ) {
										$label = $item->getAttribute( 'name' );
									}
									$item->setAttribute( 'data-vars-ga-label', $label );
								}
							}
						}
					}
					return AIWP_Tools::get_content_from_dom( $dom );
				}
			}
			return $content;
		}

		/**
		 * Inserts the Analytics AMP script in the head section
		 */
		public function load_scripts( $data ) {
			if ( ! isset( $data['amp_component_scripts'] ) ) {
				$data['amp_component_scripts'] = array();
			}
			$data['amp_component_scripts']['amp-analytics'] = 'https://cdn.ampproject.org/v0/amp-analytics-0.1.js';
			return $data;
		}

		/**
		 * Retrieves the AMP config array
		 */
		public function get() {
			return $this->config;
		}

		/**
		 * Stores the AMP config array
		 * @param array $config
		 */
		public function set( $config ) {
			$this->config = $config;
		}

		private function build_json() {
			$this->config = array();
			$base_collect = 'https://${GA4_ENDPOINT_HOSTNAME}/g/collect?v=2&tid=${GA4_MEASUREMENT_ID}&cid=${clientId}&_p=${pageViewId}&_s=${requestCount}&ul=${browserLanguage}&sr=${screenWidth}x${screenHeight}&dl=${documentLocation}&dt=${title}&dr=${externalReferrer}&sid=${timestamp}';
			$this->config['requests'] = array(
				'ga4Pageview' => $base_collect . '&en=page_view',
				'ga4Event' => $base_collect . '&en=${ga4_event_name}&_et=${totalEngagedTime}',
			);
			$this->config['extraUrlParamsReplaceMap'] = array(
				'event__str_' => 'ep.',
				'event__num_' => 'epn.',
				'user__str_' => 'up.',
				'user__num_' => 'upn.',
			);
			// Set the Tracking ID
			/* @formatter:off */
			$this->config['vars'] = array(
				'GA4_MEASUREMENT_ID' => sanitize_text_field( $this->mid ),
				'GA4_ENDPOINT_HOSTNAME' => 'www.google-analytics.com',
				'DEFAULT_PAGEVIEW_ENABLED' => true,
				'GOOGLE_CONSENT_ENABLED' => ( isset( $this->aiwp->config->options['consent_mode'] ) && 'disabled' !== $this->aiwp->config->options['consent_mode'] ),
				'WEBVITALS_TRACKING' => false,
				'PERFORMANCE_TIMING_TRACKING' => false,
				'documentLocation' => '${canonicalUrl}',
			);
			$this->config['triggers']['defaultPageview'] = array(
				'enabled' => '${DEFAULT_PAGEVIEW_ENABLED}',
				'on' => 'visible',
				'request' => 'ga4Pageview',
			);
			$this->config['vars']['config'] = array(
				sanitize_text_field ( $this->mid ) => array( 'groups' => 'default' ),
			);
			/* @formatter:on */
			// Set Custom Dimensions Map
			$custom_dimensions = $this->build_custom_dimensions();
			if ( ! empty( $custom_dimensions ) ) {
				$this->config['triggers']['dimension_event']['on'] = 'visible';
				$this->config['triggers']['dimension_event']['request'] = 'ga4Event';
				$this->config['triggers']['dimension_event']['vars']['ga4_event_name'] = 'aiwp_dimensions';
				foreach ( $custom_dimensions as $index => $value ) {
					$dimension = 'dimension' . $index;
					$this->config['vars']['config'][sanitize_text_field ( $this->gaid )]['custom_map'][$dimension] = 'aiwp_dim_'.$index;
					$this->config['triggers']['dimension_event']['extraUrlParams']['event__str_aiwp_dim_' . (int) $index] = $value;
				}
			}
			/* @formatter:on */
			// Set Sampling Rate only if lower than 100%
			if ( 100 != $this->aiwp->config->options['ga_user_samplerate'] ) {
				/* @formatter:off */
				$this->config['triggers']['aiwpTrackPageview']['sampleSpec'] = array(
					'sampleOn' => '${clientId}',
					'threshold' => (int) $this->aiwp->config->options['ga_user_samplerate'],
				);
				/* @formatter:on */
			}
			// Set Scroll events
			if ( $this->aiwp->config->options['ga_pagescrolldepth_tracking'] ) {
				/* @formatter:off */
				$this->config['triggers']['aiwpScrollPings'] = array (
					'on' => 'scroll',
					'scrollSpec' => array(
						'verticalBoundaries' => array( 25, 50, 75, 100 ),
					),
					'request' => 'ga4Event',
					'vars' => array(
						'ga4_event_name' => 'scroll',
					),
					'extraUrlParams' => array(
						'event__str_percent_scrolled' => '${verticalScrollBoundary}%',
						'ni' => true,
					),
				);
			}
			if ( $this->is_event_tracking( false ) ) {
				// Set downloads, outbound links, affiliate links, hashmarks, e-mails, telephones, form submits events
				/* @formatter:off */
				$this->config['triggers']['aiwpEventTracking'] = array (
					'on' => 'click',
					'selector' => '[data-vars-ga-category][data-vars-ga-action][data-vars-ga-label]',
					'request' => 'ga4Event',
					'vars' => array(
						'ga4_event_name' => '${gaAction}',
					),
					'extraUrlParams' => array(
						'event__str_event_label' => '${gaLabel}',
						'event__str_event_category' => '${gaCategory}',
					),
				);
				/* @formatter:on */
				if ( $this->aiwp->config->options['ga_event_bouncerate'] ) {
					$this->config['triggers']['aiwpEventTracking']['extraUrlParams']['ni'] = (bool) $this->aiwp->config->options['ga_event_bouncerate'];
				}
			}
			do_action( 'aiwp_analytics_amp_config', $this );
		}

		/**
		 * Outputs the Google Analytics tracking code for AMP
		 */
		public function output() {
			if ( ! AIWP_Tools::is_amp() ) {
				return;
			}
			$this->build_json();
			$json = wp_json_encode( $this->config, JSON_PRETTY_PRINT | JSON_HEX_TAG );
			$data = array( 'json' => $json );

			AIWP_Tools::load_view( 'front/views/analytics-amp-code.php', $data, 2 );
		}
	}
}
