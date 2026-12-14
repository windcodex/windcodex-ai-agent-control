<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI Agent Control's own tools: posts and pages, categories and tags, media, menus, comments,
 * users (read only) and site tools.
 *
 * Every tool is an ordinary ability, rated Read, Write or Destructive, and governed like any other
 * tool: an agent sees nothing until it is granted, Destructive tools stay locked until the owner
 * unlocks them, and every call is recorded. Each tool also checks the WordPress capability the same
 * action needs in wp-admin, so an agent can never do more than the person who approved it.
 *
 * The tools are not offered to other MCP connectors (mcp.public is false): only AI Agent Control's own
 * connector serves them. The definitions load only when the Abilities API is first used, so they cost
 * nothing on ordinary page views.
 */
class WCAC_Tools {

	const NS = 'windcodex-agent-control';

	/** Tool groups: ability category => class that defines its tools. */
	private static function groups() {
		$groups = array(
			'wcac-content'  => 'WCAC_Tools_Content',
			'wcac-terms'    => 'WCAC_Tools_Terms',
			'wcac-media'    => 'WCAC_Tools_Media',
			'wcac-menus'    => 'WCAC_Tools_Menus',
			'wcac-comments' => 'WCAC_Tools_Comments',
			'wcac-users'    => 'WCAC_Tools_Users',
			'wcac-site'     => 'WCAC_Tools_Site',
		);
		foreach ( self::extra_groups() as $slug => $group ) {
			$groups[ $slug ] = $group['class'];
		}
		return $groups;
	}

	/**
	 * More tool groups, added with the wcac_tool_groups filter as
	 * slug => array( class, label, description ). Each slug starts with "wcac-" and its class must exist.
	 */
	private static function extra_groups() {
		static $extra = null;
		if ( null === $extra ) {
			$extra = array();
			foreach ( (array) apply_filters( 'wcac_tool_groups', array() ) as $slug => $group ) {
				if ( 0 === strpos( (string) $slug, 'wcac-' ) && is_array( $group ) && isset( $group['class'], $group['label'] ) && class_exists( $group['class'] ) && method_exists( $group['class'], 'tools' ) ) {
					$extra[ $slug ] = array(
						'class'       => $group['class'],
						'label'       => (string) $group['label'],
						'description' => isset( $group['description'] ) ? (string) $group['description'] : '',
					);
				}
			}
		}
		return $extra;
	}

	public static function boot() {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_categories' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
	}

	/** Readable names for the groups, used on the Permissions and Tools screens. */
	public static function group_labels() {
		$labels = array(
			'wcac-content'  => __( 'Posts and pages', 'windcodex-ai-agent-control' ),
			'wcac-terms'    => __( 'Categories and tags', 'windcodex-ai-agent-control' ),
			'wcac-media'    => __( 'Media', 'windcodex-ai-agent-control' ),
			'wcac-comments' => __( 'Comments', 'windcodex-ai-agent-control' ),
			'wcac-menus'    => __( 'Menus', 'windcodex-ai-agent-control' ),
			'wcac-users'    => __( 'Users', 'windcodex-ai-agent-control' ),
			'wcac-site'     => __( 'Site maintenance', 'windcodex-ai-agent-control' ),
		);
		foreach ( self::extra_groups() as $slug => $group ) {
			$labels[ $slug ] = $group['label'];
		}
		return $labels;
	}

	/** The label for one group, or '' if the category is not one of ours. */
	public static function group_label( $category ) {
		$labels = self::group_labels();
		return isset( $labels[ $category ] ) ? $labels[ $category ] : '';
	}

	private static function group_descriptions() {
		$descriptions = array(
			'wcac-content'  => __( 'Read, write and trash posts, pages and other content.', 'windcodex-ai-agent-control' ),
			'wcac-terms'    => __( 'Categories, tags and other taxonomies.', 'windcodex-ai-agent-control' ),
			'wcac-media'    => __( 'The media library.', 'windcodex-ai-agent-control' ),
			'wcac-menus'    => __( 'Navigation menus, for classic and block themes.', 'windcodex-ai-agent-control' ),
			'wcac-comments' => __( 'Read, answer and moderate comments.', 'windcodex-ai-agent-control' ),
			'wcac-users'    => __( 'Look up user accounts. Read only.', 'windcodex-ai-agent-control' ),
			'wcac-site'     => __( 'Site overview and clearing the cache.', 'windcodex-ai-agent-control' ),
		);
		foreach ( self::extra_groups() as $slug => $group ) {
			$descriptions[ $slug ] = $group['description'];
		}
		return $descriptions;
	}

	public static function register_categories() {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		$labels = self::group_labels();
		foreach ( self::group_descriptions() as $slug => $description ) {
			if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( $slug ) ) {
				continue;
			}
			wp_register_ability_category(
				$slug,
				array(
					'label'       => $labels[ $slug ],
					'description' => $description,
				)
			);
		}
	}

	public static function register_abilities() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		foreach ( self::groups() as $category => $class ) {
			foreach ( call_user_func( array( $class, 'tools' ) ) as $slug => $def ) {
				self::register_one( $category, $class, $slug, $def );
			}
		}
	}

	/**
	 * @param array $def label, description, tier (read|write|destructive), cap, schema, cb (method name on $class).
	 */
	private static function register_one( $category, $class, $slug, array $def ) {
		$name = self::NS . '/' . $slug;
		if ( function_exists( 'wp_has_ability' ) && wp_has_ability( $name ) ) {
			return;
		}
		$schema = isset( $def['schema'] ) ? $def['schema'] : array();
		if ( empty( $schema['properties'] ) ) {
			$schema['properties'] = new stdClass();
		}
		$schema['type'] = 'object';
		// A call with no input at all counts as an empty one, so tools without required fields can be called bare.
		if ( empty( $schema['required'] ) ) {
			$schema['default'] = array();
		}
		$cap            = $def['cap'];
		$method         = $def['cb'];

		wp_register_ability(
			$name,
			array(
				'label'               => $def['label'],
				'description'         => $def['description'],
				'category'            => $category,
				'input_schema'        => $schema,
				'execute_callback'    => static function ( $input = array() ) use ( $class, $method ) {
					return call_user_func( array( $class, $method ), is_array( $input ) ? $input : array() );
				},
				'permission_callback' => static function () use ( $cap ) {
					return current_user_can( $cap );
				},
				'meta'                => array(
					'show_in_rest' => false,
					'mcp'          => array( 'public' => false ), // Only AI Agent Control's own connector serves these.
					'annotations'  => array(
						'readonly'    => 'read' === $def['tier'],
						'destructive' => 'destructive' === $def['tier'],
						'idempotent'  => 'read' === $def['tier'],
					),
				),
			)
		);
	}

	/* ---------- Helpers shared by the tool groups ---------- */

	public static function error( $code, $message, $status = 400 ) {
		return new WP_Error( 'wcac_' . $code, $message, array( 'status' => $status ) );
	}

	public static function not_allowed( $what ) {
		/* translators: %s: what the agent tried to do */
		return self::error( 'forbidden', sprintf( __( 'The account this agent acts for is not allowed to %s.', 'windcodex-ai-agent-control' ), $what ), 403 );
	}

	public static function int_arg( array $input, $key, $default = 0 ) {
		return isset( $input[ $key ] ) ? (int) $input[ $key ] : (int) $default;
	}

	public static function str_arg( array $input, $key, $default = '' ) {
		return isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : $default;
	}

	/** A page size between 1 and 100. */
	public static function per_page( array $input, $default = 20 ) {
		return max( 1, min( 100, self::int_arg( $input, 'per_page', $default ) ) );
	}

	public static function page( array $input ) {
		return max( 1, self::int_arg( $input, 'page', 1 ) );
	}

	/** Schema pieces used by many tools. */
	public static function paging_schema() {
		return array(
			'per_page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20, 'description' => 'How many to return, up to 100.' ),
			'page'     => array( 'type' => 'integer', 'minimum' => 1, 'default' => 1, 'description' => 'Page of results, starting at 1.' ),
		);
	}

	/** A date in the site's time zone, or '' for an empty date. */
	public static function local_date( $mysql_date ) {
		return ( empty( $mysql_date ) || '0000-00-00 00:00:00' === $mysql_date ) ? '' : (string) $mysql_date;
	}
}
