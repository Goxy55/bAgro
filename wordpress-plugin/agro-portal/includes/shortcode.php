<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agro_portal height="900" path="/" mode="embed|link" label="Otvori portal"]
 */
function agro_portal_shortcode( $atts ) {
	$opts = agro_portal_options();
	$atts = shortcode_atts(
		array(
			'height' => $opts['height'],
			'path'   => '/',
			'mode'   => $opts['mode'],
			'label'  => '',
		),
		$atts,
		'agro_portal'
	);
	$origin = agro_portal_normalize_url( $opts['app_url'] );
	if ( '' === $origin ) {
		if ( current_user_can( 'manage_options' ) ) {
			return '<p class="agro-portal-notice">'
				. esc_html__( 'Agro portal: adresa aplikacije nije podešena.', 'agro-portal' )
				. ' <a href="' . esc_url( admin_url( 'options-general.php?page=agro-portal' ) ) . '">'
				. esc_html__( 'Otvori podešavanja', 'agro-portal' ) . '</a></p>';
		}
		return '';
	}
	$html = agro_portal_render(
		$origin,
		array(
			'path'   => sanitize_text_field( $atts['path'] ),
			'mode'   => sanitize_key( $atts['mode'] ),
			'height' => absint( $atts['height'] ),
			'label'  => sanitize_text_field( $atts['label'] ),
		)
	);
	if ( 'embed' === agro_portal_valid_mode( sanitize_key( $atts['mode'] ) ) ) {
		wp_enqueue_script( 'agro-portal-embed', AGRO_PORTAL_URL . 'assets/embed.js', array(), AGRO_PORTAL_VERSION, true );
	}
	return $html;
}
add_shortcode( 'agro_portal', 'agro_portal_shortcode' );
