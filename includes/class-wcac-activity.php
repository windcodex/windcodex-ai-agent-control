<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The queries below read and write this plugin's own tables, which have no WordPress API,
// and their results change on every call, so object caching would serve stale data.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

/**
 * Activity log: one row per tools/call, including calls that were refused.
 * Arguments and results are deliberately not stored, since tool results can
 * contain customer data.
 */
class WCAC_Activity {

	/** @var string The AI app behind the request being handled. */
	private static $app = '';

	/** Call once per request, before anything is recorded. */
	public static function set_app( $label ) {
		self::$app = (string) $label;
	}

	/**
	 * A readable name for the AI app. Prefers the name the app gave on
	 * initialize, falls back to the User-Agent, and finally "Unknown".
	 */
	public static function friendly_app( $client_name, $user_agent ) {
		foreach ( array( $client_name, $user_agent ) as $source ) {
			$source = strtolower( trim( (string) $source ) );
			if ( '' === $source ) {
				continue;
			}
			$known = array(
				'claude'    => 'Claude',
				'anthropic' => 'Claude',
				'chatgpt'   => 'ChatGPT',
				'openai'    => 'ChatGPT',
				'cursor'    => 'Cursor',
				'copilot'   => 'Copilot',
				'vscode'    => 'VS Code',
				'windsurf'  => 'Windsurf',
				'codex'     => 'Codex',
			);
			foreach ( $known as $needle => $label ) {
				if ( false !== strpos( $source, $needle ) ) {
					return $label;
				}
			}
		}

		// Not a known app: show what it called itself, tidied up.
		$name = trim( (string) $client_name );
		if ( '' !== $name ) {
			return substr( preg_replace( '/[^A-Za-z0-9 ._\-]/', '', $name ), 0, 40 );
		}
		return 'Unknown';
	}

	public static function record( $ability, $tier, $outcome, $reason = '', $duration_ms = 0 ) {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'wcac_activity',
			array(
				'ability'     => substr( (string) $ability, 0, 191 ),
				'tier'        => substr( (string) $tier, 0, 12 ),
				'app'         => substr( self::$app, 0, 40 ),
				'outcome'     => substr( (string) $outcome, 0, 24 ),
				'reason'      => substr( (string) $reason, 0, 64 ),
				'duration_ms' => (int) $duration_ms,
				'created_at'  => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
		);

	}

	/**
	 * Most recent calls from the last $days days, newest first.
	 */
	public static function recent( $limit = 100, $days = 7 ) {
		global $wpdb;
		$since = gmdate( 'Y-m-d H:i:s', time() - (int) $days * DAY_IN_SECONDS );

		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i WHERE created_at >= %s ORDER BY id DESC LIMIT %d', $wpdb->prefix . 'wcac_activity', $since, (int) $limit )
		);
	}

	/**
	 * The four numbers on the Activity tiles for the last $days days: all calls, calls that changed
	 * something, calls that did not work, and calls that were refused.
	 *
	 * @return array { all, changed, problem, blocked }
	 */
	public static function group_counts( $days = 7 ) {
		global $wpdb;
		$log   = $wpdb->prefix . 'wcac_activity';
		$since = gmdate( 'Y-m-d H:i:s', time() - (int) $days * DAY_IN_SECONDS );
		return array(
			'all'     => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE created_at >= %s', $log, $since ) ),
			'changed' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE created_at >= %s AND outcome = 'ok' AND tier IN ('write','destructive')", $log, $since ) ),
			'problem' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE created_at >= %s AND outcome IN ('error','rate_limited')", $log, $since ) ),
			'blocked' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE created_at >= %s AND outcome = 'denied'", $log, $since ) ),
		);
	}

	/**
	 * Calls per day for the last $days days, oldest first, with zeros filled in.
	 *
	 * @return array[] Each: date (Y-m-d), c (count).
	 */
	public static function daily( $days = 14 ) {
		global $wpdb;
		$days  = max( 1, (int) $days );
		$since = gmdate( 'Y-m-d 00:00:00', time() - ( $days - 1 ) * DAY_IN_SECONDS );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT DATE(created_at) AS d, COUNT(*) AS c FROM %i WHERE created_at >= %s GROUP BY DATE(created_at)', $wpdb->prefix . 'wcac_activity', $since ) );

		$by = array();
		foreach ( $rows as $row ) {
			$by[ $row->d ] = (int) $row->c;
		}

		$out = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$date  = gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
			$out[] = array(
				'date' => $date,
				'c'    => isset( $by[ $date ] ) ? $by[ $date ] : 0,
			);
		}
		return $out;
	}
}
