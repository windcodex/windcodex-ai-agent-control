<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Comments: read, reply, approve, hold or mark as spam, and move to the trash. Product reviews are
 * WooCommerce comments too, so these tools work on them as well.
 */
class WCAC_Tools_Comments {

	public static function tools() {
		$id = array( 'type' => 'integer', 'description' => 'Comment ID.' );
		return array(
			'list-comments'      => array(
				'label'       => __( 'List comments', 'windcodex-ai-agent-control' ),
				'description' => __( 'Lists comments and product reviews, newest first. Filter by status (such as waiting for approval), post or search words.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'moderate_comments',
				'cb'          => 'list_comments',
				'schema'      => array(
					'properties' => array_merge(
						array(
							'status'  => array( 'type' => 'string', 'enum' => array( 'all', 'approved', 'pending', 'spam', 'trash' ), 'default' => 'all', 'description' => 'pending means waiting for approval. all leaves out spam and trash.' ),
							'post_id' => array( 'type' => 'integer', 'description' => 'Only comments on this post, page or product.' ),
							'search'  => array( 'type' => 'string' ),
						),
						WCAC_Tools::paging_schema()
					),
				),
			),
			'reply-to-comment'   => array(
				'label'       => __( 'Reply to a comment', 'windcodex-ai-agent-control' ),
				'description' => __( 'Posts a reply to a comment or review, as the site account this agent acts for. The reply is published at once. Replying to a comment waiting for approval approves it, as in wp-admin.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'moderate_comments',
				'cb'          => 'reply',
				'schema'      => array(
					'properties' => array(
						'comment_id' => $id,
						'content'    => array( 'type' => 'string', 'description' => 'The reply text.' ),
					),
					'required'   => array( 'comment_id', 'content' ),
				),
			),
			'update-comment'     => array(
				'label'       => __( 'Edit a comment', 'windcodex-ai-agent-control' ),
				'description' => __( 'Changes the text of a comment, review or reply, for example to fix a typo in a reply or remove personal details a visitor posted.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'moderate_comments',
				'cb'          => 'update',
				'schema'      => array(
					'properties' => array(
						'comment_id' => $id,
						'content'    => array( 'type' => 'string', 'description' => 'The new text.' ),
					),
					'required'   => array( 'comment_id', 'content' ),
				),
			),
			'set-comment-status' => array(
				'label'       => __( 'Approve, hold or mark a comment as spam', 'windcodex-ai-agent-control' ),
				'description' => __( 'Approves a comment, sends it back to waiting for approval, or marks it as spam (which can be undone by approving it again).', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'moderate_comments',
				'cb'          => 'set_status',
				'schema'      => array(
					'properties' => array(
						'comment_id' => $id,
						'status'     => array( 'type' => 'string', 'enum' => array( 'approve', 'hold', 'spam' ) ),
					),
					'required'   => array( 'comment_id', 'status' ),
				),
			),
			'trash-comment'      => array(
				'label'       => __( 'Move a comment to the trash', 'windcodex-ai-agent-control' ),
				'description' => __( 'Moves a comment or review to the trash, where it can be restored from wp-admin.', 'windcodex-ai-agent-control' ),
				'tier'        => 'destructive',
				'cap'         => 'moderate_comments',
				'cb'          => 'trash',
				'schema'      => array(
					'properties' => array( 'comment_id' => $id ),
					'required'   => array( 'comment_id' ),
				),
			),
		);
	}

	private static function summary( WP_Comment $c ) {
		$status = wp_get_comment_status( $c );
		return array(
			'id'        => (int) $c->comment_ID,
			'post'      => array(
				'id'    => (int) $c->comment_post_ID,
				'title' => html_entity_decode( get_the_title( $c->comment_post_ID ), ENT_QUOTES, 'UTF-8' ),
			),
			'author'    => $c->comment_author,
			'email'     => $c->comment_author_email,
			'date'      => WCAC_Tools::local_date( $c->comment_date ),
			'status'    => 'unapproved' === $status ? 'pending' : $status,
			'type'      => $c->comment_type ? $c->comment_type : 'comment',
			'parent_id' => (int) $c->comment_parent,
			'content'   => $c->comment_content,
		);
	}

	/** @return WP_Comment|WP_Error */
	private static function comment_or_error( $id ) {
		$c = $id ? get_comment( $id ) : null;
		if ( ! $c ) {
			return WCAC_Tools::error( 'not_found', __( 'No comment with that ID.', 'windcodex-ai-agent-control' ), 404 );
		}
		if ( ! current_user_can( 'edit_comment', $c->comment_ID ) ) {
			return WCAC_Tools::not_allowed( __( 'moderate this comment', 'windcodex-ai-agent-control' ) );
		}
		return $c;
	}

	public static function list_comments( array $input ) {
		$map    = array(
			'all'      => 'all',
			'approved' => 'approve',
			'pending'  => 'hold',
			'spam'     => 'spam',
			'trash'    => 'trash',
		);
		$status = WCAC_Tools::str_arg( $input, 'status', 'all' );
		$per    = WCAC_Tools::per_page( $input );
		$page   = WCAC_Tools::page( $input );
		$args   = array(
			'status' => isset( $map[ $status ] ) ? $map[ $status ] : 'all',
			'number' => $per,
			'offset' => ( $page - 1 ) * $per,
			'type'   => array( 'comment', 'review', 'pingback', 'trackback' ),
		);
		if ( WCAC_Tools::int_arg( $input, 'post_id' ) ) {
			$args['post_id'] = WCAC_Tools::int_arg( $input, 'post_id' );
		}
		if ( '' !== WCAC_Tools::str_arg( $input, 'search' ) ) {
			$args['search'] = WCAC_Tools::str_arg( $input, 'search' );
		}
		$q        = new WP_Comment_Query();
		$comments = $q->query( $args );
		$count    = $args;
		unset( $count['number'], $count['offset'] );
		$count['count'] = true;
		return array(
			'total' => (int) ( new WP_Comment_Query() )->query( $count ),
			'page'  => $page,
			'items' => array_values(
				array_map(
					array( __CLASS__, 'summary' ),
					array_filter(
						$comments,
						static function ( $c ) {
							return current_user_can( 'edit_comment', $c->comment_ID );
						}
					)
				)
			),
		);
	}

	public static function reply( array $input ) {
		$parent = self::comment_or_error( WCAC_Tools::int_arg( $input, 'comment_id' ) );
		if ( is_wp_error( $parent ) ) {
			return $parent;
		}
		$text = trim( (string) ( isset( $input['content'] ) ? $input['content'] : '' ) );
		if ( '' === $text ) {
			return WCAC_Tools::error( 'empty', __( 'The reply is empty.', 'windcodex-ai-agent-control' ) );
		}
		if ( in_array( wp_get_comment_status( $parent ), array( 'spam', 'trash' ), true ) ) {
			return WCAC_Tools::error( 'bad_parent', __( 'That comment is in spam or the trash.', 'windcodex-ai-agent-control' ) );
		}
		if ( '0' === $parent->comment_approved ) {
			wp_set_comment_status( $parent->comment_ID, 'approve' );
		}
		$user = wp_get_current_user();
		$id   = wp_insert_comment(
			wp_slash(
				array(
					'comment_post_ID'      => (int) $parent->comment_post_ID,
					'comment_parent'       => (int) $parent->comment_ID,
					'comment_content'      => wp_kses_post( $text ),
					'comment_type'         => 'review' === $parent->comment_type ? 'comment' : $parent->comment_type,
					'user_id'              => $user->ID,
					'comment_author'       => $user->display_name,
					'comment_author_email' => $user->user_email,
					'comment_author_url'   => $user->user_url,
					'comment_approved'     => 1,
				)
			)
		);
		if ( ! $id ) {
			return WCAC_Tools::error( 'not_posted', __( 'WordPress did not save the reply.', 'windcodex-ai-agent-control' ), 500 );
		}
		return array(
			'created' => true,
			'reply'   => self::summary( get_comment( $id ) ),
		);
	}

	public static function update( array $input ) {
		$c = self::comment_or_error( WCAC_Tools::int_arg( $input, 'comment_id' ) );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		$text = trim( (string) ( isset( $input['content'] ) ? $input['content'] : '' ) );
		if ( '' === $text ) {
			return WCAC_Tools::error( 'empty', __( 'The new text is empty. To remove a comment, move it to the trash.', 'windcodex-ai-agent-control' ) );
		}
		$result = wp_update_comment(
			wp_slash(
				array(
					'comment_ID'      => (int) $c->comment_ID,
					'comment_content' => wp_kses_post( $text ),
				)
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'updated' => true,
			'comment' => self::summary( get_comment( $c->comment_ID ) ),
		);
	}

	public static function set_status( array $input ) {
		$c = self::comment_or_error( WCAC_Tools::int_arg( $input, 'comment_id' ) );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		$status = WCAC_Tools::str_arg( $input, 'status' );
		if ( ! in_array( $status, array( 'approve', 'hold', 'spam' ), true ) ) {
			return WCAC_Tools::error( 'bad_status', __( 'Status must be approve, hold or spam.', 'windcodex-ai-agent-control' ) );
		}
		$ok = 'spam' === $status ? wp_spam_comment( $c ) : wp_set_comment_status( $c, $status );
		if ( ! $ok ) {
			return WCAC_Tools::error( 'not_changed', __( 'WordPress did not change the status.', 'windcodex-ai-agent-control' ), 500 );
		}
		return array(
			'updated' => true,
			'comment' => self::summary( get_comment( $c->comment_ID ) ),
		);
	}

	public static function trash( array $input ) {
		$c = self::comment_or_error( WCAC_Tools::int_arg( $input, 'comment_id' ) );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		if ( 'trash' === $c->comment_approved ) {
			return WCAC_Tools::error( 'in_trash', __( 'This comment is already in the trash.', 'windcodex-ai-agent-control' ) );
		}
		// With the trash turned off, WordPress deletes for good instead; these tools never do that.
		if ( ! EMPTY_TRASH_DAYS ) {
			return WCAC_Tools::error( 'no_trash', __( 'The trash is turned off on this site (EMPTY_TRASH_DAYS is 0), so moving to the trash would delete it for good. Delete it in wp-admin if that is what you want.', 'windcodex-ai-agent-control' ), 409 );
		}
		if ( ! wp_trash_comment( $c ) ) {
			return WCAC_Tools::error( 'not_trashed', __( 'WordPress did not move it to the trash.', 'windcodex-ai-agent-control' ), 500 );
		}
		return array(
			'trashed' => true,
			'comment' => self::summary( get_comment( $c->comment_ID ) ),
		);
	}
}
