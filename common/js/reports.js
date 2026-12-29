/*-
 * Author: Alin Marcu 
 * Author URI: https://deconf.com 
 * Copyright 2013 Alin Marcu 
 * License: GPLv2 or later 
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

"use strict";

if (!Array.isArray) {
	Array.isArray = function(arg) {
		return Object.prototype.toString.call(arg) === '[object Array]';
	};
}

var aiwpChartsReady = false;
var aiwpChartsLoading = false;
var aiwpChartsBlocked = false;
var aiwpChartsQueue = [];
var aiwpMemCache = {};

function aiwpAllPackagesPresent() {
	return Boolean(
		typeof google !== 'undefined' &&
		google.visualization &&
		google.visualization.AreaChart &&
		google.visualization.PieChart &&
		google.visualization.Table &&
		google.visualization.OrgChart &&
		google.visualization.GeoChart &&
		google.visualization.Dashboard &&
		google.visualization.ControlWrapper &&
		google.visualization.ChartWrapper
	);
}

function aiwpFlushChartsQueue() {
	aiwpChartsReady = true;
	aiwpChartsLoading = false;
	while (aiwpChartsQueue.length) {
		(aiwpChartsQueue.shift())();
	}
}

function aiwpHandleChartsLoadError() {
	aiwpChartsLoading = false;
	aiwpChartsBlocked = true;
	aiwpChartsQueue = [];
	jQuery('[id^="aiwp-reports-"]').removeClass('aiwp-is-loading');
	jQuery('[id^="aiwp-status-"]').css({
		"margin-top": "3px",
		"padding-left": "5px",
		"height": "auto",
		"color": "#000",
		"border-left": "5px solid red"
	}).text(aiwpItemData.i18n[0]);
}

function aiwpInitGooglePackages() {
	if (aiwpAllPackagesPresent()) {
		aiwpFlushChartsQueue();
		return;
	}
	var loadOpts = {
		'packages': ['corechart', 'table', 'orgchart', 'geochart', 'controls']
	};
	if (aiwpItemData.mapsApiKey) {
		loadOpts.mapsApiKey = aiwpItemData.mapsApiKey;
	}
	try {
		var loadPromise = google.charts.load('current', loadOpts);
		if (loadPromise && typeof loadPromise.then === 'function') {
			loadPromise.then(aiwpFlushChartsQueue, function() {
				if (typeof google !== 'undefined' && google.visualization && google.visualization.AreaChart) {
					aiwpFlushChartsQueue();
				} else {
					aiwpHandleChartsLoadError();
				}
			});
		}
		google.charts.setOnLoadCallback(aiwpFlushChartsQueue);
	} catch (err) {
		try {
			if (typeof google !== 'undefined' && google.visualization && google.visualization.AreaChart) {
				aiwpFlushChartsQueue();
			} else if (typeof google !== 'undefined' && google.charts && typeof google.charts.setOnLoadCallback === 'function') {
				google.charts.setOnLoadCallback(aiwpFlushChartsQueue);
			} else {
				aiwpHandleChartsLoadError();
			}
		} catch (innerErr) {
			aiwpHandleChartsLoadError();
		}
	}
}

function aiwpFindExistingChartsScript(targetUrl) {
	var scripts = document.getElementsByTagName('script');
	for (var i = 0; i < scripts.length; i++) {
		var s = scripts[i].getAttribute('src') || scripts[i].src || '';
		if (s && (s.indexOf('gstatic.com/charts/loader.js') !== -1 || (targetUrl && s.indexOf(targetUrl) !== -1))) {
			return scripts[i];
		}
	}
	return null;
}

function aiwpEnsureGoogleCharts() {
	if (aiwpChartsReady || aiwpChartsLoading || aiwpChartsBlocked) {
		return;
	}
	if (aiwpAllPackagesPresent()) {
		aiwpFlushChartsQueue();
		return;
	}
	if (typeof google !== 'undefined' && google.charts) {
		aiwpChartsLoading = true;
		aiwpInitGooglePackages();
		return;
	}
	var loaderUrl = aiwpItemData.chartsLoaderUrl || 'https://www.gstatic.com/charts/loader.js';
	var existingScript = aiwpFindExistingChartsScript(loaderUrl);
	aiwpChartsLoading = true;

	if (existingScript) {
		var pollTicks = 0;
		var pollTimer = setInterval(function() {
			pollTicks++;
			if (aiwpChartsReady || aiwpChartsBlocked) {
				clearInterval(pollTimer);
				return;
			}
			if (typeof google !== 'undefined' && google.charts) {
				clearInterval(pollTimer);
				aiwpInitGooglePackages();
			} else if (pollTicks >= 100) {
				clearInterval(pollTimer);
				aiwpHandleChartsLoadError();
			}
		}, 100);
		if (existingScript.addEventListener) {
			existingScript.addEventListener('load', function() {
				clearInterval(pollTimer);
				if (typeof google !== 'undefined' && google.charts) {
					aiwpInitGooglePackages();
				}
			});
			existingScript.addEventListener('error', function() {
				clearInterval(pollTimer);
				aiwpHandleChartsLoadError();
			});
		}
		return;
	}

	var scriptEl = document.createElement('script');
	scriptEl.type = 'text/javascript';
	scriptEl.async = true;
	scriptEl.src = loaderUrl;
	scriptEl.onload = function() {
		if (typeof google !== 'undefined' && google.charts) {
			aiwpInitGooglePackages();
		} else {
			aiwpHandleChartsLoadError();
		}
	};
	scriptEl.onerror = aiwpHandleChartsLoadError;
	(document.head || document.getElementsByTagName('head')[0] || document.body).appendChild(scriptEl);
}

function aiwpWhenChartsReady(callback) {
	if (aiwpChartsReady) {
		callback();
		return;
	}
	if (aiwpChartsBlocked) {
		return;
	}
	aiwpChartsQueue.push(callback);
	aiwpEnsureGoogleCharts();
}

if (aiwpItemData.scope === 'admin-widgets') {
	aiwpEnsureGoogleCharts();
}

jQuery(AIWPReportLoad);

// Get the numeric ID
aiwpItemData.getID = function(item) {
	var rawId;
	if (aiwpItemData.scope == 'admin-item') {
		if (typeof item.id == "undefined") {
			return 0;
		}
		rawId = item.id.split('-')[1];
		return (rawId && /^\d+$/.test(rawId)) ? parseInt(rawId, 10) : 0;
	} else {
		if (typeof item.id == "undefined") {
			return 1;
		}
		rawId = item.id.split('-')[4];
		return (rawId && /^\d+$/.test(rawId)) ? parseInt(rawId, 10) : 1;
	}
};

// Get the selector
aiwpItemData.getSelector = function(scope) {
	if (scope == 'admin-item') {
		return 'a[id^="aiwp-"]';
	} else {
		return 'li[id^="wp-admin-bar-aiwp"] a';
	}
};

aiwpItemData.responsiveDialog = function() {};

jQuery.fn.extend({
	aiwpItemReport: function(itemId) {
		if (aiwpItemData.scope != 'admin-widgets' && typeof this.data('aiwpOpenModal') === 'function') {
			this.data('aiwpOpenModal')();
			return this;
		}
		var postData, tools, template, reports, refresh, init, swmetric, slug = "-" + itemId;

		tools = {
			setCookie: function(name, value) {
				var expires, dateItem = new Date();

				if (aiwpItemData.scope == 'admin-widgets') {
					name = "aiwp_wg_" + name;
				} else {
					name = "aiwp_ir_" + name;
				}
				dateItem.setTime(dateItem.getTime() + (24 * 60 * 60 * 1000 * 365));
				expires = "expires=" + dateItem.toUTCString();
				var secAttr = (window.location.protocol === "https:") ? "; Secure" : "";
				document.cookie = name + "=" + encodeURIComponent(String(value)) + "; " + expires + "; path=/; SameSite=Lax" + secAttr;
			},
			getCookie: function(name) {
				var cookie, cookiesArray, div, i = 0;

				if (aiwpItemData.scope == 'admin-widgets') {
					name = "aiwp_wg_" + name + "=";
				} else {
					name = "aiwp_ir_" + name + "=";
				}
				cookiesArray = document.cookie.split(';');
				for (i = 0; i < cookiesArray.length; i++) {
					cookie = cookiesArray[i];
					while (cookie.charAt(0) == ' ')
						cookie = cookie.substring(1);
					if (cookie.indexOf(name) == 0) {
						try {
							return decodeURIComponent(cookie.substring(name.length, cookie.length));
						} catch (e) {
							return false;
						}
					}
				}
				return false;
			},
			escape: function(str) {
				return String(str === null || typeof str === 'undefined' ? '' : str)
					.replace(/&/g, '&amp;')
					.replace(/</g, '&lt;')
					.replace(/>/g, '&gt;')
					.replace(/"/g, '&quot;')
					.replace(/'/g, '&#39;');
			},
			isNumeric: function(string) {
				return !isNaN(parseFloat(string)) && isFinite(string);
			},

			getNowSec: function() {
				return Math.floor((new Date()).getTime() / 1000);
			},

			getTimeshift: function(projectId) {
				if (projectId && aiwpItemData.viewTimeshifts && typeof aiwpItemData.viewTimeshifts[projectId] === 'number') {
					return aiwpItemData.viewTimeshifts[projectId];
				}
				return parseInt(aiwpItemData.timeshift, 10) || 0;
			},

			computeReportTtl: function(from, projectId, hasPartialEmpty) {
				var ga4Local = tools.getNowSec() + tools.getTimeshift(projectId);
				var ttl;
				if (from === 'today') {
					ttl = 3600 - (((ga4Local % 3600) + 3600) % 3600);
				} else {
					ttl = 86400 - (((ga4Local % 86400) + 86400) % 86400);
				}
				if (ttl < 30) {
					ttl = 30;
				}
				if (hasPartialEmpty && ttl > 300) {
					ttl = 300;
				}
				return ttl;
			},

			isZeroSubReport: function(sub) {
				if (!Array.isArray(sub)) {
					return sub == 621;
				}
				if (sub.length <= 1) {
					return true;
				}
				if (sub.length === 9 && !Array.isArray(sub[0])) {
					var s0 = parseFloat(String(sub[0]).replace(/[^0-9.-]/g, '')) || 0;
					var s2 = parseFloat(String(sub[2]).replace(/[^0-9.-]/g, '')) || 0;
					return (s0 === 0 && s2 === 0);
				}
				if (Array.isArray(sub[0])) {
					for (var r = 1; r < sub.length; r++) {
						if (!Array.isArray(sub[r]) || typeof sub[r][1] !== 'number') {
							return false;
						}
						if (sub[r][1] > 0) {
							return false;
						}
					}
					return true;
				}
				return false;
			},

			inspectCacheableResponse: function(response) {
				if (!Array.isArray(response) || !response.length) {
					return { ok: false, partialEmpty: false };
				}
				var hasValidArray = false;
				var hasZeroOrEmpty = false;
				for (var i = 0; i < response.length; i++) {
					if (Array.isArray(response[i])) {
						hasValidArray = true;
						if (tools.isZeroSubReport(response[i])) {
							hasZeroOrEmpty = true;
						}
					} else if (response[i] == 621) {
						hasZeroOrEmpty = true;
					} else {
						return { ok: false, partialEmpty: false };
					}
				}
				if (!hasValidArray) {
					return { ok: false, partialEmpty: false };
				}
				return { ok: true, partialEmpty: hasZeroOrEmpty };
			},

			buildCacheKey: function(projectId, from, to, fullQuery, metricUsed) {
				var scopeVer = aiwpItemData.cacheScope || 'v1';
				var viewPart;
				if (aiwpItemData.scope === 'admin-item') {
					viewPart = String(itemId);
				} else if (aiwpItemData.scope === 'front-item') {
					viewPart = String(aiwpItemData.filter || '');
				} else {
					viewPart = (projectId && projectId !== 'false') ? String(projectId) : 'default';
				}
				var metricPart = (String(fullQuery).indexOf(',bottomstats') !== -1 || String(fullQuery) === 'eventssummary,events') ? '-' : String(metricUsed || '');
				return 'aiwp_rc_3_' + scopeVer + '|' + aiwpItemData.scope + '|' + viewPart + '|' + String(from) + '|' + String(to) + '|' + String(fullQuery) + '|' + metricPart;
			},

			cacheGet: function(key) {
				var nowUtc = tools.getNowSec();
				var memHit = aiwpMemCache[key];
				if (memHit) {
					if (memHit.e > nowUtc && Array.isArray(memHit.d)) {
						return memHit.d;
					}
					delete aiwpMemCache[key];
				}
				try {
					if (window.sessionStorage) {
						var raw = window.sessionStorage.getItem(key);
						if (raw) {
							var parsed = JSON.parse(raw);
							if (parsed && parsed.e > nowUtc && Array.isArray(parsed.d)) {
								aiwpMemCache[key] = parsed;
								return parsed.d;
							}
							window.sessionStorage.removeItem(key);
						}
					}
				} catch (err) {}
				return null;
			},

			cacheSet: function(key, response, from, projectId) {
				var verdict = tools.inspectCacheableResponse(response);
				if (!verdict.ok) {
					return;
				}
				var nowUtc = tools.getNowSec();
				var ttl = tools.computeReportTtl(from, projectId, verdict.partialEmpty);
				var payload = {
					e: nowUtc + ttl,
					t: nowUtc,
					d: response
				};
				aiwpMemCache[key] = payload;
				try {
					if (window.sessionStorage) {
						var activePrefix = 'aiwp_rc_3_' + (aiwpItemData.cacheScope || 'v1') + '|';
						var toRemove = [];
						var validEntries = [];
						var k, i, itemRaw, itemObj;
						for (i = 0; i < window.sessionStorage.length; i++) {
							k = window.sessionStorage.key(i);
							if (k && k.indexOf('aiwp_rc_') === 0 && k !== key) {
								if (k.indexOf(activePrefix) !== 0) {
									toRemove.push(k);
								} else {
									itemRaw = window.sessionStorage.getItem(k);
									itemObj = itemRaw ? JSON.parse(itemRaw) : null;
									if (!itemObj || !itemObj.e || itemObj.e <= nowUtc) {
										toRemove.push(k);
									} else {
										validEntries.push({ k: k, t: itemObj.t || 0 });
									}
								}
							}
						}
						for (i = 0; i < toRemove.length; i++) {
							window.sessionStorage.removeItem(toRemove[i]);
						}
						if (validEntries.length >= 25) {
							validEntries.sort(function(a, b) {
								return a.t - b.t;
							});
							while (validEntries.length >= 25) {
								window.sessionStorage.removeItem(validEntries.shift().k);
							}
						}
						window.sessionStorage.setItem(key, JSON.stringify(payload));
					}
				} catch (err) {}
			},
			tintColor: function(hex, weight) {
				var h = String(hex || '#1d7cf7').replace('#', '');
				if (h.length === 3) {
					h = h.charAt(0) + h.charAt(0) + h.charAt(1) + h.charAt(1) + h.charAt(2) + h.charAt(2);
				}
				if (h.length !== 6) {
					h = '1d7cf7';
				}
				var r = parseInt(h.substring(0, 2), 16),
					g = parseInt(h.substring(2, 4), 16),
					b = parseInt(h.substring(4, 6), 16);
				var mix = function(c) {
					var v = Math.round(c + (255 - c) * weight).toString(16);
					return v.length < 2 ? '0' + v : v;
				};
				return '#' + mix(r) + mix(g) + mix(b);
			},
			hexToRgba: function(hex, alpha) {
				var h = String(hex || '#1e73be').replace('#', '');
				if (h.length === 3) {
					h = h.charAt(0) + h.charAt(0) + h.charAt(1) + h.charAt(1) + h.charAt(2) + h.charAt(2);
				}
				if (h.length !== 6) {
					h = '1e73be';
				}
				var r = parseInt(h.substring(0, 2), 16),
					g = parseInt(h.substring(2, 4), 16),
					b = parseInt(h.substring(4, 6), 16);
				return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alpha + ')';
			},
			monotoneCubicPath: function(pts) {
				var n = pts.length, i, dx = [], dy = [], m = [], tangents = [], d = [];
				if (n < 2) {
					return null;
				}
				if (n === 2) {
					return 'M' + pts[0][0].toFixed(2) + ',' + pts[0][1].toFixed(2) + ' L' + pts[1][0].toFixed(2) + ',' + pts[1][1].toFixed(2);
				}
				for (i = 0; i < n - 1; i++) {
					var dxi = pts[i + 1][0] - pts[i][0];
					if (dxi <= 0) {
						return null;
					}
					var dyi = pts[i + 1][1] - pts[i][1];
					dx.push(dxi);
					dy.push(dyi);
					m.push(dyi / dxi);
				}
				tangents.push(m[0]);
				for (i = 1; i < n - 1; i++) {
					if (m[i - 1] * m[i] <= 0) {
						tangents.push(0);
					} else {
						var w1 = 2 * dx[i] + dx[i - 1],
							w2 = dx[i] + 2 * dx[i - 1];
						tangents.push((w1 + w2) / (w1 / m[i - 1] + w2 / m[i]));
					}
				}
				tangents.push(m[n - 2]);
				for (i = 0; i < n - 1; i++) {
					if (m[i] === 0) {
						tangents[i] = 0;
						tangents[i + 1] = 0;
					} else {
						var alpha = tangents[i] / m[i],
							beta = tangents[i + 1] / m[i],
							s = alpha * alpha + beta * beta;
						if (s > 9) {
							var tau = 3 / Math.sqrt(s);
							tangents[i] = tau * alpha * m[i];
							tangents[i + 1] = tau * beta * m[i];
						}
					}
				}
				d.push('M' + pts[0][0].toFixed(2) + ',' + pts[0][1].toFixed(2));
				for (i = 0; i < n - 1; i++) {
					var h = dx[i] / 3;
					d.push(
						'C' + (pts[i][0] + h).toFixed(2) + ',' + (pts[i][1] + tangents[i] * h).toFixed(2) +
						' ' + (pts[i + 1][0] - h).toFixed(2) + ',' + (pts[i + 1][1] - tangents[i + 1] * h).toFixed(2) +
						' ' + pts[i + 1][0].toFixed(2) + ',' + pts[i + 1][1].toFixed(2)
					);
				}
				return d.join(' ');
			},
			enhanceAreaChart: function(containerId, mainColor) {
				var container = document.getElementById(containerId);
				if (!container) {
					return;
				}
				var svg = container.getElementsByTagName('svg')[0];
				if (!svg) {
					return;
				}
				var ns = 'http://www.w3.org/2000/svg';
				var defs = svg.getElementsByTagName('defs')[0];
				if (!defs) {
					defs = document.createElementNS(ns, 'defs');
					svg.insertBefore(defs, svg.firstChild);
				}
				var gradId = 'aiwp-grad-' + containerId;
				var existingGrad = document.getElementById(gradId);
				if (existingGrad && existingGrad.parentNode) {
					existingGrad.parentNode.removeChild(existingGrad);
				}
				var grad = document.createElementNS(ns, 'linearGradient');
				grad.setAttribute('id', gradId);
				grad.setAttribute('x1', '0%');
				grad.setAttribute('y1', '0%');
				grad.setAttribute('x2', '0%');
				grad.setAttribute('y2', '100%');

				var stops = [
					{ offset: '0%', opacity: '0.60' },
					{ offset: '45%', opacity: '0.30' },
					{ offset: '82%', opacity: '0.15' },
					{ offset: '100%', opacity: '0.05' }
				];
				
				for (var s = 0; s < stops.length; s++) {
					var st = document.createElementNS(ns, 'stop');
					st.setAttribute('offset', stops[s].offset);
					st.setAttribute('stop-color', mainColor);
					st.setAttribute('stop-opacity', stops[s].opacity);
					grad.appendChild(st);
				}
				defs.appendChild(grad);

				var plotGroup = svg.querySelector ? (svg.querySelector('g[clip-path]') || svg) : svg;
				var paths = plotGroup.getElementsByTagName('path');
				var areaPath = null, strokePath = null;
				for (var p = 0; p < paths.length; p++) {
					var fillAttr = paths[p].getAttribute('fill');
					var strokeAttr = paths[p].getAttribute('stroke');
					var sw = parseFloat(paths[p].getAttribute('stroke-width') || '0');
					if (strokeAttr === 'none' && fillAttr && fillAttr !== 'none' && fillAttr !== 'transparent') {
						areaPath = paths[p];
					} else if (fillAttr === 'none' && strokeAttr && strokeAttr !== 'none' && sw >= 1.5) {
						strokePath = paths[p];
					}
				}
				if (areaPath) {
					areaPath.setAttribute('fill', 'url(#' + gradId + ')');
					areaPath.setAttribute('fill-opacity', '1');
				}
				if (strokePath && strokePath.getAttribute('data-aiwp-smooth') !== '1') {
					var rawD = (strokePath.getAttribute('d') || '').replace(/^\s+|\s+$/g, '');
					if (/^M[-0-9.,\sL]+$/.test(rawD) && rawD.split('M').length === 2) {
						var nums = rawD.match(/-?\d+(?:\.\d+)?/g);
						if (nums && nums.length >= 6 && nums.length % 2 === 0) {
							var pts = [];
							for (var k = 0; k < nums.length; k += 2) {
								pts.push([parseFloat(nums[k]), parseFloat(nums[k + 1])]);
							}
							var smoothTop = tools.monotoneCubicPath(pts);
							if (smoothTop) {
								strokePath.setAttribute('d', smoothTop);
								strokePath.setAttribute('stroke-linecap', 'round');
								strokePath.setAttribute('stroke-linejoin', 'round');
								strokePath.setAttribute('data-aiwp-smooth', '1');
								if (areaPath) {
									var areaNums = (areaPath.getAttribute('d') || '').match(/-?\d+(?:\.\d+)?/g);
									if (areaNums && areaNums.length >= 6) {
										var yBase = -Infinity;
										for (var ay = 1; ay < areaNums.length; ay += 2) {
											var yv = parseFloat(areaNums[ay]);
											if (yv > yBase) {
												yBase = yv;
											}
										}
										if (isFinite(yBase)) {
											var closedArea = smoothTop +
												' L' + pts[pts.length - 1][0].toFixed(2) + ',' + yBase.toFixed(2) +
												' L' + pts[0][0].toFixed(2) + ',' + yBase.toFixed(2) + ' Z';
											areaPath.setAttribute('d', closedArea);
										}
									}
								}
							}
						}
					}
				}
			}
		};

		template = {

			addOptions: function(id, list) {
				var defaultMetric, defaultDimension, defaultView, defaultCustomDim, output = [];
				var fallbackCustomDim = aiwpItemData.defaultCustomDim || 'customdim_author';
				defaultCustomDim = tools.getCookie('default_customdim');
				if (!defaultCustomDim || (aiwpItemData.customDimList && !aiwpItemData.customDimList[defaultCustomDim])) {
					defaultCustomDim = fallbackCustomDim;
				}

				if (!tools.getCookie('default_metric') || !tools.getCookie('default_dimension') || !tools.getCookie('default_swmetric')) {
					defaultMetric = 'sessions';
					defaultDimension = '30daysAgo';
					if (aiwpItemData.scope == 'front-item' || aiwpItemData.scope == 'admin-item') {
						swmetric = 'pageviews';
					} else {
						swmetric = 'sessions';
					}
					tools.setCookie('default_metric', defaultMetric);
					tools.setCookie('default_dimension', defaultDimension);
					tools.setCookie('default_swmetric', swmetric);
				} else {
					defaultMetric = tools.getCookie('default_metric');
					defaultDimension = tools.getCookie('default_dimension');
					defaultView = tools.getCookie('default_view');
					swmetric = tools.getCookie('default_swmetric');
					if (jQuery.inArray(swmetric, ['sessions', 'users', 'pageviews']) === -1) {
						swmetric = (aiwpItemData.scope == 'front-item' || aiwpItemData.scope == 'admin-item') ? 'pageviews' : 'sessions';
					}
				}

				if (list == false) {
					var useDash = (aiwpItemData.hasDashicons !== false);
					if (aiwpItemData.scope == 'front-item' || aiwpItemData.scope == 'admin-item') {
						output = ''; // Remove Sessions metric selection on item reports
					} else if (useDash) {
						output = '<span id="aiwp-swmetric-sessions' + slug + '" data-metric="sessions" title="' + tools.escape(aiwpItemData.i18n[5]) + '" class="dashicons dashicons-clock" style="font-size:22px;padding:4px;"></span>';
					} else {
						output = '<span id="aiwp-swmetric-sessions' + slug + '" data-metric="sessions" title="' + tools.escape(aiwpItemData.i18n[5]) + '" class="aiwp-swmetric-txt">S</span>';
					}

					if (useDash) {
						output += '<span id="aiwp-swmetric-users' + slug + '" data-metric="users" title="' + tools.escape(aiwpItemData.i18n[6]) + '" class="dashicons dashicons-admin-users" style="font-size:22px;padding:4px;"></span>';
						output += '<span id="aiwp-swmetric-pageviews' + slug + '" data-metric="pageviews" title="' + tools.escape(aiwpItemData.i18n[7]) + '" class="dashicons dashicons-admin-page" style="font-size:22px;padding:4px;"></span>';
					} else {
						output += '<span id="aiwp-swmetric-users' + slug + '" data-metric="users" title="' + tools.escape(aiwpItemData.i18n[6]) + '" class="aiwp-swmetric-txt">U</span>';
						output += '<span id="aiwp-swmetric-pageviews' + slug + '" data-metric="pageviews" title="' + tools.escape(aiwpItemData.i18n[7]) + '" class="aiwp-swmetric-txt">PV</span>';
					}

					jQuery(id).html(output);

					jQuery('#aiwp-swmetric-' + swmetric + slug).css("color", "#008ec2");
				} else {
					jQuery.each(list, function(key, value) {
						var safeKey = tools.escape(String(key));
						var safeVal = tools.escape(String(value));
						if (key == defaultMetric || key == defaultDimension || key == defaultView || key == defaultCustomDim) {
							output.push('<option value="' + safeKey + '" selected="selected">' + safeVal + '</option>');
						} else {
							output.push('<option value="' + safeKey + '">' + safeVal + '</option>');
						}
					});
					jQuery(id).html(output.join(''));
				}
			},

			init: function() {
				var tpl;

				if (!jQuery('#aiwp-window' + slug).length) {
					return;
				}

				if (jQuery('#aiwp-window' + slug).html().length) { // add main template once
					return;
				}

				tpl = '<div id="aiwp-container' + slug + '">';
				tpl += '<div class="aiwp-toolbar">';
				if (aiwpItemData.viewList != false) {
					tpl += '<select id="aiwp-sel-view' + slug + '"></select>';
				}
				tpl += '<select id="aiwp-sel-period' + slug + '"></select>';
				tpl += '<select id="aiwp-sel-report' + slug + '"></select>';
				if (aiwpItemData.customDimList) {
					tpl += '<select id="aiwp-sel-customdim' + slug + '" style="display:none;"></select>';
				}
				tpl += '<div id="aiwp-sel-metric' + slug + '" class="aiwp-metric-group" style="display:none;"></div>';
				tpl += '</div>';
				tpl += '<div id="aiwp-status' + slug + '"></div>';
				tpl += '<div id="aiwp-reports' + slug + '"></div>';
				tpl += '<div style="text-align:right;width:100%;font-size:0.8em;clear:both;margin-right:5px;margin-top:10px;">';
				tpl += aiwpItemData.i18n[14];
				tpl += ' <a href="https://deconf.com/analytics-insights-google-analytics-dashboard-wordpress/?utm_source=aiwp_report&utm_medium=link&utm_content=backend-reports-widget&utm_campaign=aiwp" rel="nofollow" style="text-decoration:none;font-size:1em;">Analytics Insights</a>&nbsp;';
				tpl += '</div>';
				tpl += '</div>',

					jQuery('#aiwp-window' + slug).append(tpl);

				jQuery("#aiwp-reports" + slug).css({
					"background-color": "#FFFFFF",
					"height": "auto",
					"margin-top": "0",
					"padding-top": "0",
					"padding-bottom": "0",
					"color": "#3c434a",
					"text-align": "inherit"
				});

				template.addOptions('#aiwp-sel-view' + slug, aiwpItemData.viewList);
				template.addOptions('#aiwp-sel-period' + slug, aiwpItemData.dateList);
				template.addOptions('#aiwp-sel-report' + slug, aiwpItemData.reportList);
				if (aiwpItemData.customDimList) {
					template.addOptions('#aiwp-sel-customdim' + slug, aiwpItemData.customDimList);
				}
				template.addOptions('#aiwp-sel-metric' + slug, false);
			}
		};

		reports = {
			oldViewPort: 0,
			requestId: 0,
			needsRedraw: false,
			orgChartTableChartData: '',
			activeEventCategory: 'all',
			tableChartData: '',
			orgChartPieChartsData: '',
			geoChartTableChartData: '',
			areaChartBottomStatsData: '',
			realtime: '',
			rtRuns: null,
			i18n: null,

			syncMetricSelector: function(hideGroup, hidePageviews) {
				if (hideGroup) {
					jQuery('#aiwp-sel-metric' + slug).hide();
					return;
				}
				if (hidePageviews) {
					jQuery('#aiwp-swmetric-pageviews' + slug).hide();
				} else {
					jQuery('#aiwp-swmetric-pageviews' + slug).show();
				}
				jQuery('#aiwp-sel-metric' + slug).show();
			},

			resetReportContainer: function() {
				jQuery('#aiwp-reports' + slug).removeClass('aiwp-is-loading').css({
					"background-color": "#FFFFFF",
					"height": "auto",
					"margin-top": "0",
					"padding-top": "0",
					"padding-bottom": "0",
					"color": "#3c434a",
					"text-align": "inherit"
				}).show();
			},

			buildLayoutMarkup: function(layoutType) {
				var tpl = '';
				if (layoutType === 'realtime') {
					var rtDeskIco = (aiwpItemData.hasDashicons !== false) ? '<span class="dashicons dashicons-desktop"></span> ' : '';
					var rtMobIco  = (aiwpItemData.hasDashicons !== false) ? '<span class="dashicons dashicons-smartphone"></span> ' : '';
					var rtTabIco  = (aiwpItemData.hasDashicons !== false) ? '<span class="dashicons dashicons-tablet"></span> ' : '';
					tpl += '<div id="aiwp-realtime' + slug + '">';
					tpl += '<div class="aiwp-rt-box aiwp-rt-loading">';
					tpl += '<div class="aiwp-rt-title"><span class="aiwp-rt-badge"><span class="aiwp-rt-dot"></span>' + reports.i18n[15] + '</span></div>';
					tpl += '<div class="aiwp-tdo-left-ga4">';
					tpl += '<div class="aiwp-online-ga4 aiwp-rt-skeleton-val" id="aiwp-online-ga4">&nbsp;</div>';
					tpl += '</div>';
					tpl += '<div class="aiwp-tdo-right-ga4" id="aiwp-tdo-right-ga4">';
					tpl += '<div class="aiwp-bigtext-ga4"><div class="aiwp-bleft-ga4">' + rtDeskIco + reports.i18n[12] + '</div><div class="aiwp-bright-ga4 aiwp-skeleton-val">&nbsp;</div></div>';
					tpl += '<div class="aiwp-bigtext-ga4"><div class="aiwp-bleft-ga4">' + rtMobIco + reports.i18n[13] + '</div><div class="aiwp-bright-ga4 aiwp-skeleton-val">&nbsp;</div></div>';
					tpl += '<div class="aiwp-bigtext-ga4"><div class="aiwp-bleft-ga4">' + rtTabIco + reports.i18n[14] + '</div><div class="aiwp-bright-ga4 aiwp-skeleton-val">&nbsp;</div></div>';
					tpl += '</div>';
					tpl += '</div>';
					tpl += '<div><div id="aiwp-pages" class="aiwp-pages"></div></div>';
					tpl += '</div>';
				} else if (layoutType === 'orgChartPieCharts') {
					tpl += '<div id="aiwp-orgchartpiecharts' + slug + '">';
					tpl += '<div id="aiwp-orgchart' + slug + '"></div>';
					tpl += '<div class="aiwp-floatwraper">';
					tpl += '<div id="aiwp-piechart-1' + slug + '" class="halfsize floatleft"></div>';
					tpl += '<div id="aiwp-piechart-2' + slug + '" class="halfsize floatright"></div>';
					tpl += '</div>';
					tpl += '<div class="aiwp-floatwraper">';
					tpl += '<div id="aiwp-piechart-3' + slug + '" class="halfsize floatleft"></div>';
					tpl += '<div id="aiwp-piechart-4' + slug + '" class="halfsize floatright"></div>';
					tpl += '</div>';
					tpl += '</div>';
				} else if (layoutType === 'geoChartTableChart') {
					tpl += '<div id="aiwp-geocharttablechart' + slug + '">';
					tpl += '<div id="aiwp-geochart' + slug + '"></div>';
					tpl += '<div id="aiwp-dashboard' + slug + '">';
					tpl += '<div id="aiwp-control' + slug + '"></div>';
					tpl += '<div id="aiwp-tablechart' + slug + '"></div>';
					tpl += '</div>';
					tpl += '</div>';
				} else if (layoutType === 'orgChartTableChart') {
					tpl += '<div id="aiwp-orgcharttablechart' + slug + '">';
					tpl += '<div id="aiwp-orgchart' + slug + '"></div>';
					tpl += '<div id="aiwp-dashboard' + slug + '">';
					tpl += '<div id="aiwp-control' + slug + '"></div>';
					tpl += '<div id="aiwp-tablechart' + slug + '"></div>';
					tpl += '</div>';
					tpl += '</div>';
				} else if (layoutType === 'tableChart') {
					tpl += '<div id="aiwp-404tablechart' + slug + '">';
					tpl += '<div id="aiwp-dashboard' + slug + '">';
					tpl += '<div id="aiwp-control' + slug + '"></div>';
					tpl += '<div id="aiwp-tablechart' + slug + '"></div>';
					tpl += '</div>';
					tpl += '</div>';
				} else {
					tpl += '<div id="aiwp-areachartbottomstats' + slug + '">';
					tpl += '<div id="aiwp-areachart' + slug + '"></div>';
					tpl += '<div id="aiwp-bottomstats' + slug + '">';
					tpl += '<div class="inside">';
					tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[5] + '</h3><p id="aiwpsessions' + slug + '" class="aiwp-skeleton-val">&nbsp;</p></div>';
					tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[6] + '</h3><p id="aiwpusers' + slug + '" class="aiwp-skeleton-val">&nbsp;</p></div>';
					tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[7] + '</h3><p id="aiwppageviews' + slug + '" class="aiwp-skeleton-val">&nbsp;</p></div>';
					tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[8] + '</h3><p id="aiwpbouncerate' + slug + '" class="aiwp-skeleton-val">&nbsp;</p></div>';
					tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[9] + '</h3><p id="aiwporganicsearch' + slug + '" class="aiwp-skeleton-val">&nbsp;</p></div>';
					tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[10] + '</h3><p id="aiwppagespervisit' + slug + '" class="aiwp-skeleton-val">&nbsp;</p></div>';
					tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[26] + '</h3><p id="aiwppagetime' + slug + '" class="aiwp-skeleton-val">&nbsp;</p></div>';
					tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[27] + '</h3><p id="aiwppageload' + slug + '" class="aiwp-skeleton-val">&nbsp;</p></div>';
					tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[28] + '</h3><p id="aiwpsessionduration' + slug + '" class="aiwp-skeleton-val">&nbsp;</p></div>';
					tpl += '</div>';
					tpl += '</div>';
					tpl += '</div>';
				}
				return tpl;
			},

			ensureLayout: function(layoutType, skipDimIfReady) {
				var wrapperMap = {
					'realtime': '#aiwp-realtime' + slug,
					'areaChartBottomStats': '#aiwp-areachartbottomstats' + slug,
					'orgChartPieCharts': '#aiwp-orgchartpiecharts' + slug,
					'geoChartTableChart': '#aiwp-geocharttablechart' + slug,
					'orgChartTableChart': '#aiwp-orgcharttablechart' + slug,
					'tableChart': '#aiwp-404tablechart' + slug
				};
				var wrapperSel = wrapperMap[layoutType] || wrapperMap.areaChartBottomStats;

				var isEventsQuery = Boolean(postData && postData.query === 'eventssummary,events');
				var isCustomDimQuery = Boolean(postData && String(postData.query).indexOf('customdim_') === 0);
				reports.syncMetricSelector(layoutType === 'realtime' || layoutType === 'areaChartBottomStats' || isEventsQuery, isCustomDimQuery);

				if (!jQuery(wrapperSel).length || jQuery(wrapperSel).find('.aiwp-has-error').length > 0) {
					reports.resetReportContainer();
					jQuery('#aiwp-reports' + slug).html(reports.buildLayoutMarkup(layoutType));
				} else if (!skipDimIfReady || !aiwpChartsReady) {
					jQuery('#aiwp-reports' + slug).addClass('aiwp-is-loading');
				}
			},

			getTitle: function(scope) {
				if (scope == 'admin-item') {
					return jQuery('#aiwp' + slug).attr("title");
				} else {
					if (typeof document.getElementsByTagName("title")[0] === "undefined") {
						return '';
					} else	{
						return document.getElementsByTagName("title")[0].textContent || document.getElementsByTagName("title")[0].innerText;
					}
				}
			},

			alertMessage: function(msg) {
				jQuery("#aiwp-status" + slug).css({
					"margin-top": "3px",
					"padding-left": "5px",
					"height": "auto",
					"color": "#000",
					"border-left": "5px solid red"
				});
				jQuery("#aiwp-status" + slug).text(msg);
			},

			areaChartBottomStats: function(response) {
				reports.areaChartBottomStatsData = response;
				jQuery('#aiwp-reports' + slug).removeClass('aiwp-is-loading');

				if (!jQuery('#aiwp-areachartbottomstats' + slug).length) {
					jQuery('#aiwp-reports' + slug).html(reports.buildLayoutMarkup('areaChartBottomStats'));
				}

				jQuery('#aiwp-areachart' + slug).removeAttr("style").removeClass("aiwp-has-error");
				jQuery('#aiwp-bottomstats' + slug).removeAttr("style").removeClass("aiwp-has-error");
				reports.syncMetricSelector(true, false);

				if (Array.isArray(response)) {
					if (!tools.isNumeric(response[0])) {
						if (Array.isArray(response[0])) {
							jQuery('#aiwp-reports' + slug).show();
							if (postData.query == 'visitBounceRate,bottomstats') {
								reports.drawAreaChart(response[0], true);
							} else {
								reports.drawAreaChart(response[0], false);
							}
						} else {
							reports.throwDebug(response[0]);
						}
					} else {
						jQuery('#aiwp-reports' + slug).show();
						reports.throwError('#aiwp-areachart' + slug, response[0], "125px");
					}
					if (!tools.isNumeric(response[1])) {
						if (Array.isArray(response[1])) {
							jQuery('#aiwp-reports' + slug).show();
							reports.drawBottomStats(response[1]);
						} else {
							reports.throwDebug(response[1]);
						}
					} else {
						jQuery('#aiwp-reports' + slug).show();
						reports.throwError('#aiwp-bottomstats' + slug, response[1], "40px");
					}
				} else {
					reports.throwDebug(response);
				}
			},

			orgChartPieCharts: function(response) {
				var i = 0;
				reports.orgChartPieChartsData = response;
				jQuery('#aiwp-reports' + slug).removeClass('aiwp-is-loading');

				if (!jQuery('#aiwp-orgchartpiecharts' + slug).length) {
					jQuery('#aiwp-reports' + slug).html(reports.buildLayoutMarkup('orgChartPieCharts'));
				}

				jQuery('#aiwp-orgchart' + slug).removeAttr("style").removeClass("aiwp-has-error");
				jQuery('#aiwp-piechart-1' + slug).removeAttr("style").removeClass("aiwp-has-error");
				jQuery('#aiwp-piechart-2' + slug).removeAttr("style").removeClass("aiwp-has-error");
				jQuery('#aiwp-piechart-3' + slug).removeAttr("style").removeClass("aiwp-has-error");
				jQuery('#aiwp-piechart-4' + slug).removeAttr("style").removeClass("aiwp-has-error");
				reports.syncMetricSelector(false, false);

				if (Array.isArray(response)) {
					if (!tools.isNumeric(response[0])) {
						if (Array.isArray(response[0])) {
							jQuery('#aiwp-reports' + slug).show();
							reports.drawOrgChart(response[0]);
						} else {
							reports.throwDebug(response[0]);
						}
					} else {
						jQuery('#aiwp-reports' + slug).show();
						reports.throwError('#aiwp-orgchart' + slug, response[0], "125px");
					}

					for (i = 1; i < response.length; i++) {
						if (!tools.isNumeric(response[i])) {
							if (Array.isArray(response[i])) {
								jQuery('#aiwp-reports' + slug).show();
								reports.drawPieChart('piechart-' + i, response[i], reports.i18n[i]);
							} else {
								reports.throwDebug(response[i]);
							}
						} else {
							jQuery('#aiwp-reports' + slug).show();
							reports.throwError('#aiwp-piechart-' + i + slug, response[i], "80px");
						}
					}
				} else {
					reports.throwDebug(response);
				}
			},

			geoChartTableChart: function(response) {
				reports.geoChartTableChartData = response;
				jQuery('#aiwp-reports' + slug).removeClass('aiwp-is-loading');

				if (!jQuery('#aiwp-geocharttablechart' + slug).length) {
					jQuery('#aiwp-reports' + slug).html(reports.buildLayoutMarkup('geoChartTableChart'));
				}

				jQuery('#aiwp-geochart' + slug).removeAttr("style").removeClass("aiwp-has-error");
				jQuery('#aiwp-tablechart' + slug).removeAttr("style").removeClass("aiwp-has-error");
				reports.syncMetricSelector(false, false);

				if (Array.isArray(response)) {
					if (!tools.isNumeric(response[0])) {
						if (Array.isArray(response[0])) {
							jQuery('#aiwp-reports' + slug).show();
							reports.drawGeoChart(response[0]);
							reports.drawTableChart(response[0]);
						} else {
							reports.throwDebug(response[0]);
						}
					} else {
						jQuery('#aiwp-reports' + slug).show();
						reports.throwError('#aiwp-geochart' + slug, response[0], "125px");
						reports.throwError('#aiwp-tablechart' + slug, response[0], "125px");
					}
				} else {
					reports.throwDebug(response);
				}
			},

			filterEventsTableData: function(tableData, categoryKey) {
				if (!Array.isArray(tableData) || tableData.length <= 1 || !categoryKey || categoryKey === 'all') {
					return tableData;
				}
				var filtered = [tableData[0]];
				for (var i = 1; i < tableData.length; i++) {
					if (Array.isArray(tableData[i]) && tableData[i][2] === categoryKey) {
						filtered.push(tableData[i]);
					}
				}
				return filtered;
			},

			orgChartTableChart: function(response) {
				var isEventsReport = Boolean(postData && postData.query === 'eventssummary,events');
				if (!isEventsReport) {
					reports.activeEventCategory = 'all';
				}
				reports.orgChartTableChartData = response;
				jQuery('#aiwp-reports' + slug).removeClass('aiwp-is-loading');

				if (!jQuery('#aiwp-orgcharttablechart' + slug).length) {
					jQuery('#aiwp-reports' + slug).html(reports.buildLayoutMarkup('orgChartTableChart'));
				}

				jQuery('#aiwp-orgchart' + slug).removeAttr("style").removeClass("aiwp-has-error");
				jQuery('#aiwp-tablechart' + slug).removeAttr("style").removeClass("aiwp-has-error");
				reports.syncMetricSelector(isEventsReport, false);

				if (Array.isArray(response)) {
					if (isEventsReport && reports.activeEventCategory !== 'all' && Array.isArray(response[0])) {
						var catExists = false;
						for (var cIdx = 1; cIdx < response[0].length; cIdx++) {
							var cNode = response[0][cIdx] && response[0][cIdx][0];
							var cVal = (cNode && typeof cNode === 'object' && cNode.v) ? cNode.v : cNode;
							if (cVal === reports.activeEventCategory) {
								catExists = true;
								break;
							}
						}
						if (!catExists) {
							reports.activeEventCategory = 'all';
						}
					}

					if (!tools.isNumeric(response[0])) {
						if (Array.isArray(response[0])) {
							jQuery('#aiwp-reports' + slug).show();
							reports.drawOrgChart(response[0], isEventsReport);
						} else {
							reports.throwDebug(response[0]);
						}
					} else {
						jQuery('#aiwp-reports' + slug).show();
						reports.throwError('#aiwp-orgchart' + slug, response[0], "125px");
					}

					if (!tools.isNumeric(response[1])) {
						if (Array.isArray(response[1])) {
							var tableRows = isEventsReport ? reports.filterEventsTableData(response[1], reports.activeEventCategory) : response[1];
							reports.drawTableChart(tableRows);
						} else {
							reports.throwDebug(response[1]);
						}
					} else {
						reports.throwError('#aiwp-tablechart' + slug, response[1], "125px");
					}
				} else {
					reports.throwDebug(response);
				}
			},

			tableChart: function(response) {
				reports.tableChartData = response;
				jQuery('#aiwp-reports' + slug).removeClass('aiwp-is-loading');

				if (!jQuery('#aiwp-404tablechart' + slug).length) {
					jQuery('#aiwp-reports' + slug).html(reports.buildLayoutMarkup('tableChart'));
				}

				jQuery('#aiwp-404tablechart' + slug).removeAttr("style").removeClass("aiwp-has-error");
				jQuery('#aiwp-tablechart' + slug).removeAttr("style").removeClass("aiwp-has-error");
				reports.syncMetricSelector(false, Boolean(postData && String(postData.query).indexOf('customdim_') === 0));

				if (Array.isArray(response)) {
					if (!tools.isNumeric(response[0])) {
						if (Array.isArray(response[0])) {
							jQuery('#aiwp-reports' + slug).show();
							reports.drawTableChart(response[0]);
						} else {
							reports.throwDebug(response[0]);
						}
					} else {
						jQuery('#aiwp-reports' + slug).show();
						reports.throwError('#aiwp-tablechart' + slug, response[0], "125px");
					}
				} else {
					reports.throwDebug(response);
				}
			},

			drawTableChart: function(data) {
				var chartData, options, chart, dashboard, control, wrapper;
				var isEmptyTable = (!Array.isArray(data) || data.length <= 1);

				if (isEmptyTable) {
					jQuery('#aiwp-control' + slug).empty().hide();
					jQuery('#aiwp-tablechart' + slug).empty();
					chartData = new google.visualization.DataTable();
					chartData.addColumn('string', (data && data[0] && data[0][0]) ? String(data[0][0]) : '');
					chartData.addColumn('number', (data && data[0] && data[0][1]) ? String(data[0][1]) : '');
					chartData.addRow(['', { v: 0, f: '' }]);
					chart = new google.visualization.Table(document.getElementById('aiwp-tablechart' + slug));
					chart.draw(chartData, {
						width: '100%',
						allowHtml: true,
						sort: 'disable',
						page: 'disable',
						cssClassNames: {
							tableRow: 'aiwp-table-empty-row',
							oddTableRow: 'aiwp-table-empty-row',
							hoverTableRow: 'aiwp-table-empty-row',
							selectedTableRow: 'aiwp-table-empty-row',
							tableCell: 'aiwp-table-empty-cell'
						}
					});
					return;
				}

				jQuery('#aiwp-control' + slug).empty().show();
				jQuery('#aiwp-tablechart' + slug).empty();
				chartData = new google.visualization.DataTable();
				chartData.addColumn('string', (data && data[0] && data[0][0]) ? String(data[0][0]) : '');
				chartData.addColumn('number', (data && data[0] && data[0][1]) ? String(data[0][1]) : '');
				for (var rIdx = 1; rIdx < data.length; rIdx++) {
					if (Array.isArray(data[rIdx])) {
						chartData.addRow([data[rIdx][0], data[rIdx][1]]);
					}
				}
				options = {
					page: 'enable',
					pageSize: 10,
					width: '100%',
					allowHtml: true,
					sortColumn: 1,
					sortAscending: false
				};

				dashboard = new google.visualization.Dashboard(document.getElementById('aiwp-dashboard' + slug));

				control = new google.visualization.ControlWrapper({
					controlType: 'StringFilter',
					containerId: 'aiwp-control' + slug,
					options: {
						filterColumnIndex: 0,
						matchType: 'any',
						caseSensitive: false,
						useFormattedValue: false,
						ui: { label: '', cssClass: 'aiwp-dashboard-control' }
					}
				});

				google.visualization.events.addListener(control, 'ready', function() {
					jQuery('.aiwp-dashboard-control input').prop('placeholder', aiwpItemData.i18n[31] || aiwpItemData.i18n[30] || '');
				});

				wrapper = new google.visualization.ChartWrapper({
					'chartType': 'Table',
					'containerId': 'aiwp-tablechart' + slug,
					'options': options
				});

				dashboard.bind(control, wrapper);
				dashboard.draw(chartData);
			},

			drawOrgChart: function(data, enableCategoryFilter) {
				var chartData, options, chart, centerOrgScroll;
				var mainColor = (aiwpItemData.colorVariations && aiwpItemData.colorVariations[0]) ? aiwpItemData.colorVariations[0] : '#1e73be';
				var orgEl = document.getElementById('aiwp-orgchart' + slug);
				var isFilterable = Boolean(enableCategoryFilter && Array.isArray(data) && data.length > 1);

				if (orgEl) {
					if (orgEl.style && orgEl.style.setProperty) {
						orgEl.style.setProperty('--aiwp-org-bg', tools.hexToRgba(mainColor, 0.07));
						orgEl.style.setProperty('--aiwp-org-sel-bg', tools.hexToRgba(mainColor, 0.18));
						orgEl.style.setProperty('--aiwp-org-accent', mainColor);
					}
					jQuery(orgEl).toggleClass('aiwp-org-filterable', isFilterable);
				}

				centerOrgScroll = function() {
					if (orgEl && orgEl.scrollWidth > orgEl.clientWidth) {
						orgEl.scrollLeft = Math.round((orgEl.scrollWidth - orgEl.clientWidth) / 2);
					}
				};

				chartData = new google.visualization.DataTable();
				chartData.addColumn('string', 'Node');
				chartData.addColumn('string', 'Parent');
				if (Array.isArray(data) && data.length) {
					chartData.addRows(data);
				}
				options = {
					allowCollapse: !enableCategoryFilter,
					allowHtml: true,
					height: '100%'
				};
				chart = new google.visualization.OrgChart(orgEl);

				google.visualization.events.addListener(chart, 'ready', function() {
					if (isFilterable && reports.activeEventCategory && reports.activeEventCategory !== 'all') {
						for (var r = 1; r < chartData.getNumberOfRows(); r++) {
							if (chartData.getValue(r, 0) === reports.activeEventCategory) {
								chart.setSelection([{ row: r, column: null }]);
								break;
							}
						}
					}
					centerOrgScroll();
					setTimeout(centerOrgScroll, 0);
				});
				google.visualization.events.addListener(chart, 'collapse', function() {
					setTimeout(centerOrgScroll, 0);
				});
				google.visualization.events.addListener(chart, 'select', function() {
					if (!isFilterable) {
						chart.setSelection([]);
						return;
					}
					var sel = chart.getSelection();
					var nextCat = 'all';
					if (sel && sel.length && typeof sel[0].row === 'number') {
						var clickedKey = chartData.getValue(sel[0].row, 0);
						if (clickedKey && clickedKey !== 'all') {
							nextCat = clickedKey;
						} else {
							chart.setSelection([]);
						}
					}
					if (reports.activeEventCategory !== nextCat) {
						reports.activeEventCategory = nextCat;
						if (Array.isArray(reports.orgChartTableChartData) && Array.isArray(reports.orgChartTableChartData[1])) {
							reports.drawTableChart(reports.filterEventsTableData(reports.orgChartTableChartData[1], nextCat));
						}
					}
				});

				chart.draw(chartData, options);
				centerOrgScroll();
			},

			drawPieChart: function(id, data, title) {
				var chartData, options, chart;
				var targetEl = document.getElementById('aiwp-' + id + slug);
				if (!targetEl) {
					return;
				}
				var isEmptyPie = (!Array.isArray(data) || data.length <= 1);
				if (!isEmptyPie) {
					var pieSum = 0;
					for (var pi = 1; pi < data.length; pi++) {
						pieSum += (parseFloat(data[pi][1]) || 0);
					}
					if (pieSum <= 0) {
						isEmptyPie = true;
					}
				}

				if (isEmptyPie) {
					chartData = google.visualization.arrayToDataTable([
						['Type', 'Value'],
						['0', 1]
					]);
				} else {
					chartData = google.visualization.arrayToDataTable(data);
				}

				options = {
					is3D: false,
					pieHole: 0.56,
					pieSliceBorderColor: '#ffffff',
					tooltipText: 'percentage',
					tooltip: isEmptyPie ? { trigger: 'none' } : {
						textStyle: {
							color: '#334155',
							fontSize: 11
						}
					},
					enableInteractivity: !isEmptyPie,
					legend: 'none',
					backgroundColor: 'transparent',
					chartArea: {
						width: '92%',
						height: '78%'
					},
					title: title,
					titleTextStyle: {
						color: '#334155',
						fontSize: 12,
						bold: true
					},
					pieSliceText: isEmptyPie ? 'none' : 'percentage',
					pieSliceTextStyle: {
						color: '#ffffff',
						fontSize: 10
					},
					colors: isEmptyPie ? ['#e2e8f0'] : aiwpItemData.colorVariations
				};
				chart = new google.visualization.PieChart(targetEl);

				if (isEmptyPie) {
					google.visualization.events.addListener(chart, 'ready', function() {
						try {
							var svg = targetEl.getElementsByTagName('svg')[0];
							if (!svg) {
								return;
							}
							var paths = svg.getElementsByTagName('path');
							var ringPath = null;
							for (var p = 0; p < paths.length; p++) {
								if (paths[p].getAttribute('fill') === '#e2e8f0') {
									ringPath = paths[p];
									break;
								}
							}
							if (ringPath && ringPath.getBBox) {
								var box = ringPath.getBBox();
								if (box && box.width > 0 && box.height > 0) {
									var txt = document.createElementNS('http://www.w3.org/2000/svg', 'text');
									txt.setAttribute('x', (box.x + box.width / 2).toFixed(2));
									txt.setAttribute('y', (box.y + box.height / 2 + 4.5).toFixed(2));
									txt.setAttribute('text-anchor', 'middle');
									txt.setAttribute('fill', '#94a3b8');
									txt.setAttribute('font-size', '13');
									txt.setAttribute('font-weight', '600');
									txt.textContent = '0';
									svg.appendChild(txt);
								}
							}
						} catch (err) {}
					});
				}

				chart.draw(chartData, options);
			},

			drawGeoChart: function(data) {
				var chartData, options, chart;
				var mainColor = (aiwpItemData.colorVariations && aiwpItemData.colorVariations[0]) ? aiwpItemData.colorVariations[0] : '#1d7cf7';
				var isEmptyGeo = (!Array.isArray(data) || data.length <= 1);

				if (isEmptyGeo) {
					chartData = new google.visualization.DataTable();
					chartData.addColumn('string', (data && data[0] && data[0][0]) ? String(data[0][0]) : 'Location');
					chartData.addColumn('number', (data && data[0] && data[0][1]) ? String(data[0][1]) : 'Value');
				} else {
					chartData = google.visualization.arrayToDataTable(data);
				}

				options = {
					backgroundColor: 'transparent',
					datalessRegionColor: '#e2e8f0',
					defaultColor: mainColor,
					tooltip: {
						textStyle: {
							color: '#334155',
							fontSize: 11
						}
					},
					chartArea: {
						width: '99%',
						height: '90%'
					},
					colorAxis: {
						colors: [tools.tintColor(mainColor, 0.78), mainColor]
					}
				};
				if (isEmptyGeo) {
					options.legend = 'none';
				}
				if (aiwpItemData.region) {
					options.region = aiwpItemData.region;
					options.displayMode = 'markers';
					options.datalessRegionColor = '#eef2f6';
				}
				chart = new google.visualization.GeoChart(document.getElementById('aiwp-geochart' + slug));

				chart.draw(chartData, options);
			},

			drawAreaChart: function(data, format) {
				var chartData, options, chart, formatter;
				var mainColor = (aiwpItemData.colorVariations && aiwpItemData.colorVariations[0]) ? aiwpItemData.colorVariations[0] : '#1d7cf7';
				var dynamicPointSize = (data.length <= 16) ? 4 : ((data.length <= 32) ? 3 : 0);
				var targetId = 'aiwp-areachart' + slug;

				jQuery('#aiwp-sel-metric' + slug).hide();

				chartData = google.visualization.arrayToDataTable(data);

				if (format) {
					formatter = new google.visualization.NumberFormat({
						suffix: '%',
						fractionDigits: 2
					});

					formatter.format(chartData, 1);
				}

				options = {
					legend: { position: 'none' },
					backgroundColor: 'transparent',
					lineWidth: 2.5,
					pointSize: dynamicPointSize,
					areaOpacity: 0.2,
					colors: [mainColor],
					tooltip: {
						textStyle: {
							color: '#334155',
							fontSize: 11
						}
					},
					chartArea: {
						width: '99%',
						height: '90%'
					},
					vAxis: (function() {
						var allZero = true;
						for (var ai = 1; ai < data.length; ai++) {
							if ((parseFloat(data[ai][1]) || 0) > 0) {
								allZero = false;
								break;
							}
						}
						var vOpts = {
							textPosition: 'in',
							minValue: 0,
							viewWindow: { min: 0 },
							baselineColor: '#e2e8f0',
							gridlines: {
								color: '#f1f5f9',
								count: 4
							},
							minorGridlines: {
								count: 0
							},
							textStyle: {
								color: '#64748b',
								fontSize: 11
							}
						};
						if (allZero) {
							vOpts.maxValue = format ? 100 : 4;
						}
						return vOpts;
					})(),
					hAxis: {
						textPosition: 'none',
						baselineColor: '#e2e8f0',
						gridlines: {
							color: 'transparent'
						}
					}
				};
				chart = new google.visualization.AreaChart(document.getElementById(targetId));

				google.visualization.events.addListener(chart, 'ready', function() {
					tools.enhanceAreaChart(targetId, mainColor);
				});
				google.visualization.events.addListener(chart, 'select', function() {
					chart.setSelection([]);
					tools.enhanceAreaChart(targetId, mainColor);
				});

				chart.draw(chartData, options);
			},

			drawBottomStats: function(data) {
				jQuery("#aiwp-bottomstats" + slug + " .aiwp-skeleton-val").removeClass("aiwp-skeleton-val");
				jQuery("#aiwpsessions" + slug).text(data[0]);
				jQuery("#aiwpusers" + slug).text(data[1]);
				jQuery("#aiwppageviews" + slug).text(data[2]);
				jQuery("#aiwpbouncerate" + slug).text(data[3]);
				jQuery("#aiwporganicsearch" + slug).text(data[4]);
				jQuery("#aiwppagespervisit" + slug).text(data[5]);
				jQuery("#aiwppagetime" + slug).text(data[6]);
				jQuery("#aiwppageload" + slug).text(data[7]);
				jQuery("#aiwpsessionduration" + slug).text(data[8]);
			},

			rtRefresh: function(reqId) {
				var activeReq = (typeof reqId === 'number') ? reqId : reports.requestId;
				if (reports.render.focusFlag) {
					var rtReqData = jQuery.extend({}, postData, {
						from: false,
						to: false,
						query: 'realtime'
					});
					jQuery.post(aiwpItemData.ajaxurl, rtReqData, function(response) {
						if (activeReq !== reports.requestId) {
							return;
						}
						jQuery('#aiwp-reports' + slug).removeClass('aiwp-is-loading');
						if (Array.isArray(response)) {
							jQuery('#aiwp-reports' + slug).show();
							reports.realtime = response[0];
							reports.drawRealtimeGA4(reports.realtime);
						} else {
							reports.throwDebug(response);
						}
					}).fail(function() {
						if (activeReq === reports.requestId) {
							jQuery('#aiwp-reports' + slug).removeClass('aiwp-is-loading');
							if (jQuery('#aiwp-online-ga4').hasClass('aiwp-rt-skeleton-val')) {
								reports.drawRealtimeGA4(0);
								reports.alertMessage(aiwpItemData.i18n[11]);
							}
						}
					});
				}
			},


			drawRealtimeGA4: function(rtData) {

				var rtInfoRight, pgStatsTable, i, uScreenName, desktopCount = 0, mobileCount = 0, tabletCount = 0, screenName = [], uScreenNameStats = [];

				if (tools.isNumeric(rtData) || typeof rtData === "undefined") {
					rtData = [];
					rtData["totals"] = "0";
					rtData["rows"] = [];
					rtData["category"] = [];
				}

				desktopCount = 0;
				mobileCount = 0;
				tabletCount = 0;

				for (i = 0; i < rtData["category"].length; i++) {

					screenName.push(rtData["category"][i][0]);

					if (rtData["category"][i][0] == "desktop") {
						desktopCount = desktopCount + parseInt(rtData["category"][i][1]);
					}
					if (rtData["category"][i][0] == "mobile") {
						mobileCount = mobileCount + parseInt(rtData["category"][i][1]);
					}
					if (rtData["category"][i][0] == "tablet") {
						tabletCount = tabletCount + parseInt(rtData["category"][i][1]);
					}
				}

				rtData["totals"] = desktopCount + mobileCount + tabletCount;

				jQuery('#aiwp-realtime' + slug + ' .aiwp-rt-box').removeClass('aiwp-rt-loading');

				var onlineEl = document.getElementById("aiwp-online-ga4");
				if (onlineEl) {
					var newTotal = String(parseInt(rtData["totals"], 10) || 0);
					var applyDigitsClass = function(el, txt) {
						jQuery(el).removeClass("is-3digits is-4digits is-5digits");
						if (txt.length === 3) {
							jQuery(el).addClass("is-3digits");
						} else if (txt.length === 4) {
							jQuery(el).addClass("is-4digits");
						} else if (txt.length >= 5) {
							jQuery(el).addClass("is-5digits");
						}
					};
					if (jQuery(onlineEl).hasClass("aiwp-rt-skeleton-val")) {
						jQuery(onlineEl).removeClass("aiwp-rt-skeleton-val");
						onlineEl.textContent = newTotal;
						applyDigitsClass(onlineEl, newTotal);
					} else {
						applyDigitsClass(onlineEl, onlineEl.textContent || "0");
						if (parseInt(newTotal, 10) !== parseInt(onlineEl.textContent, 10)) {
							jQuery(onlineEl).stop(true, true).fadeTo(160, 0.35, function() {
								onlineEl.textContent = newTotal;
								applyDigitsClass(onlineEl, newTotal);
								jQuery(onlineEl).fadeTo(180, 1);
							});
						}
					}
				}

				if (rtData["totals"] == 0) {
					rtData["rows"] = [];
				}

				for (i = 0; i < rtData["rows"].length; i++) {
					uScreenNameStats[i] = {
						"screenName": rtData["rows"][i][0],
						"count": rtData["rows"][i][1]
					};
				}
				uScreenNameStats.sort(function(a, b) {
					return b.count - a.count;
				});

				pgStatsTable = "";
				for (i = 0; i < uScreenNameStats.length; i++) {
					if (i < aiwpItemData.rtLimitPages) {
						pgStatsTable += '<div class="aiwp-pline"><div class="aiwp-pleft">' + tools.escape(uScreenNameStats[i].screenName.substring(0, 70)) + '</div><div class="aiwp-pright">' + tools.escape(uScreenNameStats[i].count) + '</div></div>';
					}
				}
				var pagesEl = document.getElementById("aiwp-pages");
				if (pagesEl) {
					pagesEl.innerHTML = pgStatsTable ? '<div class="aiwp-pg">' + pgStatsTable + '</div>' : '';
				}

				var rtDeskIcon = (aiwpItemData.hasDashicons !== false) ? '<span class="dashicons dashicons-desktop"></span> ' : '';
				var rtMobIcon  = (aiwpItemData.hasDashicons !== false) ? '<span class="dashicons dashicons-smartphone"></span> ' : '';
				var rtTabIcon  = (aiwpItemData.hasDashicons !== false) ? '<span class="dashicons dashicons-tablet"></span> ' : '';
				rtInfoRight = '<div class="aiwp-bigtext-ga4"><div class="aiwp-bleft-ga4">' + rtDeskIcon + reports.i18n[12] + '</div><div class="aiwp-bright-ga4">' + desktopCount + '</div></div>';
				rtInfoRight += '<div class="aiwp-bigtext-ga4"><div class="aiwp-bleft-ga4">' + rtMobIcon + reports.i18n[13] + '</div><div class="aiwp-bright-ga4">' + mobileCount + '</div></div>';
				rtInfoRight += '<div class="aiwp-bigtext-ga4"><div class="aiwp-bleft-ga4">' + rtTabIcon + reports.i18n[14] + '</div><div class="aiwp-bright-ga4">' + tabletCount + '</div></div>';

				var rightEl = document.getElementById("aiwp-tdo-right-ga4");
				if (rightEl) {
					rightEl.innerHTML = rtInfoRight;
				}
			},

			throwDebug: function(response) {
				jQuery("#aiwp-reports" + slug).removeClass("aiwp-is-loading");
				jQuery("#aiwp-status" + slug).css({
					"margin-top": "3px",
					"padding-left": "5px",
					"height": "auto",
					"color": "#000",
					"border-left": "5px solid red"
				});
				if (response == '-24') {
					jQuery("#aiwp-status" + slug).html(aiwpItemData.i18n[15]);
				} else {
					jQuery("#aiwp-reports" + slug).css({
						"background-color": "#F7F7F7",
						"height": "auto",
						"margin-top": "10px",
						"padding-top": "50px",
						"padding-bottom": "50px",
						"color": "#000",
						"text-align": "center"
					});
					jQuery("#aiwp-reports" + slug).text(String(response));
					jQuery("#aiwp-reports" + slug).show();
					jQuery("#aiwp-status" + slug).text(aiwpItemData.i18n[11]);
					if (response) {
						postData = {
							action: 'aiwp_set_error',
							response: response,
							aiwp_security_set_error: aiwpItemData.security
						};
						jQuery.post(aiwpItemData.ajaxurl, postData);
					}
				}
			},

			throwError: function(target, response, p) {
				jQuery(target).addClass("aiwp-has-error").css({
					"background-color": "#F7F7F7",
					"height": "auto",
					"padding-top": p,
					"padding-bottom": p,
					"color": "#000",
					"text-align": "center"
				});
				if (response == 621) {
					var clockHtml = (aiwpItemData.hasDashicons !== false) ? '<p><span style="font-size:4em;color:#778899;margin-left:-20px;" class="dashicons dashicons-clock"></span></p><br>' : '';
					jQuery(target).html(clockHtml + '<p style="font-size:1.1em;color:#778899;">' + aiwpItemData.i18n[13] + '</p>');
				} else {
					jQuery(target).text(aiwpItemData.i18n[12] + ' ' + String(response));
				}
			},

			render: function(view, period, query) {
				var projectId, from, to, tpl, focusFlag;
				reports.activeEventCategory = 'all';

				if (reports.rtRuns) {
					clearInterval(reports.rtRuns);
					reports.rtRuns = null;
				}
				jQuery(window).off("focus.aiwpRt" + slug + " blur.aiwpRt" + slug);

				if (period == 'realtime') {
					jQuery('#aiwp-sel-report' + slug).hide();
					jQuery('#aiwp-sel-customdim' + slug).hide();
				} else {
					jQuery('#aiwp-sel-report' + slug).show();
					if (query == 'customdefinitions' && aiwpItemData.customDimList) {
						jQuery('#aiwp-sel-customdim' + slug).show();
					} else {
						jQuery('#aiwp-sel-customdim' + slug).hide();
					}
				}

				jQuery('#aiwp-status' + slug).html('');
				switch (period) {
					case 'today':
						from = 'today';
						to = 'today';
						break;
					case 'yesterday':
						from = 'yesterday';
						to = 'yesterday';
						break;
					case '7daysAgo':
						from = '7daysAgo';
						to = 'yesterday';
						break;
					case '14daysAgo':
						from = '14daysAgo';
						to = 'yesterday';
						break;
					case '90daysAgo':
						from = '90daysAgo';
						to = 'yesterday';
						break;
					case '365daysAgo':
						from = '365daysAgo';
						to = 'yesterday';
						break;
					case '1095daysAgo':
						from = '1095daysAgo';
						to = 'yesterday';
						break;
					default:
						from = '30daysAgo';
						to = 'yesterday';
						break;
				}

				tools.setCookie('default_metric', query);
				tools.setCookie('default_dimension', period);

				if (typeof view !== 'undefined') {
					tools.setCookie('default_view', view);
					projectId = view;
				} else {
					projectId = false;
				}

				if (aiwpItemData.scope == 'admin-item') {
					postData = {
						action: 'aiwp_backend_item_reports',
						aiwp_security_backend_item_reports: aiwpItemData.security,
						from: from,
						to: to,
						filter: itemId
					};
				} else if (aiwpItemData.scope == 'front-item') {
					postData = {
						action: 'aiwp_frontend_item_reports',
						aiwp_security_frontend_item_reports: aiwpItemData.security,
						from: from,
						to: to,
						filter: aiwpItemData.filter,
						filter_security: aiwpItemData.filterSecurity
					};
				} else {
					postData = {
						action: 'aiwp_backend_item_reports',
						aiwp_security_backend_item_reports: aiwpItemData.security,
						projectId: projectId,
						from: from,
						to: to
					};
				}
				var currentReq = ++reports.requestId;
				var dispatchChartCallback = function(handlerName, response, dataProp, i18nSlice) {
					aiwpWhenChartsReady(function() {
						if (currentReq !== reports.requestId) {
							return;
						}
						if (i18nSlice) {
							reports.i18n = i18nSlice;
						}
						if (aiwpItemData.scope !== 'admin-widgets' && !jQuery('#aiwp-window' + slug).is(':visible')) {
							reports[dataProp] = response;
							reports.needsRedraw = true;
							jQuery('#aiwp-reports' + slug).removeClass('aiwp-is-loading');
							return;
						}
						reports[handlerName](response);
					});
				};
				var handleAjaxFail = function() {
					if (currentReq === reports.requestId) {
						jQuery('#aiwp-reports' + slug).removeClass('aiwp-is-loading');
						reports.alertMessage(aiwpItemData.i18n[11]);
					}
				};

				if (period == 'realtime') {
					reports.i18n = aiwpItemData.i18n.slice(20, 36);
					reports.render.focusFlag = 1;
					reports.ensureLayout('realtime');

					jQuery(window).on("focus.aiwpRt" + slug, function() {
						reports.render.focusFlag = 1;
					}).on("blur.aiwpRt" + slug, function() {
						reports.render.focusFlag = 0;
					});

					reports.rtRefresh(currentReq);
					reports.rtRuns = setInterval(function() {
						reports.rtRefresh(currentReq);
					}, 40000);
				} else {
					aiwpEnsureGoogleCharts();
					var runReportQuery = function(layoutType, handlerName, dataProp, i18nSlice) {
						var cacheKey = tools.buildCacheKey(projectId, from, to, postData.query, postData.metric);
						var cachedResp = tools.cacheGet(cacheKey);
						if (cachedResp !== null) {
							reports.ensureLayout(layoutType, true);
							jQuery('#aiwp-status' + slug).html('');
							dispatchChartCallback(handlerName, cachedResp, dataProp, i18nSlice);
							return;
						}
						reports.ensureLayout(layoutType, false);
						var reqData = jQuery.extend({}, postData);
						jQuery.post(aiwpItemData.ajaxurl, reqData, function(response) {
							if (currentReq !== reports.requestId) {
								return;
							}
							tools.cacheSet(cacheKey, response, from, projectId);
							dispatchChartCallback(handlerName, response, dataProp, i18nSlice);
						}).fail(handleAjaxFail);
					};

					if (jQuery.inArray(query, ['referrers', 'contentpages', 'landingpages', 'searches']) > -1) {
						postData.query = 'channelGrouping,' + query;
						postData.metric = swmetric;
						runReportQuery('orgChartTableChart', 'orgChartTableChart', 'orgChartTableChartData', null);
					} else if (query == 'events') {
						postData.query = 'eventssummary,events';
						postData.metric = swmetric;
						runReportQuery('orgChartTableChart', 'orgChartTableChart', 'orgChartTableChartData', null);
					} else if (query == 'customdefinitions' && aiwpItemData.customDimList) {
						if (swmetric === 'pageviews') {
							swmetric = 'sessions';
							tools.setCookie('default_swmetric', swmetric);
							jQuery('#aiwp-swmetric-sessions' + slug).css("color", "#008ec2");
							jQuery('#aiwp-swmetric-users' + slug).css("color", "#444");
							jQuery('#aiwp-swmetric-pageviews' + slug).css("color", "#444");
						}
						var fallbackDim = aiwpItemData.defaultCustomDim || 'customdim_author';
						var selectedCustomDim = jQuery('#aiwp-sel-customdim' + slug).val() || fallbackDim;
						if (!aiwpItemData.customDimList[selectedCustomDim]) {
							selectedCustomDim = fallbackDim;
						}
						tools.setCookie('default_customdim', selectedCustomDim);
						postData.query = selectedCustomDim;
						postData.metric = swmetric;
						runReportQuery('tableChart', 'tableChart', 'tableChartData', null);
					} else if (query == '404errors') {
						postData.query = query;
						postData.metric = swmetric;
						runReportQuery('tableChart', 'tableChart', 'tableChartData', null);
					} else if (query == 'trafficdetails' || query == 'technologydetails') {
						var pieLabels;
						if (query == 'trafficdetails') {
							postData.query = 'channelGrouping,medium,visitorType,source,socialNetwork';
							pieLabels = aiwpItemData.i18n.slice(0, 5);
						} else {
							pieLabels = aiwpItemData.i18n.slice(15, 20);
							postData.query = 'deviceCategory,browser,operatingSystem,screenResolution,mobileDeviceBranding';
						}
						reports.i18n = pieLabels;
						postData.metric = swmetric;
						runReportQuery('orgChartPieCharts', 'orgChartPieCharts', 'orgChartPieChartsData', pieLabels);
					} else if (query == 'locations') {
						postData.query = query;
						postData.metric = swmetric;
						runReportQuery('geoChartTableChart', 'geoChartTableChart', 'geoChartTableChartData', null);
					} else {
						postData.query = query + ',bottomstats';
						runReportQuery('areaChartBottomStats', 'areaChartBottomStats', 'areaChartBottomStatsData', null);
					}
				}

			},

			refresh: function() {
				if (jQuery('#aiwp-areachartbottomstats' + slug).length > 0 && Array.isArray(reports.areaChartBottomStatsData)) {
					reports.areaChartBottomStats(reports.areaChartBottomStatsData);
				}
				if (jQuery('#aiwp-orgchartpiecharts' + slug).length > 0 && Array.isArray(reports.orgChartPieChartsData)) {
					reports.orgChartPieCharts(reports.orgChartPieChartsData);
				}
				if (jQuery('#aiwp-geocharttablechart' + slug).length > 0 && Array.isArray(reports.geoChartTableChartData)) {
					reports.geoChartTableChart(reports.geoChartTableChartData);
				}
				if (jQuery('#aiwp-orgcharttablechart' + slug).length > 0 && Array.isArray(reports.orgChartTableChartData)) {
					reports.orgChartTableChart(reports.orgChartTableChartData);
				}
				if (jQuery('#aiwp-404tablechart' + slug).length > 0 && Array.isArray(reports.tableChartData)) {
					reports.tableChart(reports.tableChartData);
				}
			},

			init: function() {
				if (aiwpChartsBlocked) {
					reports.alertMessage(aiwpItemData.i18n[0]);
				}

				reports.render(jQuery('#aiwp-sel-view' + slug).val(), jQuery('#aiwp-sel-period' + slug).val(), jQuery('#aiwp-sel-report' + slug).val());

				jQuery(window).off("resize.aiwp" + slug).on("resize.aiwp" + slug, function() {
					var diff = jQuery(window).width() - reports.oldViewPort;
					if ((diff < -5) || (diff > 5)) {
						reports.oldViewPort = jQuery(window).width();
						reports.refresh(); // refresh only on over 5px viewport width changes
					}
				});
			}
		};

		var $windowEl = this;

		if (aiwpItemData.scope != 'admin-widgets') {
			var overlayId = 'aiwp-modal-overlay' + slug;
			var $overlay = jQuery('#' + overlayId);
			if (!$overlay.length) {
				$overlay = jQuery(
					'<div id="' + overlayId + '" class="aiwp-modal-overlay" role="dialog" aria-modal="true">' +
						'<div class="aiwp-modal-dialog">' +
							'<div class="aiwp-modal-header">' +
								'<span class="aiwp-modal-title"></span>' +
								'<button type="button" class="aiwp-modal-close" aria-label="Close">&times;</button>' +
							'</div>' +
							'<div class="aiwp-modal-body"></div>' +
						'</div>' +
					'</div>'
				);
				jQuery('body').append($overlay);
				$overlay.find('.aiwp-modal-body').append($windowEl);
			}

			var closeModal = function() {
				$overlay.removeClass('is-open');
				if (!jQuery('.aiwp-modal-overlay.is-open').length) {
					jQuery('body').removeClass('aiwp-modal-open');
				}
				if (reports.rtRuns) {
					clearInterval(reports.rtRuns);
					reports.rtRuns = null;
				}
				jQuery(window).off('focus.aiwpRt' + slug + ' blur.aiwpRt' + slug);
				jQuery(document).off('keydown.aiwpModal' + slug);
			};

			var openModal = function() {
				$overlay.find('.aiwp-modal-title').text(reports.getTitle(aiwpItemData.scope) || '');
				$overlay.addClass('is-open');
				jQuery('body').addClass('aiwp-modal-open');
				jQuery(document).off('keydown.aiwpModal' + slug).on('keydown.aiwpModal' + slug, function(ev) {
					if (ev.key === 'Escape' || ev.keyCode === 27) {
						closeModal();
					}
				});
				if (reports.needsRedraw) {
					reports.needsRedraw = false;
					reports.refresh();
				}
			};

			$overlay.off('click.aiwpModal').on('click.aiwpModal', function(ev) {
				if (ev.target === this) {
					closeModal();
				}
			});
			$overlay.find('.aiwp-modal-close').off('click.aiwpModal').on('click.aiwpModal', function(ev) {
				ev.preventDefault();
				closeModal();
			});

			$windowEl.data('aiwpOpenModal', openModal);
			openModal();
		}

		template.init();

		if (aiwpItemData.scope === 'admin-widgets' && aiwpItemData.initialReport && Array.isArray(aiwpItemData.initialReport.data)) {
			var initRep = aiwpItemData.initialReport;
			var initCacheKey = tools.buildCacheKey(initRep.projectId, initRep.from, initRep.to, initRep.query, initRep.metric);
			tools.cacheSet(initCacheKey, initRep.data, initRep.from, initRep.projectId);
			aiwpItemData.initialReport = null;
		}

		reports.init();

		jQuery('#aiwp-sel-view' + slug).off("change.aiwp").on("change.aiwp", function() {
			reports.init();
		});

		jQuery('#aiwp-sel-period' + slug).off("change.aiwp").on("change.aiwp", function() {
			reports.init();
		});

		jQuery('#aiwp-sel-report' + slug).off("change.aiwp").on("change.aiwp", function() {
			reports.init();
		});

		jQuery('#aiwp-sel-customdim' + slug).off("change.aiwp").on("change.aiwp", function() {
			reports.init();
		});

		jQuery('#aiwp-sel-metric' + slug).off("click.aiwp").on("click.aiwp", '[id^="aiwp-swmetric-"]', function() {
			var nextMetric = this.getAttribute('data-metric');
			if (jQuery.inArray(nextMetric, ['sessions', 'users', 'pageviews']) === -1) {
				return;
			}
			if (nextMetric === 'pageviews' && jQuery('#aiwp-sel-report' + slug).val() === 'customdefinitions') {
				return;
			}
			swmetric = nextMetric;
			tools.setCookie('default_swmetric', swmetric);
			jQuery('#aiwp-swmetric-sessions' + slug).css("color", "#444");
			jQuery('#aiwp-swmetric-users' + slug).css("color", "#444");
			jQuery('#aiwp-swmetric-pageviews' + slug).css("color", "#444");
			jQuery(this).css("color", "#008ec2");

			reports.init();
		});

		return this;
	}
});

function AIWPReportLoad() {
	if (aiwpItemData.scope == 'admin-widgets') {
		jQuery('#aiwp-window-1').aiwpItemReport(1);
	} else {
		var prefetchSelector = aiwpItemData.getSelector(aiwpItemData.scope);
		jQuery(document).on("mouseenter.aiwpPrefetch focusin.aiwpPrefetch", prefetchSelector, function() {
			jQuery(document).off("mouseenter.aiwpPrefetch focusin.aiwpPrefetch", prefetchSelector);
			aiwpEnsureGoogleCharts();
		});
		if (aiwpItemData.scope == 'front-item') {
			jQuery(document).on("click", aiwpItemData.getSelector(aiwpItemData.scope), function(e) {
				e.preventDefault();
				if (!jQuery("#aiwp-window-1").length) {
					jQuery("body").append('<div id="aiwp-window-1" class="aiwp-window-modal"></div>');
				}
				jQuery('#aiwp-window-1').aiwpItemReport(1);
			});
		} else {
			jQuery(document).on("click", aiwpItemData.getSelector(aiwpItemData.scope), function(e) {
				e.preventDefault();
				var targetId = aiwpItemData.getID(this);
				if (!targetId) {
					return;
				}
				if (!jQuery("#aiwp-window-" + targetId).length) {
					jQuery("body").append('<div id="aiwp-window-' + targetId + '" class="aiwp-window-modal"></div>');
				}
				jQuery('#aiwp-window-' + targetId).aiwpItemReport(targetId);
			});
		}
	}
}