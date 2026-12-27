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
$consent_mode = isset( $data['consent_mode'] ) ? $data['consent_mode'] : 'disabled';
$consent_default_js = isset( $data['consent_default_js'] ) ? $data['consent_default_js'] : '';
$cid_json = wp_json_encode( (string) $data['containerid'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
?>

<!-- BEGIN Analytics Insights v<?php echo esc_html( AIWP_CURRENT_VERSION ); ?> - https://wordpress.org/plugins/analytics-insights/ -->
<script>
  window.dataLayer = window.dataLayer || [];
<?php if ( '' !== $consent_default_js ) : ?>
  function gtag(){dataLayer.push(arguments);}
<?php echo $consent_default_js; ?>
<?php endif; ?>
  window.dataLayer.push(<?php echo $data['vars']; ?>);
</script>
<?php if ( 'basic' === $consent_mode ) : ?>
<script>
(function(i){
  var loaded = false;
  function loadGtm(){
    if (loaded) { return; }
    loaded = true;
    (function(w,d,s,l,id){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+id+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer',i);
  }
  function checkConsent(it){
    if (!it || typeof it !== 'object') { return; }
    if (it[0] === 'consent' && it[1] === 'update' && it[2] && (it[2].analytics_storage === 'granted' || it[2].ad_storage === 'granted')) {
      loadGtm();
    }
  }
  for (var k = 0; k < window.dataLayer.length; k++) { checkConsent(window.dataLayer[k]); }
  var origPush = window.dataLayer.push;
  window.dataLayer.push = function(){
    var res = origPush.apply(window.dataLayer, arguments);
    for (var m = 0; m < arguments.length; m++) { checkConsent(arguments[m]); }
    return res;
  };
  if (typeof wp_has_consent === 'function' && (wp_has_consent('statistics') || wp_has_consent('marketing'))) {
    gtag('consent', 'update', {'analytics_storage': 'granted'});
  }
  if (document.addEventListener) {
    document.addEventListener('wp_listen_for_consent_change', function(e){
      if (e && e.detail && (e.detail.statistics === 'allow' || e.detail.marketing === 'allow')) {
        gtag('consent', 'update', {'analytics_storage': 'granted'});
      }
    });
  }
})(<?php echo $cid_json; ?>);
</script>
<?php else : ?>
<script>
(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
	new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
	j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
	'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
	})(window,document,'script','dataLayer',<?php echo $cid_json; ?>);
</script>
<?php endif; ?>
<!-- END Analytics Insights -->
