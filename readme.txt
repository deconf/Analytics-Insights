=== Analytics Insights - Google Analytics Dashboard for WordPress (GA4 & Stats) ===
Contributors: deconf
Donate link: https://deconf.com/donate/
Tags: google analytics, ga4, google analytics 4, analytics, stats
Requires at least: 3.5
Tested up to: 7.1
Stable tag: 6.5.2
Requires PHP: 5.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect Google Analytics 4 (GA4) to WordPress. Free dashboard reports, real-time visitor stats, per-page insights & automatic gtag.js tracking.

== Description ==

**Analytics Insights** connects **Google Analytics 4 (GA4)** to WordPress, automatically inserts the official Global Site Tag (`gtag.js`) tracking script, and displays interactive website traffic reports right inside your WordPress Dashboard — entirely free, open-source, and without paywalled stats.

Whether you need a reliable, beginner-friendly way to add Google Analytics to WordPress without editing theme files, or you want daily visibility into visitor numbers, real-time activity, organic search performance, and individual post or page metrics, Analytics Insights combines accurate data collection with clear visual charts in a lightweight package.

= Why Choose Analytics Insights for Google Analytics 4? =

Many site owners face a trade-off between minimalist code-snippet plugins that offer no reporting inside WordPress and heavy commercial suites that lock essential metrics behind paid upgrades. Analytics Insights bridges that gap:

* **Complete Dashboard & Per-Page Reporting:** View site-wide traffic trends, real-time visitor counters, geographic maps, and individual post or page stats without Pro paywalls.
* **One-Click Google OAuth2 Setup:** Authorize your Google Analytics account in seconds and select your GA4 Web Data Stream automatically — no manual Measurement ID copy-pasting or header template edits required.
* **Zero-Code Conversion & Event Tracking:** Measure file downloads, outbound links, affiliate clicks, `mailto:` emails, `tel:` phone calls, form submissions, and page scroll depth through simple checkboxes.
* **Fast & Lightweight Architecture:** Built on native WordPress HTTP requests (`wp_remote_*`), smart local report caching, and daily WP Cron cache cleanup rather than bulky third-party PHP SDKs.
* **Team-Ready & Privacy-Conscious:** Control which WordPress user roles can view reports, exclude logged-in administrators or editors from skewing traffic data, and support GDPR compliance with IP anonymization, cookie controls, and visitor opt-out.

= Interactive Google Analytics Dashboard & Traffic Reports =

Check how your website performs every day without switching tabs or navigating complex external menus. Explore interactive trend graphs across flexible date ranges (**Today**, **Yesterday**, **Last 7 Days**, **Last 14 Days**, **Last 30 Days**, **Last 90 Days**, **1 Year**, and **3 Years**) and match chart colors to your admin or site palette:

* **Core Traffic & Engagement Metrics:** Track Sessions, Unique Users, Page Views, Bounce Rate, Engaged Sessions, Total Engagement, Average Session Duration, Pages per Session, Organic Search visits, and New vs. Returning Visitor ratios.
* **Real-Time Visitor Counter:** Monitor live visitors active on your site right now (including 30-minute user activity), see which pages are currently being viewed, and check real-time Desktop, Mobile, and Tablet traffic splits.
* **Individual Post & Page Analytics:** Open dedicated traffic charts for any specific article or landing page straight from the WordPress *Posts* and *Pages* admin lists, or inspect per-page statistics on the live site directly from the WordPress Admin Bar.
* **Audience & Interactive Geo Map:** Visualize where your visitors come from on an interactive world or country-targeted map covering countries, regions, and cities, alongside visitor languages.
* **Traffic Sources, Channels & Organic Keywords:** Analyze top landing pages, top referrers and backlinks, acquisition channels (Direct, Organic Search, Referrals, Social Networks, Campaigns), search engines, and search terms, complete with instant table search and filtering.
* **Devices, Browsers & Technology:** Understand your audience's setup across browsers, operating systems, screen resolutions, and mobile device brands.
* **404 Broken Link & Error Monitoring:** Identify missing URLs and broken inbound links quickly with a dedicated 404 Errors report matched to your 404 page title.
* **Public Frontend Stats Widget:** Optionally share your site's growth with readers or sponsors using a theme-matched frontend widget, with an option to anonymize exact traffic totals into percentage trends.

= Automatic Google Analytics 4 (gtag.js) & Event Tracking =

Analytics Insights outputs clean, standards-compliant Google Analytics 4 `gtag.js` tracking code in your site header or footer and lets you track key visitor interactions without writing custom JavaScript:

* **File Downloads Tracking:** Record clicks on PDFs, ZIP archives, documents, audio, and downloadable assets using a customizable file-extension pattern.
* **Outbound & Affiliate Links:** Measure external link clicks leaving your domain as well as cloaked affiliate redirects (such as `/out/` or custom affiliate URL paths).
* **Email, Phone & Form Conversions:** Track clicks on `mailto:` email addresses, `tel:` click-to-call telephone links on mobile devices, and form or button submission events.
* **Page Scroll Depth & Anchor Links:** See how far visitors read down long articles and track clicks on `#` hashmark fragment links and table-of-contents anchors on single-page layouts.
* **Custom HTML Element Events:** Track custom event categories, actions, and labels using annotated HTML attributes on buttons, banners, or calls to action.
* **Accuracy & Bounce-Rate Controls:** Optionally exclude specific events from bounce-rate calculations (non-interaction hits), enable enhanced link attribution, adjust user or site-speed sample rates, and enable `hitCallback` precision.

= Custom Dimensions, User Role Permissions & GDPR Privacy =

Tailor both data collection and report visibility to fit your editorial workflow and privacy obligations:

* **WordPress Custom Dimensions:** Send WordPress metadata to Google Analytics 4 to evaluate content by **Author**, **Publication Year**, **Publication Year & Month**, **Category**, **Tags**, and **User Type** (logged-in registered users vs. guest visitors).
* **Exclude Internal Team Traffic:** Prevent logged-in WordPress roles (Administrators, Editors, Authors, Contributors, Subscribers, or Multisite Super Admins) from inflating your visitor numbers while editing or previewing content.
* **Granular Report Access Permissions:** Choose exactly which WordPress user roles can view the Dashboard Analytics Widget, inspect per-post reports in the admin list, switch between properties, or view frontend admin-bar insights.
* **Privacy, Cookies & Visitor Opt-Out:** Enable IP anonymization while tracking, customize cookie settings (`Cookie Domain`, `Cookie Name`, `Cookie Expires`, and the `SameSite` attribute), and add the `[aiwp_useroptout]` shortcode to your Privacy Policy page so visitors can opt out of Google Analytics tracking in their browser.

= Who Is Analytics Insights Built For? =

* **Bloggers, Publishers & Newsrooms:** Compare article performance right inside the Posts table, measure reader scroll depth, and track traffic by author, category, tag, or publication date.
* **Small Businesses & Lead Generation Websites:** Track `tel:` phone call taps, `mailto:` inquiries, form submissions, and regional or city-level visitor maps without hiring a developer.
* **Affiliate Marketers & Content Creators:** Monitor outbound referral clicks, custom affiliate link paths, and digital resource downloads out of the box.
* **Agencies, Freelancers & Multisite Networks:** Manage WordPress Multisite installations in three flexible modes (network-activated with one shared GA4 account, network-activated with separate accounts, or per-site), connect via one-click OAuth2 or your own Google Cloud API credentials in Developer Mode, and hand clients clean dashboard reports tailored to their user role.

= Advanced Capabilities & Developer Extensibility =

* **Accelerated Mobile Pages (AMP) & Cross-Domain Tracking:** Full Google Analytics 4 support for AMP modes (Standard, Transitional, Reader) and cross-domain measurement across linked domains.
* **Developer Hooks & Filters:** Customize tracking output cleanly using WordPress actions and filters including `aiwp_gtag_commands`, `aiwp_gtag_script_path`, `aiwp_gtag_output_before`, `aiwp_gtag_output_after`, `aiwp_backenditem_uri`, `aiwp_frontenditem_uri`, and `aiwp_maps_api_key`.
* **Built-In Diagnostics & Debugging:** Inspect API error codes, data-sampling notices, cache status, and system configuration from the dedicated *Errors & Debug* screen.
* **Optional Additional Integrations:** Includes optional support for basic eCommerce tracking and Google Tag Manager (GTM) Data Layer variables when required by specialized setups.

== Installation ==

= Installation from within WordPress =

1. Navigate to *Plugins > Add New* in your WordPress admin dashboard.
2. Search for **Analytics Insights**.
3. Install and activate **Analytics Insights - Google Analytics Dashboard for WordPress**.
4. Open *Analytics Insights > General Settings* and click **Authorize Plugin** to connect your Google Analytics account via Google OAuth2 (or enter custom API credentials in Developer Mode).
5. Select your Google Analytics 4 Web Data Stream and save your settings.
6. Visit *Analytics Insights > Tracking Code* to review automatic `gtag.js` insertion, event tracking checkboxes, role exclusions, and privacy options.

= Manual installation =

1. Upload the `analytics-insights` folder to your `/wp-content/plugins/` directory.
2. Go to *Plugins* in your WordPress admin area and activate **Analytics Insights**.
3. Open *Analytics Insights > General Settings*, click **Authorize Plugin**, and select your Google Analytics 4 stream.
4. Configure dashboard permissions under *Backend Settings* / *Frontend Settings* and event tracking under *Tracking Code*.

== Frequently Asked Questions ==

= How do I add Google Analytics 4 (GA4) to WordPress without editing code? =

After activating the plugin, go to *Analytics Insights > General Settings*, click **Authorize Plugin**, and choose your GA4 Web Data Stream. Analytics Insights automatically inserts the official Global Site Tag (`gtag.js`) across your WordPress pages — no manual script pasting or theme edits needed.

= Are all Google Analytics dashboard charts and event tracking features free? =

Yes. Analytics Insights is free and open-source software. Real-time visitor reports, per-post and per-page stats, interactive geo maps, custom dimensions, and automatic event tracking (downloads, outbound and affiliate links, phone/email clicks, form submits, and scroll depth) are all included without Pro paywalls.

= Can I see Google Analytics stats for individual posts and pages? =

Yes. Once enabled in *Backend Settings* and *Frontend Settings*, you get a quick-stats icon next to every entry in your WordPress *Posts* and *Pages* lists, plus on-page traffic reports directly from the top WordPress Admin Bar while browsing your site.

= How do I stop WordPress administrators and editors from being tracked? =

Go to *Analytics Insights > Tracking Code > Exclude Tracking* and check the WordPress user roles you want to ignore (such as Administrator, Editor, or Author). On Multisite networks, you can also exclude Super Admin visits across the entire network.

= Will this Google Analytics plugin slow down my website? =

No. On the frontend, it outputs a clean, minimal `gtag.js` snippet (with options to load scripts in the footer). In the WordPress admin area, report queries use native WordPress HTTP functions and local database caching with automated daily cleanup so your dashboard stays responsive.

= How can I support GDPR compliance, cookie control, and user opt-out? =

Under *Tracking Code > Advanced Settings*, you can enable IP anonymization, customize cookie domain, name, expiration, and `SameSite` attributes, and enable visitor opt-out support. Then place the `[aiwp_useroptout]` shortcode on your Privacy Policy or Cookie Policy page to render a working opt-out control for visitors.

= Does Analytics Insights support Universal Analytics (GA3) or upgrades from GADWP? =

Following Google's sunset of Universal Analytics, legacy GA3 tracking and reports were retired in versions 5.9 and 6.0. The plugin runs natively on Google Analytics 4 properties and the GA4 Data API while preserving smooth configuration upgrades from older GADWP and GAinWP installations.

= Can I use my own Google Cloud API project, developer hooks, or Google Tag Manager? =

Yes. Advanced users and agencies can enable Developer Mode to authenticate with their own Google Cloud OAuth2 Client ID and Client Secret, customize `gtag.js` commands through WordPress hooks, or switch the tracking mode to Google Tag Manager with WordPress Data Layer variables if needed.

= Where can I find documentation, report a bug, or contribute? =

Browse setup guides in the [Analytics Insights documentation](https://deconf.com/analytics-insights-google-analytics-dashboard-wordpress/) or submit bug reports, feature requests, and pull requests on [our GitHub repository](https://github.com/deconf/analytics-insights).

== Screenshots ==

1. Google Analytics 4 dashboard widget with traffic charts and engagement metrics
2. Real-Time Google Analytics visitor counter, active pages, and device breakdown
3. Individual Google Analytics reports per Post and Page in the WordPress admin list
4. Interactive Geo Map showing visitor countries, regions, and cities
5. Top Pages, Top Referrers, and Organic Search keyword reports
6. Audience overview with sessions, users, bounce rate, and traffic trends
7. Per-page Google Analytics statistics opened from the frontend Admin Bar
8. Regional and city-level visitor breakdown on the location map
9. Customizable Frontend Google Analytics stats widget

== Upgrade Notice ==

= 6.5.2 =
After updating, clear cache, purge CDN, and hard-refresh your browser (Ctrl+F5 on Windows / Cmd+Shift+R on Mac) to load the updated scripts and styles.

== Changelog ==

= 6.5.2 (2026.12.28) =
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

= 6.3.12 (2026.01.04) =
* Bug Fixes:
	* bugfix for Google Analytics opt-out feature
* Enhancements:
    * drop support for DNT (Do Not Track) header, since it is deprecated

= 6.3.10 (2025.04.27) =
* Bug Fixes:
	* minor css font update

= 6.3.9 (2024.11.30) =
* Enhancements:
	* a new option to set SameSite attribute on Cookie Customization section
	
= 6.3.8 (2024.09.21) =
* Bug Fixes:
	* PHP warning fix on Google Analytics organic report
	
= 6.3.7 (2024.07.25) =
* Bug Fixes:
	* update refresh intervals for Google Analytics Realtime report
	
= 6.3.6 (2024.03.15) =
* Bug Fixes:
	* fix focus/blur event causing the report to refresh while wasn't on focus
	* switch back the Realtime analytics report to 60s refresh intervals
	
= 6.3.5 (2024.03.11) =
* Bug Fixes:
	* avoid JavaScript errors on pages without a title tag
* Enhancements:
	* increase HTTP API request timeout
	* multiple URI updates 
	
= 6.3.4 (2024.02.05) =
* Bug Fixes:
	* fixes PHP 8.3 deprecated warnings
	* fixes jQuery deprecated warnings		

= 6.3.3 (2024.02.04) =
* Bug Fixes:
	* add compatibility for WordPress version lower than 4.0.0
	
= 6.3.2 (2024.01.27) =
* Bug Fixes:
	* fixes PHP 8.x deprecated warnings
	* fixes an issue on Location reports when 'None' is selected
	* delete crons on uninstall
	* add compatibility for WordPress version lower than 5.3.0
	* small CSS fixes	
	
= 6.3.1 (2024.01.26) =
* Bug Fixes:
	* prevent multiple Google Analytics stats calls at first widget render
	* ISO3166 small fixes
* Enhancements:
	* on Google Analytics 4 no special access to Realtime stats API is required when using custom Google API projects
	* clear expired cache daily using WP Cron
	
= 6.3 (2024.01.16) =
* Bug Fixes:
	* fixed a bug causing the plugin to lose authentication when saving settings
* Security:
	* Level: medium; multiple conditions must be met and valid only for websites which are using their own Google API Projects; credits [WPScan Team](https://wpscan.com/)

= 6.2 (2024.01.10) =
* Enhancements:
	* refresh Google Analytics API token only once per session
	* update the ISO 3166 country list for Google Analytics map charts
	* add a search option to Google Analytics Streams drop-down list
	* add a search option to countries list under location settings	

= 6.1 (2023.12.20) =
* Enhancements:
	* catch additional Google Analytics API errors
* Bug Fixes:
	* fixes Google Analytics API errors cache prefix 
	
= 6.0.4 (2023.12.02) =
* Bug Fixes:
	* fixes a bug which was causing all tokens corresponding to a Gooogle Analytics account to be invalidated when clearing authorization on a website

= 6.0.3.3 (2023.12.01) =
* Bug Fixes:
	* fixes a PHP warning when timezone is missing on webstream details
	
= 6.0.3.2 (2023.11.21) =
* Bug Fixes:
	* fixes a PHP error, blocking the total users count for Google Analytics realtime report
	* leveraging total count from realtime report to JavaScript
	
= 6.0.3 (2023.11.21) =
* Bug Fixes:
	* fixes the total users count for Google Analytics realtime report
* Enhancements:
	* code cleanup and optimization
	
= 6.0.2 (2023.11.19) =
* Bug Fixes:
	* refresh token timeframe fix
	
= 6.0.1 (2023.11.19) =
* Bug Fixes:
	* endpoint fix
	
= 6.0 (2023.11.18) =
* Bug Fixes:
	* fix a bug preventing all Google Analytics properties and datastreams to be retrived
* Enhancements:
	* refactoring code and switching to wp_remote_* instead of using Google Analytics 4 PHP library
	* removing all Google Analytics 3 stats, since most of them are obsolete after three months
* Upgrade Note:
	* we're switching to the new, v2, Google OAuth2 flow, so re-authorizing may be required

= 5.9.5 (2023.10.29) =
* Bug Fixes:
	* when there is a single Google Analytics 4 property, Disabled is displayed on drop-down property list instead of the actual property
	
= 5.9.4 (2023.10.01) =
* Bug Fixes:
	* last day on the Analytics area chart is wrong

= 5.9.3 (2023.09.12) =
* Bug Fixes:
	* frontend widget displays wrong the same date on analytics chart

= 5.9.2 (2023.09.06) =
* Bug Fixes:
	* text fix on Engagement report
	* add details about the Google Analytics 4 WebStream used for tracking on Tracking Code screen
	
= 5.9.1 (2023.08.08) =
* Bug Fixes:
	* fix for Disable option on Google Analytics tracking code
* Enhancements:
	* replaced Engagement Rate with Organic Search on bottom stats report	

= 5.9 (2023.08.07) =
* Enhancements:
	* switch the default tracking and reporting type to Google Analytics 4
	* remove Universal Analytics (analytics.js) tracking options and code
	* remove Google Analytics 3 tracking options and code
	* multiple fixes for Google Analytics 4 events tracking
		
= 5.8.11 (2023.07.17) =
* Bug Fixes:
	* fixes the authorization endpoint which was causing issues with refresh tokens
	
= 5.8.10 (2023.07.04) =
* Enhancements:
	* Improvements on error reporting system

= 5.8.9 (2023.06.23) =
* Bug Fixes:
	* Multiple JS fixes on Google Analytics item reports 
* Enhancements:
	* Improvements on error reporting system	

= 5.8.8 (2023.05.31) =
* Bug Fixes:
	* Prefix PSR classes and namespace to avoid conflicts
* Enhancements:
	* Google Analytics library update
	
= 5.8.7 (2023.04.21) =
* Enhancements:
	* Google Analytics tracking improvements on Multisite
	
= 5.8.6 (2023.04.21) =
* Enhancements:
	* revoke the Google Analytics refresh token before uninstall
	* error handling improvements

= 5.8.4 (2023.01.02) =
* Enhancements:
	* option to force IPv4 or IPv6 using AIWP_FORCE_IP_RESOLVE
	* error handling improvements

= 5.8.3 (2022.12.07) =
* Enhancements:
	* introducing two additional hooks (aiwp_gtag_output_before and aiwp_gtag_output_after) for Global Site Tag tracking code; props [@jerclarke](https://profiles.wordpress.org/jerclarke/)
	* add full Google Analytics 4 support to AMP Standard, AMP Transitional, and AMP Reader pages  

= 5.8.2 (2022.12.06) =
* Bug Fixes:
	* Fixes a critical bug introduced with some API changes, by replacing pagePathPlusQueryString with pagePath
	
= 5.8.1 (2022.10.20) =
* Bug Fixes:
	* Fixes a bug introduced in 5.8 preventing Google Analytics 4 webstreams retrieval at authorization

= 5.8 (2022.10.18) =
* [Release notes](https://deconf.com/google-analytics-4-support-for-wordpress-amp-pages/)
* Bug Fixes:
	* Fixes multiple validation errors for AMP pages
	* Google Analytics 4 (GA4) realtime reporting fixes
* Enhancements:
	* introducing Google Analytics 4 AMP tracking support (Experimental); you can now use Google Analytics 4 tracking on AMP pages
	
= 5.7.8 (2022.10.06) =
* Bug Fixes:
	* improvements on error reporting; for both Google Analytics EndPoint and Deconf Endpoint 
	
= 5.7.7 (2022.09.27) =
* Bug Fixes:
	* permanent fix for precision loses warning in PHP 8.1
	
= 5.7.6 (2022.09.20) =
* Bug Fixes:
	* "Search ..." placeholder missing for admin stats
	* solves precision loses warning for PHP 8.1 

= 5.7.5 (2022.07.31) =
* Bug Fixes:
	* some namespace fixes
	* code optimization on Google Analytics 4 properties retrieval

= 5.7.4 (2022.07.30) =
* Bug Fixes:
	* fixes on Universal Analytics and Google Analytics 4 properties list, when the number of properties exceeds 200
	
= 5.7.3 (2022.06.18) =
* Bug Fixes:
	* fixes on Google Analytics Client library

= 5.7.2 (2022.06.17) =
* Bug Fixes:
	* switch View functionality wasn't working properly for Google Analytics 4 properties
	* fixes PHP 5.6 compatibility issues

= 5.7.1 (2022.06.01) =
* Bug Fixes:
	* prefix namespaces to avoid autoloading collisions

= 5.6.6 (2022.05.29) =
* Enhancements:
	* simplify the Google Analytics API token revoke method
	* increase the maximum number of Google Analytics 4 accounts to 200
	* make all Google Analytics API calls using quotaUser.  
* Bug Fixes:	
	* fixes Google Analytics 4 total engagement time on bottom stats board 
	
= 5.6.5 (2022.05.03) =
* Enhancements:
	* replace text with dashicons on Posts List to save column space
* Bug Fixes:
	* small CSS fixes
	* Google Analytics 4 tracking code missing when Universal Analytics is missing or is disabled
	* fixes a Google charts conflict with Site Kit by Google 

= 5.6.4 (2022.04.26) =
* Enhancements:
	* API EndPoint v2 upgrade for more stable and reliable requests 
* Bug Fixes:
	* corrected a bug that was causing fatal errors when using custom Google Cloud Console API projects
	* prevent PHP fatal errors by properly storing Google Analytics API errors 
	
= 5.6.3 (2022.04.23) =
* Enhancements:
	* token handling improvements between DeConf EndPoint and Google API Client, to avoid random token resets
	
= 5.6.2 (2022.04.22) =
* Bug Fixes:
	* escape single quotes on Google Analytics custom dimensions to prevent JavaScript Errors
	* fixes a small bug for GAinWP migration
	* fixes a conflict with Site Kit by Google
* Enhancements:
	* more accurate errors and error description
	* reset CSS style applied during error display on Google Analytics reports widget
	* handling improvements on Google Analytics APIs errors 
	  	
= 5.6 (2022.04.14) =
* [Release notes](https://deconf.com/analytics-insights-for-google-analytics-4/)
* Enhancements:
	* switching all reports to Google Analytics Reporting v4 for an easier migration to Google Analytics Data API
	* Google Analytics 4 reports are now available
	* Global Site Tag is now the default tracking method on new installations
	* Tracking only with a Google Analytics 4 property is now possible
	* Google Analytics Data API update
	* Google Analytics Reporting API update
	* Google Analytics 4 real-time reports are now available
	* Google Analytics 4 frontend reports UX improvements
	* Google Analytics 3 frontend reports UX improvements
	* easy migrate from GADWP and GAinWP plugins
* Bug Fixes:
	* fix frontend per page Google Analytics reports
	* redesign the Real-Time Report for Google Analytics 4  
	* multiple CSS fixes
	* Frontend Reports URI fix
	
= 5.5.6 (2022.03.31) =
* Bug Fixes:
	* Google Analytics 4 events tracking fix
* Security:
	* Google Analytics library update
	
= 5.5.5 (2022.03.05) =
* Bug Fixes:
	* update and multiple fixes for Google Analytics Admin service 
	
= 5.5.4 (2022.03.04) =
* Bug Fixes:
	* 404 error during Google Analytics 4 web datastreams list request
	
= 5.5.3 (2022.02.14) =
* Enhancements:
	* improvements on detecting default GA4 webstream after install
* Bug Fixes:
	* 404 error reports are empty 
	
= 5.5.2 (2022.02.08) =
* Bug Fixes:
	* Lock Selection button missing when there are no GA4 properties defined

= 5.5.1 (2022.02.08) =
* Bug Fixes:
	* properly encode the access token
	
= 5.5.0 (2022.02.07) =
* Enhancements:
 	* Google Analytics library update to v2
	* Google Analytics API Endpoint update to v1
	* automatically get Google Analytics 4 (GA4) webstreams list
	* add Google Analytics 4 (GA4) tracking feature
	* dual tracking is now available; use both Google Analytics 4 (GA4) tracking and Universal analytics (UA) tracking at the same time

* Requirements:
	* minimum requirements changed to PHP 5.6.0 or higher	 

* Bug Fixes:
	* multiple bugfixes for network mode setup
	* fix events tracking in Universal Analytics
		

= 5.4.7 =
* Bug Fixes:
	* multiple bugfixes for network mode setup
	* admin page css fixes
	* fixing multiple notices and errors for PHP 8 
		
= 5.4.6 =
* Bug Fixes:
	* Maps API key missing quotes
	* use only minified scripts and follow SCRIPT_DEBUG flag while debugging
	* fix invalid links
	* geochart overlapping the metrics icons on mobile devices
* Enhancements:
	* UX updates for the analytics real-time report

= 5.4.4 =
* Enhancements:
	* add AMP Analytics support for gtag.js (Global Site Tag)
	* add events support to Global Site Tag tracking on AMP pages; including scroll depth and HTML attributes triggers
	* add custom dimensions support to Global Site Tag tracking on AMP pages 

= 5.4.3 =
* Bug Fixes:
	* fixes javascript error when rendering anonymized charts on frontend analytics widget
* Enhancements:
	* readme.txt and assets update

= 5.4.2 =
* Bug Fixes:
	* fixes uaid issue for universal analytics

= 5.4.1 =
* Security Fixes:
	* sanitizing, escaping, and validating additional data
* Enhancements:
	* new translations for multiple languages
	* replacing `Cheating huh?` with a more helpful feedback	
* Bug Fixes:
	* fixes multisite/network mode random token resets 

= 5.4 =
* [Release notes](https://deconf.com/analytics-insights-google-analytics-dashboard-wordpress/)
* Enhancements:
	* capability to filter and search within displayed tables
	* automatically authorize users with Google Analytics, without copy/pasting the access codes
	* improvements on UX for reports and stats switching (no more charts reloading)
	* removed automatic updates
	* settings page optimization
	* refactoring code on the GADWP settings page
	* removed a duplicate option in Tracking Code 
* Bug Fixes:	
	* CSS fix for on/off buttons on GADWP settings page
	
= 5.3.2 =
* Bug Fixes:	
	* fixes for user opt-out feature 
* Enhancements: 
	* use <em>gadwp_useroptout</em> shortcode to easily generate opt-out buttons and links, [more details](https://deconf.com/google-analytics-gdpr-and-user-data-privacy-compliance)
	* adding <em>gadwp_gtag_commands</em> and <em>gadwp_gtag_script_path</em> hooks to allow further gtag (Global Site Tag) code customization
	* adds opt-out and DNT support for Google Tag Manager	
	
= 5.3.1.1 =
* Bug Fixes:	
	* avoid universal analytics tracking issues by not clearing the profiles list on automatic token resets

= 5.3.1 =
* Bug Fixes:	
	* fixing PHP notices on frontend stats when upgrading from a version lower than v4.8.0.1   

= 5.3 =
* Enhancements: 
	* adds full support for Global Site Tag (gtag.js)
	* remove Scroll Depth functionality, since this is now available as a trigger on Google Tag Manager
	* adds custom dimensions support for AMP pages with Google Tag Manager tracking
	* adds support for button submits
* Bug Fixes:	
	* form submit analytics events were not following the non-interaction settings   
	
= 5.2.3.1 =
* Bug Fixes:	
	* fixing a small reporting issue on dashboard stats
	
= 5.2.3 =
* Enhancements:
	* add Google Analytics user opt-out support
	* add option to exclude Google Analytics tracking for users sending the <em>Do Not Track</em> header
	* add System tab to Errors & Debug screen
	* check to avoid using a redeemed Google Analytics access code
* Bug Fixes:	
	* remove a debugging message for analytics reports
	* cURL options were overwritten during regular Analytics API calls	

= 5.2.2 =
* Enhancements:  
	* more informative alerts and suggestions on the authorization screen
	* disable autocomplete for the access code input field to avoid reuse of the same unique Google Analytics authorization code
	* GADWP Endpoint improvements
	* Error reporting improvements
	* introducing the gadwp_maps_api_key filter
* Bug Fixes:	
	* use the theme color palette for the frontend stats widget 	 

= 5.2.1 =
* Enhancements:  
	* avoid submitting empty error reports from Google Analytics API
* Bug Fixes:	
	* fixes a bug for custom PHP cURL options 
	
= 5.2 =
* Enhancements:  
	* improvements on Google Analytics API exponential backoff system
	* introduces a new authentication method with endpoints for Google Analytics
	* multiple updates of plugin's options
	* code cleanup
	* improvements on error reporting system
	* option to report errors to developer
	* move the upgrade notice from the Dashboard to Insights Analytics settings page
	* enable PHP cURL proxy support using WordPress settings, props by [Joe Hobson](https://github.com/joehobson)
	* hide unusable options based on Analytics Insights settings 
* Bug Fixes:	
	* some thrown errors were not displayed on Errors & Debug screen
	* analytics icon disappears from post list after quick edit, props by [karex](https://github.com/karex)
	* fix for inline SVG links, props by [Andrew Minion](https://github.com/macbookandrew)
	* fixes a bug on affiliate events tracking

The full changelog is [available here](https://deconf.com/changelog-analytics-insights/).
