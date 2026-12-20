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
$amp_config_url = apply_filters( 'aiwp_amp_ga4_config_url', '' );
$config_attr = $amp_config_url ? ' config="' . esc_url( $amp_config_url ) . '"' : '';
?>
<amp-analytics<?php echo $config_attr; ?> data-credentials="include"> <script type="application/json">
<?php echo $data['json']; ?>
</script> </amp-analytics>
