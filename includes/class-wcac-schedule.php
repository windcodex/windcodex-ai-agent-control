<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When AI apps may work: an optional expiry date.
 *
 * Expiry is for temporary access: a contractor's AI or an experiment.
 * After it passes, every call an app makes is refused until the owner
 * extends it. The app can still connect and list nothing, and is told why a
 * call was refused, so it can pass the message on. Nothing is deleted or
 * disconnected.
 */
class WCAC_Schedule {

	/** Quick choices for how long access lasts, in seconds. 'never' means no expiry. */
	public static function presets() {
		return array(
			'never' => 0,
			'1h'    => HOUR_IN_SECONDS,
			'24h'   => DAY_IN_SECONDS,
			'7d'    => 7 * DAY_IN_SECONDS,
			'30d'   => 30 * DAY_IN_SECONDS,
		);
	}

	public static function preset_labels() {
		return array(
			'never' => __( 'Until I remove it', 'windcodex-ai-agent-control' ),
			'1h'    => __( '1 hour', 'windcodex-ai-agent-control' ),
			'24h'   => __( '24 hours', 'windcodex-ai-agent-control' ),
			'7d'    => __( '7 days', 'windcodex-ai-agent-control' ),
			'30d'   => __( '30 days', 'windcodex-ai-agent-control' ),
		);
	}

	/**
	 * @param string $preset One of presets(), or anything else for "no change asked".
	 * @param int    $now    Unix time, for tests.
	 * @return string|null|false A UTC datetime, null for "never", or false if the preset is not one of ours.
	 */
	public static function expiry_from_preset( $preset, $now = 0 ) {
		$presets = self::presets();
		if ( ! isset( $presets[ $preset ] ) ) {
			return false;
		}
		if ( 0 === $presets[ $preset ] ) {
			return null;
		}
		$now = $now ? (int) $now : time();
		return gmdate( 'Y-m-d H:i:s', $now + $presets[ $preset ] );
	}

	/** Unix time access ends, or 0 if it never does. */
	public static function expiry_ts( $settings ) {
		if ( ! $settings || empty( $settings->expires_at ) ) {
			return 0;
		}
		$ts = strtotime( $settings->expires_at . ' UTC' );
		return $ts ? $ts : 0;
	}

	public static function is_expired( $settings, $now = 0 ) {
		$ts = self::expiry_ts( $settings );
		return $ts > 0 && $ts <= ( $now ? (int) $now : time() );
	}

	/**
	 * Whether AI apps may work right now.
	 *
	 * @return array { allowed: bool, reason: string, message: string }
	 */
	public static function status( $settings, $now = 0 ) {
		$now = $now ? (int) $now : time();
		if ( self::is_expired( $settings, $now ) ) {
			return array(
				'allowed' => false,
				'reason'  => 'access_expired',
				'message' => sprintf(
					/* translators: %s: date and time the access ended */
					__( 'The agent\'s access to this site ended on %s. Ask the site owner to extend it.', 'windcodex-ai-agent-control' ),
					wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), self::expiry_ts( $settings ) )
				),
			);
		}
		return array( 'allowed' => true, 'reason' => 'ok', 'message' => '' );
	}

	/** A datetime-local value (site time, like 2026-12-01T14:30) as a UTC datetime, or false if it is not one. */
	public static function expiry_from_local( $value ) {
		$value = trim( (string) $value );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value ) ) {
			return false;
		}
		$dt = date_create_immutable( str_replace( 'T', ' ', $value ), wp_timezone() );
		return $dt ? $dt->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ) : false;
	}

	/** The expiry as a datetime-local value in site time, or an empty string. */
	public static function local_input_value( $settings ) {
		$ts = self::expiry_ts( $settings );
		return $ts ? wp_date( 'Y-m-d\\TH:i', $ts ) : '';
	}

	/** Sets the expiry. Null clears it. */
	public static function set_expiry( $expires_at ) {
		WCAC_Permissions::save_settings( array( 'expires_at' => $expires_at ) );
	}
}
