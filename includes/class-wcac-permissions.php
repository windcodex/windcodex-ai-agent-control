<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The queries below read and write this plugin's own tables, which have no WordPress API,
// and their results change on every call, so object caching would serve stale data.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

/**
 * Permissions: which tools AI apps may use on this site.
 *
 * Each tool has a level (none, read, write). A tool's tier sets the level it needs: Read needs read,
 * Write needs write, Destructive needs write plus the destructive switch plus the site-wide unlock.
 * A tool with no entry is none, so a tool added by a plugin update is never available on its own.
 */
class WCAC_Permissions {

	const LEVEL_NONE  = 'none';
	const LEVEL_READ  = 'read';
	const LEVEL_WRITE = 'write';

	const OPTION_DESTRUCTIVE_UNLOCK = 'wcac_destructive_unlocked';

	public static function levels() {
		return array( self::LEVEL_NONE, self::LEVEL_READ, self::LEVEL_WRITE );
	}

	private static function rank( $level ) {
		$ranks = array(
			self::LEVEL_NONE  => 0,
			self::LEVEL_READ  => 1,
			self::LEVEL_WRITE => 2,
		);
		return isset( $ranks[ $level ] ) ? $ranks[ $level ] : 0;
	}

	/**
	 * Pure decision, no WordPress calls so it can be unit-tested.
	 *
	 * @param string $tier              read|write|destructive.
	 * @param string $level       The level set for this tool.
	 * @param bool   $switch_on The destructive switch.
	 * @param bool   $site_unlocked     Site-wide destructive unlock.
	 * @return array { allowed: bool, reason: string }
	 */
	public static function decide( $tier, $level, $switch_on, $site_unlocked ) {
		$have = self::rank( $level );

		if ( 0 === $have ) {
			return array( 'allowed' => false, 'reason' => 'no_access' );
		}

		if ( 'read' === $tier ) {
			return array( 'allowed' => true, 'reason' => 'ok' );
		}

		if ( $have < self::rank( self::LEVEL_WRITE ) ) {
			return array( 'allowed' => false, 'reason' => 'write_access_required' );
		}

		if ( 'destructive' === $tier ) {
			if ( ! $site_unlocked ) {
				return array( 'allowed' => false, 'reason' => 'destructive_locked_site_wide' );
			}
			if ( ! $switch_on ) {
				return array( 'allowed' => false, 'reason' => 'destructive_switch_off' );
			}
		}

		return array( 'allowed' => true, 'reason' => 'ok' );
	}

	/**
	 * Tools that run other tools by name. Letting an AI app use one would
	 * bypass the per-tool matrix, so they are never available to AI apps.
	 * Filter: wcac_blocked_abilities.
	 */
	public static function blocked_abilities() {
		$blocked = array( 'mcp-adapter/execute-ability' );
		return function_exists( 'apply_filters' ) ? (array) apply_filters( 'wcac_blocked_abilities', $blocked ) : $blocked;
	}

	public static function is_blocked( $ability_name ) {
		return in_array( $ability_name, self::blocked_abilities(), true ) || self::is_admin_ability( $ability_name );
	}

	/**
	 * Abilities that administer the site itself: installing, updating or removing plugins and themes,
	 * updating WordPress, creating or changing users and roles, editing files or code, and changing
	 * site settings. Another plugin may register one; AI apps never get them, whatever the matrix says.
	 * AI Agent Control's own tools are content and data tools and are not matched.
	 * Filter: wcac_admin_ability_patterns (regular expressions matched against the tool's own name, the part after the slash).
	 *
	 * @param string $ability_name Ability name, for example "vendor/install-plugin".
	 */
	public static function is_admin_ability( $ability_name ) {
		$name = strtolower( (string) $ability_name );
		if ( 0 === strpos( $name, 'windcodex-agent-control/' ) ) {
			return false;
		}
		// Match the tool's own name (the part after the last slash), from its start, with an optional short vendor prefix such as "wp-".
		$slug     = false === strrpos( $name, '/' ) ? $name : substr( $name, strrpos( $name, '/' ) + 1 );
		$pre      = '^(?:[a-z0-9]{1,8}-)?';
		$verbs    = 'install|activate|deactivate|update|upgrade|delete|uninstall|remove|switch|edit|enable|disable';
		$writes   = 'create|add|update|edit|delete|remove|promote|demote|set|assign|change';
		$patterns = array(
			'~' . $pre . '(' . $verbs . ')-(a-)?(plugin|theme)s?(-|$)~',
			'~^(plugin|theme)s?-(' . $verbs . ')(-|$)~',
			'~' . $pre . '(core|wordpress)-(update|upgrade)(-|$)~',
			'~' . $pre . '(update|upgrade)-(wordpress|core)(-|$)~',
			'~' . $pre . '(' . $writes . ')-(a-)?(user|role|capabilit)~',
			'~' . $pre . '(user|role|capabilit)[a-z]*-(' . $writes . ')(-|$)~',
			'~' . $pre . '(edit|write|delete|update|upload)-(a-)?(file|code|php|htaccess|wp-config)(-|$)~',
			'~' . $pre . '(set|update|change|save|edit)-(site-)?(options?|settings?)$~',
		);
		$patterns = function_exists( 'apply_filters' ) ? (array) apply_filters( 'wcac_admin_ability_patterns', $patterns ) : $patterns;
		foreach ( $patterns as $pattern ) {
			if ( is_string( $pattern ) && 1 === preg_match( $pattern, $slug ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Capabilities an AI app never gets, even though the administrator who approved it has them:
	 * installing, activating, updating or deleting plugins and themes, editing files, updating
	 * WordPress and managing users. While a tool from another plugin runs, WordPress treats these as
	 * not held, so an ability that needs one fails whatever it is called. Filter: wcac_never_lent_caps.
	 *
	 * @return string[]
	 */
	public static function never_lent_caps() {
		$caps = array(
			'install_plugins',
			'activate_plugins',
			'update_plugins',
			'delete_plugins',
			'edit_plugins',
			'install_themes',
			'update_themes',
			'delete_themes',
			'edit_themes',
			'switch_themes',
			'edit_files',
			'update_core',
			'create_users',
			'edit_users',
			'delete_users',
			'promote_users',
			'remove_users',
			'unfiltered_html',
			'import',
			'export',
		);
		return (array) apply_filters( 'wcac_never_lent_caps', $caps );
	}

	/**
	 * user_has_cap callback used only while an AI app's tool call runs: the capabilities above read as not held.
	 *
	 * @param array $allcaps Capabilities the user has.
	 * @return array
	 */
	public static function limit_caps( $allcaps ) {
		foreach ( self::never_lent_caps() as $cap ) {
			$allcaps[ $cap ] = false;
		}
		return $allcaps;
	}

	/**
	 * Like decide(), but also refuses blocked tools whatever the matrix says.
	 *
	 * @param array $tool A registry entry with name and tier.
	 */
	public static function decide_for_tool( array $tool, $level, $switch_on, $site_unlocked ) {
		if ( self::is_admin_ability( $tool['name'] ) ) {
			return array( 'allowed' => false, 'reason' => 'blocked_admin_tool' );
		}
		if ( self::is_blocked( $tool['name'] ) ) {
			return array( 'allowed' => false, 'reason' => 'blocked_meta_tool' );
		}
		return self::decide( $tool['tier'], $level, $switch_on, $site_unlocked );
	}

	public static function install_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();

		// AI apps that registered themselves (dynamic client registration). An app can do nothing until
		// an administrator approves it, which sets approved to 1.
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}wcac_clients (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				client_id varchar(64) NOT NULL,
				client_name varchar(100) NOT NULL DEFAULT '',
				redirect_uris text NOT NULL,
				approved tinyint(1) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY client_id (client_id),
				KEY created_at (created_at)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$wpdb->prefix}wcac_codes (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				code_hash varchar(64) NOT NULL,
				client_id varchar(64) NOT NULL DEFAULT '',
				user_id bigint(20) unsigned NOT NULL,
				redirect_uri text NOT NULL,
				code_challenge varchar(128) NOT NULL,
				expires_at datetime NOT NULL,
				used tinyint(1) NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				UNIQUE KEY code_hash (code_hash)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$wpdb->prefix}wcac_tokens (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				access_hash varchar(64) NOT NULL,
				refresh_hash varchar(64) NOT NULL,
				client_id varchar(64) NOT NULL DEFAULT '',
				user_id bigint(20) unsigned NOT NULL,
				access_expires_at datetime NOT NULL,
				refresh_expires_at datetime NOT NULL,
				revoked tinyint(1) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				last_used_at datetime NULL,
				client_name varchar(64) NOT NULL DEFAULT '',
				last_ip varchar(45) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				UNIQUE KEY access_hash (access_hash),
				KEY refresh_hash (refresh_hash),
				KEY client_id (client_id)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$wpdb->prefix}wcac_activity (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				ability varchar(191) NOT NULL,
				tier varchar(12) NOT NULL DEFAULT '',
				app varchar(40) NOT NULL DEFAULT '',
				outcome varchar(24) NOT NULL,
				reason varchar(64) NOT NULL DEFAULT '',
				duration_ms int(10) unsigned NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY created_at (created_at)
			) {$charset};"
		);
	}

	/* ---------- The site's AI access settings ---------- */

	/** One option holds the settings that apply to every AI app you approve. */
	const OPTION_ACCESS = 'wcac_access';

	/** One option holds the permission table: ability name => level. */
	const OPTION_LEVELS = 'wcac_levels';

	/**
	 * @return object { allow_destructive, redact, expires_at, redirect_uris, client_id, secret_hash, chosen }
	 */
	public static function settings() {
		$defaults = array(
			'allow_destructive' => 0,
			'redact'            => 1,
			'expires_at'        => null,
			'redirect_uris'     => '',
			'client_id'         => '',  // Set only when the owner creates a client ID and secret by hand.
			'secret_hash'       => '',
			'chosen'            => 0,   // 1 once the owner has chosen what AI apps may do.
		);
		return (object) array_merge( $defaults, (array) get_option( self::OPTION_ACCESS, array() ) );
	}

	/** Changes some of the settings and leaves the rest. */
	public static function save_settings( array $changes ) {
		update_option( self::OPTION_ACCESS, array_merge( (array) self::settings(), $changes ), false );
	}

	/**
	 * The permission table. Until one is saved it is the View only profile, built the first time it is
	 * needed: at activation the tools are not registered yet, so it cannot be built then.
	 *
	 * @return array ability name => level, only for tools with access.
	 */
	public static function get_levels() {
		$stored = get_option( self::OPTION_LEVELS, null );
		if ( is_array( $stored ) ) {
			return $stored;
		}
		if ( ! function_exists( 'wp_get_abilities' ) || ! did_action( 'init' ) ) {
			return array();
		}
		$tools = WCAC_Registry::get_tools();
		// Save only once this plugin's own tools are registered, so none is left out of the table.
		foreach ( $tools as $tool ) {
			if ( 0 === strpos( $tool['name'], 'windcodex-agent-control/' ) ) {
				self::set_levels( WCAC_Presets::build( 'read_only', $tools ) );
				return (array) get_option( self::OPTION_LEVELS, array() );
			}
		}
		return array();
	}

	/**
	 * Replaces the whole table. 'none' entries and blocked tools are not stored, since a missing entry
	 * already means none.
	 *
	 * @param array $levels ability name => level.
	 */
	public static function set_levels( array $levels ) {
		$keep = array();
		foreach ( $levels as $ability => $level ) {
			if ( self::LEVEL_NONE !== $level && in_array( $level, self::levels(), true ) && ! self::is_blocked( $ability ) ) {
				$keep[ $ability ] = $level;
			}
		}
		update_option( self::OPTION_LEVELS, $keep, false );
	}

	/** Signs every app out and puts the settings and permissions back to how they were on activation. */
	public static function reset() {
		WCAC_OAuth::purge_connections();
		delete_option( self::OPTION_ACCESS );
		delete_option( self::OPTION_LEVELS );
	}

	public static function is_destructive_unlocked() {
		return (bool) get_option( self::OPTION_DESTRUCTIVE_UNLOCK, false );
	}
}
