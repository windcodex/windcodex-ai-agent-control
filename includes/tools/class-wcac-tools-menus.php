<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classic navigation menus (Appearance > Menus): list, create, add, edit and remove links, and place
 * a menu in a theme location. Block themes build navigation in the Site Editor instead; list-menus says
 * when the active theme is one.
 */
class WCAC_Tools_Menus {

	public static function tools() {
		$item_fields = array(
			'title'     => array( 'type' => 'string', 'description' => 'The link text. For a page or category it defaults to its name.' ),
			'parent_id' => array( 'type' => 'integer', 'minimum' => 0, 'description' => 'Menu item ID to nest this under, for a dropdown. 0 for top level.' ),
			'position'  => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'Place in the menu, starting at 1. Left out: at the end.' ),
		);
		return array(
			'list-menus'           => array(
				'label'       => __( 'List menus', 'windcodex-ai-agent-control' ),
				'description' => __( 'Lists the navigation menus with their links, nested items and the theme locations each is shown in, plus the locations the theme offers.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'edit_theme_options',
				'cb'          => 'list_menus',
			),
			'create-menu'          => array(
				'label'       => __( 'Create a menu', 'windcodex-ai-agent-control' ),
				'description' => __( 'Creates an empty navigation menu, optionally shown in a theme location.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'edit_theme_options',
				'cb'          => 'create_menu',
				'schema'      => array(
					'properties' => array(
						'name'     => array( 'type' => 'string' ),
						'location' => array( 'type' => 'string', 'description' => 'A theme location from list-menus, such as "primary".' ),
					),
					'required'   => array( 'name' ),
				),
			),
			'add-menu-item'        => array(
				'label'       => __( 'Add a link to a menu', 'windcodex-ai-agent-control' ),
				'description' => __( 'Adds a link to a menu: to a page, post or other item (object_id), to a category or tag (term_id), or to any web address (url).', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'edit_theme_options',
				'cb'          => 'add_menu_item',
				'schema'      => array(
					'properties' => array_merge(
						array(
							'menu_id'   => array( 'type' => 'integer', 'description' => 'Menu ID from list-menus.' ),
							'object_id' => array( 'type' => 'integer', 'description' => 'Link to this page, post or other item.' ),
							'term_id'   => array( 'type' => 'integer', 'description' => 'Link to this category, tag or other term.' ),
							'url'       => array( 'type' => 'string', 'description' => 'Link to this address. Needs a title.' ),
						),
						$item_fields
					),
					'required'   => array( 'menu_id' ),
				),
			),
			'update-menu-item'     => array(
				'label'       => __( 'Edit a menu link', 'windcodex-ai-agent-control' ),
				'description' => __( 'Changes a menu link\'s text, address (for custom links), nesting or position. Only the fields given change.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'edit_theme_options',
				'cb'          => 'update_menu_item',
				'schema'      => array(
					'properties' => array_merge(
						array(
							'item_id' => array( 'type' => 'integer', 'description' => 'Menu item ID from list-menus.' ),
							'url'     => array( 'type' => 'string', 'description' => 'New address. Custom links only.' ),
						),
						$item_fields
					),
					'required'   => array( 'item_id' ),
				),
			),
			'remove-menu-item'     => array(
				'label'       => __( 'Remove a link from a menu', 'windcodex-ai-agent-control' ),
				'description' => __( 'Removes one link from a menu. The page or post it pointed to is not touched. Links nested under it move up a level.', 'windcodex-ai-agent-control' ),
				'tier'        => 'destructive',
				'cap'         => 'edit_theme_options',
				'cb'          => 'remove_menu_item',
				'schema'      => array(
					'properties' => array( 'item_id' => array( 'type' => 'integer', 'description' => 'Menu item ID from list-menus.' ) ),
					'required'   => array( 'item_id' ),
				),
			),
			'list-navigation-menus'  => array(
				'label'       => __( 'List block theme navigation menus', 'windcodex-ai-agent-control' ),
				'description' => __( 'For block themes: lists the Navigation menus made in the Site Editor, with their links in order. Each link has a position (such as "2" or "2.1" for a link inside a dropdown) for adding or removing links.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'edit_theme_options',
				'cb'          => 'list_navigation',
			),
			'add-navigation-link'    => array(
				'label'       => __( 'Add a link to a block theme navigation menu', 'windcodex-ai-agent-control' ),
				'description' => __( 'For block themes: adds a link to a Navigation menu, to a page or post (object_id) or to any web address (url). Optionally inside a dropdown, and at a position. A revision of the menu is kept.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'edit_theme_options',
				'cb'          => 'add_navigation_link',
				'schema'      => array(
					'properties' => array(
						'navigation_id' => array( 'type' => 'integer', 'description' => 'Navigation menu ID from list-navigation-menus.' ),
						'label'         => array( 'type' => 'string', 'description' => 'The link text. For a page or post it defaults to its title.' ),
						'object_id'     => array( 'type' => 'integer', 'description' => 'Link to this published page or post.' ),
						'url'           => array( 'type' => 'string', 'description' => 'Link to this address. Needs a label.' ),
						'parent'        => array( 'type' => 'string', 'description' => 'Position of a dropdown to add the link into, such as "3". Left out: top level.' ),
						'position'      => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'Place among its neighbours, starting at 1. Left out: at the end.' ),
					),
					'required'   => array( 'navigation_id' ),
				),
			),
			'remove-navigation-link' => array(
				'label'       => __( 'Remove a link from a block theme navigation menu', 'windcodex-ai-agent-control' ),
				'description' => __( 'For block themes: removes one link, or one dropdown with the links inside it, from a Navigation menu. The page it pointed to is not touched, and a revision of the menu is kept.', 'windcodex-ai-agent-control' ),
				'tier'        => 'destructive',
				'cap'         => 'edit_theme_options',
				'cb'          => 'remove_navigation_link',
				'schema'      => array(
					'properties' => array(
						'navigation_id' => array( 'type' => 'integer', 'description' => 'Navigation menu ID from list-navigation-menus.' ),
						'position'      => array( 'type' => 'string', 'description' => 'The link\'s position from list-navigation-menus, such as "2" or "3.1".' ),
					),
					'required'   => array( 'navigation_id', 'position' ),
				),
			),
			'set-menu-location'    => array(
				'label'       => __( 'Show a menu in a theme location', 'windcodex-ai-agent-control' ),
				'description' => __( 'Shows a menu in one of the theme\'s locations, such as the header, replacing the menu shown there. Use menu_id 0 to empty the location.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'edit_theme_options',
				'cb'          => 'set_menu_location',
				'schema'      => array(
					'properties' => array(
						'location' => array( 'type' => 'string', 'description' => 'A theme location from list-menus.' ),
						'menu_id'  => array( 'type' => 'integer', 'minimum' => 0 ),
					),
					'required'   => array( 'location', 'menu_id' ),
				),
			),
		);
	}

	private static function item_summary( $item ) {
		return array(
			'item_id'   => (int) $item->ID,
			'title'     => html_entity_decode( $item->title, ENT_QUOTES, 'UTF-8' ),
			'url'       => $item->url,
			'type'      => $item->type,
			'object'    => $item->object,
			'object_id' => (int) $item->object_id,
			'parent_id' => (int) $item->menu_item_parent,
			'position'  => (int) $item->menu_order,
		);
	}

	/** @return WP_Term|WP_Error */
	private static function menu_or_error( $id ) {
		$menu = $id ? wp_get_nav_menu_object( $id ) : false;
		if ( ! $menu ) {
			return WCAC_Tools::error( 'not_found', __( 'No menu with that ID.', 'windcodex-ai-agent-control' ), 404 );
		}
		return $menu;
	}

	/** @return WP_Post|WP_Error The menu item, set up with its fields. */
	private static function item_or_error( $id ) {
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || 'nav_menu_item' !== $post->post_type ) {
			return WCAC_Tools::error( 'not_found', __( 'No menu item with that ID.', 'windcodex-ai-agent-control' ), 404 );
		}
		return wp_setup_nav_menu_item( $post );
	}

	private static function menu_of_item( $item_id ) {
		$menus = wp_get_object_terms( $item_id, 'nav_menu', array( 'fields' => 'ids' ) );
		return ( is_array( $menus ) && $menus ) ? (int) $menus[0] : 0;
	}

	public static function list_menus() {
		$locations = get_registered_nav_menus();
		$assigned  = get_nav_menu_locations();
		$out       = array();
		foreach ( wp_get_nav_menus() as $menu ) {
			$items = wp_get_nav_menu_items( $menu->term_id, array( 'update_post_term_cache' => false ) );
			$out[] = array(
				'menu_id'   => (int) $menu->term_id,
				'name'      => $menu->name,
				'locations' => array_keys( array_filter( $assigned, static function ( $m ) use ( $menu ) {
					return (int) $m === (int) $menu->term_id;
				} ) ),
				'items'     => is_array( $items ) ? array_map( array( __CLASS__, 'item_summary' ), $items ) : array(),
			);
		}
		$locs = array();
		foreach ( $locations as $slug => $label ) {
			$locs[] = array(
				'location' => $slug,
				'label'    => $label,
				'menu_id'  => isset( $assigned[ $slug ] ) ? (int) $assigned[ $slug ] : 0,
			);
		}
		$result = array(
			'menus'     => $out,
			'locations' => $locs,
		);
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			$result['note'] = 'The active theme is a block theme. Its header navigation is edited in the Site Editor, so changes to these menus may not show on the site unless a Navigation block uses them.';
		}
		return $result;
	}

	public static function create_menu( array $input ) {
		$name = WCAC_Tools::str_arg( $input, 'name' );
		if ( '' === $name ) {
			return WCAC_Tools::error( 'no_name', __( 'Give the menu a name.', 'windcodex-ai-agent-control' ) );
		}
		$location = WCAC_Tools::str_arg( $input, 'location' );
		if ( '' !== $location && ! array_key_exists( $location, get_registered_nav_menus() ) ) {
			return WCAC_Tools::error( 'bad_location', __( 'The theme has no such location. See list-menus.', 'windcodex-ai-agent-control' ) );
		}
		$id = wp_create_nav_menu( $name );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		if ( '' !== $location ) {
			$assigned              = get_nav_menu_locations();
			$assigned[ $location ] = (int) $id;
			set_theme_mod( 'nav_menu_locations', $assigned );
		}
		return array(
			'created'  => true,
			'menu_id'  => (int) $id,
			'name'     => $name,
			'location' => $location,
		);
	}

	public static function add_menu_item( array $input ) {
		$menu = self::menu_or_error( WCAC_Tools::int_arg( $input, 'menu_id' ) );
		if ( is_wp_error( $menu ) ) {
			return $menu;
		}
		$args = array(
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => WCAC_Tools::int_arg( $input, 'parent_id' ),
		);
		if ( WCAC_Tools::int_arg( $input, 'position' ) ) {
			$args['menu-item-position'] = WCAC_Tools::int_arg( $input, 'position' );
		}
		if ( '' !== WCAC_Tools::str_arg( $input, 'title' ) ) {
			$args['menu-item-title'] = WCAC_Tools::str_arg( $input, 'title' );
		}
		$object_id = WCAC_Tools::int_arg( $input, 'object_id' );
		$term_id   = WCAC_Tools::int_arg( $input, 'term_id' );
		$url       = WCAC_Tools::str_arg( $input, 'url' );
		if ( $object_id ) {
			$post = get_post( $object_id );
			if ( ! $post || 'publish' !== $post->post_status ) {
				return WCAC_Tools::error( 'bad_object', __( 'Menus can only link to published items.', 'windcodex-ai-agent-control' ) );
			}
			$args['menu-item-type']      = 'post_type';
			$args['menu-item-object']    = $post->post_type;
			$args['menu-item-object-id'] = $post->ID;
		} elseif ( $term_id ) {
			$term = get_term( $term_id );
			if ( ! $term || is_wp_error( $term ) ) {
				return WCAC_Tools::error( 'bad_term', __( 'No term with that ID.', 'windcodex-ai-agent-control' ) );
			}
			$args['menu-item-type']      = 'taxonomy';
			$args['menu-item-object']    = $term->taxonomy;
			$args['menu-item-object-id'] = $term->term_id;
		} elseif ( '' !== $url ) {
			if ( empty( $args['menu-item-title'] ) ) {
				return WCAC_Tools::error( 'no_title', __( 'A link to a web address needs a title.', 'windcodex-ai-agent-control' ) );
			}
			$args['menu-item-type'] = 'custom';
			$args['menu-item-url']  = esc_url_raw( $url );
		} else {
			return WCAC_Tools::error( 'no_target', __( 'Give object_id, term_id or url for the link to point to.', 'windcodex-ai-agent-control' ) );
		}
		if ( $args['menu-item-parent-id'] && self::menu_of_item( $args['menu-item-parent-id'] ) !== (int) $menu->term_id ) {
			return WCAC_Tools::error( 'bad_parent', __( 'The parent must be a link in the same menu.', 'windcodex-ai-agent-control' ) );
		}
		$id = wp_update_nav_menu_item( $menu->term_id, 0, wp_slash( $args ) );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$item = self::item_or_error( $id );
		return array(
			'created' => true,
			'menu_id' => (int) $menu->term_id,
			'item'    => is_wp_error( $item ) ? array( 'item_id' => (int) $id ) : self::item_summary( $item ),
		);
	}

	public static function update_menu_item( array $input ) {
		$item = self::item_or_error( WCAC_Tools::int_arg( $input, 'item_id' ) );
		if ( is_wp_error( $item ) ) {
			return $item;
		}
		$menu_id = self::menu_of_item( $item->ID );
		// wp_update_nav_menu_item() resets any field it is not given, so start from the item's current values.
		$args = array(
			'menu-item-db-id'       => $item->ID,
			'menu-item-object-id'   => $item->object_id,
			'menu-item-object'      => $item->object,
			'menu-item-parent-id'   => $item->menu_item_parent,
			'menu-item-position'    => $item->menu_order,
			'menu-item-type'        => $item->type,
			'menu-item-title'       => $item->post_title,
			'menu-item-url'         => $item->url,
			'menu-item-description' => $item->description,
			'menu-item-attr-title'  => $item->attr_title,
			'menu-item-target'      => $item->target,
			'menu-item-classes'     => implode( ' ', (array) $item->classes ),
			'menu-item-xfn'         => $item->xfn,
			'menu-item-status'      => 'publish',
		);
		$changed = false;
		if ( isset( $input['title'] ) ) {
			$args['menu-item-title'] = (string) $input['title'];
			$changed                 = true;
		}
		if ( isset( $input['url'] ) ) {
			if ( 'custom' !== $item->type ) {
				return WCAC_Tools::error( 'not_custom', __( 'Only custom links have their own address. To point elsewhere, remove this link and add a new one.', 'windcodex-ai-agent-control' ) );
			}
			$args['menu-item-url'] = esc_url_raw( (string) $input['url'] );
			$changed               = true;
		}
		if ( isset( $input['parent_id'] ) ) {
			$parent = (int) $input['parent_id'];
			if ( $parent && ( $parent === $item->ID || self::menu_of_item( $parent ) !== $menu_id ) ) {
				return WCAC_Tools::error( 'bad_parent', __( 'The parent must be another link in the same menu.', 'windcodex-ai-agent-control' ) );
			}
			$args['menu-item-parent-id'] = $parent;
			$changed                     = true;
		}
		if ( isset( $input['position'] ) ) {
			$args['menu-item-position'] = max( 1, (int) $input['position'] );
			$changed                    = true;
		}
		if ( ! $changed ) {
			return WCAC_Tools::error( 'nothing_to_change', __( 'Give at least one field to change.', 'windcodex-ai-agent-control' ) );
		}
		$id = wp_update_nav_menu_item( $menu_id, $item->ID, wp_slash( $args ) );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		return array(
			'updated' => true,
			'item'    => self::item_summary( self::item_or_error( $item->ID ) ),
		);
	}

	public static function remove_menu_item( array $input ) {
		$item = self::item_or_error( WCAC_Tools::int_arg( $input, 'item_id' ) );
		if ( is_wp_error( $item ) ) {
			return $item;
		}
		$before = self::item_summary( $item );
		// Links nested under this one move up a level, as they do when a link is removed in wp-admin.
		$children = get_posts(
			array(
				'post_type'      => 'nav_menu_item',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_menu_item_menu_item_parent', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one menu's items.
				'meta_value'     => (string) $item->ID, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one menu's items.
			)
		);
		foreach ( $children as $child ) {
			update_post_meta( $child, '_menu_item_menu_item_parent', (string) (int) $item->menu_item_parent );
		}
		if ( ! wp_delete_post( $item->ID, true ) ) {
			return WCAC_Tools::error( 'not_removed', __( 'WordPress did not remove it.', 'windcodex-ai-agent-control' ), 500 );
		}
		return array(
			'removed' => true,
			'item'    => $before,
		);
	}

	/* ---------- Block theme Navigation menus (wp_navigation posts) ---------- */

	/** @return WP_Post|WP_Error */
	private static function navigation_or_error( $id ) {
		$nav = $id ? get_post( $id ) : null;
		if ( ! $nav || 'wp_navigation' !== $nav->post_type || 'trash' === $nav->post_status ) {
			return WCAC_Tools::error( 'not_found', __( 'No Navigation menu with that ID. See list-navigation-menus.', 'windcodex-ai-agent-control' ), 404 );
		}
		if ( ! current_user_can( 'edit_post', $nav->ID ) ) {
			return WCAC_Tools::not_allowed( __( 'edit this Navigation menu', 'windcodex-ai-agent-control' ) );
		}
		return $nav;
	}

	/** The menu's blocks without the blank space between them. */
	private static function nav_blocks( WP_Post $nav ) {
		return array_values(
			array_filter(
				parse_blocks( $nav->post_content ),
				static function ( $b ) {
					return ! empty( $b['blockName'] );
				}
			)
		);
	}

	/** Readable links, with a position path for each ("2", "2.1"). */
	private static function nav_links( array $blocks, $prefix = '' ) {
		$out = array();
		foreach ( $blocks as $i => $b ) {
			$pos  = $prefix . ( $i + 1 );
			$a    = isset( $b['attrs'] ) ? $b['attrs'] : array();
			$name = $b['blockName'];
			$row  = array(
				'position' => $pos,
				'label'    => isset( $a['label'] ) ? wp_strip_all_tags( $a['label'] ) : '',
				'url'      => isset( $a['url'] ) ? $a['url'] : '',
			);
			if ( 'core/navigation-link' === $name ) {
				$row['kind'] = 'link';
			} elseif ( 'core/navigation-submenu' === $name ) {
				$row['kind']  = 'dropdown';
				$row['links'] = self::nav_links( isset( $b['innerBlocks'] ) ? array_values( array_filter( $b['innerBlocks'], static function ( $x ) { return ! empty( $x['blockName'] ); } ) ) : array(), $pos . '.' );
			} elseif ( 'core/page-list' === $name ) {
				$row['kind']  = 'page-list';
				$row['label'] = 'All pages (listed automatically)';
			} else {
				$row['kind']  = 'other';
				$row['label'] = $name;
			}
			$out[] = $row;
		}
		return $out;
	}

	/** Keeps innerContent in step with innerBlocks, so serialize_blocks() writes every child. */
	private static function sync_inner( array &$block ) {
		$block['innerBlocks']  = array_values( $block['innerBlocks'] );
		$block['innerContent'] = array_fill( 0, count( $block['innerBlocks'] ), null );
		$block['innerHTML']    = '';
	}

	/**
	 * Finds the list a position points into. "3" is item 3 of the top level; "3.1" is item 1 inside item 3.
	 *
	 * @return array|WP_Error { 0: path of parent indexes, 1: zero-based index }
	 */
	private static function parse_position( $position ) {
		if ( ! preg_match( '/^\d+(\.\d+)*$/', (string) $position ) ) {
			return WCAC_Tools::error( 'bad_position', __( 'A position looks like "2" or "3.1". See list-navigation-menus.', 'windcodex-ai-agent-control' ) );
		}
		$parts = array_map( 'intval', explode( '.', (string) $position ) );
		$last  = array_pop( $parts ) - 1;
		return array( array_map( static function ( $n ) { return $n - 1; }, $parts ), $last );
	}

	/** Returns a reference to the list of blocks at a parent path, or null if the path is not a dropdown. */
	private static function &list_at( array &$blocks, array $path ) {
		$null = null;
		$list = &$blocks;
		foreach ( $path as $i ) {
			if ( ! isset( $list[ $i ] ) || 'core/navigation-submenu' !== $list[ $i ]['blockName'] ) {
				return $null;
			}
			$list[ $i ]['innerBlocks'] = array_values( array_filter( $list[ $i ]['innerBlocks'], static function ( $x ) { return ! empty( $x['blockName'] ); } ) );
			$list = &$list[ $i ]['innerBlocks'];
		}
		return $list;
	}

	/** Re-syncs every dropdown after a change, then saves the menu (keeping a revision). */
	private static function save_nav( WP_Post $nav, array $blocks ) {
		$fix = static function ( array &$list ) use ( &$fix ) {
			foreach ( $list as &$b ) {
				// Only dropdowns: other blocks keep their own saved markup untouched.
				if ( 'core/navigation-submenu' === $b['blockName'] ) {
					$b['innerBlocks'] = array_values( array_filter( (array) $b['innerBlocks'], static function ( $x ) { return ! empty( $x['blockName'] ); } ) );
					$fix( $b['innerBlocks'] );
					self::sync_inner( $b );
				}
			}
		};
		$fix( $blocks );
		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $nav->ID,
					'post_content' => serialize_blocks( $blocks ),
				)
			),
			true
		);
		return is_wp_error( $result ) ? $result : true;
	}

	public static function list_navigation() {
		$out = array();
		foreach ( get_posts( array( 'post_type' => 'wp_navigation', 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 50, 'orderby' => 'modified', 'order' => 'DESC' ) ) as $nav ) {
			$out[] = array(
				'navigation_id' => $nav->ID,
				'title'         => $nav->post_title,
				'modified'      => WCAC_Tools::local_date( $nav->post_modified ),
				'links'         => self::nav_links( self::nav_blocks( $nav ) ),
			);
		}
		$result = array( 'navigation_menus' => $out );
		if ( ! ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) ) {
			$result['note'] = 'The active theme is a classic theme, so its menus are the ones in list-menus. These Navigation menus show only where a Navigation block uses them.';
		} elseif ( ! $out ) {
			$result['note'] = 'No Navigation menus are saved yet. The header may list pages automatically until a menu is created in the Site Editor.';
		}
		return $result;
	}

	public static function add_navigation_link( array $input ) {
		$nav = self::navigation_or_error( WCAC_Tools::int_arg( $input, 'navigation_id' ) );
		if ( is_wp_error( $nav ) ) {
			return $nav;
		}
		$label = WCAC_Tools::str_arg( $input, 'label' );
		$attrs = array();
		$obj   = WCAC_Tools::int_arg( $input, 'object_id' );
		$url   = WCAC_Tools::str_arg( $input, 'url' );
		if ( $obj ) {
			$post = get_post( $obj );
			if ( ! $post || 'publish' !== $post->post_status || ! is_post_type_viewable( $post->post_type ) ) {
				return WCAC_Tools::error( 'bad_object', __( 'Menus can only link to published items.', 'windcodex-ai-agent-control' ) );
			}
			$attrs = array(
				'label' => '' !== $label ? $label : html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
				'type'  => $post->post_type,
				'id'    => $post->ID,
				'url'   => (string) get_permalink( $post ),
				'kind'  => 'post-type',
			);
		} elseif ( '' !== $url ) {
			if ( '' === $label ) {
				return WCAC_Tools::error( 'no_title', __( 'A link to a web address needs a label.', 'windcodex-ai-agent-control' ) );
			}
			$attrs = array(
				'label' => $label,
				'url'   => esc_url_raw( $url ),
				'kind'  => 'custom',
			);
		} else {
			return WCAC_Tools::error( 'no_target', __( 'Give object_id or url for the link to point to.', 'windcodex-ai-agent-control' ) );
		}
		$attrs['label'] = wp_strip_all_tags( $attrs['label'] );

		$blocks = self::nav_blocks( $nav );
		$path   = array();
		if ( '' !== WCAC_Tools::str_arg( $input, 'parent' ) ) {
			$parsed = self::parse_position( WCAC_Tools::str_arg( $input, 'parent' ) );
			if ( is_wp_error( $parsed ) ) {
				return $parsed;
			}
			$path = array_merge( $parsed[0], array( $parsed[1] ) );
		}
		$list = &self::list_at( $blocks, $path );
		if ( null === $list ) {
			return WCAC_Tools::error( 'bad_parent', __( 'That position is not a dropdown in this menu.', 'windcodex-ai-agent-control' ) );
		}
		$new   = array(
			'blockName'    => 'core/navigation-link',
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);
		$at    = WCAC_Tools::int_arg( $input, 'position' );
		$index = ( $at >= 1 && $at <= count( $list ) ) ? $at - 1 : count( $list );
		array_splice( $list, $index, 0, array( $new ) );
		unset( $list );

		$saved = self::save_nav( $nav, $blocks );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		return array(
			'added'         => true,
			'navigation_id' => $nav->ID,
			'links'         => self::nav_links( self::nav_blocks( get_post( $nav->ID ) ) ),
		);
	}

	public static function remove_navigation_link( array $input ) {
		$nav = self::navigation_or_error( WCAC_Tools::int_arg( $input, 'navigation_id' ) );
		if ( is_wp_error( $nav ) ) {
			return $nav;
		}
		$parsed = self::parse_position( WCAC_Tools::str_arg( $input, 'position' ) );
		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}
		$blocks = self::nav_blocks( $nav );
		$list   = &self::list_at( $blocks, $parsed[0] );
		if ( null === $list || ! isset( $list[ $parsed[1] ] ) ) {
			return WCAC_Tools::error( 'bad_position', __( 'There is no link at that position. See list-navigation-menus.', 'windcodex-ai-agent-control' ) );
		}
		$removed = self::nav_links( array( $list[ $parsed[1] ] ) );
		array_splice( $list, $parsed[1], 1 );
		unset( $list );

		$saved = self::save_nav( $nav, $blocks );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		$removed[0]['position'] = WCAC_Tools::str_arg( $input, 'position' );
		return array(
			'removed'       => $removed[0],
			'navigation_id' => $nav->ID,
			'links'         => self::nav_links( self::nav_blocks( get_post( $nav->ID ) ) ),
		);
	}

	public static function set_menu_location( array $input ) {
		$location = WCAC_Tools::str_arg( $input, 'location' );
		if ( ! array_key_exists( $location, get_registered_nav_menus() ) ) {
			return WCAC_Tools::error( 'bad_location', __( 'The theme has no such location. See list-menus.', 'windcodex-ai-agent-control' ) );
		}
		$menu_id = WCAC_Tools::int_arg( $input, 'menu_id' );
		if ( $menu_id ) {
			$menu = self::menu_or_error( $menu_id );
			if ( is_wp_error( $menu ) ) {
				return $menu;
			}
		}
		$assigned              = get_nav_menu_locations();
		$assigned[ $location ] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $assigned );
		return array(
			'updated'  => true,
			'location' => $location,
			'menu_id'  => $menu_id,
		);
	}
}
