<?php
/**
 * Removes plugin data on uninstall when the option to do so is enabled.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$lcc_settings = get_option( 'lcc_settings', array() );

if ( ! empty( $lcc_settings['delete_on_uninstall'] ) ) {
	delete_option( 'lcc_settings' );
}
