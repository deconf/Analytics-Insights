<?php
/**
 * Author: Alin Marcu
 * Copyright 2018 Alin Marcu
 * Author URI: https://deconf.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
?>
<script>
var aiwpProperty = <?php echo wp_json_encode( (string) $data['gaid'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
var aiwpOptout = <?php echo $data['gaOptout'] ? 'true' : 'false'; ?>;
var disableStr = 'ga-disable-' + aiwpProperty;
if (document.cookie.indexOf(disableStr + '=true') > -1 && aiwpOptout) {
	window[disableStr] = true;
}
function gaOptout() {
	var expDate = new Date();
	expDate.setFullYear(expDate.getFullYear() + 10);
	var secFlag = (window.location.protocol === 'https:') ? '; Secure' : '';
	document.cookie = disableStr + '=true; expires=' + expDate.toUTCString() + '; path=/; SameSite=Lax' + secFlag;
	window[disableStr] = true;
}
</script>
