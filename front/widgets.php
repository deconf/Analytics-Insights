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

final class AIWP_Frontend_Widget extends WP_Widget {

	private $aiwp;

	public function __construct() {
		$this->aiwp = AIWP();
		parent::__construct( 'aiwp-frontwidget-report', __( 'Analytics Insights', 'analytics-insights' ), array( 'description' => __( "Will display your google analytics stats in a widget", 'analytics-insights' ) ) );
		// Frontend Styles
		if ( is_active_widget( false, false, $this->id_base, true ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'load_styles_scripts' ) );
		}
	}

	public function load_styles_scripts() {
		if ( AIWP_Tools::is_amp() ) {
			return;
		}
		wp_enqueue_style( 'aiwp-front-widget', AIWP_URL . 'front/css/widgets' . AIWP_Tools::script_debug_suffix() . '.css', null, AIWP_CURRENT_VERSION );
		wp_enqueue_script( 'aiwp-front-widget', AIWP_URL . 'front/js/widgets' . AIWP_Tools::script_debug_suffix() . '.js', array( 'jquery' ), AIWP_CURRENT_VERSION );
		wp_enqueue_script( 'googlecharts', 'https://www.gstatic.com/charts/loader.js', array(), null );
	}

	public function widget( $args, $instance ) {
		if ( AIWP_Tools::is_amp() ) {
			return;
		}
		$widget_title = apply_filters( 'widget_title', isset( $instance['title'] ) ? $instance['title'] : '' );
		$title = __( "Sessions", 'analytics-insights' );
		echo "
<!-- BEGIN Analytics Insights v" . esc_html( AIWP_CURRENT_VERSION ) . " Widget - https://wordpress.org/plugins/analytics-insights/ -->
";
		echo $args['before_widget'];
		if ( ! empty( $widget_title ) ) {
			echo $args['before_title'] . esc_html( $widget_title ) . $args['after_title'];
		}
		$theme_color = ( isset( $this->aiwp->config->options['theme_color'] ) && preg_match( '/^#[a-f0-9]{6}$/i', $this->aiwp->config->options['theme_color'] ) )
			? $this->aiwp->config->options['theme_color']
			: '#1d7cf7';
		$main_color_json = wp_json_encode( $theme_color );

		ob_start();
		$is_anonim = ! empty( $instance['anonim'] );
		$period_val = isset( $instance['period'] ) ? $instance['period'] : '7daysAgo';
		$periodtext = "";
		switch ( $period_val ) {
			case '7daysAgo' :
				$periodtext = sprintf( __( 'Last %d Days', 'analytics-insights' ), 7 );
				break;
			case '14daysAgo' :
				$periodtext = sprintf( __( 'Last %d Days', 'analytics-insights' ), 14 );
				break;
			case '30daysAgo' :
				$periodtext = sprintf( __( 'Last %d Days', 'analytics-insights' ), 30 );
				break;
			default :
				$periodtext = "";
				break;
		}
		$widget_num = (int) $this->number;
		$widget_dom_id = 'aiwp-widget-' . $widget_num;
		$chart_dom_id  = 'aiwp-widgetchart-' . $widget_num;
		$totals_dom_id = 'aiwp-widgettotals-' . $widget_num;
		$period_label   = rtrim( __( 'Period:', 'analytics-insights' ), ':' );
		$sessions_label = rtrim( __( 'Sessions:', 'analytics-insights' ), ':' );
		$totals_html    = '<div id="' . esc_attr( $totals_dom_id ) . '" class="aiwp-front-widgettotals">';
		$totals_html   .= '<div class="aiwp-card"><span class="aiwp-card-label">' . esc_html( $period_label ) . '</span><span class="aiwp-card-value">' . esc_html( $periodtext ) . '</span></div>';
		if ( ! $is_anonim ) {
			$totals_html .= '<div class="aiwp-card"><span class="aiwp-card-label">' . esc_html( $sessions_label ) . '</span><span class="aiwp-card-value aiwp-front-sessions-val aiwp-val-loading">&nbsp;</span></div>';
		}
		$totals_html .= '</div>';

		$display_val = isset( $instance['display'] ) ? (string) $instance['display'] : '1';
		switch ( $display_val ) {
			case '1' :
				echo '<div id="' . esc_attr( $widget_dom_id ) . '" class="aiwp-front-widget"><div id="' . esc_attr( $chart_dom_id ) . '" class="aiwp-front-widgetchart"></div>' . $totals_html . '</div>';
				break;
			case '2' :
				echo '<div id="' . esc_attr( $widget_dom_id ) . '" class="aiwp-front-widget"><div id="' . esc_attr( $chart_dom_id ) . '" class="aiwp-front-widgetchart"></div></div>';
				break;
			case '3' :
				echo '<div id="' . esc_attr( $widget_dom_id ) . '" class="aiwp-front-widget">' . $totals_html . '</div>';
				break;
		}
		?>
<script type="text/javascript">
(function(widgetNum) {
	if (!Array.isArray) {
		Array.isArray = function(arg) {
			return Object.prototype.toString.call(arg) === "[object Array]";
		};
	}
	var chartDomId = "aiwp-widgetchart-" + widgetNum;
	var totalsDomId = "aiwp-widgettotals-" + widgetNum;
	var cachedChartRows = null;
	var frontChartsReady = false;
	var pendingChartFn = null;

	function whenFrontChartsReady(fn) {
		if (frontChartsReady || (typeof google !== "undefined" && google.visualization && google.visualization.AreaChart)) {
			frontChartsReady = true;
			fn();
		} else {
			pendingChartFn = fn;
		}
	}

	if (typeof google !== "undefined" && google.charts && <?php echo '3' === $display_val ? 'false' : 'true'; ?>) {
		google.charts.load('current', {'packages':['corechart']});
		google.charts.setOnLoadCallback(function() {
			frontChartsReady = true;
			if (pendingChartFn) {
				var fn = pendingChartFn;
				pendingChartFn = null;
				fn();
			}
		});
	}

	jQuery(AIWPWidgetLoad);

	function aiwp_monotoneCubicPath(pts) {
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
	}

	function aiwp_enhanceFrontAreaChart(containerId, mainColor) {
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
		var gradId = 'aiwp-front-grad-' + containerId;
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
					var smoothTop = aiwp_monotoneCubicPath(pts);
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

	function AIWPWidgetLoad() {
		var showWidgetError = function(code) {
			jQuery("#" + totalsDomId + " .aiwp-front-sessions-val").removeClass("aiwp-val-loading").text("-");
			var $errTarget = document.getElementById(chartDomId) ? jQuery("#" + chartDomId) : jQuery("#" + totalsDomId).removeClass("aiwp-front-widgettotals");
			var suffix = (typeof code !== "undefined" && code !== "") ? " (" + String(code) + ")" : "";
			$errTarget.addClass("aiwp-widget-error").text(<?php echo wp_json_encode( __( "This report is unavailable", 'analytics-insights' ) ); ?> + suffix);
		};

		jQuery.post(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, {action: "ajax_frontwidget_report", aiwp_number: widgetNum}, function(response) {
			if (!(!isNaN(parseFloat(response)) && isFinite(response)) && Array.isArray(response)) {
				if (document.getElementById(totalsDomId)) {
					aiwp_drawFrontWidgetTotals(response[1]);
				}
				if (document.getElementById(chartDomId) && Array.isArray(response[0]) && response[0].length > 1) {
					cachedChartRows = response[0];
					whenFrontChartsReady(function() {
						aiwp_drawFrontWidgetChart(cachedChartRows);
					});
					window.aiwpFrontWidgets = window.aiwpFrontWidgets || {};
					window.aiwpFrontWidgets[widgetNum] = function() {
						if (cachedChartRows && document.getElementById(chartDomId)) {
							aiwp_drawFrontWidgetChart(cachedChartRows);
						}
					};
				}
			} else {
				showWidgetError(response);
			}
		}).fail(function() {
			showWidgetError("");
		});
	}

	function aiwp_drawFrontWidgetChart(response) {
		var targetEl = document.getElementById(chartDomId);
		if (!targetEl) {
			return;
		}
		var mainColor = <?php echo $main_color_json; ?>;
		var dynamicPointSize = (response.length <= 16) ? 4.5 : 3;
		var data = google.visualization.arrayToDataTable(response);
		var options = {
			legend: { position: "none" },
			backgroundColor: "transparent",
			lineWidth: 2.5,
			pointSize: dynamicPointSize,
			areaOpacity: 0.2,
			colors: [mainColor],
			tooltip: { textStyle: { color: "#334155", fontSize: 11 } },
			chartArea: { width: "99%", height: "90%" },
			hAxis: {
				textPosition: "none",
				baselineColor: "#e2e8f0",
				gridlines: { color: "transparent" }
			},
			vAxis: {
				textPosition: "in",
				minValue: 0,
				<?php if ( $is_anonim ) : ?>
				format: "#'%'",
				<?php endif; ?>
				baselineColor: "#e2e8f0",
				gridlines: { color: "#f1f5f9", count: 4 },
				minorGridlines: { count: 0 },
				textStyle: { color: "#64748b", fontSize: 10 }
			}
		};
		var chart = new google.visualization.AreaChart(targetEl);
		<?php if ( $is_anonim ) : ?>
		var formatter = new google.visualization.NumberFormat({ suffix: '%', fractionDigits: 2 });
		formatter.format(data, 1);
		<?php endif; ?>
		google.visualization.events.addListener(chart, 'ready', function() {
			aiwp_enhanceFrontAreaChart(chartDomId, mainColor);
		});
		google.visualization.events.addListener(chart, 'select', function() {
			chart.setSelection([]);
			aiwp_enhanceFrontAreaChart(chartDomId, mainColor);
		});
		chart.draw(data, options);
	}

	function aiwp_drawFrontWidgetTotals(response) {
		if (null == response) {
			response = 0;
		}
		jQuery("#" + totalsDomId + " .aiwp-front-sessions-val").removeClass("aiwp-val-loading").text(String(response));
	}
})(<?php echo $widget_num; ?>);
</script>
<?php
		if ( ! empty( $instance['give_credits'] ) && 1 == (int) $instance['give_credits'] ) :
			?>
<div class="aiwp-widget-credits"><?php esc_html_e( 'generated by', 'analytics-insights' ); ?> <a href="https://deconf.com/analytics-insights-google-analytics-dashboard-wordpress/?utm_source=aiwp_report&utm_medium=link&utm_content=frontend-reports-widget&utm_campaign=aiwp" rel="nofollow noopener noreferrer">Analytics Insights</a></div>
<?php
		endif;

		$widget_content = ob_get_contents();
		if ( ob_get_length() ) {
			ob_end_clean();
		}
		echo $widget_content;
		echo $args['after_widget'];
		echo "
<!-- END AIWP Widget -->
";
	}

	public function form( $instance ) {
		$widget_title = ( isset( $instance['title'] ) ? $instance['title'] : __( "Google Analytics Stats", 'analytics-insights' ) );
		$period = ( isset( $instance['period'] ) ? $instance['period'] : '7daysAgo' );
		$display = ( isset( $instance['display'] ) ? $instance['display'] : 1 );
		$give_credits = ( isset( $instance['give_credits'] ) ? $instance['give_credits'] : 1 );
		$anonim = ( isset( $instance['anonim'] ) ? $instance['anonim'] : 0 );
		/* @formatter:off */
?>
<p>
	<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php _e( "Title:",'analytics-insights' ); ?></label>
	<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $widget_title ); ?>">
</p>
<p>
	<label for="<?php echo esc_attr( $this->get_field_id( 'display' ) ); ?>"><?php _e( "Display:",'analytics-insights' ); ?></label>
	<select id="<?php echo esc_attr( $this->get_field_id('display') ); ?>" class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'display' ) ); ?>">
		<option value="1" <?php selected( $display, 1 ); ?>><?php _e('Chart & Totals', 'analytics-insights');?></option>
		<option value="2" <?php selected( $display, 2 ); ?>><?php _e('Chart', 'analytics-insights');?></option>
		<option value="3" <?php selected( $display, 3 ); ?>><?php _e('Totals', 'analytics-insights');?></option>
	</select>
</p>
<p>
	<label for="<?php echo esc_attr( $this->get_field_id( 'anonim' ) ); ?>"><?php _e( "Anonymize stats:",'analytics-insights' ); ?></label>
	<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'anonim' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'anonim' ) ); ?>" type="checkbox" <?php checked( $anonim, 1 ); ?> value="1">
</p>
<p>
	<label for="<?php echo esc_attr( $this->get_field_id( 'period' ) ); ?>"><?php _e( "Stats for:",'analytics-insights' ); ?></label>
	<select id="<?php echo esc_attr( $this->get_field_id('period') ); ?>" class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'period' ) ); ?>">
		<option value="7daysAgo" <?php selected( $period, '7daysAgo' ); ?>><?php printf( __('Last %d Days', 'analytics-insights'), 7 );?></option>
		<option value="14daysAgo" <?php selected( $period, '14daysAgo' ); ?>><?php printf( __('Last %d Days', 'analytics-insights'), 14 );?></option>
		<option value="30daysAgo" <?php selected( $period, '30daysAgo' ); ?>><?php printf( __('Last %d Days', 'analytics-insights'), 30 );?></option>
	</select>
</p>
<p>
	<label for="<?php echo esc_attr( $this->get_field_id( 'give_credits' ) ); ?>"><?php _e( "Give credits:",'analytics-insights' ); ?></label>
	<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'give_credits' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'give_credits' ) ); ?>" type="checkbox" <?php checked( $give_credits, 1 ); ?> value="1">
</p>
<?php
		/* @formatter:on */
	}

	public function update( $new_instance, $old_instance ) {
		$instance = array();
		$instance['title'] = ( ! empty( $new_instance['title'] ) ) ? sanitize_text_field( $new_instance['title'] ) : 'Analytics Stats';
		$allowed_periods = array( '7daysAgo', '14daysAgo', '30daysAgo' );
		$instance['period'] = ( ! empty( $new_instance['period'] ) && in_array( $new_instance['period'], $allowed_periods, true ) ) ? $new_instance['period'] : '7daysAgo';
		$display_int = ! empty( $new_instance['display'] ) ? (int) $new_instance['display'] : 1;
		$instance['display'] = in_array( $display_int, array( 1, 2, 3 ), true ) ? $display_int : 1;
		$instance['give_credits'] = ! empty( $new_instance['give_credits'] ) ? 1 : 0;
		$instance['anonim'] = ! empty( $new_instance['anonim'] ) ? 1 : 0;
		return $instance;
	}
}
