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
	if ( ! class_exists( 'AIWP_GAPI_Controller' ) ) {

		final class AIWP_GAPI_Controller {

			public $client;

			public $service;

			public $service_ga3_reporting;

			public $service_ga4_admin;

			public $service_ga4_data;

			public $timeshift;

			public $quotauser;

			private $aiwp;

			private $client_id;

			private $client_secret;

			private $redirect_uri;

			private $state;

			private $token_uri;

			private $revoke_uri;

			private $cache_only = false;

			public function __construct( $cache_only = false ) {
				$this->cache_only = (bool) $cache_only;
				$this->aiwp = AIWP();
				if ( $this->cache_only ) {
					$this->quotauser = 'u' . get_current_user_id() . 's' . get_current_blog_id();
					return;
				}
				$this->aiwp->config->ensure_secrets_decrypted();
				$this->quotauser = 'u' . get_current_user_id() . 's' . get_current_blog_id();
				$security = wp_create_nonce( 'aiwp_state' );

				if ( $this->aiwp->config->options['user_api'] ) {
					$this->client_id = $this->aiwp->config->options['client_id'];
					$this->client_secret = $this->aiwp->config->options['client_secret'];
					if ( is_multisite() && $this->aiwp->config->options['network_mode'] ) {
						$redirect_uri = network_admin_url( 'admin.php?page=aiwp_settings' );
					} else {
						$redirect_uri = admin_url( 'admin.php?page=aiwp_settings' );
					}
					$this->redirect_uri = $redirect_uri;
					$this->token_uri = 'https://oauth2.googleapis.com/token';
					$this->revoke_uri = 'https://oauth2.googleapis.com/revoke';
					$this->state = $security;
				} else {
					$this->client_id = '220758964178-rhheb4146405g3fs6e4qjkk0rnf5q9q5.apps.googleusercontent.com';
					$this->client_secret = 'GOCSPX';
					$this->redirect_uri = AIWP_ENDPOINT_URL . 'oauth2callback.php';
					$this->token_uri = AIWP_ENDPOINT_URL . 'aiwp-token.php';
					$this->revoke_uri = AIWP_ENDPOINT_URL . 'aiwp-revoke.php';
					if ( is_multisite() && $this->aiwp->config->options['network_mode'] ) {
						$state_uri = network_admin_url( 'admin.php?page=aiwp_settings' ) . '&state=' . $security;
					} else {
						$state_uri = admin_url( 'admin.php?page=aiwp_settings' ) . '&state=' . $security;
					}
					$this->state = $state_uri;
				}

				if ( $this->aiwp->config->options['token'] ) {
					$this->refresh_token();
				}

			}

			/**
			 * Creates the oauth2 link for Google API authorization
			 * @return string
			 */
			public function createAuthUrl() {
				$scope = 'https://www.googleapis.com/auth/analytics.readonly';
				// @formatter:off
				$auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?';
				$query_arr = array(
					'client_id' => $this->client_id,
					'redirect_uri' => $this->redirect_uri,
					'response_type' => 'code',
					'scope' => $scope,
					'state' => $this->state,
					'access_type' => 'offline',
					'prompt' => 'consent',
				);
				// @formatter:on
				$auth_url = $auth_url . http_build_query( $query_arr );
				return $auth_url;
			}

			/**
			 * Handles the exchange of an access code with a token
			 * @param string $access_code
			 * @return string|mixed
			 */
			public function authenticate( $access_code ) {
				// @formatter:off
				$token_data = array(
					'client_id' => $this->client_id,
					'client_secret' => $this->client_secret,
					'code' => $access_code,
					'redirect_uri' => $this->redirect_uri,
					'grant_type' => 'authorization_code',
				);
				$request_args = array( 'timeout' => 15, 'body' => $token_data, 'headers' => array( 'Referer' => AIWP_CURRENT_VERSION ) );
				// @formatter:on
				$response = wp_remote_post( $this->token_uri, $request_args );
				if ( is_wp_error( $response ) ) {
					$timeout = $this->get_timeouts();
					AIWP_Tools::set_error( $response, $timeout );
					return false;
				}
				$body = wp_remote_retrieve_body( $response );
				$token = json_decode( $body, true );
				if ( isset( $token['error'] ) ) {
					$timeout = $this->get_timeouts();
					$error = new WP_Error();
					if ( isset( $token['error']['code'] ) && isset( $token['error']['status'] ) ) {
						$error->add( $token['error']['code'], $token['error']['message'], array( $token['error']['status'], 'trying to exchange access code for token' ) );
					} else if ( isset( $token['error'] ) && isset( $token['error_description'] ) ) {
						$error->add( $token['error'], $token['error_description'], 'trying to exchange access code for token' );
					} else if ( isset( $token['error']['code'] ) && isset( $token['error']['message'] ) ) {
						$error->add( $token['error']['code'], $token['error']['message'], 'trying to verify site' );
					}
					AIWP_Tools::set_error( $error, $timeout );
					return false;
				}
				if ( isset( $token['access_token'] ) ) {
					if ( ! isset( $token['created'] ) ) {
						$token['created'] = time();
					}
					return $token;
				} else {
					return false;
				}
			}

			/**
			 * Handles the token refresh process
			 * @return string|number|boolean
			 */
			public function refresh_token() {
				$token = (array) $this->aiwp->config->options['token'];
				$refresh_token = isset( $token['refresh_token'] ) ? $token['refresh_token'] : '';
				if ( empty( $refresh_token ) ) {
					return false;
				}
				$challenge = ( isset( $token['challenge'] ) && '' != $token['challenge'] ) ? $token['challenge'] : '';
				$created = isset( $token['created'] ) ? (int) $token['created'] : 0;
				if ( ! $token || ! isset( $token['expires_in'] ) || ( $created + ( (int) $token['expires_in'] - 60 ) ) < time() ) {
					$has_lock = AIWP_Tools::acquire_lock( 'oauth_refresh', 15 );
					if ( ! $has_lock && ! empty( $token['access_token'] ) && isset( $token['expires_in'] ) && ( $created + (int) $token['expires_in'] ) > time() ) {
						return true;
					}
					// @formatter:off
					$post_data = array(
						'client_id' => $this->client_id,
						'client_secret' => $this->aiwp->config->options['user_api'] ? $this->client_secret : $this->client_secret . '-' . $challenge,
						'refresh_token' => $refresh_token,
						'grant_type' => 'refresh_token'
					);
					// @formatter:on
					$request_args = array( 'timeout' => 15, 'body' => $post_data, 'headers' => array( 'Referer' => AIWP_CURRENT_VERSION ) );
					if ( $this->aiwp->config->options['user_api'] ) {
						$token_uri = 'https://oauth2.googleapis.com/token';
					} else {
						$token_uri = $challenge ? 'https://oauth2.googleapis.com/token' : AIWP_ENDPOINT_URL . 'aiwp-token.php';
					}
					$response = wp_remote_post( $token_uri, $request_args );
					if ( $has_lock ) {
						AIWP_Tools::release_lock( 'oauth_refresh' );
					}
					if ( is_wp_error( $response ) ) {
						$timeout = $this->get_timeouts();
						AIWP_Tools::set_error( $response, $timeout );
					} else {
						$body = wp_remote_retrieve_body( $response );
						if ( is_string( $body ) && ! empty( $body ) ) {
							$newtoken = json_decode( $body, true );
							if ( isset( $newtoken['error'] ) ) {
								$timeout = $this->get_timeouts();
								$error = new WP_Error();
								if ( isset( $newtoken['error']['code'] ) && isset( $newtoken['error']['status'] ) ) {
									$error->add( $newtoken['error']['code'], $newtoken['error']['message'], array( $newtoken['error']['status'], 'trying to refresh token' ) );
								} else if ( isset( $newtoken['error'] ) && isset( $newtoken['error_description'] ) ) {
									$error->add( $newtoken['error'], $newtoken['error_description'], 'trying to refresh token' );
								} else if ( isset( $newtoken['error']['code'] ) && isset( $newtoken['error']['message'] ) ) {
									$error->add( $newtoken['error']['code'], $newtoken['error']['message'], 'trying to verify site' );
								}
								AIWP_Tools::set_error( $error, $timeout );
								$oauth_err = is_string( $newtoken['error'] ) ? $newtoken['error'] : ( isset( $newtoken['error']['status'] ) ? $newtoken['error']['status'] : '' );
								if ( 'invalid_grant' === $oauth_err ) {
									$this->reset_token( false, false );
								}
								return false;
							}
							if ( is_array( $newtoken ) && isset( $newtoken['access_token'] ) ) {
								if ( ! isset( $newtoken['created'] ) ) {
									$newtoken['created'] = time();
								}
								if ( ! isset( $newtoken['refresh_token'] ) ) {
									$newtoken['refresh_token'] = $refresh_token;
								}
								if ( ! isset( $newtoken['challenge'] ) && '' != $challenge ) {
									$newtoken['challenge'] = $challenge;
								}
								$this->aiwp->config->options['token'] = $newtoken;
								if ( is_multisite() && ! empty( $this->aiwp->config->options['network_mode'] ) ) {
									$this->aiwp->config->set_plugin_options( true );
								} else {
									$this->aiwp->config->set_plugin_options();
								}
							} else {
								$error = new WP_Error( 603, 'Invalid token refresh response' );
								AIWP_Tools::set_error( $error, 60 );
								return false;
							}
						} else {
							$error = new WP_Error( 603, 'Empty token refresh response' );
							AIWP_Tools::set_error( $error, 60 );
							return false;
						}
					}
				}
				if ( $this->aiwp->config->options['token'] ) {
					return true;
				} else {
					return false;
				}
			}

			/**
			 * Handles the token reset process
			 *
			 * @param
			 *            $all
			 */
			public function reset_token( $all = false, $valid_token = true ) {
				if ( is_multisite() && ! empty( $this->aiwp->config->options['network_mode'] ) && $valid_token && ! current_user_can( 'manage_network_options' ) ) {
					return;
				}
				if ( $all ) {
					$this->aiwp->config->options['ga4_webstreams_list'] = array();
					$this->aiwp->config->options['webstream_jail'] = '';
				}
				$this->aiwp->config->options['token'] = false;
				if ( is_multisite() && ! empty( $this->aiwp->config->options['network_mode'] ) ) {
					$this->aiwp->config->set_plugin_options( true );
				} else {
					$this->aiwp->config->set_plugin_options();
				}
			}

			/**
			 * Handles the token revoke process
			 *
			 * @param
			 *            $all
			 */
			public function revoke_token( $all = false, $valid_token = true ) {
				// See notes don't use unless mandatory
				$token = (array) $this->aiwp->config->options['token'];
				if ( isset( $token['refresh_token'] ) && $valid_token ) {
					// @formatter:off
					$post_data = array(
						'token' => $token['refresh_token'],
					);
					// @formatter:on
					$request_args = array( 'timeout' => 15, 'body' => $post_data, 'headers' => array( 'Referer' => AIWP_CURRENT_VERSION ) );
					$response = wp_remote_post( $this->revoke_uri, $request_args );
				}
			}

			/**
			 * Handles errors returned by GAPI Library
			 *
			 * @return boolean
			 */
			public function api_errors_handler() {
				$errors = AIWP_Tools::get_cache( 'api_errors' );
				// Proceed as normal if we don't know the error
				if ( false === $errors || ! isset( $errors[0] ) ) {
					return false;
				}
				if ( isset( $errors[2][0] ) && ( 'INVALID_ARGUMENTS' == $errors[2][0] || 'UNAUTHENTICATED' == $errors[2][0] || 'PERMISSION_DENIED' == $errors[2][0] || 'RESOURCE_EXHAUSTED' == $errors[2][0] ) ) {
					return $errors[0];
				}
				if ( isset( $errors[0] ) && ( 'invalid_grant' == $errors[0] || 'invalid_token' == $errors[0] || 401 == $errors[0] || 403 == $errors[0] || 429 == $errors[0] || 500 == $errors[0] || 503 == $errors[0] ) ) {
					return $errors[0];
				}
				if ( isset( $errors[1][0]['reason'] ) && ( 'dailyLimitExceeded' == $errors[1][0]['reason'] || 'userRateLimitExceeded' == $errors[1][0]['reason'] || 'rateLimitExceeded' == $errors[1][0]['reason'] || 'quotaExceeded' == $errors[1][0]['reason'] || 'authError' == $errors[1][0]['reason'] ) ) {
					return $errors[0];
				}
				return false;
			}

			/**
			 * Calculates proper timeouts for each GAPI query
			 *
			 * @param
			 *            $interval
			 * @return number
			 */
			public function get_timeouts( $interval = '' ) {
				$local_time = time() + (int) $this->timeshift;
				if ( 'daily' == $interval ) {
					$nextday = explode( '-', date( 'n-j-Y', strtotime( ' +1 day', $local_time ) ) );
					$midnight = mktime( 0, 0, 0, $nextday[0], $nextday[1], $nextday[2] );
					return $midnight - $local_time;
				} else if ( 'midnight' == $interval ) {
					$midnight = strtotime( "tomorrow 00:00:00" ); // UTC midnight
					$midnight = $midnight + 8 * 3600; // UTC 8 AM
					return $midnight - time();
				} else if ( 'hourly' == $interval ) {
					$nexthour = explode( '-', date( 'H-n-j-Y', strtotime( ' +1 hour', $local_time ) ) );
					$newhour = mktime( $nexthour[0], 0, 0, $nexthour[1], $nexthour[2], $nexthour[3] );
					return $newhour - $local_time;
				} else {
					return 300;
				}
			}

			/**
			 * Retrieves all Google Analytics 4 Properties with details
			 *
			 * @return array
			 */
			public function refresh_profiles_ga4() {

				$ga4_webstreams_list = array();
				$token = (array) $this->aiwp->config->options['token'];
				if ( empty( $token['access_token'] ) ) {
					return $ga4_webstreams_list;
				}
				$access_token = $token['access_token'];
				$pageSize = 100;
				// @formatter:off
				$headers = array(
					'Authorization' => 'Bearer ' . $access_token,
					'Content-Type' => 'application/json'
				);
				// @formatter:on
				$accountPageToken = null;
				do {
					$accountsEndpoint = "https://analyticsadmin.googleapis.com/v1beta/accounts?pageSize={$pageSize}";
					if ( $accountPageToken ) {
						$accountsEndpoint .= '&pageToken=' . rawurlencode( $accountPageToken );
					}
					$accountsResponse = wp_remote_get( $accountsEndpoint, array( 'timeout' => 30, 'headers' => $headers ) );
					if ( is_wp_error( $accountsResponse ) ) {
						$timeout = $this->get_timeouts();
						AIWP_Tools::set_error( $accountsResponse, $timeout );
						return $accountsResponse->get_error_code();
					} else {
						$accountsBody = wp_remote_retrieve_body( $accountsResponse );
						$accountsData = json_decode( $accountsBody, true );
						if ( isset( $accountsData['error'] ) ) {
							$timeout = $this->get_timeouts();
							$error = new WP_Error();
							if ( isset( $accountsData['error']['code'] ) && isset( $accountsData['error']['status'] ) ) {
								$error->add( $accountsData['error']['code'], $accountsData['error']['message'], array( $accountsData['error']['status'], 'trying to refresh token' ) );
							} else if ( isset( $accountsData['error'] ) && isset( $accountsData['error_description'] ) ) {
								$error->add( $accountsData['error'], $accountsData['error_description'], 'trying to refresh token' );
							} else if ( isset( $accountsData['error']['code'] ) && isset( $accountsData['error']['message'] ) ) {
								$error->add( $accountsData['error']['code'], $accountsData['error']['message'], 'trying to verify site' );
							}
							AIWP_Tools::set_error( $error, $timeout );
							return $error->get_error_code();
						}
						if ( isset( $accountsData['accounts'] ) ) {
							foreach ( $accountsData['accounts'] as $account ) {
								$propertyPageToken = null;
								do {
									if ( empty( $account['name'] ) || ! preg_match( '/^accounts\/[0-9]+$/', $account['name'] ) ) {
										break;
									}
									$propertiesEndpoint = 'https://analyticsadmin.googleapis.com/v1beta/properties?filter=' . rawurlencode( 'parent:' . $account['name'] ) . "&pageSize={$pageSize}";
									if ( $propertyPageToken ) {
										$propertiesEndpoint .= '&pageToken=' . rawurlencode( $propertyPageToken );
									}
									$propertiesResponse = wp_remote_get( $propertiesEndpoint, array( 'timeout' => 30, 'headers' => $headers ) );
									if ( is_wp_error( $propertiesResponse ) ) {
										$timeout = $this->get_timeouts();
										AIWP_Tools::set_error( $propertiesResponse, $timeout );
										return $propertiesResponse->get_error_code();
									} else {
										$propertiesBody = wp_remote_retrieve_body( $propertiesResponse );
										$propertiesData = json_decode( $propertiesBody, true );
										if ( isset( $propertiesData['error'] ) ) {
											$timeout = $this->get_timeouts();
											$error = new WP_Error();
											if ( isset( $propertiesData['error']['code'] ) && isset( $propertiesData['error']['status'] ) ) {
												$error->add( $propertiesData['error']['code'], $propertiesData['error']['message'], array( $propertiesData['error']['status'], 'trying to refresh token' ) );
											} else if ( isset( $propertiesData['error'] ) && isset( $propertiesData['error_description'] ) ) {
												$error->add( $propertiesData['error'], $propertiesData['error_description'], 'trying to refresh token' );
											} else if ( isset( $propertiesData['error']['code'] ) && isset( $propertiesData['error']['message'] ) ) {
												$error->add( $propertiesData['error']['code'], $propertiesData['error']['message'], 'trying to verify site' );
											}
											AIWP_Tools::set_error( $error, $timeout );
											return $error->get_error_code();
										}
										if ( isset( $propertiesData['properties'] ) ) {
											foreach ( $propertiesData['properties'] as $property ) {
												$datastreamsPageToken = null;
												do {
													if ( empty( $property['name'] ) || ! preg_match( '/^properties\/[0-9]+$/', $property['name'] ) ) {
														break;
													}
													$datastreamsEndpoint = "https://analyticsadmin.googleapis.com/v1beta/{$property['name']}/dataStreams?pageSize={$pageSize}";
													if ( $datastreamsPageToken ) {
														$datastreamsEndpoint .= '&pageToken=' . rawurlencode( $datastreamsPageToken );
													}
													$datastreamsResponse = wp_remote_get( $datastreamsEndpoint, array( 'timeout' => 30, 'headers' => $headers ) );
													if ( is_wp_error( $datastreamsResponse ) ) {
														$timeout = $this->get_timeouts();
														AIWP_Tools::set_error( $datastreamsResponse, $timeout );
														return $datastreamsResponse->get_error_code();
													} else {
														$datastreamsBody = wp_remote_retrieve_body( $datastreamsResponse );
														$datastreamsData = json_decode( $datastreamsBody, true );
														if ( isset( $datastreamsData['error'] ) ) {
															$timeout = $this->get_timeouts();
															$error = new WP_Error();
															if ( isset( $datastreamsData['error']['code'] ) && isset( $datastreamsData['error']['status'] ) ) {
																$error->add( $datastreamsData['error']['code'], $datastreamsData['error']['message'], array( $datastreamsData['error']['status'], 'trying to refresh token' ) );
															} else if ( isset( $datastreamsData['error'] ) && isset( $datastreamsData['error_description'] ) ) {
																$error->add( $datastreamsData['error'], $datastreamsData['error_description'], 'trying to refresh token' );
															} else if ( isset( $datastreamsData['error']['code'] ) && isset( $datastreamsData['error']['message'] ) ) {
																$error->add( $datastreamsData['error']['code'], $datastreamsData['error']['message'], 'trying to verify site' );
															}
															AIWP_Tools::set_error( $error, $timeout );
															return $error->get_error_code();
														}
														if ( isset( $datastreamsData['dataStreams'] ) && is_array( $datastreamsData['dataStreams'] ) ) {
															foreach ( $datastreamsData['dataStreams'] as $datastream ) {
																if ( isset( $datastream['type'], $datastream['name'], $datastream['webStreamData'] ) && 'WEB_DATA_STREAM' == $datastream['type'] && preg_match( '/^properties\/[0-9]+\/dataStreams\/[0-9]+$/', (string) $datastream['name'] ) ) {
																	$tz_name = ! empty( $property['timeZone'] ) ? sanitize_text_field( (string) $property['timeZone'] ) : 'UTC';
																	try {
																		$timetz = new DateTimeZone( $tz_name );
																	} catch ( Exception $e ) {
																		$tz_name = 'UTC';
																		$timetz = new DateTimeZone( 'UTC' );
																	}
																	$localtime = new DateTime( 'now', $timetz );
																	$timeshift = strtotime( $localtime->format( 'Y-m-d H:i:s' ) ) - time();
																	$ds_display = isset( $datastream['displayName'] ) ? sanitize_text_field( (string) $datastream['displayName'] ) : '';
																	$ds_uri = isset( $datastream['webStreamData']['defaultUri'] ) ? esc_url_raw( (string) $datastream['webStreamData']['defaultUri'] ) : '';
																	$ds_mid = isset( $datastream['webStreamData']['measurementId'] ) ? preg_replace( '/[^A-Za-z0-9\-_]/', '', (string) $datastream['webStreamData']['measurementId'] ) : '';
																	$ga4_webstreams_list[] = array( $ds_display, $datastream['name'], $ds_uri, $ds_mid, $timeshift, $tz_name );
																}
															}
															$datastreamsPageToken = isset( $datastreamsData['nextPageToken'] ) ? $datastreamsData['nextPageToken'] : null;
														}
													}
												} while ( $datastreamsPageToken );
											}
										}
										$propertyPageToken = isset( $propertiesData['nextPageToken'] ) ? $propertiesData['nextPageToken'] : null;
									}
								} while ( $propertyPageToken );
							}
						}
						$accountPageToken = isset( $accountsData['nextPageToken'] ) ? $accountsData['nextPageToken'] : null;
					}
				} while ( $accountPageToken );
				return $ga4_webstreams_list;
			}

			/**
			 * Generates serials for transients
			 *
			 * @param
			 *            $serial
			 * @return string
			 */
			public function get_serial( $serial ) {
				return substr( md5( (string) $serial ), 0, 16 );
			}

			/**
			 * Google Analtyics 4 Reports Get and cache
			 *
			 * @param
			 *            $projecId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $metrics
			 * @param
			 *            $options
			 * @param
			 *            $serial
			 * @return 			int
			 */
			private function build_ga4_report_request( $from, $to, $metrics, $dimensions, $sortby, $filters, $limit = 0 ) {
				$request_body = array(
					'dateRanges' => array(
						array(
							'startDate' => $from,
							'endDate'   => $to,
						),
					),
				);
				if ( is_array( $metrics ) ) {
					$request_body['metrics'] = array();
					foreach ( $metrics as $metric ) {
						$metric = AIWP_Tools::ga3_ga4_mapping( $metric );
						$request_body['metrics'][] = array( 'name' => $metric );
					}
				} else {
					$metric = AIWP_Tools::ga3_ga4_mapping( $metrics );
					$request_body['metrics'] = array( array( 'name' => $metric ) );
				}
				$request_body['metricAggregations'] = array( 'TOTAL' );
				$request_body['keepEmptyRows'] = true;
				if ( $dimensions ) {
					if ( is_array( $dimensions ) ) {
						$request_body['dimensions'] = array();
						foreach ( $dimensions as $dimension ) {
							$dimension = AIWP_Tools::ga3_ga4_mapping( $dimension );
							$request_body['dimensions'][] = array( 'name' => $dimension );
						}
					} else {
						$dimension = AIWP_Tools::ga3_ga4_mapping( $dimensions );
						$request_body['dimensions'] = array( array( 'name' => $dimension ) );
					}
				}
				if ( $filters ) {
					if ( isset( $filters['orGroup'] ) || isset( $filters['andGroup'] ) || isset( $filters['filter'] ) || isset( $filters['notExpression'] ) ) {
						$request_body['dimensionFilter'] = $filters;
					} else if ( count( $filters ) === 1 ) {
						$filter = $filters[0];
						$fieldName = AIWP_Tools::ga3_ga4_mapping( $filter[0] );
						$filterData = array(
							'fieldName'    => $fieldName,
							'stringFilter' => array(
								'matchType' => $filter[1],
								'value'     => $filter[2],
							),
						);
						if ( $filter[3] ) {
							$request_body['dimensionFilter']['notExpression']['filter'] = $filterData;
						} else {
							$request_body['dimensionFilter']['filter'] = $filterData;
						}
					} else {
						$filterExpressions = array();
						foreach ( $filters as $filter ) {
							$fieldName = AIWP_Tools::ga3_ga4_mapping( $filter[0] );
							$filterData = array(
								'fieldName'    => $fieldName,
								'stringFilter' => array(
									'matchType' => $filter[1],
									'value'     => $filter[2],
								),
							);
							if ( $filter[3] ) {
								$filterExpressions[] = array( 'notExpression' => array( 'filter' => $filterData ) );
							} else {
								$filterExpressions[] = array( 'filter' => $filterData );
							}
						}
						$request_body['dimensionFilter']['andGroup'] = array( 'expressions' => $filterExpressions );
					}
				}
				if ( $sortby ) {
					$metricName = AIWP_Tools::ga3_ga4_mapping( $metrics );
					$request_body['orderBys'] = array(
						array(
							'metric' => array( 'metricName' => $metricName ),
							'desc'   => true,
						),
					);
				} else if ( is_array( $dimensions ) ) {
					$dimensionName = AIWP_Tools::ga3_ga4_mapping( $dimensions[0] );
					$request_body['orderBys'] = array(
						array(
							'dimension' => array(
								'dimensionName' => $dimensionName,
								'orderType'     => 'NUMERIC',
							),
							'desc'      => false,
						),
					);
				}
				if ( $limit > 0 ) {
					$request_body['limit'] = (int) $limit;
				}
				return $request_body;
			}

			private function parse_ga4_report_response( $response_data, $serial, $interval ) {
				if ( isset( $response_data['rows'] ) && is_array( $response_data['rows'] ) ) {
					$data = array(
						'values' => array(),
						'totals' => 0,
					);
					foreach ( $response_data['rows'] as $row ) {
						$values = array();
						if ( isset( $row['dimensionValues'][0] ) ) {
							foreach ( $row['dimensionValues'] as $item ) {
								$values[] = $item['value'];
							}
						}
						if ( isset( $row['metricValues'][0] ) ) {
							foreach ( $row['metricValues'] as $item ) {
								$values[] = $item['value'];
							}
						}
						$data['values'][] = $values;
					}
					if ( isset( $response_data['totals'][0]['metricValues'][0]['value'] ) ) {
						$data['totals'] = $response_data['totals'][0]['metricValues'][0]['value'];
					}
					AIWP_Tools::set_cache( $serial, $data, $this->get_timeouts( $interval ) );
					return $data;
				}
				$empty_ttl = min( 300, max( 60, (int) $this->get_timeouts( $interval ) ) );
				$empty_data = array(
					'values' => array(),
					'totals' => 0,
				);
				AIWP_Tools::set_cache( $serial, $empty_data, $empty_ttl );
				return $empty_data;
			}

			private function record_ga4_error( $error_node ) {
				$reason = isset( $error_node['details'][0]['reason'] ) ? $error_node['details'][0]['reason'] : '';
				$interval = ( 'dailyLimitExceeded' === $reason || 'quotaExceeded' === $reason ) ? 'midnight' : '';
				$timeout = $this->get_timeouts( $interval );
				$error = new WP_Error();
				if ( isset( $error_node['code'] ) && isset( $error_node['status'] ) ) {
					$error->add( $error_node['code'], $error_node['message'], array( $error_node['status'], 'trying to refresh token' ) );
				} else if ( isset( $error_node['code'] ) && isset( $error_node['message'] ) ) {
					$error->add( $error_node['code'], $error_node['message'], 'trying to verify site' );
				} else {
					$error->add( 600, 'GA4 API error' );
				}
				AIWP_Tools::set_error( $error, $timeout );
				return $error->get_error_code();
			}

			private function handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, $sortby, $filters, $serial, $limit = 0, $allow_invalid_dim = false ) {
				$interval = ( 'today' == $from ) ? 'hourly' : 'daily';
				$transient = AIWP_Tools::get_cache( $serial );
				if ( false === $transient ) {
					$api_error = $this->api_errors_handler();
					if ( $api_error ) {
						return $api_error;
					}
					$has_lock = AIWP_Tools::acquire_lock( 'rep_' . $serial, 15 );
					if ( ! $has_lock ) {
						$stale = AIWP_Tools::get_cache( $serial, 120 );
						if ( false !== $stale ) {
							return $stale;
						}
					}
					$projectIdArr = explode( '/dataStreams/', $projectId );
					$cleanProjectId = $projectIdArr[0];
					if ( ! preg_match( '/^properties\/[0-9]+$/', $cleanProjectId ) ) {
						if ( $has_lock ) {
							AIWP_Tools::release_lock( 'rep_' . $serial );
						}
						return 626;
					}
					$token = (array) $this->aiwp->config->options['token'];
					if ( empty( $token['access_token'] ) ) {
						if ( $has_lock ) {
							AIWP_Tools::release_lock( 'rep_' . $serial );
						}
						return 624;
					}
					$quotauser = $this->get_serial( $this->quotauser . $cleanProjectId );
					$api_url = 'https://analyticsdata.googleapis.com/v1beta/' . $cleanProjectId . ':runReport?quotaUser=' . $quotauser;
					// @formatter:off
					$headers = array(
						'Authorization' => 'Bearer ' . $token['access_token'],
						'Content-Type'  => 'application/json',
					);
					// @formatter:on
					$request_body = $this->build_ga4_report_request( $from, $to, $metrics, $dimensions, $sortby, $filters, $limit );
					$args = array(
						'timeout' => 15,
						'headers' => $headers,
						'body'    => wp_json_encode( $request_body ),
					);
					$response = wp_remote_post( $api_url, $args );
					if ( $has_lock ) {
						AIWP_Tools::release_lock( 'rep_' . $serial );
					}
					if ( is_wp_error( $response ) ) {
						$timeout = $this->get_timeouts();
						AIWP_Tools::set_error( $response, $timeout );
						return $response->get_error_code();
					}
					$response_body = wp_remote_retrieve_body( $response );
					$response_data = json_decode( $response_body, true );
					if ( isset( $response_data['error'] ) ) {
						if ( $allow_invalid_dim && isset( $response_data['error']['code'] ) && 400 === (int) $response_data['error']['code'] ) {
							$empty_ttl = min( 300, max( 60, (int) $this->get_timeouts( $interval ) ) );
							$empty_data = array(
								'values' => array(),
								'totals' => 0,
							);
							AIWP_Tools::set_cache( $serial, $empty_data, $empty_ttl );
							return $empty_data;
						}
						return $this->record_ga4_error( $response_data['error'] );
					}
					$data = $this->parse_ga4_report_response( $response_data, $serial, $interval );
				} else {
					$data = $transient;
				}
				if ( ! $this->cache_only && ! empty( $this->aiwp->config->options['api_backoff'] ) ) {
					$this->aiwp->config->options['api_backoff'] = 0;
					$this->aiwp->config->set_plugin_options();
				}
				return $data;
			}

			private function collect_batch_specs_ga4( $projectId, $queries, $from, $to, $filter, $metric ) {
				$specs = array();
				$interval = ( 'today' == $from ) ? 'hourly' : 'daily';
				$table_limit = (int) apply_filters( 'aiwp_ga4_report_limit', 300 );
				$page_filter = $filter ? array( array( 'ga:pagePath', 'EXACT', $filter, false ) ) : false;

				foreach ( $queries as $query ) {
					if ( in_array( $query, array( 'sessions', 'users', 'organicSearches', 'visitBounceRate', 'pageviews', 'uniquePageviews' ), true ) ) {
						$m = 'ga:' . $query;
						if ( 'today' == $from || 'yesterday' == $from ) {
							$d = 'ga:hour';
						} else if ( '365daysAgo' == $from || '1095daysAgo' == $from ) {
							$d = array( 'ga:year', 'ga:month' );
						} else {
							$d = array( 'ga:date', 'ga:dayOfWeekName' );
						}
						$s = 'qr2_' . $this->get_serial( $projectId . $from . $m . $filter );
						$specs[ $s ] = array(
							'serial'   => $s,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, $m, $d, false, $page_filter, 0 ),
						);
					} else if ( 'bottomstats' === $query ) {
						$m_list = array(
							'ga:sessions',
							'ga:users',
							'ga:pageviews',
							'ga:BounceRate',
							'averageSessionDuration',
							'ga:pageviewsPerSession',
							'engagedSessions',
							'userEngagementDuration',
						);
						$s1 = 'qr30_' . $this->get_serial( $projectId . $from . $filter );
						$specs[ $s1 ] = array(
							'serial'   => $s1,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, $m_list, false, false, $page_filter, 0 ),
						);
						$s2 = 'qr9_' . $this->get_serial( $projectId . $from . 'channelGrouping' . $filter . 'ga:sessions' );
						$specs[ $s2 ] = array(
							'serial'   => $s2,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, 'ga:sessions', 'ga:channelGrouping', '-ga:sessions', $page_filter, 50 ),
						);
					} else if ( 'channelGrouping' === $query || 'deviceCategory' === $query ) {
						$m = 'ga:' . $metric;
						$s = 'qr8_' . $this->get_serial( $projectId . $from . $query . $filter . $metric );
						$specs[ $s ] = array(
							'serial'   => $s,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, $m, 'ga:' . $query, '-' . $m, $page_filter, 30 ),
						);
					} else if ( in_array( $query, array( 'medium', 'visitorType', 'socialNetwork', 'source', 'browser', 'operatingSystem', 'screenResolution', 'mobileDeviceBranding' ), true ) ) {
						$m = 'ga:' . $metric;
						$f = $filter ? array( array( 'ga:pagePath', 'EXACT', $filter, false ) ) : array();
						if ( 'source' === $query ) {
							$f[] = array( 'ga:medium', 'EXACT', 'organic', false );
						} else {
							$f[] = array( 'ga:' . $query, 'EXACT', '(not set)', true );
						}
						$s = 'qr10_' . $this->get_serial( $projectId . $from . $query . $filter . $metric );
						$specs[ $s ] = array(
							'serial'   => $s,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, $m, 'ga:' . $query, '-' . $m, $f, 20 ),
						);
					} else if ( 'contentpages' === $query ) {
						$m = 'ga:' . $metric;
						$s = 'qr4_' . $this->get_serial( $projectId . $from . $filter . $metric );
						$specs[ $s ] = array(
							'serial'   => $s,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, $m, 'ga:pageTitle', '-' . $m, $page_filter, $table_limit ),
						);
					} else if ( 'landingpages' === $query ) {
						$m = 'ga:' . $metric;
						$d = $this->get_landingpage_dimension_ga4();
						$f = array( array( $d, 'EXACT', '(not set)', true ) );
						$s = 'qr11_' . $this->get_serial( $projectId . $from . $d . $filter . $metric );
						$specs[ $s ] = array(
							'serial'   => $s,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, $m, $d, '-' . $m, $f, $table_limit ),
						);
					} else if ( 'eventssummary' === $query ) {
						$f = $this->build_events_filter_ga4( $filter );
						$s = 'qr12b_' . $this->get_serial( $projectId . $from . 'eventssummary' . $filter );
						$specs[ $s ] = array(
							'serial'   => $s,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, 'eventCount', array( 'eventName', 'outbound' ), '-eventCount', $f, 50 ),
						);
					} else if ( 'events' === $query ) {
						$f = $this->build_events_filter_ga4( $filter );
						$s = 'qr13b_' . $this->get_serial( $projectId . $from . 'events' . $filter );
						$specs[ $s ] = array(
							'serial'   => $s,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, 'eventCount', array( 'eventName', 'linkUrl', 'fileName', 'outbound' ), '-eventCount', $f, $table_limit ),
						);
					} else if ( 0 === strpos( $query, 'customdim_' ) ) {
						$cd_meta = $this->get_customdim_meta_ga4( $query );
						if ( $cd_meta && $cd_meta['index'] >= 1 && $cd_meta['index'] <= 20 ) {
							$cd_metric = ( 'pageviews' === $metric ) ? 'sessions' : $metric;
							$m = 'ga:' . $cd_metric;
							$d = 'customEvent:aiwp_dim_' . $cd_meta['index'];
							$f = $filter ? array( array( 'ga:pagePath', 'EXACT', $filter, false ) ) : array();
							$f[] = array( $d, 'EXACT', '(not set)', true );
							$s = 'qr14_' . $this->get_serial( $projectId . $from . $d . $filter . $cd_metric );
							$specs[ $s ] = array(
								'serial'   => $s,
								'interval' => $interval,
								'req'      => $this->build_ga4_report_request( $from, $to, $m, $d, '-' . $m, $f, $table_limit ),
							);
						}
					} else if ( 'referrers' === $query ) {
						$m = 'ga:' . $metric;
						$f = $filter ? array( array( 'ga:pagePath', 'EXACT', $filter, false ) ) : array();
						$f[] = array( 'ga:medium', 'EXACT', 'referral', false );
						$s = 'qr5_' . $this->get_serial( $projectId . $from . $filter . $metric );
						$specs[ $s ] = array(
							'serial'   => $s,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, $m, 'ga:source', '-' . $m, $f, $table_limit ),
						);
					} else if ( 'searches' === $query ) {
						$m = 'ga:' . $metric;
						$f = $filter ? array( array( 'ga:pagePath', 'EXACT', $filter, false ) ) : array();
						$f[] = array( 'ga:medium', 'EXACT', 'organic', false );
						$s = 'qr6_' . $this->get_serial( $projectId . $from . $filter . $metric );
						$specs[ $s ] = array(
							'serial'   => $s,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, $m, 'ga:source', '-' . $m, $f, $table_limit ),
						);
					} else if ( 'locations' === $query ) {
						$m = 'ga:' . $metric;
						$d = 'ga:country';
						$s = 'qr7_' . $this->get_serial( $projectId . $from . $filter . $metric . $d );
						$f = $filter ? array( array( 'ga:pagePath', 'EXACT', $filter, false ) ) : array();
						if ( 'None' !== $this->aiwp->config->options['ga_target_geomap'] ) {
							$d = array( 'ga:city', 'ga:region' );
							$f[] = array( 'ga:country', 'EXACT', $this->aiwp->config->options['ga_target_geomap'], false );
							$s = 'qr7_' . $this->get_serial( $projectId . $from . $this->aiwp->config->options['ga_target_geomap'] . $filter . $metric );
						}
						if ( empty( $f ) ) {
							$f = false;
						}
						$specs[ $s ] = array(
							'serial'   => $s,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, $m, $d, '-' . $m, $f, $table_limit ),
						);
					} else if ( '404errors' === $query ) {
						$m = 'ga:' . $metric;
						$d = array( 'ga:pagePath', 'ga:fullReferrer', 'ga:pageTitle' );
						$f404 = $this->aiwp->config->options['pagetitle_404'];
						$f = array( array( 'ga:pageTitle', 'CONTAINS', $f404, false ) );
						$s = 'qr404_' . $this->get_serial( $projectId . $from . $f404 . $metric );
						$specs[ $s ] = array(
							'serial'   => $s,
							'interval' => $interval,
							'req'      => $this->build_ga4_report_request( $from, $to, $m, $d, '-' . $m, $f, $table_limit ),
						);
					}
				}
				return $specs;
			}

			public function get_from_cache_only( $projectId, $queries, $from = false, $to = false, $filter = '', $metric = 'sessions' ) {
				if ( empty( $projectId ) || 'Disabled' == $projectId || empty( $queries ) || in_array( 'realtime', $queries, true ) ) {
					return null;
				}
				$specs = $this->collect_batch_specs_ga4( $projectId, $queries, $from, $to, $filter, $metric );
				if ( empty( $specs ) ) {
					return null;
				}
				foreach ( $specs as $serial => $spec ) {
					$cached_entry = AIWP_Tools::get_cache( $serial );
					if ( false === $cached_entry || ! is_array( $cached_entry ) || ! isset( $cached_entry['values'] ) || ! is_array( $cached_entry['values'] ) ) {
						return null;
					}
				}
				$results = array();
				foreach ( $queries as $value ) {
					$item = $this->get( $projectId, $value, $from, $to, $filter, $metric );
					if ( ! is_array( $item ) ) {
						return null;
					}
					$results[] = $item;
				}
				return $results;
			}

			public function get_many( $projectId, $queries, $from = false, $to = false, $filter = '', $metric = 'sessions' ) {
				if ( empty( $projectId ) || '' == $projectId || 'Disabled' == $projectId ) {
					wp_die( 626 );
				}
				if ( count( $queries ) > 1 || ( isset( $queries[0] ) && 'bottomstats' === $queries[0] ) ) {
					$specs = $this->collect_batch_specs_ga4( $projectId, $queries, $from, $to, $filter, $metric );
					$missing = array();
					foreach ( $specs as $serial => $spec ) {
						if ( false === AIWP_Tools::get_cache( $serial ) ) {
							$missing[] = $spec;
						}
					}
					if ( count( $missing ) >= 2 && ! $this->api_errors_handler() ) {
						$projectIdArr = explode( '/dataStreams/', $projectId );
						$cleanProjectId = $projectIdArr[0];
						$token = (array) $this->aiwp->config->options['token'];
						if ( preg_match( '/^properties\/[0-9]+$/', $cleanProjectId ) && ! empty( $token['access_token'] ) ) {
							$quotauser = $this->get_serial( $this->quotauser . $cleanProjectId );
							$batch_url = 'https://analyticsdata.googleapis.com/v1beta/' . $cleanProjectId . ':batchRunReports?quotaUser=' . $quotauser;
							$headers = array(
								'Authorization' => 'Bearer ' . $token['access_token'],
								'Content-Type'  => 'application/json',
							);
							foreach ( array_chunk( $missing, 5 ) as $chunk ) {
								if ( count( $chunk ) < 2 ) {
									break;
								}
								$serials = array();
								$reqs = array();
								foreach ( $chunk as $spec_item ) {
									$serials[] = $spec_item['serial'];
									$reqs[] = $spec_item['req'];
								}
								$lock_id = 'batch_' . md5( implode( ',', $serials ) );
								$has_lock = AIWP_Tools::acquire_lock( $lock_id, 15 );
								if ( ! $has_lock ) {
									continue;
								}
								$resp = wp_remote_post( $batch_url, array( 'timeout' => 15, 'headers' => $headers, 'body' => wp_json_encode( array( 'requests' => $reqs ) ) ) );
								AIWP_Tools::release_lock( $lock_id );
								if ( is_wp_error( $resp ) ) {
									AIWP_Tools::set_error( $resp, $this->get_timeouts() );
									break;
								}
								$resp_data = json_decode( wp_remote_retrieve_body( $resp ), true );
								if ( isset( $resp_data['error'] ) ) {
									$this->record_ga4_error( $resp_data['error'] );
									break;
								}
								if ( isset( $resp_data['reports'] ) && is_array( $resp_data['reports'] ) ) {
									foreach ( $chunk as $idx => $spec ) {
										$rep_item = isset( $resp_data['reports'][ $idx ] ) ? $resp_data['reports'][ $idx ] : array();
										$this->parse_ga4_report_response( $rep_item, $spec['serial'], $spec['interval'] );
									}
								}
							}
						}
					}
				}
				$results = array();
				foreach ( $queries as $value ) {
					$results[] = $this->get( $projectId, $value, $from, $to, $filter, $metric );
				}
				return $results;
			}

			/**
			 * Google Analytics 4 data for Area Charts (Admin Dashboard Widget report)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $query
			 * @param
			 *            $filter
			 * @return array|int
			 */
			private function get_areachart_data_ga4( $projectId, $from, $to, $query, $filter = '' ) {
				$factor = 1;
				switch ( $query ) {
					case 'users' :
						$title = __( "Users", 'analytics-insights' );
						break;
					case 'pageviews' :
						$title = __( "Page Views", 'analytics-insights' );
						break;
					case 'visitBounceRate' :
						$title = __( "Bounce Rate", 'analytics-insights' );
						$factor = 100;
						break;
					case 'organicSearches' :
						$title = __( "Engagement", 'analytics-insights' );
						break;
					case 'uniquePageviews' :
						$title = __( "Unique Page Views", 'analytics-insights' );
						break;
					default :
						$title = __( "Sessions", 'analytics-insights' );
				}
				$metrics = 'ga:' . $query;
				if ( 'today' == $from || 'yesterday' == $from ) {
					$dimensions = 'ga:hour';
					$dayorhour = __( "Hour", 'analytics-insights' );
				} else if ( '365daysAgo' == $from || '1095daysAgo' == $from ) {
					$dimensions = array( 'ga:year', 'ga:month' );
					$dayorhour = __( "Date", 'analytics-insights' );
				} else {
					$dimensions = array( 'ga:date', 'ga:dayOfWeekName' );
					$dayorhour = __( "Date", 'analytics-insights' );
				}
				if ( $filter ) {
					$filters[] = array( 'ga:pagePath', 'EXACT', $filter, false );
				} else {
					$filters = false;
				}
				$serial = 'qr2_' . $this->get_serial( $projectId . $from . $metrics . $filter );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, false, $filters, $serial );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				if ( ! isset( $data['values'] ) || ! is_array( $data['values'] ) ) {
					$data['values'] = array();
				}
				$aiwp_data = array( array( $dayorhour, $title ) );
				if ( 'today' == $from || 'yesterday' == $from ) {
					for ( $i = 0; $i < 24; $i++ ) {
						$fill_data[$i] = 0;
					}
					foreach ( $data['values'] as $row ) {
						if ( array_key_exists( (int) $row[0], $fill_data ) ) {
							$fill_data[(int) $row[0]] = round( $row[1], 2 ) * $factor;
						}
					}
					foreach ( $fill_data as $key => $value ) {
						$aiwp_data[] = array( $key . ':00', $value );
					}
				} else if ( '365daysAgo' == $from || '1095daysAgo' == $from ) {
					$yesterday = date( "Y-m-d", strtotime( "now" ) );
					$offset = absint( str_replace( 'daysAgo', '', (string) $from ) );
					$offset = $offset ? $offset : 365;
					$xdaysago = date( "Y-m-d", strtotime( "-" . $offset . " day" ) );
					$period = new DatePeriod( new DateTime( $xdaysago ), new DateInterval( 'P1M' ), new DateTime( $yesterday ) );
					foreach ( $period as $key => $value ) {
						$fill_data[$value->format( 'Ym' )] = 0;
					}
					foreach ( $data['values'] as $row ) {
						$key = $row[0] . $row[1];
						if ( array_key_exists( $key, $fill_data ) ) {
							$fill_data[$key] = round( $row[2], 2 ) * $factor;
						}
					}
					foreach ( $fill_data as $key => $value ) {
						/*
						 * translators:
						 * Example: 'F, Y' will become 'November, 2015'
						 * For details see: https://php.net/manual/en/function.date.php#refsect1-function.date-parameters
						 */
						$aiwp_data[] = array( date_i18n( __( 'F, Y', 'analytics-insights' ), strtotime( $key . '01' ) ), $value );
					}
				} else {
					$yesterday = date( "Y-m-d", strtotime( "now" ) );
					$offset = absint( str_replace( 'daysAgo', '', (string) $from ) );
					$offset = $offset ? $offset : 30;
					$xdaysago = date( "Y-m-d", strtotime( "-" . $offset . " day" ) );
					$period = new DatePeriod( new DateTime( $xdaysago ), new DateInterval( 'P1D' ), new DateTime( $yesterday ) );
					foreach ( $period as $key => $value ) {
						$fill_data[$value->format( 'Ymd' )] = 0;
					}
					foreach ( $data['values'] as $row ) {
						if ( array_key_exists( $row[0], $fill_data ) ) {
							$fill_data[$row[0]] = round( $row[2], 2 ) * $factor;
						}
					}
					foreach ( $fill_data as $key => $value ) {
						/*
						 * translators:
						 * Example: 'l, F j, Y' will become 'Thusday, November 17, 2015'
						 * For details see: https://php.net/manual/en/function.date.php#refsect1-function.date-parameters
						 */
						$aiwp_data[] = array( date_i18n( __( 'l, F j, Y', 'analytics-insights' ), strtotime( $key ) ), $value );
					}
				}
				return $aiwp_data;
			}

			/**
			 * Google Analytics 4 data for Bottom Stats (bottom stats on main report)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $filter
			 * @return array|int
			 */
			private function get_bottomstats_ga4( $projectId, $from, $to, $filter = '' ) {
				if ( $filter ) {
					$filters = array( array( 'ga:pagePath', 'EXACT', $filter, false ) );
					// @formatter:off
					$metrics = array(
						'ga:sessions',
						'ga:users',
						'ga:pageviews',
						'ga:BounceRate',
						'averageSessionDuration',
						'ga:pageviewsPerSession',
						'engagedSessions',
						'userEngagementDuration',
					);
					// @formatter:on
				} else {
					$filters = false;
					// @formatter:off
					$metrics = array(
						'ga:sessions',
						'ga:users',
						'ga:pageviews',
						'ga:BounceRate',
						'averageSessionDuration',
						'ga:pageviewsPerSession',
						'engagedSessions',
						'userEngagementDuration',
					);
					// @formatter:on
				}
				$sortby = false;
				$serial = 'qr30_' . $this->get_serial( $projectId . $from . $filter );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, false, $sortby, $filters, $serial );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				if ( empty( $data['values'] ) || ! isset( $data['values'][0] ) || ! is_array( $data['values'][0] ) ) {
					return array(
						number_format_i18n( 0 ),
						number_format_i18n( 0 ),
						number_format_i18n( 0 ),
						number_format_i18n( 0, 2 ) . '%',
						'00:00:00',
						number_format_i18n( 0, 2 ),
						number_format_i18n( 0 ),
						number_format_i18n( 0 ),
						'00:00:00',
					);
				}
				$aiwp_data = $data['values'][0];
				// i18n support
				$aiwp_data[0] = isset( $aiwp_data[0] ) ? number_format_i18n( $aiwp_data[0] ) : 0;
				$aiwp_data[1] = isset( $aiwp_data[1] ) ? number_format_i18n( $aiwp_data[1] ) : 0;
				$aiwp_data[2] = isset( $aiwp_data[2] ) ? number_format_i18n( $aiwp_data[2] ) : 0;
				$aiwp_data[3] = isset( $aiwp_data[3] ) ? number_format_i18n( $aiwp_data[3] * 100, 2 ) . '%' : '0%';
				$aiwp_data[4] = isset( $aiwp_data[4] ) ? AIWP_Tools::secondstohms( $aiwp_data[4] ) : '00:00:00';
				$aiwp_data[5] = isset( $aiwp_data[5] ) ? number_format_i18n( $aiwp_data[5], 2 ) : 0;
				$aiwp_data[6] = isset( $aiwp_data[6] ) ? number_format_i18n( $aiwp_data[6] ) : 0;
				$aiwp_data[7] = isset( $aiwp_data[7] ) ? AIWP_Tools::secondstohms( $aiwp_data[7] ) : '00:00:00';
				// Get Organic Searches
				$metrics = 'ga:sessions';
				$dimensions = 'ga:channelGrouping';
				$sortby = '-' . $metrics;
				if ( $filter ) {
					$filters = array( array( 'ga:pagePath', 'EXACT', $filter, false ) );
				} else {
					$filters = false;
				}
				$serial = 'qr9_' . $this->get_serial( $projectId . $from . 'channelGrouping' . $filter . 'ga:sessions' );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, $sortby, $filters, $serial, 50 );
				$organic = 0;
				if ( isset( $data['values'] ) && !empty( $data['values'] ) ) {
					foreach ( $data['values'] as $row ) {
						if ( 'Organic Search' == $row[0] ) {
							$organic = number_format_i18n( $row[1] );
						}
					}
				}
				array_splice( $aiwp_data, 6, 0, $organic );
				return $aiwp_data;
			}

			/**
			 * Google Analytics 4 data for Table Charts (location reports)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $filter
			 * @return array|int
			 */
			private function get_locations_ga4( $projectId, $from, $to, $metric, $filter = '' ) {
				$metrics = 'ga:' . $metric;
				$title = __( "Countries", 'analytics-insights' );
				$dimensions = 'ga:country';
				$serial = 'qr7_' . $this->get_serial( $projectId . $from . $filter . $metric . $dimensions );
				$local_filter = '';
				if ( 'None' !== $this->aiwp->config->options['ga_target_geomap'] ) {
					$dimensions = array( 'ga:city', 'ga:region' );
					if ( 'None' !== $this->aiwp->config->options['ga_target_geomap'] ) {
						$local_filter = array( 'ga:country', 'EXACT', ( $this->aiwp->config->options['ga_target_geomap'] ), false );
						$title = __( "Cities from", 'analytics-insights' ) . ' ' . __( $this->aiwp->config->options['ga_target_geomap'] );
						$serial = 'qr7_' . $this->get_serial( $projectId . $from . $this->aiwp->config->options['ga_target_geomap'] . $filter . $metric );
					}
				}
				$sortby = '-' . $metrics;

				$filters = array();
				if ( $filter ) {
					$filters[] = array( 'ga:pagePath', 'EXACT', $filter, false );
				}
				if ( $local_filter ) {
					$filters[] = $local_filter;
				}
				if ( empty( $filters ) ) {
					$filters = false;
				}
				$limit = (int) apply_filters( 'aiwp_ga4_report_limit', 300 );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, $sortby, $filters, $serial, $limit );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				if ( ! isset( $data['values'] ) || ! is_array( $data['values'] ) ) {
					$data['values'] = array();
				}
				$aiwp_data = array( array( esc_html( $title ), esc_html( __( ucfirst( $metric ), 'analytics-insights' ) ) ) );
				foreach ( $data['values'] as $row ) {
					if ( isset( $row[2] ) ) {
						$aiwp_data[] = array( esc_html( $row[0] ) . ', ' . esc_html( $row[1] ), (int) $row[2] );
					} else {
						$aiwp_data[] = array( esc_html( $row[0] ), (int) $row[1] );
					}
				}
				return $aiwp_data;
			}

			/**
			 * Google Analytics 4 data for Table Charts (content pages)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $filter
			 * @return array|int
			 */
			private function get_contentpages_ga4( $projectId, $from, $to, $metric, $filter = '' ) {
				$metrics = 'ga:' . $metric;
				$dimensions = 'ga:pageTitle';
				$sortby = '-' . $metrics;
				if ( $filter ) {
					$filters[] = array( 'ga:pagePath', 'EXACT', $filter, false );
				} else {
					$filters = false;
				}
				$serial = 'qr4_' . $this->get_serial( $projectId . $from . $filter . $metric );
				$limit = (int) apply_filters( 'aiwp_ga4_report_limit', 300 );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, $sortby, $filters, $serial, $limit );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				if ( ! isset( $data['values'] ) || ! is_array( $data['values'] ) ) {
					$data['values'] = array();
				}
				$aiwp_data = array( array( esc_html( __( "Pages", 'analytics-insights' ) ), esc_html( __( ucfirst( $metric ), 'analytics-insights' ) ) ) );
				foreach ( $data['values'] as $row ) {
					$aiwp_data[] = array( esc_html( $row[0] ), (int) $row[1] );
				}
				return $aiwp_data;
			}

			/**
			 * Google Analytics 4 data for Org Charts (traffic channels, device categories)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $query
			 * @param
			 *            $filter
			 * @return array|int
			 */
			private function get_orgchart_data_ga4( $projectId, $from, $to, $query, $metric, $filter = '' ) {
				$metrics = 'ga:' . $metric;
				$dimensions = 'ga:' . $query;
				$sortby = '-' . $metrics;
				if ( $filter ) {
					$filters[] = array( 'ga:pagePath', 'EXACT', $filter, false );
				} else {
					$filters = false;
				}
				$serial = 'qr8_' . $this->get_serial( $projectId . $from . $query . $filter . $metric );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, $sortby, $filters, $serial, 30 );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				if ( ! isset( $data['values'] ) || ! is_array( $data['values'] ) ) {
					$data['values'] = array();
				}
				$org_total = isset( $data['totals'] ) ? (int) $data['totals'] : 0;
				$block = ( 'channelGrouping' == $query ) ? __( "Channels", 'analytics-insights' ) : __( "Devices", 'analytics-insights' );
				$lbl_style = 'color:#334155;font-size:11.5px;font-weight:500;line-height:1.3;';
				$val_style = 'color:#0f172a;font-size:15px;font-weight:700;margin-top:2px;';
				$root_node = '<div style="' . $lbl_style . '">' . esc_html( $block ) . '</div><div style="' . $val_style . '">' . $org_total . '</div>';
				$aiwp_data = array( array( $root_node, '' ) );
				foreach ( $data['values'] as $row ) {
					$shrink = explode( ' ', $row[0] );
					$clean_label = isset( $shrink[1] ) ? esc_html( $shrink[0] ) . '<br>' . esc_html( $shrink[1] ) : esc_html( $shrink[0] );
					if ( 'Unassigned' !== $shrink[0] && (int) $row[1] > 0 ) {
						$aiwp_data[] = array( '<div style="' . $lbl_style . '">' . $clean_label . '</div><div style="' . $val_style . '">' . (int) $row[1] . '</div>', $root_node );
					}
				}
				return $aiwp_data;
			}

			/**
			 * Google Analytics 4 data for Table Charts (referrers)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $filter
			 * @return array|int
			 */
			private function get_referrers_ga4( $projectId, $from, $to, $metric, $filter = '' ) {
				$metrics = 'ga:' . $metric;
				$dimensions = 'ga:source';
				$sortby = '-' . $metrics;
				if ( $filter ) {
					$filters[] = array( 'ga:pagePath', 'EXACT', $filter, false );
					$filters[] = array( 'ga:medium', 'EXACT', 'referral', false );
				} else {
					$filters[] = array( 'ga:medium', 'EXACT', 'referral', false );
				}
				$serial = 'qr5_' . $this->get_serial( $projectId . $from . $filter . $metric );
				$limit = (int) apply_filters( 'aiwp_ga4_report_limit', 300 );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, $sortby, $filters, $serial, $limit );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				if ( ! isset( $data['values'] ) || ! is_array( $data['values'] ) ) {
					$data['values'] = array();
				}
				$aiwp_data = array( array( esc_html( __( "Referrers", 'analytics-insights' ) ), esc_html( __( ucfirst( $metric ), 'analytics-insights' ) ) ) );
				foreach ( $data['values'] as $row ) {
					$aiwp_data[] = array( esc_html( $row[0] ), (int) $row[1] );
				}
				return $aiwp_data;
			}

			/**
			 * Google Analytics 4 data for Table Charts (searches)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $filter
			 * @return array|int
			 */
			private function get_searches_ga4( $projectId, $from, $to, $metric, $filter = '' ) {
				$metrics = 'ga:' . $metric;
				$dimensions = 'ga:source';
				$sortby = '-' . $metrics;
				if ( $filter ) {
					$filters[] = array( 'ga:pagePath', 'EXACT', $filter, false );
					$filters[] = array( 'ga:medium', 'EXACT', 'organic', false );
				} else {
					$filters[] = array( 'ga:medium', 'EXACT', 'organic', false );
				}
				$serial = 'qr6_' . $this->get_serial( $projectId . $from . $filter . $metric );
				$limit = (int) apply_filters( 'aiwp_ga4_report_limit', 300 );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, $sortby, $filters, $serial, $limit );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				if ( ! isset( $data['values'] ) || ! is_array( $data['values'] ) ) {
					$data['values'] = array();
				}
				$aiwp_data = array( array( esc_html( __( "Search Engines", 'analytics-insights' ) ), esc_html( __( ucfirst( $metric ), 'analytics-insights' ) ) ) );
				foreach ( $data['values'] as $row ) {
					$aiwp_data[] = array( esc_html( $row[0] ), (int) $row[1] );
				}
				return $aiwp_data;
			}

			/**
			 * Google Analytics 4 data for Pie Charts (traffic mediums, serach engines, languages, browsers, screen rsolutions, etc.)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $query
			 * @param
			 *            $filter
			 * @return array|int
			 */
			private function get_piechart_data_ga4( $projectId, $from, $to, $query, $metric, $filter = '' ) {
				$metrics = 'ga:' . $metric;
				$dimensions = 'ga:' . $query;
				$sortby = false;
				if ( 'source' == $query ) {
					$sortby = '-' . $metrics;
					if ( $filter ) {
						$filters[] = array( 'ga:pagePath', 'EXACT', $filter, false );
						$filters[] = array( 'ga:medium', 'EXACT', 'organic', false );
					} else {
						$filters[] = array( 'ga:medium', 'EXACT', 'organic', false );
					}
				} else {
					$sortby = '-' . $metrics;
					if ( $filter ) {
						$filters[] = array( 'ga:pagePath', 'EXACT', $filter, false );
						$filters[] = array( 'ga:' . $query, 'EXACT', '(not set)', true );
					} else {
						$filters[] = array( 'ga:' . $query, 'EXACT', '(not set)', true );
					}
				}

				$serial = 'qr10_' . $this->get_serial( $projectId . $from . $query . $filter . $metric );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, $sortby, $filters, $serial, 20 );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				if ( ! isset( $data['values'] ) || ! is_array( $data['values'] ) ) {
					$data['values'] = array();
				}
				$aiwp_data = array( array( __( "Type", 'analytics-insights' ), __( ucfirst( $metric ), 'analytics-insights' ) ) );
				$included = 0;
				foreach ( $data['values'] as $row ) {
					$aiwp_data[] = array( str_replace( "(none)", "direct", esc_html( $row[0] ) ), (int) $row[1] );
					$included += $row[1];
				}
				$totals = isset( $data['totals'] ) ? (int) $data['totals'] : 0;
				$others = $totals - $included;
				if ( $others > 0 ) {
					$aiwp_data[] = array( __( 'Other', 'analytics-insights' ), $others );
				}
				return $aiwp_data;
			}

			private function get_landingpage_dimension_ga4() {
				$dim = get_option( 'permalink_structure' ) ? 'landingPage' : 'landingPagePlusQueryString';
				return (string) apply_filters( 'aiwp_ga4_landingpage_dimension', $dim );
			}

			private function build_events_filter_ga4( $filter = '' ) {
				$events_or_group = array(
					'orGroup' => array(
						'expressions' => array(
							array(
								'filter' => array(
									'fieldName'    => 'eventName',
									'inListFilter' => array(
										'values'        => array( 'file_download', 'affiliate_click', 'email_click', 'tel_click' ),
										'caseSensitive' => true,
									),
								),
							),
							array(
								'andGroup' => array(
									'expressions' => array(
										array(
											'filter' => array(
												'fieldName'    => 'eventName',
												'stringFilter' => array(
													'matchType' => 'EXACT',
													'value'     => 'click',
												),
											),
										),
										array(
											'filter' => array(
												'fieldName'    => 'outbound',
												'stringFilter' => array(
													'matchType' => 'EXACT',
													'value'     => 'true',
												),
											),
										),
									),
								),
							),
						),
					),
				);
				if ( $filter ) {
					return array(
						'andGroup' => array(
							'expressions' => array(
								array(
									'filter' => array(
										'fieldName'    => 'pagePath',
										'stringFilter' => array(
											'matchType' => 'EXACT',
											'value'     => (string) $filter,
										),
									),
								),
								$events_or_group,
							),
						),
					);
				}
				return $events_or_group;
			}

			private function get_customdim_meta_ga4( $query ) {
				$map = array(
					'customdim_author'   => array( 'ga_author_dimindex', rtrim( __( "Authors:", 'analytics-insights' ), ':' ) ),
					'customdim_pubyear'  => array( 'ga_pubyear_dimindex', rtrim( __( "Publication Year:", 'analytics-insights' ), ':' ) ),
					'customdim_pubmonth' => array( 'ga_pubyearmonth_dimindex', rtrim( __( "Publication Month:", 'analytics-insights' ), ':' ) ),
					'customdim_category' => array( 'ga_category_dimindex', rtrim( __( "Categories:", 'analytics-insights' ), ':' ) ),
					'customdim_user'     => array( 'ga_user_dimindex', rtrim( __( "User Type:", 'analytics-insights' ), ':' ) ),
					'customdim_tag'      => array( 'ga_tag_dimindex', rtrim( __( "Tags:", 'analytics-insights' ), ':' ) ),
				);
				if ( ! isset( $map[ $query ] ) ) {
					return false;
				}
				$opt_key = $map[ $query ][0];
				$idx = isset( $this->aiwp->config->options[ $opt_key ] ) ? (int) $this->aiwp->config->options[ $opt_key ] : 0;
				return array(
					'option' => $opt_key,
					'label'  => $map[ $query ][1],
					'index'  => $idx,
				);
			}

			/**
			 * Google Analytics 4 data for Table Charts (landing pages)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $metric
			 * @param
			 *            $filter
			 * @return array|int
			 */
			private function get_landingpages_ga4( $projectId, $from, $to, $metric, $filter = '' ) {
				$metrics = 'ga:' . $metric;
				$dimensions = $this->get_landingpage_dimension_ga4();
				$sortby = '-' . $metrics;
				$filters = array( array( $dimensions, 'EXACT', '(not set)', true ) );
				$serial = 'qr11_' . $this->get_serial( $projectId . $from . $dimensions . $filter . $metric );
				$limit = (int) apply_filters( 'aiwp_ga4_report_limit', 300 );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, $sortby, $filters, $serial, $limit );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				if ( ! isset( $data['values'] ) || ! is_array( $data['values'] ) ) {
					$data['values'] = array();
				}
				$aiwp_data = array( array( esc_html( __( "Landing Pages", 'analytics-insights' ) ), esc_html( __( ucfirst( $metric ), 'analytics-insights' ) ) ) );
				$aggregated = array();
				foreach ( $data['values'] as $row ) {
					$raw_lp = isset( $row[0] ) ? trim( (string) $row[0] ) : '';
					if ( '(not set)' === $raw_lp ) {
						continue;
					}
					$lp = ( '' === $raw_lp ) ? '/' : $raw_lp;
					$cnt = isset( $row[1] ) ? (int) $row[1] : 0;
					if ( ! isset( $aggregated[ $lp ] ) ) {
						$aggregated[ $lp ] = 0;
					}
					$aggregated[ $lp ] += $cnt;
				}
				if ( ! empty( $aggregated ) ) {
					arsort( $aggregated );
					foreach ( $aggregated as $lp_path => $lp_cnt ) {
						$aiwp_data[] = array( esc_html( $lp_path ), (int) $lp_cnt );
					}
				}
				return $aiwp_data;
			}

			/**
			 * Google Analytics 4 data for Org Charts (events & clicks summary)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $filter
			 * @return array|int
			 */
			private function get_eventssummary_ga4( $projectId, $from, $to, $filter = '' ) {
				$filters = $this->build_events_filter_ga4( $filter );
				$serial = 'qr12b_' . $this->get_serial( $projectId . $from . 'eventssummary' . $filter );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, 'eventCount', array( 'eventName', 'outbound' ), '-eventCount', $filters, $serial, 50 );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				$rows = ( isset( $data['values'] ) && is_array( $data['values'] ) ) ? $data['values'] : array();
				$downloads = 0;
				$outbound = 0;
				$affiliates = 0;
				$telemail = 0;
				foreach ( $rows as $row ) {
					$ev_name = isset( $row[0] ) ? (string) $row[0] : '';
					$is_out = isset( $row[1] ) ? strtolower( trim( (string) $row[1] ) ) : '';
					$cnt = isset( $row[2] ) ? (int) $row[2] : 0;
					if ( 'file_download' === $ev_name ) {
						$downloads += $cnt;
					} else if ( 'affiliate_click' === $ev_name ) {
						$affiliates += $cnt;
					} else if ( 'email_click' === $ev_name || 'tel_click' === $ev_name ) {
						$telemail += $cnt;
					} else if ( 'click' === $ev_name && 'true' === $is_out ) {
						$outbound += $cnt;
					}
				}
				$org_total = $downloads + $outbound + $affiliates + $telemail;
				$lbl_style = 'color:#334155;font-size:11.5px;font-weight:500;line-height:1.3;';
				$val_style = 'color:#0f172a;font-size:15px;font-weight:700;margin-top:2px;';
				$root_html = '<div style="' . $lbl_style . '">' . esc_html__( "Events", 'analytics-insights' ) . '</div><div style="' . $val_style . '">' . (int) $org_total . '</div>';
				$aiwp_data = array(
					array(
						array(
							'v' => 'all',
							'f' => $root_html,
						),
						'',
					),
				);
				if ( $org_total > 0 ) {
					$branches = array();
					if ( $downloads > 0 ) {
						$branches[] = array( 'key' => 'downloads', 'label' => __( "Downloads", 'analytics-insights' ), 'count' => $downloads );
					}
					if ( $outbound > 0 ) {
						$branches[] = array( 'key' => 'outbound', 'label' => __( "Outbound", 'analytics-insights' ), 'count' => $outbound );
					}
					if ( $affiliates > 0 ) {
						$branches[] = array( 'key' => 'affiliates', 'label' => __( "Affiliates", 'analytics-insights' ), 'count' => $affiliates );
					}
					if ( $telemail > 0 ) {
						$branches[] = array( 'key' => 'telemail', 'label' => __( "Tel / Email", 'analytics-insights' ), 'count' => $telemail );
					}
					usort( $branches, array( __CLASS__, 'compare_event_counts_desc' ) );
					foreach ( $branches as $branch ) {
						$branch_html = '<div style="' . $lbl_style . '">' . esc_html( $branch['label'] ) . '</div><div style="' . $val_style . '">' . (int) $branch['count'] . '</div>';
						$aiwp_data[] = array(
							array(
								'v' => $branch['key'],
								'f' => $branch_html,
							),
							'all',
						);
					}
				}
				return $aiwp_data;
			}

			/**
			 * Google Analytics 4 data for Table Charts (events & clicks breakdown)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $filter
			 * @return array|int
			 */
			private static function compare_event_counts_desc( $a, $b ) {
				if ( $a['count'] === $b['count'] ) {
					return 0;
				}
				return ( $a['count'] < $b['count'] ) ? 1 : -1;
			}

			private function get_events_ga4( $projectId, $from, $to, $filter = '' ) {
				$filters = $this->build_events_filter_ga4( $filter );
				$serial = 'qr13b_' . $this->get_serial( $projectId . $from . 'events' . $filter );
				$limit = (int) apply_filters( 'aiwp_ga4_report_limit', 300 );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, 'eventCount', array( 'eventName', 'linkUrl', 'fileName', 'outbound' ), '-eventCount', $filters, $serial, $limit );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				$rows = ( isset( $data['values'] ) && is_array( $data['values'] ) ) ? $data['values'] : array();
				$aiwp_data = array( array( esc_html( __( "Events", 'analytics-insights' ) ), esc_html( __( "Clicks", 'analytics-insights' ) ) ) );
				$aggregated = array();
				foreach ( $rows as $row ) {
					$ev_name = isset( $row[0] ) ? (string) $row[0] : '';
					$link_url = isset( $row[1] ) ? trim( (string) $row[1] ) : '';
					$file_name = isset( $row[2] ) ? trim( (string) $row[2] ) : '';
					$is_out = isset( $row[3] ) ? strtolower( trim( (string) $row[3] ) ) : '';
					$cnt = isset( $row[4] ) ? (int) $row[4] : 0;
					if ( $cnt <= 0 ) {
						continue;
					}
					if ( 'file_download' === $ev_name ) {
						$cat_key = 'downloads';
						$type_label = __( "Download", 'analytics-insights' );
						$target = ( '' !== $file_name && '(not set)' !== $file_name ) ? $file_name : $link_url;
					} else if ( 'affiliate_click' === $ev_name ) {
						$cat_key = 'affiliates';
						$type_label = __( "Affiliate", 'analytics-insights' );
						$target = $link_url;
					} else if ( 'email_click' === $ev_name ) {
						$cat_key = 'telemail';
						$type_label = __( "Email", 'analytics-insights' );
						$target = preg_replace( '/^mailto:/i', '', $link_url );
					} else if ( 'tel_click' === $ev_name ) {
						$cat_key = 'telemail';
						$type_label = __( "Telephone", 'analytics-insights' );
						$target = preg_replace( '/^tel:/i', '', $link_url );
					} else if ( 'click' === $ev_name && 'true' === $is_out ) {
						$cat_key = 'outbound';
						$type_label = __( "Outbound", 'analytics-insights' );
						$target = $link_url;
					} else {
						continue;
					}
					if ( '' === $target ) {
						$target = '(not set)';
					}
					$agg_key = $ev_name . '|' . $target;
					if ( ! isset( $aggregated[ $agg_key ] ) ) {
						$aggregated[ $agg_key ] = array(
							'v'     => str_replace( array( '<', '>' ), '', $target ),
							'f'     => '<strong>' . esc_html( $type_label ) . ':</strong> ' . esc_html( $target ),
							'cat'   => $cat_key,
							'count' => 0,
						);
					}
					$aggregated[ $agg_key ]['count'] += $cnt;
				}
				if ( ! empty( $aggregated ) ) {
					uasort( $aggregated, array( __CLASS__, 'compare_event_counts_desc' ) );
					foreach ( $aggregated as $item ) {
						$aiwp_data[] = array(
							array(
								'v' => $item['v'],
								'f' => $item['f'],
							),
							(int) $item['count'],
							$item['cat'],
						);
					}
				}
				return $aiwp_data;
			}

			/**
			 * Google Analytics 4 data for Custom Definitions Table Charts (aiwp_dim_x as configured in settings)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @param
			 *            $query
			 * @param
			 *            $metric
			 * @param
			 *            $filter
			 * @return array|int
			 */
			private function get_customdim_ga4( $projectId, $from, $to, $query, $metric, $filter = '' ) {
				$meta = $this->get_customdim_meta_ga4( $query );
				if ( ! $meta ) {
					return 627;
				}
				if ( 'pageviews' === $metric ) {
					$metric = 'sessions';
				}
				$aiwp_data = array( array( esc_html( $meta['label'] ), esc_html( __( ucfirst( $metric ), 'analytics-insights' ) ) ) );
				if ( $meta['index'] < 1 || $meta['index'] > 20 ) {
					return $aiwp_data;
				}
				$metrics = 'ga:' . $metric;
				$dimensions = 'customEvent:aiwp_dim_' . $meta['index'];
				$sortby = '-' . $metrics;
				$filters = $filter ? array( array( 'ga:pagePath', 'EXACT', $filter, false ) ) : array();
				$filters[] = array( $dimensions, 'EXACT', '(not set)', true );
				$serial = 'qr14_' . $this->get_serial( $projectId . $from . $dimensions . $filter . $metric );
				$limit = (int) apply_filters( 'aiwp_ga4_report_limit', 300 );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, $sortby, $filters, $serial, $limit, true );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				if ( isset( $data['values'] ) && is_array( $data['values'] ) ) {
					foreach ( $data['values'] as $row ) {
						$val = isset( $row[0] ) ? trim( (string) $row[0] ) : '';
						if ( '' === $val || '(not set)' === $val ) {
							continue;
						}
						$aiwp_data[] = array( esc_html( $val ), isset( $row[1] ) ? (int) $row[1] : 0 );
					}
				}
				return $aiwp_data;
			}

			/**
			 * Google Analytics 4 data for 404 Errors
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $from
			 * @param
			 *            $to
			 * @return array|int
			 */
			private function get_404errors_ga4( $projectId, $from, $to, $metric, $filter = "Page Not Found" ) {
				$metrics = 'ga:' . $metric;
				$dimensions = array( 'ga:pagePath', 'ga:fullReferrer', 'ga:pageTitle' );
				$sortby = '-' . $metrics;
				$filters[] = array( 'ga:pageTitle', 'CONTAINS', $filter, false );
				$serial = 'qr404_' . $this->get_serial( $projectId . $from . $filter . $metric );
				$limit = (int) apply_filters( 'aiwp_ga4_report_limit', 300 );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, $sortby, $filters, $serial, $limit );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				if ( ! isset( $data['values'] ) || ! is_array( $data['values'] ) ) {
					$data['values'] = array();
				}
				$aiwp_data = array( array( esc_html( __( "404 Errors", 'analytics-insights' ) ), esc_html( __( ucfirst( $metric ), 'analytics-insights' ) ) ) );
				foreach ( $data['values'] as $row ) {
					$path = esc_html( $row[0] );
					$source = esc_html( $row[1] );
					$aiwp_data[] = array( "<strong>" . __( "URI:", 'analytics-insights' ) . "</strong> " . $path . "<br><strong>" . __( "Source:", 'analytics-insights' ) . "</strong> " . $source, (int) $row[3] );
				}
				return $aiwp_data;
			}

			/**
			 * Google Analytics 4 data for Frontend Widget (chart data and totals)
			 *
			 * @param
			 *            $projectId
			 * @param
			 *            $period
			 * @param
			 *            $anonim
			 * @return array|int
			 */
			public function frontend_widget_stats_ga4( $projectId, $from, $anonim ) {
				$to = 'yesterday';
				$metrics = 'ga:sessions';
				$dimensions = array( 'ga:date', 'ga:dayOfWeekName' );
				$serial = 'qr2_' . $this->get_serial( $projectId . $from . $metrics );
				$data = $this->handle_corereports_ga4( $projectId, $from, $to, $metrics, $dimensions, false, false, $serial );
				if ( is_numeric( $data ) ) {
					return $data;
				}
				$values = ( isset( $data['values'] ) && is_array( $data['values'] ) ) ? $data['values'] : array();
				$aiwp_data = array( array( __( "Date", 'analytics-insights' ), __( "Sessions", 'analytics-insights' ) ) );
				$yesterday = date( "Y-m-d", strtotime( "now" ) );
				$offset = absint( str_replace( 'daysAgo', '', (string) $from ) );
				$offset = $offset ? $offset : 7;
				$xdaysago = date( "Y-m-d", strtotime( "-" . $offset . " day" ) );
				$period = new DatePeriod( new DateTime( $xdaysago ), new DateInterval( 'P1D' ), new DateTime( $yesterday ) );
				$fill_data = array();
				foreach ( $period as $value ) {
					$fill_data[ $value->format( 'Ymd' ) ] = 0;
				}
				foreach ( $values as $row ) {
					if ( isset( $row[0], $row[2] ) && array_key_exists( $row[0], $fill_data ) ) {
						$fill_data[ $row[0] ] = (int) $row[2];
					}
				}
				$max = 1;
				if ( $anonim && ! empty( $fill_data ) ) {
					$max_val = max( $fill_data );
					$max = ( $max_val > 0 ) ? $max_val : 1;
				}
				foreach ( $fill_data as $key => $val ) {
					$aiwp_data[] = array( date_i18n( __( 'l, F j, Y', 'analytics-insights' ), strtotime( $key ) ), ( $anonim ? round( $val * 100 / $max, 2 ) : (int) $val ) );
				}
				$totals = isset( $data['totals'] ) ? (float) $data['totals'] : 0;
				return array( $aiwp_data, $anonim ? 0 : number_format_i18n( $totals ) );
			}

			/**
			 * Google Analytics 4 data for Realtime component (the real-time report)
			 *
			 * @param
			 *            $projectId
			 * @return array|int
			 */
			private function get_realtime_ga4( $projectId ) {
				$projectIdArr = explode( '/dataStreams/', $projectId );
				$cleanProjectId = $projectIdArr[0];
				if ( ! preg_match( '/^properties\/[0-9]+$/', $cleanProjectId ) ) {
					return 626;
				}
				$quotauser = $this->get_serial( $this->quotauser . $cleanProjectId );
				$api_url = 'https://analyticsdata.googleapis.com/v1beta/' . $cleanProjectId . ':runRealtimeReport?quotaUser=' . $quotauser;
				$serial = 'qr_realtimecache_' . $this->get_serial( $cleanProjectId );
				$transient = AIWP_Tools::get_cache( $serial );

				if ( false === $transient ) {
					$api_error = $this->api_errors_handler();
					if ( $api_error ) {
						return $api_error;
					}
					$has_lock = AIWP_Tools::acquire_lock( 'rt_' . $serial, 15 );
					if ( ! $has_lock ) {
						$stale = AIWP_Tools::get_cache( $serial, 30 );
						if ( false !== $stale && is_array( $stale ) && isset( $stale[0], $stale[1] ) ) {
							$transient = $stale;
						}
					}
					if ( false === $transient ) {
						$token = (array) $this->aiwp->config->options['token'];
						if ( empty( $token['access_token'] ) ) {
							if ( $has_lock ) {
								AIWP_Tools::release_lock( 'rt_' . $serial );
							}
							return 624;
						}
						$headers = array(
							'Authorization' => 'Bearer ' . $token['access_token'],
							'Content-Type'  => 'application/json',
						);
						$rt_limit = isset( $this->aiwp->config->options['ga_realtime_pages'] )
							? max( 10, min( 200, (int) $this->aiwp->config->options['ga_realtime_pages'] ) )
							: 10;

						$page_request = array(
							'metrics'            => array( array( 'name' => 'activeUsers' ) ),
							'dimensions'         => array( array( 'name' => 'unifiedScreenName' ) ),
							'metricAggregations' => array( 'TOTAL' ),
							'limit'              => $rt_limit,
							'orderBys'           => array(
								array(
									'metric' => array( 'metricName' => 'activeUsers' ),
									'desc'   => true,
								),
							),
						);
						$response = wp_remote_post( $api_url, array( 'timeout' => 15, 'headers' => $headers, 'body' => wp_json_encode( $page_request ) ) );
						if ( is_wp_error( $response ) ) {
							if ( $has_lock ) {
								AIWP_Tools::release_lock( 'rt_' . $serial );
							}
							AIWP_Tools::set_error( $response, $this->get_timeouts() );
							return $response->get_error_code();
						}
						$page_data = json_decode( wp_remote_retrieve_body( $response ), true );
						if ( isset( $page_data['error'] ) ) {
							if ( $has_lock ) {
								AIWP_Tools::release_lock( 'rt_' . $serial );
							}
							return $this->record_ga4_error( $page_data['error'] );
						}

						$cat_request = array(
							'metrics'            => array( array( 'name' => 'activeUsers' ) ),
							'dimensions'         => array( array( 'name' => 'deviceCategory' ) ),
							'metricAggregations' => array( 'TOTAL' ),
						);
						$response = wp_remote_post( $api_url, array( 'timeout' => 15, 'headers' => $headers, 'body' => wp_json_encode( $cat_request ) ) );
						if ( $has_lock ) {
							AIWP_Tools::release_lock( 'rt_' . $serial );
						}
						if ( is_wp_error( $response ) ) {
							AIWP_Tools::set_error( $response, $this->get_timeouts() );
							return $response->get_error_code();
						}
						$cat_data = json_decode( wp_remote_retrieve_body( $response ), true );
						if ( isset( $cat_data['error'] ) ) {
							return $this->record_ga4_error( $cat_data['error'] );
						}

						$data = $page_data;
						$category = $cat_data;
						AIWP_Tools::set_cache( $serial, array( $data, $category ), 55 );
					} else {
						$data = $transient[0];
						$category = $transient[1];
					}
				} else {
					$data = $transient[0];
					$category = $transient[1];
				}

				$aiwp_data = array(
					'rows'     => array(),
					'category' => array(),
					'totals'   => 0,
				);
				if ( isset( $data['rows'] ) && is_array( $data['rows'] ) ) {
					foreach ( $data['rows'] as $row ) {
					$values = array();
					if ( isset( $row['dimensionValues'][0] ) ) {
						foreach ( $row['dimensionValues'] as $item ) {
							$values[] = $item['value'];
						}
					}
					if ( isset( $row['metricValues'][0] ) ) {
						foreach ( $row['metricValues'] as $item ) {
							$values[] = $item['value'];
						}
					}
						$aiwp_data['rows'][] = $values;
					}
				}
				if ( isset( $category['rows'] ) && is_array( $category['rows'] ) ) {
					foreach ( $category['rows'] as $row ) {
						$values = array();
						if ( isset( $row['dimensionValues'][0] ) ) {
							foreach ( $row['dimensionValues'] as $item ) {
								$values[] = $item['value'];
							}
						}
						if ( isset( $row['metricValues'][0] ) ) {
							foreach ( $row['metricValues'] as $item ) {
								$values[] = $item['value'];
							}
						}
						$aiwp_data['category'][] = $values;
					}
				}
				return $aiwp_data;
			}

			/**
			 * Handles ajax requests and calls the needed methods
			 * @param
			 * 		$projectId
			 * @param
			 * 		$query
			 * @param
			 * 		$from
			 * @param
			 * 		$to
			 * @param
			 * 		$filter
			 * @return number
			 */
			public function get( $projectId, $query, $from = false, $to = false, $filter = '', $metric = 'sessions' ) {
				if ( empty( $projectId ) || '' == $projectId || 'Disabled' == $projectId ) {
					wp_die( 626 );
				}
				if ( in_array( $query, array( 'sessions', 'users', 'organicSearches', 'visitBounceRate', 'pageviews', 'uniquePageviews' ) ) ) {
					return $this->get_areachart_data_ga4( $projectId, $from, $to, $query, $filter );
				}
				if ( 'bottomstats' == $query ) {
					return $this->get_bottomstats_ga4( $projectId, $from, $to, $filter );
				}
				if ( 'locations' == $query ) {
					return $this->get_locations_ga4( $projectId, $from, $to, $metric, $filter );
				}
				if ( 'contentpages' == $query ) {
					return $this->get_contentpages_ga4( $projectId, $from, $to, $metric, $filter );
				}
				if ( 'landingpages' == $query ) {
					return $this->get_landingpages_ga4( $projectId, $from, $to, $metric, $filter );
				}
				if ( 'eventssummary' == $query ) {
					return $this->get_eventssummary_ga4( $projectId, $from, $to, $filter );
				}
				if ( 'events' == $query ) {
					return $this->get_events_ga4( $projectId, $from, $to, $filter );
				}
				if ( in_array( $query, array( 'customdim_author', 'customdim_pubyear', 'customdim_pubmonth', 'customdim_category', 'customdim_user', 'customdim_tag' ), true ) ) {
					return $this->get_customdim_ga4( $projectId, $from, $to, $query, $metric, $filter );
				}
				if ( 'referrers' == $query ) {
					return $this->get_referrers_ga4( $projectId, $from, $to, $metric, $filter );
				}
				if ( 'searches' == $query ) {
					return $this->get_searches_ga4( $projectId, $from, $to, $metric, $filter );
				}
				if ( '404errors' == $query ) {
					$filter = $this->aiwp->config->options['pagetitle_404'];
					return $this->get_404errors_ga4( $projectId, $from, $to, $metric, $filter );
				}
				if ( 'realtime' == $query ) {
					return $this->get_realtime_ga4( $projectId );
				}
				if ( 'channelGrouping' == $query || 'deviceCategory' == $query ) {
					return $this->get_orgchart_data_ga4( $projectId, $from, $to, $query, $metric, $filter );
				}
				if ( in_array( $query, array( 'medium', 'visitorType', 'socialNetwork', 'source', 'browser', 'operatingSystem', 'screenResolution', 'mobileDeviceBranding' ) ) ) {
					return $this->get_piechart_data_ga4( $projectId, $from, $to, $query, $metric, $filter );
				}
				wp_die( 627 );
			}
		}
	}
