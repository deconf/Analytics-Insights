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

if ( ! defined( 'JSON_PRETTY_PRINT' ) ) {
	define( 'JSON_PRETTY_PRINT', 128 );
}

if ( ! defined( 'OPENSSL_RAW_DATA' ) ) {
	define( 'OPENSSL_RAW_DATA', 1 );
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return stripslashes_deep( $value );
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, $options = 0, $depth = 512 ) {
		if ( version_compare( PHP_VERSION, '5.5.0', '>=' ) ) {
			return json_encode( $data, $options, $depth );
		}
		if ( version_compare( PHP_VERSION, '5.3.0', '>=' ) ) {
			return json_encode( $data, $options );
		}
		return json_encode( $data );
	}
}

if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $str ) {
		if ( is_object( $str ) || is_array( $str ) ) {
			return '';
		}
		$str = (string) $str;
		$filtered = wp_check_invalid_utf8( $str );
		if ( strpos( $filtered, '<' ) !== false ) {
			$filtered = wp_pre_kses_less_than( $filtered );
			$filtered = wp_strip_all_tags( $filtered, false );
		}
		$filtered = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/', '', $filtered );
		return trim( $filtered );
	}
}

if ( ! function_exists( 'hash_equals' ) ) {
	function hash_equals( $known_string, $user_string ) {
		if ( ! is_string( $known_string ) || ! is_string( $user_string ) ) {
			return false;
		}
		$len = strlen( $known_string );
		if ( $len !== strlen( $user_string ) ) {
			return false;
		}
		$status = 0;
		for ( $i = 0; $i < $len; $i++ ) {
			$status |= ord( $known_string[ $i ] ) ^ ord( $user_string[ $i ] );
		}
		return 0 === $status;
	}
}

if ( ! class_exists( 'AIWP_Tools' ) ) {

	class AIWP_Tools {

		private static $country_codes = null;

		private static $cache_memo = array();

		private static $crypto_keys = null;

		public static function get_countrycodes() {
			if ( null === self::$country_codes ) {
				include 'iso3166.php';
				self::$country_codes = $country_codes;
			}
			return self::$country_codes;
		}

		public static function guess_default_domain( $profiles, $index = 3 ) {
			$domain = get_option( 'siteurl' );
			$domain = trim( str_ireplace( array( 'http://', 'https://' ), '', (string) $domain ), '/' );
			if ( ! empty( $profiles ) && is_array( $profiles ) ) {
				foreach ( $profiles as $items ) {
					if ( '' !== $domain && isset( $items[ $index ] ) && false !== stripos( (string) $items[ $index ], $domain ) ) {
						return $items[1];
					}
				}
				return isset( $profiles[0][1] ) ? $profiles[0][1] : '';
			} else {
				return '';
			}
		}

		public static function get_selected_profile( $profiles, $profile ) {
			if ( ! empty( $profiles ) ) {
				foreach ( $profiles as $item ) {
					if ( isset( $item[1] ) && $item[1] == $profile ) {
						return $item;
					}
				}
			}
		}

		public static function parse_url_component( $url, $component = -1 ) {
			global $wp_version;
			$url = (string) $url;
			if ( function_exists( 'wp_parse_url' ) && version_compare( $wp_version, '4.7.0', '>=' ) ) {
				return wp_parse_url( $url, $component );
			}
			if ( 0 === strpos( $url, '//' ) ) {
				$url = 'http:' . $url;
			}
			return @parse_url( $url, $component );
		}

		public static function esc_like( $text ) {
			global $wpdb;
			if ( method_exists( $wpdb, 'esc_like' ) ) {
				return $wpdb->esc_like( $text );
			}
			return like_escape( $text );
		}

		public static function get_root_domain() {
			$host = self::parse_url_component( site_url(), PHP_URL_HOST );
			if ( ! $host ) {
				$url = site_url();
				$root = explode( '/', $url );
				$host = isset( $root[2] ) ? $root[2] : $url;
			}
			$host = preg_replace( '/^www\./i', '', strtolower( trim( (string) $host ) ) );
			if ( preg_match( '/(?P<domain>[a-z0-9][a-z0-9\-]{0,62}\.[a-z\.]{2,63})$/i', $host, $matches ) ) {
				return $matches['domain'];
			}
			return $host;
		}

		public static function strip_protocol( $domain ) {
			return str_replace( array( "https://", "http://", " " ), "", $domain );
		}

		public static function clean_request_uri( $uri ) {
			$uri = wp_kses_no_null( (string) $uri );
			$uri = preg_replace( '/[\x00-\x1F\x7F<>\x22\x27]/', '', $uri );
			$uri = substr( trim( $uri ), 0, 2048 );
			return '/' . ltrim( $uri, '/' );
		}

		public static function can_view_frontend_item_report() {
			if ( self::is_amp() || is_404() || is_search() ) {
				return false;
			}
			if ( is_singular() ) {
				$post_id = get_queried_object_id();
				if ( ! $post_id || ! current_user_can( 'read_post', $post_id ) ) {
					return false;
				}
				if ( post_password_required( $post_id ) && ! current_user_can( 'edit_post', $post_id ) ) {
					return false;
				}
			}
			return true;
		}

		public static function extract_uri_from_permalink( $permalink ) {
			if ( ! $permalink ) {
				return false;
			}
			$parsed_path = self::parse_url_component( $permalink, PHP_URL_PATH );
			$parsed_query = self::parse_url_component( $permalink, PHP_URL_QUERY );
			$uri = $parsed_path ? $parsed_path : '/';
			if ( $parsed_query && ! get_option( 'permalink_structure' ) ) {
				$uri .= '?' . $parsed_query;
			}
			return self::clean_request_uri( $uri );
		}

		public static function get_frontend_report_uri() {
			if ( is_singular() ) {
				$post_id = get_queried_object_id();
				if ( $post_id ) {
					$uri = self::extract_uri_from_permalink( get_permalink( $post_id ) );
					if ( $uri ) {
						return $uri;
					}
				}
			}
			$raw_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
			$path = self::parse_url_component( $raw_uri, PHP_URL_PATH );
			$uri = $path ? $path : '/';
			if ( ! get_option( 'permalink_structure' ) ) {
				$raw_query = self::parse_url_component( $raw_uri, PHP_URL_QUERY );
				if ( $raw_query ) {
					$qvars = array();
					parse_str( $raw_query, $qvars );
					$allowed_qvars = array_intersect_key( $qvars, array_flip( array( 'p', 'page_id', 'cat', 'tag', 'author', 'm', 'paged', 'post_type' ) ) );
					$allowed_qvars = array_filter( $allowed_qvars, 'is_scalar' );
					if ( ! empty( $allowed_qvars ) ) {
						$uri .= '?' . http_build_query( $allowed_qvars, '', '&' );
					}
				}
			}
			return self::clean_request_uri( $uri );
		}

		public static function is_valid_date_range( $from, $to ) {
			if ( 'today' === $from && 'today' === $to ) {
				return true;
			}
			if ( 'yesterday' === $from && 'yesterday' === $to ) {
				return true;
			}
			$rolling_ranges = array( '7daysAgo', '14daysAgo', '30daysAgo', '90daysAgo', '365daysAgo', '1095daysAgo' );
			if ( 'yesterday' === $to && in_array( $from, $rolling_ranges, true ) ) {
				return true;
			}
			return false;
		}

		public static function colourVariator( $colour, $per ) {
			if ( ! is_string( $colour ) || ! preg_match( '/^#[a-f0-9]{6}$/i', $colour ) ) {
				$colour = '#1e73be';
			}
			$colour = substr( $colour, 1 );
			$rgb = '';
			$per = $per / 100 * 255;
			if ( $per < 0 ) {
				// Darker
				$per = abs( $per );
				for ( $x = 0; $x < 3; $x++ ) {
					$c = hexdec( substr( $colour, ( 2 * $x ), 2 ) ) - $per;
					$c = ( $c < 0 ) ? 0 : dechex( (int) $c );
					$rgb .= ( strlen( $c ) < 2 ) ? '0' . $c : $c;
				}
			} else {
				// Lighter
				for ( $x = 0; $x < 3; $x++ ) {
					$c = hexdec( substr( $colour, ( 2 * $x ), 2 ) ) + $per;
					$c = ( $c > 255 ) ? 'ff' : dechex( (int) $c );
					$rgb .= ( strlen( $c ) < 2 ) ? '0' . $c : $c;
				}
			}
			return '#' . $rgb;
		}

		public static function variations( $base ) {
			$variations[] = $base;
			$variations[] = self::colourVariator( $base, - 10 );
			$variations[] = self::colourVariator( $base, + 10 );
			$variations[] = self::colourVariator( $base, + 20 );
			$variations[] = self::colourVariator( $base, - 20 );
			$variations[] = self::colourVariator( $base, + 30 );
			$variations[] = self::colourVariator( $base, - 30 );
			return $variations;
		}

		public static function check_roles( $access_level, $tracking = false ) {
			if ( is_user_logged_in() && isset( $access_level ) ) {
				$access_level = is_array( $access_level ) ? $access_level : array();
				$current_user = wp_get_current_user();
				$roles = (array) $current_user->roles;
				if ( ( current_user_can( 'manage_options' ) ) && ! $tracking ) {
					return true;
				}
				if ( count( array_intersect( $roles, $access_level ) ) > 0 ) {
					return true;
				}
			}
			return false;
		}

		public static function unset_cookie( $name ) {
			$secure = function_exists( 'is_ssl' ) ? is_ssl() : false;
			$wg_name = 'aiwp_wg_' . $name;
			setcookie( $wg_name, '', time() - 3600, '/', '', $secure, false );
			$ir_name = 'aiwp_ir_' . $name;
			setcookie( $ir_name, '', time() - 3600, '/', '', $secure, false );
		}

		/**
		 * Cache Helper function. I don't use transients because cleanup plugins can break their functionality
		 * @param string $name
		 * @param mixed $value
		 * @param number $expiration
		 */
		public static function set_cache( $name, $value, $expiration = 0 ) {
			$ttl = $expiration ? (int) $expiration : 7 * 24 * 3600;
			$envelope = array(
				'__aiwp_exp' => time() + $ttl,
				'__aiwp_val' => $value,
			);
			self::$cache_memo[ $name ] = $envelope;
			$opt_name = '_aiwp_cache_' . $name;
			if ( ! add_option( $opt_name, $envelope, '', 'no' ) ) {
				update_option( $opt_name, $envelope, 'no' );
			}
		}

		/**
		 * Cache Helper function. I don't use transients because cleanup plugins can break their functionality
		 * @param string $name
		 */
		public static function delete_cache( $name ) {
			unset( self::$cache_memo[ $name ] );
			delete_option( '_aiwp_cache_' . $name );
			delete_option( '_aiwp_cache_timeout_' . $name );
		}

		/**
		 * Cache Helper function with single-row lookup, in-request memoization, and stale-while-revalidate grace
		 * @param string $name
		 * @param int    $stale_grace
		 * @return mixed
		 */
		public static function get_cache( $name, $stale_grace = 0 ) {
			if ( array_key_exists( $name, self::$cache_memo ) ) {
				$raw = self::$cache_memo[ $name ];
			} else {
				$raw = get_option( '_aiwp_cache_' . $name );
				self::$cache_memo[ $name ] = $raw;
			}
			if ( false === $raw || ! isset( $raw ) ) {
				return false;
			}
			$now = time();
			if ( is_array( $raw ) && array_key_exists( '__aiwp_exp', $raw ) && array_key_exists( '__aiwp_val', $raw ) ) {
				$expires = (int) $raw['__aiwp_exp'];
				if ( $expires >= $now ) {
					return $raw['__aiwp_val'];
				}
				if ( $stale_grace > 0 && ( $expires + (int) $stale_grace ) >= $now ) {
					return $raw['__aiwp_val'];
				}
				if ( ( $expires + 120 ) < $now ) {
					unset( self::$cache_memo[ $name ] );
					delete_option( '_aiwp_cache_' . $name );
				}
				return false;
			}
			// Backward compatibility for legacy 2-row cache entries
			$expires = get_option( '_aiwp_cache_timeout_' . $name );
			if ( false === $expires || (int) $expires < $now ) {
				unset( self::$cache_memo[ $name ] );
				delete_option( '_aiwp_cache_' . $name );
				delete_option( '_aiwp_cache_timeout_' . $name );
				return false;
			}
			return $raw;
		}

		/**
		 * Acquires a short-lived atomic lock to prevent OAuth and GA4 API cache stampedes
		 * @param string $name
		 * @param int    $ttl
		 * @return bool
		 */
		public static function acquire_lock( $name, $ttl = 15 ) {
			$lock_key = '_aiwp_lock_' . sanitize_key( $name );
			$now = time();
			if ( add_option( $lock_key, $now + (int) $ttl, '', 'no' ) ) {
				return true;
			}
			$existing = (int) get_option( $lock_key );
			if ( $existing && $existing < $now ) {
				delete_option( $lock_key );
				return add_option( $lock_key, $now + (int) $ttl, '', 'no' );
			}
			return false;
		}

		/**
		 * Releases an atomic lock
		 * @param string $name
		 */
		public static function release_lock( $name ) {
			delete_option( '_aiwp_lock_' . sanitize_key( $name ) );
		}

		/**
		 * Cache Helper function. I don't use transients because cleanup plugins can break their functionality
		 */
		public static function get_cache_ver() {
			$aiwp = AIWP();
			$cver = ( isset( $aiwp->config->options['cache_ver'] ) && (int) $aiwp->config->options['cache_ver'] > 0 ) ? (int) $aiwp->config->options['cache_ver'] : 1;
			return AIWP_CURRENT_VERSION . '_' . $cver;
		}

		public static function get_time_shift( $profile_id = '' ) {
			$aiwp = AIWP();
			if ( '' === $profile_id && ! empty( $aiwp->config->options['webstream_jail'] ) ) {
				$profile_id = $aiwp->config->options['webstream_jail'];
			}
			if ( $profile_id && ! empty( $aiwp->config->options['ga4_webstreams_list'] ) ) {
				$profile_info = self::get_selected_profile( $aiwp->config->options['ga4_webstreams_list'], $profile_id );
				if ( is_array( $profile_info ) && isset( $profile_info[4] ) ) {
					return (int) $profile_info[4];
				}
			}
			return (int) current_time( 'timestamp' ) - time();
		}

		public static function clear_cache() {
			global $wpdb;
			self::$cache_memo = array();
			$cache_prefix = self::esc_like( '_aiwp_cache_' ) . '%';
			$site_cache_prefix = self::esc_like( '_site_aiwp_cache_' ) . '%';
			$lock_prefix = self::esc_like( '_aiwp_lock_' ) . '%';
			if ( function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache() ) {
				$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $cache_prefix, $site_cache_prefix, $lock_prefix ) );
				if ( ! empty( $names ) ) {
					$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $cache_prefix, $site_cache_prefix, $lock_prefix ) );
					foreach ( $names as $opt_name ) {
						wp_cache_delete( $opt_name, 'options' );
					}
				}
			} else {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $cache_prefix, $site_cache_prefix, $lock_prefix ) );
			}
			wp_cache_delete( 'notoptions', 'options' );
		}

		public static function delete_expired_cache() {
			global $wpdb;
			$now = time();
			$cache_like = self::esc_like( '_aiwp_cache_' ) . '%';
			$timeout_like = self::esc_like( '_aiwp_cache_timeout_' ) . '%';
			$site_cache_like = self::esc_like( '_site_aiwp_cache_' ) . '%';
			$site_timeout_like = self::esc_like( '_site_aiwp_cache_timeout_' ) . '%';
			$lock_like = self::esc_like( '_aiwp_lock_' ) . '%';

			// Purge expired concurrency locks
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d", $lock_like, $now ) );

			// Purge expired single-row cache envelopes (reading only the 64-byte header per row)
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, LEFT( option_value, 64 ) AS head FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name NOT LIKE %s LIMIT 1000", $cache_like, $timeout_like ) );
			if ( is_array( $rows ) ) {
				foreach ( $rows as $row ) {
					if ( isset( $row->head, $row->option_name ) && preg_match( '/"__aiwp_exp";i:([0-9]+);/', $row->head, $matches ) ) {
						if ( (int) $matches[1] < $now ) {
							delete_option( $row->option_name );
						}
					}
				}
			}

			// Purge any legacy 2-row cache entries
			$wpdb->query( $wpdb->prepare( "DELETE a, b FROM {$wpdb->options} a, {$wpdb->options} b
				WHERE a.option_name LIKE %s
				AND a.option_name NOT LIKE %s
				AND b.option_name = CONCAT( '_aiwp_cache_timeout_', SUBSTRING( a.option_name, 13 ) )
				AND b.option_value < %d", $cache_like, $timeout_like, $now ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d", $timeout_like, $now ) );

			if ( ! is_multisite() ) {
				$wpdb->query( $wpdb->prepare( "DELETE a, b FROM {$wpdb->options} a, {$wpdb->options} b
					WHERE a.option_name LIKE %s
					AND a.option_name NOT LIKE %s
					AND b.option_name = CONCAT( '_site_aiwp_cache_timeout_', SUBSTRING( a.option_name, 18 ) )
					AND b.option_value < %d", $site_cache_like, $site_timeout_like, $now ) );
			} elseif ( is_multisite() && is_main_site() && ( ! function_exists( 'is_main_network' ) || is_main_network() ) ) {
				$wpdb->query( $wpdb->prepare( "DELETE a, b FROM {$wpdb->sitemeta} a, {$wpdb->sitemeta} b
					WHERE a.meta_key LIKE %s
					AND a.meta_key NOT LIKE %s
					AND b.meta_key = CONCAT( '_site_aiwp_cache_timeout_', SUBSTRING( a.meta_key, 18 ) )
					AND b.meta_value < %d", $site_cache_like, $site_timeout_like, $now ) );
			}
		}

		public static function get_sites( $args ) { // Use wp_get_sites() if WP version is lower than 4.6.0
			global $wp_version, $wpdb;
			if ( version_compare( $wp_version, '4.6.0', '>=' ) && function_exists( 'get_sites' ) ) {
				$blogs = array();
				foreach ( get_sites( $args ) as $blog ) {
					$blogs[] = (array) $blog; // Convert WP_Site object to array
				}
				return $blogs;
			}
			if ( isset( $args['number'] ) && ! isset( $args['limit'] ) ) {
				$args['limit'] = (int) $args['number'];
			}
			if ( function_exists( 'wp_get_sites' ) ) {
				return wp_get_sites( $args );
			}
			$limit = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : 100;
			return (array) $wpdb->get_results(
				$wpdb->prepare( "SELECT blog_id, domain, path FROM {$wpdb->blogs} WHERE archived = '0' AND spam = '0' AND deleted = '0' ORDER BY blog_id ASC LIMIT %d", $limit ),
				ARRAY_A
			);
		}

		/**
		 * Loads a view file
		 *
		 * $data parameter will be available in the template file as $data['value']
		 *
		 * @param string $template - Template file to load
		 * @param array $data - data to pass along to the template
		 * @return boolean - If template file was found
		 **/
		public static function load_view( $path, $data = array(), $globalsitetag = 0 ) {
			if ( ! is_string( $path ) || '' === $path || false !== strpos( $path, '..' ) || false !== strpos( $path, "\0" ) || false !== strpos( $path, '://' ) ) {
				return false;
			}
			$clean_path = ltrim( str_replace( '\\', '/', $path ), '/' );
			if ( '.php' !== substr( $clean_path, -4 ) ) {
				return false;
			}
			if ( file_exists( AIWP_DIR . $clean_path ) ) {
				require ( AIWP_DIR . $clean_path );
				return true;
			}
			return false;
		}

		public static function doing_it_wrong( $function, $message, $version ) {
			if ( WP_DEBUG && apply_filters( 'doing_it_wrong_trigger_error', true ) ) {
				if ( is_null( $version ) ) {
					$version = '';
				} else {
					/* translators: %s: version number */
					$version = sprintf( __( 'This message was added in version %s.', 'analytics-insights' ), $version );
				}
				/* translators: Developer debugging message. 1: PHP function name, 2: Explanatory message, 3: Version information message */
				trigger_error( sprintf( __( '%1$s was called <strong>incorrectly</strong>. %2$s %3$s', 'analytics-insights' ), $function, $message, $version ) );
			}
		}

		public static function get_dom_from_content( $content ) {
			if ( class_exists( 'DOMDocument' ) && function_exists( 'libxml_use_internal_errors' ) ) {
				$libxml_previous_state = libxml_use_internal_errors( true );
				$dom = new DOMDocument();
				$result = $dom->loadHTML( '<html><head><meta http-equiv="content-type" content="text/html; charset=utf-8"></head><body>' . $content . '</body></html>' );
				libxml_clear_errors();
				libxml_use_internal_errors( $libxml_previous_state );
				if ( ! $result ) {
					return false;
				}
				return $dom;
			} else {
				if ( false === self::get_cache( 'api_errors' ) ) {
					self::set_error( __( 'DOM is disabled or libxml PHP extension is missing. Contact your hosting provider. Automatic tracking of events for AMP pages is not possible.', 'analytics-insights' ), 24 * 60 * 60 );
				}
				return false;
			}
		}

		public static function get_content_from_dom( $dom ) {
			$out = '';
			$body = $dom->getElementsByTagName( 'body' )->item( 0 );
			if ( ! $body ) {
				return $out;
			}
			foreach ( $body->childNodes as $node ) {
				$out .= $dom->saveXML( $node );
			}
			return $out;
		}

		public static function array_keys_rename( $options, $keys ) {
			foreach ( $keys as $key => $newkey ) {
				if ( isset( $options[$key] ) ) {
					$options[$newkey] = $options[$key];
					unset( $options[$key] );
				}
			}
			return $options;
		}

		public static function set_error( $e, $timeout, $ajax = false ) {
			if ( $ajax ) {
				self::set_cache( 'ajax_errors', sanitize_textarea_field( print_r( $e, true ) ), $timeout );
			} else {
				if ( is_object( $e ) ) {
					if ( method_exists( $e, 'get_error_code' ) && method_exists( $e, 'get_error_message' ) ) {
						$error_code = $e->get_error_code();
						if ( 500 == $error_code || 503 == $error_code ) {
							$timeout = 60;
						}
						self::set_cache( 'api_errors', array( $e->get_error_code(), $e->get_error_message(), $e->get_error_data() ), $timeout );
					} else {
						self::set_cache( 'api_errors', array( 600, array(), sanitize_textarea_field( print_r( $e, true ) ) ), $timeout );
					}
				} else if ( is_array( $e ) ) {
					self::set_cache( 'api_errors', array( 601, array(), sanitize_textarea_field( print_r( $e, true ) ) ), $timeout );
				} else {
					self::set_cache( 'api_errors', array( 602, array(), sanitize_textarea_field( print_r( $e, true ) ) ), $timeout );
				}
				// Count Errors until midnight
				$midnight = strtotime( "tomorrow 00:00:00" ); // UTC midnight
				$midnight = $midnight + 8 * 3600; // UTC 8 AM
				$tomidnight = $midnight - time();
				$errors_count = self::get_cache( 'errors_count' );
				$errors_count = (int) $errors_count + 1;
				self::set_cache( 'errors_count', $errors_count, $tomidnight );
			}
		}

		public static function anonymize_options( $options ) {
			global $wp_version;
			$options['wp_version'] = $wp_version;
			$options['aiwp_version'] = AIWP_CURRENT_VERSION;
			if ( ! empty( $options['token'] ) ) {
				$options['token'] = 'HIDDEN';
			}
			if ( ! empty( $options['client_secret'] ) ) {
				$options['client_secret'] = 'HIDDEN';
			}
			if ( ! empty( $options['maps_api_key'] ) ) {
				$options['maps_api_key'] = 'HIDDEN';
			}
			if ( is_multisite() && ! empty( $options['network_mode'] ) && ! empty( $options['client_id'] ) && ! current_user_can( 'manage_network_options' ) ) {
				$options['client_id'] = 'HIDDEN';
			}
			return $options;
		}

		/**
		 * Derives deterministic salt material directly from wp-config.php constants (or site options)
		 * without relying on pluggable.php (wp_salt), which is not loaded yet when plugins initialize.
		 *
		 * @param string $scheme 'auth' or 'secure_auth'
		 * @return string
		 */
		private static function get_secret_salt( $scheme = 'auth' ) {
			$default_phrase = 'put your unique phrase here';
			$values = array(
				'key'  => '',
				'salt' => '',
			);
			foreach ( array( 'key', 'salt' ) as $type ) {
				$const = strtoupper( "{$scheme}_{$type}" );
				if ( defined( $const ) && constant( $const ) && $default_phrase !== constant( $const ) ) {
					$values[ $type ] = (string) constant( $const );
				} else {
					$opt_name = "{$scheme}_{$type}";
					$opt_val = get_site_option( $opt_name );
					if ( empty( $opt_val ) ) {
						$opt_val = self::generate_random( 64 );
						update_site_option( $opt_name, $opt_val );
					}
					$values[ $type ] = (string) $opt_val;
				}
			}
			return $values['key'] . $values['salt'];
		}

		/**
		 * Encrypts sensitive option values (OAuth tokens & client secrets) at rest
		 *
		 * @param mixed $value
		 * @return mixed
		 */
		/**
		 * Signs public Gutenberg block parameters (period, display, anonim) using site auth salt
		 * so cached frontend pages work across CDN/Page Cache without exposing arbitrary GA4 queries.
		 *
		 * @param string $period
		 * @param int    $display
		 * @param int    $anonim
		 * @return string
		 */
		public static function sign_widget_config( $period, $display, $anonim ) {
			$msg = 'aiwp_blk|' . get_current_blog_id() . '|' . (string) $period . '|' . (int) $display . '|' . (int) $anonim;
			return substr( hash_hmac( 'sha256', $msg, self::get_secret_salt( 'auth' ) ), 0, 32 );
		}

		/**
		 * Verifies a public Gutenberg block configuration signature in constant time
		 *
		 * @param string $period
		 * @param int    $display
		 * @param int    $anonim
		 * @param string $signature
		 * @return bool
		 */
		public static function verify_widget_config_signature( $period, $display, $anonim, $signature ) {
			if ( ! is_string( $signature ) || 32 !== strlen( $signature ) ) {
				return false;
			}
			$expected = self::sign_widget_config( $period, $display, $anonim );
			return hash_equals( $expected, $signature );
		}

		/**
		 * Builds Google Consent Mode v2 default initialization JavaScript statements
		 *
		 * @param array $options
		 * @return string
		 */
		public static function build_consent_default_js( $options ) {
			$mode = isset( $options['consent_mode'] ) ? $options['consent_mode'] : 'disabled';
			if ( 'advanced' !== $mode && 'basic' !== $mode ) {
				return '';
			}
			$defaults = array(
				'ad_storage'         => 'denied',
				'ad_user_data'       => 'denied',
				'ad_personalization' => 'denied',
				'analytics_storage'  => 'denied',
				'wait_for_update'    => 500,
			);
			if ( ! empty( $options['consent_regions'] ) ) {
				$eea_codes = array(
					'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR',
					'DE', 'GR', 'HU', 'IS', 'IE', 'IT', 'LV', 'LI', 'LT', 'LU',
					'MT', 'NL', 'NO', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
				);
				$regions = array();
				foreach ( explode( ',', strtoupper( (string) $options['consent_regions'] ) ) as $tok ) {
					$tok = trim( $tok );
					if ( 'EEA' === $tok || 'EU' === $tok ) {
						$regions = array_merge( $regions, $eea_codes );
					} else if ( preg_match( '/^[A-Z]{2}(?:-[A-Z0-9]{1,3})?$/', $tok ) ) {
						$regions[] = $tok;
					}
				}
				$regions = array_values( array_unique( $regions ) );
				if ( ! empty( $regions ) ) {
					$defaults['region'] = $regions;
				}
			}
			$json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
			$js = "  gtag('consent', 'default', " . wp_json_encode( $defaults, $json_flags ) . ");
";
			if ( ! empty( $options['consent_url_passthrough'] ) ) {
				$js .= "  gtag('set', 'url_passthrough', true);
";
			}
			if ( ! empty( $options['consent_ads_data_redaction'] ) ) {
				$js .= "  gtag('set', 'ads_data_redaction', true);
";
			}
			return $js;
		}

		public static function encrypt_secret( $value ) {
			if ( empty( $value ) ) {
				return $value;
			}
			if ( is_string( $value ) && 0 === strpos( $value, 'aiwp_enc_v1:' ) ) {
				return $value;
			}
			if ( ! function_exists( 'openssl_encrypt' ) || ! function_exists( 'openssl_decrypt' ) ) {
				return $value;
			}
			$payload = wp_json_encode( $value );
			if ( false === $payload ) {
				return $value;
			}
			if ( null === self::$crypto_keys ) {
				self::$crypto_keys = array(
					'enc' => hash( 'sha256', self::get_secret_salt( 'auth' ), true ),
					'mac' => hash( 'sha256', self::get_secret_salt( 'secure_auth' ), true ),
				);
			}
			$enc_key = self::$crypto_keys['enc'];
			$mac_key = self::$crypto_keys['mac'];
			$iv = function_exists( 'random_bytes' ) ? random_bytes( 16 ) : openssl_random_pseudo_bytes( 16 );
			if ( false === $iv || 16 !== strlen( $iv ) ) {
				return $value;
			}
			$cipher = openssl_encrypt( $payload, 'AES-256-CBC', $enc_key, OPENSSL_RAW_DATA, $iv );
			if ( false === $cipher ) {
				return $value;
			}
			$hmac = hash_hmac( 'sha256', $iv . $cipher, $mac_key, true );
			return 'aiwp_enc_v1:' . base64_encode( $iv . $hmac . $cipher );
		}

		/**
		 * Decrypts sensitive option values with seamless backward-compatibility for legacy plaintext records
		 *
		 * @param mixed $value
		 * @param bool  $as_array
		 * @return mixed
		 */
		public static function decrypt_secret( $value, $as_array = false ) {
			if ( empty( $value ) ) {
				return $as_array ? false : '';
			}
			if ( ! is_string( $value ) || 0 !== strpos( $value, 'aiwp_enc_v1:' ) ) {
				if ( $as_array ) {
					return ( is_array( $value ) || is_object( $value ) ) ? (array) $value : false;
				}
				return is_string( $value ) ? $value : '';
			}
			if ( ! function_exists( 'openssl_decrypt' ) ) {
				return $as_array ? false : '';
			}
			$raw = base64_decode( substr( $value, 12 ), true );
			if ( false === $raw || strlen( $raw ) <= 48 ) {
				return $as_array ? false : '';
			}
			$iv = substr( $raw, 0, 16 );
			$hmac = substr( $raw, 16, 32 );
			$cipher = substr( $raw, 48 );
			if ( null === self::$crypto_keys ) {
				self::$crypto_keys = array(
					'enc' => hash( 'sha256', self::get_secret_salt( 'auth' ), true ),
					'mac' => hash( 'sha256', self::get_secret_salt( 'secure_auth' ), true ),
				);
			}
			$enc_key = self::$crypto_keys['enc'];
			$mac_key = self::$crypto_keys['mac'];
			$calc_hmac = hash_hmac( 'sha256', $iv . $cipher, $mac_key, true );
			if ( ! hash_equals( $hmac, $calc_hmac ) ) {
				return $as_array ? false : '';
			}
			$plain = openssl_decrypt( $cipher, 'AES-256-CBC', $enc_key, OPENSSL_RAW_DATA, $iv );
			if ( false === $plain ) {
				return $as_array ? false : '';
			}
			$decoded = json_decode( $plain, true );
			if ( $as_array ) {
				return is_array( $decoded ) ? $decoded : false;
			}
			return is_string( $decoded ) ? $decoded : '';
		}

		public static function system_info() {
			$info = '';
			// Server Software
			$server_soft = "-";
			if ( isset( $_SERVER['SERVER_SOFTWARE'] ) ) {
				$server_soft = $_SERVER['SERVER_SOFTWARE'];
			}
			$info .= 'Server Info: ' . sanitize_text_field( $server_soft ) . "\n";
			// PHP version
			if ( defined( 'PHP_VERSION' ) ) {
				$info .= 'PHP Version: ' . PHP_VERSION . "\n";
			} else if ( defined( 'HHVM_VERSION' ) ) {
				$info .= 'HHVM Version: ' . HHVM_VERSION . "\n";
			} else {
				$info .= 'Other Version: ' . '-' . "\n";
			}
			// cURL Info
			if ( function_exists( 'curl_version' ) && function_exists( 'curl_exec' ) ) {
				$curl_version = curl_version();
				if ( ! empty( $curl_version ) ) {
					$curl_ver = $curl_version['version'] . " " . $curl_version['ssl_version'];
				} else {
					$curl_ver = '-';
				}
			} else {
				$curl_ver = '-';
			}
			$info .= 'cURL Info: ' . $curl_ver . "\n";
			// Gzip
			if ( is_callable( 'gzopen' ) ) {
				$gzip = true;
			} else {
				$gzip = false;
			}
			$gzip_status = ( $gzip ) ? 'Yes' : 'No';
			$info .= 'Gzip: ' . $gzip_status . "\n";
			return $info;
		}

		/**
		 * Follows the SCRIPT_DEBUG settings
		 * @param string $script
		 * @return string
		 */
		public static function script_debug_suffix() {
			if ( defined( 'SCRIPT_DEBUG' ) and SCRIPT_DEBUG ) {
				return '';
			} else {
				return '.min';
			}
		}

		/**
		 * Dimensions and metric mapping from GA3 to GA4
		 * @param string $value
		 * @return string
		 */
		public static function ga3_ga4_mapping( $value ) {
			$value = str_replace( 'ga:', '', $value );
			$list = array( 'users' => 'totalUsers', 'sessionDuration' => 'userEngagementDuration', 'fullReferrer' => 'pageReferrer', 'source' => 'sessionSource', 'medium' => 'sessionMedium', 'dataSource' => 'platform',
				// 'pagePath' => 'pagePathPlusQueryString',
				'pageviews' => 'screenPageViews', 'pageviewsPerSession' => 'screenPageViewsPerSession', 'timeOnPage' => 'userEngagementDuration', 'channelGrouping' => 'sessionDefaultChannelGrouping', 'dayOfWeekName' => 'dayOfWeek', 'visitBounceRate' => 'bounceRate', 'organicSearches' => 'engagedSessions', 'socialNetwork' => 'language', 'visitorType' => 'newVsReturning', 'uniquePageviews' => 'sessions' );
			if ( isset( $list[$value] ) ) {
				return $list[$value];
			} else {
				return $value;
			}
		}

		public static function secondstohms( $value ) {
			$value = (float) $value;
			$hours = floor( $value / 3600 );
			$hours = $hours < 10 ? '0' . $hours : (string) $hours;
			$minutes = floor( (int) ( $value / 60 ) % 60 );
			$minutes = $minutes < 10 ? '0' . $minutes : (string) $minutes;
			$seconds = floor( (int)$value % 60 );
			$seconds = $seconds < 10 ? '0' . $seconds : (string) $seconds;
			return $hours . ':' . $minutes . ':' . $seconds;
		}

		public static function is_amp() {
			if ( is_singular( 'web-story' ) ) {
				return true;
			}
			return function_exists( 'is_amp_endpoint' ) && is_amp_endpoint();
		}

		public static function generate_random( $length = 10 ) {
			$characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
			$charactersLength = strlen( $characters );
			$randomString = '';
			for ( $i = 0; $i < $length; $i++ ) {
				$idx = function_exists( 'random_int' ) ? random_int( 0, $charactersLength - 1 ) : mt_rand( 0, $charactersLength - 1 );
				$randomString .= $characters[ $idx ];
			}
			return $randomString;
		}

		/** Keeps compatibility with WP < 5.3.0
		 *
		 * @return string
		 */
		public static function timezone_string() {
			$timezone_string = get_option( 'timezone_string' );

			if ( $timezone_string ) {
				return $timezone_string;
			}

			$offset  = (float) get_option( 'gmt_offset' );
			$hours   = (int) $offset;
			$minutes = ( $offset - $hours );

			$sign      = ( $offset < 0 ) ? '-' : '+';
			$abs_hour  = abs( $hours );
			$abs_mins  = abs( $minutes * 60 );
			$tz_offset = sprintf( '%s%02d:%02d', $sign, $abs_hour, $abs_mins );

			return $tz_offset;
		}

	}
}
