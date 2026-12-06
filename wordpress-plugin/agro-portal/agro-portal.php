<?php
/**
 * Plugin Name:       Agro portal
 * Plugin URI:        https://github.com/Goxy55/bAgro
 * Description:       Povezuje WordPress sajt sa Agro portalom: ugradnja portala na stranicu (shortcode [agro_portal]) i provera veze.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            bAgro
 * License:           GPL-2.0-or-later
 * Text Domain:       agro-portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AGRO_PORTAL_VERSION', '1.0.0' );
define( 'AGRO_PORTAL_FILE', __FILE__ );
define( 'AGRO_PORTAL_DIR', plugin_dir_path( __FILE__ ) );
define( 'AGRO_PORTAL_URL', plugin_dir_url( __FILE__ ) );
define( 'AGRO_PORTAL_OPTION', 'agro_portal_options' );

require_once AGRO_PORTAL_DIR . 'includes/helpers.php';
require_once AGRO_PORTAL_DIR . 'includes/settings.php';
require_once AGRO_PORTAL_DIR . 'includes/shortcode.php';

/** Podrazumevana podešavanja; adresa aplikacije se unosi u Podešavanja → Agro portal. */
function agro_portal_defaults() {
	return array(
		'app_url' => '',
		'mode'    => 'embed',
		'height'  => 900,
	);
}

function agro_portal_options() {
	$saved = get_option( AGRO_PORTAL_OPTION, array() );
	return array_merge( agro_portal_defaults(), is_array( $saved ) ? $saved : array() );
}

register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( AGRO_PORTAL_OPTION, false ) ) {
			add_option( AGRO_PORTAL_OPTION, agro_portal_defaults() );
		}
	}
);
