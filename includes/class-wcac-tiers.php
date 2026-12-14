<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Risk tiers. A tool is Read, Write, or Destructive.
 *
 * Order of precedence:
 *  1. The owner's override.
 *  2. Our built-in rating for known WindCodex tools (WCAC_Tier_Map).
 *  3. The ability's own annotations (`readonly`, `destructive`).
 *
 * A tool with no annotations is treated as Write, never Read, so an
 * unclassified third-party tool is not silently trusted.
 */
class WCAC_Tiers {

	const READ        = 'read';
	const WRITE       = 'write';
	const DESTRUCTIVE = 'destructive';

	const OPTION_OVERRIDES = 'wcac_tier_overrides';

	const SOURCE_OVERRIDE   = 'override';
	const SOURCE_BUILTIN    = 'builtin';
	const SOURCE_PLUGIN     = 'plugin';
	const SOURCE_UNRATED    = 'unrated';

	public static function all() {
		return array( self::READ, self::WRITE, self::DESTRUCTIVE );
	}

	/**
	 * Tier implied by an ability's annotations alone.
	 *
	 * @param array $annotations Ability meta annotations.
	 */
	public static function from_annotations( array $annotations ) {
		if ( ! empty( $annotations['destructive'] ) ) {
			return self::DESTRUCTIVE;
		}
		if ( ! empty( $annotations['readonly'] ) ) {
			return self::READ;
		}
		return self::WRITE;
	}

	/**
	 * The tier a tool has before any owner override: built-in rating if we
	 * have one, otherwise whatever the plugin's annotations say.
	 */
	public static function default_for( $ability_name, array $annotations ) {
		$builtin = WCAC_Tier_Map::lookup( $ability_name );
		if ( null !== $builtin ) {
			return $builtin;
		}
		if ( ! isset( $annotations['readonly'] ) && ! isset( $annotations['destructive'] ) ) {
			return self::guess_unrated( $ability_name );
		}
		return self::from_annotations( $annotations );
	}

	/**
	 * A tool whose plugin gave no read-only or destructive marker. It is never
	 * trusted as Read. If its name says it deletes or replaces things it is
	 * treated as Destructive, so the destructive lock still protects the site;
	 * otherwise as Write. The owner can set the real rating on the Tools tab.
	 */
	public static function guess_unrated( $ability_name ) {
		$slash = strpos( $ability_name, '/' );
		$tool  = false === $slash ? $ability_name : substr( $ability_name, $slash + 1 );
		if ( 1 === preg_match( '/(^|[-_])(delete|remove|trash|purge|destroy|drop|truncate|wipe|uninstall|replace)([-_]|$)/i', $tool ) ) {
			return self::DESTRUCTIVE;
		}
		return self::WRITE;
	}

	/**
	 * Effective tier: the owner's override if set, otherwise the default.
	 */
	public static function effective( $ability_name, array $annotations, array $overrides ) {
		if ( isset( $overrides[ $ability_name ] ) && in_array( $overrides[ $ability_name ], self::all(), true ) ) {
			return $overrides[ $ability_name ];
		}
		return self::default_for( $ability_name, $annotations );
	}

	/**
	 * Where a tool's rating came from, for display.
	 */
	public static function source( $ability_name, array $annotations, array $overrides ) {
		if ( isset( $overrides[ $ability_name ] ) && in_array( $overrides[ $ability_name ], self::all(), true ) ) {
			return self::SOURCE_OVERRIDE;
		}
		if ( null !== WCAC_Tier_Map::lookup( $ability_name ) ) {
			return self::SOURCE_BUILTIN;
		}
		if ( isset( $annotations['readonly'] ) || isset( $annotations['destructive'] ) ) {
			return self::SOURCE_PLUGIN;
		}
		return self::SOURCE_UNRATED;
	}

	public static function get_overrides() {
		$overrides = get_option( self::OPTION_OVERRIDES, array() );
		return is_array( $overrides ) ? $overrides : array();
	}
}
