<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kill switch: one action that stops all AI access to the site.
 *
 * Stopping does two things at once. It pauses the site, so every call from an
 * AI app is refused and no new app can sign in or register. And it disconnects
 * every app by revoking all tokens and sign-in codes.
 *
 * Resuming only lifts the pause. Apps that were disconnected stay disconnected
 * and sign in again, which needs an administrator to approve them.
 */
class WCAC_Killswitch {

	const OPTION = 'wcac_paused';

	/** @return array|null { time: int (Unix), user: int } while paused, otherwise null. */
	public static function info() {
		$value = get_option( self::OPTION, null );
		return ( is_array( $value ) && ! empty( $value['time'] ) ) ? $value : null;
	}

	public static function is_paused() {
		return null !== self::info();
	}

	/** Stops everything. Safe to call twice. */
	public static function stop( $user_id ) {
		// Pause first, so nothing new gets in while the rest is cleaned up.
		if ( ! self::is_paused() ) {
			update_option( self::OPTION, array( 'time' => time(), 'user' => (int) $user_id ), false );
		}
		WCAC_OAuth::revoke_all();
	}

	/** Lifts the pause. Disconnected apps stay disconnected. */
	public static function resume() {
		delete_option( self::OPTION );
	}

	/** What an AI app is told while the site is stopped. */
	public static function message() {
		return 'The site owner has stopped the agent on this site. Nothing can run until they resume it. Tell the user.';
	}
}
