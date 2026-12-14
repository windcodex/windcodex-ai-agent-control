<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The queries below read and write this plugin's own tables, which have no WordPress API,
// and their results change on every call, so object caching would serve stale data.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

/**
 * Housekeeping: a daily job that removes expired sign-in codes and old
 * tokens and trims the activity log, plus the full data removal used on
 * uninstall.
 */
class WCAC_Cleanup {

	const HOOK                 = 'wcac_daily_cleanup';
	const OPTION_REMOVE_DATA   = 'wcac_remove_data_on_uninstall';
	const REVOKED_KEEP_DAYS    = 7;
	const LOG_DAYS             = 7;

	public static function schedule() {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/** How many days of activity to keep. The last 7 days are kept. */
	public static function log_retention_days() {
		return self::LOG_DAYS;
	}

	/**
	 * @return array Rows removed per table.
	 */
	public static function run() {
		global $wpdb;
		$now = time();

		// Codes live five minutes; keep used or expired ones a day for debugging.
		$codes = $wpdb->query(
			$wpdb->prepare( "DELETE FROM {$wpdb->prefix}wcac_codes WHERE expires_at < %s", gmdate( 'Y-m-d H:i:s', $now - DAY_IN_SECONDS ) )
		);

		// A token is dead once its refresh window has passed, or a week after it was revoked.
		$tokens = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}wcac_tokens WHERE refresh_expires_at < %s OR ( revoked = 1 AND created_at < %s )",
				gmdate( 'Y-m-d H:i:s', $now ),
				gmdate( 'Y-m-d H:i:s', $now - self::REVOKED_KEEP_DAYS * DAY_IN_SECONDS )
			)
		);

		// Apps that registered themselves but were never approved by an administrator.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}wcac_clients WHERE approved = 0 AND created_at < %s",
				gmdate( 'Y-m-d H:i:s', $now - DAY_IN_SECONDS )
			)
		);

		$activity = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}wcac_activity WHERE created_at < %s",
				gmdate( 'Y-m-d H:i:s', $now - self::log_retention_days() * DAY_IN_SECONDS )
			)
		);

		return array(
			'codes'     => (int) $codes,
			'tokens'    => (int) $tokens,
			'activity'  => (int) $activity,
		);
	}

	/**
	 * Called from uninstall.php. Credentials never outlive the plugin; the
	 * rest of the data stays unless the owner opted in to removing it.
	 */
	public static function uninstall( $remove_everything ) {
		global $wpdb;

		// Sign-in material and one-time secrets always go.
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wcac_codes" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wcac_tokens" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wcac_clients" );
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_wcac\_%' OR option_name LIKE '\_transient\_timeout\_wcac\_%'" );
		wp_clear_scheduled_hook( self::HOOK );

		if ( $remove_everything ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wcac_activity" );
			foreach ( array( 'wcac_db_version', 'wcac_access', 'wcac_levels', 'wcac_knowledge', 'wcac_tier_overrides', 'wcac_destructive_unlocked', 'wcac_dcr_enabled', 'wcac_paused', 'wcac_ip_source', self::OPTION_REMOVE_DATA ) as $option ) {
				delete_option( $option );
			}
		} else {
			// Settings stay, but the client ID and secret do not: a reinstall must issue new ones.
			$access = get_option( 'wcac_access' );
			if ( is_array( $access ) ) {
				$access['client_id']   = '';
				$access['secret_hash'] = '';
				update_option( 'wcac_access', $access, false );
			}
		}
	}
}
