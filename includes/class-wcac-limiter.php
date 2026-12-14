<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Small fixed-window request limiter backed by transients.
 */
class WCAC_Limiter {

	/**
	 * Counts one hit against $bucket. Returns false once the bucket has had
	 * more than $limit hits inside $window seconds.
	 */
	public static function check( $bucket, $limit, $window ) {
		$key   = 'wcac_rl_' . md5( $bucket );
		$state = get_transient( $key );

		if ( ! is_array( $state ) || $state['reset'] <= time() ) {
			$state = array(
				'count' => 0,
				'reset' => time() + $window,
			);
		}

		$state['count']++;
		set_transient( $key, $state, max( 1, $state['reset'] - time() ) );

		return $state['count'] <= $limit;
	}

	/** Counts one hit without checking the limit. */
	public static function hit( $bucket, $window ) {
		self::check( $bucket, PHP_INT_MAX, $window );
	}

	/** True once the bucket has reached $limit hits in its current window. */
	public static function over( $bucket, $limit ) {
		$state = get_transient( 'wcac_rl_' . md5( $bucket ) );
		return is_array( $state ) && $state['reset'] > time() && $state['count'] >= $limit;
	}

	public static function seconds_until_reset( $bucket ) {
		$state = get_transient( 'wcac_rl_' . md5( $bucket ) );
		return is_array( $state ) ? max( 0, $state['reset'] - time() ) : 0;
	}

	const OPTION_SOURCE = 'wcac_ip_source';

	/** Where the caller's address is read from. @return string[] key => label */
	public static function ip_sources() {
		return array(
			'direct'     => __( 'The connection itself (no proxy)', 'windcodex-ai-agent-control' ),
			'cloudflare' => __( 'Cloudflare (CF-Connecting-IP header)', 'windcodex-ai-agent-control' ),
			'forwarded'  => __( 'Another proxy or load balancer (last X-Forwarded-For address)', 'windcodex-ai-agent-control' ),
		);
	}

	public static function ip_source() {
		$value = get_option( self::OPTION_SOURCE, 'direct' );
		return isset( self::ip_sources()[ $value ] ) ? $value : 'direct';
	}

	/**
	 * Picks the caller's address from the request. Pure.
	 *
	 * "direct" trusts only REMOTE_ADDR. The header modes trust a header, which
	 * anyone can forge unless the site really is behind that proxy, so they are
	 * a choice the owner makes. X-Forwarded-For takes the last address, the one
	 * the nearest proxy added, not the first, which the caller controls.
	 *
	 * @param string $mode   direct|cloudflare|forwarded.
	 * @param array  $server A $_SERVER-like array.
	 * @return string A valid address, or an empty string.
	 */
	public static function pick_ip( $mode, array $server ) {
		$remote = isset( $server['REMOTE_ADDR'] ) ? trim( (string) $server['REMOTE_ADDR'] ) : '';

		if ( 'cloudflare' === $mode && ! empty( $server['HTTP_CF_CONNECTING_IP'] ) ) {
			$candidate = trim( (string) $server['HTTP_CF_CONNECTING_IP'] );
			if ( false !== filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				return $candidate;
			}
		}
		if ( 'forwarded' === $mode && ! empty( $server['HTTP_X_FORWARDED_FOR'] ) ) {
			$parts = array_map( 'trim', explode( ',', (string) $server['HTTP_X_FORWARDED_FOR'] ) );
			$last  = end( $parts );
			if ( false !== $last && false !== filter_var( $last, FILTER_VALIDATE_IP ) ) {
				return $last;
			}
		}
		return false !== filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '';
	}

	/** The caller's address under the chosen setting. Filter: wcac_client_ip. */
	public static function visitor_ip() {
		$ip = self::pick_ip( self::ip_source(), $_SERVER ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated as an IP address in pick().
		return (string) apply_filters( 'wcac_client_ip', $ip );
	}

	public static function client_ip() {
		$ip = self::visitor_ip(); // The connecting address, or the proxy's header if the owner chose one under Settings.
		return '' !== $ip ? $ip : 'unknown';
	}
}
