<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hides customer details in tool results.
 *
 * Best effort, not a guarantee. It looks at field names (email, phone,
 * name and address fields and similar) and at email addresses inside text.
 * It only runs on tools that deal with customer or user data, never on
 * content tools: an agent that reads a post and writes it back must not
 * write masked values into the site.
 */
class WCAC_Redactor {

	const MASK       = '[redacted]';
	const MASK_EMAIL = '[redacted email]';

	/** Field names that hold customer details. */
	const KEY_PATTERN = '/(e_?mail|phone|mobile|first_?name|last_?name|full_?name|customer_?name|billing_?name|shipping_?name|address|street|post_?code|zip|ip_?address|customer_?note|user_?login)/i';

	/** Tool names (after the plugin prefix) that handle customer or user data. */
	const TOOL_PATTERN = '/(order|customer|user|member|subscriber|refund|comment|coupon|db-read|database-rows|error-log)/i';

	/**
	 * Whether redaction should run for this tool.
	 */
	public static function applies( $ability_name ) {
		$slash    = strpos( $ability_name, '/' );
		$provider = false === $slash ? '' : substr( $ability_name, 0, $slash );
		$tool     = false === $slash ? $ability_name : substr( $ability_name, $slash + 1 );

		$applies = 'woocommerce' === $provider || 1 === preg_match( self::TOOL_PATTERN, $tool );

		return function_exists( 'apply_filters' ) ? (bool) apply_filters( 'wcac_redaction_applies', $applies, $ability_name ) : $applies;
	}

	/**
	 * Redacts a tool result.
	 *
	 * @param mixed $result A string (usually JSON text) or an array.
	 * @return array { text: string, changed: bool }
	 */
	public static function redact_result( $result ) {
		$changed = false;

		if ( is_string( $result ) ) {
			$decoded = json_decode( $result, true );
			if ( is_array( $decoded ) ) {
				$clean = self::walk( $decoded, false, $changed );
				$text  = $changed ? self::encode( $clean ) : $result;
				return array( 'text' => $text, 'changed' => $changed );
			}
			$text = self::mask_emails( $result, $changed );
			return array( 'text' => $text, 'changed' => $changed );
		}

		$clean = self::walk( (array) $result, false, $changed );
		return array( 'text' => self::encode( $clean ), 'changed' => $changed );
	}

	private static function encode( $data ) {
		return function_exists( 'wp_json_encode' ) ? wp_json_encode( $data, JSON_PRETTY_PRINT ) : json_encode( $data, JSON_PRETTY_PRINT );
	}

	private static function pattern() {
		$pattern = self::KEY_PATTERN;
		return function_exists( 'apply_filters' ) ? (string) apply_filters( 'wcac_pii_key_pattern', $pattern ) : $pattern;
	}

	/**
	 * @param array $data    Decoded JSON.
	 * @param bool  $inside  True when an ancestor key was a customer-detail field.
	 * @param bool  $changed Set to true if anything was masked.
	 */
	private static function walk( array $data, $inside, &$changed ) {
		$out = array();

		foreach ( $data as $key => $value ) {
			$sensitive = $inside || ( is_string( $key ) && 1 === preg_match( self::pattern(), $key ) );

			if ( is_array( $value ) ) {
				$out[ $key ] = self::walk( $value, $sensitive, $changed );
			} elseif ( is_string( $value ) ) {
				if ( $sensitive && '' !== $value ) {
					$out[ $key ] = self::MASK;
					$changed     = true;
				} else {
					$out[ $key ] = self::mask_emails( $value, $changed );
				}
			} elseif ( $sensitive && ( is_int( $value ) || is_float( $value ) ) ) {
				$out[ $key ] = self::MASK;
				$changed     = true;
			} else {
				$out[ $key ] = $value; // Booleans and null carry no details.
			}
		}

		return $out;
	}

	private static function mask_emails( $text, &$changed ) {
		$count  = 0;
		$result = preg_replace( '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', self::MASK_EMAIL, $text, -1, $count );
		if ( $count > 0 ) {
			$changed = true;
		}
		return null === $result ? $text : $result;
	}
}
