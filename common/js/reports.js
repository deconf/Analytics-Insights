/*-
 * Author: Alin Marcu 
 * Author URI: https://deconf.com 
 * Copyright 2013 Alin Marcu 
 * License: GPLv2 or later 
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

"use strict";

if (aiwpItemData.mapsApiKey) {
	google.charts.load('current', {
		'mapsApiKey': aiwpItemData.mapsApiKey,
		'packages': ['corechart', 'table', 'orgchart', 'geochart', 'controls']
	});
} else {
	google.charts.load('current', {
		'packages': ['corechart', 'table', 'orgchart', 'geochart', 'controls']
	});
}

google.charts.setOnLoadCallback(AIWPReportLoad);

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
}

aiwpItemData.responsiveDialog = function() {
	var dialog, wWidth, visible;

	visible = jQuery(".ui-dialog:visible");

	// on each visible dialog
	visible.each(function() {
		dialog = jQuery(this).find(".ui-dialog-content").data("ui-dialog");
		// on each fluid dialog
		if (dialog.options.fluid) {
			wWidth = jQuery(window).width();
			// window width vs dialog width
			if (wWidth < (parseInt(dialog.options.maxWidth) + 50)) {
				// don't fill the entire screen
				jQuery(this).css("max-width", "90%");
			} else {
				// maxWidth bug fix
				jQuery(this).css("max-width", dialog.options.maxWidth + "px");
			}
			// change dialog position
			dialog.option("position", dialog.options.position);
		}
	});
}

jQuery.fn.extend({
	aiwpItemReport: function(itemId) {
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
				var div = document.createElement('div');
				div.appendChild(document.createTextNode(str));
				return div.innerHTML;
			},
			isNumeric: function(string) {
				return !isNaN(parseFloat(string)) && isFinite(string);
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
				var defaultMetric, defaultDimension, defaultView, output = [];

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
					if (aiwpItemData.scope == 'front-item' || aiwpItemData.scope == 'admin-item') {
						output = ''; // Remove Sessions metric selection on item reports
					} else {
						output = '<span id="aiwp-swmetric-sessions" title="' + aiwpItemData.i18n[5] + '" class="dashicons dashicons-clock" style="font-size:22px;padding:4px;"></span>';
					}

					output += '<span id="aiwp-swmetric-users" title="' + aiwpItemData.i18n[6] + '" class="dashicons dashicons-admin-users" style="font-size:22px;padding:4px;"></span>';
					output += '<span id="aiwp-swmetric-pageviews" title="' + aiwpItemData.i18n[7] + '" class="dashicons dashicons-admin-page" style="font-size:22px;padding:4px;"></span>';

					jQuery(id).html(output);

					jQuery('#aiwp-swmetric-' + swmetric).css("color", "#008ec2");
				} else {
					jQuery.each(list, function(key, value) {
						var safeKey = tools.escape(String(key));
						var safeVal = tools.escape(String(value));
						if (key == defaultMetric || key == defaultDimension || key == defaultView) {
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
				tpl += '<div id="aiwp-sel-metric' + slug + '" class="aiwp-metric-group" style="display:none;"></div>';
				tpl += '</div>';
				tpl += '<div id="aiwp-progressbar' + slug + '"></div>';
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
				template.addOptions('#aiwp-sel-metric' + slug, false);
			}
		}

		reports = {
			oldViewPort: 0,
			inProgress: 0,
			orgChartTableChartData: '',
			tableChartData: '',
			orgChartPieChartsData: '',
			geoChartTableChartData: '',
			areaChartBottomStatsData: '',
			realtime: '',
			rtRuns: null,
			i18n: null,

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

				var tpl;

				tpl = '<div id="aiwp-areachartbottomstats' + slug + '">';
				tpl += '<div id="aiwp-areachart' + slug + '"></div>';
				tpl += '<div id="aiwp-bottomstats' + slug + '">';
				tpl += '<div class="inside">';
				tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[5] + '</h3><p id="aiwpsessions' + slug + '">&nbsp;</p></div>';
				tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[6] + '</h3><p id="aiwpusers' + slug + '">&nbsp;</p></div>';
				tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[7] + '</h3><p id="aiwppageviews' + slug + '">&nbsp;</p></div>';
				tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[8] + '</h3><p id="aiwpbouncerate' + slug + '">&nbsp;</p></div>';
				tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[9] + '</h3><p id="aiwporganicsearch' + slug + '">&nbsp;</p></div>';
				tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[10] + '</h3><p id="aiwppagespervisit' + slug + '">&nbsp;</p></div>';
				tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[26] + '</h3><p id="aiwppagetime' + slug + '">&nbsp;</p></div>';
				tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[27] + '</h3><p id="aiwppageload' + slug + '">&nbsp;</p></div>';
				tpl += '<div class="small-box"><h3>' + aiwpItemData.i18n[28] + '</h3><p id="aiwpsessionduration' + slug + '">&nbsp;</p></div>';
				tpl += '</div>';
				tpl += '</div>';
				tpl += '</div>';

				if (!jQuery('#aiwp-areachartbottomstats' + slug).length) {
					jQuery('#aiwp-reports' + slug).html(tpl);
				}

				jQuery('#aiwp-areachart' + slug).removeAttr("style");

				jQuery('#aiwp-bottomstats' + slug).removeAttr("style");

				jQuery('#aiwp-sel-metric' + slug).hide();

				reports.areaChartBottomStatsData = response;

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
				NProgress.done();

			},

			orgChartPieCharts: function(response) {

				var tpl;
				var i = 0;

				tpl = '<div id="aiwp-orgchartpiecharts' + slug + '">';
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

				jQuery('#aiwp-piechart-1' + slug).removeAttr("style");
				jQuery('#aiwp-piechart-2' + slug).removeAttr("style");
				jQuery('#aiwp-piechart-3' + slug).removeAttr("style");
				jQuery('#aiwp-piechart-4' + slug).removeAttr("style");

				if (!jQuery('#aiwp-orgchartpiecharts' + slug).length) {
					jQuery('#aiwp-reports' + slug).html(tpl);
				}

				jQuery('#aiwp-sel-metric' + slug).show();

				reports.orgChartPieChartsData = response;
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
				NProgress.done();
			},

			geoChartTableChart: function(response) {

				var tpl;

				tpl = '<div id="aiwp-geocharttablechart' + slug + '">';
				tpl += '<div id="aiwp-geochart' + slug + '"></div>';
				tpl += '<div id="aiwp-dashboard' + slug + '">';
				tpl += '<div id="aiwp-control' + slug + '"></div>';
				tpl += '<div id="aiwp-tablechart' + slug + '"></div>';
				tpl += '</div>';
				tpl += '</div>';

				if (!jQuery('#aiwp-geocharttablechart' + slug).length) {
					jQuery('#aiwp-reports' + slug).html(tpl);
				}

				jQuery('#aiwp-geochart' + slug).removeAttr("style");

				jQuery('#aiwp-tablechart' + slug).removeAttr("style");

				jQuery('#aiwp-sel-metric' + slug).show();

				reports.geoChartTableChartData = response;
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
				NProgress.done();
			},

			orgChartTableChart: function(response) {

				var tpl;

				tpl = '<div id="aiwp-orgcharttablechart' + slug + '">';
				tpl += '<div id="aiwp-orgchart' + slug + '"></div>';
				tpl += '<div id="aiwp-dashboard' + slug + '">';
				tpl += '<div id="aiwp-control' + slug + '"></div>';
				tpl += '<div id="aiwp-tablechart' + slug + '"></div>';
				tpl += '</div>';
				tpl += '</div>';

				if (!jQuery('#aiwp-orgcharttablechart' + slug).length) {
					jQuery('#aiwp-reports' + slug).html(tpl);
				}

				jQuery('#aiwp-orgchart' + slug).removeAttr("style");

				jQuery('#aiwp-tablechart' + slug).removeAttr("style");

				jQuery('#aiwp-sel-metric' + slug).show();

				reports.orgChartTableChartData = response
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

					if (!tools.isNumeric(response[1])) {
						if (Array.isArray(response[1])) {
							reports.drawTableChart(response[1]);
						} else {
							reports.throwDebug(response[1]);
						}
					} else {
						reports.throwError('#aiwp-tablechart' + slug, response[1], "125px");
					}
				} else {
					reports.throwDebug(response);
				}
				NProgress.done();
			},

			tableChart: function(response) {

				var tpl;

				tpl = '<div id="aiwp-404tablechart' + slug + '"><br>';
				tpl += '<div id="aiwp-dashboard' + slug + '">';
				tpl += '<div id="aiwp-control' + slug + '"></div>';
				tpl += '<div id="aiwp-tablechart' + slug + '"></div>';
				tpl += '</div>';

				if (!jQuery('#aiwp-404tablechart' + slug).length) {
					jQuery('#aiwp-reports' + slug).html(tpl);
				}

				jQuery('#aiwp-404tablechart' + slug).removeAttr("style");

				jQuery('#aiwp-tablechart' + slug).removeAttr("style");

				jQuery('#aiwp-sel-metric' + slug).show();

				reports.tableChartData = response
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
				NProgress.done();
			},

			drawTableChart: function(data) {
				var chartData, options, chart, dashboard, control, wrapper;

				chartData = google.visualization.arrayToDataTable(data);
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
						ui: { label: '', cssClass: 'aiwp-dashboard-control' },
					}
				});

				google.visualization.events.addListener(control, 'ready', function() {
					jQuery('.aiwp-dashboard-control input').prop('placeholder', aiwpItemData.i18n[31]);
				});

				wrapper = new google.visualization.ChartWrapper({
					'chartType': 'Table',
					'containerId': 'aiwp-tablechart' + slug,
					'options': options,
				});

				dashboard.bind(control, wrapper);

				dashboard.draw(chartData);



			},

			drawOrgChart: function(data) {
				var chartData, options, chart;
				var mainColor = (aiwpItemData.colorVariations && aiwpItemData.colorVariations[0]) ? aiwpItemData.colorVariations[0] : '#1e73be';
				var orgEl = document.getElementById('aiwp-orgchart' + slug);
	
				if (orgEl && orgEl.style && orgEl.style.setProperty) {
					orgEl.style.setProperty('--aiwp-org-bg', tools.hexToRgba(mainColor, 0.07));
				}
	
				chartData = google.visualization.arrayToDataTable(data);
				options = {
					allowCollapse: true,
					allowHtml: true,
					height: '100%'
				};
				chart = new google.visualization.OrgChart(orgEl);
	
				chart.draw(chartData, options);
			},

			drawPieChart: function(id, data, title) {
				var chartData, options, chart;

				chartData = google.visualization.arrayToDataTable(data);
				options = {
					is3D: false,
					pieHole: 0.56,
					pieSliceBorderColor: '#ffffff',
					tooltipText: 'percentage',
					tooltip: {
						textStyle: {
							color: '#334155',
							fontSize: 11
						}
					},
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
					pieSliceText: 'percentage',
					pieSliceTextStyle: {
						color: '#ffffff',
						fontSize: 10
					},
					colors: aiwpItemData.colorVariations
				};
				chart = new google.visualization.PieChart(document.getElementById('aiwp-' + id + slug));

				chart.draw(chartData, options);
			},

			drawGeoChart: function(data) {
				var chartData, options, chart;
				var mainColor = (aiwpItemData.colorVariations && aiwpItemData.colorVariations[0]) ? aiwpItemData.colorVariations[0] : '#1d7cf7';

				chartData = google.visualization.arrayToDataTable(data);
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
					vAxis: {
						textPosition: 'in',
						minValue: 0,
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
					},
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

			rtOnlyUniqueValues: function(value, index, self) {
				return self.indexOf(value) === index;
			},

			rtCountSessions: function(rtData, searchValue, index) {
				var count = 0, i = 0;

				for (i = 0; i < rtData["rows"].length; i++) {
					if (jQuery.inArray(searchValue, rtData["rows"][i]) > -1) {
						count += parseInt(rtData["rows"][i][index]);
					}
				}
				return count;
			},

			rtGenerateTooltip: function(rtData) {
				var count = 0, table = "", i = 0;

				for (i = 0; i < rtData.length; i++) {
					count += parseInt(rtData[i].count);
					table += "<tr><td class='aiwp-pgdetailsl'>" + tools.escape(rtData[i].value) + "</td><td class='aiwp-pgdetailsr'>" + tools.escape(rtData[i].count) + "</td></tr>";
				}
				;
				if (count) {
					return ("<table>" + table + "</table>");
				} else {
					return ("");
				}
			},

			rtPageDetails: function(rtData, searchValue) {
				var sant, pageTitle, pgStatsTable, i = 0, j = 0, sum = 0, newsum = 0, countrfr = 0, countkwd = 0, countdrt = 0, countscl = 0, countcpg = 0, tablerfr = "", tablekwd = "", tablescl = "", tablecpg = "", tabledrt = "";

				rtData = rtData["rows"];

				for (i = 0; i < rtData.length; i++) {

					if (rtData[i][0] == searchValue) {
						pageTitle = tools.escape(rtData[i][5]);

						switch (rtData[i][3]) {

							case "REFERRAL":
								countrfr += parseInt(rtData[i][6]);
								tablerfr += "<tr><td class='aiwp-pgdetailsl'>" + tools.escape(rtData[i][1]) + "</td><td class='aiwp-pgdetailsr'>" + tools.escape(rtData[i][6]) + "</td></tr>";
								break;
							case "ORGANIC":
								countkwd += parseInt(rtData[i][6]);
								tablekwd += "<tr><td class='aiwp-pgdetailsl'>" + tools.escape(rtData[i][2]) + "</td><td class='aiwp-pgdetailsr'>" + tools.escape(rtData[i][6]) + "</td></tr>";
								break;
							case "SOCIAL":
								countscl += parseInt(rtData[i][6]);
								tablescl += "<tr><td class='aiwp-pgdetailsl'>" + tools.escape(rtData[i][1]) + "</td><td class='aiwp-pgdetailsr'>" + tools.escape(rtData[i][6]) + "</td></tr>";
								break;
							case "CUSTOM":
								countcpg += parseInt(rtData[i][6]);
								tablecpg += "<tr><td class='aiwp-pgdetailsl'>" + tools.escape(rtData[i][1]) + "</td><td class='aiwp-pgdetailsr'>" + tools.escape(rtData[i][6]) + "</td></tr>";
								break;
							case "DIRECT":
								countdrt += parseInt(rtData[i][6]);
								break;
						}
					}
				}

				if (countrfr) {
					tablerfr = "<table><tr><td>" + reports.i18n[0] + "(" + countrfr + ")</td></tr>" + tablerfr + "</table><br />";
				}
				if (countkwd) {
					tablekwd = "<table><tr><td>" + reports.i18n[1] + "(" + countkwd + ")</td></tr>" + tablekwd + "</table><br />";
				}
				if (countscl) {
					tablescl = "<table><tr><td>" + reports.i18n[2] + "(" + countscl + ")</td></tr>" + tablescl + "</table><br />";
				}
				if (countcpg) {
					tablecpg = "<table><tr><td>" + reports.i18n[3] + "(" + countcpg + ")</td></tr>" + tablecpg + "</table><br />";
				}
				if (countdrt) {
					tabledrt = "<table><tr><td>" + reports.i18n[4] + "(" + countdrt + ")</td></tr></table><br />";
				}
				return ("<p><center><strong>" + pageTitle + "</strong></center></p>" + tablerfr + tablekwd + tablescl + tablecpg + tabledrt);
			},

			rtRefresh: function() {
				if (reports.render.focusFlag) {
					postData.from = false;
					postData.to = false;
					postData.query = 'realtime';
					jQuery.post(aiwpItemData.ajaxurl, postData, function(response) {
						if (Array.isArray(response)) {
							jQuery('#aiwp-reports' + slug).show();
							reports.realtime = response[0];
							reports.drawRealtimeGA4(reports.realtime);
						} else {
							reports.throwDebug(response);
						}

						NProgress.done();

					});
				}
			},


			drawRealtimeGA4: function(rtData) {

				var rtInfoRight, pgStatsTable, i, uScreenName, desktopCount = 0, mobileCount = 0, tabletCount = 0, screenName = [], uScreenNameStats = [];

				jQuery(function() {
					jQuery('#aiwp-widget *').tooltip({
						tooltipClass: "aiwp"
					});
				});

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
					applyDigitsClass(onlineEl, onlineEl.textContent || "0");
					if (parseInt(newTotal, 10) !== parseInt(onlineEl.textContent, 10)) {
						jQuery(onlineEl).stop(true, true).fadeTo(160, 0.35, function() {
							onlineEl.textContent = newTotal;
							applyDigitsClass(onlineEl, newTotal);
							jQuery(onlineEl).fadeTo(180, 1);
						});
					}
				}

				if (rtData["totals"] == 0) {
					rtData["rows"] = [];
				}

				for (i = 0; i < rtData["rows"].length; i++) {
					uScreenNameStats[i] = {
						"screenName": rtData["rows"][i][0],
						"count": rtData["rows"][i][1]
					}
				}
				uScreenNameStats.sort(function(a, b) {
					return b.count - a.count
				});

				pgStatsTable = "";
				for (i = 0; i < uScreenNameStats.length; i++) {
					if (i < aiwpItemData.rtLimitPages) {
						pgStatsTable += '<div class="aiwp-pline"><div class="aiwp-pleft">' + tools.escape(uScreenNameStats[i].screenName.substring(0, 70)) + '</div><div class="aiwp-pright">' + tools.escape(uScreenNameStats[i].count) + '</div></div>';
					}
				}
				document.getElementById("aiwp-pages").innerHTML = pgStatsTable ? '<div class="aiwp-pg">' + pgStatsTable + '</div>' : '';

				rtInfoRight = '<div class="aiwp-bigtext-ga4"><div class="aiwp-bleft-ga4"><span class="dashicons dashicons-desktop"></span> ' + reports.i18n[12] + '</div><div class="aiwp-bright-ga4">' + desktopCount + '</div></div>';
				rtInfoRight += '<div class="aiwp-bigtext-ga4"><div class="aiwp-bleft-ga4"><span class="dashicons dashicons-smartphone"></span> ' + reports.i18n[13] + '</div><div class="aiwp-bright-ga4">' + mobileCount + '</div></div>';
				rtInfoRight += '<div class="aiwp-bigtext-ga4"><div class="aiwp-bleft-ga4"><span class="dashicons dashicons-tablet"></span> ' + reports.i18n[14] + '</div><div class="aiwp-bright-ga4">' + tabletCount + '</div></div>';

				document.getElementById("aiwp-tdo-right-ga4").innerHTML = rtInfoRight;
			},

			throwDebug: function(response) {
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
							aiwp_security_set_error: aiwpItemData.security,
						}
						jQuery.post(aiwpItemData.ajaxurl, postData);
					}
				}
			},

			throwError: function(target, response, p) {
				jQuery(target).css({
					"background-color": "#F7F7F7",
					"height": "auto",
					"padding-top": p,
					"padding-bottom": p,
					"color": "#000",
					"text-align": "center"
				});
				if (response == 621) {
					jQuery(target).html('<p><span style="font-size:4em;color:#778899;margin-left:-20px;" class="dashicons dashicons-clock"></span></p><br><p style="font-size:1.1em;color:#778899;">' + aiwpItemData.i18n[13] + '</p>');
				} else {
					jQuery(target).text(aiwpItemData.i18n[12] + ' ' + String(response));
				}
			},

			render: function(view, period, query) {
				var projectId, from, to, tpl, focusFlag;

				if (period == 'realtime') {
					jQuery('#aiwp-sel-report' + slug).hide();
				} else {
					jQuery('#aiwp-sel-report' + slug).show();
					clearInterval(reports.rtRuns);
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
					}
				} else if (aiwpItemData.scope == 'front-item') {
					postData = {
						action: 'aiwp_frontend_item_reports',
						aiwp_security_frontend_item_reports: aiwpItemData.security,
						from: from,
						to: to,
						filter: aiwpItemData.filter
					}
				} else {
					postData = {
						action: 'aiwp_backend_item_reports',
						aiwp_security_backend_item_reports: aiwpItemData.security,
						projectId: projectId,
						from: from,
						to: to
					}
				}
				if (period == 'realtime') {

					reports.i18n = aiwpItemData.i18n.slice(20, 36);

					reports.render.focusFlag = 1;

					jQuery('#aiwp-sel-metric' + slug).hide();

					jQuery(window).on("focus", function(event) {
						reports.render.focusFlag = 1;
					}).on("blur", function(event) {
						reports.render.focusFlag = 0;
					});

					tpl = '<div id="aiwp-realtime' + slug + '">';
					tpl += '<div class="aiwp-rt-box">';
					tpl += '<div class="aiwp-rt-title"><span class="aiwp-rt-badge"><span class="aiwp-rt-dot"></span>' + reports.i18n[15] + '</span></div>';
					tpl += '<div class="aiwp-tdo-left-ga4">';
					tpl += '<div class="aiwp-online-ga4" id="aiwp-online-ga4">0</div>';
					tpl += '</div>';
					tpl += '<div class="aiwp-tdo-right-ga4" id="aiwp-tdo-right-ga4">';
					tpl += '<div class="aiwp-bigtext-ga4">';
					tpl += '<div class="aiwp-bleft-ga4"><span class="dashicons dashicons-desktop"></span> ' + reports.i18n[12] + '</div>';
					tpl += '<div class="aiwp-bright-ga4">0</div>';
					tpl += '</div>';
					tpl += '<div class="aiwp-bigtext-ga4">';
					tpl += '<div class="aiwp-bleft-ga4"><span class="dashicons dashicons-smartphone"></span> ' + reports.i18n[13] + '</div>';
					tpl += '<div class="aiwp-bright-ga4">0</div>';
					tpl += '</div>';
					tpl += '<div class="aiwp-bigtext-ga4">';
					tpl += '<div class="aiwp-bleft-ga4"><span class="dashicons dashicons-tablet"></span> ' + reports.i18n[14] + '</div>';
					tpl += '<div class="aiwp-bright-ga4">0</div>';
					tpl += '</div>';
					tpl += '</div>';
					tpl += '</div>';
					tpl += '<div>';
					tpl += '<div id="aiwp-pages" class="aiwp-pages">&nbsp;</div>';
					tpl += '</div>';
					tpl += '</div>';


					jQuery('#aiwp-reports' + slug).html(tpl);

					reports.rtRefresh(reports.render.focusFlag);

					reports.rtRuns = setInterval(reports.rtRefresh, 40000);

				} else {
					if (jQuery.inArray(query, ['referrers', 'contentpages', 'searches']) > -1) {

						postData.query = 'channelGrouping,' + query;
						postData.metric = swmetric;

						jQuery.post(aiwpItemData.ajaxurl, postData, function(response) {
							reports.orgChartTableChart(response);
						});
					} else if (query == '404errors') {

						postData.query = query;
						postData.metric = swmetric;

						jQuery.post(aiwpItemData.ajaxurl, postData, function(response) {
							reports.tableChart(response);
						});
					} else if (query == 'trafficdetails' || query == 'technologydetails') {

						if (query == 'trafficdetails') {
							postData.query = 'channelGrouping,medium,visitorType,source,socialNetwork';
							reports.i18n = aiwpItemData.i18n.slice(0, 5);
						} else {
							reports.i18n = aiwpItemData.i18n.slice(15, 20);
							postData.query = 'deviceCategory,browser,operatingSystem,screenResolution,mobileDeviceBranding';
						}
						postData.metric = swmetric;

						jQuery.post(aiwpItemData.ajaxurl, postData, function(response) {
							reports.orgChartPieCharts(response)
						});

					} else if (query == 'locations') {

						postData.query = query;
						postData.metric = swmetric;

						jQuery.post(aiwpItemData.ajaxurl, postData, function(response) {
							reports.geoChartTableChart(response);
						});

					} else {

						postData.query = query + ',bottomstats';

						jQuery.post(aiwpItemData.ajaxurl, postData, function(response) {
							reports.areaChartBottomStats(response);
						});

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


				if (!reports.inProgress) {

					reports.inProgress = 1;

					try {
						NProgress.configure({
							parent: "#aiwp-progressbar" + slug,
							showSpinner: false
						});
						NProgress.start();
					} catch (e) {
						reports.alertMessage(aiwpItemData.i18n[0]);
					}

					reports.render(jQuery('#aiwp-sel-view' + slug).val(), jQuery('#aiwp-sel-period' + slug).val(), jQuery('#aiwp-sel-report' + slug).val());

					jQuery(window).on("resize", function() {
						var diff = jQuery(window).width() - reports.oldViewPort;
						if ((diff < -5) || (diff > 5)) {
							reports.oldViewPort = jQuery(window).width();
							reports.refresh(); // refresh only on over 5px viewport width changes
						}
					});

					reports.inProgress = 0;

				}
			}
		}

		template.init();

		reports.init();

		jQuery('#aiwp-sel-view' + slug).on("change", function() {
			reports.init();
		});

		jQuery('#aiwp-sel-period' + slug).on("change", function() {
			reports.init();
		});

		jQuery('#aiwp-sel-report' + slug).on("change", function() {
			reports.init();
		});

		jQuery('[id^=aiwp-swmetric-]').on("click", function() {
			var nextMetric = this.id.replace('aiwp-swmetric-', '');
			if (jQuery.inArray(nextMetric, ['sessions', 'users', 'pageviews']) === -1) {
				return;
			}
			swmetric = nextMetric;
			tools.setCookie('default_swmetric', swmetric);
			jQuery('#aiwp-swmetric-sessions').css("color", "#444");
			jQuery('#aiwp-swmetric-users').css("color", "#444");
			jQuery('#aiwp-swmetric-pageviews').css("color", "#444");
			jQuery('#' + this.id).css("color", "#008ec2");

			//jQuery( '#aiwp-reports' + slug ).html( '' );
			reports.init();
		});

		if (aiwpItemData.scope == 'admin-widgets') {
			return;
		} else {
			return this.dialog({
				width: 'auto',
				maxWidth: 540,
				height: 'auto',
				modal: true,
				fluid: true,
				dialogClass: 'aiwp wp-dialog',
				resizable: false,
				title: reports.getTitle(aiwpItemData.scope),
				position: {
					my: "top",
					at: "top+100",
					of: window
				}
			});
		}
	}
});

function AIWPReportLoad() {
	if (aiwpItemData.scope == 'admin-widgets') {
		jQuery('#aiwp-window-1').aiwpItemReport(1);
	} else {
		if (aiwpItemData.scope == 'front-item') {
			jQuery(aiwpItemData.getSelector(aiwpItemData.scope)).on("click", function() {
				if (!jQuery("#aiwp-window-1").length > 0) {
					jQuery("body").append('<div id="aiwp-window-1"></div>');
				}
				jQuery('#aiwp-window-1').aiwpItemReport(1);
			});
		} else {
			jQuery(aiwpItemData.getSelector(aiwpItemData.scope)).on("click", function() {
				if (!jQuery("#aiwp-window-" + aiwpItemData.getID(this)).length > 0) {
					jQuery("body").append('<div id="aiwp-window-' + aiwpItemData.getID(this) + '"></div>');
				}
				jQuery('#aiwp-window-' + aiwpItemData.getID(this)).aiwpItemReport(aiwpItemData.getID(this));
			});
		}
	}

	// on window resize
	jQuery(window).on("resize", function() {
		aiwpItemData.responsiveDialog();
	});

	// dialog width larger than viewport
	jQuery(document).on("dialogopen", ".ui-dialog", function(event, ui) {
		aiwpItemData.responsiveDialog();
	});
}