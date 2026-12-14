<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Categories, tags and other taxonomies: list, create, rename, delete, and assign to content.
 */
class WCAC_Tools_Terms {

	/** Taxonomies these tools leave alone: menus and theme internals have their own screens. */
	const EXCLUDED = array( 'nav_menu', 'link_category', 'post_format', 'wp_theme', 'wp_template_part_area', 'wp_pattern_category', 'product_type', 'product_visibility', 'product_shipping_class' );

	public static function tools() {
		$tax     = array( 'type' => 'string', 'default' => 'category', 'description' => 'Taxonomy, such as category or post_tag. See list-taxonomies for the others.' );
		$tax_opt = array( 'type' => 'string', 'description' => 'Optional check: the taxonomy the term should belong to.' );

		return array(
			'list-taxonomies' => array(
				'label'       => __( 'List taxonomies', 'windcodex-ai-agent-control' ),
				'description' => __( 'Lists the ways content is grouped on this site, such as categories, tags and product categories, with the content types each applies to.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'edit_posts',
				'cb'          => 'list_taxonomies',
			),
			'list-terms'      => array(
				'label'       => __( 'List categories and tags', 'windcodex-ai-agent-control' ),
				'description' => __( 'Lists the categories, tags or terms of another taxonomy, with how many items use each.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'edit_posts',
				'cb'          => 'list_terms',
				'schema'      => array(
					'properties' => array_merge(
						array(
							'taxonomy'   => $tax,
							'search'     => array( 'type' => 'string', 'description' => 'Part of a name to look for.' ),
							'hide_empty' => array( 'type' => 'boolean', 'default' => false, 'description' => 'Leave out terms no item uses.' ),
						),
						WCAC_Tools::paging_schema()
					),
				),
			),
			'create-term'     => array(
				'label'       => __( 'Create a category or tag', 'windcodex-ai-agent-control' ),
				'description' => __( 'Adds a category, tag or term of another taxonomy.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'edit_posts',
				'cb'          => 'create_term',
				'schema'      => array(
					'properties' => array(
						'taxonomy'    => $tax,
						'name'        => array( 'type' => 'string', 'description' => 'The name.' ),
						'slug'        => array( 'type' => 'string', 'description' => 'URL part. Made from the name if left out.' ),
						'parent'      => array( 'type' => 'integer', 'minimum' => 0, 'description' => 'Parent term ID, for nested taxonomies such as categories.' ),
						'description' => array( 'type' => 'string' ),
					),
					'required'   => array( 'name' ),
				),
			),
			'update-term'     => array(
				'label'       => __( 'Update a category or tag', 'windcodex-ai-agent-control' ),
				'description' => __( 'Renames a category, tag or other term, or changes its slug, parent or description. Only the fields given change.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'edit_posts',
				'cb'          => 'update_term',
				'schema'      => array(
					'properties' => array(
						'id'          => array( 'type' => 'integer', 'description' => 'Term ID.' ),
						'taxonomy'    => $tax_opt,
						'name'        => array( 'type' => 'string' ),
						'slug'        => array( 'type' => 'string' ),
						'parent'      => array( 'type' => 'integer', 'minimum' => 0 ),
						'description' => array( 'type' => 'string' ),
					),
					'required'   => array( 'id' ),
				),
			),
			'delete-term'     => array(
				'label'       => __( 'Delete a category or tag', 'windcodex-ai-agent-control' ),
				'description' => __( 'Deletes a category, tag or other term. The content stays; it just loses that term. Posts left with no category go to the default category. This cannot be undone.', 'windcodex-ai-agent-control' ),
				'tier'        => 'destructive',
				'cap'         => 'manage_categories',
				'cb'          => 'delete_term',
				'schema'      => array(
					'properties' => array(
						'id'       => array( 'type' => 'integer', 'description' => 'Term ID.' ),
						'taxonomy' => $tax_opt,
					),
					'required'   => array( 'id' ),
				),
			),
			'set-post-terms'  => array(
				'label'       => __( 'Set a post\'s categories or tags', 'windcodex-ai-agent-control' ),
				'description' => __( 'Sets the categories, tags or other terms of a post, page or product. Give term IDs or names; a tag name that does not exist yet is created. Add append to keep the ones it has.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'edit_posts',
				'cb'          => 'set_post_terms',
				'schema'      => array(
					'properties' => array(
						'post_id'  => array( 'type' => 'integer', 'description' => 'The post, page or other item ID.' ),
						'taxonomy' => $tax,
						'terms'    => array(
							'type'        => 'array',
							'items'       => array( 'type' => array( 'integer', 'string' ) ),
							'description' => 'Term IDs or names. An empty list removes them all.',
						),
						'append'   => array( 'type' => 'boolean', 'default' => false, 'description' => 'Add to the existing terms instead of replacing them.' ),
					),
					'required'   => array( 'post_id', 'terms' ),
				),
			),
		);
	}

	/* ---------- Helpers ---------- */

	public static function allowed() {
		$out = array();
		foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $name => $obj ) {
			if ( ! in_array( $name, self::EXCLUDED, true ) && 0 !== strpos( $name, 'pa_' ) ) {
				$out[ $name ] = $obj;
			}
		}
		return $out;
	}

	/** @return WP_Taxonomy|WP_Error */
	private static function tax_or_error( $name ) {
		$all = self::allowed();
		if ( ! isset( $all[ $name ] ) ) {
			/* translators: %s: taxonomy name */
			return WCAC_Tools::error( 'bad_taxonomy', sprintf( __( 'These tools cannot work with the taxonomy "%s". Use list-taxonomies to see the ones they can.', 'windcodex-ai-agent-control' ), $name ) );
		}
		return $all[ $name ];
	}

	/** @return WP_Term|WP_Error */
	private static function term_or_error( array $input ) {
		$id   = WCAC_Tools::int_arg( $input, 'id' );
		$term = $id ? get_term( $id ) : null;
		if ( ! $term || is_wp_error( $term ) || ! isset( self::allowed()[ $term->taxonomy ] ) ) {
			return WCAC_Tools::error( 'not_found', __( 'No category, tag or term with that ID.', 'windcodex-ai-agent-control' ), 404 );
		}
		$given = WCAC_Tools::str_arg( $input, 'taxonomy' );
		if ( '' !== $given && $given !== $term->taxonomy ) {
			return WCAC_Tools::error( 'wrong_taxonomy', __( 'That term belongs to a different taxonomy.', 'windcodex-ai-agent-control' ) );
		}
		return $term;
	}

	public static function term_summary( WP_Term $t ) {
		return array(
			'id'          => $t->term_id,
			'taxonomy'    => $t->taxonomy,
			'name'        => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
			'slug'        => $t->slug,
			'parent'      => (int) $t->parent,
			'count'       => (int) $t->count,
			'description' => $t->description,
		);
	}

	/* ---------- Tools ---------- */

	public static function list_taxonomies() {
		$out = array();
		foreach ( self::allowed() as $name => $obj ) {
			$out[] = array(
				'name'         => $name,
				'label'        => $obj->labels->name,
				'hierarchical' => (bool) $obj->hierarchical,
				'post_types'   => array_values( (array) $obj->object_type ),
			);
		}
		return array( 'taxonomies' => $out );
	}

	public static function list_terms( array $input ) {
		$tax = self::tax_or_error( WCAC_Tools::str_arg( $input, 'taxonomy', 'category' ) );
		if ( is_wp_error( $tax ) ) {
			return $tax;
		}
		if ( ! current_user_can( $tax->cap->assign_terms ) ) {
			return WCAC_Tools::not_allowed( __( 'see these terms', 'windcodex-ai-agent-control' ) );
		}
		$per  = WCAC_Tools::per_page( $input, 50 );
		$page = WCAC_Tools::page( $input );
		$args = array(
			'taxonomy'   => $tax->name,
			'hide_empty' => ! empty( $input['hide_empty'] ),
			'number'     => $per,
			'offset'     => ( $page - 1 ) * $per,
			'orderby'    => 'name',
		);
		if ( '' !== WCAC_Tools::str_arg( $input, 'search' ) ) {
			$args['search'] = WCAC_Tools::str_arg( $input, 'search' );
		}
		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) ) {
			return $terms;
		}
		$count_args = $args;
		unset( $count_args['number'], $count_args['offset'] );
		return array(
			'taxonomy' => $tax->name,
			'total'    => (int) wp_count_terms( $count_args ),
			'page'     => $page,
			'items'    => array_map( array( __CLASS__, 'term_summary' ), $terms ),
		);
	}

	public static function create_term( array $input ) {
		$tax = self::tax_or_error( WCAC_Tools::str_arg( $input, 'taxonomy', 'category' ) );
		if ( is_wp_error( $tax ) ) {
			return $tax;
		}
		if ( ! current_user_can( $tax->cap->edit_terms ) ) {
			return WCAC_Tools::not_allowed( __( 'add terms here', 'windcodex-ai-agent-control' ) );
		}
		$args = array();
		foreach ( array( 'slug', 'description' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$args[ $key ] = (string) $input[ $key ];
			}
		}
		if ( ! empty( $input['parent'] ) ) {
			if ( ! $tax->hierarchical ) {
				return WCAC_Tools::error( 'no_parents', __( 'This taxonomy is not nested, so a term cannot have a parent.', 'windcodex-ai-agent-control' ) );
			}
			$args['parent'] = (int) $input['parent'];
		}
		$result = wp_insert_term( WCAC_Tools::str_arg( $input, 'name' ), $tax->name, $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'created' => true,
			'term'    => self::term_summary( get_term( $result['term_id'], $tax->name ) ),
		);
	}

	public static function update_term( array $input ) {
		$term = self::term_or_error( $input );
		if ( is_wp_error( $term ) ) {
			return $term;
		}
		if ( ! current_user_can( 'edit_term', $term->term_id ) ) {
			return WCAC_Tools::not_allowed( __( 'edit this term', 'windcodex-ai-agent-control' ) );
		}
		$args = array();
		foreach ( array( 'name', 'slug', 'description' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$args[ $key ] = (string) $input[ $key ];
			}
		}
		if ( isset( $input['parent'] ) ) {
			$args['parent'] = (int) $input['parent'];
		}
		if ( empty( $args ) ) {
			return WCAC_Tools::error( 'nothing_to_change', __( 'Give at least one field to change.', 'windcodex-ai-agent-control' ) );
		}
		$result = wp_update_term( $term->term_id, $term->taxonomy, $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'updated' => true,
			'term'    => self::term_summary( get_term( $term->term_id, $term->taxonomy ) ),
		);
	}

	public static function delete_term( array $input ) {
		$term = self::term_or_error( $input );
		if ( is_wp_error( $term ) ) {
			return $term;
		}
		if ( ! current_user_can( 'delete_term', $term->term_id ) ) {
			return WCAC_Tools::not_allowed( __( 'delete this term', 'windcodex-ai-agent-control' ) );
		}
		if ( (int) get_option( 'default_' . $term->taxonomy ) === $term->term_id ) {
			return WCAC_Tools::error( 'default_term', __( 'This is the default term, which WordPress does not allow to be deleted.', 'windcodex-ai-agent-control' ) );
		}
		$before = self::term_summary( $term );
		$result = wp_delete_term( $term->term_id, $term->taxonomy );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( ! $result ) {
			return WCAC_Tools::error( 'not_deleted', __( 'WordPress did not delete it.', 'windcodex-ai-agent-control' ), 500 );
		}
		return array(
			'deleted' => true,
			'term'    => $before,
		);
	}

	public static function set_post_terms( array $input ) {
		$tax = self::tax_or_error( WCAC_Tools::str_arg( $input, 'taxonomy', 'category' ) );
		if ( is_wp_error( $tax ) ) {
			return $tax;
		}
		$post = get_post( WCAC_Tools::int_arg( $input, 'post_id' ) );
		if ( ! $post || ! is_object_in_taxonomy( $post->post_type, $tax->name ) ) {
			return WCAC_Tools::error( 'not_found', __( 'No item with that ID that uses this taxonomy.', 'windcodex-ai-agent-control' ), 404 );
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) || ! current_user_can( $tax->cap->assign_terms ) ) {
			return WCAC_Tools::not_allowed( __( 'change this item\'s terms', 'windcodex-ai-agent-control' ) );
		}
		$terms = array();
		foreach ( (array) ( isset( $input['terms'] ) ? $input['terms'] : array() ) as $t ) {
			if ( is_int( $t ) || ( is_string( $t ) && ctype_digit( $t ) ) ) {
				$found = get_term( (int) $t, $tax->name );
				if ( ! $found || is_wp_error( $found ) ) {
					/* translators: %s: term ID */
					return WCAC_Tools::error( 'bad_term', sprintf( __( 'No term with ID %s in this taxonomy.', 'windcodex-ai-agent-control' ), $t ) );
				}
				$terms[] = (int) $found->term_id;
			} elseif ( is_string( $t ) && '' !== trim( $t ) ) {
				$found = get_term_by( 'name', trim( $t ), $tax->name );
				if ( $found ) {
					$terms[] = (int) $found->term_id;
				} elseif ( $tax->hierarchical ) {
					/* translators: %s: term name */
					return WCAC_Tools::error( 'bad_term', sprintf( __( 'There is no "%s" here. Create it first with create-term.', 'windcodex-ai-agent-control' ), $t ) );
				} elseif ( current_user_can( $tax->cap->edit_terms ) ) {
					$new = wp_insert_term( trim( $t ), $tax->name );
					if ( is_wp_error( $new ) ) {
						return $new;
					}
					$terms[] = (int) $new['term_id'];
				} else {
					return WCAC_Tools::not_allowed( __( 'add new terms', 'windcodex-ai-agent-control' ) );
				}
			}
		}
		$result = wp_set_object_terms( $post->ID, $terms, $tax->name, ! empty( $input['append'] ) );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$now = get_the_terms( $post->ID, $tax->name );
		return array(
			'updated'  => true,
			'post_id'  => $post->ID,
			'taxonomy' => $tax->name,
			'terms'    => is_array( $now ) ? array_map( array( __CLASS__, 'term_summary' ), $now ) : array(),
		);
	}
}
