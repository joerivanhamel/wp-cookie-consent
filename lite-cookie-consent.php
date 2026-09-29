<?php
/**
 * Plugin Name:       Lite Cookie Consent
 * Plugin URI:        https://github.com/joerivanhamel/wp-cookie-consent
 * Description:       A lightweight, performance-first cookie consent banner with Google Consent Mode v2, Google Tag Manager, GA4 and Microsoft Clarity support, script blocking and full customisation.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Joeri van Hamel
 * Author URI:        https://joerivanhamel.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lite-cookie-consent
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LCC_VERSION', '1.0.0' );
define( 'LCC_FILE', __FILE__ );
define( 'LCC_DIR', plugin_dir_path( __FILE__ ) );
define( 'LCC_URL', plugin_dir_url( __FILE__ ) );

require_once LCC_DIR . 'includes/class-lcc-options.php';
require_once LCC_DIR . 'includes/class-lcc-blocker.php';
require_once LCC_DIR . 'includes/class-lcc-frontend.php';

if ( is_admin() ) {
	require_once LCC_DIR . 'includes/class-lcc-admin.php';
	new LCC_Admin();
}

new LCC_Frontend();
new LCC_Blocker();

add_action(
	'init',
	function () {
		load_plugin_textdomain( 'lite-cookie-consent', false, dirname( plugin_basename( LCC_FILE ) ) . '/languages' );
	},
	1
);

// Register with the WP Consent API (https://wordpress.org/plugins/wp-consent-api/) if it is installed.
add_filter( 'wp_consent_api_registered_' . plugin_basename( __FILE__ ), '__return_true' );

/**
 * Convenience accessor for the merged settings array.
 *
 * @return array
 */
function lcc_settings() {
	return LCC_Options::all();
}
