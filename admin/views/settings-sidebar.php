<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
$tutorial_url = 'https://deconf.com/how-to-add-google-analytics-to-wordpress-easy-way/?utm_source=aiwp_config&utm_medium=link&utm_content=sidebar-tutorial&utm_campaign=aiwp';
$review_url   = 'https://wordpress.org/support/plugin/analytics-insights/reviews/#new-post';
?>
	<aside id="postbox-container-1" class="aiwp-sidebar-col">
		<div class="aiwp-side-card aiwp-side-card-hero">
			<a class="aiwp-hero-media" href="<?php echo esc_url( $tutorial_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Setup Tutorial & Demo', 'analytics-insights' ); ?>">
				<svg class="aiwp-hero-svg" viewBox="0 0 320 148" preserveAspectRatio="none" aria-hidden="true">
					<defs>
						<linearGradient id="aiwp-hero-area" x1="0" y1="0" x2="0" y2="1">
							<stop offset="0%" stop-color="#3b82f6" stop-opacity="0.45"/>
							<stop offset="100%" stop-color="#1d4ed8" stop-opacity="0.04"/>
						</linearGradient>
					</defs>
					<line x1="0" y1="37" x2="320" y2="37" stroke="#ffffff" stroke-opacity="0.07" stroke-width="1"/>
					<line x1="0" y1="74" x2="320" y2="74" stroke="#ffffff" stroke-opacity="0.07" stroke-width="1"/>
					<line x1="0" y1="111" x2="320" y2="111" stroke="#ffffff" stroke-opacity="0.07" stroke-width="1"/>
					<line x1="80" y1="0" x2="80" y2="148" stroke="#ffffff" stroke-opacity="0.06" stroke-width="1"/>
					<line x1="160" y1="0" x2="160" y2="148" stroke="#ffffff" stroke-opacity="0.06" stroke-width="1"/>
					<line x1="240" y1="0" x2="240" y2="148" stroke="#ffffff" stroke-opacity="0.06" stroke-width="1"/>
					<path d="M0,124 C28,104 46,96 64,98 C86,100 100,114 122,110 C150,105 178,56 212,52 C238,49 256,74 278,68 C296,63 310,44 320,30 L320,148 L0,148 Z" fill="url(#aiwp-hero-area)"/>
					<path d="M0,124 C28,104 46,96 64,98 C86,100 100,114 122,110 C150,105 178,56 212,52 C238,49 256,74 278,68 C296,63 310,44 320,30" fill="none" stroke="#60a5fa" stroke-width="2.4" stroke-linecap="round"/>
					<circle cx="64" cy="98" r="3.5" fill="#60a5fa"/>
					<circle cx="122" cy="110" r="3.5" fill="#60a5fa"/>
					<circle cx="212" cy="52" r="3.5" fill="#93c5fd"/>
					<circle cx="278" cy="68" r="3.5" fill="#60a5fa"/>
				</svg>
				<span class="aiwp-hero-badge"><?php esc_html_e( 'Quick Start', 'analytics-insights' ); ?></span>
				<span class="aiwp-hero-play" aria-hidden="true">
					<svg width="15" height="15" viewBox="0 0 16 16" fill="none">
						<path d="M5.2 3.4L12.8 8L5.2 12.6V3.4Z" fill="#ffffff"/>
					</svg>
				</span>
			</a>
			<div class="aiwp-side-card-body">
				<h3 class="aiwp-hero-title"><?php esc_html_e( 'Setup Tutorial & Demo', 'analytics-insights' ); ?></h3>
				<p class="aiwp-hero-desc"><?php esc_html_e( 'Connect Google Analytics 4 and configure tracking in minutes.', 'analytics-insights' ); ?></p>
				<a class="aiwp-hero-cta" href="<?php echo esc_url( $tutorial_url ); ?>" target="_blank" rel="noopener noreferrer">
					<span><?php esc_html_e( 'Setup Guide', 'analytics-insights' ); ?></span>
					<svg class="aiwp-ext-arrow" width="13" height="13" viewBox="0 0 14 14" fill="none" aria-hidden="true">
						<path d="M4.2 9.8L9.8 4.2M9.8 4.2H5.2M9.8 4.2V8.8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</a>
			</div>
		</div>

		<div class="aiwp-side-card">
			<div class="aiwp-side-card-body">
				<div class="aiwp-review-header">
					<span class="aiwp-review-stars" aria-hidden="true">
						<svg width="15" height="15" viewBox="0 0 20 20" fill="#f59e0b"><path d="M10 1.6l2.6 5.3 5.8.8-4.2 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8-4.2-4.1 5.8-.8L10 1.6z"/></svg>
						<svg width="15" height="15" viewBox="0 0 20 20" fill="#f59e0b"><path d="M10 1.6l2.6 5.3 5.8.8-4.2 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8-4.2-4.1 5.8-.8L10 1.6z"/></svg>
						<svg width="15" height="15" viewBox="0 0 20 20" fill="#f59e0b"><path d="M10 1.6l2.6 5.3 5.8.8-4.2 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8-4.2-4.1 5.8-.8L10 1.6z"/></svg>
						<svg width="15" height="15" viewBox="0 0 20 20" fill="#f59e0b"><path d="M10 1.6l2.6 5.3 5.8.8-4.2 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8-4.2-4.1 5.8-.8L10 1.6z"/></svg>
						<svg width="15" height="15" viewBox="0 0 20 20" fill="#f59e0b"><path d="M10 1.6l2.6 5.3 5.8.8-4.2 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8-4.2-4.1 5.8-.8L10 1.6z"/></svg>
					</span>
					<span class="aiwp-review-badge">WordPress.org</span>
				</div>
				<p class="aiwp-review-desc"><?php esc_html_e( 'Enjoying free GA4 reports? Leave a quick review to support the plugin.', 'analytics-insights' ); ?></p>
				<a class="aiwp-side-btn-outline" href="<?php echo esc_url( $review_url ); ?>" target="_blank" rel="noopener noreferrer">
					<span><?php esc_html_e( 'Leave a 5-Star Review', 'analytics-insights' ); ?></span>
					<svg class="aiwp-ext-arrow" width="13" height="13" viewBox="0 0 14 14" fill="none" aria-hidden="true">
						<path d="M4.2 9.8L9.8 4.2M9.8 4.2H5.2M9.8 4.2V8.8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</a>
			</div>
		</div>

		<div class="aiwp-side-card">
			<div class="aiwp-side-card-body">
				<h3 class="aiwp-side-section-label"><?php esc_html_e( 'WordPress Plugins', 'analytics-insights' ); ?></h3>
				<div class="aiwp-plugin-list">
					<a class="aiwp-plugin-tile" href="<?php echo esc_url( 'https://wordpress.org/plugins/search-engine-insights/' ); ?>" target="_blank" rel="noopener noreferrer">
						<span class="aiwp-plugin-tile-icon">
							<img src="<?php echo esc_url( plugins_url( '../images/seiwp.png', __FILE__ ) ); ?>" width="28" height="28" alt="<?php esc_attr_e( 'Search Engine Insights', 'analytics-insights' ); ?>" />
						</span>
						<span class="aiwp-plugin-tile-content">
							<span class="aiwp-plugin-tile-title"><?php esc_html_e( 'Search Engine Insights', 'analytics-insights' ); ?></span>
							<span class="aiwp-plugin-tile-desc"><?php esc_html_e( 'Google Search Console keywords in WordPress', 'analytics-insights' ); ?></span>
						</span>
						<span class="aiwp-plugin-tile-arrow" aria-hidden="true">
							<svg width="13" height="13" viewBox="0 0 14 14" fill="none">
								<path d="M4.2 9.8L9.8 4.2M9.8 4.2H5.2M9.8 4.2V8.8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</span>
					</a>
					<a class="aiwp-plugin-tile" href="<?php echo esc_url( 'https://wordpress.org/plugins/clicky-analytics/' ); ?>" target="_blank" rel="noopener noreferrer">
						<span class="aiwp-plugin-tile-icon">
							<img src="<?php echo esc_url( plugins_url( '../images/clicky.png', __FILE__ ) ); ?>" width="28" height="28" alt="<?php esc_attr_e( 'Clicky Analytics', 'analytics-insights' ); ?>" />
						</span>
						<span class="aiwp-plugin-tile-content">
							<span class="aiwp-plugin-tile-title"><?php esc_html_e( 'Clicky Analytics', 'analytics-insights' ); ?></span>
							<span class="aiwp-plugin-tile-desc"><?php esc_html_e( 'Cookieless privacy-friendly web analytics', 'analytics-insights' ); ?></span>
						</span>
						<span class="aiwp-plugin-tile-arrow" aria-hidden="true">
							<svg width="13" height="13" viewBox="0 0 14 14" fill="none">
								<path d="M4.2 9.8L9.8 4.2M9.8 4.2H5.2M9.8 4.2V8.8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</span>
					</a>
				</div>
			</div>
		</div>

		<div class="aiwp-side-card">
			<div class="aiwp-side-card-body">
				<h3 class="aiwp-side-section-label"><?php esc_html_e( 'Stay Updated', 'analytics-insights' ); ?></h3>
				<div class="aiwp-social-grid">
					<a class="aiwp-social-pill" href="<?php echo esc_url( 'https://www.youtube.com/channel/UC1OwHlBYIYqVJQDNVqXFA8g?sub_confirmation=1' ); ?>" target="_blank" rel="noopener noreferrer">
						<svg class="aiwp-social-icon" width="18" height="13" viewBox="0 0 24 17" fill="none" aria-hidden="true">
							<path d="M23.5 2.7A3 3 0 0 0 21.4.6C19.5 0 12 0 12 0S4.5 0 2.6.6A3 3 0 0 0 .5 2.7C0 4.6 0 8.5 0 8.5s0 3.9.5 5.8a3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1c.5-1.9.5-5.8.5-5.8s0-3.9-.5-5.8z" fill="#ef4444"/>
							<path d="M9.6 12.1L15.8 8.5 9.6 4.9v7.2z" fill="#ffffff"/>
						</svg>
						<span>YouTube</span>
					</a>
					<a class="aiwp-social-pill" href="<?php echo esc_url( 'https://x.com/deconfcom' ); ?>" target="_blank" rel="noopener noreferrer">
						<svg class="aiwp-social-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
							<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" fill="#0f172a"/>
						</svg>
						<span>@deconfcom</span>
					</a>
				</div>
			</div>
		</div>
	</aside>
</div>
</div>
