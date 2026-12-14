<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads every ability registered through the WordPress Abilities API, from
 * any plugin, and attaches its effective risk tier.
 */
class WCAC_Registry {

	/** @var array[]|null The tool list built earlier in this request. */
	private static $cache = null;

	/** Forget the cached list, for example after the owner changes a rating. */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * The tool list is built once per request, since several screens and every
	 * MCP call need it more than once.
	 *
	 * @return array[] Each: name, label, description, category, provider, tier, default_tier.
	 */
	public static function get_tools() {
		if ( null === self::$cache ) {
			self::$cache = self::build();
		}
		return self::$cache;
	}

	private static function build() {
		if ( ! function_exists( 'wp_get_abilities' ) ) {
			return array(); // WP < 6.9 – the Abilities API isn't available.
		}

		$overrides = WCAC_Tiers::get_overrides();
		$tools     = array();

		foreach ( wp_get_abilities() as $ability ) {
			$name = $ability->get_name();
			$meta        = (array) $ability->get_meta();
			$annotations = isset( $meta['annotations'] ) && is_array( $meta['annotations'] ) ? $meta['annotations'] : array();

			$group = self::group_of( $name, (string) $ability->get_category() );

			$tools[] = array(
				'name'         => $name,
				'group'        => $group[0],
				'group_label'  => $group[1],
				'group_source' => self::group_source( $group[0] ),
				'label'        => $ability->get_label(),
				'description'  => $ability->get_description(),
				'category'     => $ability->get_category(),
				'provider'     => self::provider_of( $name ),
				'provider_label' => self::provider_label( self::provider_of( $name ) ),
				'default_tier' => WCAC_Tiers::default_for( $name, $annotations ),
				'tier'         => WCAC_Tiers::effective( $name, $annotations, $overrides ),
				'source'       => WCAC_Tiers::source( $name, $annotations, $overrides ),
				'classified'   => isset( $annotations['readonly'] ) || isset( $annotations['destructive'] ),
				'blocked'      => WCAC_Permissions::is_blocked( $name ),
				'ability'      => $ability,
			);
		}

		usort(
			$tools,
			static function ( $a, $b ) {
				return strcmp( $a['group'] . $a['name'], $b['group'] . $b['name'] );
			}
		);

		return $tools;
	}

	/**
	 * The section a tool is shown in on the Permissions and Tools screens: AI Agent Control's own tools
	 * by kind (Posts and pages, Media...), WooCommerce's as Orders and Products, and every other plugin's
	 * under the plugin's name.
	 *
	 * @return array { 0: section key, 1: section label }
	 */
	public static function group_of( $ability_name, $category ) {
		$provider = self::provider_of( $ability_name );
		$tool     = substr( $ability_name, strlen( $provider ) + 1 );

		if ( 'windcodex-agent-control' === $provider ) {
			$label = WCAC_Tools::group_label( $category );
			if ( '' !== $label ) {
				return array( $category, $label );
			}
			return array( 'wcac-knowledge', __( 'Site knowledge', 'windcodex-ai-agent-control' ) );
		}
		if ( 'woocommerce' === $provider ) {
			if ( false !== strpos( $tool, 'order' ) ) {
				return array( 'woo-orders', __( 'Orders', 'windcodex-ai-agent-control' ) );
			}
			if ( false !== strpos( $tool, 'product' ) ) {
				return array( 'woo-products', __( 'Products', 'windcodex-ai-agent-control' ) );
			}
		}
		return array( $provider, self::provider_label( $provider ) );
	}

	/**
	 * Where a section's tools come from, shown under its name, for sections not named after a plugin.
	 * Empty for a section that already carries its plugin's name.
	 */
	public static function group_source( $group ) {
		if ( 'wcac-knowledge' === $group || 0 === strpos( $group, 'wcac-' ) ) {
			return __( 'AI Agent Control', 'windcodex-ai-agent-control' );
		}
		if ( 0 === strpos( $group, 'woo-' ) ) {
			return 'WooCommerce';
		}
		return '';
	}

	/** Sections shown first, in this order. Other plugins follow, sorted by name. */
	public static function group_order() {
		return array_merge( array_keys( WCAC_Tools::group_labels() ), array( 'wcac-knowledge', 'woo-orders', 'woo-products' ) );
	}

	/**
	 * A readable name for the plugin behind a tool namespace. Filter: wcac_provider_labels.
	 */
	public static function provider_label( $provider ) {
		$known = array(
			'core'            => 'WordPress',
			'ewpa'            => 'Enable Abilities for MCP',
			'mcp-adapter'     => 'MCP Adapter',
			'woocommerce'     => 'WooCommerce',
		);
		$known = (array) apply_filters( 'wcac_provider_labels', $known );
		return isset( $known[ $provider ] ) ? $known[ $provider ] : ucwords( str_replace( array( '-', '_' ), ' ', $provider ) );
	}

	/**
	 * Ability names are "namespace/tool-name"; the namespace identifies the plugin.
	 */
	public static function provider_of( $ability_name ) {
		$pos = strpos( $ability_name, '/' );
		return false === $pos ? $ability_name : substr( $ability_name, 0, $pos );
	}
}
