=== Analytics Insights - Google Analytics Dashboard (Website Stats) ===
Contributors: deconf
Donate link: https://deconf.com/donate/
Tags: google analytics, analytics, stats, website stats, statistics
Requires at least: 3.5
Tested up to: 7.2
Stable tag: 6.5.3
Requires PHP: 5.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect Google Analytics to WordPress in one click. Free dashboard reports, real-time website stats, event tracking & Google Consent Mode v2.

== Description ==

**Analytics Insights** brings your Google Analytics reports straight into your WordPress Dashboard and automatically inserts the official Global Site Tag (`gtag.js`) tracking code - completely free, open-source, and with no paywalled stats.

Instead of switching tabs or searching through complex external menus, you get clear visual charts for your overall website traffic as well as individual posts, pages, and custom post types. Connect your account in seconds with one-click, track key visitor conversions without writing JavaScript, and keep your site fast with clean, lightweight code.

= Why Site Owners Choose Analytics Insights =

* **Every Report Unlocked for Free:** Access real-time visitor stats, top landing pages, link and download click reports, geographic maps, and custom dimensions without any paid add-ons.
* **One-Click Setup, Zero Code Edits:** Authorize your Google Analytics account and select your Web Data Stream automatically - no manual Measurement ID pasting or theme template changes required.
* **Fast Frontend with Zero jQuery:** Public tracking scripts run on minimal JavaScript so your page speed and website stay clean.
* **Privacy & Consent Mode v2 Built In:** Ready for European and GDPR compliance with Basic and Advanced Google Consent Mode v2, WP Consent API integration, role exclusions, and visitor opt-out controls.

= Dashboard Reports & Per-Page Website Stats =

Check how your content performs across flexible date ranges styled to match your preferred color scheme:

* **Audience & Engagement Overview:** Track sessions, unique users, pageviews, bounce rate, engaged sessions, total engagement time, average session duration, pages per session, organic search visits, and new vs. returning visitors.
* **Real-Time Visitor Counter:** See how many people are active on your site right now, monitor 30-minute traffic stats, view active URLs, and check live Desktop, Mobile, and Tablet device splits.
* **Top Pages & Landing Pages:** Discover which articles attract the most page views and which entry landing pages bring readers into your site, paired with channel breakdowns and instant table search.
* **Events & Clicks Report:** Measure file downloads, outbound links, affiliate links, and telephone or email clicks in an interactive summary chart - click any category node to filter the URI table instantly, or click *Events* to view all interactions.
* **Custom Definitions Report:** Compare performance by Author, Publication Year, Publication Month, Category, User Type, and Tags right inside the Dashboard widget to see which topics and writers drive your growth.
* **Per-Post, Per-Page & Custom Post Types:** Check post stats directly from your admin list tables for *Posts*, *Pages*, and public Custom Post Types (such as WooCommerce products, portfolios, or listings) - or inspect live page stats from the top WordPress Admin Bar while browsing your site.
* **Locations, Traffic Sources & 404 Errors:** Explore an interactive world or country-targeted Geo Map (countries, regions, cities), top referrers, search engines, browsers, devices, and a 404 Errors report that highlights broken links along with their referral source.
* **Gutenberg Block & Frontend Stats Widget:** Share public website statistics or site stats with readers and sponsors using the Analytics Insights Stats block in the Block Editor or the classic Frontend Stats Widget, with an option to anonymize totals into percentage trends.

= Automatic Tracking Code & Smart Event Tracking =

* **Official Global Site Tag (`gtag.js`):** Outputs standards-compliant tracking code in your site header or footer with optional cross-domain linker support.
* **Zero-Duplicate Conversion & Link Tracking:** Works seamlessly alongside Google Analytics Enhanced Measurement (which natively captures outbound clicks, standard file downloads, form submissions, site search, and 90% scroll) while adding automatic click tracking for `mailto:` email links, `tel:` phone calls, affiliate redirects (such as `/out/`), `#` anchor links, and 25%, 50%, and 75% scroll depth.
* **Google Tag Manager (GTM) & AMP Support:** Optionally switch tracking to Google Tag Manager with automatic WordPress `dataLayer` variables, and maintain full web analytics parity on Accelerated Mobile Pages (`<amp-analytics>`).

= Privacy, Google Consent Mode v2 & Performance =

* **Google Consent Mode v2 & Cookie Banners:** Choose **Advanced** mode (sends cookieless pings until consent is granted) or **Basic** mode (blocks tracking scripts until visitor consent), with optional ISO region targeting, URL passthrough, ads data redaction, and native WP Consent API compatibility.
* **GDPR Controls & Team Exclusions:** IP anonymization is active automatically; customize cookie domain, name, expiration, and `SameSite` flags, exclude logged-in WordPress roles from altering your visitor statistics, or restrict report access by user role.
* **Engineered for High-Traffic Sites & Multisite:** Uses optimized Google Analytics Data API requests, caching compatible with Redis and Memcached, WordPress Site Health diagnostics, full WordPress Multisite support (shared network account or per-site), Developer Mode for custom Google Cloud OAuth2 credentials, and extensible WordPress hooks. Browse the [Analytics Insights documentation](https://deconf.com/analytics-insights-google-analytics-dashboard-wordpress/) for more details.

== Installation ==

1. In your WordPress admin panel, go to *Plugins > Add New*, search for Analytics Insights, and click **Install Now** then **Activate**.
2. Open *Analytics Insights > General Settings* (or *Tracking Code*) and click **Authorize Plugin** to connect your Google Analytics account in one click.
3. Confirm your selected Web Data Stream and click **Save Changes**.
4. Optional: Visit *Tracking Code*, *Backend Settings*, and *Frontend Settings* to enable event tracking, Google Consent Mode v2, Custom Post Types item reports, or role permissions.

For manual installation, upload the `analytics-insights` folder to `/wp-content/plugins/`, activate the plugin under *Plugins*, and authorize your account in *Analytics Insights > General Settings*.

== Frequently Asked Questions ==

= How do I add Google Analytics to WordPress without editing code? =

After activating Analytics Insights, open *General Settings* (or *Tracking Code*), click **Authorize Plugin**, and approve access to select your Web Data Stream. The plugin automatically inserts the official Global Site Tag (`gtag.js`) tracking script across your website with no theme file edits.

= Are all dashboard reports, website stats, and event tracking features really free? =

Yes. Analytics Insights is a free, open-source WordPress analytics plugin. Real-time visitor stats, Landing Pages, Events & Clicks, Custom Definitions, interactive Geo Maps, per-post and Custom Post Type reports, the Gutenberg stats block, and Google Consent Mode v2 are all included without Pro paywalls.

= Can I see stats for individual posts, pages, and Custom Post Types? =

Yes. Enable per-item reports under *Backend Settings* for *Posts*, *Pages*, and any public Custom Post Type registered on your site, or enable *Frontend Settings* to open traffic and event stats for the page you are currently viewing directly from the WordPress Admin Bar.

= How does event tracking avoid duplicate hits in Google Analytics? =

Google Analytics Enhanced Measurement automatically records outbound links and standard file downloads, while Analytics Insights complements it by tracking `mailto:` email clicks, `tel:` phone calls, affiliate links, `#` anchor clicks, and 25%/50%/75% scroll depth - giving you complete conversion tracking without duplicate scripts.

= Is Analytics Insights compatible with GDPR cookie consent banners and Google Consent Mode v2? =

Yes. You can enable Google Consent Mode v2 in **Advanced** or **Basic** mode with optional ISO region codes (`EEA, GB, CH`) and WP Consent API integration, or exclude roles under *Exclude Tracking*.

= How do Custom Dimensions and the Custom Definitions report work? =

Analytics Insights automatically attaches configured WordPress metadata (Authors, Publication Year, Publication Month, Categories, User Type, and Tags) directly to `page_view` events so you can segment your content performance in the Custom Definitions report. For setup steps, read the [Custom Definitions documentation](https://deconf.com/custom-dimensions-in-analytics-insights-for-wordpress/).

= Will this Google Analytics plugin slow down my website? =

No. Frontend tracking uses JavaScript with zero jQuery dependency, while admin reports use batched Google Analytics Data API requests and caching compatible with Redis and Memcached so your WordPress dashboard stays fast.

== Screenshots ==

1. Google Analytics dashboard widget with website traffic charts with sessions, users, bounce rate, and engagement trends
2. Real-Time visitor counter, active pages, and live device breakdown
3. Interactive Geo Map displaying visitor countries
4. Per-item traffic for Posts, Pages, and Custom Post Types
5. Top Pages, Landing Pages, Events & Clicks, and Referrers reports with instant filtering
6. Technology overview with device types, resolutopns, browsers, and operating systems 
7. Per-page website statistics opened from the frontend WordPress Admin Bar
8. Regional and city-level visitor breakdown on the country-targeted location map
9. Gutenberg Stats Block and customizable Frontend Stats Widget

== Upgrade Notice ==

= 6.5.3 =
After updating, clear cache, purge CDN, and hard-refresh your browser (Ctrl+F5 on Windows / Cmd+Shift+R on Mac) to load the updated scripts and styles.

== Changelog ==

= 6.5.3 (2026.12.28) =
* Enhancements:
	* add Events & Clicks report (Downloads, Outbound, Affiliates, Telephone & Email) for Dashboard and per-page stats
	* add Landing Pages report and selectable Custom Definitions report (Authors, Publication Year, Publication Month, Categories, User Type, Tags)
	* streamline GA4 event and custom dimension tracking by removing legacy Universal Analytics settings and duplicate Enhanced Measurement events

= 6.5.2 (2026.12.27) =
* Enhancements:
	* performance optimizations
	* multiple CSS and UX fixes
	* redesign admin settings sidebar cards
	* add Google Consent Mode v2 (Basic & Advanced), Custom Post Types per-item reports, Gutenberg stats block, and WordPress Site Health check
	* remove jQuery dependency from all public frontend scripts
	* render empty charts and empty tables when no GA4 traffic data is available
* Bug Fixes:
	* fix wrapped text clipping on admin settings pages on small screens

= 6.5.1 (2026.12.20) =
* Enhancements:
	* redesign admin settings interface with clean card like layout
	* redesign dashboard, per-page, and frontend widget charts
	* new metric summary cards, Real-Time visitor counter, donut charts, Geo Map palette, and report tables
* Bug Fixes:
	* fix download event regex escaping, Tag Manager opt-out initialization, AMP output isolation, and multi-instance frontend widgets
	* improve PHP 8+ compatibility, quick edit modal delegation, and OAuth token refresh resilience
	* restore backward compatibility with WordPress 3.5+ and PHP 5.6+
* Security:
	* harden AJAX report endpoints, canonical URI validation, multisite isolation, and admin sensitive data masking

= 6.5 (2026.12.19) =
* Bug Fixes:
	* fix default SameSite option key initialization on fresh installs
	* fix Developer Mode OAuth2 authorization code handling on Multisite Network Admin
	* scope HTTP request timeouts only to Google Analytics API requests
* Enhancements:
	* remove unused admin icon assets and update readme documentation for GA4
* Security:
	* multiple security improvements
	
= 6.4 (2026.10.19) =
* Security:
	* Level: high; sanitization and output escaping; credits [Wordfence Team](https://www.wordfence.com/threat-intel/vulnerabilities/researchers/hei)

The full changelog is [available here](https://deconf.com/changelog-analytics-insights/).
