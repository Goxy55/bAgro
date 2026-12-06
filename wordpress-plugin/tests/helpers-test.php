<?php
/**
 * Provera čistih funkcija plugina bez WordPress-a: php wordpress-plugin/tests/helpers-test.php
 */
define( 'ABSPATH', __DIR__ . '/' );

// Minimalne zamene za WordPress funkcije koje helpers.php koristi.
function esc_url( $u ) { return htmlspecialchars( $u, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $v ) { return htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $v ) { return htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }

require __DIR__ . '/../agro-portal/includes/helpers.php';

$failures = 0;
function check( $name, $actual, $expected ) {
	global $failures;
	if ( $actual !== $expected ) {
		$failures++;
		echo "FAIL: $name\n  očekivano: " . var_export( $expected, true ) . "\n  dobijeno:  " . var_export( $actual, true ) . "\n";
	}
}

// Adresa aplikacije
check( 'https izvor', agro_portal_normalize_url( 'https://Portal.Example.RS/' ), 'https://portal.example.rs' );
check( 'port', agro_portal_normalize_url( 'https://portal.example.rs:8443' ), 'https://portal.example.rs:8443' );
check( 'http odbijen', agro_portal_normalize_url( 'http://portal.example.rs' ), '' );
check( 'http localhost', agro_portal_normalize_url( 'http://localhost:3000' ), 'http://localhost:3000' );
check( 'putanja odbijena', agro_portal_normalize_url( 'https://portal.example.rs/app' ), '' );
check( 'upit odbijen', agro_portal_normalize_url( 'https://portal.example.rs/?x=1' ), '' );
check( 'korisnik odbijen', agro_portal_normalize_url( 'https://u:p@portal.example.rs' ), '' );
check( 'javascript šema', agro_portal_normalize_url( 'javascript:alert(1)' ), '' );
check( 'prazno', agro_portal_normalize_url( '' ), '' );
check( 'neispravan host', agro_portal_normalize_url( 'https://exa mple.rs' ), '' );

// Putanja
check( 'koren', agro_portal_sanitize_path( '' ), '/' );
check( 'putanja', agro_portal_sanitize_path( '/proizvodnje?x=1#a' ), '/proizvodnje?x=1#a' );
check( 'drugi domen', agro_portal_sanitize_path( '//evil.example' ), '/' );
check( 'bez kose crte', agro_portal_sanitize_path( 'evil.example' ), '/' );
check( 'navodnik', agro_portal_sanitize_path( '/a"onload="x' ), '/' );
check( 'razmak', agro_portal_sanitize_path( '/a b' ), '/' );

// Visina
check( 'visina podrazumevana', agro_portal_clamp_height( 0 ), 900 );
check( 'visina min', agro_portal_clamp_height( 10 ), 400 );
check( 'visina max', agro_portal_clamp_height( 99999 ), 4000 );
check( 'visina u opsegu', agro_portal_clamp_height( 1200 ), 1200 );

// Režim
check( 'režim', agro_portal_valid_mode( 'link' ), 'link' );
check( 'režim nepoznat', agro_portal_valid_mode( 'x' ), 'embed' );

// Prikaz
$html = agro_portal_render( 'https://portal.example.rs', array( 'path' => '/', 'height' => 800 ) );
check( 'iframe src', strpos( $html, '<iframe src="https://portal.example.rs/"' ) !== false, true );
check( 'sandbox', strpos( $html, 'sandbox="allow-scripts allow-same-origin allow-forms allow-downloads allow-popups' ) !== false, true );
check( 'data origin', strpos( $html, 'data-agro-origin="https://portal.example.rs"' ) !== false, true );
check( 'visina', strpos( $html, 'height:800px' ) !== false, true );
check( 'rezervni link', strpos( $html, 'target="_blank" rel="noopener"' ) !== false, true );
$xss = agro_portal_render( 'https://portal.example.rs', array( 'label' => '<script>alert(1)</script>', 'mode' => 'link' ) );
check( 'link bez iframe-a', strpos( $xss, '<iframe' ) === false, true );
check( 'label escape', strpos( $xss, '<script>' ) === false, true );
check( 'neispravna adresa', agro_portal_render( 'http://nije-https.example', array() ), '' );

// Izvor sajta i dozvola ugradnje
check( 'izvor sajta', agro_portal_origin_of( 'https://www.Example.rs/wp/' ), 'https://www.example.rs' );
check( 'izvor sa portom', agro_portal_origin_of( 'http://localhost:8080/x' ), 'http://localhost:8080' );
$csp = "default-src 'self'; frame-ancestors 'self' https://www.example.rs";
check( 'dozvoljeno', agro_portal_frame_status( $csp, 'https://www.example.rs' ), 'allowed' );
check( 'blokirano', agro_portal_frame_status( $csp, 'https://drugi.example.rs' ), 'blocked' );
check( 'none', agro_portal_frame_status( "frame-ancestors 'none'", 'https://www.example.rs' ), 'blocked' );
check( 'nepoznato', agro_portal_frame_status( '', 'https://www.example.rs' ), 'unknown' );
check( 'bez frame-ancestors', agro_portal_frame_status( "default-src 'self'", 'https://www.example.rs' ), 'allowed' );
check( 'X-Frame-Options DENY', agro_portal_frame_status( '', 'https://www.example.rs', 'DENY' ), 'blocked' );
check( 'CSP ima prednost nad XFO', agro_portal_frame_status( "frame-ancestors https://www.example.rs", 'https://www.example.rs', 'DENY' ), 'allowed' );

if ( $failures ) {
	echo "Neuspelih provera: $failures\n";
	exit( 1 );
}
echo "Sve provere plugina su prošle.\n";
