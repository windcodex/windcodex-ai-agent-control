<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Posts, pages and other content types: read, create, update, trash and restore, plus revisions.
 * Trashing is the only removal: nothing here deletes permanently.
 */
class WCAC_Tools_Content {

	/** Content types these tools never touch: they have their own tools or are internal. */
	const EXCLUDED_TYPES = array( 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_navigation', 'wp_font_family', 'wp_font_face', 'product_variation', 'shop_order', 'shop_order_refund', 'shop_coupon', 'shop_order_placehold' );

	const STATUSES = array( 'draft', 'pending', 'publish', 'private', 'future' );

	public static function tools() {
		$type   = array( 'type' => 'string', 'default' => 'post', 'description' => 'Content type, such as post or page. See list-post-types for the others.' );
		$fields = array(
			'title'          => array( 'type' => 'string', 'description' => 'Title.' ),
			'content'        => array( 'type' => 'string', 'description' => 'Body, as HTML or block markup.' ),
			'excerpt'        => array( 'type' => 'string', 'description' => 'Short summary.' ),
			'status'         => array( 'type' => 'string', 'enum' => self::STATUSES, 'description' => 'draft, pending (for review), publish, private, or future (needs date).' ),
			'slug'           => array( 'type' => 'string', 'description' => 'The URL part, such as "about-us".' ),
			'date'           => array( 'type' => 'string', 'description' => 'Publish date in the site\'s time zone, "YYYY-MM-DD HH:MM:SS". A future date with status future schedules it.' ),
			'parent'         => array( 'type' => 'integer', 'minimum' => 0, 'description' => 'Parent page ID, for pages and other nested types. 0 for none.' ),
			'menu_order'     => array( 'type' => 'integer', 'description' => 'Sort order, for pages.' ),
			'featured_image' => array( 'type' => 'integer', 'minimum' => 0, 'description' => 'Media ID to use as the featured image. 0 removes it.' ),
		);

		return array(
			'list-post-types'  => array(
				'label'       => __( 'List content types', 'windcodex-ai-agent-control' ),
				'description' => __( 'Lists the content types these tools can work with, such as posts, pages and products, with their taxonomies.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'edit_posts',
				'cb'          => 'list_post_types',
			),
			'list-posts'       => array(
				'label'       => __( 'List posts and pages', 'windcodex-ai-agent-control' ),
				'description' => __( 'Lists posts, pages or another content type, newest first. Filter by status, search words, author or category, and page through the results.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'edit_posts',
				'cb'          => 'list_posts',
				'schema'      => array(
					'properties' => array_merge(
						array(
							'post_type' => $type,
							'status'    => array( 'type' => 'string', 'enum' => array( 'any', 'draft', 'pending', 'publish', 'private', 'future', 'trash' ), 'default' => 'any', 'description' => 'Status to show. "any" means everything except the trash.' ),
							'search'    => array( 'type' => 'string', 'description' => 'Words to look for in the title and content.' ),
							'author'    => array( 'type' => 'integer', 'description' => 'Only items by this user ID.' ),
							'taxonomy'  => array( 'type' => 'string', 'description' => 'With term: the taxonomy, such as category or post_tag.' ),
							'term'      => array( 'type' => 'string', 'description' => 'With taxonomy: a term ID, slug or name.' ),
							'orderby'   => array( 'type' => 'string', 'enum' => array( 'date', 'modified', 'title', 'menu_order' ), 'default' => 'date' ),
							'order'     => array( 'type' => 'string', 'enum' => array( 'asc', 'desc' ), 'default' => 'desc' ),
						),
						WCAC_Tools::paging_schema()
					),
				),
			),
			'search-content'   => array(
				'label'       => __( 'Search all content', 'windcodex-ai-agent-control' ),
				'description' => __( 'Finds posts, pages, products and other content that mention words, across every content type at once, best matches first. Leaves out the trash.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'edit_posts',
				'cb'          => 'search_content',
				'schema'      => array(
					'properties' => array_merge(
						array(
							'search'     => array( 'type' => 'string', 'minLength' => 2, 'description' => 'Words to look for in titles and content.' ),
							'post_types' => array(
								'type'        => 'array',
								'items'       => array( 'type' => 'string' ),
								'description' => 'Only these content types, such as ["post","page"]. Left out: all of them.',
							),
						),
						WCAC_Tools::paging_schema()
					),
					'required'   => array( 'search' ),
				),
			),
			'list-recent-changes' => array(
				'label'       => __( 'List recently changed content', 'windcodex-ai-agent-control' ),
				'description' => __( 'Lists posts, pages, products and other content created or edited recently, across every content type, newest change first, with who made the last change.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'edit_posts',
				'cb'          => 'recent_changes',
				'schema'      => array(
					'properties' => array_merge(
						array(
							'days' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 365, 'default' => 7, 'description' => 'How many days back to look.' ),
						),
						WCAC_Tools::paging_schema()
					),
				),
			),
			'get-post'         => array(
				'label'       => __( 'Read a post or page', 'windcodex-ai-agent-control' ),
				'description' => __( 'Returns one post, page or other item with its full content, status, dates, categories, tags and featured image. Find it by ID, or by URL slug and content type.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'edit_posts',
				'cb'          => 'get_post',
				'schema'      => array(
					'properties' => array(
						'id'        => array( 'type' => 'integer', 'description' => 'The ID. Use this or slug.' ),
						'slug'      => array( 'type' => 'string', 'description' => 'The URL slug, such as "about-us".' ),
						'post_type' => $type,
					),
				),
			),
			'create-post'      => array(
				'label'       => __( 'Create a post or page', 'windcodex-ai-agent-control' ),
				'description' => __( 'Creates a post, page or other item. It is saved as a draft unless another status is asked for, and publishing needs the publish right.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'edit_posts',
				'cb'          => 'create_post',
				'schema'      => array(
					'properties' => array_merge( array( 'post_type' => $type ), $fields ),
					'required'   => array( 'title' ),
				),
			),
			'update-post'      => array(
				'label'       => __( 'Update a post or page', 'windcodex-ai-agent-control' ),
				'description' => __( 'Changes the title, content, excerpt, status, slug, date, parent, order or featured image of an existing item. Only the fields given change. WordPress keeps a revision of the old content.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'edit_posts',
				'cb'          => 'update_post',
				'schema'      => array(
					'properties' => array_merge( array( 'id' => array( 'type' => 'integer', 'description' => 'The ID to change.' ) ), $fields ),
					'required'   => array( 'id' ),
				),
			),
			'duplicate-post'   => array(
				'label'       => __( 'Duplicate a post or page', 'windcodex-ai-agent-control' ),
				'description' => __( 'Makes a draft copy of a post, page or other item, with its content, excerpt, categories, tags, featured image and page builder data. The original is not changed. For WooCommerce products, use WooCommerce\'s own Duplicate link instead.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'edit_posts',
				'cb'          => 'duplicate_post',
				'schema'      => array(
					'properties' => array(
						'id'    => array( 'type' => 'integer', 'description' => 'The ID to copy.' ),
						'title' => array( 'type' => 'string', 'description' => 'Title for the copy. Left out: the original title followed by "(copy)".' ),
					),
					'required'   => array( 'id' ),
				),
			),
			'trash-post'       => array(
				'label'       => __( 'Move a post or page to the trash', 'windcodex-ai-agent-control' ),
				'description' => __( 'Moves a post, page or other item to the trash. It can be restored from the trash for 30 days (or as long as the site keeps it).', 'windcodex-ai-agent-control' ),
				'tier'        => 'destructive',
				'cap'         => 'delete_posts',
				'cb'          => 'trash_post',
				'schema'      => array(
					'properties' => array( 'id' => array( 'type' => 'integer', 'description' => 'The ID to move to the trash.' ) ),
					'required'   => array( 'id' ),
				),
			),
			'restore-post'     => array(
				'label'       => __( 'Restore a post or page from the trash', 'windcodex-ai-agent-control' ),
				'description' => __( 'Takes an item out of the trash. It comes back as a draft, as WordPress does.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'delete_posts',
				'cb'          => 'restore_post',
				'schema'      => array(
					'properties' => array( 'id' => array( 'type' => 'integer', 'description' => 'The ID of the trashed item.' ) ),
					'required'   => array( 'id' ),
				),
			),
			'list-revisions'   => array(
				'label'       => __( 'List revisions', 'windcodex-ai-agent-control' ),
				'description' => __( 'Lists the saved earlier versions of a post or page, newest first, with who saved each one and when.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'edit_posts',
				'cb'          => 'list_revisions',
				'schema'      => array(
					'properties' => array( 'id' => array( 'type' => 'integer', 'description' => 'The post or page ID.' ) ),
					'required'   => array( 'id' ),
				),
			),
			'restore-revision' => array(
				'label'       => __( 'Restore a revision', 'windcodex-ai-agent-control' ),
				'description' => __( 'Puts an earlier version of a post or page back. The current version is kept as a revision, so this can be undone the same way.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'edit_posts',
				'cb'          => 'restore_revision',
				'schema'      => array(
					'properties' => array( 'revision_id' => array( 'type' => 'integer', 'description' => 'A revision ID from list-revisions.' ) ),
					'required'   => array( 'revision_id' ),
				),
			),
		);
	}

	/* ---------- Helpers ---------- */

	/** Content types the tools may touch: those with an admin screen, minus internal ones. */
	public static function allowed_types() {
		$out = array();
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $name => $obj ) {
			if ( ! in_array( $name, self::EXCLUDED_TYPES, true ) ) {
				$out[ $name ] = $obj;
			}
		}
		return $out;
	}

	/** @return WP_Post_Type|WP_Error */
	private static function type_or_error( $type ) {
		$types = self::allowed_types();
		if ( ! isset( $types[ $type ] ) ) {
			/* translators: %s: content type name */
			return WCAC_Tools::error( 'bad_type', sprintf( __( 'These tools cannot work with the content type "%s". Use list-post-types to see the ones they can.', 'windcodex-ai-agent-control' ), $type ) );
		}
		return $types[ $type ];
	}

	/** @return WP_Post|WP_Error A post the tools may touch. */
	private static function post_or_error( $id ) {
		$post = $id > 0 ? get_post( $id ) : null;
		if ( ! $post || ! isset( self::allowed_types()[ $post->post_type ] ) ) {
			/* translators: %d: post ID */
			return WCAC_Tools::error( 'not_found', sprintf( __( 'No post, page or other item with ID %d.', 'windcodex-ai-agent-control' ), $id ), 404 );
		}
		return $post;
	}

	public static function summary( WP_Post $post ) {
		return array(
			'id'       => $post->ID,
			'type'     => $post->post_type,
			'title'    => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'status'   => $post->post_status,
			'date'     => WCAC_Tools::local_date( $post->post_date ),
			'modified' => WCAC_Tools::local_date( $post->post_modified ),
			'link'     => (string) get_permalink( $post ),
		);
	}

	private static function full( WP_Post $post ) {
		$terms = array();
		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $tax ) {
			if ( ! $tax->show_ui ) {
				continue;
			}
			$list = get_the_terms( $post, $tax->name );
			if ( is_array( $list ) ) {
				$terms[ $tax->name ] = array_map(
					static function ( $t ) {
						return array( 'id' => $t->term_id, 'name' => $t->name );
					},
					$list
				);
			}
		}
		$thumb = (int) get_post_thumbnail_id( $post );

		return array_merge(
			self::summary( $post ),
			array(
				'slug'           => $post->post_name,
				'author'         => array(
					'id'   => (int) $post->post_author,
					'name' => get_the_author_meta( 'display_name', $post->post_author ),
				),
				'parent'         => (int) $post->post_parent,
				'menu_order'     => (int) $post->menu_order,
				'excerpt'        => $post->post_excerpt,
				'content'        => $post->post_content,
				'has_password'   => '' !== $post->post_password,
				'terms'          => $terms,
				'featured_image' => $thumb ? array(
					'id'  => $thumb,
					'url' => (string) wp_get_attachment_url( $thumb ),
				) : null,
			)
		);
	}

	/**
	 * Builds the wp_insert_post / wp_update_post fields from the tool input, checking the rights each needs.
	 *
	 * @return array|WP_Error
	 */
	private static function fields_from( array $input, WP_Post_Type $type, $post_id = 0 ) {
		$data = array();
		$map  = array(
			'title'   => 'post_title',
			'content' => 'post_content',
			'excerpt' => 'post_excerpt',
			'slug'    => 'post_name',
		);
		foreach ( $map as $key => $field ) {
			if ( isset( $input[ $key ] ) ) {
				$data[ $field ] = (string) $input[ $key ];
			}
		}
		if ( isset( $input['slug'] ) ) {
			$data['post_name'] = sanitize_title( (string) $input['slug'] );
		}
		if ( isset( $input['menu_order'] ) ) {
			$data['menu_order'] = (int) $input['menu_order'];
		}
		if ( isset( $input['parent'] ) ) {
			$parent = (int) $input['parent'];
			if ( $parent && ( ! $type->hierarchical || ! get_post( $parent ) || get_post_type( $parent ) !== $type->name || $parent === (int) $post_id ) ) {
				return WCAC_Tools::error( 'bad_parent', __( 'The parent must be another item of the same type, and only nested types such as pages have parents.', 'windcodex-ai-agent-control' ) );
			}
			$data['post_parent'] = $parent;
		}
		if ( isset( $input['date'] ) && '' !== $input['date'] ) {
			$ts = strtotime( (string) $input['date'] );
			if ( false === $ts ) {
				return WCAC_Tools::error( 'bad_date', __( 'The date was not understood. Use "YYYY-MM-DD HH:MM:SS" in the site\'s time zone.', 'windcodex-ai-agent-control' ) );
			}
			$data['post_date']     = gmdate( 'Y-m-d H:i:s', $ts );
			$data['post_date_gmt'] = get_gmt_from_date( $data['post_date'] );
			$data['edit_date']     = true;
		}
		if ( isset( $input['status'] ) ) {
			$status = (string) $input['status'];
			if ( ! in_array( $status, self::STATUSES, true ) ) {
				return WCAC_Tools::error( 'bad_status', __( 'Status must be draft, pending, publish, private or future.', 'windcodex-ai-agent-control' ) );
			}
			if ( in_array( $status, array( 'publish', 'private', 'future' ), true ) && ! current_user_can( $type->cap->publish_posts ) ) {
				return WCAC_Tools::not_allowed( __( 'publish this type of content', 'windcodex-ai-agent-control' ) );
			}
			if ( 'future' === $status && empty( $data['post_date'] ) ) {
				return WCAC_Tools::error( 'needs_date', __( 'To schedule, give a future date as well.', 'windcodex-ai-agent-control' ) );
			}
			$data['post_status'] = $status;
		}
		return $data;
	}

	/** Sets or removes the featured image, if the input asks for it. */
	private static function apply_featured_image( $post_id, array $input ) {
		if ( ! isset( $input['featured_image'] ) ) {
			return true;
		}
		$media = (int) $input['featured_image'];
		if ( 0 === $media ) {
			delete_post_thumbnail( $post_id );
			return true;
		}
		if ( ! wp_attachment_is_image( $media ) ) {
			return WCAC_Tools::error( 'bad_image', __( 'The featured image must be the ID of an image in the media library.', 'windcodex-ai-agent-control' ) );
		}
		set_post_thumbnail( $post_id, $media );
		return true;
	}

	/* ---------- Tools ---------- */

	public static function list_post_types() {
		$out = array();
		foreach ( self::allowed_types() as $name => $obj ) {
			if ( ! current_user_can( $obj->cap->edit_posts ) ) {
				continue;
			}
			$out[] = array(
				'name'         => $name,
				'label'        => $obj->labels->name,
				'hierarchical' => (bool) $obj->hierarchical,
				'public'       => (bool) $obj->public,
				'taxonomies'   => array_values( array_filter( get_object_taxonomies( $name ), 'taxonomy_exists' ) ),
			);
		}
		return array( 'post_types' => $out );
	}

	public static function list_posts( array $input ) {
		$type = self::type_or_error( WCAC_Tools::str_arg( $input, 'post_type', 'post' ) );
		if ( is_wp_error( $type ) ) {
			return $type;
		}
		if ( ! current_user_can( $type->cap->edit_posts ) ) {
			return WCAC_Tools::not_allowed( __( 'see this type of content', 'windcodex-ai-agent-control' ) );
		}
		$status = WCAC_Tools::str_arg( $input, 'status', 'any' );
		$args   = array(
			'post_type'           => $type->name,
			'post_status'         => $status,
			'posts_per_page'      => WCAC_Tools::per_page( $input ),
			'paged'               => WCAC_Tools::page( $input ),
			'orderby'             => in_array( WCAC_Tools::str_arg( $input, 'orderby' ), array( 'date', 'modified', 'title', 'menu_order' ), true ) ? WCAC_Tools::str_arg( $input, 'orderby' ) : 'date',
			'order'               => 'asc' === strtolower( WCAC_Tools::str_arg( $input, 'order' ) ) ? 'ASC' : 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => false,
		);
		if ( '' !== WCAC_Tools::str_arg( $input, 'search' ) ) {
			$args['s'] = WCAC_Tools::str_arg( $input, 'search' );
		}
		if ( WCAC_Tools::int_arg( $input, 'author' ) ) {
			$args['author'] = WCAC_Tools::int_arg( $input, 'author' );
		}
		$tax  = WCAC_Tools::str_arg( $input, 'taxonomy' );
		$term = WCAC_Tools::str_arg( $input, 'term' );
		if ( '' !== $tax && '' !== $term ) {
			if ( ! taxonomy_exists( $tax ) ) {
				return WCAC_Tools::error( 'bad_taxonomy', __( 'That taxonomy does not exist.', 'windcodex-ai-agent-control' ) );
			}
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- the agent asked for this filter.
				array(
					'taxonomy' => $tax,
					'field'    => ctype_digit( $term ) ? 'term_id' : ( term_exists( $term, $tax ) && get_term_by( 'slug', $term, $tax ) ? 'slug' : 'name' ),
					'terms'    => ctype_digit( $term ) ? (int) $term : $term,
				),
			);
		}
		$args['perm'] = 'editable';
		$q     = new WP_Query( $args );
		$items = array();
		foreach ( $q->posts as $post ) {
			if ( current_user_can( 'edit_post', $post->ID ) ) {
				$items[] = self::summary( $post );
			}
		}
		return array(
			'total' => (int) $q->found_posts,
			'pages' => (int) $q->max_num_pages,
			'page'  => $args['paged'],
			'items' => $items,
		);
	}

	/** The content types the current user may see, optionally narrowed to the ones asked for. */
	private static function readable_types( array $input ) {
		$asked = isset( $input['post_types'] ) && is_array( $input['post_types'] ) ? array_map( 'strval', $input['post_types'] ) : array();
		$out   = array();
		foreach ( self::allowed_types() as $name => $obj ) {
			if ( ( ! $asked || in_array( $name, $asked, true ) ) && current_user_can( $obj->cap->edit_posts ) ) {
				$out[] = $name;
			}
		}
		return $out;
	}

	/** Runs a cross-type query and returns the page of results with each item's type. */
	private static function query_all( array $args, array $input ) {
		// Only content the signed-in user may edit, so nobody else's drafts or private posts show up.
		$args['perm'] = 'editable';
		$q     = new WP_Query( $args );
		$items = array();
		foreach ( $q->posts as $post ) {
			if ( current_user_can( 'edit_post', $post->ID ) ) {
				$items[] = self::summary( $post );
			}
		}
		return array(
			'total' => (int) $q->found_posts,
			'pages' => (int) $q->max_num_pages,
			'page'  => WCAC_Tools::page( $input ),
			'items' => $items,
		);
	}

	public static function search_content( array $input ) {
		$search = WCAC_Tools::str_arg( $input, 'search' );
		if ( mb_strlen( $search ) < 2 ) {
			return WCAC_Tools::error( 'short_search', __( 'Give at least two characters to look for.', 'windcodex-ai-agent-control' ) );
		}
		$types = self::readable_types( $input );
		if ( ! $types ) {
			return WCAC_Tools::error( 'bad_type', __( 'None of those content types can be searched. Use list-post-types to see the ones that can.', 'windcodex-ai-agent-control' ) );
		}
		$result           = self::query_all(
			array(
				'post_type'           => $types,
				'post_status'         => 'any',
				's'                   => $search,
				'orderby'             => 'relevance',
				'posts_per_page'      => WCAC_Tools::per_page( $input ),
				'paged'               => WCAC_Tools::page( $input ),
				'ignore_sticky_posts' => true,
			),
			$input
		);
		$result['search'] = $search;
		return $result;
	}

	public static function recent_changes( array $input ) {
		$days  = max( 1, min( 365, WCAC_Tools::int_arg( $input, 'days', 7 ) ) );
		$types = self::readable_types( array() );
		$res   = self::query_all(
			array(
				'post_type'           => $types,
				'post_status'         => 'any',
				'orderby'             => 'modified',
				'order'               => 'DESC',
				'posts_per_page'      => WCAC_Tools::per_page( $input ),
				'paged'               => WCAC_Tools::page( $input ),
				'ignore_sticky_posts' => true,
				'date_query'          => array(
					array(
						'column' => 'post_modified_gmt',
						'after'  => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ),
					),
				),
			),
			$input
		);
		foreach ( $res['items'] as &$item ) {
			$editor               = (int) get_post_meta( $item['id'], '_edit_last', true );
			$item['last_changed_by'] = $editor ? get_the_author_meta( 'display_name', $editor ) : get_the_author_meta( 'display_name', get_post_field( 'post_author', $item['id'] ) );
		}
		unset( $item );
		$res['days'] = $days;
		return $res;
	}

	public static function get_post( array $input ) {
		$id = WCAC_Tools::int_arg( $input, 'id' );
		if ( ! $id && '' !== WCAC_Tools::str_arg( $input, 'slug' ) ) {
			$type = self::type_or_error( WCAC_Tools::str_arg( $input, 'post_type', 'post' ) );
			if ( is_wp_error( $type ) ) {
				return $type;
			}
			$found = get_posts(
				array(
					'name'           => sanitize_title( WCAC_Tools::str_arg( $input, 'slug' ) ),
					'post_type'      => $type->name,
					'post_status'    => 'any',
					'posts_per_page' => 1,
				)
			);
			$id = $found ? $found[0]->ID : 0;
		}
		if ( ! $id ) {
			return WCAC_Tools::error( 'not_found', __( 'Nothing found. Give an ID, or a slug and content type.', 'windcodex-ai-agent-control' ), 404 );
		}
		$post = self::post_or_error( $id );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return WCAC_Tools::not_allowed( __( 'read this item', 'windcodex-ai-agent-control' ) );
		}
		return self::full( $post );
	}

	public static function create_post( array $input ) {
		$type = self::type_or_error( WCAC_Tools::str_arg( $input, 'post_type', 'post' ) );
		if ( is_wp_error( $type ) ) {
			return $type;
		}
		if ( ! current_user_can( $type->cap->create_posts ) ) {
			return WCAC_Tools::not_allowed( __( 'create this type of content', 'windcodex-ai-agent-control' ) );
		}
		$data = self::fields_from( $input, $type );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$data['post_type']   = $type->name;
		$data['post_author'] = get_current_user_id();
		if ( empty( $data['post_status'] ) ) {
			$data['post_status'] = 'draft';
		}
		$id = wp_insert_post( wp_slash( $data ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$thumb = self::apply_featured_image( $id, $input );
		if ( is_wp_error( $thumb ) ) {
			return $thumb;
		}
		return array(
			'created' => true,
			'item'    => self::summary( get_post( $id ) ),
			'edit'    => (string) get_edit_post_link( $id, 'raw' ),
		);
	}

	public static function update_post( array $input ) {
		$post = self::post_or_error( WCAC_Tools::int_arg( $input, 'id' ) );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return WCAC_Tools::not_allowed( __( 'edit this item', 'windcodex-ai-agent-control' ) );
		}
		if ( 'trash' === $post->post_status ) {
			return WCAC_Tools::error( 'in_trash', __( 'This item is in the trash. Restore it first.', 'windcodex-ai-agent-control' ) );
		}
		$data = self::fields_from( $input, get_post_type_object( $post->post_type ), $post->ID );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( empty( $data ) && ! isset( $input['featured_image'] ) ) {
			return WCAC_Tools::error( 'nothing_to_change', __( 'Give at least one field to change.', 'windcodex-ai-agent-control' ) );
		}
		if ( $data ) {
			$data['ID'] = $post->ID;
			$result     = wp_update_post( wp_slash( $data ), true );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		$thumb = self::apply_featured_image( $post->ID, $input );
		if ( is_wp_error( $thumb ) ) {
			return $thumb;
		}
		clean_post_cache( $post->ID );
		return array(
			'updated' => true,
			'item'    => self::summary( get_post( $post->ID ) ),
		);
	}

	/** Fields WordPress keeps about editing and the trash, which a copy must not inherit. */
	const NO_COPY_META = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_wp_trash_meta_status', '_wp_trash_meta_time', '_wp_desired_post_slug', '_wp_trash_meta_comments_status' );

	public static function duplicate_post( array $input ) {
		$post = self::post_or_error( WCAC_Tools::int_arg( $input, 'id' ) );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( 'product' === $post->post_type ) {
			return WCAC_Tools::error( 'use_woocommerce', __( 'Products need WooCommerce\'s own Duplicate, which also handles the SKU, stock and variations.', 'windcodex-ai-agent-control' ) );
		}
		$type = get_post_type_object( $post->post_type );
		if ( ! current_user_can( 'edit_post', $post->ID ) || ! current_user_can( $type->cap->create_posts ) ) {
			return WCAC_Tools::not_allowed( __( 'copy this item', 'windcodex-ai-agent-control' ) );
		}
		$title = WCAC_Tools::str_arg( $input, 'title' );
		$id    = wp_insert_post(
			wp_slash(
				array(
					'post_type'      => $post->post_type,
					'post_status'    => 'draft',
					'post_author'    => get_current_user_id(),
					/* translators: %s: the original title */
					'post_title'     => '' !== $title ? $title : sprintf( __( '%s (copy)', 'windcodex-ai-agent-control' ), $post->post_title ),
					'post_content'   => $post->post_content,
					'post_excerpt'   => $post->post_excerpt,
					'post_parent'    => $post->post_parent,
					'menu_order'     => $post->menu_order,
					'comment_status' => $post->comment_status,
					'ping_status'    => $post->ping_status,
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		foreach ( get_object_taxonomies( $post->post_type ) as $tax ) {
			$terms = wp_get_object_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
			if ( is_array( $terms ) && $terms ) {
				wp_set_object_terms( $id, $terms, $tax );
			}
		}
		// Custom fields, the featured image and page builder data, so the copy looks like the original.
		foreach ( get_post_meta( $post->ID ) as $key => $values ) {
			if ( in_array( $key, self::NO_COPY_META, true ) ) {
				continue;
			}
			foreach ( $values as $value ) {
				add_post_meta( $id, $key, wp_slash( maybe_unserialize( $value ) ) );
			}
		}
		return array(
			'created' => true,
			'copy_of' => $post->ID,
			'item'    => self::summary( get_post( $id ) ),
			'edit'    => (string) get_edit_post_link( $id, 'raw' ),
		);
	}

	public static function trash_post( array $input ) {
		$post = self::post_or_error( WCAC_Tools::int_arg( $input, 'id' ) );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! current_user_can( 'delete_post', $post->ID ) ) {
			return WCAC_Tools::not_allowed( __( 'trash this item', 'windcodex-ai-agent-control' ) );
		}
		if ( 'trash' === $post->post_status ) {
			return WCAC_Tools::error( 'in_trash', __( 'This item is already in the trash.', 'windcodex-ai-agent-control' ) );
		}
		// With the trash turned off, WordPress deletes for good instead; these tools never do that.
		if ( ! EMPTY_TRASH_DAYS ) {
			return WCAC_Tools::error( 'no_trash', __( 'The trash is turned off on this site (EMPTY_TRASH_DAYS is 0), so moving to the trash would delete it for good. Delete it in wp-admin if that is what you want.', 'windcodex-ai-agent-control' ), 409 );
		}
		if ( ! wp_trash_post( $post->ID ) ) {
			return WCAC_Tools::error( 'not_trashed', __( 'WordPress did not move it to the trash.', 'windcodex-ai-agent-control' ), 500 );
		}
		return array(
			'trashed' => true,
			'item'    => self::summary( get_post( $post->ID ) ),
			'undo'    => 'restore-post',
		);
	}

	public static function restore_post( array $input ) {
		$post = self::post_or_error( WCAC_Tools::int_arg( $input, 'id' ) );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! current_user_can( 'delete_post', $post->ID ) ) {
			return WCAC_Tools::not_allowed( __( 'restore this item', 'windcodex-ai-agent-control' ) );
		}
		if ( 'trash' !== $post->post_status ) {
			return WCAC_Tools::error( 'not_in_trash', __( 'This item is not in the trash.', 'windcodex-ai-agent-control' ) );
		}
		if ( ! wp_untrash_post( $post->ID ) ) {
			return WCAC_Tools::error( 'not_restored', __( 'WordPress did not restore it.', 'windcodex-ai-agent-control' ), 500 );
		}
		return array(
			'restored' => true,
			'item'     => self::summary( get_post( $post->ID ) ),
		);
	}

	public static function list_revisions( array $input ) {
		$post = self::post_or_error( WCAC_Tools::int_arg( $input, 'id' ) );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return WCAC_Tools::not_allowed( __( 'see this item\'s revisions', 'windcodex-ai-agent-control' ) );
		}
		$out = array();
		foreach ( wp_get_post_revisions( $post->ID, array( 'posts_per_page' => 50 ) ) as $rev ) {
			$out[] = array(
				'revision_id' => $rev->ID,
				'date'        => WCAC_Tools::local_date( $rev->post_modified ),
				'author'      => get_the_author_meta( 'display_name', $rev->post_author ),
				'title'       => $rev->post_title,
				'autosave'    => wp_is_post_autosave( $rev ) ? true : false,
			);
		}
		return array(
			'post_id'   => $post->ID,
			'revisions' => $out,
		);
	}

	public static function restore_revision( array $input ) {
		$rev = wp_get_post_revision( WCAC_Tools::int_arg( $input, 'revision_id' ) );
		if ( ! $rev ) {
			return WCAC_Tools::error( 'not_found', __( 'No revision with that ID.', 'windcodex-ai-agent-control' ), 404 );
		}
		$post = self::post_or_error( (int) $rev->post_parent );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return WCAC_Tools::not_allowed( __( 'edit this item', 'windcodex-ai-agent-control' ) );
		}
		if ( ! wp_restore_post_revision( $rev->ID ) ) {
			return WCAC_Tools::error( 'not_restored', __( 'WordPress did not restore that revision.', 'windcodex-ai-agent-control' ), 500 );
		}
		return array(
			'restored' => true,
			'item'     => self::summary( get_post( $post->ID ) ),
		);
	}
}
