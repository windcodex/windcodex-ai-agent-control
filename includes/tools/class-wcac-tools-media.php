<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The media library: find, read, add an image from a web address, and edit its title, alt text and
 * caption. Nothing here deletes files.
 */
class WCAC_Tools_Media {

	public static function tools() {
		return array(
			'list-media'            => array(
				'label'       => __( 'List media', 'windcodex-ai-agent-control' ),
				'description' => __( 'Lists files in the media library, newest first. Filter by search words or file kind (image, video, audio, application for documents).', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'upload_files',
				'cb'          => 'list_media',
				'schema'      => array(
					'properties' => array_merge(
						array(
							'search'      => array( 'type' => 'string', 'description' => 'Words to look for in the title, caption or file name.' ),
							'kind'        => array( 'type' => 'string', 'enum' => array( 'any', 'image', 'video', 'audio', 'application' ), 'default' => 'any' ),
							'missing_alt' => array( 'type' => 'boolean', 'default' => false, 'description' => 'Only images with no alt text.' ),
						),
						WCAC_Tools::paging_schema()
					),
				),
			),
			'get-media'             => array(
				'label'       => __( 'Read a media item', 'windcodex-ai-agent-control' ),
				'description' => __( 'Returns one media item: its address, file type, size, dimensions, alt text, caption, description and the item it is attached to.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'upload_files',
				'cb'          => 'get_media',
				'schema'      => array(
					'properties' => array( 'id' => array( 'type' => 'integer', 'description' => 'Media ID.' ) ),
					'required'   => array( 'id' ),
				),
			),
			'upload-image-from-url' => array(
				'label'       => __( 'Add an image from a web address', 'windcodex-ai-agent-control' ),
				'description' => __( 'Downloads an image (JPG, PNG, GIF or WebP) from a public web address into the media library, optionally attached to a post. Returns the new media ID.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'upload_files',
				'cb'          => 'upload_image',
				'schema'      => array(
					'properties' => array(
						'url'     => array( 'type' => 'string', 'format' => 'uri', 'description' => 'The image\'s public https address.' ),
						'title'   => array( 'type' => 'string' ),
						'alt'     => array( 'type' => 'string', 'description' => 'Alt text, describing the image for people who cannot see it.' ),
						'caption' => array( 'type' => 'string' ),
						'post_id' => array( 'type' => 'integer', 'minimum' => 0, 'description' => 'Attach it to this post or page.' ),
					),
					'required'   => array( 'url' ),
				),
			),
			'update-media'          => array(
				'label'       => __( 'Update a media item\'s details', 'windcodex-ai-agent-control' ),
				'description' => __( 'Changes the title, alt text, caption or description of a media item. The file itself is not changed. Only the fields given change.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'upload_files',
				'cb'          => 'update_media',
				'schema'      => array(
					'properties' => array(
						'id'          => array( 'type' => 'integer', 'description' => 'Media ID.' ),
						'title'       => array( 'type' => 'string' ),
						'alt'         => array( 'type' => 'string' ),
						'caption'     => array( 'type' => 'string' ),
						'description' => array( 'type' => 'string' ),
					),
					'required'   => array( 'id' ),
				),
			),
		);
	}

	public static function media_summary( WP_Post $att ) {
		$meta = wp_get_attachment_metadata( $att->ID );
		$out  = array(
			'id'        => $att->ID,
			'title'     => $att->post_title,
			'url'       => (string) wp_get_attachment_url( $att->ID ),
			'mime_type' => $att->post_mime_type,
			'date'      => WCAC_Tools::local_date( $att->post_date ),
		);
		if ( wp_attachment_is_image( $att ) ) {
			$out['alt']    = (string) get_post_meta( $att->ID, '_wp_attachment_image_alt', true );
			$out['width']  = isset( $meta['width'] ) ? (int) $meta['width'] : null;
			$out['height'] = isset( $meta['height'] ) ? (int) $meta['height'] : null;
		}
		return $out;
	}

	/** @return WP_Post|WP_Error */
	private static function media_or_error( $id ) {
		$att = $id ? get_post( $id ) : null;
		if ( ! $att || 'attachment' !== $att->post_type ) {
			return WCAC_Tools::error( 'not_found', __( 'No media item with that ID.', 'windcodex-ai-agent-control' ), 404 );
		}
		return $att;
	}

	public static function list_media( array $input ) {
		$args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => WCAC_Tools::per_page( $input ),
			'paged'          => WCAC_Tools::page( $input ),
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		$kind = WCAC_Tools::str_arg( $input, 'kind', 'any' );
		if ( in_array( $kind, array( 'image', 'video', 'audio', 'application' ), true ) ) {
			$args['post_mime_type'] = $kind;
		}
		if ( '' !== WCAC_Tools::str_arg( $input, 'search' ) ) {
			$args['s'] = WCAC_Tools::str_arg( $input, 'search' );
		}
		if ( ! empty( $input['missing_alt'] ) ) {
			$args['post_mime_type'] = 'image';
			$args['meta_query']     = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the agent asked for this filter.
				'relation' => 'OR',
				array(
					'key'     => '_wp_attachment_image_alt',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => '_wp_attachment_image_alt',
					'value' => '',
				),
			);
		}
		$args['perm'] = 'editable';
		$q = new WP_Query( $args );
		$editable = array_filter(
			$q->posts,
			static function ( $att ) {
				return current_user_can( 'edit_post', $att->ID );
			}
		);
		return array(
			'total' => (int) $q->found_posts,
			'pages' => (int) $q->max_num_pages,
			'page'  => $args['paged'],
			'items' => array_values( array_map( array( __CLASS__, 'media_summary' ), $editable ) ),
		);
	}

	public static function get_media( array $input ) {
		$att = self::media_or_error( WCAC_Tools::int_arg( $input, 'id' ) );
		if ( is_wp_error( $att ) ) {
			return $att;
		}
		if ( ! current_user_can( 'edit_post', $att->ID ) ) {
			return WCAC_Tools::error( 'forbidden', __( 'You cannot see this file.', 'windcodex-ai-agent-control' ) );
		}
		$file = get_attached_file( $att->ID );
		return array_merge(
			self::media_summary( $att ),
			array(
				'caption'     => $att->post_excerpt,
				'description' => $att->post_content,
				'file_name'   => $file ? wp_basename( $file ) : '',
				'file_size'   => ( $file && file_exists( $file ) ) ? (int) filesize( $file ) : null,
				'attached_to' => $att->post_parent ? array(
					'id'    => (int) $att->post_parent,
					'title' => get_the_title( $att->post_parent ),
				) : null,
				'edit'        => (string) get_edit_post_link( $att->ID, 'raw' ),
			)
		);
	}

	public static function upload_image( array $input ) {
		$url = esc_url_raw( WCAC_Tools::str_arg( $input, 'url' ), array( 'http', 'https' ) );
		if ( '' === $url || ! wp_http_validate_url( $url ) ) {
			return WCAC_Tools::error( 'bad_url', __( 'Give a public http or https address.', 'windcodex-ai-agent-control' ) );
		}
		$post_id = WCAC_Tools::int_arg( $input, 'post_id' );
		if ( $post_id && ! current_user_can( 'edit_post', $post_id ) ) {
			return WCAC_Tools::not_allowed( __( 'attach media to that item', 'windcodex-ai-agent-control' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// media_sideload_image() only accepts image file types and downloads with wp_safe_remote_get(),
		// which refuses local and private network addresses.
		$id = media_sideload_image( $url, $post_id, WCAC_Tools::str_arg( $input, 'title' ) ? WCAC_Tools::str_arg( $input, 'title' ) : null, 'id' );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$id = (int) $id;
		if ( isset( $input['alt'] ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( (string) $input['alt'] ) );
		}
		$update = array( 'ID' => $id );
		if ( '' !== WCAC_Tools::str_arg( $input, 'title' ) ) {
			$update['post_title'] = WCAC_Tools::str_arg( $input, 'title' );
		}
		if ( isset( $input['caption'] ) ) {
			$update['post_excerpt'] = (string) $input['caption'];
		}
		if ( count( $update ) > 1 ) {
			wp_update_post( wp_slash( $update ) );
		}
		return array(
			'created' => true,
			'media'   => self::media_summary( get_post( $id ) ),
		);
	}

	public static function update_media( array $input ) {
		$att = self::media_or_error( WCAC_Tools::int_arg( $input, 'id' ) );
		if ( is_wp_error( $att ) ) {
			return $att;
		}
		if ( ! current_user_can( 'edit_post', $att->ID ) ) {
			return WCAC_Tools::not_allowed( __( 'edit this media item', 'windcodex-ai-agent-control' ) );
		}
		$update = array( 'ID' => $att->ID );
		$map    = array(
			'title'       => 'post_title',
			'caption'     => 'post_excerpt',
			'description' => 'post_content',
		);
		foreach ( $map as $key => $field ) {
			if ( isset( $input[ $key ] ) ) {
				$update[ $field ] = (string) $input[ $key ];
			}
		}
		if ( 1 === count( $update ) && ! isset( $input['alt'] ) ) {
			return WCAC_Tools::error( 'nothing_to_change', __( 'Give at least one field to change.', 'windcodex-ai-agent-control' ) );
		}
		if ( count( $update ) > 1 ) {
			$result = wp_update_post( wp_slash( $update ), true );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		if ( isset( $input['alt'] ) ) {
			update_post_meta( $att->ID, '_wp_attachment_image_alt', sanitize_text_field( (string) $input['alt'] ) );
		}
		return array(
			'updated' => true,
			'media'   => self::media_summary( get_post( $att->ID ) ),
		);
	}
}
