<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The AI Agent Control menu: the menu entry, the assets and every form handler. The
 * screens themselves are drawn by WCAC_Admin_UI.
 */
class WCAC_Admin {

	const PAGE = 'ai-agent-control';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'redirect_old_url' ), 1 );
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_filter( 'submenu_file', array( $this, 'current_submenu' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WCAC_PLUGIN_FILE ), array( $this, 'action_links' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'admin_post_wcac_save_permissions', array( $this, 'handle_save_permissions' ) );
		add_action( 'admin_post_wcac_save_access_settings', array( $this, 'handle_save_access_settings' ) );
		add_action( 'admin_post_wcac_reset_access', array( $this, 'handle_reset_access' ) );
		add_action( 'admin_post_wcac_save_tiers', array( $this, 'handle_save_tiers' ) );
		add_action( 'admin_post_wcac_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_wcac_apply_preset', array( $this, 'handle_apply_preset' ) );
		add_action( 'admin_post_wcac_regen_secret', array( $this, 'handle_regen_secret' ) );
		add_action( 'admin_post_wcac_create_token', array( $this, 'handle_create_token' ) );
		add_action( 'admin_post_wcac_test_connection', array( $this, 'handle_test_connection' ) );
		add_action( 'admin_post_wcac_disconnect_all', array( $this, 'handle_disconnect_all' ) );
		add_action( 'admin_post_wcac_knowledge_add_page', array( $this, 'handle_knowledge_add_page' ) );
		add_action( 'admin_post_wcac_knowledge_add_note', array( $this, 'handle_knowledge_add_note' ) );
		add_action( 'admin_post_wcac_knowledge_remove', array( $this, 'handle_knowledge_remove' ) );
		add_action( 'admin_post_wcac_stop_all', array( $this, 'handle_stop_all' ) );
		add_action( 'admin_post_wcac_resume_all', array( $this, 'handle_resume_all' ) );
		add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 90 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_bar_style' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'admin_bar_style' ) );
	}

	/**
	 * Styles the admin bar item: its icon, and red while The agent is stopped so it cannot be missed.
	 * Added to WordPress's own admin bar stylesheet, only for users who see the item.
	 */
	public function admin_bar_style() {
		if ( ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$css = WCAC_Icons::admin_bar_css();
		if ( WCAC_Killswitch::is_paused() ) {
			$css .= '#wpadminbar .wcac-ab-paused > a.ab-item{background:#b32d2e !important;color:#fff !important}';
		}
		wp_add_inline_style( 'admin-bar', $css );
	}

	/** The kill switch, one click away on every admin screen. */
	public function admin_bar( $bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$paused = WCAC_Killswitch::is_paused();
		$action = $paused ? 'wcac_resume_all' : 'wcac_stop_all';
		$bar->add_node(
			array(
				'id'    => 'wcac-killswitch',
				'title' => $paused
					? WCAC_Icons::admin_bar_icon( 'player-pause' ) . esc_html__( 'Agent stopped: resume', 'windcodex-ai-agent-control' )
					: WCAC_Icons::admin_bar_icon( 'shield' ) . esc_html__( 'Stop agent', 'windcodex-ai-agent-control' ),
				'href'  => wp_nonce_url( admin_url( 'admin-post.php?action=' . $action ), $action ),
				'meta'  => array(
					'title'   => $paused ? __( 'Let AI apps connect again', 'windcodex-ai-agent-control' ) : __( 'Disconnect every AI app and refuse all calls until you resume', 'windcodex-ai-agent-control' ),
					'onclick' => $paused ? '' : 'return confirm(' . wp_json_encode( __( 'Stop the agent and disconnect every app?', 'windcodex-ai-agent-control' ) ) . ');',
					'class'   => $paused ? 'wcac-ab-paused' : '',
				),
			)
		);
	}

	/** Stops all AI access: pause and disconnect all apps. */
	public function handle_stop_all() {
		$this->require_admin();
		check_admin_referer( 'wcac_stop_all' );
		WCAC_Killswitch::stop( get_current_user_id() );
		wp_safe_redirect( self::url( array( 'tab' => 'access', 'wcac_notice' => 'stopped' ) ) );
		exit;
	}

	public function handle_resume_all() {
		$this->require_admin();
		check_admin_referer( 'wcac_resume_all' );
		WCAC_Killswitch::resume();
		wp_safe_redirect( self::url( array( 'tab' => 'access', 'wcac_notice' => 'resumed' ) ) );
		exit;
	}

	private function stash_secret( $secret ) {
		set_transient( 'wcac_secret_' . get_current_user_id(), $secret, 5 * MINUTE_IN_SECONDS );
	}

	/** One-time display of a new access token, kept briefly and deleted once shown. */
	public static function take_token() {
		$key   = 'wcac_token_' . get_current_user_id();
		$token = get_transient( $key );
		if ( $token ) {
			delete_transient( $key );
		}
		return $token ? $token : '';
	}

	/** One-time display of a new secret, kept briefly and deleted once shown. */
	public static function take_secret() {
		$key    = 'wcac_secret_' . get_current_user_id();
		$secret = get_transient( $key );
		if ( $secret ) {
			delete_transient( $key );
		}
		return $secret ? $secret : '';
	}

	/** Where the menu sits: right after WooCommerce's Marketing (58), or before Appearance without WooCommerce. */
	const MENU_POSITION = '58.001';

	/** The screen's hook name, as WordPress builds it for a top-level menu. */
	const SCREEN = 'toplevel_page_ai-agent-control';

	/**
	 * A top-level menu, with one entry for each tab. Every entry opens the same screen; the tab is a
	 * query argument, so a bookmark to any tab keeps working.
	 */
	public function add_menu() {
		add_menu_page(
			__( 'AI Agent Control', 'windcodex-ai-agent-control' ),
			__( 'AI Agent Control', 'windcodex-ai-agent-control' ),
			'manage_options',
			self::PAGE,
			array( 'WCAC_Admin_UI', 'render' ),
			WCAC_Icons::menu_icon(),
			self::MENU_POSITION
		);
		add_submenu_page( self::PAGE, __( 'AI Agent', 'windcodex-ai-agent-control' ), __( 'AI Agent', 'windcodex-ai-agent-control' ), 'manage_options', self::PAGE, array( 'WCAC_Admin_UI', 'render' ) );
		add_submenu_page( self::PAGE, __( 'Knowledge', 'windcodex-ai-agent-control' ), __( 'Knowledge', 'windcodex-ai-agent-control' ), 'manage_options', self::PAGE . '&tab=knowledge', '__return_null' );
	}

	/** Highlights the menu entry for the tab that is open. */
	public function current_submenu( $submenu_file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		if ( ! isset( $_GET['page'] ) || self::PAGE !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return $submenu_file;
		}
		return 'knowledge' === WCAC_Admin_UI::current_tab() ? self::PAGE . '&tab=knowledge' : self::PAGE;
	}

	/**
	 * The screen used to live under Settings. Links saved from then (bookmarks, emails, chat buttons)
	 * are sent to the same tab here.
	 */
	public function redirect_old_url() {
		global $pagenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		if ( 'options-general.php' !== $pagenow || ! isset( $_GET['page'] ) || self::PAGE !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}
		$args = array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only navigation; only known keys are carried over.
		foreach ( array( 'tab', 'section', 'show', 'q', 'risk', 'period', 'new', 'wcac_notice', 'days' ) as $key ) {
			if ( isset( $_GET[ $key ] ) ) {
				$args[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( self::url( $args ) );
		exit;
	}

	/** A Settings link next to the plugin on the Plugins screen. */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'windcodex-ai-agent-control' ) . '</a>' );
		return $links;
	}

	/** Marks this plugin's screen so the console can run edge to edge. */
	public function body_class( $classes ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && self::SCREEN === $screen->id ) {
			$classes .= ' wcac-screen';
		}
		return $classes;
	}

	/**
	 * Version string for an asset: the plugin version plus the file's last change. The address
	 * changes whenever the file does, so browsers and CDNs never keep serving an old stylesheet.
	 */
	private static function asset_version( $file ) {
		$path = WCAC_PLUGIN_DIR . $file;
		$time = file_exists( $path ) ? (int) filemtime( $path ) : 0;
		return $time ? WCAC_VERSION . '.' . $time : WCAC_VERSION;
	}

	/** Loads the stylesheet and script on this plugin's screen only. */
	public function enqueue_assets( $hook ) {
		if ( self::SCREEN !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wcac-admin', plugins_url( 'assets/admin.css', WCAC_PLUGIN_FILE ), array( 'dashicons' ), self::asset_version( 'assets/admin.css' ) );
		wp_enqueue_style( 'wcac-pro-tab', plugins_url( 'assets/pro-tab.css', WCAC_PLUGIN_FILE ), array( 'wcac-admin' ), self::asset_version( 'assets/pro-tab.css' ) );
		wp_enqueue_script( 'wcac-admin', plugins_url( 'assets/admin.js', WCAC_PLUGIN_FILE ), array(), self::asset_version( 'assets/admin.js' ), true );
	}

	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	private function knowledge_back( $ok, $message ) {
		set_transient( 'wcac_knowledge_result', array( 'ok' => $ok, 'message' => $message ), MINUTE_IN_SECONDS );
		wp_safe_redirect( self::url( array( 'tab' => 'knowledge', 'wcac_notice' => 'knowledge_result' ) ) );
		exit;
	}

	public function handle_knowledge_add_page() {
		$this->require_admin();
		check_admin_referer( 'wcac_knowledge_add_page' );
		$ids   = isset( $_POST['post_ids'] ) && is_array( $_POST['post_ids'] ) ? array_filter( array_map( 'absint', wp_unslash( $_POST['post_ids'] ) ) ) : array();
		$added = 0;
		$error = __( 'Choose at least one page or post.', 'windcodex-ai-agent-control' );
		foreach ( $ids as $id ) {
			$result = WCAC_Knowledge::add_page( $id );
			if ( is_wp_error( $result ) ) {
				$error = $result->get_error_message();
			} else {
				++$added;
			}
		}
		if ( ! $added ) {
			$this->knowledge_back( false, $error );
		}
		/* translators: %d: number of pages and posts */
		$message = sprintf( _n( '%d item shared.', '%d items shared.', $added, 'windcodex-ai-agent-control' ), $added );
		if ( $added < count( $ids ) ) {
			$message .= ' ' . $error;
		}
		$this->knowledge_back( true, $message );
	}

	public function handle_knowledge_add_note() {
		$this->require_admin();
		check_admin_referer( 'wcac_knowledge_add_note' );
		$result = WCAC_Knowledge::add_note(
			isset( $_POST['note_title'] ) ? sanitize_text_field( wp_unslash( $_POST['note_title'] ) ) : '',
			isset( $_POST['note_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note_text'] ) ) : ''
		);
		if ( is_wp_error( $result ) ) {
			$this->knowledge_back( false, $result->get_error_message() );
		}
		$this->knowledge_back( true, __( 'Note shared. AI apps with the knowledge tools can now read it.', 'windcodex-ai-agent-control' ) );
	}

	public function handle_knowledge_remove() {
		$this->require_admin();
		check_admin_referer( 'wcac_knowledge_remove' );
		$removed = WCAC_Knowledge::remove( isset( $_POST['entry_id'] ) ? sanitize_key( wp_unslash( $_POST['entry_id'] ) ) : '' );
		$this->knowledge_back( $removed, $removed ? __( 'Removed. AI apps can no longer read it.', 'windcodex-ai-agent-control' ) : __( 'That item was already removed.', 'windcodex-ai-agent-control' ) );
	}

	private function require_admin() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'windcodex-ai-agent-control' ), 403 );
		}
	}

	/* ---------- Form handlers ---------- */

	/** A redirect to a section of the AI access screen. */
	private function access_back( $section, $notice ) {
		wp_safe_redirect( self::url( array( 'tab' => 'access', 'section' => $section, 'wcac_notice' => $notice ) ) );
		exit;
	}

	public function handle_save_permissions() {
		$this->require_admin();
		check_admin_referer( 'wcac_save_permissions' );

		// Only accept levels for tools that exist right now, and only known levels.
		$known    = wp_list_pluck( WCAC_Registry::get_tools(), 'name' );
		$posted   = isset( $_POST['levels'] ) && is_array( $_POST['levels'] ) ? map_deep( wp_unslash( $_POST['levels'] ), 'sanitize_text_field' ) : array();
		$accepted = array();
		foreach ( $posted as $ability => $level ) {
			$ability = (string) $ability;
			$level   = sanitize_key( $level );
			if ( in_array( $ability, $known, true ) && in_array( $level, WCAC_Permissions::levels(), true ) ) {
				$accepted[ $ability ] = $level;
			}
		}
		WCAC_Permissions::set_levels( $accepted );
		WCAC_Permissions::save_settings( array( 'chosen' => 1 ) );

		$this->access_back( 'permissions', 'permissions_saved' );
	}

	/** Saves the safety settings and the expiry, not the permissions. */
	public function handle_save_access_settings() {
		$this->require_admin();
		check_admin_referer( 'wcac_save_access_settings' );

		// Safety and Manage post here. Each saves only its own fields, so neither resets the other.
		if ( isset( $_POST['part'] ) && 'manage' === sanitize_key( wp_unslash( $_POST['part'] ) ) ) {
			WCAC_Permissions::save_settings( array( 'redirect_uris' => isset( $_POST['redirect_uris'] ) ? WCAC_OAuth::clean_allowlist( sanitize_textarea_field( wp_unslash( $_POST['redirect_uris'] ) ) ) : '' ) );
			$this->access_back( 'manage', 'saved' );
		}

		$settings = WCAC_Permissions::settings();
		$changes  = array(
			'allow_destructive' => ! empty( $_POST['allow_destructive'] ) ? 1 : 0,
			'redact'            => ! empty( $_POST['redact'] ) ? 1 : 0,
		);

		// Expiry: keep what is there, or one of the quick choices, or a date typed in site time.
		$choice  = isset( $_POST['expiry'] ) ? sanitize_key( wp_unslash( $_POST['expiry'] ) ) : 'keep';
		$expires = $settings->expires_at;
		if ( 'custom' === $choice ) {
			$custom = WCAC_Schedule::expiry_from_local( isset( $_POST['expires_custom'] ) ? sanitize_text_field( wp_unslash( $_POST['expires_custom'] ) ) : '' );
			if ( false !== $custom ) {
				$expires = $custom;
			}
		} elseif ( 'keep' !== $choice ) {
			$preset = WCAC_Schedule::expiry_from_preset( $choice );
			if ( false !== $preset ) {
				$expires = $preset;
			}
		}
		$changes['expires_at'] = $expires;

		WCAC_Permissions::save_settings( $changes );
		update_option( WCAC_Permissions::OPTION_DESTRUCTIVE_UNLOCK, ! empty( $_POST['unlock'] ) ? 1 : 0, false );
		$this->access_back( 'safety', 'saved' );
	}

	/** Signs every app out and puts access back to how it was on activation. */
	public function handle_reset_access() {
		$this->require_admin();
		check_admin_referer( 'wcac_reset_access' );

		WCAC_Permissions::reset();
		$this->access_back( 'connect', 'reset' );
	}

	/** Creates an access token for an app that cannot sign in. Shown once. */
	public function handle_create_token() {
		$this->require_admin();
		check_admin_referer( 'wcac_create_token' );

		$days = isset( $_POST['token_days'] ) ? absint( $_POST['token_days'] ) : 90;
		if ( ! in_array( $days, array( 30, 90, 365 ), true ) ) {
			$days = 90;
		}
		$token = WCAC_OAuth::issue_access_token( get_current_user_id(), $days );
		set_transient( 'wcac_token_' . get_current_user_id(), $token, 5 * MINUTE_IN_SECONDS );

		$this->access_back( 'connect', 'token_created' );
	}

	public function handle_regen_secret() {
		$this->require_admin();
		check_admin_referer( 'wcac_regen_secret' );

		$creds = WCAC_OAuth::issue_credentials();
		$this->stash_secret( $creds['secret'] );

		$this->access_back( 'connect', 'secret_regenerated' );
	}

	public function handle_disconnect_all() {
		$this->require_admin();
		check_admin_referer( 'wcac_disconnect_all' );

		WCAC_OAuth::revoke_all();

		$this->access_back( 'connect', 'revoked' );
	}

	public function handle_save_tiers() {
		$this->require_admin();
		check_admin_referer( 'wcac_save_tiers' );

		$known  = wp_list_pluck( WCAC_Registry::get_tools(), 'name' );
		$posted = isset( $_POST['tiers'] ) && is_array( $_POST['tiers'] ) ? map_deep( wp_unslash( $_POST['tiers'] ), 'sanitize_text_field' ) : array();

		// Keep overrides for tools that are not installed right now, so
		// deactivating a plugin does not wipe the owner's ratings for it.
		$overrides = array_diff_key( WCAC_Tiers::get_overrides(), array_flip( $known ) );

		foreach ( $posted as $ability => $tier ) {
			$ability = (string) $ability;
			$tier    = sanitize_key( $tier );
			if ( in_array( $ability, $known, true ) && in_array( $tier, WCAC_Tiers::all(), true ) ) {
				$overrides[ $ability ] = $tier;
			}
		}

		update_option( WCAC_Tiers::OPTION_OVERRIDES, $overrides, false );
		WCAC_Registry::flush();

		wp_safe_redirect( self::url( array( 'tab' => 'settings', 'section' => 'tools', 'wcac_notice' => 'tiers_saved' ) ) );
		exit;
	}

	/**
	 * Replaces the whole permission table with a preset. The safety settings are left alone.
	 */
	public function handle_apply_preset() {
		$this->require_admin();
		check_admin_referer( 'wcac_apply_preset' );

		$preset = isset( $_POST['preset'] ) ? sanitize_key( wp_unslash( $_POST['preset'] ) ) : '';
		if ( ! isset( WCAC_Presets::available( WCAC_Registry::get_tools() )[ $preset ] ) ) {
			$this->access_back( 'permissions', 'preset_invalid' );
		}

		WCAC_Permissions::set_levels( WCAC_Presets::build( $preset, WCAC_Registry::get_tools() ) );
		WCAC_Permissions::save_settings( array( 'chosen' => 1 ) );

		$this->access_back( 'permissions', 'preset_applied' );
	}

	const CHECK_TRANSIENT = 'wcac_connection_check';

	/** The three live checks of the server: Authorization header, and both sign-in discovery addresses. */
	private function run_site_checks() {
		$args    = array( 'timeout' => 10, 'sslverify' => apply_filters( 'https_local_ssl_verify', false ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a WordPress core filter.
		$results = array();

		$ping = wp_remote_post(
			rest_url( 'windcodex-agent-control/v1/ping' ),
			array_merge( $args, array( 'headers' => array( 'Authorization' => 'Bearer wcac-self-test' ) ) )
		);
		$body = is_wp_error( $ping ) ? null : json_decode( wp_remote_retrieve_body( $ping ), true );
		if ( is_wp_error( $ping ) ) {
			$results['header'] = array( 'unknown', sprintf( /* translators: %s: error message */ __( 'Authorization header: %s', 'windcodex-ai-agent-control' ), $ping->get_error_message() ) );
		} elseif ( ! empty( $body['authorization_received'] ) ) {
			$results['header'] = array( 'ok', __( 'The Authorization header reaches WordPress.', 'windcodex-ai-agent-control' ) );
		} else {
			$results['header'] = array( 'bad', __( 'Your server removes the Authorization header, so every call from an AI app will return 401. Add this line to .htaccess, inside the mod_rewrite block under RewriteEngine On: RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]. On Nginx, add: fastcgi_param HTTP_AUTHORIZATION $http_authorization;', 'windcodex-ai-agent-control' ) );
		}

		foreach ( array( 'oauth-authorization-server', 'oauth-protected-resource' ) as $name ) {
			$response = wp_remote_get( home_url( '/.well-known/' . $name . WCAC_OAuth::SUFFIX ), $args );
			$json     = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
			$key      = 'wk_' . $name;
			if ( is_wp_error( $response ) ) {
				$results[ $key ] = array( 'unknown', '/.well-known/' . $name . WCAC_OAuth::SUFFIX . ': ' . $response->get_error_message() );
			} elseif ( is_array( $json ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
				/* translators: %s: address path */
				$results[ $key ] = array( 'ok', sprintf( __( '%s answers with JSON.', 'windcodex-ai-agent-control' ), '/.well-known/' . $name . WCAC_OAuth::SUFFIX ) );
			} else {
				/* translators: %s: address path */
				$results[ $key ] = array( 'bad', sprintf( __( '%s does not reach WordPress. Some Nginx setups, security plugins and CDNs block paths that start with a dot.', 'windcodex-ai-agent-control' ), '/.well-known/' . $name . WCAC_OAuth::SUFFIX ) );
			}
		}

		return $results;
	}

	/** Tests the access settings, then the server. Shown on the Connection page. */
	public function handle_test_connection() {
		$this->require_admin();
		check_admin_referer( 'wcac_test_connection' );

		$rows = WCAC_Admin_UI::access_checks();
		$server = $this->run_site_checks();
		set_transient( self::CHECK_TRANSIENT, $server, HOUR_IN_SECONDS ); // For the support information box.
		foreach ( $server as $check ) {
			$rows[] = array( $check[0], $check[1] );
		}
		set_transient( 'wcac_test_' . get_current_user_id(), array( 'time' => time(), 'rows' => $rows ), 5 * MINUTE_IN_SECONDS );

		$this->access_back( 'connect', 'tested' );
	}

	public function handle_save_settings() {
		$this->require_admin();
		check_admin_referer( 'wcac_save_settings' );

		// Each section saves only its own fields, so saving one never resets the other.
		$section = isset( $_POST['section'] ) && 'advanced' === sanitize_key( wp_unslash( $_POST['section'] ) ) ? 'advanced' : 'general';
		if ( 'advanced' === $section ) {
			$source = isset( $_POST['ip_source'] ) ? sanitize_key( wp_unslash( $_POST['ip_source'] ) ) : 'direct';
			update_option( WCAC_Limiter::OPTION_SOURCE, isset( WCAC_Limiter::ip_sources()[ $source ] ) ? $source : 'direct', false );
		} else {
			update_option( WCAC_Cleanup::OPTION_REMOVE_DATA, ! empty( $_POST['remove_data'] ) ? 1 : 0, false );
			update_option( 'wcac_dcr_enabled', ! empty( $_POST['dcr'] ) ? 1 : 0, false );
		}

		wp_safe_redirect( self::url( array( 'tab' => 'settings', 'section' => $section, 'wcac_notice' => 'settings_saved' ) ) );
		exit;
	}

}
