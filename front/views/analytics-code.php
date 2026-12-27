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
$script_url = add_query_arg( 'id', rawurlencode( (string) $data['gaid'] ), $data['tracking_script_path'] );
$consent_mode = isset( $data['consent_mode'] ) ? $data['consent_mode'] : 'disabled';
$consent_default_js = isset( $data['consent_default_js'] ) ? $data['consent_default_js'] : '';
?>

<!-- BEGIN Analytics Insights v<?php echo esc_html( AIWP_CURRENT_VERSION ); ?> - https://wordpress.org/plugins/analytics-insights/ -->
<?php if ( 'basic' === $consent_mode ) : ?>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
<?php echo $consent_default_js; ?>
  gtag('js', new Date());
<?php
do_action( 'aiwp_gtag_output_before' );
echo $data['trackingcode'];
do_action( 'aiwp_gtag_output_after' );
?>
  (function(u){
    var loaded = false;
    function loadGtag(){
      if (loaded) { return; }
      loaded = true;
      var s = document.createElement('script');
      s.async = true;
      s.src = u;
      (document.head || document.getElementsByTagName('head')[0] || document.body).appendChild(s);
    }
    function checkConsent(it){
      if (!it || typeof it !== 'object') { return; }
      if (it[0] === 'consent' && it[1] === 'update' && it[2] && it[2].analytics_storage === 'granted') {
        loadGtag();
      }
    }
    for (var i = 0; i < window.dataLayer.length; i++) { checkConsent(window.dataLayer[i]); }
    var origPush = window.dataLayer.push;
    window.dataLayer.push = function(){
      var res = origPush.apply(window.dataLayer, arguments);
      for (var j = 0; j < arguments.length; j++) { checkConsent(arguments[j]); }
      return res;
    };
    if (typeof wp_has_consent === 'function' && wp_has_consent('statistics')) {
      gtag('consent', 'update', {'analytics_storage': 'granted'});
    }
    if (document.addEventListener) {
      document.addEventListener('wp_listen_for_consent_change', function(e){
        if (e && e.detail && e.detail.statistics === 'allow') {
          gtag('consent', 'update', {'analytics_storage': 'granted'});
        }
      });
    }
  })(<?php echo wp_json_encode( esc_url_raw( $script_url ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>);
</script>
<?php elseif ( 'advanced' === $consent_mode ) : ?>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
<?php echo $consent_default_js; ?>
</script>
<script async src="<?php echo esc_url( $script_url ); ?>"></script>
<script>
  gtag('js', new Date());
<?php
do_action( 'aiwp_gtag_output_before' );
echo $data['trackingcode'];
do_action( 'aiwp_gtag_output_after' );
?>
</script>
<?php else : ?>
<script async src="<?php echo esc_url( $script_url ); ?>"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
<?php
do_action( 'aiwp_gtag_output_before' );
echo $data['trackingcode'];
do_action( 'aiwp_gtag_output_after' );
?>
</script>
<?php endif; ?>
<!-- END Analytics Insights -->
