<?php
/**
 * Author: Alin Marcu
 * Copyright 2017 Alin Marcu
 * Author URI: https://deconf.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
?>

<!-- BEGIN Analytics Insights v<?php echo esc_html( AIWP_CURRENT_VERSION ); ?> - https://wordpress.org/plugins/analytics-insights/ -->
<script async src="<?php echo esc_url( add_query_arg( 'id', rawurlencode( (string) $data['gaid'] ), $data['tracking_script_path'] ) ); ?>"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
<?php
do_action( 'aiwp_gtag_output_before' );
echo $data['trackingcode'];
do_action( 'aiwp_gtag_output_after' );
?>
  if (window.performance) {
    var timeSincePageLoad = Math.round(performance.now());
    gtag('event', 'timing_complete', {
      'name': 'load',
      'value': timeSincePageLoad,
      'event_category': 'JS Dependencies'
    });
  }
</script>
<!-- END Analytics Insights -->
