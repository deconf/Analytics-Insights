<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
?>
	<aside id="postbox-container-1" class="aiwp-sidebar-col">
		<div class="aiwp-side-card">
			<h3 class="aiwp-side-card-header"><?php esc_html_e( 'Setup Tutorial & Demo', 'analytics-insights' ); ?></h3>
			<div class="aiwp-side-card-body">
				<a class="aiwp-tutorial-thumb" href="<?php echo esc_url( 'https://deconf.com/how-to-add-google-analytics-to-wordpress-easy-way/?utm_source=aiwp_config&utm_medium=link&utm_content=sidebar-tutorial&utm_campaign=aiwp' ); ?>" target="_blank" rel="noopener noreferrer">
					<img src="<?php echo esc_url( plugins_url( '../images/analytics-insights.png', __FILE__ ) ); ?>" alt="<?php esc_attr_e( 'Analytics Insights GA4 Setup Tutorial', 'analytics-insights' ); ?>" />
				</a>
			</div>
		</div>

		<div class="aiwp-side-card">
			<h3 class="aiwp-side-card-header"><?php esc_html_e( 'Support & Reviews', 'analytics-insights' ); ?></h3>
			<div class="aiwp-side-card-body">
				<div class="aiwp-side-item">
					<a class="aiwp-side-icon" href="<?php echo esc_url( 'https://wordpress.org/support/plugin/analytics-insights/reviews/#new-post' ); ?>" target="_blank" rel="noopener noreferrer">
						<img src="<?php echo esc_url( plugins_url( '../images/star.png', __FILE__ ) ); ?>" width="32" height="32" alt="<?php esc_attr_e( 'Rate Analytics Insights', 'analytics-insights' ); ?>" />
					</a>
					<div class="aiwp-side-text">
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
				</div>
			</div>
		</div>

		<div class="aiwp-side-card">
			<h3 class="aiwp-side-card-header"><?php esc_html_e( 'WordPress Plugins', 'analytics-insights' ); ?></h3>
			<div class="aiwp-side-card-body">
				<div class="aiwp-side-item">
					<a class="aiwp-side-icon" href="<?php echo esc_url( 'https://wordpress.org/plugins/search-engine-insights/' ); ?>" target="_blank" rel="noopener noreferrer">
						<img src="<?php echo esc_url( plugins_url( '../images/seiwp.png', __FILE__ ) ); ?>" width="32" height="32" alt="<?php esc_attr_e( 'Search Engine Insights', 'analytics-insights' ); ?>" />
					</a>
					<div class="aiwp-side-text">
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
				</div>
				<div class="aiwp-side-item">
					<a class="aiwp-side-icon" href="<?php echo esc_url( 'https://wordpress.org/plugins/clicky-analytics/' ); ?>" target="_blank" rel="noopener noreferrer">
						<img src="<?php echo esc_url( plugins_url( '../images/clicky.png', __FILE__ ) ); ?>" width="32" height="32" alt="<?php esc_attr_e( 'Clicky Analytics', 'analytics-insights' ); ?>" />
					</a>
					<div class="aiwp-side-text">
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
		</div>

		<div class="aiwp-side-card">
			<h3 class="aiwp-side-card-header"><?php esc_html_e( 'Stay Updated', 'analytics-insights' ); ?></h3>
			<div class="aiwp-side-card-body">
				<div class="aiwp-social-stack">
					<a class="aiwp-social-btn is-youtube" href="<?php echo esc_url( 'https://www.youtube.com/channel/UC1OwHlBYIYqVJQDNVqXFA8g?sub_confirmation=1' ); ?>" target="_blank" rel="noopener noreferrer">
						<?php if ( wp_style_is( 'dashicons', 'registered' ) ) : ?>
							<span class="dashicons dashicons-video-alt3" aria-hidden="true"></span>
						<?php endif; ?>
						<span><?php esc_html_e( 'Subscribe on YouTube', 'analytics-insights' ); ?></span>
					</a>
					<a class="aiwp-social-btn is-x" href="<?php echo esc_url( 'https://x.com/deconfcom' ); ?>" target="_blank" rel="noopener noreferrer">
						<span><?php esc_html_e( 'Follow @deconfcom', 'analytics-insights' ); ?></span>
					</a>
				</div>
			</div>
		</div>
	</aside>
</div>
</div>
