<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * User accounts, read only: an agent can look people up but never create, change or remove an account.
 * When the agent's "Hide customer details" switch is on, names and email addresses come back masked.
 */
class WCAC_Tools_Users {

	public static function tools() {
		return array(
			'list-users' => array(
				'label'       => __( 'List users', 'windcodex-ai-agent-control' ),
				'description' => __( 'Lists user accounts with their role, sign-up date and how many posts they wrote. Filter by role or search words. Read only.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'list_users',
				'cb'          => 'list_users',
				'schema'      => array(
					'properties' => array_merge(
						array(
							'role'   => array( 'type' => 'string', 'description' => 'A role such as administrator, editor, author or customer.' ),
							'search' => array( 'type' => 'string', 'description' => 'Part of a name, user name or email address.' ),
						),
						WCAC_Tools::paging_schema()
					),
				),
			),
			'get-user'   => array(
				'label'       => __( 'Read a user', 'windcodex-ai-agent-control' ),
				'description' => __( 'Returns one user account: name, email, role, sign-up date, website and post count. Read only.', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'list_users',
				'cb'          => 'get_user',
				'schema'      => array(
					'properties' => array( 'id' => array( 'type' => 'integer', 'description' => 'User ID.' ) ),
					'required'   => array( 'id' ),
				),
			),
		);
	}

	private static function summary( WP_User $u ) {
		return array(
			'id'           => $u->ID,
			'user_login'   => $u->user_login,
			'display_name' => $u->display_name,
			'email'        => $u->user_email,
			'roles'        => array_values( $u->roles ),
			'registered'   => $u->user_registered,
		);
	}

	public static function list_users( array $input ) {
		$per  = WCAC_Tools::per_page( $input );
		$page = WCAC_Tools::page( $input );
		$args = array(
			'number'      => $per,
			'paged'       => $page,
			'orderby'     => 'registered',
			'order'       => 'DESC',
			'count_total' => true,
		);
		$role = WCAC_Tools::str_arg( $input, 'role' );
		if ( '' !== $role ) {
			if ( ! wp_roles()->is_role( $role ) ) {
				return WCAC_Tools::error( 'bad_role', __( 'There is no such role on this site.', 'windcodex-ai-agent-control' ) );
			}
			$args['role'] = $role;
		}
		$search = WCAC_Tools::str_arg( $input, 'search' );
		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'user_nicename', 'display_name' );
		}
		$q      = new WP_User_Query( $args );
		$counts = count_many_users_posts( wp_list_pluck( $q->get_results(), 'ID' ) );
		$items  = array();
		foreach ( $q->get_results() as $u ) {
			$items[] = array_merge( self::summary( $u ), array( 'posts' => isset( $counts[ $u->ID ] ) ? (int) $counts[ $u->ID ] : 0 ) );
		}
		return array(
			'total' => (int) $q->get_total(),
			'page'  => $page,
			'items' => $items,
		);
	}

	public static function get_user( array $input ) {
		$u = get_userdata( WCAC_Tools::int_arg( $input, 'id' ) );
		if ( ! $u ) {
			return WCAC_Tools::error( 'not_found', __( 'No user with that ID.', 'windcodex-ai-agent-control' ), 404 );
		}
		return array_merge(
			self::summary( $u ),
			array(
				'first_name' => $u->first_name,
				'last_name'  => $u->last_name,
				'website'    => $u->user_url,
				'posts'      => (int) count_user_posts( $u->ID ),
			)
		);
	}
}
