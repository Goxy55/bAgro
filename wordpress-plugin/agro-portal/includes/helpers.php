<?php
/**
 * Čiste pomoćne funkcije (bez stanja), proverene u wordpress-plugin/tests.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalizuje adresu aplikacije na izvor (šema + domen + opcioni port).
 * Dozvoljen je samo HTTPS, a http samo za localhost (razvoj).
 * Vraća prazan string kada adresa nije ispravna.
 */
function agro_portal_normalize_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url || strlen( $url ) > 2000 ) {
		return '';
	}
	$parts = parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return '';
	}
	if ( isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
		return '';
	}
	$path = isset( $parts['path'] ) ? $parts['path'] : '';
	if ( '' !== $path && '/' !== $path ) {
		return '';
	}
	$scheme = strtolower( $parts['scheme'] );
	$host   = strtolower( $parts['host'] );
	$local  = in_array( $host, array( 'localhost', '127.0.0.1' ), true );
	if ( 'https' !== $scheme && ! ( 'http' === $scheme && $local ) ) {
		return '';
	}
	if ( ! preg_match( '/^[a-z0-9.\-]+$/', $host ) ) {
		return '';
	}
	$port = isset( $parts['port'] ) ? (int) $parts['port'] : 0;
	if ( $port < 0 || $port > 65535 ) {
		return '';
	}
	return $scheme . '://' . $host . ( $port ? ':' . $port : '' );
}

/** Putanja unutar aplikacije: mora početi sa „/“ i ne sme voditi na drugi domen. */
function agro_portal_sanitize_path( $path ) {
	$path = trim( (string) $path );
	if ( '' === $path ) {
		return '/';
	}
	if ( strlen( $path ) > 200 || '/' !== $path[0] || 0 === strpos( $path, '//' ) ) {
		return '/';
	}
	if ( ! preg_match( "#^/[A-Za-z0-9\\-._~!$&'()*+,;=:@%/?\\#]*$#", $path ) ) {
		return '/';
	}
	return $path;
}

/** Visina iframe-a u pikselima, ograničena na razuman opseg. */
function agro_portal_clamp_height( $height, $default = 900 ) {
	$height = (int) $height;
	if ( $height <= 0 ) {
		$height = (int) $default;
	}
	return max( 400, min( 4000, $height ) );
}

function agro_portal_valid_mode( $mode, $default = 'embed' ) {
	return in_array( $mode, array( 'embed', 'link' ), true ) ? $mode : $default;
}

/**
 * Sastavlja HTML ugradnje ili linka. Sve vrednosti se escape-uju.
 *
 * @param string $origin Normalizovana adresa aplikacije.
 * @param array  $args   path, height, mode, label.
 */
function agro_portal_render( $origin, $args ) {
	$origin = agro_portal_normalize_url( $origin );
	if ( '' === $origin ) {
		return '';
	}
	$path   = agro_portal_sanitize_path( isset( $args['path'] ) ? $args['path'] : '/' );
	$mode   = agro_portal_valid_mode( isset( $args['mode'] ) ? $args['mode'] : 'embed' );
	$height = agro_portal_clamp_height( isset( $args['height'] ) ? $args['height'] : 900 );
	$label  = isset( $args['label'] ) && '' !== trim( $args['label'] ) ? $args['label'] : 'Otvori Agro portal';
	$url    = $origin . $path;

	$link = '<a class="agro-portal-link" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
	if ( 'link' === $mode ) {
		return '<p class="agro-portal-link-wrap">' . $link . '</p>';
	}
	return '<div class="agro-portal-embed" data-agro-origin="' . esc_attr( $origin ) . '">'
		. '<iframe src="' . esc_url( $url ) . '" title="Agro portal" loading="lazy"'
		. ' referrerpolicy="strict-origin-when-cross-origin"'
		. ' sandbox="allow-scripts allow-same-origin allow-forms allow-downloads allow-popups allow-popups-to-escape-sandbox"'
		. ' style="width:100%;border:0;min-height:400px;height:' . (int) $height . 'px"></iframe>'
		. '<p class="agro-portal-fallback">' . $link . '</p>'
		. '</div>';
}

/** Izvor sajta (šema + domen) za poređenje sa frame-ancestors zaglavljem aplikacije. */
function agro_portal_origin_of( $url ) {
	$parts = parse_url( (string) $url );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return '';
	}
	return strtolower( $parts['scheme'] ) . '://' . strtolower( $parts['host'] ) . ( isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '' );
}

/**
 * Da li aplikacija dozvoljava ugradnju sa datog izvora (CSP frame-ancestors ima prednost nad X-Frame-Options).
 * Vraća: 'allowed', 'blocked' ili 'unknown' (nema zaglavlja, npr. razvojni režim).
 */
function agro_portal_frame_status( $csp, $site_origin, $xfo = '' ) {
	$csp = (string) $csp;
	$xfo = strtolower( trim( (string) $xfo ) );
	if ( '' !== trim( $csp ) && preg_match( '/frame-ancestors\s+([^;]*)/i', $csp, $m ) ) {
		foreach ( preg_split( '/\s+/', trim( $m[1] ) ) as $source ) {
			if ( '*' === $source || 0 === strcasecmp( $source, $site_origin ) ) {
				return 'allowed';
			}
		}
		return 'blocked';
	}
	if ( in_array( $xfo, array( 'deny', 'sameorigin' ), true ) ) {
		return 'blocked';
	}
	return '' === trim( $csp ) && '' === $xfo ? 'unknown' : 'allowed';
}
