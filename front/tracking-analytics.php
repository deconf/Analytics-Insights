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
			global $post;
			$custom_dimensions = array();
			$has_post = ( is_object( $post ) && ! empty( $post->ID ) );

			if ( ! empty( $this->aiwp->config->options['ga_author_dimindex'] ) && ( is_single() || is_page() ) && $has_post && isset( $post->post_author ) ) {
				$author_name = sanitize_text_field( (string) get_the_author_meta( 'display_name', $post->post_author ) );
				if ( '' !== $author_name ) {
					$index = (int) $this->aiwp->config->options['ga_author_dimindex'];
					$custom_dimensions[ $index ] = $author_name;
				}
			}
			if ( ! empty( $this->aiwp->config->options['ga_pubyear_dimindex'] ) && is_single() && $has_post ) {
				$date = (int) get_the_date( 'Y', $post->ID );
				if ( $date > 0 ) {
					$index = (int) $this->aiwp->config->options['ga_pubyear_dimindex'];
					$custom_dimensions[ $index ] = $date;
				}
			}
			if ( ! empty( $this->aiwp->config->options['ga_pubyearmonth_dimindex'] ) && is_single() && $has_post ) {
				$date = sanitize_text_field( (string) get_the_date( 'Y-m', $post->ID ) );
				if ( '' !== $date ) {
					$index = (int) $this->aiwp->config->options['ga_pubyearmonth_dimindex'];
					$custom_dimensions[ $index ] = $date;
				}
			}
			if ( ! empty( $this->aiwp->config->options['ga_category_dimindex'] ) && is_category() ) {
				$cat_title = sanitize_text_field( (string) single_tag_title( '', false ) );
				if ( '' !== $cat_title ) {
					$index = (int) $this->aiwp->config->options['ga_category_dimindex'];
					$custom_dimensions[ $index ] = $cat_title;
				}
			}
			if ( ! empty( $this->aiwp->config->options['ga_category_dimindex'] ) && is_single() && $has_post ) {
				$categories = get_the_category( $post->ID );
				if ( is_array( $categories ) && ! empty( $categories ) ) {
					foreach ( $categories as $category ) {
						if ( is_object( $category ) && ! empty( $category->name ) ) {
							$index = (int) $this->aiwp->config->options['ga_category_dimindex'];
							$custom_dimensions[ $index ] = sanitize_text_field( $category->name );
							break;
						}
					}
				}
			}
			if ( ! empty( $this->aiwp->config->options['ga_user_dimindex'] ) ) {
				$index = (int) $this->aiwp->config->options['ga_user_dimindex'];
				$custom_dimensions[ $index ] = is_user_logged_in() ? 'registered' : 'guest';
			}
			if ( ! empty( $this->aiwp->config->options['ga_tag_dimindex'] ) && is_single() && $has_post ) {
				$post_tags_array = get_the_tags( $post->ID );
				if ( is_array( $post_tags_array ) && ! empty( $post_tags_array ) ) {
					$tag_names = array();
					$cur_len = 0;
					foreach ( $post_tags_array as $tag ) {
						if ( ! is_object( $tag ) || empty( $tag->name ) ) {
							continue;
						}
						$t_clean = sanitize_text_field( $tag->name );
						if ( '' === $t_clean ) {
							continue;
						}
						$t_len = function_exists( 'mb_strlen' ) ? mb_strlen( $t_clean, 'UTF-8' ) : strlen( $t_clean );
						$sep_len = empty( $tag_names ) ? 0 : 2;
						if ( ! empty( $tag_names ) && ( $cur_len + $sep_len + $t_len ) > 100 ) {
							break;
						}
						if ( empty( $tag_names ) && $t_len > 100 ) {
							$t_clean = function_exists( 'mb_substr' ) ? mb_substr( $t_clean, 0, 100, 'UTF-8' ) : substr( $t_clean, 0, 100 );
							$t_len = 100;
						}
						$tag_names[] = $t_clean;
						$cur_len += $sep_len + $t_len;
					}
					if ( ! empty( $tag_names ) ) {
						$index = (int) $this->aiwp->config->options['ga_tag_dimindex'];
						$custom_dimensions[ $index ] = implode( ', ', $tag_names );
					}
				}
			}
			if ( ! empty( $custom_dimensions ) ) {
				ksort( $custom_dimensions );
			}
			return $custom_dimensions;
		}

		protected function is_event_tracking( $with_pagescrolldepth = true ) {
			if ( ! empty( $this->aiwp->config->options['ga_event_tracking'] ) || ! empty( $this->aiwp->config->options['ga_aff_tracking'] ) || ! empty( $this->aiwp->config->options['ga_hash_tracking'] ) ) {
				return true;
			}
			if ( ! empty( $this->aiwp->config->options['ga_pagescrolldepth_tracking'] ) && $with_pagescrolldepth ) {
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

				$root_domain = AIWP_Tools::get_root_domain();
				wp_enqueue_script( 'aiwp-tracking-analytics-events', AIWP_URL . 'front/js/tracking-analytics-events' . AIWP_Tools::script_debug_suffix() . '.js', array(), AIWP_CURRENT_VERSION, $in_footer );
				if ( $can_defer ) {
					wp_script_add_data( 'aiwp-tracking-analytics-events', 'strategy', 'defer' );
				}

				/* @formatter:off */
				wp_localize_script( 'aiwp-tracking-analytics-events', 'aiwpUAEventsData', array(
					'options' => array(
						'event_tracking' => ! empty( $this->aiwp->config->options['ga_event_tracking'] ) ? 1 : 0,
						'aff_tracking' => ! empty( $this->aiwp->config->options['ga_aff_tracking'] ) ? 1 : 0,
						'event_affiliates' => sanitize_text_field( $this->aiwp->config->options['ga_event_affiliates'] ),
						'hash_tracking' => ! empty( $this->aiwp->config->options['ga_hash_tracking'] ) ? 1 : 0,
						'root_domain' => sanitize_text_field( $root_domain ),
						'ga_pagescrolldepth_tracking' => ! empty( $this->aiwp->config->options['ga_pagescrolldepth_tracking'] ) ? 1 : 0,
						'global_site_tag' => ( 'ga4tracking' == $this->aiwp->config->options['tracking_type'] ) ? 1 : 0,
					),
				) );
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
			if ( ! empty( $custom_dimensions ) ) {
				foreach ( $custom_dimensions as $index => $value ) {
					$fieldsobject[ 'aiwp_dim_' . (int) $index ] = $value;
				}
			}

			$this->add( 'config', $fields, $fieldsobject );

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

		private function is_amp_enhanced_measurement_enabled() {
			return (bool) apply_filters( 'aiwp_amp_enhanced_measurement', true );
		}

		private function get_internal_and_cross_domains() {
			$domains = array();
			$home_host = AIWP_Tools::parse_url_component( home_url(), PHP_URL_HOST );
			if ( $home_host ) {
				$domains[] = strtolower( trim( (string) $home_host, '.' ) );
			}
			$root_domain = AIWP_Tools::get_root_domain();
			if ( $root_domain ) {
				$domains[] = strtolower( trim( (string) $root_domain, '.' ) );
			}
			if ( ! empty( $this->aiwp->config->options['ga_crossdomain_tracking'] ) && ! empty( $this->aiwp->config->options['ga_crossdomain_list'] ) ) {
				foreach ( explode( ',', (string) $this->aiwp->config->options['ga_crossdomain_list'] ) as $cd ) {
					$cd = strtolower( trim( preg_replace( '/[^a-zA-Z0-9\.\-]/', '', trim( $cd ) ), '.' ) );
					if ( '' !== $cd ) {
						$domains[] = $cd;
					}
				}
			}
			return array_values( array_unique( array_filter( $domains ) ) );
		}

		private function is_host_in_domains( $host, $domains ) {
			$host = strtolower( trim( (string) $host, '.' ) );
			if ( '' === $host ) {
				return true;
			}
			foreach ( $domains as $dom ) {
				if ( '' !== $dom && ( $host === $dom || substr( $host, - ( strlen( $dom ) + 1 ) ) === '.' . $dom ) ) {
					return true;
				}
			}
			return false;
		}

		private function extract_clean_link_text( $item ) {
			$raw = isset( $item->textContent ) ? (string) $item->textContent : '';
			$collapsed = preg_replace( '/\s+/u', ' ', trim( $raw ) );
			if ( null === $collapsed ) {
				$collapsed = preg_replace( '/\s+/', ' ', trim( $raw ) );
			}
			$txt = (string) $collapsed;
			if ( function_exists( 'mb_substr' ) && function_exists( 'mb_strlen' ) ) {
				if ( mb_strlen( $txt, 'UTF-8' ) > 100 ) {
					$txt = mb_substr( $txt, 0, 100, 'UTF-8' );
				}
			} else if ( strlen( $txt ) > 100 ) {
				$txt = substr( $txt, 0, 100 );
			}
			return $txt;
		}

		private function resolve_amp_link_url( $link ) {
			if ( 0 === strpos( $link, '//' ) ) {
				return ( is_ssl() ? 'https:' : 'http:' ) . $link;
			}
			if ( false === strpos( $link, '://' ) && 0 !== stripos( $link, 'mailto:' ) && 0 !== stripos( $link, 'tel:' ) && 0 !== strpos( $link, '#' ) ) {
				return home_url( '/' . ltrim( $link, '/' ) );
			}
			return $link;
		}

		private function get_link_event_data( $link, $site_domains ) {
			if ( empty( $link ) ) {
				return false;
			}
			if ( ! empty( $this->aiwp->config->options['ga_event_tracking'] ) ) {
				if ( 0 === stripos( $link, 'mailto:' ) ) {
					return array( 'email', 'email_click', $link );
				}
				if ( 0 === stripos( $link, 'tel:' ) ) {
					return array( 'telephone', 'tel_click', $link );
				}
			}
			if ( ! empty( $this->aiwp->config->options['ga_aff_tracking'] ) && ! empty( $this->aiwp->config->options['ga_event_affiliates'] ) ) {
				$aff_regex = '~(' . str_replace( '~', '\~', $this->aiwp->config->options['ga_event_affiliates'] ) . ')~i';
				if ( @preg_match( $aff_regex, $link ) ) {
					return array( 'affiliates', 'affiliate_click', $this->resolve_amp_link_url( $link ) );
				}
			}
			if ( ! empty( $this->aiwp->config->options['ga_hash_tracking'] ) ) {
				$hash_pos = strpos( $link, '#' );
				if ( false !== $hash_pos && $hash_pos < ( strlen( $link ) - 1 ) ) {
					$link_host = AIWP_Tools::parse_url_component( $link, PHP_URL_HOST );
					if ( empty( $link_host ) || $this->is_host_in_domains( $link_host, $site_domains ) ) {
						return array( 'hashmark', 'hash_click', $this->resolve_amp_link_url( $link ) );
					}
				}
			}
			return false;
		}

		private function get_amp_enhanced_link_data( $link, $internal_domains, $default_host, $dl_regex ) {
			if ( empty( $link ) || 0 === strpos( $link, '#' ) || 0 === stripos( $link, 'mailto:' ) || 0 === stripos( $link, 'tel:' ) || 0 === stripos( $link, 'javascript:' ) ) {
				return false;
			}
			$path = (string) AIWP_Tools::parse_url_component( $link, PHP_URL_PATH );
			$host = strtolower( trim( (string) AIWP_Tools::parse_url_component( $link, PHP_URL_HOST ), '.' ) );
			$full_url = $this->resolve_amp_link_url( $link );
			$effective_host = ( '' !== $host ) ? $host : $default_host;

			if ( '' !== $path && '' !== $dl_regex && @preg_match( $dl_regex, $path, $m ) ) {
				return array(
					'type'           => 'download',
					'file_extension' => strtolower( $m[1] ),
					'file_name'      => $path,
					'link_url'       => $full_url,
					'link_domain'    => $effective_host,
				);
			}

			if ( '' !== $host && ( 0 === stripos( $link, 'http://' ) || 0 === stripos( $link, 'https://' ) || 0 === strpos( $link, '//' ) ) ) {
				if ( ! $this->is_host_in_domains( $host, $internal_domains ) ) {
					return array(
						'type'        => 'outbound',
						'link_url'    => $full_url,
						'link_domain' => $host,
					);
				}
			}

			return false;
		}

		public function add_data_attributes( $content ) {
			$amp_em = $this->is_amp_enhanced_measurement_enabled();
			$custom_events = $this->is_event_tracking( false );
			if ( ! AIWP_Tools::is_amp() || ( ! $amp_em && ! $custom_events ) || empty( $content ) || false === stripos( $content, '<a' ) ) {
				return $content;
			}

			$dom = AIWP_Tools::get_dom_from_content( $content );
			if ( ! $dom ) {
				return $content;
			}

			$home_host = strtolower( trim( (string) AIWP_Tools::parse_url_component( home_url(), PHP_URL_HOST ), '.' ) );
			$root_domain = strtolower( trim( (string) AIWP_Tools::get_root_domain(), '.' ) );
			$site_domains = array_values( array_unique( array_filter( array( $home_host, $root_domain ) ) ) );
			$internal_domains = $this->get_internal_and_cross_domains();
			$ext_pattern = (string) apply_filters( 'aiwp_amp_download_extensions', 'pdf|xlsx?|docx?|txt|rtf|csv|exe|key|pp(?:s|t|tx)|7z|pkg|rar|gz|zip|avi|mov|mp4|mpe?g|wmv|midi?|mp3|wav|wma' );
			$dl_regex = '' !== $ext_pattern ? '~\.(' . str_replace( '~', '\~', $ext_pattern ) . ')$~i' : '';

			$modified = false;
			$links = $dom->getElementsByTagName( 'a' );
			foreach ( $links as $item ) {
				$href = $item->getAttribute( 'href' );
				if ( '' === $href ) {
					continue;
				}
				$link_text = null;

				if ( $custom_events ) {
					$data_attributes = $this->get_link_event_data( $href, $site_domains );
					if ( $data_attributes ) {
						$link_text = $this->extract_clean_link_text( $item );
						if ( ! $item->hasAttribute( 'data-vars-ga-category' ) ) {
							$item->setAttribute( 'data-vars-ga-category', $data_attributes[0] );
						}
						if ( ! $item->hasAttribute( 'data-vars-ga-action' ) ) {
							$item->setAttribute( 'data-vars-ga-action', $data_attributes[1] );
						}
						if ( ! $item->hasAttribute( 'data-vars-ga-label' ) ) {
							$item->setAttribute( 'data-vars-ga-label', $data_attributes[2] );
						}
						if ( ! $item->hasAttribute( 'data-vars-link-text' ) ) {
							$item->setAttribute( 'data-vars-link-text', $link_text );
						}
						$modified = true;
					}
				} else if ( $item->hasAttribute( 'data-vars-ga-category' ) && $item->hasAttribute( 'data-vars-ga-action' ) && ! $item->hasAttribute( 'data-vars-link-text' ) ) {
					$link_text = $this->extract_clean_link_text( $item );
					$item->setAttribute( 'data-vars-link-text', $link_text );
					$modified = true;
				}

				if ( $amp_em ) {
					$em_data = $this->get_amp_enhanced_link_data( $href, $internal_domains, $home_host, $dl_regex );
					if ( $em_data ) {
						if ( null === $link_text ) {
							$link_text = $this->extract_clean_link_text( $item );
						}
						if ( 'download' === $em_data['type'] ) {
							$item->setAttribute( 'data-vars-aiwp-download', '1' );
							$item->setAttribute( 'data-vars-file-extension', $em_data['file_extension'] );
							$item->setAttribute( 'data-vars-file-name', $em_data['file_name'] );
							$item->setAttribute( 'data-vars-link-url', $em_data['link_url'] );
							$item->setAttribute( 'data-vars-link-domain', $em_data['link_domain'] );
							if ( ! $item->hasAttribute( 'data-vars-link-text' ) ) {
								$item->setAttribute( 'data-vars-link-text', $link_text );
							}
							$modified = true;
						} else if ( 'outbound' === $em_data['type'] ) {
							$item->setAttribute( 'data-vars-aiwp-outbound', '1' );
							$item->setAttribute( 'data-vars-link-url', $em_data['link_url'] );
							$item->setAttribute( 'data-vars-link-domain', $em_data['link_domain'] );
							if ( ! $item->hasAttribute( 'data-vars-link-text' ) ) {
								$item->setAttribute( 'data-vars-link-text', $link_text );
							}
							$modified = true;
						}
					}
				}
			}

			if ( $modified ) {
				return AIWP_Tools::get_content_from_dom( $dom );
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
				'linkText' => '',
				'linkUrl' => '',
				'linkDomain' => '',
				'fileExtension' => '',
				'fileName' => '',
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
			// Attach Custom Dimensions directly to defaultPageview
			$custom_dimensions = $this->build_custom_dimensions();
			if ( ! empty( $custom_dimensions ) ) {
				foreach ( $custom_dimensions as $index => $value ) {
					$this->config['triggers']['defaultPageview']['extraUrlParams'][ 'event__str_aiwp_dim_' . (int) $index ] = (string) $value;
				}
			}

			$amp_em = $this->is_amp_enhanced_measurement_enabled();
			$granular_scroll = ! empty( $this->aiwp->config->options['ga_pagescrolldepth_tracking'] );
			$scroll_bounds = array();
			if ( $granular_scroll ) {
				$scroll_bounds = array( 25, 50, 75 );
			}
			if ( $amp_em ) {
				$scroll_bounds[] = 90;
			}
			if ( ! empty( $scroll_bounds ) ) {
				/* @formatter:off */
				$this->config['triggers']['aiwpScrollPings'] = array(
					'on' => 'scroll',
					'scrollSpec' => array(
						'verticalBoundaries' => $scroll_bounds,
					),
					'request' => 'ga4Event',
					'vars' => array(
						'ga4_event_name' => 'scroll',
					),
					'extraUrlParams' => array(
						'event__num_percent_scrolled' => '${verticalScrollBoundary}',
						'event__str_event_category' => 'Scroll Depth',
						'event__str_event_label' => '${verticalScrollBoundary}%',
					),
				);
				/* @formatter:on */
			}

			if ( $amp_em ) {
				/* @formatter:off */
				$this->config['triggers']['aiwpAmpDownload'] = array(
					'on' => 'click',
					'selector' => 'a[data-vars-aiwp-download]',
					'request' => 'ga4Event',
					'vars' => array(
						'ga4_event_name' => 'file_download',
					),
					'extraUrlParams' => array(
						'event__str_file_extension' => '${fileExtension}',
						'event__str_file_name' => '${fileName}',
						'event__str_link_url' => '${linkUrl}',
						'event__str_link_domain' => '${linkDomain}',
						'event__str_link_text' => '${linkText}',
					),
				);
				$this->config['triggers']['aiwpAmpOutbound'] = array(
					'on' => 'click',
					'selector' => 'a[data-vars-aiwp-outbound]',
					'request' => 'ga4Event',
					'vars' => array(
						'ga4_event_name' => 'click',
					),
					'extraUrlParams' => array(
						'event__str_outbound' => 'true',
						'event__str_link_url' => '${linkUrl}',
						'event__str_link_domain' => '${linkDomain}',
						'event__str_link_text' => '${linkText}',
					),
				);
				/* @formatter:on */
			}

			if ( $this->is_event_tracking( false ) ) {
				// Set email_click, tel_click, affiliate_click, and hash_click events
				/* @formatter:off */
				$this->config['triggers']['aiwpEventTracking'] = array(
					'on' => 'click',
					'selector' => '[data-vars-ga-category][data-vars-ga-action][data-vars-ga-label]',
					'request' => 'ga4Event',
					'vars' => array(
						'ga4_event_name' => '${gaAction}',
					),
					'extraUrlParams' => array(
						'event__str_link_url' => '${gaLabel}',
						'event__str_link_text' => '${linkText}',
						'event__str_event_label' => '${gaLabel}',
						'event__str_event_category' => '${gaCategory}',
					),
				);
				/* @formatter:on */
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
