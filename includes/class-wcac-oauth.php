<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The queries below read and write this plugin's own tables, which have no WordPress API,
// and their results change on every call, so object caching would serve stale data.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

/**
 * OAuth 2.1 authorization server for AI apps. Every authorization code and token is issued to one
 * client ID and can only be used with that client ID.
 *
 * Supports authorization code + PKCE (S256, mandatory), refresh tokens with rotation, and RFC 8414 /
 * RFC 9728 discovery.
 *
 * An AI app can connect in two ways. It can register itself (RFC 7591 dynamic client registration)
 * from just the site's address: it becomes a public client that proves itself with PKCE, and it can do
 * nothing until an administrator approves it on the consent screen. Or the owner can create a client
 * ID and secret and paste them into the app. Registration can be switched off.
 *
 * Secrets, codes and tokens are stored only as SHA-256 hashes.
 */
class WCAC_OAuth {

	const ACCESS_TTL  = 3600;
	const REFRESH_TTL = 2592000; // 30 days.
	const CODE_TTL    = 300;
	const SUFFIX      = '/wcac';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'maybe_serve_public_paths' ), -1 );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'admin_post_wcac_oauth_consent', array( $this, 'handle_consent' ) );
	}

	/* ---------- URLs ---------- */

	public static function mcp_url() {
		return rest_url( 'windcodex-agent-control/v1/mcp' );
	}

	public static function token_url() {
		return rest_url( 'windcodex-agent-control/v1/oauth/token' );
	}

	public static function authorize_url() {
		return home_url( '/wcac-oauth/authorize' );
	}

	public static function register_url() {
		return rest_url( 'windcodex-agent-control/v1/oauth/register' );
	}

	/** Whether AI apps may register themselves. On by default; filter: wcac_dcr_enabled. */
	public static function dcr_enabled() {
		return (bool) apply_filters( 'wcac_dcr_enabled', (bool) get_option( 'wcac_dcr_enabled', 1 ) );
	}

	public static function issuer() {
		return untrailingslashit( home_url() ) . self::SUFFIX;
	}

	public static function resource_metadata_url() {
		return home_url( '/.well-known/oauth-protected-resource' . self::SUFFIX );
	}

	/* ---------- Clients and connections ---------- */

	/**
	 * Creates the client ID (if there is none) and a new secret for apps that are set up by hand.
	 *
	 * @return array { client_id, secret } The secret is returned once and never stored.
	 */
	public static function issue_credentials() {
		$settings  = WCAC_Permissions::settings();
		$client_id = $settings->client_id ? $settings->client_id : 'wcac-' . wp_generate_password( 20, false, false );
		$secret    = wp_generate_password( 48, false, false );

		// Connections made with the old secret should stop working.
		if ( $settings->client_id ) {
			self::revoke_client_tokens( $settings->client_id );
		}
		WCAC_Permissions::save_settings(
			array(
				'client_id'   => $client_id,
				'secret_hash' => hash( 'sha256', $secret ),
			)
		);

		return array(
			'client_id' => $client_id,
			'secret'    => $secret,
		);
	}

	/**
	 * The client behind a client ID: the one set up by hand (it has a secret) or an app that
	 * registered itself (it has none).
	 *
	 * @return object|null { client_id, client_name, redirect_uris, secret_hash, public, approved }
	 */
	private static function find_client( $client_id ) {
		global $wpdb;
		if ( '' === $client_id ) {
			return null;
		}
		$settings = WCAC_Permissions::settings();
		if ( '' !== $settings->secret_hash && hash_equals( (string) $settings->client_id, $client_id ) ) {
			return (object) array(
				'client_id'     => $client_id,
				'client_name'   => '',
				'redirect_uris' => (string) $settings->redirect_uris,
				'secret_hash'   => $settings->secret_hash,
				'public'        => false,
				'approved'      => true,
			);
		}
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE client_id = %s', $wpdb->prefix . 'wcac_clients', $client_id ) );
		if ( ! $row ) {
			return null;
		}
		return (object) array(
			'id'            => (int) $row->id,
			'client_id'     => $row->client_id,
			'client_name'   => $row->client_name,
			'redirect_uris' => (string) $row->redirect_uris,
			'secret_hash'   => '',
			'public'        => true,
			'approved'      => (bool) $row->approved,
		);
	}

	/** When a connection was last used, in UTC, or an empty string if none ever was. */
	public static function last_used() {
		global $wpdb;
		$value = $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(last_used_at) FROM %i', $wpdb->prefix . 'wcac_tokens' ) );
		return $value ? (string) $value : '';
	}

	private static function revoke_client_tokens( $client_id ) {
		global $wpdb;
		$wpdb->update( $wpdb->prefix . 'wcac_tokens', array( 'revoked' => 1 ), array( 'client_id' => $client_id ), array( '%d' ), array( '%s' ) );
	}

	/** Disconnects every app: all tokens and any unused sign-in codes stop working. */
	public static function revoke_all() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET revoked = 1 WHERE revoked = 0', $wpdb->prefix . 'wcac_tokens' ) );
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET used = 1 WHERE used = 0', $wpdb->prefix . 'wcac_codes' ) );
	}

	/** Removes every token, code and registered app. */
	public static function purge_connections() {
		global $wpdb;
		foreach ( array( 'wcac_tokens', 'wcac_codes', 'wcac_clients' ) as $table ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', $wpdb->prefix . $table ) );
		}
	}

	public static function active_connection_count() {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE revoked = 0 AND refresh_expires_at > %s', $wpdb->prefix . 'wcac_tokens', gmdate( 'Y-m-d H:i:s' ) )
		);
	}

	/* ---------- Discovery and the authorize page ---------- */

	/** The sign-in server's own description (RFC 8414). */
	public static function authorization_server_metadata() {
		$metadata = array(
			'issuer'                                => self::issuer(),
			'authorization_endpoint'                => self::authorize_url(),
			'token_endpoint'                        => self::token_url(),
			'response_types_supported'              => array( 'code' ),
			'grant_types_supported'                 => array( 'authorization_code', 'refresh_token' ),
			'code_challenge_methods_supported'      => array( 'S256' ),
			'token_endpoint_auth_methods_supported' => array( 'client_secret_post', 'client_secret_basic' ),
			'scopes_supported'                      => array( 'mcp' ),
		);
		if ( self::dcr_enabled() ) {
			$metadata['registration_endpoint']                   = self::register_url();
			$metadata['token_endpoint_auth_methods_supported'][] = 'none';
		}
		return $metadata;
	}

	/**
	 * Addresses clients may ask for the sign-in server's description at. The
	 * first is the standard one for our issuer. The others are the fallbacks
	 * some MCP clients try. Our issuer ends in /wcac so that we never answer
	 * for another plugin's connector on the same site.
	 *
	 * @return string[]
	 */
	public static function as_metadata_paths( $home ) {
		return array(
			$home . '/.well-known/oauth-authorization-server' . self::SUFFIX,
			$home . '/.well-known/openid-configuration' . self::SUFFIX,
			$home . self::SUFFIX . '/.well-known/oauth-authorization-server',
			$home . self::SUFFIX . '/.well-known/openid-configuration',
		);
	}

	/**
	 * Addresses clients may ask for our protected-resource description at: the
	 * one the 401 challenge points to, and the standard one derived from the
	 * MCP address itself (RFC 9728), so a client that tries that first gets our
	 * answer and not another plugin's.
	 *
	 * @return string[]
	 */
	public static function resource_metadata_paths( $home ) {
		$paths = array( $home . '/.well-known/oauth-protected-resource' . self::SUFFIX );
		$rpath = (string) wp_parse_url( self::mcp_url(), PHP_URL_PATH );
		if ( '' !== $rpath && '/' !== $rpath ) {
			$paths[] = '/.well-known/oauth-protected-resource' . untrailingslashit( $rpath );
			$inner   = ( '' !== $home && 0 === strpos( $rpath, $home ) ) ? substr( $rpath, strlen( $home ) ) : $rpath;
			$paths[] = $home . '/.well-known/oauth-protected-resource' . untrailingslashit( $inner );
		}
		return array_values( array_unique( $paths ) );
	}
	public function maybe_serve_public_paths() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = wp_parse_url( $uri, PHP_URL_PATH );
		$home = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );

		$clean = untrailingslashit( (string) $path );

		if ( in_array( $clean, self::as_metadata_paths( $home ), true ) ) {
			$this->json_exit( self::authorization_server_metadata() );
		}

		if ( in_array( $clean, self::resource_metadata_paths( $home ), true ) ) {
			$this->json_exit(
				array(
					'resource'              => self::mcp_url(),
					'authorization_servers' => array( self::issuer() ),
				)
			);
		}
		if ( untrailingslashit( $home . '/wcac-oauth/authorize' ) === untrailingslashit( (string) $path ) ) {
			$this->handle_authorize();
		}
	}

	private function json_exit( $data ) {
		nocache_headers();
		header( 'Content-Type: application/json' );
		echo wp_json_encode( $data );
		exit;
	}

	/**
	 * Private-use address schemes that desktop code editors register with the operating system to
	 * receive a sign-in (RFC 8252). Only these exact names are accepted, so an app cannot ask for
	 * a callback like javascript: or file:. Filter: wcac_native_redirect_schemes.
	 *
	 * @return string[]
	 */
	public static function native_schemes() {
		return array_map( 'strtolower', (array) apply_filters( 'wcac_native_redirect_schemes', array( 'cursor', 'vscode', 'vscode-insiders', 'windsurf' ) ) );
	}

	/**
	 * Only HTTPS callbacks, plain HTTP to the local machine, or the private-use scheme of a known
	 * desktop editor such as Cursor.
	 */
	public static function is_valid_redirect_uri( $uri ) {
		$parts = wp_parse_url( $uri );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) || ! empty( $parts['fragment'] ) ) {
			return false;
		}
		$scheme = strtolower( $parts['scheme'] );
		if ( 'https' === $scheme ) {
			return true;
		}
		if ( in_array( $scheme, self::native_schemes(), true ) ) {
			return true;
		}
		return 'http' === $scheme && in_array( $parts['host'], array( 'localhost', '127.0.0.1', '[::1]' ), true );
	}

	/**
	 * Cleans the allowed-callback list an owner typed: one address per line,
	 * only addresses that would pass is_valid_redirect_uri(), no duplicates.
	 *
	 * @return string Newline-separated addresses, empty if none are usable.
	 */
	public static function clean_allowlist( $text ) {
		$out = array();
		foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line || ! self::is_valid_redirect_uri( $line ) ) {
				continue;
			}
			$out[ $line ] = $line;
		}
		return implode( "\n", $out );
	}

	/**
	 * Whether a callback address may be used for an agent. An empty list means
	 * the owner has not restricted it, so any valid address passes.
	 */
	public static function redirect_allowed( $allowlist, $uri ) {
		$allowlist = trim( (string) $allowlist );
		if ( '' === $allowlist ) {
			return true;
		}
		return in_array( $uri, preg_split( '/\R/', $allowlist ), true );
	}

	private function request_values( array $source ) {
		return array(
			'client_id'      => isset( $source['client_id'] ) ? sanitize_text_field( wp_unslash( $source['client_id'] ) ) : '',
			'redirect_uri'   => isset( $source['redirect_uri'] ) ? esc_url_raw( wp_unslash( $source['redirect_uri'] ), array_merge( wp_allowed_protocols(), self::native_schemes() ) ) : '',
			'state'          => isset( $source['state'] ) ? sanitize_text_field( wp_unslash( $source['state'] ) ) : '',
			'code_challenge' => isset( $source['code_challenge'] ) ? sanitize_text_field( wp_unslash( $source['code_challenge'] ) ) : '',
			'method'         => isset( $source['code_challenge_method'] ) ? sanitize_text_field( wp_unslash( $source['code_challenge_method'] ) ) : '',
			'response_type'  => isset( $source['response_type'] ) ? sanitize_text_field( wp_unslash( $source['response_type'] ) ) : '',
		);
	}

	private function fail( $message ) {
		wp_die( esc_html( $message ), 'AI Agent Control', array( 'response' => 400 ) );
	}

	/** @return object The client making the request. Stops with an error if the request is not valid. */
	private function validate_authorization_request( array $v ) {
		$client = self::find_client( $v['client_id'] );
		if ( ! $client || ( ! $client->approved && ! self::dcr_enabled() ) ) {
			$this->fail( 'Unknown client.' );
		}
		if ( '' === $v['redirect_uri'] || ! self::is_valid_redirect_uri( $v['redirect_uri'] ) ) {
			$this->fail( 'The redirect_uri is missing or not allowed (it must be HTTPS).' );
		}
		// A self-registered app may only come back to an address it registered.
		if ( ( $client->public && '' === trim( $client->redirect_uris ) ) || ! self::redirect_allowed( $client->redirect_uris, $v['redirect_uri'] ) ) {
			$this->fail( 'This callback address is not allowed for this app.' );
		}
		if ( '' !== $v['response_type'] && 'code' !== $v['response_type'] ) {
			$this->fail( 'Only response_type=code is supported.' );
		}
		if ( '' === $v['code_challenge'] || 'S256' !== $v['method'] ) {
			$this->fail( 'A PKCE code_challenge using S256 is required.' );
		}
		return $client;
	}

	public function handle_authorize() {
		if ( WCAC_Killswitch::is_paused() ) {
			wp_die( esc_html__( 'AI access is stopped on this site, so no app can connect right now. Resume it under AI Agent Control first.', 'windcodex-ai-agent-control' ), 'AI Agent Control', array( 'response' => 503 ) );
		}
		if ( ! is_user_logged_in() ) {
			auth_redirect();
			exit;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Only administrators can connect an AI app to this site.', 'windcodex-ai-agent-control' ), 'AI Agent Control', array( 'response' => 403 ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth redirect from another site; the consent form below carries the nonce.
		$v        = $this->request_values( $_GET );
		$client   = $this->validate_authorization_request( $v );
		$user     = wp_get_current_user();
		$settings = WCAC_Permissions::settings();
		// The first app chooses what AI apps may do. Every later one gets what is already set.
		$first    = ! $client->approved && ! $settings->chosen;
		$label    = '' !== $client->client_name ? $client->client_name : __( 'An AI app', 'windcodex-ai-agent-control' );
		$summary  = $first ? array( 'lines' => array(), 'destructive' => false ) : $this->access_summary( (bool) $settings->allow_destructive );
		$presets  = $first ? WCAC_Presets::available( WCAC_Registry::get_tools() ) : array();
		$redirect_host = (string) wp_parse_url( $v['redirect_uri'], PHP_URL_HOST );

		// This page must not be framed (clickjacking), cached, or leak its address
		// (it carries the client's state and challenge) in a Referer header.
		wp_register_style( 'wcac-consent', plugins_url( 'assets/consent.css', WCAC_PLUGIN_FILE ), array(), WCAC_VERSION );
		wp_register_script( 'wcac-consent', plugins_url( 'assets/consent.js', WCAC_PLUGIN_FILE ), array(), WCAC_VERSION, true );

		send_frame_options_header();
		nocache_headers();
		header( 'Referrer-Policy: no-referrer' );
		?>
		<!doctype html>
		<html>
		<head>
			<meta charset="utf-8">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<meta name="robots" content="noindex">
			<title><?php echo esc_html( sprintf( /* translators: %s: app name */ __( 'Authorize %s', 'windcodex-ai-agent-control' ), $label ) ); ?></title>
			<?php wp_print_styles( 'wcac-consent' ); ?>
		</head>
		<body>
			<div class="wrap">
				<div class="brand"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg><?php esc_html_e( 'AI Agent Control', 'windcodex-ai-agent-control' ); ?></div>
				<div class="card">
					<div class="top">
						<?php
						$site_name = get_bloginfo( 'name' );
						$initial   = static function ( $text ) {
							$text = trim( (string) $text );
							return '' === $text ? '?' : strtoupper( function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 1 ) : substr( $text, 0, 1 ) );
						};
						?>
						<div class="pair" aria-hidden="true">
							<span class="av app"><?php echo esc_html( $initial( $label ) ); ?></span>
							<span class="arrow">&rarr;</span>
							<span class="av site"><?php echo esc_html( $initial( $site_name ) ); ?></span>
						</div>
						<h1><?php echo esc_html( sprintf( /* translators: 1: app name, 2: site name */ __( '%1$s wants to connect to %2$s', 'windcodex-ai-agent-control' ), $label, $site_name ) ); ?></h1>
						<?php if ( $first ) : ?>
							<p class="lede"><?php esc_html_e( 'It gets only the access you choose here. You can change it later under AI Agent Control.', 'windcodex-ai-agent-control' ); ?></p>
						<?php else : ?>
							<p class="lede"><?php esc_html_e( 'It gets the access already set for AI apps on this site. You can change that under AI Agent Control.', 'windcodex-ai-agent-control' ); ?></p>
						<?php endif; ?>
					</div>
					<div class="body">
						<p class="note"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg><span><?php echo esc_html( sprintf( /* translators: %s: host name */ __( 'After you approve, you are sent back to %s. Only approve if you started this connection.', 'windcodex-ai-agent-control' ), $redirect_host ) ); ?></span></p>
						<?php if ( $first ) : ?>
							<?php $tools_now = WCAC_Registry::get_tools(); ?>
							<?php if ( count( $presets ) <= 3 ) : ?>
								<span class="f" style="display:block;font-size:12.5px;font-weight:600;color:#334155;margin:16px 0 6px;"><?php esc_html_e( 'What may it do?', 'windcodex-ai-agent-control' ); ?></span>
								<div class="opts" role="radiogroup">
									<?php foreach ( $presets as $key => $preset ) : ?>
										<label class="opt">
											<input type="radio" name="profile" form="wcac-consent" value="<?php echo esc_attr( $key ); ?>" <?php checked( 'read_only', $key ); ?>>
											<span style="margin:0;"><b><?php echo esc_html( $preset['label'] ); ?> <em><?php echo esc_html( WCAC_Presets::counts_text( $key, $tools_now ) ); ?></em></b><span><?php echo esc_html( $preset['desc'] ); ?></span></span>
										</label>
									<?php endforeach; ?>
								</div>
							<?php else : ?>
								<label class="f" for="wcac-profile"><?php esc_html_e( 'What may it do?', 'windcodex-ai-agent-control' ); ?></label>
								<select id="wcac-profile" name="profile" form="wcac-consent">
									<?php foreach ( $presets as $key => $preset ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" data-desc="<?php echo esc_attr( $preset['desc'] ); ?>" <?php selected( 'read_only', $key ); ?>><?php echo esc_html( $preset['label'] . ' (' . WCAC_Presets::counts_text( $key, $tools_now ) . ')' ); ?></option>
									<?php endforeach; ?>
								</select>
								<p class="desc" id="wcac-profile-desc"><?php echo esc_html( isset( $presets['read_only'] ) ? $presets['read_only']['desc'] : '' ); ?></p>
							<?php endif; ?>
							<label class="f" for="wcac-expiry"><?php esc_html_e( 'How long?', 'windcodex-ai-agent-control' ); ?></label>
							<select id="wcac-expiry" name="expiry" form="wcac-consent">
								<?php foreach ( WCAC_Schedule::preset_labels() as $key => $text ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $text ); ?></option>
								<?php endforeach; ?>
							</select>
							<?php
							$dest_on = (int) $settings->allow_destructive && WCAC_Permissions::is_destructive_unlocked();
							$hidden  = (int) $settings->redact;
							?>
							<ul class="safe">
								<?php if ( $dest_on ) : ?>
									<li class="no"><?php esc_html_e( 'Deletes are allowed for AI apps. You turned them on.', 'windcodex-ai-agent-control' ); ?></li>
								<?php else : ?>
									<li><?php esc_html_e( 'Deletes stay locked until you turn them on.', 'windcodex-ai-agent-control' ); ?></li>
								<?php endif; ?>
								<?php if ( $hidden ) : ?>
									<li><?php esc_html_e( 'Customer details are hidden in what it reads.', 'windcodex-ai-agent-control' ); ?></li>
								<?php else : ?>
									<li class="no"><?php esc_html_e( 'Customer details are visible to it. You turned hiding off.', 'windcodex-ai-agent-control' ); ?></li>
								<?php endif; ?>
								<li><?php esc_html_e( 'You can disconnect it at any time, and every call is logged.', 'windcodex-ai-agent-control' ); ?></li>
							</ul>
						<?php else : ?>
							<span class="f" style="display:block;font-size:12.5px;font-weight:600;color:#334155;margin:16px 0 0;"><?php esc_html_e( 'Right now, it can:', 'windcodex-ai-agent-control' ); ?></span>
							<ul class="can">
								<?php foreach ( $summary['lines'] as $line ) : ?>
									<li><?php echo esc_html( $line ); ?></li>
								<?php endforeach; ?>
							</ul>
							<?php if ( $summary['destructive'] ) : ?>
								<div class="warn"><?php esc_html_e( 'AI apps are allowed to use destructive tools such as deletes.', 'windcodex-ai-agent-control' ); ?></div>
							<?php endif; ?>
						<?php endif; ?>
					</div>
					<form method="post" id="wcac-consent" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'wcac_oauth_consent' ); ?>
						<input type="hidden" name="action" value="wcac_oauth_consent">
						<input type="hidden" name="client_id" value="<?php echo esc_attr( $v['client_id'] ); ?>">
						<input type="hidden" name="redirect_uri" value="<?php echo esc_attr( $v['redirect_uri'] ); ?>">
						<input type="hidden" name="state" value="<?php echo esc_attr( $v['state'] ); ?>">
						<input type="hidden" name="code_challenge" value="<?php echo esc_attr( $v['code_challenge'] ); ?>">
						<input type="hidden" name="code_challenge_method" value="S256">
						<div class="row">
							<button type="submit" name="decision" value="deny" class="no"><?php esc_html_e( 'Cancel', 'windcodex-ai-agent-control' ); ?></button>
							<button type="submit" name="decision" value="approve" class="ok"><?php esc_html_e( 'Authorize', 'windcodex-ai-agent-control' ); ?></button>
						</div>
					</form>
				</div>
				<p class="who"><?php echo esc_html( sprintf( /* translators: %s: user display name */ __( 'Connecting as %s. You can disconnect this app at any time under AI Agent Control.', 'windcodex-ai-agent-control' ), $user->display_name ) ); ?></p>
			</div>
			<?php wp_print_scripts( 'wcac-consent' ); ?>
		</body>
		</html>
		<?php
		exit;
	}

	/**
	 * Plain-language summary of what the permission table allows right now.
	 */
	private function access_summary( $allow_destructive ) {
		$levels = WCAC_Permissions::get_levels();
		$unlock = WCAC_Permissions::is_destructive_unlocked();
		$count  = array(
			'read'        => 0,
			'write'       => 0,
			'destructive' => 0,
		);

		foreach ( WCAC_Registry::get_tools() as $tool ) {
			$level    = isset( $levels[ $tool['name'] ] ) ? $levels[ $tool['name'] ] : 'none';
			$decision = WCAC_Permissions::decide_for_tool( $tool, $level, $allow_destructive, $unlock );
			if ( $decision['allowed'] ) {
				$count[ $tool['tier'] ]++;
			}
		}

		$lines = array();
		if ( $count['read'] ) {
			/* translators: %d: number of tools */
			$lines[] = sprintf( _n( 'Read with %d tool', 'Read with %d tools', $count['read'], 'windcodex-ai-agent-control' ), $count['read'] );
		}
		if ( $count['write'] ) {
			/* translators: %d: number of tools */
			$lines[] = sprintf( _n( 'Make changes with %d tool', 'Make changes with %d tools', $count['write'], 'windcodex-ai-agent-control' ), $count['write'] );
		}
		if ( $count['destructive'] ) {
			/* translators: %d: number of tools */
			$lines[] = sprintf( _n( 'Delete or overwrite with %d tool', 'Delete or overwrite with %d tools', $count['destructive'], 'windcodex-ai-agent-control' ), $count['destructive'] );
		}
		if ( ! $lines ) {
			$lines[] = __( 'Nothing yet: no tools are enabled.', 'windcodex-ai-agent-control' );
		}

		return array(
			'lines'       => $lines,
			'destructive' => $count['destructive'] > 0,
		);
	}

	public function handle_consent() {
		if ( WCAC_Killswitch::is_paused() ) {
			wp_die( esc_html__( 'AI access is stopped on this site, so no app can connect right now.', 'windcodex-ai-agent-control' ), 'AI Agent Control', array( 'response' => 503 ) );
		}
		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Only administrators can connect an AI app to this site.', 'windcodex-ai-agent-control' ), 'AI Agent Control', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wcac_oauth_consent' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		$v      = $this->request_values( $_POST );
		$client = $this->validate_authorization_request( $v );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';

		// The redirect target is an external OAuth callback validated above, so
		// wp_safe_redirect()'s same-site allow-list does not apply.
		if ( 'approve' !== $decision ) {
			wp_redirect( add_query_arg( array( 'error' => 'access_denied', 'state' => $v['state'] ), $v['redirect_uri'] ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
			exit;
		}

		global $wpdb;

		if ( ! $client->approved ) {
			$first = ! WCAC_Permissions::settings()->chosen;
			// Only one request can approve the app, so two clicks on Authorize count once.
			$claimed = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET approved = 1 WHERE id = %d AND approved = 0', $wpdb->prefix . 'wcac_clients', $client->id ) );
			if ( 1 !== (int) $claimed ) {
				$this->fail( 'This app was already approved. Start the connection again from the AI app.' );
			}
			if ( $first ) {
				// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified above.
				$profile = isset( $_POST['profile'] ) ? sanitize_key( wp_unslash( $_POST['profile'] ) ) : 'blank';
				$expiry  = isset( $_POST['expiry'] ) ? sanitize_key( wp_unslash( $_POST['expiry'] ) ) : 'never';
				// phpcs:enable WordPress.Security.NonceVerification.Missing
				$this->apply_first_choice( $profile, $expiry );
			}
		}

		$code = wp_generate_password( 48, false, false );
		$wpdb->insert(
			$wpdb->prefix . 'wcac_codes',
			array(
				'code_hash'      => hash( 'sha256', $code ),
				'client_id'      => $client->client_id,
				'user_id'        => get_current_user_id(),
				'redirect_uri'   => $v['redirect_uri'],
				'code_challenge' => $v['code_challenge'],
				'expires_at'     => gmdate( 'Y-m-d H:i:s', time() + self::CODE_TTL ),
				'used'           => 0,
			)
		);

		wp_redirect( add_query_arg( array( 'code' => $code, 'state' => $v['state'] ), $v['redirect_uri'] ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}

	/** Saves what the owner chose on the consent screen of the first app. */
	private function apply_first_choice( $profile, $expiry ) {
		$tools = WCAC_Registry::get_tools();
		if ( ! isset( WCAC_Presets::available( $tools )[ $profile ] ) ) {
			$profile = 'blank';
		}
		WCAC_Permissions::set_levels( WCAC_Presets::build( $profile, $tools ) );

		$changes = array( 'chosen' => 1 );
		$until   = WCAC_Schedule::expiry_from_preset( $expiry );
		if ( false !== $until ) {
			$changes['expires_at'] = $until;
		}
		WCAC_Permissions::save_settings( $changes );
	}

	/* ---------- Dynamic client registration (RFC 7591) ---------- */

	const DCR_PER_HOUR = 10;  // Registrations per address per hour.
	const DCR_MAX_OPEN = 200; // Registrations nobody has approved yet.

	private function register_error( $code, $description, $status = 400 ) {
		$response = new WP_REST_Response( array( 'error' => $code, 'error_description' => $description ), $status );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/**
	 * Lets an AI app register itself. Nothing here grants access: it records a
	 * name and callback addresses, and the app can do nothing until an
	 * administrator approves it on the consent screen.
	 */
	public function rest_register( WP_REST_Request $request ) {
		global $wpdb;

		if ( WCAC_Killswitch::is_paused() ) {
			return $this->register_error( 'temporarily_unavailable', 'AI access is stopped on this site.', 503 );
		}
		if ( ! self::dcr_enabled() ) {
			return $this->register_error( 'access_denied', 'Registration is turned off on this site. Ask the site owner for a client ID and secret.', 403 );
		}
		if ( ! WCAC_Limiter::check( 'dcr_' . WCAC_Limiter::client_ip(), self::DCR_PER_HOUR, HOUR_IN_SECONDS ) ) {
			return $this->register_error( 'too_many_requests', 'Too many registrations from this address. Try again later.', 429 );
		}

		$body = $request->get_json_params();
		$body = is_array( $body ) ? $body : array();

		$uris = isset( $body['redirect_uris'] ) && is_array( $body['redirect_uris'] ) ? array_values( array_unique( array_filter( $body['redirect_uris'], 'is_string' ) ) ) : array();
		if ( ! $uris || count( $uris ) > 5 ) {
			return $this->register_error( 'invalid_redirect_uri', 'Send between one and five redirect_uris.' );
		}
		foreach ( $uris as $uri ) {
			if ( strlen( $uri ) > 500 || ! self::is_valid_redirect_uri( $uri ) ) {
				return $this->register_error( 'invalid_redirect_uri', 'Redirect addresses must be HTTPS, or http to localhost.' );
			}
		}

		$name = isset( $body['client_name'] ) && is_string( $body['client_name'] ) ? sanitize_text_field( $body['client_name'] ) : '';
		$name = substr( $name, 0, 100 );

		// Keep the table small: drop old unapproved entries, and stop if it is still full.
		$table = $wpdb->prefix . 'wcac_clients';
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE approved = 0 AND created_at < %s', $table, gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );
		$open = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE approved = 0', $table ) );
		if ( $open >= self::DCR_MAX_OPEN ) {
			return $this->register_error( 'temporarily_unavailable', 'Too many apps are waiting for approval. Try again later.', 503 );
		}

		$client_id = 'wcac-dyn-' . wp_generate_password( 24, false, false );
		$now       = current_time( 'mysql', true );
		$wpdb->insert(
			$table,
			array(
				'client_id'     => $client_id,
				'client_name'   => $name,
				'redirect_uris' => implode( "\n", $uris ),
				'approved'      => 0,
				'created_at'    => $now,
			)
		);

		$response = new WP_REST_Response(
			array(
				'client_id'                  => $client_id,
				'client_id_issued_at'        => time(),
				'client_name'                => $name,
				'redirect_uris'              => $uris,
				'token_endpoint_auth_method' => 'none',
				'grant_types'                => array( 'authorization_code', 'refresh_token' ),
				'response_types'             => array( 'code' ),
				'scope'                      => 'mcp',
			),
			201
		);
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/* ---------- Token endpoint ---------- */

	public function register_routes() {
		register_rest_route(
			'windcodex-agent-control/v1',
			'/oauth/token',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'rest_token' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			'windcodex-agent-control/v1',
			'/oauth/register',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'rest_register' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	private static function fail_bucket() {
		return 'oauth_fail_' . WCAC_Limiter::client_ip();
	}

	private function oauth_error( $code, $description, $status = 400 ) {
		if ( 0 === strpos( $code, 'invalid_' ) ) {
			WCAC_Limiter::hit( self::fail_bucket(), 5 * MINUTE_IN_SECONDS );
		}
		$response = new WP_REST_Response( array( 'error' => $code, 'error_description' => $description ), $status );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	public function rest_token( WP_REST_Request $request ) {
		if ( WCAC_Killswitch::is_paused() ) {
			$response = new WP_REST_Response( array( 'error' => 'temporarily_unavailable', 'error_description' => 'AI access is stopped on this site.' ), 503 );
			$response->header( 'Cache-Control', 'no-store' );
			return $response;
		}
		// Only failed attempts count, so other visitors behind the same address
		// (a CDN, a shared office) cannot use up a legitimate app's allowance.
		if ( WCAC_Limiter::over( self::fail_bucket(), 30 ) ) {
			return $this->oauth_error( 'too_many_requests', 'Too many failed token requests. Try again later.', 429 );
		}

		$params = $request->get_params();

		$auth = WCAC_Server::authorization_header( $request );
		if ( empty( $params['client_id'] ) && $auth && 0 === stripos( $auth, 'Basic ' ) ) {
			$decoded = base64_decode( trim( substr( $auth, 6 ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			if ( false !== $decoded && false !== strpos( $decoded, ':' ) ) {
				list( $id, $secret )     = explode( ':', $decoded, 2 );
				$params['client_id']     = rawurldecode( $id );
				$params['client_secret'] = rawurldecode( $secret );
			}
		}

		$client_id = isset( $params['client_id'] ) ? (string) $params['client_id'] : '';
		$secret    = isset( $params['client_secret'] ) ? (string) $params['client_secret'] : '';
		$client    = self::find_client( $client_id );

		// An app that registered itself has no secret: PKCE (required, S256) proves it started the sign-in,
		// and an administrator must have approved it. A client set up by hand must send its secret.
		if ( ! $client || ! $client->approved || ( ! $client->public && ( '' === $secret || ! hash_equals( $client->secret_hash, hash( 'sha256', $secret ) ) ) ) ) {
			return $this->oauth_error( 'invalid_client', 'Unknown client or wrong secret.', 401 );
		}

		$grant = isset( $params['grant_type'] ) ? $params['grant_type'] : '';
		if ( 'authorization_code' === $grant ) {
			return $this->grant_code( $client, $params );
		}
		if ( 'refresh_token' === $grant ) {
			return $this->grant_refresh( $client, $params );
		}
		return $this->oauth_error( 'unsupported_grant_type', 'Unsupported grant type.' );
	}

	private function grant_code( $client, array $params ) {
		global $wpdb;
		$table = $wpdb->prefix . 'wcac_codes';
		$code  = isset( $params['code'] ) ? (string) $params['code'] : '';
		$row   = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE code_hash = %s', $table, hash( 'sha256', $code ) ) );

		if ( ! $row || $row->used || strtotime( $row->expires_at . ' UTC' ) < time() || ! hash_equals( (string) $row->client_id, $client->client_id ) ) {
			return $this->oauth_error( 'invalid_grant', 'The code is invalid, used or expired.' );
		}
		if ( ! isset( $params['redirect_uri'] ) || $row->redirect_uri !== $params['redirect_uri'] ) {
			return $this->oauth_error( 'invalid_grant', 'redirect_uri does not match.' );
		}

		$verifier = isset( $params['code_verifier'] ) ? (string) $params['code_verifier'] : '';
		if ( '' === $verifier ) {
			return $this->oauth_error( 'invalid_request', 'code_verifier is required.' );
		}
		$computed = rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		if ( ! hash_equals( $row->code_challenge, $computed ) ) {
			return $this->oauth_error( 'invalid_grant', 'PKCE verification failed.' );
		}

		// Single use: only one request can flip used from 0 to 1.
		$claimed = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET used = 1 WHERE id = %d AND used = 0', $table, $row->id ) );
		if ( 1 !== (int) $claimed ) {
			return $this->oauth_error( 'invalid_grant', 'The code was already used.' );
		}

		return $this->issue_tokens( $client->client_id, (int) $row->user_id );
	}

	private function grant_refresh( $client, array $params ) {
		global $wpdb;
		$table = $wpdb->prefix . 'wcac_tokens';
		$token = isset( $params['refresh_token'] ) ? (string) $params['refresh_token'] : '';
		$row   = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE refresh_hash = %s AND client_id = %s', $table, hash( 'sha256', $token ), $client->client_id ) );

		if ( ! $row || $row->revoked || strtotime( $row->refresh_expires_at . ' UTC' ) < time() ) {
			return $this->oauth_error( 'invalid_grant', 'The refresh token is invalid, revoked or expired.' );
		}

		// Rotation: the old pair stops working the moment the new one is issued.
		$claimed = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET revoked = 1 WHERE id = %d AND revoked = 0', $table, $row->id ) );
		if ( 1 !== (int) $claimed ) {
			return $this->oauth_error( 'invalid_grant', 'The refresh token was already used.' );
		}

		return $this->issue_tokens( $client->client_id, (int) $row->user_id );
	}

	/**
	 * Creates an access token for an app that cannot sign in (a command-line tool, for example).
	 * It is stored only as a hash, belongs to the administrator who made it, follows the same
	 * rules as a signed-in connection, and ends on its date or when you disconnect all apps.
	 *
	 * @param int $user_id  The administrator creating it.
	 * @param int $days     How long it lasts.
	 * @return string The token. It cannot be read again.
	 */
	public static function issue_access_token( $user_id, $days ) {
		global $wpdb;
		$days    = max( 1, min( 365, (int) $days ) );
		$access  = wp_generate_password( 64, false, false );
		$expires = gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS );
		$wpdb->insert(
			$wpdb->prefix . 'wcac_tokens',
			array(
				'access_hash'        => hash( 'sha256', $access ),
				'refresh_hash'       => hash( 'sha256', wp_generate_password( 64, false, false ) ), // Never handed out: this token has no refresh.
								'user_id'            => (int) $user_id,
				'access_expires_at'  => $expires,
				'refresh_expires_at' => $expires,
				'revoked'            => 0,
				'created_at'         => current_time( 'mysql', true ),
				'client_name'        => 'Access token',
			)
		);
		return $access;
	}

	private function issue_tokens( $client_id, $user_id ) {
		global $wpdb;
		$access  = wp_generate_password( 64, false, false );
		$refresh = wp_generate_password( 64, false, false );

		$wpdb->insert(
			$wpdb->prefix . 'wcac_tokens',
			array(
				'access_hash'        => hash( 'sha256', $access ),
				'refresh_hash'       => hash( 'sha256', $refresh ),
				'client_id'          => $client_id,
				'user_id'            => $user_id,
				'access_expires_at'  => gmdate( 'Y-m-d H:i:s', time() + self::ACCESS_TTL ),
				'refresh_expires_at' => gmdate( 'Y-m-d H:i:s', time() + self::REFRESH_TTL ),
				'revoked'            => 0,
				'created_at'         => current_time( 'mysql', true ),
			)
		);

		$response = new WP_REST_Response(
			array(
				'access_token'  => $access,
				'token_type'    => 'Bearer',
				'expires_in'    => self::ACCESS_TTL,
				'refresh_token' => $refresh,
				'scope'         => 'mcp',
			),
			200
		);
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/**
	 * @return array|false { user_id, client_id, token_id, client_name } for a live access token, else false.
	 */
	public static function validate_access_token( $token ) {
		global $wpdb;
		if ( '' === $token ) {
			return false;
		}
		$table = $wpdb->prefix . 'wcac_tokens';
		$row   = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE access_hash = %s', $table, hash( 'sha256', $token ) ) );

		if ( ! $row || $row->revoked || strtotime( $row->access_expires_at . ' UTC' ) < time() ) {
			return false;
		}
		if ( ! user_can( (int) $row->user_id, 'manage_options' ) ) {
			return false;
		}

		// Note when and where the token was last used. Once a minute is enough, so a busy app
		// does not write to the database on every call.
		$ip = substr( WCAC_Limiter::visitor_ip(), 0, 45 );
		if ( $ip !== (string) $row->last_ip || empty( $row->last_used_at ) || strtotime( $row->last_used_at . ' UTC' ) < time() - MINUTE_IN_SECONDS ) {
			$wpdb->update(
				$table,
				array(
					'last_used_at' => current_time( 'mysql', true ),
					'last_ip'      => $ip,
				),
				array( 'id' => $row->id ),
				array( '%s', '%s' ),
				array( '%d' )
			);
		}

		return array(
			'client_id'   => (string) $row->client_id,
			'user_id'     => (int) $row->user_id,
			'token_id'    => (int) $row->id,
			'client_name' => (string) $row->client_name,
		);
	}

	/** Remembers which AI app a token belongs to, as it announced itself on initialize. */
	public static function set_token_client_name( $token_id, $name ) {
		global $wpdb;
		$wpdb->update( $wpdb->prefix . 'wcac_tokens', array( 'client_name' => substr( $name, 0, 64 ) ), array( 'id' => (int) $token_id ), array( '%s' ), array( '%d' ) );
	}
}
