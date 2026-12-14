<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The MCP endpoint (JSON-RPC 2.0 over a single POST route). It exposes every
 * registered ability, but only the ones the permission table allows:
 * tools/list shows just those, and tools/call checks again before running.
 */
class WCAC_Server {

	const RATE_LIMIT_PER_MINUTE = 120;

	/** Calls per minute one app may make. Filter: wcac_rate_limit_per_minute. */
	public static function rate_limit() {
		return max( 1, (int) apply_filters( 'wcac_rate_limit_per_minute', self::RATE_LIMIT_PER_MINUTE ) );
	}

	private static $instance = null;

	/** @var array|null { user_id, client_id, token_id } resolved from the bearer token. */
	private $auth = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_route' ) );
		// WordPress rebuilds the Allow header from the routes the caller may use, which for a caller without a token would say GET and DELETE. Ours takes POST.
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'fix_allow_header' ), 20, 3 );
	}

	public function register_route() {
		register_rest_route(
			'windcodex-agent-control/v1',
			'/ping',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_ping' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			'windcodex-agent-control/v1',
			'/mcp',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'handle_request' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				// Some clients probe for a streaming connection (GET) or try to end a session (DELETE).
				// This server offers neither, and the MCP spec says to answer 405 so they carry on without.
				array(
					'methods'             => 'GET, DELETE',
					'callback'            => array( __CLASS__, 'method_not_allowed' ),
					'permission_callback' => '__return_true',
				),
			)
		);
	}

	public static function fix_allow_header( $response, $server, $request ) {
		if ( $response instanceof WP_HTTP_Response && 405 === $response->get_status() && '/windcodex-agent-control/v1/mcp' === $request->get_route() ) {
			$response->header( 'Allow', 'POST' );
		}
		return $response;
	}

	public static function method_not_allowed() {
		$response = new WP_REST_Response( array( 'error' => 'method_not_allowed', 'message' => 'This server only accepts POST.' ), 405 );
		$response->header( 'Allow', 'POST' );
		return $response;
	}

	/** Lets the Settings tab check that Authorization headers reach PHP. Reveals nothing else. */
	public static function rest_ping( WP_REST_Request $request ) {
		return array( 'authorization_received' => '' !== self::authorization_header( $request ) );
	}

	/**
	 * The Authorization header, including the copies some servers leave behind
	 * when they strip the original (Apache with CGI/FastCGI sets
	 * REDIRECT_HTTP_AUTHORIZATION, and Apache modules expose it separately).
	 */
	public static function authorization_header( WP_REST_Request $request ) {
		$header = $request->get_header( 'authorization' );
		if ( $header ) {
			return (string) $header;
		}
		if ( ! empty( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
			return sanitize_text_field( wp_unslash( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) );
		}
		if ( function_exists( 'apache_request_headers' ) ) {
			foreach ( (array) apache_request_headers() as $name => $value ) {
				if ( 0 === strcasecmp( $name, 'authorization' ) && '' !== $value ) {
					return sanitize_text_field( $value );
				}
			}
		}
		return '';
	}

	public function check_permission( WP_REST_Request $request ) {
		// The small settings every call reads, fetched together in one query.
		wp_prime_option_caches( array( 'wcac_paused', 'wcac_ip_source', 'wcac_destructive_unlocked' ) );
		if ( WCAC_Killswitch::is_paused() ) {
			return new WP_Error( 'wcac_paused', WCAC_Killswitch::message(), array( 'status' => 503 ) );
		}
		$header = self::authorization_header( $request );
		$token  = ( $header && 0 === stripos( $header, 'Bearer ' ) ) ? trim( substr( $header, 7 ) ) : '';
		$auth   = WCAC_OAuth::validate_access_token( $token );

		if ( $auth ) {
			$this->auth = $auth;
			$agent_ua   = $request->get_header( 'user_agent' );
			WCAC_Activity::set_app( WCAC_Activity::friendly_app( $auth['client_name'], (string) $agent_ua ) );
			return true;
		}

		header( 'WWW-Authenticate: Bearer resource_metadata="' . esc_url_raw( WCAC_OAuth::resource_metadata_url() ) . '"' );
		return new WP_Error( 'wcac_unauthorized', 'Missing or invalid access token.', array( 'status' => 401 ) );
	}

	public function handle_request( WP_REST_Request $request ) {
		$body = $request->get_json_params();

		if ( empty( $body ) || ! is_array( $body ) || ! isset( $body['method'] ) ) {
			return $this->rpc_error( null, -32600, 'Invalid Request' );
		}

		// A notification has no id and expects no body back.
		if ( ! array_key_exists( 'id', $body ) ) {
			return new WP_REST_Response( null, 202 );
		}

		$id     = $body['id'];
		$params = isset( $body['params'] ) && is_array( $body['params'] ) ? $body['params'] : array();

		switch ( $body['method'] ) {
			case 'initialize':
				// Remember which AI app this connection is, so the activity log can name it.
				if ( ! empty( $params['clientInfo']['name'] ) && is_string( $params['clientInfo']['name'] ) ) {
					$client_name = sanitize_text_field( $params['clientInfo']['name'] );
					WCAC_OAuth::set_token_client_name( $this->auth['token_id'], $client_name );
					WCAC_Activity::set_app( WCAC_Activity::friendly_app( $client_name, '' ) );
				}
				return $this->rpc_result(
					$id,
					array(
						'protocolVersion' => '2025-06-18',
						'serverInfo'      => array(
							'name'    => get_bloginfo( 'name' ) . ' (AI Agent Control)',
							'version' => WCAC_VERSION,
						),
						'capabilities'    => array( 'tools' => new stdClass() ),
					)
				);

			case 'ping':
				return $this->rpc_result( $id, new stdClass() );

			case 'tools/list':
				return $this->rpc_result( $id, array( 'tools' => $this->list_tools() ) );

			case 'tools/call':
				return $this->rpc_result( $id, $this->call_tool( $params ) );
		}

		return $this->rpc_error( $id, -32601, 'Method not found: ' . $body['method'] );
	}

	/* ---------- Tools ---------- */

	/**
	 * MCP tool names allow letters, digits, "_" and "-", so "/" in an ability
	 * name becomes "__". Names over 64 characters are shortened with a hash.
	 */
	public static function mcp_name( $ability_name ) {
		$name = str_replace( '/', '__', $ability_name );
		$name = preg_replace( '/[^A-Za-z0-9_-]/', '_', $name );
		if ( strlen( $name ) > 64 ) {
			$name = substr( $name, 0, 55 ) . '_' . substr( md5( $ability_name ), 0, 8 );
		}
		return $name;
	}

	private function decision_for( array $tool, array $levels, $settings ) {
		$level = isset( $levels[ $tool['name'] ] ) ? $levels[ $tool['name'] ] : WCAC_Permissions::LEVEL_NONE;
		return WCAC_Permissions::decide_for_tool( $tool, $level, (bool) $settings->allow_destructive, WCAC_Permissions::is_destructive_unlocked() );
	}

	private function list_tools() {
		$settings = WCAC_Permissions::settings();
		// Past the end date no tools are listed, and a call is refused with the reason.
		if ( ! WCAC_Schedule::status( $settings )['allowed'] ) {
			return array();
		}
		$levels = WCAC_Permissions::get_levels();
		$out    = array();

		foreach ( WCAC_Registry::get_tools() as $tool ) {
			$decision = $this->decision_for( $tool, $levels, $settings );
			if ( ! $decision['allowed'] ) {
				continue;
			}

			$schema = $tool['ability']->get_input_schema();
			if ( empty( $schema ) || ! is_array( $schema ) ) {
				$schema = array( 'type' => 'object' );
			}
			if ( isset( $schema['properties'] ) && empty( $schema['properties'] ) ) {
				$schema['properties'] = new stdClass();
			}

			$out[] = array(
				'name'        => self::mcp_name( $tool['name'] ),
				'title'       => $tool['label'],
				'description' => $tool['description'],
				'inputSchema' => $schema,
				'annotations' => array(
					'readOnlyHint'    => 'read' === $tool['tier'],
					'destructiveHint' => 'destructive' === $tool['tier'],
				),
			);
		}

		return $out;
	}

	private function call_tool( array $params ) {
		$started   = microtime( true );
		$requested = isset( $params['name'] ) ? (string) $params['name'] : '';
		$arguments = isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array();

		$found = null;
		foreach ( WCAC_Registry::get_tools() as $tool ) {
			if ( self::mcp_name( $tool['name'] ) === $requested ) {
				$found = $tool;
				break;
			}
		}

		if ( ! $found ) {
			return $this->tool_error( 'Unknown tool.' );
		}

		$settings = WCAC_Permissions::settings();
		$when     = WCAC_Schedule::status( $settings );
		if ( ! $when['allowed'] ) {
			WCAC_Activity::record( $found['name'], $found['tier'], 'denied', $when['reason'] );
			return $this->tool_error( $when['message'] );
		}

		// One allowance for each connected app.
		$bucket = 'app_' . ( '' !== $this->auth['client_id'] ? $this->auth['client_id'] : 'token_' . $this->auth['token_id'] );
		if ( ! WCAC_Limiter::check( $bucket, self::rate_limit(), MINUTE_IN_SECONDS ) ) {
			WCAC_Activity::record( $found['name'], $found['tier'], 'rate_limited' );
			return $this->tool_error( 'Rate limit exceeded. Wait about ' . max( 1, WCAC_Limiter::seconds_until_reset( $bucket ) ) . ' seconds and try again.' );
		}

		$decision = $this->decision_for( $found, WCAC_Permissions::get_levels(), $settings );

		if ( ! $decision['allowed'] ) {
			WCAC_Activity::record( $found['name'], $found['tier'], 'denied', $decision['reason'] );
			return $this->tool_error( 'Not allowed: ' . $this->explain( $decision['reason'] ) );
		}

		// Run as the administrator who approved this app, so the ability's own
		// capability checks still apply on top of the permission table.
		wp_set_current_user( $this->auth['user_id'] );

		$ability = $found['ability'];
		$input   = ( empty( $arguments ) && empty( $ability->get_input_schema() ) ) ? null : $arguments;
		// A tool from another plugin runs without the capabilities that administer the site (plugins, themes, users, files, core).
		$limit = 0 !== strpos( $found['name'], 'windcodex-agent-control/' );
		if ( $limit ) {
			add_filter( 'user_has_cap', array( 'WCAC_Permissions', 'limit_caps' ), PHP_INT_MAX );
		}
		try {
			$result = $ability->execute( $input );
		} finally {
			if ( $limit ) {
				remove_filter( 'user_has_cap', array( 'WCAC_Permissions', 'limit_caps' ), PHP_INT_MAX );
			}
		}
		$ms      = (int) round( ( microtime( true ) - $started ) * 1000 );

		if ( is_wp_error( $result ) ) {
			WCAC_Activity::record( $found['name'], $found['tier'], 'error', $result->get_error_code(), $ms );
			return $this->tool_error( $result->get_error_message() );
		}

		$text   = is_string( $result ) ? $result : wp_json_encode( $result );
		$reason = '';

		if ( $settings->redact && WCAC_Redactor::applies( $found['name'] ) ) {
			$redacted = WCAC_Redactor::redact_result( $text );
			$text     = $redacted['text'];
			$reason   = $redacted['changed'] ? 'redacted' : $reason;
		}

		WCAC_Activity::record( $found['name'], $found['tier'], 'ok', $reason, $ms );

		return array(
			'content' => array(
				array(
					'type' => 'text',
					'text' => $text,
				),
			),
		);
	}

	private function explain( $reason ) {
		$map = array(
			'no_access'                    => 'AI apps have no access to that tool.',
			'write_access_required'        => 'that tool changes the site and AI apps only have read access to it.',
			'destructive_locked_site_wide' => 'destructive tools are locked on this site.',
			'destructive_switch_off'       => 'AI apps have not been allowed to use destructive tools.',
			'blocked_meta_tool'                  => 'that tool runs other tools and would bypass permissions, so it is never available to AI apps.',
			'blocked_admin_tool'                 => 'that tool administers the site (plugins, themes, users, settings or code), so it is never available to AI apps.',
		);
		return isset( $map[ $reason ] ) ? $map[ $reason ] : $reason;
	}

	private function tool_error( $message ) {
		return array(
			'content' => array( array( 'type' => 'text', 'text' => $message ) ),
			'isError' => true,
		);
	}

	private function rpc_result( $id, $result ) {
		return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $result ), 200 );
	}

	private function rpc_error( $id, $code, $message ) {
		return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => $code, 'message' => $message ) ), 200 );
	}
}
