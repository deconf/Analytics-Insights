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
if ( ! class_exists( 'AIWP_Backend_Ajax' ) ) {

	final class AIWP_Backend_Ajax {

		private $aiwp;

		public function __construct() {
			$this->aiwp = AIWP();
			if ( AIWP_Tools::check_roles( $this->aiwp->config->options['access_back'] ) && ( ( 1 == $this->aiwp->config->options['backend_item_reports'] ) || ( 1 == $this->aiwp->config->options['dashboard_widget'] ) ) ) {
				// Items action
				add_action( 'wp_ajax_aiwp_backend_item_reports', array( $this, 'ajax_item_reports' ) );
			}
			if ( current_user_can( 'manage_options' ) ) {
				// Admin Widget action
				add_action( 'wp_ajax_aiwp_dismiss_notices', array( $this, 'ajax_dismiss_notices' ) );
			}
		}

		/**
		 * Ajax handler for Item Reports
		 *
		 * @return mixed|int
		 */
		public function ajax_item_reports() {

			if ( ! isset( $_POST['aiwp_security_backend_item_reports'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security_backend_item_reports'] ) ), 'aiwp_backend_item_reports' ) ) {
				wp_die( 630 );
			}
			if ( ! ( AIWP_Tools::check_roles( $this->aiwp->config->options['access_back'] ) && ( ( 1 == $this->aiwp->config->options['backend_item_reports'] ) || ( 1 == $this->aiwp->config->options['dashboard_widget'] ) ) ) ) {
				wp_die( 631 );
			}

			$projectId = false;
			if ( isset( $_POST['projectId'] ) && $this->aiwp->config->options['switch_profile'] && 'false' !== $_POST['projectId'] ) {
				$candidate_id = sanitize_text_field( wp_unslash( $_POST['projectId'] ) );
				if ( AIWP_Tools::get_selected_profile( $this->aiwp->config->options['ga4_webstreams_list'], $candidate_id ) ) {
					$projectId = $candidate_id;
				}
			}

			$from = isset( $_POST['from'] ) ? sanitize_text_field( wp_unslash( $_POST['from'] ) ) : '';
			$to = isset( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '';
			$query = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
			$filter_id = ( isset( $_POST['filter'] ) && false !== $_POST['filter'] && 'false' !== $_POST['filter'] && '' !== $_POST['filter'] ) ? absint( $_POST['filter'] ) : false;

			if ( ! $filter_id && ! $this->aiwp->config->options['dashboard_widget'] ) {
				wp_die( 631 );
			}
			if ( $filter_id && ( ! $this->aiwp->config->options['backend_item_reports'] || ! current_user_can( 'read_post', $filter_id ) || ( post_password_required( $filter_id ) && ! current_user_can( 'edit_post', $filter_id ) ) ) ) {
				wp_die( 631 );
			}

			$queries = array_slice( array_filter( array_map( 'trim', explode( ',', $query ) ) ), 0, 6 );
			if ( $filter_id ) {
				$queries = array_values( array_diff( $queries, array( 'realtime', '404errors', 'contentpages' ) ) );
			}
			if ( empty( $queries ) ) {
				wp_die( 627 );
			}
			$is_realtime = ( ! $filter_id && 1 === count( $queries ) && 'realtime' === $queries[0] );
			if ( ! $is_realtime && ! AIWP_Tools::is_valid_date_range( $from, $to ) ) {
				wp_die( 627 );
			}

			$allowed_metrics = array( 'sessions', 'users', 'pageviews' );
			$metric = isset( $_POST['metric'] ) ? sanitize_text_field( wp_unslash( $_POST['metric'] ) ) : 'sessions';
			if ( ! in_array( $metric, $allowed_metrics, true ) ) {
				$metric = 'sessions';
			}
			if ( $filter_id && 'sessions' == $metric ) { // Sessions metric is not available for item reports
				$metric = 'pageviews';
			}
			if ( ob_get_length() ) {
				ob_clean();
			}

			if ( $this->aiwp->config->options['token'] && $this->aiwp->config->options['webstream_jail'] && ( $is_realtime || ( $from && $to ) ) ) {
				if ( null === $this->aiwp->gapi_controller ) {
					$this->aiwp->gapi_controller = new AIWP_GAPI_Controller();
				}
			} else {
				wp_die( 624 );
			}
			if ( false == $projectId ) {
				$projectId = $this->aiwp->config->options['webstream_jail'];
			}
			$profile_info = AIWP_Tools::get_selected_profile( $this->aiwp->config->options['ga4_webstreams_list'], $projectId );
			if ( isset( $profile_info[4] ) ) {
				$this->aiwp->gapi_controller->timeshift = $profile_info[4];
			} else {
				$this->aiwp->gapi_controller->timeshift = (int) current_time( 'timestamp' ) - time();
			}
			if ( $filter_id ) {
				$uri = AIWP_Tools::extract_uri_from_permalink( get_permalink( $filter_id ) );
				if ( ! $uri ) {
					wp_die( 625 );
				}
				// allow URL correction before sending an API request
				$filter = apply_filters( 'aiwp_backenditem_uri', $uri, $filter_id );
				$lastchar = substr( $filter, - 1 );
				if ( isset( $profile_info[6] ) && $profile_info[6] && '/' == $lastchar ) {
					$filter = $filter . $profile_info[6];
				}
			} else {
				$filter = false;
			}
			$results = array();
			foreach ( $queries as $value ) {
				$results[] = $this->aiwp->gapi_controller->get( $projectId, $value, $from, $to, $filter, $metric );
			}
			wp_send_json( $results );
		}

		/**
		 * Ajax handler for dismissing Admin notices
		 *
		 * @return json|int
		 */
		public function ajax_dismiss_notices() {
			if ( ! isset( $_POST['aiwp_security_dismiss_notices'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security_dismiss_notices'] ) ), 'aiwp_dismiss_notices' ) ) {
				wp_die( 630 );
			}
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 631 );
			}
			wp_die();
		}
	}
}
