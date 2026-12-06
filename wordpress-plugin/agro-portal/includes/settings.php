<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_options_page(
			__( 'Agro portal', 'agro-portal' ),
			__( 'Agro portal', 'agro-portal' ),
			'manage_options',
			'agro-portal',
			'agro_portal_settings_page'
		);
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'agro_portal',
			AGRO_PORTAL_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'agro_portal_sanitize_options',
				'default'           => agro_portal_defaults(),
			)
		);
	}
);

function agro_portal_sanitize_options( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$previous = agro_portal_options();
	$url      = agro_portal_normalize_url( isset( $input['app_url'] ) ? wp_unslash( $input['app_url'] ) : '' );
	if ( '' === $url && ! empty( $input['app_url'] ) ) {
		add_settings_error(
			AGRO_PORTAL_OPTION,
			'agro_portal_url',
			__( 'Adresa aplikacije mora biti HTTPS adresa bez putanje, npr. https://portal.vas-sajt.rs.', 'agro-portal' )
		);
		$url = $previous['app_url'];
	}
	return array(
		'app_url' => $url,
		'mode'    => agro_portal_valid_mode( isset( $input['mode'] ) ? sanitize_key( $input['mode'] ) : 'embed' ),
		'height'  => agro_portal_clamp_height( isset( $input['height'] ) ? absint( $input['height'] ) : 900 ),
	);
}

function agro_portal_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts   = agro_portal_options();
	$origin = agro_portal_origin_of( home_url() );
	?>
	<div class="wrap">
		<h1><?php echo esc_html__( 'Agro portal', 'agro-portal' ); ?></h1>
		<p><?php echo esc_html__( 'Plugin prikazuje Agro portal na stranici vašeg sajta. Sama aplikacija radi kao zaseban servis; ovde se samo upisuje njena adresa.', 'agro-portal' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'agro_portal' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="agro_portal_app_url"><?php echo esc_html__( 'Adresa aplikacije', 'agro-portal' ); ?></label></th>
					<td>
						<input name="<?php echo esc_attr( AGRO_PORTAL_OPTION ); ?>[app_url]" id="agro_portal_app_url" type="url" class="regular-text" value="<?php echo esc_attr( $opts['app_url'] ); ?>" placeholder="https://portal.vas-sajt.rs" />
						<p class="description"><?php echo esc_html__( 'Samo HTTPS i bez putanje. Preporuka: poddomen vašeg sajta, da prijava u ugrađenom prikazu radi u svim pregledačima.', 'agro-portal' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html__( 'Prikaz', 'agro-portal' ); ?></th>
					<td>
						<label><input type="radio" name="<?php echo esc_attr( AGRO_PORTAL_OPTION ); ?>[mode]" value="embed" <?php checked( $opts['mode'], 'embed' ); ?> /> <?php echo esc_html__( 'Ugrađen u stranicu', 'agro-portal' ); ?></label><br />
						<label><input type="radio" name="<?php echo esc_attr( AGRO_PORTAL_OPTION ); ?>[mode]" value="link" <?php checked( $opts['mode'], 'link' ); ?> /> <?php echo esc_html__( 'Dugme koje otvara portal u novom prozoru', 'agro-portal' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="agro_portal_height"><?php echo esc_html__( 'Početna visina (px)', 'agro-portal' ); ?></label></th>
					<td><input name="<?php echo esc_attr( AGRO_PORTAL_OPTION ); ?>[height]" id="agro_portal_height" type="number" min="400" max="4000" value="<?php echo (int) $opts['height']; ?>" />
					<p class="description"><?php echo esc_html__( 'Visina se posle učitavanja sama prilagođava sadržaju.', 'agro-portal' ); ?></p></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php echo esc_html__( 'Provera veze', 'agro-portal' ); ?></h2>
		<p><button type="button" class="button" id="agro-portal-check" data-nonce="<?php echo esc_attr( wp_create_nonce( 'agro_portal_check' ) ); ?>"><?php echo esc_html__( 'Proveri vezu sa aplikacijom', 'agro-portal' ); ?></button>
		<span id="agro-portal-check-result" role="status" aria-live="polite"></span></p>
		<p class="description"><?php echo esc_html( sprintf( /* translators: %s: site origin */ __( 'Aplikacija mora dozvoliti ugradnju sa ovog sajta: u njenom okruženju postavite EMBED_ORIGINS=%s', 'agro-portal' ), $origin ) ); ?></p>

		<h2><?php echo esc_html__( 'Stranica portala', 'agro-portal' ); ?></h2>
		<p><?php echo esc_html__( 'Na bilo koju stranicu dodajte shortcode:', 'agro-portal' ); ?> <code>[agro_portal]</code></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="agro_portal_create_page" />
			<?php wp_nonce_field( 'agro_portal_create_page' ); ?>
			<?php submit_button( __( 'Napravi stranicu „Agro portal“', 'agro-portal' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'settings_page_agro-portal' !== $hook ) {
			return;
		}
		wp_enqueue_script( 'agro-portal-admin', AGRO_PORTAL_URL . 'assets/admin.js', array(), AGRO_PORTAL_VERSION, true );
		wp_localize_script( 'agro-portal-admin', 'agroPortalAdmin', array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ) ) );
	}
);

/** Provera veze: GET /healthz i da li aplikacija dozvoljava ugradnju sa ovog sajta. */
add_action(
	'wp_ajax_agro_portal_check',
	function () {
		check_ajax_referer( 'agro_portal_check', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Nemate dozvolu.', 'agro-portal' ) ), 403 );
		}
		$origin = agro_portal_normalize_url( agro_portal_options()['app_url'] );
		if ( '' === $origin ) {
			wp_send_json_error( array( 'message' => __( 'Adresa aplikacije nije podešena.', 'agro-portal' ) ) );
		}
		$response = wp_remote_get(
			$origin . '/healthz',
			array(
				'timeout'     => 8,
				'redirection' => 0,
			)
		);
		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => sprintf( __( 'Aplikacija nije dostupna: %s', 'agro-portal' ), $response->get_error_message() ) ) );
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			wp_send_json_error( array( 'message' => sprintf( __( 'Aplikacija je odgovorila statusom %d.', 'agro-portal' ), (int) wp_remote_retrieve_response_code( $response ) ) ) );
		}
		$frame = agro_portal_frame_status(
			wp_remote_retrieve_header( $response, 'content-security-policy' ),
			agro_portal_origin_of( home_url() ),
			wp_remote_retrieve_header( $response, 'x-frame-options' )
		);
		if ( 'blocked' === $frame ) {
			wp_send_json_error( array( 'message' => __( 'Aplikacija radi, ali ne dozvoljava ugradnju sa ovog sajta. Dodajte adresu sajta u EMBED_ORIGINS i ponovo pokrenite aplikaciju.', 'agro-portal' ) ) );
		}
		$message = 'unknown' === $frame
			? __( 'Aplikacija radi. Dozvola za ugradnju se ne vidi (razvojni režim bez zaglavlja).', 'agro-portal' )
			: __( 'Aplikacija radi i dozvoljava ugradnju sa ovog sajta.', 'agro-portal' );
		wp_send_json_success( array( 'message' => $message ) );
	}
);

add_action(
	'admin_post_agro_portal_create_page',
	function () {
		check_admin_referer( 'agro_portal_create_page' );
		if ( ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'Nemate dozvolu.', 'agro-portal' ), '', array( 'response' => 403 ) );
		}
		$id = wp_insert_post(
			array(
				'post_title'   => __( 'Agro portal', 'agro-portal' ),
				'post_content' => '[agro_portal]',
				'post_status'  => 'draft',
				'post_type'    => 'page',
			)
		);
		if ( is_wp_error( $id ) || ! $id ) {
			wp_die( esc_html__( 'Stranica nije napravljena.', 'agro-portal' ) );
		}
		wp_safe_redirect( get_edit_post_link( $id, 'raw' ) );
		exit;
	}
);
