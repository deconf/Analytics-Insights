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
<amp-analytics config="<?php echo esc_url( 'https://www.googletagmanager.com/amp.json?id=' . rawurlencode( (string) $data['containerid'] ) . '&gtm.url=SOURCE_URL' ); ?>" data-credentials="include"> <script type="application/json">
<?php echo $data['json']; ?>
	</script> </amp-analytics>
