<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
?>
</div>
</div>
</div>
<div id="postbox-container-1" class="postbox-container">
	<div class="meta-box-sortables">
		<div class="postbox">
			<h3>
				<span><?php esc_html_e( 'Setup Tutorial & Demo', 'analytics-insights' ); ?></span>
			</h3>
			<div class="inside">
				<a href="<?php echo esc_url( 'https://deconf.com/how-to-add-google-analytics-to-wordpress-easy-way/?utm_source=aiwp_config&utm_medium=link&utm_content=sidebar-tutorial&utm_campaign=aiwp' ); ?>" target="_blank" rel="noopener noreferrer">
					<img src="<?php echo esc_url( plugins_url( '../images/analytics-insights.png', __FILE__ ) ); ?>" style="width: 100%; height: auto;" alt="<?php esc_attr_e( 'Analytics Insights GA4 Setup Tutorial', 'analytics-insights' ); ?>" />
				</a>
			</div>
		</div>

		<div class="postbox">
			<h3>
				<span><?php esc_html_e( 'Support & Reviews', 'analytics-insights' ); ?></span>
			</h3>
			<div class="inside">
				<div class="aiwp-title">
					<a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/analytics-insights/reviews/#new-post' ); ?>" target="_blank" rel="noopener noreferrer">
						<img src="<?php echo esc_url( plugins_url( '../images/star.png', __FILE__ ) ); ?>" width="32" height="32" alt="<?php esc_attr_e( 'Rate Analytics Insights', 'analytics-insights' ); ?>" />
					</a>
				</div>
				<div class="aiwp-desc">
					<?php
					printf(
						/* translators: %s: Link to WordPress.org reviews page */
						esc_html__( 'Enjoying free GA4 dashboard reports? %s on WordPress.org to help other site owners find Analytics Insights.', 'analytics-insights' ),
						sprintf(
							'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
							esc_url( 'https://wordpress.org/support/plugin/analytics-insights/reviews/#new-post' ),
							esc_html__( 'Leave a 5-star review', 'analytics-insights' )
						)
					);
					?>
				</div>
				<div style="clear: both; margin-bottom: 12px;"></div>
				<div class="aiwp-title">
					<a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/analytics-insights/' ); ?>" target="_blank" rel="noopener noreferrer">
						<img src="<?php echo esc_url( plugins_url( '../images/help.png', __FILE__ ) ); ?>" width="32" height="32" alt="<?php esc_attr_e( 'Support Forum', 'analytics-insights' ); ?>" />
					</a>
				</div>
				<div class="aiwp-desc">
					<?php
					printf(
						/* translators: 1: Link to WordPress.org support forum, 2: Link to GitHub repository */
						esc_html__( 'Need help or found a bug? Visit the %1$s or contribute on %2$s.', 'analytics-insights' ),
						sprintf(
							'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
							esc_url( 'https://wordpress.org/support/plugin/analytics-insights/' ),
							esc_html__( 'Support Forum', 'analytics-insights' )
						),
						sprintf(
							'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
							esc_url( 'https://github.com/deconf/analytics-insights' ),
							esc_html__( 'GitHub', 'analytics-insights' )
						)
					);
					?>
				</div>
			</div>
		</div>

		<div class="postbox">
			<h3>
				<span><?php esc_html_e( 'WordPress Plugins', 'analytics-insights' ); ?></span>
			</h3>
			<div class="inside">
				<div class="aiwp-title">
					<a href="<?php echo esc_url( 'https://wordpress.org/plugins/search-engine-insights/' ); ?>" target="_blank" rel="noopener noreferrer">
						<img src="<?php echo esc_url( plugins_url( '../images/seiwp.png', __FILE__ ) ); ?>" width="32" height="32" alt="<?php esc_attr_e( 'Search Engine Insights', 'analytics-insights' ); ?>" />
					</a>
				</div>
				<div class="aiwp-desc">
					<?php
					printf(
						/* translators: %s: Link to Search Engine Insights plugin */
						esc_html__( '%s - Connect Google Search Console and view organic search keywords in WordPress!', 'analytics-insights' ),
						sprintf(
							'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
							esc_url( 'https://wordpress.org/plugins/search-engine-insights/' ),
							esc_html__( 'Search Engine Insights', 'analytics-insights' )
						)
					);
					?>
				</div>
				<div style="clear: both; margin-bottom: 12px;"></div>
				<div class="aiwp-title">
					<a href="<?php echo esc_url( 'https://wordpress.org/plugins/clicky-analytics/' ); ?>" target="_blank" rel="noopener noreferrer">
						<img src="<?php echo esc_url( plugins_url( '../images/clicky.png', __FILE__ ) ); ?>" width="32" height="32" alt="<?php esc_attr_e( 'Clicky Analytics', 'analytics-insights' ); ?>" />
					</a>
				</div>
				<div class="aiwp-desc">
					<?php
					printf(
						/* translators: %s: Link to Clicky Analytics review */
						esc_html__( '%s - A cookieless web analytics service for website tracking.', 'analytics-insights' ),
						sprintf(
							'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
							esc_url( 'https://deconf.com/clicky-web-analytics-review/?utm_source=aiwp_config&utm_medium=link&utm_content=clicky&utm_campaign=aiwp' ),
							esc_html__( 'Clicky Analytics', 'analytics-insights' )
						)
					);
					?>
				</div>
			</div>
		</div>

		<div class="postbox">
			<h3>
				<span><?php esc_html_e( 'Stay Updated', 'analytics-insights' ); ?></span>
			</h3>
			<div class="inside">
				<div class="aiwp-desc">
					<script src="https://apis.google.com/js/platform.js" async defer></script>
					<div class="g-ytsubscribe" data-channelid="UC1OwHlBYIYqVJQDNVqXFA8g" data-layout="default" data-count="default"></div>
				</div>
				<br />
				<div class="aiwp-desc">
					<script async src="https://platform.twitter.com/widgets.js" charset="utf-8"></script>
					<a class="twitter-follow-button" href="https://twitter.com/deconfcom" data-show-screen-name="true" data-size="large" target="_blank" rel="noopener noreferrer">Follow @deconfcom</a>
				</div>
			</div>
		</div>
	</div>
</div>
</div>
</div>
