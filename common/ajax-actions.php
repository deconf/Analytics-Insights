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
if ( ! class_exists( 'AIWP_Common_Ajax' ) ) {

	final class AIWP_Common_Ajax {

		private $aiwp;

		public function __construct() {
			$this->aiwp = AIWP();
			if ( AIWP_Tools::check_roles( $this->aiwp->config->options['access_back'] ) || AIWP_Tools::check_roles( $this->aiwp->config->options['access_front'] ) ) {
				add_action( 'wp_ajax_aiwp_set_error', array( $this, 'ajax_set_error' ) );
			}
		}

		/**
		 * Ajax handler for storing JavaScript Errors
		 *
		 * @return json|int
		 */
		public function ajax_set_error() {
			if ( ! ( AIWP_Tools::check_roles( $this->aiwp->config->options['access_back'] ) || AIWP_Tools::check_roles( $this->aiwp->config->options['access_front'] ) ) ) {
				wp_die( 631 );
			}
			$nonce = isset( $_POST['aiwp_security_set_error'] ) ? sanitize_text_field( wp_unslash( $_POST['aiwp_security_set_error'] ) ) : '';
			if ( ! $nonce || ! ( wp_verify_nonce( $nonce, 'aiwp_backend_item_reports' ) || wp_verify_nonce( $nonce, 'aiwp_frontend_item_reports' ) ) ) {
				wp_die( 640 );
			}
			$raw_response = isset( $_POST['response'] ) ? wp_unslash( $_POST['response'] ) : '';
			if ( is_array( $raw_response ) || is_object( $raw_response ) ) {
				$raw_response = wp_json_encode( $raw_response );
			}
			$clean_error = substr( sanitize_text_field( (string) $raw_response ), 0, 500 );
			if ( '' !== $clean_error ) {
				$timeout = 24 * 60 * 60;
				AIWP_Tools::set_error( $clean_error, $timeout, true );
			}
			wp_die();
		}
	}
}
