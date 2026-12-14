<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Starting points for the permission table: No access and View only. A preset only fills
 * in levels; the owner can change any of them afterwards. No preset grants
 * Destructive tools, because those also need the destructive switch and the
 * site-wide unlock.
 */
class WCAC_Presets {

	public static function all() {
		return array(
			'blank'          => array(
				'label' => __( 'No access', 'windcodex-ai-agent-control' ),
				'desc'  => __( 'Starts with no tools. Turn on only what is needed.', 'windcodex-ai-agent-control' ),
			),
			'read_only'      => array(
				'label' => __( 'View only', 'windcodex-ai-agent-control' ),
				'desc'  => __( 'Can read with every rated Read tool. Cannot change anything.', 'windcodex-ai-agent-control' ),
			),
		);
	}

	public static function exists( $key ) {
		return array_key_exists( $key, self::all() );
	}

	/**
	 * What a preset needs from the site's tools before it is worth offering:
	 * the kind of access it must be able to grant, and where that comes from.
	 */
	private static function requirements() {
		return array(
			'blank'          => array( 'needs' => null, 'requires' => '' ),
			'read_only'      => array( 'needs' => 'read', 'requires' => '' ),
		);
	}

	/**
	 * Whether the site has the tools a preset is for. A preset that would grant
	 * nothing useful here (for example View only on a site with no rated Read tools) is not offered.
	 *
	 * @param array[] $tools The registry's tool list.
	 */
	public static function is_available( $key, array $tools ) {
		$reqs = self::requirements();
		if ( ! isset( $reqs[ $key ] ) ) {
			return false;
		}
		$needs = $reqs[ $key ]['needs'];
		if ( null === $needs ) {
			return true;
		}

		foreach ( self::build( $key, $tools ) as $name => $level ) {
			if ( 'write' === $level || ( 'read' === $needs && 'read' === $level ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * What a preset would grant on this site: how many tools to read and to write,
	 * and which plugins they come from. Built from the tools that exist right now.
	 *
	 * @return array { read: int, write: int, plugins: string[] }
	 */
	public static function counts( $key, array $tools ) {
		$levels  = self::build( $key, $tools );
		$labels  = array();
		$read    = 0;
		$write   = 0;
		$plugins = array();

		foreach ( $tools as $tool ) {
			$labels[ $tool['name'] ] = isset( $tool['provider_label'] ) ? $tool['provider_label'] : $tool['provider'];
		}
		foreach ( $levels as $name => $level ) {
			if ( 'none' === $level ) {
				continue;
			}
			if ( 'write' === $level ) {
				$write++;
			} else {
				$read++;
			}
			$plugins[ $labels[ $name ] ] = true;
		}
		ksort( $plugins );

		return array(
			'read'    => $read,
			'write'   => $write,
			'plugins' => array_keys( $plugins ),
		);
	}

	/** One line for the create form: what the preset would grant here, and from which plugins. */
	public static function summary( $key, array $tools ) {
		$c = self::counts( $key, $tools );
		if ( 0 === $c['read'] && 0 === $c['write'] ) {
			return __( 'Grants no tools.', 'windcodex-ai-agent-control' );
		}
		$plugins = implode( ', ', $c['plugins'] );
		if ( 0 === $c['write'] ) {
			/* translators: 1: number of tools, 2: plugin names */
			return sprintf( __( 'On this site: %1$d to read, from %2$s.', 'windcodex-ai-agent-control' ), $c['read'], $plugins );
		}
		/* translators: 1: number of tools to read, 2: number of tools to write, 3: plugin names */
		return sprintf( __( 'On this site: %1$d to read and %2$d to write, from %3$s.', 'windcodex-ai-agent-control' ), $c['read'], $c['write'], $plugins );
	}

	/** Short form for the dropdown, for example "14 read, 23 write". */
	public static function counts_text( $key, array $tools ) {
		$c = self::counts( $key, $tools );
		/* translators: 1: number of tools to read, 2: number of tools to write */
		return sprintf( __( '%1$d read, %2$d write', 'windcodex-ai-agent-control' ), $c['read'], $c['write'] );
	}

	/** @return array key => preset info, only for presets this site can use. */
	public static function available( array $tools ) {
		$out = array();
		foreach ( self::all() as $key => $preset ) {
			if ( self::is_available( $key, $tools ) ) {
				$out[ $key ] = $preset;
			}
		}
		return $out;
	}

	/** @return array key => what it needs, for presets this site cannot use right now. */
	public static function unavailable( array $tools ) {
		$reqs = self::requirements();
		$out  = array();
		foreach ( self::all() as $key => $preset ) {
			if ( ! self::is_available( $key, $tools ) ) {
				$out[ $key ] = array(
					'label'    => $preset['label'],
					'requires' => $reqs[ $key ]['requires'],
				);
			}
		}
		return $out;
	}

	/**
	 * @param string  $key   Preset key.
	 * @param array[] $tools Entries with at least name, provider and tier.
	 * @return array ability name => level (none, read or write).
	 */
	public static function build( $key, array $tools ) {
		$levels = array();

		foreach ( $tools as $tool ) {
			$levels[ $tool['name'] ] = self::level_for( $key, $tool );
		}

		return $levels;
	}

	private static function level_for( $key, array $tool ) {
		$tier = $tool['tier'];

		// A preset only hands out tools with a real rating. A tool nobody has rated
		// is a guess, so the owner rates it first and grants it by hand.
		if ( isset( $tool['source'] ) && 'unrated' === $tool['source'] ) {
			return 'none';
		}

		if ( 'destructive' === $tier ) {
			return 'none';
		}

		return ( 'read_only' === $key && 'read' === $tier ) ? 'read' : 'none';
	}
}
