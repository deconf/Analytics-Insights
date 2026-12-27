<?php
/**
 * Author: Alin Marcu
 * Author URI: https://deconf.com
 * Copyright 2013 Alin Marcu
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
//@formatter:off
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

final class AIWP_Settings {

	private static function update_options( $who ) {
		$aiwp = AIWP();
		$network_settings = false;
		$options = $aiwp->config->options; // Get current options
		$is_secondary_action = ( isset( $_POST['Clear'] ) || isset( $_POST['Reset'] ) || isset( $_POST['Reset_Err'] ) || isset( $_POST['Refresh'] ) || isset( $_POST['Hide'] ) );
		if ( ! $is_secondary_action && isset( $_POST['options']['aiwp_hidden'] ) && isset( $_POST['options'] ) && is_array( $_POST['options'] ) && ( isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) && 'Reset' != $who ) {
			$raw_posted = wp_unslash( $_POST['options'] );
			$allowed_map = array(
				'tracking' => array(
					'tracking_type', 'web_containerid', 'trackingcode_infooter',
					'ga_event_tracking', 'ga_aff_tracking', 'ga_hash_tracking',
					'ga_formsubmit_tracking', 'ga_pagescrolldepth_tracking',
					'ga_event_downloads', 'ga_event_affiliates', 'trackingevents_infooter',
					'ga_author_dimindex', 'ga_pubyear_dimindex', 'ga_pubyearmonth_dimindex',
					'ga_category_dimindex', 'ga_user_dimindex', 'ga_tag_dimindex',
					'tm_author_var', 'tm_pubyear_var', 'tm_pubyearmonth_var',
					'tm_category_var', 'tm_user_var', 'tm_tag_var',
					'ga_user_samplerate', 'ga_event_bouncerate',
					'ga_enhanced_links', 'ga_event_precision', 'ga_optout',
					'ga_crossdomain_tracking', 'ga_crossdomain_list',
					'ga_cookiedomain', 'ga_cookiename', 'ga_cookieexpires', 'ga_samesite',
					'amp_tracking_analytics', 'consent_mode', 'consent_url_passthrough',
					'consent_ads_data_redaction', 'consent_regions',
					'tm_optout', 'amp_tracking_tagmanager', 'amp_containerid', 'track_exclude',
				),
				'backend' => array(
					'access_back', 'switch_profile', 'backend_item_reports', 'backend_item_post_types',
					'dashboard_widget', 'ga_realtime_pages', 'ga_target_geomap', 'maps_api_key', 'pagetitle_404',
				),
				'frontend' => array(
					'access_front', 'frontend_item_reports',
				),
				'general' => array(
					'user_api', 'client_id', 'client_secret', 'webstream_jail', 'theme_color',
				),
				'network' => array(
					'network_mode', 'user_api', 'client_id', 'client_secret',
					'network_webstream', 'superadmin_tracking',
				),
			);
			if ( 'general' === $who && ! empty( $options['network_mode'] ) ) {
				$allowed_map['general'] = array( 'theme_color' );
			}
			$allowed_keys = isset( $allowed_map[ $who ] ) ? $allowed_map[ $who ] : array();
			if ( ! empty( $options['token'] ) ) {
				$allowed_keys = array_values( array_diff( $allowed_keys, array( 'user_api', 'client_id', 'client_secret' ) ) );
			}
			$filtered_input = array_intersect_key( $raw_posted, array_flip( $allowed_keys ) );
			foreach ( array( 'client_secret', 'maps_api_key' ) as $secret_field ) {
				if ( isset( $filtered_input[ $secret_field ] ) && '************' === trim( (string) $filtered_input[ $secret_field ] ) ) {
					unset( $filtered_input[ $secret_field ] );
				}
			}
			if ( isset( $filtered_input['network_webstream'] ) && is_array( $filtered_input['network_webstream'] ) ) {
				$clean_nw = array();
				foreach ( $filtered_input['network_webstream'] as $bid => $stream_val ) {
					$clean_nw[ absint( $bid ) ] = sanitize_text_field( (string) $stream_val );
				}
				$filtered_input['network_webstream'] = $clean_nw;
			}
			$new_options = $aiwp->config->validate_data( $filtered_input );
			if ( 'tracking' == $who ) {
				$options['ga_optout'] = 0;
				$options['ga_event_tracking'] = 0;
				$options['ga_enhanced_links'] = 0;
				$options['ga_event_precision'] = 0;
				$options['ga_event_bouncerate'] = 0;
				$options['ga_crossdomain_tracking'] = 0;
				$options['ga_aff_tracking'] = 0;
				$options['ga_hash_tracking'] = 0;
				$options['ga_formsubmit_tracking'] = 0;
				$options['ga_force_ssl'] = 0;
				$options['ga_pagescrolldepth_tracking'] = 0;
				$options['ga_samesite'] = '';
				$options['tm_pagescrolldepth_tracking'] = 0;
				$options['tm_optout'] = 0;
				$options['amp_tracking_analytics'] = 0;
				$options['amp_tracking_clientidapi'] = 0;
				$options['amp_tracking_tagmanager'] = 0;
				$options['consent_url_passthrough'] = 0;
				$options['consent_ads_data_redaction'] = 0;
				$options['trackingcode_infooter'] = 0;
				if ( empty( $new_options['track_exclude'] ) ) {
					$new_options['track_exclude'] = array();
				}
			} elseif ( 'backend' == $who ) {
				$options['switch_profile'] = 0;
				$options['backend_item_reports'] = 0;
				$options['dashboard_widget'] = 0;
				if ( empty( $new_options['backend_item_post_types'] ) ) {
					$new_options['backend_item_post_types'] = array();
				}
				if ( empty( $new_options['access_back'] ) || ! in_array( 'administrator', (array) $new_options['access_back'], true ) ) {
					$new_options['access_back'][] = 'administrator';
				}
			} elseif ( 'frontend' == $who ) {
				$options['frontend_item_reports'] = 0;
				if ( empty( $new_options['access_front'] ) || ! in_array( 'administrator', (array) $new_options['access_front'], true ) ) {
					$new_options['access_front'][] = 'administrator';
				}
			} elseif ( 'general' == $who ) {
				if ( empty( $options['network_mode'] ) ) {
					if ( empty( $options['token'] ) ) {
						$options['user_api'] = 0;
					}
					if ( isset( $new_options['webstream_jail'] ) && ! AIWP_Tools::get_selected_profile( $options['ga4_webstreams_list'], $new_options['webstream_jail'] ) ) {
						unset( $new_options['webstream_jail'] );
					}
				}
			} elseif ( 'network' == $who ) {
				if ( empty( $options['token'] ) ) {
					$options['user_api'] = 0;
				}
				$options['network_mode'] = 0;
				$options['superadmin_tracking'] = 0;
				$network_settings = true;
			}
			$options = array_merge( $options, $new_options );
			$options['cache_ver'] = time();
			$aiwp->config->options = $options;
			$aiwp->config->set_plugin_options( $network_settings );
		}
		return $options;
	}

	private static function navigation_tabs( $tabs, $active_tab = '' ) {
		if ( ! $active_tab || ! isset( $tabs[ $active_tab ] ) ) {
			$tab_keys = array_keys( $tabs );
			$active_tab = isset( $tab_keys[0] ) ? $tab_keys[0] : '';
		}
		echo '<input type="hidden" name="aiwp_active_tab" id="aiwp_active_tab" value="' . esc_attr( $active_tab ) . '">';
		echo '<h2 class="nav-tab-wrapper aiwp-tabs" data-active-tab="' . esc_attr( $active_tab ) . '">';
		foreach ( $tabs as $tab => $name ) {
			$active_class = ( $tab === $active_tab ) ? ' nav-tab-active' : '';
			echo "<a class='nav-tab" . esc_attr( $active_class ) . "' id='tab-" . esc_attr( $tab ) . "' href='#top#aiwp-" . esc_attr( $tab ) . "'>" . esc_html( $name ) . "</a>";
		}
		echo '</h2>';
	}

	private static function tab_panel_style( $tab_slug, $active_tab ) {
		return ( $tab_slug === $active_tab ) ? ' style="display:block;"' : ' style="display:none;"';
	}

	private static function html_stream_details( $webstream_info ) {
		if ( ! is_array( $webstream_info ) || empty( $webstream_info ) ) {
			return;
		}
		$s_name = isset( $webstream_info[0] ) ? $webstream_info[0] : '';
		$s_id   = isset( $webstream_info[1] ) ? $webstream_info[1] : '';
		$s_url  = isset( $webstream_info[2] ) ? $webstream_info[2] : '';
		$s_mid  = isset( $webstream_info[3] ) ? $webstream_info[3] : '';
		$s_tz   = isset( $webstream_info[5] ) ? $webstream_info[5] : '';
		?>
		<div class="aiwp-stream-card">
			<div class="aiwp-stream-item">
				<span class="aiwp-stream-label"><?php esc_html_e( 'Stream Name:', 'analytics-insights' ); ?></span>
				<span class="aiwp-stream-value"><?php echo esc_html( $s_name ); ?></span>
			</div>
			<div class="aiwp-stream-item">
				<span class="aiwp-stream-label"><?php esc_html_e( 'Measurement ID:', 'analytics-insights' ); ?></span>
				<span class="aiwp-measurement-badge"><?php echo esc_html( $s_mid ); ?></span>
			</div>
			<div class="aiwp-stream-item">
				<span class="aiwp-stream-label"><?php esc_html_e( 'Stream URL:', 'analytics-insights' ); ?></span>
				<span class="aiwp-stream-value"><?php echo esc_html( $s_url ); ?></span>
			</div>
			<div class="aiwp-stream-item">
				<span class="aiwp-stream-label"><?php esc_html_e( 'Time Zone:', 'analytics-insights' ); ?></span>
				<span class="aiwp-stream-value"><?php echo esc_html( $s_tz ); ?></span>
			</div>
			<div class="aiwp-stream-item is-full">
				<span class="aiwp-stream-label"><?php esc_html_e( 'Stream ID:', 'analytics-insights' ); ?></span>
				<span class="aiwp-stream-value"><?php echo esc_html( $s_id ); ?></span>
			</div>
		</div>
		<?php
	}

	private static function html_stream_missing_callout( $options ) {
		$is_net_mode = ( is_multisite() && ! empty( $options['network_mode'] ) );
		$has_token   = ! empty( $options['token'] );
		$cta_url     = '';
		$btn_label   = '';

		if ( $is_net_mode ) {
			if ( current_user_can( 'manage_network_options' ) ) {
				$cta_url = network_admin_url( 'admin.php?page=aiwp_settings' );
				if ( ! $has_token ) {
					$title     = __( 'Network Authorization Required', 'analytics-insights' );
					$desc      = __( 'Google Analytics 4 (gtag.js) is selected. Authorize the plugin and assign a Web Data Stream to this site in Network Admin to activate tracking.', 'analytics-insights' );
					$btn_label = __( 'Authorize in Network Admin', 'analytics-insights' );
				} else {
					$title     = __( 'Web Data Stream Not Assigned', 'analytics-insights' );
					$desc      = __( 'Google Analytics 4 (gtag.js) is selected, but no Web Data Stream is assigned to this site yet. Select a stream in Network Admin to activate tracking.', 'analytics-insights' );
					$btn_label = __( 'Assign Stream in Network Admin', 'analytics-insights' );
				}
			} else {
				$title = __( 'Web Data Stream Not Assigned', 'analytics-insights' );
				$desc  = __( 'Google Analytics 4 (gtag.js) is selected, but no Web Data Stream has been assigned to this site yet. Please contact your Network Administrator.', 'analytics-insights' );
			}
		} else {
			$cta_url = admin_url( 'admin.php?page=aiwp_settings#aiwp_auth' );
			if ( ! $has_token ) {
				$title     = __( 'Plugin Authorization Required', 'analytics-insights' );
				$desc      = __( 'Google Analytics 4 (gtag.js) is selected. Authorize the plugin to activate automatic tracking on your site.', 'analytics-insights' );
				$btn_label = __( 'Authorize Plugin', 'analytics-insights' );
			} else {
				$title     = __( 'Web Data Stream Required', 'analytics-insights' );
				$desc      = __( 'The plugin is authorized, but no GA4 Web Data Stream is selected yet. Choose a Web Data Stream in General Settings to activate tracking.', 'analytics-insights' );
				$btn_label = __( 'Select Web Data Stream', 'analytics-insights' );
			}
		}
		?>
		<div class="aiwp-stream-callout">
					<div class="aiwp-stream-callout-head">
						<span class="aiwp-stream-callout-icon" aria-hidden="true">
							<svg width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M10 6.25V10.4M10 13.55H10.008M18 10C18 14.4183 14.4183 18 10 18C5.58172 18 2 14.4183 2 10C2 5.58172 5.58172 2 10 2C14.4183 2 18 5.58172 18 10Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</span>
						<strong class="aiwp-stream-callout-title"><?php echo esc_html( $title ); ?></strong>
					</div>
					<p class="aiwp-stream-callout-desc"><?php echo esc_html( $desc ); ?></p>
					<?php if ( '' !== $cta_url ) : ?>
						<div class="aiwp-stream-callout-actions">
							<a class="button button-primary aiwp-stream-callout-btn" href="<?php echo esc_url( $cta_url ); ?>">
								<span><?php echo esc_html( $btn_label ); ?></span>
								<svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
									<path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
								</svg>
							</a>
						</div>
					<?php endif; ?>
				</div>
		<?php
	}

	private static function html_role_chips( $field_name, $selected_roles, $lock_admin = false ) {
		$wp_roles = new WP_Roles();
		$selected_roles = is_array( $selected_roles ) ? $selected_roles : array();
		echo '<div class="aiwp-roles-grid">';
		foreach ( $wp_roles->role_names as $role => $name ) {
			if ( 'subscriber' !== $role ) {
				$is_admin_locked = ( $lock_admin && 'administrator' === $role );
				$is_checked      = ( in_array( $role, $selected_roles, true ) || $is_admin_locked );
				$chip_classes    = 'aiwp-role-chip' . ( $is_checked ? ' is-checked' : '' ) . ( $is_admin_locked ? ' is-disabled' : '' );
				?>
				<label class="<?php echo esc_attr( $chip_classes ); ?>">
					<input type="checkbox" name="<?php echo esc_attr( $field_name ); ?>[]" value="<?php echo esc_attr( $role ); ?>" <?php checked( $is_checked, true ); ?> <?php disabled( $is_admin_locked, true ); ?> />
					<span><?php echo esc_html( $name ); ?></span>
				</label>
				<?php
			}
		}
		echo '</div>';
	}

	private static function html_post_type_chips( $field_name, $selected_types ) {
		$selected_types = is_array( $selected_types ) ? $selected_types : array( 'post', 'page' );
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		echo '<div class="aiwp-roles-grid">';
		if ( is_array( $post_types ) ) {
			foreach ( $post_types as $pt_slug => $pt_obj ) {
				if ( 'attachment' === $pt_slug ) {
					continue;
				}
				$pt_label = ( is_object( $pt_obj ) && isset( $pt_obj->labels->name ) && $pt_obj->labels->name ) ? $pt_obj->labels->name : $pt_slug;
				$is_checked = in_array( $pt_slug, $selected_types, true );
				$chip_classes = 'aiwp-role-chip' . ( $is_checked ? ' is-checked' : '' );
				?>
				<label class="<?php echo esc_attr( $chip_classes ); ?>">
					<input type="checkbox" name="<?php echo esc_attr( $field_name ); ?>[]" value="<?php echo esc_attr( $pt_slug ); ?>" <?php checked( $is_checked, true ); ?> />
					<span><?php echo esc_html( $pt_label ); ?></span>
				</label>
				<?php
			}
		}
		echo '</div>';
	}

	private static function html_consent_mode_section( $options ) {
		$cm_mode = isset( $options['consent_mode'] ) ? $options['consent_mode'] : 'disabled';
		$cm_pass = ! empty( $options['consent_url_passthrough'] ) ? 1 : 0;
		$cm_redact = ! empty( $options['consent_ads_data_redaction'] ) ? 1 : 0;
		$cm_regions = isset( $options['consent_regions'] ) ? $options['consent_regions'] : '';
		self::html_section_delimiter( __( 'Google Consent Mode v2', 'analytics-insights' ), true );
		?>
		<tr>
			<td class="aiwp-settings-title">
				<label for="consent_mode"><?php esc_html_e( 'Consent Mode:', 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="consent_mode" name="options[consent_mode]">
					<option value="disabled" <?php selected( $cm_mode, 'disabled' ); ?>><?php esc_html_e( 'Disabled', 'analytics-insights' ); ?></option>
					<option value="advanced" <?php selected( $cm_mode, 'advanced' ); ?>><?php esc_html_e( 'Advanced (Default Denied — cookieless pings until consent)', 'analytics-insights' ); ?></option>
					<option value="basic" <?php selected( $cm_mode, 'basic' ); ?>><?php esc_html_e( 'Basic (Default Denied — load script only after consent)', 'analytics-insights' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="consent_regions"><?php esc_html_e( 'Target Regions:', 'analytics-insights' ); ?></label>
			</td>
			<td>
				<input type="text" id="consent_regions" name="options[consent_regions]" value="<?php echo esc_attr( $cm_regions ); ?>" size="40" placeholder="<?php esc_attr_e( 'e.g. EEA, GB, CH (leave blank for all visitors)', 'analytics-insights' ); ?>">
			</td>
		</tr>
		<?php
		self::html_switch_button( 'options[consent_url_passthrough]', 1, 'consent_url_passthrough', $cm_pass, __( 'enable URL passthrough for cookieless attribution', 'analytics-insights' ) );
		self::html_switch_button( 'options[consent_ads_data_redaction]', 1, 'consent_ads_data_redaction', $cm_redact, __( 'redact ads data when ad_storage is denied', 'analytics-insights' ) );
	}

	private static function html_form_begin( $text, $action, $message ) {
		$aiwp = AIWP();
		$is_connected = ! empty( $aiwp->config->options['token'] );
		$mid_badge = '';
		if ( $is_connected && ! empty( $aiwp->config->options['webstream_jail'] ) && ! empty( $aiwp->config->options['ga4_webstreams_list'] ) ) {
			$ws = AIWP_Tools::get_selected_profile( $aiwp->config->options['ga4_webstreams_list'], $aiwp->config->options['webstream_jail'] );
			if ( isset( $ws[3] ) && $ws[3] ) {
				$mid_badge = ' • ' . $ws[3];
			}
		}
		?>
<div class="wrap aiwp-settings-wrap">
	<h1 class="screen-reader-text"><?php echo esc_html( $text ); ?></h1>
	<hr class="wp-header-end">

	<div class="aiwp-topbar">
		<div class="aiwp-topbar-brand">
			<div class="aiwp-brand-logo" aria-hidden="true">
				<svg viewBox="0 0 256 256" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path fill-rule="evenodd" clip-rule="evenodd" fill="#404040" d="M12.00,231.12L50.25,162.87A25.51,25.51 0 1,1 86.91,150.05L114.87,170.43A25.51,25.51 0 0,1 153.55,159.00L207.34,73.33A25.51,25.51 0 1,1 231.08,72.57L231.08,231.12ZM50.35,140.84a12.77,12.77 0 1,0 25.55,0a12.77,12.77 0 1,0 -25.55,0ZM125.86,179.70a12.77,12.77 0 1,0 25.55,0a12.77,12.77 0 1,0 -25.55,0ZM205.72,50.39a12.77,12.77 0 1,0 25.55,0a12.77,12.77 0 1,0 -25.55,0Z"/>
				</svg>
			</div>
			<div class="aiwp-brand-titles">
				<div class="aiwp-brand-title-row">
					<span class="aiwp-brand-name">Analytics Insights</span>
					<span class="aiwp-version-pill">v<?php echo esc_html( AIWP_CURRENT_VERSION ); ?></span>
				</div>
				<p class="aiwp-page-subtitle"><?php echo esc_html( $text ); ?></p>
			</div>
		</div>
		<div class="aiwp-topbar-actions">
			<?php if ( $is_connected ) : ?>
				<span class="aiwp-status-pill is-connected">
					<span class="aiwp-status-dot"></span>
					<?php echo esc_html( __( 'GA4 Connected', 'analytics-insights' ) . $mid_badge ); ?>
				</span>
			<?php else : ?>
				<span class="aiwp-status-pill is-disconnected">
					<span class="aiwp-status-dot"></span>
					<?php esc_html_e( 'Not Authorized', 'analytics-insights' ); ?>
				</span>
			<?php endif; ?>
			<a class="aiwp-doc-link" href="<?php echo esc_url( 'https://deconf.com/analytics-insights-google-analytics-dashboard-wordpress/?utm_source=aiwp_config&utm_medium=link&utm_content=topbar_docs&utm_campaign=aiwp' ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Documentation', 'analytics-insights' ); ?>
			</a>
		</div>
	</div>

	<?php
	if ( ! empty( $message ) ) {
		echo wp_kses(
			$message,
			array(
				'div' => array( 'class' => array(), 'id' => array() ),
				'p'   => array(),
				'a'   => array( 'href' => array(), 'target' => array(), 'rel' => array() ),
			)
		);
	}
	?>

	<div id="poststuff" class="aiwp aiwp-layout-grid">
		<div id="post-body-content" class="aiwp-main-col">
			<form name="aiwp_form" method="post" action="<?php echo esc_url( $action ); ?>">
				<div class="aiwp-card">
					<div class="aiwp-card-body">
						<input type="hidden" name="options[aiwp_hidden]" value="Y">
						<?php wp_nonce_field( 'aiwp_form', 'aiwp_security' ); ?>
	<?php
	}

	private static function html_form_end() {
		?>
					</div>
				</div>
			</form>
		</div>
		<?php
	}

	private static function html_switch_button( $option_name, $option_value, $option_id, $checked, $option_text, $disabled = false, $onchange = false ) {
		if ( $disabled ) {
			return;
		}
		?>
<tr>
	<td colspan="2" class="aiwp-switch-cell">
		<div class="aiwp-toggle-row">
			<label class="aiwp-switch" for="<?php echo esc_attr( $option_id ); ?>">
				<input type="checkbox" name="<?php echo esc_attr( $option_name ); ?>" value="<?php echo esc_attr( $option_value ); ?>" class="aiwp-settings-switchoo-checkbox" id="<?php echo esc_attr( $option_id ); ?>" <?php checked( $checked, 1 ); ?> <?php disabled( $disabled, true ); ?> <?php if ( $onchange ) { echo ' onchange="this.form.submit()"'; } ?>>
				<span class="aiwp-switch-slider"></span>
			</label>
			<label class="switch-desc" for="<?php echo esc_attr( $option_id ); ?>"><?php echo esc_html( $option_text ); ?></label>
		</div>
	</td>
</tr>
		<?php
	}

	private static function html_section_delimiter( $title = false, $withhr = true, $withspan = true, $disabled = false ) {
		?>
<tr>
	<td class="aiwp-section-cell" <?php if ( $withspan ) echo 'colspan="2"'; ?>>
		<?php
		if ( $withhr ) {
			echo '<hr class="aiwp-section-divider">';
		}
		if ( $title ) {
			echo '<h2 class="aiwp-section-heading">' . esc_html( $title ) . '</h2>';
		}
		?>
	</td>
</tr>
		<?php
	}

	public static function frontend_settings() {
		$aiwp = AIWP();
		$message = '';
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options = self::update_options( 'frontend' );
		if ( isset( $_POST['options']['aiwp_hidden'] ) ) {
			$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "Settings saved.", 'analytics-insights' ) . "</p></div>";
			if ( ! ( isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) ) {
				$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "You do not have sufficient permissions to access this page.", 'analytics-insights' ) . "</p></div>";
			}
		}
		?>
<?php self::html_form_begin( __( "Google Analytics Frontend Settings", 'analytics-insights' ), admin_url( 'admin.php?page=aiwp_frontend_settings' ), $message ); ?>
<table class="aiwp-settings-options">
	<?php self::html_section_delimiter(__( "Permissions", 'analytics-insights' ), false); ?>
	<tr>
		<td class="roles aiwp-settings-title">
			<label for="access_front"><?php _e("Show stats to:", 'analytics-insights' ); ?></label>
		</td>
		<td class="aiwp-settings-roles">
			<?php self::html_role_chips( 'options[access_front]', $options['access_front'], true ); ?>
		</td>
	</tr>
	<?php self::html_switch_button('options[frontend_item_reports]', 1, 'frontend_item_reports', $options['frontend_item_reports'], __("enable web page reports on frontend", 'analytics-insights') ); ?>
</table>
<div class="aiwp-card-footer">
	<input type="submit" name="Submit" class="button button-primary" value="<?php esc_attr_e( 'Save Changes', 'analytics-insights' ); ?>" />
</div>
<?php self::html_form_end(); ?>
<?php	AIWP_Tools::load_view( 'admin/views/settings-sidebar.php', array() );
	}

	public static function backend_settings() {
		$aiwp = AIWP();
		$message = '';
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options = self::update_options( 'backend' );
		if ( isset( $_POST['options']['aiwp_hidden'] ) ) {
			$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "Settings saved.", 'analytics-insights' ) . "</p></div>";
			if ( ! ( isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) ) {
				$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "You do not have sufficient permissions to access this page.", 'analytics-insights' ) . "</p></div>";
			}
		}
		?>
<?php self::html_form_begin( __( "Google Analytics Backend Settings", 'analytics-insights' ), admin_url( 'admin.php?page=aiwp_backend_settings' ), $message ); ?>
<table class="aiwp-settings-options">
	<?php self::html_section_delimiter(__( "Permissions", 'analytics-insights' ), false); ?>
	<tr>
		<td class="roles aiwp-settings-title">
			<label for="access_back"><?php _e("Show stats to:", 'analytics-insights' ); ?></label>
		</td>
		<td class="aiwp-settings-roles">
			<?php self::html_role_chips( 'options[access_back]', $options['access_back'], true ); ?>
		</td>
	</tr>
 <?php self::html_switch_button('options[switch_profile]', 1, 'switch_profile', $options['switch_profile'], __( "enable Switch Property functionality", 'analytics-insights') ); ?>
 <?php self::html_switch_button('options[backend_item_reports]', 1, 'backend_item_reports', $options['backend_item_reports'], __( "enable per-item reports on Posts, Pages and Custom Post Types", 'analytics-insights') ); ?>
	<tr>
		<td class="roles aiwp-settings-title">
			<label><?php esc_html_e( 'Item Report Post Types:', 'analytics-insights' ); ?></label>
		</td>
		<td class="aiwp-settings-roles">
			<?php self::html_post_type_chips( 'options[backend_item_post_types]', isset( $options['backend_item_post_types'] ) ? $options['backend_item_post_types'] : array( 'post', 'page' ) ); ?>
		</td>
	</tr>
 <?php self::html_switch_button('options[dashboard_widget]', 1, 'dashboard_widget', $options['dashboard_widget'], __( "enable the main Dashboard Widget", 'analytics-insights') ); ?>
 <?php self::html_section_delimiter(__( "Real-Time Settings", 'analytics-insights' )); ?>
	<tr>
		<td class="aiwp-settings-title">
			<label for="ga_realtime_pages"><?php _e("Maximum number of pages to display on real-time tab:", 'analytics-insights'); ?></label>
		</td>
		<td>
			<input type="number" name="options[ga_realtime_pages]" id="ga_realtime_pages" value="<?php echo (int) $options['ga_realtime_pages']; ?>" min="1" max="200" size="3">
		</td>
	</tr>
			<?php self::html_section_delimiter(__( "Location Settings", 'analytics-insights' )); ?>
	<tr>
		<td class="aiwp-settings-title">
			<label for="ga_target_geomap"><?php _e("Target Map Country:", 'analytics-insights' ); ?></label>
		</td>
		<td>
			<select id="ga_target_geomap" name="options[ga_target_geomap]">
			<?php $country_codes = AIWP_Tools::get_countrycodes(); ?>
			<?php foreach ( $country_codes as $key => $value ) : ?>
			<?php if ( $value ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $value, $options['ga_target_geomap'] ); ?> >
	  		<?php echo esc_html( $value ) ?>
				</option>
			<?php endif; ?>
			<?php endforeach; ?>
			</select>
		</td>
	</tr>
	<?php self::html_section_delimiter(__( "Google Maps Settings", 'analytics-insights' )); ?>
	<tr>
		<td class="aiwp-settings-title">
			<label for="maps_api_key"><?php echo esc_html__( "API Key:", 'analytics-insights' ); ?></label>
		</td>
		<td>
			<input type="password" id="maps_api_key" autocomplete="new-password" name="options[maps_api_key]" value="<?php echo ! empty( $options['maps_api_key'] ) ? '************' : ''; ?>" size="50">
		</td>
	</tr>
	<?php self::html_section_delimiter(__( "404 Errors Report", 'analytics-insights' )); ?>
	<tr>
		<td class="aiwp-settings-title">
			<label for="pagetitle_404"><?php echo esc_html__( "404 Page Title contains:", 'analytics-insights' ); ?></label>
		</td>
		<td>
			<input type="text" id="pagetitle_404" name="options[pagetitle_404]" value="<?php echo esc_attr( $options['pagetitle_404'] ); ?>" size="25">
		</td>
	</tr>
</table>
<div class="aiwp-card-footer">
	<input type="submit" name="Submit" class="button button-primary" value="<?php esc_attr_e( 'Save Changes', 'analytics-insights' ); ?>" />
</div>
<?php self::html_form_end(); ?>
<?php
		AIWP_Tools::load_view( 'admin/views/settings-sidebar.php', array() );
	}

	public static function tracking_settings() {
		$aiwp = AIWP();
		$message = '';
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options = self::update_options( 'tracking' );
		if ( isset( $_POST['options']['aiwp_hidden'] ) ) {
			$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "Settings saved.", 'analytics-insights' ) . "</p></div>";
			if ( ! ( isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) ) {
				$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "You do not have sufficient permissions to access this page.", 'analytics-insights' ) . "</p></div>";
			}
		}
		if ( 'ga4tracking' == $options['tracking_type'] ) {
			$tabs = array( 'basic' => __( "Basic Settings", 'analytics-insights' ), 'events' => __( "Events Tracking", 'analytics-insights' ), 'custom' => __( "Custom Definitions", 'analytics-insights' ), 'exclude' => __( "Exclude Tracking", 'analytics-insights' ), 'advanced' => __( "Advanced Settings", 'analytics-insights' ), 'integration' => __( "Integration", 'analytics-insights' ) );
		} else if ( 'tagmanager' == $options['tracking_type'] ) {
			$tabs = array( 'basic' => __( "Basic Settings", 'analytics-insights' ), 'tmdatalayervars' => __( "DataLayer Variables", 'analytics-insights' ), 'exclude' => __( "Exclude Tracking", 'analytics-insights' ), 'tmadvanced' => __( "Advanced Settings", 'analytics-insights' ), 'tmintegration' => __( "Integration", 'analytics-insights' ) );
		} else {
			$tabs = array( 'basic' => __( "Basic Settings", 'analytics-insights' ) );
		}
		$active_tab = 'basic';
		if ( isset( $_POST['aiwp_active_tab'] ) ) {
			$posted_tab = sanitize_key( wp_unslash( $_POST['aiwp_active_tab'] ) );
			if ( isset( $tabs[ $posted_tab ] ) ) {
				$active_tab = $posted_tab;
			}
		}
		$tracking_action = admin_url( 'admin.php?page=aiwp_tracking_settings' ) . '#top#aiwp-' . $active_tab;
		?>
<?php self::html_form_begin( __( "Google Analytics Tracking Code", 'analytics-insights' ), $tracking_action, $message ); ?>
<?php self::navigation_tabs( $tabs, $active_tab ); ?>
<div id="aiwp-basic"<?php echo self::tab_panel_style( 'basic', $active_tab ); ?>>
	<table class="aiwp-settings-options">
		<?php self::html_section_delimiter(__( "Tracking Settings", 'analytics-insights' ), false); ?>
		<tr>
			<td class="aiwp-settings-title">
				<label for="tracking_type"><?php _e("Tracking Type:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="tracking_type" name="options[tracking_type]" onchange="this.form.submit()">
					<option value="ga4tracking" <?php selected( $options['tracking_type'], 'ga4tracking' ); ?>><?php _e( "Google Analytics 4", 'analytics-insights' ); ?></option>
					<option value="tagmanager" <?php selected( $options['tracking_type'], 'tagmanager' ); ?>><?php _e( "Tag Manager", 'analytics-insights' ); ?></option>
					<option value="disabled" <?php selected( $options['tracking_type'], 'disabled' ); ?>><?php _e( "Disabled", 'analytics-insights' ); ?></option>
				</select>
			</td>
		</tr>
	 <?php if ( 'ga4tracking' == $options['tracking_type'] ) : ?>
		<?php
		$webstream_info = ( ! empty( $aiwp->config->options['webstream_jail'] ) && ! empty( $aiwp->config->options['ga4_webstreams_list'] ) )
			? AIWP_Tools::get_selected_profile( $aiwp->config->options['ga4_webstreams_list'], $aiwp->config->options['webstream_jail'] )
			: false;
		?>
		<tr>
			<td class="aiwp-settings-title"></td>
			<td>
			<?php if ( is_array( $webstream_info ) && ! empty( $webstream_info ) ) : ?>
				<?php self::html_stream_details( $webstream_info ); ?>
			<?php else : ?>
				<?php self::html_stream_missing_callout( $options ); ?>
			<?php endif; ?>
			</td>
		</tr>
			<?php elseif ( 'tagmanager' == $options['tracking_type'] ) : ?>
		<tr>
			<td class="aiwp-settings-title">
				<label for="web_containerid"><?php _e("Web Container ID:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<input type="text" id="web_containerid" name="options[web_containerid]" value="<?php echo esc_attr($options['web_containerid']); ?>" size="15">
			</td>
		</tr>
			<?php endif; ?>
		<tr>
			<td class="aiwp-settings-title">
				<label for="trackingcode_infooter"><?php _e("Code Placement:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="trackingcode_infooter" name="options[trackingcode_infooter]">
					<option value="0" <?php selected( $options['trackingcode_infooter'], 0 ); ?>><?php _e("HTML Head", 'analytics-insights');?></option>
					<option value="1" <?php selected( $options['trackingcode_infooter'], 1 ); ?>><?php _e("HTML Body", 'analytics-insights');?></option>
				</select>
			</td>
		</tr>
	</table>
</div>
<div id="aiwp-events"<?php echo self::tab_panel_style( 'events', $active_tab ); ?>>
	<table class="aiwp-settings-options">
		<?php self::html_section_delimiter(__( "Events Tracking", 'analytics-insights' ), false); ?>
		<?php self::html_switch_button('options[ga_event_tracking]', 1, 'ga_event_tracking', $options['ga_event_tracking'], __( "track downloads, mailto, telephone and outbound links", 'analytics-insights') ); ?>
		<?php self::html_switch_button('options[ga_aff_tracking]', 1, 'ga_aff_tracking', $options['ga_aff_tracking'], __( "track affiliate links", 'analytics-insights') ); ?>
		<?php self::html_switch_button('options[ga_hash_tracking]', 1, 'ga_hash_tracking', $options['ga_hash_tracking'], __( "track fragment identifiers, hashmarks (#) in URI links", 'analytics-insights') ); ?>
		<?php self::html_switch_button('options[ga_formsubmit_tracking]', 1, 'ga_formsubmit_tracking', $options['ga_formsubmit_tracking'], __( "track form submit actions", 'analytics-insights') ); ?>
		<?php self::html_switch_button('options[ga_pagescrolldepth_tracking]', 1, 'ga_pagescrolldepth_tracking', $options['ga_pagescrolldepth_tracking'], __( "track page scrolling depth", 'analytics-insights') ); ?>
	 <tr>
			<td class="aiwp-settings-title">
				<label for="ga_event_downloads"><?php _e("Downloads Regex:", 'analytics-insights'); ?></label>
			</td>
			<td>
				<input type="text" id="ga_event_downloads" name="options[ga_event_downloads]" value="<?php echo esc_attr($options['ga_event_downloads']); ?>" size="50">
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_event_affiliates"><?php _e("Affiliates Regex:", 'analytics-insights'); ?></label>
			</td>
			<td>
				<input type="text" id="ga_event_affiliates" name="options[ga_event_affiliates]" value="<?php echo esc_attr($options['ga_event_affiliates']); ?>" size="50">
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="trackingevents_infooter"><?php _e("Code Placement:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="trackingevents_infooter" name="options[trackingevents_infooter]">
					<option value="0" <?php selected( $options['trackingevents_infooter'], 0 ); ?>><?php _e("HTML Head", 'analytics-insights');?></option>
					<option value="1" <?php selected( $options['trackingevents_infooter'], 1 ); ?>><?php _e("HTML Body", 'analytics-insights');?></option>
				</select>
			</td>
		</tr>
	</table>
</div>
<div id="aiwp-custom"<?php echo self::tab_panel_style( 'custom', $active_tab ); ?>>
	<table class="aiwp-settings-options">
		<?php self::html_section_delimiter(__( "Custom Dimensions", 'analytics-insights' ), false); ?>
		<?php $dimprefix = 'ga4tracking' == $options['tracking_type'] ? 'aiwp_dim_' : 'dimension' ?>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_author_dimindex"><?php _e("Authors:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="ga_author_dimindex" name="options[ga_author_dimindex]">
										<?php for ($i=0;$i<21;$i++) : ?>
											<option value="<?php echo (int) $i;?>" <?php selected( $options['ga_author_dimindex'], $i ); ?>><?php echo 0 == $i ?'Disabled':$dimprefix . ' ' .(int) $i; ?></option>
										<?php endfor; ?>
			 </select>
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_pubyear_dimindex"><?php _e("Publication Year:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="ga_pubyear_dimindex" name="options[ga_pubyear_dimindex]">
										<?php for ($i=0;$i<21;$i++) : ?>
											<option value="<?php echo (int) $i;?>" <?php selected( $options['ga_pubyear_dimindex'], $i ); ?>><?php echo 0 == $i ?'Disabled':$dimprefix . ' ' .(int) $i; ?></option>
										<?php endfor; ?>
				</select>
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_pubyearmonth_dimindex"><?php _e("Publication Month:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="ga_pubyearmonth_dimindex" name="options[ga_pubyearmonth_dimindex]">
										<?php for ($i=0;$i<21;$i++) : ?>
											<option value="<?php echo (int) $i;?>" <?php selected( $options['ga_pubyearmonth_dimindex'], $i ); ?>><?php echo 0 == $i ?'Disabled':$dimprefix . ' ' .(int) $i; ?></option>
										<?php endfor; ?>
				</select>
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_category_dimindex"><?php _e("Categories:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="ga_category_dimindex" name="options[ga_category_dimindex]">
										<?php for ($i=0;$i<21;$i++) : ?>
											<option value="<?php echo (int) $i;?>" <?php selected( $options['ga_category_dimindex'], $i ); ?>><?php echo 0 == $i ? 'Disabled':$dimprefix . ' ' .(int) $i; ?></option>
										<?php endfor; ?>
				</select>
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_user_dimindex"><?php _e("User Type:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="ga_user_dimindex" name="options[ga_user_dimindex]">
										<?php for ($i=0;$i<21;$i++) : ?>
											<option value="<?php echo (int) $i;?>" <?php selected( $options['ga_user_dimindex'], $i ); ?>><?php echo 0 == $i ? 'Disabled':$dimprefix . ' ' .(int) $i; ?></option>
										<?php endfor; ?>
				</select>
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_tag_dimindex"><?php _e("Tags:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="ga_tag_dimindex" name="options[ga_tag_dimindex]">
										<?php for ($i=0;$i<21;$i++) : ?>
										<option value="<?php echo (int) $i;?>" <?php selected( $options['ga_tag_dimindex'], $i ); ?>><?php echo 0 == $i ? 'Disabled':$dimprefix . ' ' .(int) $i; ?></option>
										<?php endfor; ?>
				</select>
			</td>
		</tr>
	</table>
</div>
<div id="aiwp-tmdatalayervars"<?php echo self::tab_panel_style( 'tmdatalayervars', $active_tab ); ?>>
	<table class="aiwp-settings-options">
							 <?php self::html_section_delimiter(__( "Main Variables", 'analytics-insights' ), false); ?>
	 <tr>
			<td class="aiwp-settings-title">
				<label for="tm_author_var"><?php _e("Authors:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="tm_author_var" name="options[tm_author_var]">
					<option value="1" <?php selected( $options['tm_author_var'], 1 ); ?>>aiwpAuthor</option>
					<option value="0" <?php selected( $options['tm_author_var'], 0 ); ?>><?php _e( "Disabled", 'analytics-insights' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="tm_pubyear_var"><?php _e("Publication Year:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="tm_pubyear_var" name="options[tm_pubyear_var]">
					<option value="1" <?php selected( $options['tm_pubyear_var'], 1 ); ?>>aiwpPublicationYear</option>
					<option value="0" <?php selected( $options['tm_pubyear_var'], 0 ); ?>><?php _e( "Disabled", 'analytics-insights' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="tm_pubyearmonth_var"><?php _e("Publication Month:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="tm_pubyearmonth_var" name="options[tm_pubyearmonth_var]">
					<option value="1" <?php selected( $options['tm_pubyearmonth_var'], 1 ); ?>>aiwpPublicationYearMonth</option>
					<option value="0" <?php selected( $options['tm_pubyearmonth_var'], 0 ); ?>><?php _e( "Disabled", 'analytics-insights' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="tm_category_var"><?php _e("Categories:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="tm_category_var" name="options[tm_category_var]">
					<option value="1" <?php selected( $options['tm_category_var'], 1 ); ?>>aiwpCategory</option>
					<option value="0" <?php selected( $options['tm_category_var'], 0 ); ?>><?php _e( "Disabled", 'analytics-insights' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="tm_user_var"><?php _e("User Type:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="tm_user_var" name="options[tm_user_var]">
					<option value="1" <?php selected( $options['tm_user_var'], 1 ); ?>>aiwpUser</option>
					<option value="0" <?php selected( $options['tm_user_var'], 0 ); ?>><?php _e( "Disabled", 'analytics-insights' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="tm_tag_var"><?php _e("Tags:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="tm_tag_var" name="options[tm_tag_var]">
					<option value="1" <?php selected( $options['tm_tag_var'], 1 ); ?>>aiwpTag</option>
					<option value="0" <?php selected( $options['tm_tag_var'], 0 ); ?>><?php _e( "Disabled", 'analytics-insights' ); ?></option>
				</select>
			</td>
		</tr>
	</table>
</div>
<div id="aiwp-advanced"<?php echo self::tab_panel_style( 'advanced', $active_tab ); ?>>
	<table class="aiwp-settings-options">
			<?php self::html_section_delimiter(__( "Advanced Tracking", 'analytics-insights' ), false); ?>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_user_samplerate"><?php _e("User Sample Rate:", 'analytics-insights'); ?></label>
			</td>
			<td>
				<input type="number" id="ga_user_samplerate" name="options[ga_user_samplerate]" value="<?php echo (int)($options['ga_user_samplerate']); ?>" max="100" min="1">
				%
			</td>
		</tr>
		<tr>
			<td colspan="2" class="aiwp-settings-info">
				<?php esc_html_e( 'Note: IP address anonymization is built into Google Analytics 4 and active automatically.', 'analytics-insights' ); ?>
			</td>
		</tr>
		<?php self::html_switch_button('options[ga_event_bouncerate]', 1, 'ga_event_bouncerate', $options['ga_event_bouncerate'], __( "exclude events from bounce-rate and time on page calculation", 'analytics-insights') ); ?>
		<?php self::html_switch_button('options[ga_enhanced_links]', 1, 'ga_enhanced_links', $options['ga_enhanced_links'], __( "enable enhanced link attribution", 'analytics-insights') ); ?>
		<?php self::html_switch_button('options[ga_event_precision]', 1, 'ga_event_precision', $options['ga_event_precision'], __( "use hitCallback to increase event tracking accuracy", 'analytics-insights') ); ?>
		<?php self::html_switch_button('options[ga_optout]', 1, 'ga_optout', $options['ga_optout'], __( "enable support for user opt-out", 'analytics-insights') ); ?>
		<?php self::html_section_delimiter(__( "Cross-domain Tracking", 'analytics-insights' ), false); ?>
		<?php self::html_switch_button('options[ga_crossdomain_tracking]', 1, 'ga_crossdomain_tracking', $options['ga_crossdomain_tracking'], __( "enable cross domain tracking", 'analytics-insights') ); ?>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_crossdomain_list"><?php _e("Cross Domains:", 'analytics-insights'); ?></label>
			</td>
			<td>
				<input type="text" id="ga_crossdomain_list" name="options[ga_crossdomain_list]" value="<?php echo esc_attr($options['ga_crossdomain_list']); ?>" size="50">
			</td>
		</tr>
		<?php self::html_section_delimiter(__( "Cookie Customization", 'analytics-insights' ), false); ?>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_cookiedomain"><?php _e("Cookie Domain:", 'analytics-insights'); ?></label>
			</td>
			<td>
				<input type="text" id="ga_cookiedomain" name="options[ga_cookiedomain]" value="<?php echo esc_attr($options['ga_cookiedomain']); ?>" size="50">
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_cookiename"><?php _e("Cookie Name:", 'analytics-insights'); ?></label>
			</td>
			<td>
				<input type="text" id="ga_cookiename" name="options[ga_cookiename]" value="<?php echo esc_attr($options['ga_cookiename']); ?>" size="50">
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_cookieexpires"><?php _e("Cookie Expires:", 'analytics-insights'); ?></label>
			</td>
			<td>
				<input type="text" id="ga_cookieexpires" name="options[ga_cookieexpires]" value="<?php echo esc_attr($options['ga_cookieexpires']); ?>" size="10">
										<?php _e("seconds", 'analytics-insights' ); ?>
			</td>
		</tr>
		<tr>
			<td class="aiwp-settings-title">
				<label for="ga_samesite"><?php _e("SameSite Attribute:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<select id="ga_samesite" name="options[ga_samesite]">
					<option value="" <?php selected( $options['ga_samesite'], '' ); ?>><?php _e("Disabled", 'analytics-insights');?></option>
					<option value="Strict" <?php selected( $options['ga_samesite'], 'Strict' ); ?>><?php _e("Strict", 'analytics-insights');?></option>
					<option value="Lax" <?php selected( $options['ga_samesite'], 'Lax' ); ?>><?php _e("Lax", 'analytics-insights');?></option>
					<option value="None" <?php selected( $options['ga_samesite'], 'None' ); ?>><?php _e("None", 'analytics-insights');?></option>
				</select>
			</td>
		</tr>
		<?php if ( 'ga4tracking' == $options['tracking_type'] ) : ?>
			<?php self::html_consent_mode_section( $options ); ?>
		<?php endif; ?>
	</table>
</div>
<div id="aiwp-integration"<?php echo self::tab_panel_style( 'integration', $active_tab ); ?>>
	<table class="aiwp-settings-options">
		<?php self::html_section_delimiter(__( "Accelerated Mobile Pages (AMP)", 'analytics-insights' ), false); ?>
		<?php self::html_switch_button('options[amp_tracking_analytics]', 1, 'amp_tracking_analytics', $options['amp_tracking_analytics'], __( "enable tracking for Accelerated Mobile Pages (AMP)", 'analytics-insights') ); ?>
	</table>
</div>
<div id="aiwp-tmadvanced"<?php echo self::tab_panel_style( 'tmadvanced', $active_tab ); ?>>
	<table class="aiwp-settings-options">
		<?php self::html_section_delimiter(__( "Advanced Tracking", 'analytics-insights' ), false); ?>
		<?php self::html_switch_button('options[tm_optout]', 1, 'tm_optout', $options['tm_optout'], __( "enable support for user opt-out", 'analytics-insights') ); ?>
		<?php if ( 'tagmanager' == $options['tracking_type'] ) : ?>
			<?php self::html_consent_mode_section( $options ); ?>
		<?php endif; ?>
	</table>
</div>
<div id="aiwp-tmintegration"<?php echo self::tab_panel_style( 'tmintegration', $active_tab ); ?>>
	<table class="aiwp-settings-options">
 	<?php self::html_section_delimiter(__( "Accelerated Mobile Pages (AMP)", 'analytics-insights' ), false); ?>
		<?php self::html_switch_button('options[amp_tracking_tagmanager]', 1, 'amp_tracking_tagmanager', $options['amp_tracking_tagmanager'], __( "enable tracking for Accelerated Mobile Pages (AMP)", 'analytics-insights') ); ?>
		<tr>
			<td class="aiwp-settings-title">
				<label for="amp_containerid"><?php _e("AMP Container ID:", 'analytics-insights' ); ?></label>
			</td>
			<td>
				<input type="text" id="amp_containerid" name="options[amp_containerid]" value="<?php echo esc_attr($options['amp_containerid']); ?>" size="15">
			</td>
		</tr>
	</table>
</div>
<div id="aiwp-exclude"<?php echo self::tab_panel_style( 'exclude', $active_tab ); ?>>
	<table class="aiwp-settings-options">
		<?php self::html_section_delimiter(__( "Exclude Tracking", 'analytics-insights' ), false); ?>
		<tr>
			<td class="roles aiwp-settings-title">
				<label for="track_exclude"><?php _e("Exclude tracking for:", 'analytics-insights' ); ?></label>
			</td>
			<td class="aiwp-settings-roles">
				<?php self::html_role_chips( 'options[track_exclude]', $options['track_exclude'], false ); ?>
			</td>
		</tr>
	</table>
</div>
<div class="aiwp-card-footer">
	<input type="submit" name="Submit" class="button button-primary" value="<?php esc_attr_e( 'Save Changes', 'analytics-insights' ); ?>" />
</div>
<?php self::html_form_end(); ?>
<?php
		AIWP_Tools::load_view( 'admin/views/settings-sidebar.php', array() );
	}

	public static function errors_debugging() {
		$aiwp = AIWP();
		$message = '';
		$required_cap = is_network_admin() ? 'manage_network_options' : 'manage_options';
		if ( ! current_user_can( $required_cap ) ) {
			return;
		}
		$anonim = AIWP_Tools::anonymize_options( $aiwp->config->options );
		$debug_action = is_network_admin() ? network_admin_url( 'admin.php?page=aiwp_errors_debugging' ) : admin_url( 'admin.php?page=aiwp_errors_debugging' );
		?>
<?php $tabs = array( 'errors' => __( "Errors & Details", 'analytics-insights' ), 'config' => __( "Plugin Settings", 'analytics-insights' ), 'sysinfo' => __( "System", 'analytics-insights' ) ); ?>
<?php $active_tab = 'errors'; ?>
<?php self::html_form_begin( __( "Google Analytics Errors & Debugging", 'analytics-insights' ), $debug_action, $message ); ?>
<?php self::navigation_tabs( $tabs, $active_tab ); ?>
<div id="aiwp-errors"<?php echo self::tab_panel_style( 'errors', $active_tab ); ?>>
	<table class="aiwp-settings-logdata">
		<?php self::html_section_delimiter(__( "Detected Errors", 'analytics-insights' ), false, false); ?>
		<tr>
			<td>
				<?php $errors_count = AIWP_Tools::get_cache( 'errors_count' ); ?>
				<pre class="aiwp-settings-logdata"><?php echo '<span>' . __("Count: ", 'analytics-insights') . '</span>' . (int)$errors_count;?></pre>
				<?php $error = AIWP_Tools::get_cache( 'api_errors' ) ?>
				<?php $ajax_error = AIWP_Tools::get_cache( 'ajax_errors' ) ?>
				<?php $error_code = isset( $error[0] ) ? $error[0] : 'None' ?>
				<?php $error_reason = ( isset( $error[1] ) && !empty($error[1]) ) ? print_r( $error[1], true) : 'None' ?>
				<?php $error_ajax = $ajax_error ? print_r( $ajax_error , true) : 'None' ?>
				<?php $error_details = isset( $error[2] ) ? print_r( $error[2], true) : 'None' ?>
				<pre class="aiwp-settings-logdata"><?php echo '<span>' . __("Ajax Error Code: ", 'analytics-insights') . '</span>' . esc_html( $error_ajax );?></pre>
				<pre class="aiwp-settings-logdata"><?php echo '<span>' . __("API Error Code: ", 'analytics-insights') . '</span>' . esc_html( $error_code );?></pre>
				<pre class="aiwp-settings-logdata"><?php echo '<span>' . __("API Error Reason: ", 'analytics-insights') . '</span>' . "\n" . esc_html( $error_reason );?></pre>
				<?php $error_details = str_replace( 'Deconf_', 'Google_', $error_details); ?>
				<pre class="aiwp-settings-logdata"><?php echo '<span>' . __("API Error Details: ", 'analytics-insights') . '</span>' . "\n" . esc_html( $error_details );?></pre>
				<br />
				<hr>
			</td>
		</tr>
		<?php self::html_section_delimiter(__( "Sampled Data", 'analytics-insights' ), false, false); ?>
		<tr>
			<td>
				<?php $sampling = AIWP_TOOLS::get_cache( 'sampleddata' ); ?>
				<?php if ( $sampling ) :?>
					<?php printf( __( "Last Detected on %s.", 'analytics-insights' ), '<strong>'. esc_html( $sampling['date'] ) . '</strong>' );?><br />
					<?php printf( __( "The report was based on %s of sessions.", 'analytics-insights' ), '<strong>'. esc_html( $sampling['percent'] ) . '</strong>' );?><br />
					<?php printf( __( "Sessions ratio: %s.", 'analytics-insights' ), '<strong>'. esc_html( $sampling['sessions'] ) . '</strong>' ); ?>
				<?php else :?>
					<?php _e( "None", 'analytics-insights' ); ?>
			 <?php endif;?>
			</td>
		</tr>
	</table>
</div>
<div id="aiwp-config"<?php echo self::tab_panel_style( 'config', $active_tab ); ?>>
	<table class="aiwp-settings-logdata">
		<?php self::html_section_delimiter(__( "Plugin Configuration", 'analytics-insights' ), false, false); ?>
		<tr>
			<td>
				<pre class="aiwp-settings-logdata"><?php echo esc_html( print_r( $anonim, true ) );?></pre>
			</td>
		</tr>
	</table>
</div>
<div id="aiwp-sysinfo"<?php echo self::tab_panel_style( 'sysinfo', $active_tab ); ?>>
	<table class="aiwp-settings-logdata">
		<?php self::html_section_delimiter(__( "System Information", 'analytics-insights' ), false, false); ?>
		<tr>
			<td>
				<pre class="aiwp-settings-logdata"><?php echo esc_html( AIWP_Tools::system_info() );?></pre>
			</td>
		</tr>
	</table>
</div>
<?php self::html_form_end(); ?>
<?php
		AIWP_Tools::load_view( 'admin/views/settings-sidebar.php', array() );
	}

	public static function general_settings() {
		$aiwp = AIWP();
		$message = '';
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options = self::update_options( 'general' );
		printf( '<div id="gapi-warning" class="updated inline"><p>%1$s <a href="https://deconf.com/analytics-insights-google-analytics-dashboard-wordpress/?utm_source=aiwp_config&utm_medium=link&utm_content=general_screen&utm_campaign=aiwp">%2$s</a></p></div>', __( 'Loading the required libraries. If this results in a blank screen or a fatal error, try this solution:', 'analytics-insights' ), __( 'Library conflicts between WordPress plugins', 'analytics-insights' ) );
		if ( null === $aiwp->gapi_controller ) {
			$aiwp->gapi_controller = new AIWP_GAPI_Controller();
		}
		echo '<script type="text/javascript">if(document.getElementById("gapi-warning")){document.getElementById("gapi-warning").style.display="none";}</script>';

		if ( empty( $options['network_mode'] ) && empty( $options['token'] ) && ( isset( $_GET['aiwp_access_code'] ) || isset( $_GET['code'] ) ) ) {

			if ( isset( $_GET['state'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['state'] ) ), 'aiwp_state' ) ) {

				if ( isset( $_GET['code'] ) ) {
					$aiwp_access_code = sanitize_text_field( wp_unslash( $_GET['code'] ) );
				} else {
					$aiwp_access_code = sanitize_text_field( wp_unslash( $_GET['aiwp_access_code'] ) );
				}

				AIWP_Tools::delete_cache( 'api_errors' );
				AIWP_Tools::delete_cache( 'ajax_errors' );

				$token = $aiwp->gapi_controller->authenticate( $aiwp_access_code );
				if ( is_array( $token ) && ! empty( $token['access_token'] ) ) {
					$aiwp->config->options['token'] = $token;
					$aiwp->config->options['cache_ver'] = time();
					$aiwp->config->set_plugin_options();
					$options = $aiwp->config->options;
					$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "Plugin authorization succeeded.", 'analytics-insights' ) . "</p></div>";
					if ( $aiwp->config->options['token'] ) {
						$webstreams = $aiwp->gapi_controller->refresh_profiles_ga4();
						if ( is_array( $webstreams ) && ! empty( $webstreams ) ) {
							$aiwp->config->options['ga4_webstreams_list'] = $webstreams;
							if ( ! $aiwp->config->options['webstream_jail'] ) {
								$property = AIWP_Tools::guess_default_domain( $webstreams, 2 );
								$aiwp->config->options['webstream_jail'] = $property;
							}
							$aiwp->config->set_plugin_options();
							$options = $aiwp->config->options;
						}
					}
				} else {
					$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "Plugin authorization failed.", 'analytics-insights' ) . "</p></div>";
				}
			}
		}

		if ( isset( $_POST['Clear'] ) ) {
			if ( isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) {
				AIWP_Tools::clear_cache();
				$aiwp->config->options['cache_ver'] = time();
				$aiwp->config->set_plugin_options();
				$options = $aiwp->config->options;
				$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "Cleared Cache.", 'analytics-insights' ) . "</p></div>";
			} else {
				$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "You do not have sufficient permissions to access this page.", 'analytics-insights' ) . "</p></div>";
			}
		}
		if ( isset( $_POST['Reset'] ) ) {
			if ( empty( $options['network_mode'] ) && isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) {
				$aiwp->config->options['cache_ver'] = time();
				$aiwp->gapi_controller->reset_token( true, true );
				AIWP_Tools::clear_cache();
				$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "Token Reseted and Revoked.", 'analytics-insights' ) . "</p></div>";
				$options = $aiwp->config->options;
			} else {
				$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "You do not have sufficient permissions to access this page.", 'analytics-insights' ) . "</p></div>";
			}
		}
		if ( isset( $_POST['Reset_Err'] ) ) {
			if ( isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) {
				AIWP_Tools::delete_cache( 'api_errors' );
				AIWP_Tools::delete_cache( 'ajax_errors' );
				$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "All errors reseted.", 'analytics-insights' ) . "</p></div>";
			} else {
				$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "You do not have sufficient permissions to access this page.", 'analytics-insights' ) . "</p></div>";
			}
		}
		if ( isset( $_POST['options']['aiwp_hidden'] ) && ! isset( $_POST['Clear'] ) && ! isset( $_POST['Reset'] ) && ! isset( $_POST['Reset_Err'] ) && ! isset( $_POST['Hide'] ) ) {
			$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "Settings saved.", 'analytics-insights' ) . "</p></div>";
			if ( ! ( isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) ) {
				$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "You do not have sufficient permissions to access this page.", 'analytics-insights' ) . "</p></div>";
			}
		}
		if ( isset( $_POST['Hide'] ) ) {
			if ( empty( $options['network_mode'] ) && isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) {
				$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "All other domains/properties were removed.", 'analytics-insights' ) . "</p></div>";
				$lock_property = AIWP_Tools::get_selected_profile( $aiwp->config->options['ga4_webstreams_list'], $aiwp->config->options['webstream_jail'] );
				if ( empty( $lock_property ) ) {
					$aiwp->config->options['ga4_webstreams_list'] = array();
				} else {
					$aiwp->config->options['ga4_webstreams_list'] = array( $lock_property );
				}
				$aiwp->config->options['cache_ver'] = time();
				$aiwp->config->set_plugin_options();
				$options = $aiwp->config->options;
			} else {
				$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "You do not have sufficient permissions to access this page.", 'analytics-insights' ) . "</p></div>";
			}
		}
		?>
<?php self::html_form_begin(__( "Google Analytics Settings", 'analytics-insights' ), admin_url( 'admin.php?page=aiwp_settings' ), $message)?>
<table class="aiwp-settings-options">
	<?php self::html_section_delimiter(__( "Plugin Authorization", 'analytics-insights' ), false); ?>
	<tr>
		<td colspan="2" class="aiwp-settings-info">
			<?php printf(__('New to Google Analytics? You should follow this %1$s before proceeding to authorization.', 'analytics-insights'), sprintf('<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>', 'https://deconf.com/how-to-add-google-analytics-to-wordpress-easy-way/?utm_source=aiwp_config&utm_medium=link&utm_content=authorization-tutorial&utm_campaign=aiwp', __("step-by-step tutorial", 'analytics-insights')));?>
		</td>
	</tr>
	 <?php if (! $options['token'] || ($options['user_api']  && ! $options['network_mode'])) : ?>
	<tr>
		<td colspan="2" class="aiwp-switch-cell">
			<div class="aiwp-toggle-row">
				<label class="aiwp-switch" for="user_api">
					<input name="options[user_api]" type="checkbox" id="user_api" class="aiwp-settings-switchoo-checkbox" value="1" <?php checked( $options['user_api'], 1 ); ?> onchange="this.form.submit()" <?php disabled( ! empty( $options['network_mode'] ) || ! empty( $options['token'] ), true ); ?> />
					<span class="aiwp-switch-slider"></span>
				</label>
				<label class="switch-desc" for="user_api"><?php esc_html_e( 'developer mode (requires advanced API knowledge)', 'analytics-insights' ); ?></label>
			</div>
		</td>
	</tr>
	 <?php endif; ?>
	 <?php if ($options['user_api']  && ! $options['network_mode']) : ?>
		<tr>
		<td class="aiwp-settings-title">
			<label for="options[client_id]"><?php _e("Client ID:", 'analytics-insights'); ?></label>
		</td>
		<td>
			<input type="text" name="options[client_id]" value="<?php echo esc_attr( $options['client_id'] ); ?>" size="40" required="required" <?php disabled( ! empty( $options['token'] ), true ); ?>>
		</td>
	</tr>
	<tr>
		<td class="aiwp-settings-title">
			<label for="options[client_secret]"><?php _e("Client Secret:", 'analytics-insights'); ?></label>
		</td>
		<td>
			<input type="password" autocomplete="new-password" name="options[client_secret]" value="<?php echo ! empty( $options['client_secret'] ) ? '************' : ''; ?>" size="40" required="required" <?php disabled( ! empty( $options['token'] ), true ); ?>>
	 	<?php if ( !$options['token'] ) : ?>
			<input type="submit" name="Submit" class="button button-primary" value="<?php esc_attr_e( 'Save Credentials', 'analytics-insights' ); ?>" />
			<?php endif; ?>
		</td>
	</tr>
	<?php endif; ?>
	<?php if ( $options['token'] ) : ?>
	<tr>
		<td colspan="2">
			<div class="aiwp-btn-group">
				<button type="submit" name="Reset" formnovalidate="formnovalidate" class="button button-secondary aiwp-btn-danger-outline" <?php echo $options['network_mode'] ? 'disabled="disabled"' : ''; ?>><?php _e( "Clear Authorization", 'analytics-insights' ); ?></button>
				<button type="submit" name="Clear" formnovalidate="formnovalidate" class="button button-secondary"><?php _e( "Clear Cache", 'analytics-insights' ); ?></button>
				<button type="submit" name="Reset_Err" formnovalidate="formnovalidate" class="button button-secondary"><?php _e( "Reset Errors", 'analytics-insights' ); ?></button>
			</div>
		</td>
	</tr>
	<?php self::html_section_delimiter(); ?>
	<?php self::html_section_delimiter(__( "General Settings", 'analytics-insights' ), false); ?>
		<tr>
		<td class="aiwp-settings-title">
			<label for="webstream_jail"><?php _e("Google Analytics 4:", 'analytics-insights' ); ?></label>
		</td>
		<td>
			<select id="webstream_jail" <?php disabled(empty($options['ga4_webstreams_list']) || 1 == count($options['ga4_webstreams_list']), true); ?> name="options[webstream_jail]">
			<?php if ( ! empty( $options['ga4_webstreams_list'] ) ) : ?>
			<?php foreach ( $options['ga4_webstreams_list'] as $items ) : ?>
			<?php if ( $items[2] ) : ?>
				<option value="<?php echo esc_attr( $items[1] ); ?>" <?php selected( $items[1], $options['webstream_jail'] ); ?> title="<?php _e( "Stream Name:", 'analytics-insights' ); ?> <?php echo esc_attr( $items[0] ); ?>">
	  		<?php echo esc_html( AIWP_Tools::strip_protocol( $items[2] ) )?> &#8658; <?php echo esc_attr( $items[0] ); ?>
				</option>
			<?php endif; ?>
			<?php endforeach; ?>
			<?php endif; ?>
			</select>
		</td>
	</tr>
	<?php if ( $options['webstream_jail'] && !empty( $aiwp->config->options['ga4_webstreams_list'] ) ) :	?>
	<tr>
		<td class="aiwp-settings-title"></td>
		<td>
			<?php $webstream_info = AIWP_Tools::get_selected_profile( $aiwp->config->options['ga4_webstreams_list'], $aiwp->config->options['webstream_jail'] ); ?>
			<?php self::html_stream_details( $webstream_info ); ?>
		</td>
	</tr>
	<?php endif; ?>
	<tr>
		<td>&nbsp;</td>
	</tr>
	<tr>
		<td class="aiwp-settings-title">
			<label for="theme_color"><?php _e( "Theme Color:", 'analytics-insights' ); ?></label>
		</td>
		<td>
			<?php $swatch_color = ( ! empty( $options['theme_color'] ) && preg_match( '/^#[a-f0-9]{6}$/i', $options['theme_color'] ) ) ? $options['theme_color'] : '#1e73be'; ?>
			<div class="aiwp-color-slot">
				<input type="text" id="theme_color" class="theme_color" name="options[theme_color]" value="<?php echo esc_attr( $swatch_color ); ?>" size="10">
				<button type="button" class="button aiwp-color-placeholder" style="background-color: <?php echo esc_attr( $swatch_color ); ?>;" tabindex="-1" aria-hidden="true">
					<span class="aiwp-color-placeholder-text"><?php echo esc_html( __( 'Select Color' ) ); ?></span>
				</button>
			</div>
		</td>
	</tr>
</table>
<div class="aiwp-card-footer">
	<input type="submit" name="Submit" class="button button-primary" value="<?php esc_attr_e( 'Save Changes', 'analytics-insights' ); ?>" />
	<?php if ( is_array( $options['ga4_webstreams_list'] ) && count( $options['ga4_webstreams_list'] ) > 1 ) : ?>
		<input type="submit" name="Hide" class="button button-secondary" value="<?php esc_attr_e( 'Lock Selection', 'analytics-insights' ); ?>" />
	<?php endif; ?>
</div>
	<?php else : ?>
</table>
<div class="aiwp-card-footer">
	<?php $auth = $aiwp->gapi_controller->createAuthUrl(); ?>
	<?php if ( $options['network_mode'] ) : ?>
		<button type="button" class="button button-primary" disabled="disabled"><?php esc_html_e( 'Authorize Plugin', 'analytics-insights' ); ?></button>
	<?php else : ?>
		<a  id="aiwp_auth" class="button button-primary" href="<?php echo esc_url( $auth ); ?>"><?php esc_html_e( 'Authorize Plugin', 'analytics-insights' ); ?></a>
	<?php endif; ?>
	<button type="submit" name="Clear" formnovalidate="formnovalidate" class="button button-secondary"><?php esc_html_e( 'Clear Cache', 'analytics-insights' ); ?></button>
</div>
<?php self::html_form_end(); ?>
<?php AIWP_Tools::load_view( 'admin/views/settings-sidebar.php', array() ); ?>
<?php return; ?>
	<?php endif; ?>
<?php self::html_form_end(); ?>
<?php
		AIWP_Tools::load_view( 'admin/views/settings-sidebar.php', array() );
	}

	// Network Settings
	public static function general_settings_network() {
		$aiwp = AIWP();
		$message = '';
		if ( ! current_user_can( 'manage_network_options' ) ) {
			return;
		}
		$options = self::update_options( 'network' );
		/*
		 * Include GAPI
		 */
		echo '<div id="gapi-warning" class="updated inline"><p>' . __( 'Loading the required libraries. If this results in a blank screen or a fatal error, try this solution:', 'analytics-insights' ) . ' <a href="https://deconf.com/analytics-insights-google-analytics-dashboard-wordpress/?utm_source=aiwp_config&utm_medium=link&utm_content=general_screen&utm_campaign=aiwp">Library conflicts between WordPress plugins</a></p></div>';
		if ( null === $aiwp->gapi_controller ) {
			$aiwp->gapi_controller = new AIWP_GAPI_Controller();
		}
		echo '<script type="text/javascript">if(document.getElementById("gapi-warning")){document.getElementById("gapi-warning").style.display="none";}</script>';
		if ( empty( $options['token'] ) && ( isset( $_GET['aiwp_access_code'] ) || isset( $_GET['code'] ) ) ) {

			if ( isset( $_GET['state'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['state'] ) ), 'aiwp_state' ) ) {

				if ( isset( $_GET['code'] ) ) {
					$aiwp_access_code = sanitize_text_field( wp_unslash( $_GET['code'] ) );
				} else {
					$aiwp_access_code = sanitize_text_field( wp_unslash( $_GET['aiwp_access_code'] ) );
				}

				$token = $aiwp->gapi_controller->authenticate( $aiwp_access_code );
				if ( is_array( $token ) && ! empty( $token['access_token'] ) ) {
					$aiwp->config->options['token'] = $token;
					$aiwp->config->options['cache_ver'] = time();
					$aiwp->config->set_plugin_options( true );
					$options = $aiwp->config->options;
					$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "Plugin authorization succeeded.", 'analytics-insights' ) . "</p></div>";
					if ( is_multisite() ) { // Cleanup errors on the entire network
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
					if ( $aiwp->config->options['token'] ) {
						$webstreams = $aiwp->gapi_controller->refresh_profiles_ga4();
						if ( is_array( $webstreams ) && ! empty( $webstreams ) ) {
							$aiwp->config->options['ga4_webstreams_list'] = $webstreams;
							$aiwp->config->set_plugin_options( true );
							$options = $aiwp->config->options;
						}
					}
				} else {
					$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "Plugin authorization failed.", 'analytics-insights' ) . "</p></div>";
				}
			}
		}
		if ( isset( $_POST['Refresh'] ) ) {
			if ( isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) {
				$aiwp->config->options['ga4_webstreams_list'] = array();
				if ( $aiwp->config->options['token'] ) {
					$webstreams = $aiwp->gapi_controller->refresh_profiles_ga4();
					if ( is_array( $webstreams ) && ! empty( $webstreams ) ) {
						$aiwp->config->options['ga4_webstreams_list'] = $webstreams;
					}
				}
				$aiwp->config->options['cache_ver'] = time();
				$aiwp->config->set_plugin_options( true );
				$options = $aiwp->config->options;
				$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "Properties refreshed.", 'analytics-insights' ) . "</p></div>";
			} else {
				$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "You do not have sufficient permissions to access this page.", 'analytics-insights' ) . "</p></div>";
			}
		}
		if ( isset( $_POST['Clear'] ) ) {
			if ( isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) {
				AIWP_Tools::clear_cache();
				$aiwp->config->options['cache_ver'] = time();
				$aiwp->config->set_plugin_options( true );
				$options = $aiwp->config->options;
				$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "Cleared Cache.", 'analytics-insights' ) . "</p></div>";
			} else {
				$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "You do not have sufficient permissions to access this page.", 'analytics-insights' ) . "</p></div>";
			}
		}
		if ( isset( $_POST['Reset'] ) ) {
			if ( isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) {
				$aiwp->config->options['cache_ver'] = time();
				$aiwp->gapi_controller->reset_token( true, true );
				AIWP_Tools::clear_cache();
				$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "Token Reseted and Revoked.", 'analytics-insights' ) . "</p></div>";
				$options = $aiwp->config->options;
			} else {
				$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "You do not have sufficient permissions to access this page.", 'analytics-insights' ) . "</p></div>";
			}
		}
		if ( isset( $_POST['options']['aiwp_hidden'] ) && ! isset( $_POST['Clear'] ) && ! isset( $_POST['Reset'] ) && ! isset( $_POST['Refresh'] ) ) {
			$message = "<div class='aiwp-notice aiwp-notice-success' id='aiwp-autodismiss'><p>" . __( "Settings saved.", 'analytics-insights' ) . "</p></div>";
			if ( ! ( isset( $_POST['aiwp_security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiwp_security'] ) ), 'aiwp_form' ) ) ) {
				$message = "<div class='aiwp-notice aiwp-notice-error' id='aiwp-autodismiss'><p>" . __( "You do not have sufficient permissions to access this page.", 'analytics-insights' ) . "</p></div>";
			}
		}
		?>
<?php self::html_form_begin(__( "Google Analytics Settings", 'analytics-insights' ), network_admin_url( 'admin.php?page=aiwp_settings' ), $message)?>
<table class="aiwp-settings-options">
 <?php self::html_section_delimiter(__( "Network Setup", 'analytics-insights' ), false); ?>
	<?php self::html_switch_button('options[network_mode]', 1, 'network_mode', $options['network_mode'], __( "use a single Google Analytics account for the entire network", 'analytics-insights'), false, true ); ?>
	<?php if ( $options['network_mode'] ) : ?>
	<?php self::html_section_delimiter(); ?>
	<?php self::html_section_delimiter(__( "Plugin Authorization", 'analytics-insights' ), false); ?>
	<tr>
		<td colspan="2" class="aiwp-settings-info">
			<?php printf(__('New to Google Analytics? You should follow this %1$s before proceeding to authorization.', 'analytics-insights'), sprintf('<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>', 'https://deconf.com/how-to-add-google-analytics-to-wordpress-easy-way/?utm_source=aiwp_config&utm_medium=link&utm_content=authorizarion-screen&utm_campaign=aiwp', __("step-by-step tutorial", 'analytics-insights')));?>
		</td>
	</tr>
	<?php if ( ! $options['token'] || $options['user_api'] ) : ?>
	<tr>
		<td colspan="2" class="aiwp-switch-cell">
			<div class="aiwp-toggle-row">
				<label class="aiwp-switch" for="user_api">
					<input name="options[user_api]" type="checkbox" id="user_api" class="aiwp-settings-switchoo-checkbox" value="1" <?php checked( $options['user_api'], 1 ); ?> onchange="this.form.submit()" <?php disabled( ! empty( $options['token'] ), true ); ?> />
					<span class="aiwp-switch-slider"></span>
				</label>
				<label class="switch-desc" for="user_api"><?php esc_html_e( 'developer mode (requires advanced API knowledge)', 'analytics-insights' ); ?></label>
			</div>
		</td>
	</tr>
	<?php endif; ?>
	<?php if ( $options['user_api'] ) : ?>
	<tr>
		<td class="aiwp-settings-title">
			<label for="options[client_id]"><?php _e("Client ID:", 'analytics-insights'); ?></label>
		</td>
		<td>
			<input type="text" name="options[client_id]" value="<?php echo esc_attr( $options['client_id'] ); ?>" size="40" required="required" <?php disabled( ! empty( $options['token'] ), true ); ?>>
		</td>
	</tr>
	<tr>
		<td class="aiwp-settings-title">
			<label for="options[client_secret]"><?php _e("Client Secret:", 'analytics-insights'); ?></label>
		</td>
		<td>
			<input type="password" autocomplete="new-password" name="options[client_secret]" value="<?php echo ! empty( $options['client_secret'] ) ? '************' : ''; ?>" size="40" required="required" <?php disabled( ! empty( $options['token'] ), true ); ?>>
			<?php if ( !$options['token'] ) : ?>
			<input type="submit" name="Submit" class="button button-primary" value="<?php esc_attr_e( 'Save Credentials', 'analytics-insights' ); ?>" />
			<?php endif; ?>
		</td>
	</tr>
	<?php endif; ?>
	<?php if ( $options['token'] ) : ?>
	<tr>
		<td colspan="2">
			<div class="aiwp-btn-group">
				<button type="submit" name="Reset" formnovalidate="formnovalidate" class="button button-secondary aiwp-btn-danger-outline"><?php _e( "Clear Authorization", 'analytics-insights' ); ?></button>
				<button type="submit" name="Clear" formnovalidate="formnovalidate" class="button button-secondary"><?php _e( "Clear Cache", 'analytics-insights' ); ?></button>
				<button type="submit" name="Refresh" formnovalidate="formnovalidate" class="button button-secondary"><?php _e( "Refresh Properties", 'analytics-insights' ); ?></button>
			</div>
		</td>
	</tr>
	<?php self::html_section_delimiter() ?>
	<?php self::html_section_delimiter(__( "Properties/Views Settings", 'analytics-insights' ), false) ?>
	<?php if ( isset( $options['network_webstream'] ) ) : ?>
	<?php $options['network_webstream'] = json_decode( json_encode( $options['network_webstream'] ), false ); ?>
	<?php endif; ?>
	<?php foreach ( AIWP_Tools::get_sites( array( 'number' => apply_filters( 'aiwp_sites_limit', 100 ) ) ) as $blog ) : ?>
	<tr>
		<td class="aiwp-settings-title-s">
			<label for="network_webstreams-<?php echo esc_attr( $blog['blog_id'] ); ?>"><?php echo '<strong>' . esc_html( $blog['domain'] . $blog['path'] ) . '</strong>: '; ?></label>
		</td>
		<td>
			<select id="network_webstreams-<?php echo esc_attr( $blog['blog_id'] ); ?>" class="network_webstreams" <?php disabled( ! is_array( $options['ga4_webstreams_list'] ) || empty( $options['ga4_webstreams_list'] ), true ); ?> name="options[network_webstream][<?php echo esc_attr( $blog['blog_id'] );?>]">
			<?php if ( is_array( $options['ga4_webstreams_list'] ) && ! empty( $options['ga4_webstreams_list'] ) ) : ?>
			<?php $temp_id = $blog['blog_id']; ?>
				<option value="" <?php selected( '', isset( $options['network_webstream']->$temp_id ) ? $options['network_webstream']->$temp_id : '' ); ?>><?php esc_html_e( '— Disabled —', 'analytics-insights' ); ?></option>
			<?php foreach ( $options['ga4_webstreams_list'] as $items ) : ?>
			<?php if ( $items[2] ) : ?>
				<option value="<?php echo esc_attr( $items[1] ); ?>" <?php selected( $items[1], isset( $options['network_webstream']->$temp_id ) ? $options['network_webstream']->$temp_id : '');?> title="<?php _e( "Stream Name:", 'analytics-insights' ); ?> <?php echo esc_attr( $items[0] ); ?>">
	  		<?php echo esc_html( AIWP_Tools::strip_protocol( $items[2] ) )?> &#8658; <?php echo esc_attr( $items[0] ); ?>
				</option>
			<?php endif; ?>
			<?php endforeach; ?>
			<?php endif; ?>
			</select>
		</td>
	</tr>
	<?php endforeach; ?>
	<?php self::html_section_delimiter(); ?>
	<?php self::html_switch_button('options[superadmin_tracking]', 1, 'superadmin_tracking', $options['superadmin_tracking'], __( "exclude Super Admin tracking for the entire network", 'analytics-insights'), false, false ); ?>
</table>
<div class="aiwp-card-footer">
	<input type="submit" name="Submit" class="button button-primary" value="<?php esc_attr_e( 'Save Changes', 'analytics-insights' ); ?>" />
</div>
	<?php else : ?>
</table>
<div class="aiwp-card-footer">
	<?php $auth = $aiwp->gapi_controller->createAuthUrl(); ?>
	<a class="button button-primary" href="<?php echo esc_url( $auth ); ?>"><?php esc_html_e( 'Authorize Plugin', 'analytics-insights' ); ?></a>
	<button type="submit" name="Clear" formnovalidate="formnovalidate" class="button button-secondary"><?php esc_html_e( 'Clear Cache', 'analytics-insights' ); ?></button>
</div>
	<?php endif; ?>
<?php self::html_form_end(); ?>
<?php AIWP_Tools::load_view( 'admin/views/settings-sidebar.php', array() ); ?>
<?php return; ?>
<?php endif;?>
</table>
<?php self::html_form_end(); ?>
<?php
		AIWP_Tools::load_view( 'admin/views/settings-sidebar.php', array() );
	}
}
