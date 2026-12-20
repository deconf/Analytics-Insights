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
if ( ! class_exists( 'AIWP_Frontend_Ajax' ) ) {

	final class AIWP_Frontend_Ajax {

		private $aiwp;

		public function __construct() {
			$this->aiwp = AIWP();
			if ( AIWP_Tools::check_roles( $this->aiwp->config->options['access_front'] ) && $this->aiwp->config->options['frontend_item_reports'] ) {
				// Item Reports action
				add_action( 'wp_ajax_aiwp_frontend_item_reports', array( $this, 'ajax_item_reports' ) );
			}
			// Frontend Widget actions
			add_action( 'wp_ajax_ajax_frontwidget_report', array( $this, 'ajax_frontend_widget' ) );
			add_action( 'wp_ajax_nopriv_ajax_frontwidget_report', array( $this, 'ajax_frontend_widget' ) );
		}

		/**
		 * Ajax handler for Item Reports
		 *
		 * @return string|int
		 */
		public function ajax_item_reports() {
			if ( ! isset( $_POST['aiwp_security_frontend_item_reports'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security_frontend_item_reports'] ) ), 'aiwp_frontend_item_reports' ) ) {
				wp_die( 630 );
			}
			if ( ! AIWP_Tools::check_roles( $this->aiwp->config->options['access_front'] ) || 0 == $this->aiwp->config->options['frontend_item_reports'] ) {
				wp_die( 631 );
			}

			$allowed_dates = array( 'today', 'yesterday', '7daysAgo', '14daysAgo', '30daysAgo', '90daysAgo', '365daysAgo', '1095daysAgo' );
			$from = isset( $_POST['from'] ) ? sanitize_text_field( wp_unslash( $_POST['from'] ) ) : '';
			$to = isset( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '';
			if ( ! in_array( $from, $allowed_dates, true ) || ! in_array( $to, $allowed_dates, true ) ) {
				wp_die( 627 );
			}

			$query = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
			$uri = isset( $_POST['filter'] ) ? sanitize_text_field( wp_unslash( $_POST['filter'] ) ) : '';

			$allowed_metrics = array( 'sessions', 'users', 'pageviews' );
			$metric = isset( $_POST['metric'] ) ? sanitize_text_field( wp_unslash( $_POST['metric'] ) ) : 'pageviews';
			if ( ! in_array( $metric, $allowed_metrics, true ) || 'sessions' === $metric ) {
				$metric = 'pageviews';
			}

			if ( ob_get_length() ) {
				ob_clean();
			}
			if ( $this->aiwp->config->options['token'] && $this->aiwp->config->options['webstream_jail'] ) {
				if ( null === $this->aiwp->gapi_controller ) {
					$this->aiwp->gapi_controller = new AIWP_GAPI_Controller();
				}
			} else {
				wp_die( 624 );
			}
			if ( $this->aiwp->config->options['webstream_jail'] ) {
				$projectId = $this->aiwp->config->options['webstream_jail'];
			} else {
				wp_die( 626 );
			}
			$profile_info = AIWP_Tools::get_selected_profile( $this->aiwp->config->options['ga4_webstreams_list'], $projectId );
			if ( isset( $profile_info[4] ) ) {
				$this->aiwp->gapi_controller->timeshift = $profile_info[4];
			} else {
				$this->aiwp->gapi_controller->timeshift = (int) current_time( 'timestamp' ) - time();
			}
			$uri = '/' . ltrim( $uri, '/' );
			// allow URL correction before sending an API request
			$filter = apply_filters( 'aiwp_frontenditem_uri', $uri );
			$lastchar = substr( $filter, - 1 );
			if ( isset( $profile_info[6] ) && $profile_info[6] && '/' == $lastchar ) {
				$filter = $filter . $profile_info[6];
			}
			$queries = array_slice( array_filter( array_map( 'trim', explode( ',', $query ) ) ), 0, 6 );
			if ( empty( $queries ) ) {
				wp_die( 627 );
			}
			$results = array();
			foreach ( $queries as $value ) {
				$results[] = $this->aiwp->gapi_controller->get( $projectId, $value, $from, $to, $filter, $metric );
			}
			wp_send_json( $results );
		}

		/**
		 * Ajax handler for getting analytics data for frontend Widget
		 *
		 * @return string|int
		 */
		public function ajax_frontend_widget() {
			if ( ! isset( $_POST['aiwp_number'] ) ) {
				wp_die( 630 );
			}
			$widget_index = absint( wp_unslash( $_POST['aiwp_number'] ) );
			if ( ! $widget_index || ! is_active_widget( false, 'aiwp-frontwidget-report-' . $widget_index, 'aiwp-frontwidget-report', true ) ) {
				wp_die( 630 );
			}
			$options = get_option( 'widget_aiwp-frontwidget-report' );
			if ( is_array( $options ) && isset( $options[ $widget_index ] ) && is_array( $options[ $widget_index ] ) ) {
				$instance = $options[ $widget_index ];
			} else {
				wp_die( 632 );
			}
			$instance_period = isset( $instance['period'] ) ? $instance['period'] : '30daysAgo';
			switch ( $instance_period ) { // make sure we have a valid request
				case '7daysAgo' :
					$period = '7daysAgo';
					break;
				case '14daysAgo' :
					$period = '14daysAgo';
					break;
				default :
					$period = '30daysAgo';
					break;
			}
			$anonim = ! empty( $instance['anonim'] ) ? 1 : 0;
			if ( ob_get_length() ) {
				ob_clean();
			}
			if ( $this->aiwp->config->options['token'] && $this->aiwp->config->options['webstream_jail'] ) {
				if ( null === $this->aiwp->gapi_controller ) {
					$this->aiwp->gapi_controller = new AIWP_GAPI_Controller();
				}
			} else {
				wp_die( 624 );
			}

			$projectId = $this->aiwp->config->options['webstream_jail'];

			$profile_info = AIWP_Tools::get_selected_profile( $this->aiwp->config->options['ga4_webstreams_list'], $projectId );
			if ( isset( $profile_info[4] ) ) {
				$this->aiwp->gapi_controller->timeshift = $profile_info[4];
			} else {
				$this->aiwp->gapi_controller->timeshift = (int) current_time( 'timestamp' ) - time();
			}
			wp_send_json( $this->aiwp->gapi_controller->frontend_widget_stats_ga4( $projectId, $period, $anonim ) );
		}
	}
}
