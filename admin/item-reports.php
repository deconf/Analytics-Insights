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
if ( ! class_exists( 'AIWP_Backend_Item_Reports' ) ) {

	final class AIWP_Backend_Item_Reports {

		private $aiwp;

		public function __construct() {
			$this->aiwp = AIWP();
			if ( AIWP_Tools::check_roles( $this->aiwp->config->options['access_back'] ) && 1 == $this->aiwp->config->options['backend_item_reports'] ) {
				$post_types = isset( $this->aiwp->config->options['backend_item_post_types'] ) && is_array( $this->aiwp->config->options['backend_item_post_types'] )
					? $this->aiwp->config->options['backend_item_post_types']
					: array( 'post', 'page' );

				foreach ( $post_types as $pt ) {
					$pt = sanitize_key( $pt );
					if ( ! $pt ) {
						continue;
					}
					if ( 'page' === $pt ) {
						add_filter( 'manage_pages_columns', array( $this, 'add_columns' ), 99 );
						add_action( 'manage_pages_custom_column', array( $this, 'add_icons' ), 99, 2 );
					} else {
						add_filter( "manage_{$pt}_posts_columns", array( $this, 'add_columns' ), 99 );
						add_action( "manage_{$pt}_posts_custom_column", array( $this, 'add_icons' ), 99, 2 );
					}
				}
			}
		}

		public function add_icons( $column, $id ) {
			global $wp_version;
			if ( 'aiwp_stats' != $column ) {
				return;
			}
			$id = absint( $id );
			$post_title = esc_attr( wp_strip_all_tags( get_the_title( $id ) ) );
			if ( version_compare( $wp_version, '3.8.0', '>=' ) ) {
				echo '<a id="aiwp-' . esc_attr( $id ) . '" title="' . $post_title . '" href="#' . esc_attr( $id ) . '" class="aiwp-icon dashicons-before dashicons-chart-line">&nbsp;</a>';
			} else {
				echo '<a id="aiwp-' . esc_attr( $id ) . '" title="' . $post_title . '" href="#' . esc_attr( $id ) . '"><img class="aiwp-icon-oldwp" src="' . esc_url( AIWP_URL . 'admin/images/aiwp-icon.png' ) . '" alt="" /></a>';
			}
		}

		public function add_columns( $columns ) {
			global $wp_version;
			if ( version_compare( $wp_version, '3.8.0', '>=' ) ) {
				$icon = '<span class="dashicons dashicons-chart-area" title="Analytics Insights"></span>';
			} else {
				$icon = '<img class="aiwp-icon-oldwp" src="' . esc_url( AIWP_URL . 'admin/images/aiwp-icon.png' ) . '" alt="Analytics Insights" title="Analytics Insights" />';
			}
			return array_merge( $columns, array( 'aiwp_stats' => $icon ) );
		}
	}
}
