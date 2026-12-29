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
if ( ! class_exists( 'AIWP_Tracking_TagManager_Base' ) ) {

	class AIWP_Tracking_TagManager_Base {

		protected $aiwp;

		protected $datalayer;

		protected $gaid;

		public function __construct() {
			$this->aiwp = AIWP();
			if ( ! empty( $this->aiwp->config->options['webstream_jail'] ) && ! empty( $this->aiwp->config->options['ga4_webstreams_list'] ) ) {
				$webstream = AIWP_Tools::get_selected_profile( $this->aiwp->config->options['ga4_webstreams_list'], $this->aiwp->config->options['webstream_jail'] );
				if ( isset( $webstream[3] ) && $webstream[3] ) {
					$this->gaid = sanitize_text_field( $webstream[3] );
				}
			}
			if ( empty( $this->gaid ) && ! empty( $this->aiwp->config->options['web_containerid'] ) ) {
				$this->gaid = sanitize_text_field( $this->aiwp->config->options['web_containerid'] );
			}
		}

		/**
		 * Retrieves the datalayer variables
		 */
		public function get() {
			return $this->datalayer;
		}

		/**
		 * Stores the datalayer variables
		 * @param array $datalayer
		 */
		public function set( $datalayer ) {
			$this->datalayer = $datalayer;
		}

		/**
		 * Adds a variable to the datalayer
		 * @param string $name
		 * @param string $value
		 */
		private function add_var( $name, $value ) {
			$this->datalayer[$name] = $value;
		}

		/**
		 * Builds the datalayer based on user's options
		 */
		public function build_custom_dimensions() {
			global $post;
			$has_post = ( is_object( $post ) && ! empty( $post->ID ) );

			if ( ! empty( $this->aiwp->config->options['tm_author_var'] ) && ( is_single() || is_page() ) && $has_post && isset( $post->post_author ) ) {
				$author_name = sanitize_text_field( (string) get_the_author_meta( 'display_name', $post->post_author ) );
				if ( '' !== $author_name ) {
					$this->add_var( 'aiwpAuthor', $author_name );
				}
			}
			if ( ! empty( $this->aiwp->config->options['tm_pubyear_var'] ) && is_single() && $has_post ) {
				$date = (int) get_the_date( 'Y', $post->ID );
				if ( $date > 0 ) {
					$this->add_var( 'aiwpPublicationYear', $date );
				}
			}
			if ( ! empty( $this->aiwp->config->options['tm_pubyearmonth_var'] ) && is_single() && $has_post ) {
				$date = sanitize_text_field( (string) get_the_date( 'Y-m', $post->ID ) );
				if ( '' !== $date ) {
					$this->add_var( 'aiwpPublicationYearMonth', $date );
				}
			}
			if ( ! empty( $this->aiwp->config->options['tm_category_var'] ) && is_category() ) {
				$cat_title = sanitize_text_field( (string) single_tag_title( '', false ) );
				if ( '' !== $cat_title ) {
					$this->add_var( 'aiwpCategory', $cat_title );
				}
			}
			if ( ! empty( $this->aiwp->config->options['tm_category_var'] ) && is_single() && $has_post ) {
				$categories = get_the_category( $post->ID );
				if ( is_array( $categories ) && ! empty( $categories ) ) {
					foreach ( $categories as $category ) {
						if ( is_object( $category ) && ! empty( $category->name ) ) {
							$this->add_var( 'aiwpCategory', sanitize_text_field( $category->name ) );
							break;
						}
					}
				}
			}
			if ( ! empty( $this->aiwp->config->options['tm_tag_var'] ) && is_single() && $has_post ) {
				$post_tags_array = get_the_tags( $post->ID );
				if ( is_array( $post_tags_array ) && ! empty( $post_tags_array ) ) {
					$post_tags_list = '';
					foreach ( $post_tags_array as $tag ) {
						if ( is_object( $tag ) && ! empty( $tag->name ) ) {
							$post_tags_list .= sanitize_text_field( $tag->name ) . ', ';
						}
					}
					$post_tags_list = rtrim( $post_tags_list, ', ' );
					if ( '' !== $post_tags_list ) {
						$this->add_var( 'aiwpTag', sanitize_text_field( $post_tags_list ) );
					}
				}
			}
			if ( ! empty( $this->aiwp->config->options['tm_user_var'] ) ) {
				$usertype = is_user_logged_in() ? 'registered' : 'guest';
				$this->add_var( 'aiwpUser', $usertype );
			}
			do_action( 'aiwp_tagmanager_datalayer', $this );
		}
	}
}

if ( ! class_exists( 'AIWP_Tracking_TagManager' ) ) {

	class AIWP_Tracking_TagManager extends AIWP_Tracking_TagManager_Base{

		public function __construct() {
			parent::__construct();
			$this->load_scripts();
		}

		private function load_scripts(){
			if ( $this->aiwp->config->options['trackingcode_infooter'] ) {
				add_action( 'wp_footer', array( $this, 'output' ), 99 );
			} else {
				add_action( 'wp_head', array( $this, 'output' ), 99 );
			}
		}

		/**
		 * Outputs the Google Tag Manager tracking code
		 */
		public function output() {
			if ( AIWP_Tools::is_amp() ) {
				return;
			}
			$this->build_custom_dimensions();
			if ( is_array( $this->datalayer ) && ! empty( $this->datalayer ) ) {
				$vars = wp_json_encode( $this->datalayer, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
			} else {
				$vars = '{}';
			}
			if ( ( $this->aiwp->config->options['tm_optout'] ) && ! empty( $this->gaid ) ) {
				AIWP_Tools::load_view( 'front/views/analytics-optout-code.php', array( 'gaid' => $this->gaid, 'gaOptout' => $this->aiwp->config->options['tm_optout'] ) );
			}
			$consent_mode = isset( $this->aiwp->config->options['consent_mode'] ) ? $this->aiwp->config->options['consent_mode'] : 'disabled';
			$consent_default_js = AIWP_Tools::build_consent_default_js( $this->aiwp->config->options );
			AIWP_Tools::load_view(
				'front/views/tagmanager-code.php',
				array(
					'containerid'        => $this->aiwp->config->options['web_containerid'],
					'vars'               => $vars,
					'consent_mode'       => $consent_mode,
					'consent_default_js' => $consent_default_js,
				)
			);
		}
	}
}

if ( ! class_exists( 'AIWP_Tracking_TagManager_AMP' ) ) {

	class AIWP_Tracking_TagManager_AMP extends AIWP_Tracking_TagManager_Base{

		public function __construct() {
			parent::__construct();
			$this->load_scripts();
		}

		private function load_scripts(){
				add_filter( 'amp_post_template_data', array( $this, 'amp_add_analytics_script' ) );
				// For all AMP modes, AMP plugin version >=1.3.
				//add_action( 'amp_print_analytics', array( $this, 'amp_output' ) );
				// For AMP Standard and Transitional, AMP plugin version <1.3.
				add_action( 'wp_footer', array( $this, 'amp_output' ) );
				// For AMP Reader, AMP plugin version <1.3.
				add_action( 'amp_post_template_footer', array( $this, 'amp_output' ) );
		}

		/**
		 * Inserts the Analytics AMP script in the head section
		 */
		public function amp_add_analytics_script( $data ) {
			if ( ! isset( $data['amp_component_scripts'] ) ) {
				$data['amp_component_scripts'] = array();
			}
			$data['amp_component_scripts']['amp-analytics'] = 'https://cdn.ampproject.org/v0/amp-analytics-0.1.js';
			return $data;
		}

		/**
		 * Outputs the Tag Manager code for AMP
		 */
		public function amp_output() {
			if ( ! AIWP_Tools::is_amp() ) {
				return;
			}
			$this->build_custom_dimensions();
			$vars = array( 'vars' => $this->datalayer );
			$json = wp_json_encode( $vars, JSON_PRETTY_PRINT | JSON_HEX_TAG );
			$amp_containerid = $this->aiwp->config->options['amp_containerid'];
			AIWP_Tools::load_view( 'front/views/tagmanager-amp-code.php', array( 'json' => $json, 'containerid' => $amp_containerid ) );
		}
	}
}
