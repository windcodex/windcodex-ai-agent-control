<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings screens. Everything here only draws HTML; the forms post to the
 * handlers in WCAC_Admin, which check permissions and security tokens.
 */
class WCAC_Admin_UI {

	/* ---------- Page shell ---------- */

	public static function tabs() {
		return array(
			'overview'  => __( 'Overview', 'windcodex-ai-agent-control' ),
			'access'    => __( 'AI access', 'windcodex-ai-agent-control' ),
			'tools'     => __( 'Tools', 'windcodex-ai-agent-control' ),
			'knowledge' => __( 'Knowledge', 'windcodex-ai-agent-control' ),
			'activity'  => __( 'Activity', 'windcodex-ai-agent-control' ),
			'settings'  => __( 'Settings', 'windcodex-ai-agent-control' ),
		);
	}

	public static function current_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( 'connect' === $tab || 'agents' === $tab ) {
			return 'access'; // Older links.
		}
		return isset( self::tabs()[ $tab ] ) ? $tab : 'overview';
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tab = self::current_tab();
		?>
		<div class="wrap wcac-wrap">
			<h1 class="screen-reader-text"><?php esc_html_e( 'AI Agent Control', 'windcodex-ai-agent-control' ); ?></h1>
			<?php // WordPress moves every admin notice to just after this marker, so they sit above the app. ?>
			<hr class="wp-header-end">

			<header class="wcac-top">
				<div class="wcac-breadcrumb">
					<a href="<?php echo esc_url( WCAC_Admin::url( array( 'tab' => 'overview' ) ) ); ?>"><?php esc_html_e( 'AI Agent Control', 'windcodex-ai-agent-control' ); ?></a>
					<span class="wcac-breadcrumb-sep">/</span>
					<span><?php echo esc_html( self::tabs()[ $tab ] ); ?></span>
				</div>
			</header>

			<nav class="wcac-tabs" aria-label="<?php esc_attr_e( 'AI Agent Control sections', 'windcodex-ai-agent-control' ); ?>">
				<?php foreach ( self::tabs() as $key => $label ) : ?>
					<a class="wcac-tab <?php echo $key === $tab ? 'is-active' : ''; ?>" href="<?php echo esc_url( WCAC_Admin::url( array( 'tab' => $key ) ) ); ?>" <?php echo $key === $tab ? 'aria-current="page"' : ''; ?>>
						<?php WCAC_Icons::render( self::TAB_ICONS[ $key ] ?? 'admin-generic' ); ?>
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<main class="wcac-page">
				<?php if ( ! function_exists( 'wp_get_abilities' ) ) : ?>
					<div class="wcac-notice is-error"><?php WCAC_Icons::render( 'warning' ); ?><div><?php esc_html_e( 'This plugin needs WordPress 6.9 or later (the Abilities API).', 'windcodex-ai-agent-control' ); ?></div></div>
				<?php else : ?>
					<?php self::paused_banner(); ?>
					<?php self::notice(); ?>
					<?php self::info_bar( $tab ); ?>
					<?php
					switch ( $tab ) {
						case 'tools':
							self::tools_tab();
							break;
						case 'knowledge':
							self::knowledge_tab();
							break;
						case 'activity':
							self::activity_tab();
							break;
						case 'settings':
							self::settings_tab();
							break;
						case 'access':
							self::access_tab();
							break;
						default:
							self::overview_tab();
					}
					?>
				<?php endif; ?>
			</main>
		</div>
		<?php
	}

	/* ---------- Small building blocks ---------- */

	/** The icon on each tab. */
	const TAB_ICONS = array(
		'overview'  => 'dashboard',
		'access'    => 'businessperson',
		'tools'     => 'admin-tools',
		'knowledge' => 'book-alt',
		'activity'  => 'clipboard',
		'settings'  => 'admin-generic',
	);

	/**
	 * A plain-words summary at the top of each tab, built from what is saved on this site.
	 *
	 * @param string $tab Tab key.
	 */
	private static function info_bar( $tab ) {
		$lead = __( 'With your current setup:', 'windcodex-ai-agent-control' );
		$text = '';
		$b    = static function ( $value ) {
			return '<b>' . esc_html( (string) $value ) . '</b>';
		};

		switch ( $tab ) {
			case 'access':
				return;

			case 'tools':
				$tools   = WCAC_Registry::get_tools();
				$plugins = count( array_unique( wp_list_pluck( $tools, 'provider' ) ) );
				$unrated = 0;
				foreach ( $tools as $t ) {
					if ( WCAC_Tiers::SOURCE_UNRATED === $t['source'] ) {
						++$unrated;
					}
				}
				/* translators: 1: number of tools, 2: number of sources */
				$lead = sprintf( __( '%1$d tools from %2$d sources.', 'windcodex-ai-agent-control' ), count( $tools ), $plugins );
				/* translators: %d: number of unrated tools */
				$text = esc_html( $unrated ? sprintf( _n( '%d tool has no risk rating and counts as Write.', '%d tools have no risk rating and count as Write.', $unrated, 'windcodex-ai-agent-control' ), $unrated ) : __( 'Every tool has a risk rating.', 'windcodex-ai-agent-control' ) );
				break;

			case 'knowledge':
				$pages = 0;
				$notes = 0;
				foreach ( WCAC_Knowledge::entries() as $e ) {
					if ( 'note' === $e['type'] ) {
						++$notes;
					} else {
						++$pages;
					}
				}
				if ( $pages || $notes ) {
					$parts = array();
					if ( $pages ) {
						/* translators: %d: number of pages */
						$parts[] = sprintf( _n( '%d page', '%d pages', $pages, 'windcodex-ai-agent-control' ), $pages );
					}
					if ( $notes ) {
						/* translators: %d: number of notes */
						$parts[] = sprintf( _n( '%d note', '%d notes', $notes, 'windcodex-ai-agent-control' ), $notes );
					}
					/* translators: %s: e.g. "2 pages and 1 note" */
					$lead = sprintf( __( 'You are sharing %s.', 'windcodex-ai-agent-control' ), wp_sprintf( '%l', $parts ) );
					$text = esc_html__( 'AI apps with the knowledge tools can read them.', 'windcodex-ai-agent-control' );
				} else {
					$lead = __( 'Nothing is shared yet.', 'windcodex-ai-agent-control' );
					$text = esc_html__( 'Add a page or a note, such as your shipping policy, so an AI app can answer from it.', 'windcodex-ai-agent-control' );
				}
				break;

			case 'activity':
				$counts = WCAC_Activity::group_counts( 7 );
				if ( $counts['all'] ) {
					/* translators: %s: number of calls */
					$lead = sprintf( _n( '%s call in the last 7 days.', '%s calls in the last 7 days.', $counts['all'], 'windcodex-ai-agent-control' ), number_format_i18n( $counts['all'] ) );
					/* translators: 1: calls that changed something, 2: calls that failed, 3: calls that were blocked */
					$text = sprintf( esc_html__( 'Changed something: %1$s. Did not work: %2$s. Blocked: %3$s.', 'windcodex-ai-agent-control' ), $b( number_format_i18n( $counts['changed'] ) ), $b( number_format_i18n( $counts['problem'] ) ), $b( number_format_i18n( $counts['blocked'] ) ) );
				} else {
					$lead = __( 'No activity yet.', 'windcodex-ai-agent-control' );
					$text = esc_html__( 'Every call an AI app makes is listed here once it connects.', 'windcodex-ai-agent-control' );
				}
				break;

			case 'settings':
				if ( WCAC_Killswitch::is_paused() ) {
					$lead = __( 'AI access is stopped.', 'windcodex-ai-agent-control' );
					$text = esc_html__( 'Every call is refused until you resume.', 'windcodex-ai-agent-control' );
				} else {
					$lead = __( 'AI access is on.', 'windcodex-ai-agent-control' );
					$text = WCAC_Permissions::is_destructive_unlocked()
						? esc_html__( 'Destructive tools are unlocked.', 'windcodex-ai-agent-control' )
						: esc_html__( 'Destructive tools are locked.', 'windcodex-ai-agent-control' );
				}
				break;

			default: // overview.
				$connections = WCAC_OAuth::active_connection_count();
				$counts = WCAC_Activity::group_counts( 7 );
				/* translators: %s: number of connected apps */
				$lead = $connections ? sprintf( _n( '%s app is connected.', '%s apps are connected.', $connections, 'windcodex-ai-agent-control' ), number_format_i18n( $connections ) ) : __( 'No apps are connected yet.', 'windcodex-ai-agent-control' );
				/* translators: 1: tools on this site, 2: calls in the last 7 days */
				$text = sprintf( esc_html__( 'This site has %1$s tools. Calls in the last 7 days: %2$s.', 'windcodex-ai-agent-control' ), $b( count( WCAC_Registry::get_tools() ) ), $b( number_format_i18n( $counts['all'] ) ) );
		}
		?>
		<div class="wcac-infobar">
			<?php WCAC_Icons::render( 'info-outline' ); ?>
			<div>
				<strong><?php echo esc_html( $lead ); ?></strong>
				<?php echo wp_kses( $text, array( 'b' => array() ) ); ?>
			</div>
		</div>
		<?php
	}

	/** A red bar on every screen while the kill switch is on. */
	private static function paused_banner() {
		$info = WCAC_Killswitch::is_paused() ? WCAC_Killswitch::info() : null;
		if ( ! $info ) {
			return;
		}
		$who = get_userdata( (int) $info['user'] );
		?>
		<div class="wcac-notice is-error" role="alert">
			<?php WCAC_Icons::render( 'controls-pause' ); ?>
			<div style="flex:1;">
				<strong><?php esc_html_e( 'AI access is stopped.', 'windcodex-ai-agent-control' ); ?></strong>
				<?php
				/* translators: 1: date and time, 2: user name */
				echo esc_html( sprintf( __( 'Stopped %1$s by %2$s. Every call is refused and no app can connect.', 'windcodex-ai-agent-control' ), self::local_time( gmdate( 'Y-m-d H:i:s', (int) $info['time'] ) ), $who ? $who->display_name : __( 'an administrator', 'windcodex-ai-agent-control' ) ) );
				?>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="wcac_resume_all">
				<?php wp_nonce_field( 'wcac_resume_all' ); ?>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Resume', 'windcodex-ai-agent-control' ); ?></button>
			</form>
		</div>
		<?php
	}

	private static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$code = isset( $_GET['wcac_notice'] ) ? sanitize_key( wp_unslash( $_GET['wcac_notice'] ) ) : '';
		$map  = array(
			'saved'              => array( 'success', __( 'Settings saved.', 'windcodex-ai-agent-control' ) ),
			'stopped'            => array( 'success', __( 'Stopped. Every app was disconnected and all calls are refused until you resume.', 'windcodex-ai-agent-control' ) ),
			'resumed'            => array( 'success', __( 'Resumed. Apps that were disconnected need to sign in again, and you approve each one.', 'windcodex-ai-agent-control' ) ),
			'permissions_saved'  => array( 'success', __( 'Permissions saved.', 'windcodex-ai-agent-control' ) ),
			'reset'              => array( 'success', __( 'Access was reset. Every app was signed out and permissions are back to View only.', 'windcodex-ai-agent-control' ) ),
			'settings_saved'     => array( 'success', __( 'Settings saved.', 'windcodex-ai-agent-control' ) ),
			'check_done'         => array( 'success', __( 'Connection check finished. See the result under Connection check.', 'windcodex-ai-agent-control' ) ),
			'tested'             => array( 'success', __( 'Test finished. The result is under Test connection.', 'windcodex-ai-agent-control' ) ),
			'token_created'      => array( 'success', __( 'Access token created. Copy it now: it is shown once.', 'windcodex-ai-agent-control' ) ),
			'secret_regenerated' => array( 'success', __( 'New secret created. Existing connections were disconnected.', 'windcodex-ai-agent-control' ) ),
			'revoked'            => array( 'success', __( 'All apps were disconnected.', 'windcodex-ai-agent-control' ) ),
			'tiers_saved'        => array( 'success', __( 'Risk ratings saved.', 'windcodex-ai-agent-control' ) ),
			'preset_applied'     => array( 'success', __( 'Profile applied. The permissions below now match it.', 'windcodex-ai-agent-control' ) ),
			'preset_invalid'     => array( 'error', __( 'Choose a profile.', 'windcodex-ai-agent-control' ) ),
		);
		if ( 'knowledge_result' === $code ) {
			$result = get_transient( 'wcac_knowledge_result' );
			delete_transient( 'wcac_knowledge_result' );
			if ( is_array( $result ) && isset( $result['ok'], $result['message'] ) ) {
				$map['knowledge_result'] = array( $result['ok'] ? 'success' : 'error', $result['message'] );
			}
		}
		if ( ! isset( $map[ $code ] ) ) {
			return;
		}
		$icon = 'success' === $map[ $code ][0] ? 'yes-alt' : 'warning';
		printf( '<div class="wcac-notice is-%s" role="status">', esc_attr( $map[ $code ][0] ) );
		WCAC_Icons::render( $icon );
		printf( '<div>%s</div></div>', esc_html( $map[ $code ][1] ) );
	}

	/** The big white header card at the top of a page. */
	private static function hero( $title, $lede, $action = array() ) {
		?>
		<section class="wcac-hero">
			<div>
				<h2 class="wcac-h1"><?php echo esc_html( $title ); ?></h2>
				<p class="wcac-lede"><?php echo esc_html( $lede ); ?></p>
			</div>
			<?php if ( ! empty( $action ) ) : ?>
				<a class="button button-primary button-large" href="<?php echo esc_url( $action[0] ); ?>"><?php echo esc_html( $action[1] ); ?></a>
			<?php endif; ?>
		</section>
		<?php
	}

	/** A number tile on the Overview: icon, value, label, a short line under it, and where a click goes. */
	private static function tile( $icon, $tone, $label, $value, $sub = '', $url = '' ) {
		$tag = '' !== $url ? 'a' : 'div';
		?>
		<<?php echo esc_html( $tag ); ?> class="wcac-tile2 <?php echo esc_attr( $tone ); ?>"<?php echo '' !== $url ? ' href="' . esc_url( $url ) . '"' : ''; ?>>
			<span class="wcac-tile2-icon" aria-hidden="true"><?php WCAC_Icons::render( $icon ); ?></span>
			<span class="wcac-tile2-body">
				<span class="wcac-tile2-label"><?php echo esc_html( $label ); ?></span>
				<span class="wcac-tile2-value"><?php echo esc_html( number_format_i18n( (int) $value ) ); ?></span>
				<?php if ( '' !== $sub ) : ?>
					<span class="wcac-tile2-sub"><?php echo esc_html( $sub ); ?></span>
				<?php endif; ?>
			</span>
		</<?php echo esc_html( $tag ); ?>>
		<?php
	}

	private static function stat( $label, $value, $sub = '', $alert = false ) {
		?>
		<div class="wcac-stat <?php echo $alert ? 'is-alert' : ''; ?>">
			<div class="wcac-stat-label"><?php echo esc_html( $label ); ?></div>
			<div class="wcac-stat-value"><?php echo esc_html( (string) $value ); ?></div>
			<?php if ( '' !== $sub ) : ?>
				<div class="wcac-stat-sub"><?php echo esc_html( $sub ); ?></div>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function card_open( $title, $desc = '', $icon = '', $class = '', $hint = '' ) {
		?>
		<section class="wcac-card <?php echo esc_attr( $class ); ?>">
			<div class="wcac-card-head">
				<div class="wcac-card-headtext">
					<h2 class="wcac-card-title">
						<?php if ( '' !== $icon ) : ?>
							<?php WCAC_Icons::render( $icon ); ?>
						<?php endif; ?>
						<?php echo esc_html( $title ); ?>
					</h2>
					<?php if ( '' !== $desc ) : ?>
						<p class="wcac-card-desc"><?php echo esc_html( $desc ); ?></p>
					<?php endif; ?>
				</div>
				<?php if ( '' !== $hint ) : ?>
					<span class="wcac-card-hint"><?php echo esc_html( $hint ); ?></span>
				<?php endif; ?>
			</div>
			<div class="wcac-card-body">
		<?php
	}

	private static function card_close() {
		echo '</div></section>';
	}

	/** A switch (checkbox) with its label and explanation. */
	private static function switch_field( $name, $checked, $label, $hint = '', $danger = false ) {
		?>
		<div class="wcac-switch-row <?php echo $danger ? 'is-danger' : ''; ?>">
			<label class="wcac-switch">
				<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $checked ); ?>>
				<span class="wcac-slider"></span>
				<span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
			</label>
			<strong><?php echo esc_html( $label ); ?></strong>
		</div>
		<?php if ( '' !== $hint ) : ?>
			<p class="wcac-help"><?php echo esc_html( $hint ); ?></p>
			<?php
		endif;
	}

	/** A form row: the label on the left, a short hint on the right, the control below. */
	private static function field_open( $label, $hint = '', $for = '' ) {
		?>
		<div class="wcac-field">
			<div class="wcac-label-row">
				<?php if ( '' !== $for ) : ?>
					<label class="wcac-field-label" for="<?php echo esc_attr( $for ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php else : ?>
					<span class="wcac-field-label"><?php echo esc_html( $label ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $hint ) : ?>
					<span class="wcac-field-hint"><?php echo esc_html( $hint ); ?></span>
				<?php endif; ?>
			</div>
			<div class="wcac-field-body">
		<?php
	}

	private static function field_close() {
		echo '</div></div>';
	}

	private static function risk_label( $tier ) {
		$labels = array(
			'read'        => __( 'Read', 'windcodex-ai-agent-control' ),
			'write'       => __( 'Write', 'windcodex-ai-agent-control' ),
			'destructive' => __( 'Destructive', 'windcodex-ai-agent-control' ),
		);
		return isset( $labels[ $tier ] ) ? $labels[ $tier ] : ucfirst( (string) $tier );
	}

	private static function risk_badge( $tier ) {
		return sprintf( '<span class="wcac-badge is-%1$s">%2$s</span>', esc_attr( $tier ), esc_html( self::risk_label( $tier ) ) );
	}

	private static function source_label( $source ) {
		$labels = array(
			WCAC_Tiers::SOURCE_OVERRIDE => __( 'Set by you', 'windcodex-ai-agent-control' ),
			WCAC_Tiers::SOURCE_BUILTIN  => __( 'Built-in rating', 'windcodex-ai-agent-control' ),
			WCAC_Tiers::SOURCE_PLUGIN   => __( 'Set by the plugin', 'windcodex-ai-agent-control' ),
			WCAC_Tiers::SOURCE_UNRATED  => __( 'Not rated', 'windcodex-ai-agent-control' ),
		);
		return isset( $labels[ $source ] ) ? $labels[ $source ] : $source;
	}

	/** Tools grouped by the plugin that registered them. */
	private static function group_tools( array $tools ) {
		$groups = array();
		foreach ( $tools as $tool ) {
			$groups[ $tool['group'] ][] = $tool;
		}
		// Sections such as Posts and pages, Media, Orders come first, in a natural order; other plugins follow by name.
		$own = array_flip( WCAC_Registry::group_order() );
		uksort(
			$groups,
			static function ( $a, $b ) use ( $own ) {
				$ra = isset( $own[ $a ] ) ? $own[ $a ] : 100;
				$rb = isset( $own[ $b ] ) ? $own[ $b ] : 100;
				return $ra === $rb ? strcmp( $a, $b ) : $ra - $rb;
			}
		);
		return $groups;
	}

	private static function provider_options( array $groups ) {
		foreach ( $groups as $slug => $group ) {
			printf( '<option value="%1$s">%2$s</option>', esc_attr( $slug ), esc_html( $group[0]['group_label'] ) );
		}
	}

	private static function search_box( $placeholder ) {
		?>
		<div class="wcac-searchbox">
			<?php WCAC_Icons::render( 'search' ); ?>
			<input type="search" data-wcac-search placeholder="<?php echo esc_attr( $placeholder ); ?>" aria-label="<?php echo esc_attr( $placeholder ); ?>">
		</div>
		<?php
	}

	/** Other routes into the site that AI Agent Control cannot govern. */
	private static function bypass_routes() {
		$routes = array();

		if ( class_exists( '\WP\MCP\Core\McpAdapter' ) ) {
			$routes[] = array( 'MCP Adapter', admin_url( 'plugins.php' ) );
		}

		return $routes;
	}

	/**
	 * Warns that other AI connectors on the site skip these permissions. On the AI access tab it is one
	 * line that opens up; on Settings it is always open.
	 */
	private static function bypass_notice( $open = false ) {
		$routes = self::bypass_routes();
		if ( empty( $routes ) ) {
			return;
		}
		$names = implode( ', ', array_map( static function ( $route ) { return $route[0]; }, $routes ) );
		?>
		<details class="wcac-notice is-warning wcac-compact" <?php echo $open ? 'open' : ''; ?>>
			<summary>
				<?php WCAC_Icons::render( 'warning' ); ?>
				<span><strong><?php esc_html_e( 'Other AI connectors are switched on and are not controlled here:', 'windcodex-ai-agent-control' ); ?></strong> <?php echo esc_html( $names ); ?></span>
				<span class="wcac-compact-more"><?php esc_html_e( 'Details', 'windcodex-ai-agent-control' ); ?></span>
			</summary>
			<div class="wcac-compact-body">
				<ul>
					<?php foreach ( $routes as $route ) : ?>
						<li><a href="<?php echo esc_url( $route[1] ); ?>"><?php echo esc_html( $route[0] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
				<?php esc_html_e( 'An AI app connected through one of them is not limited by the permissions here. Turn off their connectors, or deactivate them, if everything should go through AI Agent Control.', 'windcodex-ai-agent-control' ); ?>
			</div>
		</details>
		<?php
	}

	/** "Oct 12, 2026 4:45 am" in the site's time zone, from a UTC date. */
	private static function local_time( $gmt ) {
		return $gmt ? get_date_from_gmt( $gmt, 'M j, Y g:i a' ) : '';
	}

	/** How many tools that exist right now have access. */
	private static function granted_count() {
		$known = array();
		foreach ( WCAC_Registry::get_tools() as $tool ) {
			$known[ $tool['name'] ] = true;
		}
		// Only tools that exist now: a deactivated plugin leaves its stored levels behind.
		return count( array_intersect_key( WCAC_Permissions::get_levels(), $known ) );
	}

	/* ---------- Overview ---------- */

	private static function overview_tab() {
		$connections = WCAC_OAuth::active_connection_count();
		$tools       = WCAC_Registry::get_tools();
		$daily   = WCAC_Activity::daily( 14 );
		$feed    = WCAC_Activity::recent( 8 );
		$week    = 0;
		foreach ( array_slice( $daily, -7 ) as $day ) {
			$week += $day['c'];
		}
		$total14 = 0;
		$max     = 1;
		foreach ( $daily as $day ) {
			$total14 += $day['c'];
			$max      = max( $max, $day['c'] );
		}

		$unrated = 0;
		foreach ( $tools as $t ) {
			if ( WCAC_Tiers::SOURCE_UNRATED === $t['source'] ) {
				$unrated++;
			}
		}
		$unlocked = WCAC_Permissions::is_destructive_unlocked();
		$routes   = self::bypass_routes();
		$rated    = 0 === $unrated || ! empty( WCAC_Tiers::get_overrides() );

		$steps = array(
			array(
				'done'  => self::granted_count() > 0,
				'title' => __( 'Choose what AI apps may use', 'windcodex-ai-agent-control' ),
				'text'  => __( 'Access starts as View only. Pick a profile or grant tools on the Permissions page.', 'windcodex-ai-agent-control' ),
				'url'   => self::access_url( 'permissions' ),
			),
			array(
				'done'  => $connections > 0,
				'title' => __( 'Connect an AI app', 'windcodex-ai-agent-control' ),
				'text'  => __( 'Copy the connector address into your AI app, then approve the sign-in here.', 'windcodex-ai-agent-control' ),
				'url'   => self::access_url( 'connection' ),
			),
			array(
				'done'  => ! empty( $feed ),
				'title' => __( 'Watch the first call', 'windcodex-ai-agent-control' ),
				'text'  => __( 'Ask the AI app to list some posts, then check the Activity tab.', 'windcodex-ai-agent-control' ),
				'url'   => WCAC_Admin::url( array( 'tab' => 'activity' ) ),
			),
			array(
				'done'  => $rated,
				'title' => __( 'Review the risk ratings', 'windcodex-ai-agent-control' ),
				'text'  => $unrated
					/* translators: %d: number of tools without a rating */
					? sprintf( _n( '%d tool has no rating yet.', '%d tools have no rating yet.', $unrated, 'windcodex-ai-agent-control' ), $unrated )
					: __( 'Every tool has a rating.', 'windcodex-ai-agent-control' ),
				'url'   => WCAC_Admin::url( array( 'tab' => 'tools' ) ),
			),
		);
		$done_count = 0;
		foreach ( $steps as $step ) {
			if ( $step['done'] ) {
				$done_count++;
			}
		}
		$percent = (int) round( $done_count / count( $steps ) * 100 );

		$attention = array();
		if ( $unlocked ) {
			$attention[] = array( 'warn', __( 'Destructive tools are unlocked', 'windcodex-ai-agent-control' ), __( 'With the destructive switch on, AI apps can delete and overwrite.', 'windcodex-ai-agent-control' ), WCAC_Admin::url( array( 'tab' => 'settings' ) ) );
		}
		if ( $unrated > 0 ) {
			/* translators: %d: number of tools without a rating */
			$attention[] = array( 'warn', sprintf( _n( '%d tool has no risk rating', '%d tools have no risk rating', $unrated, 'windcodex-ai-agent-control' ), $unrated ), __( 'Nobody has said whether they only read, change or delete things, so they are treated as Write. Open the Tools tab to set a rating.', 'windcodex-ai-agent-control' ), WCAC_Admin::url( array( 'tab' => 'tools' ) ) );
		}
		if ( ! empty( $routes ) ) {
			$names = wp_list_pluck( $routes, 0 );
			/* translators: %s: list of plugin names */
			$attention[] = array( 'warn', __( 'Some AI connections skip these permissions', 'windcodex-ai-agent-control' ), sprintf( __( '%s has its own connector, and apps connected through it are not limited by AI Agent Control. Turn those connectors off if everything should go through here.', 'windcodex-ai-agent-control' ), implode( ', ', $names ) ), WCAC_Admin::url( array( 'tab' => 'settings' ) ) );
		}

		self::hero( __( 'Overview', 'windcodex-ai-agent-control' ), __( 'See what is connected, what needs your attention and what AI apps have just done.', 'windcodex-ai-agent-control' ) );
		?>
		<?php if ( empty( $attention ) ) : ?>
			<div class="wcac-notice is-success"><?php WCAC_Icons::render( 'yes-alt' ); ?><div><?php esc_html_e( 'All clear. Nothing needs your attention.', 'windcodex-ai-agent-control' ); ?></div></div>
		<?php else : ?>
			<?php self::card_open( __( 'Needs attention', 'windcodex-ai-agent-control' ), '', 'flag', 'wcac-attncard', (string) count( $attention ) ); ?>
				<ul class="wcac-attn">
							<?php foreach ( $attention as $item ) : ?>
								<li>
									<span class="wcac-dot is-<?php echo esc_attr( $item[0] ); ?>"></span>
									<div>
										<a class="wcac-attn-title" href="<?php echo esc_url( $item[3] ); ?>"><?php echo esc_html( $item[1] ); ?></a>
										<div class="wcac-attn-text"><?php echo esc_html( $item[2] ); ?></div>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
			<?php self::card_close(); ?>
		<?php endif; ?>

<?php
		$g7       = WCAC_Activity::group_counts( 7 );
		$prev     = 0;
		foreach ( array_slice( $daily, 0, 7 ) as $day ) {
			$prev += $day['c'];
		}
		if ( 0 === $prev ) {
			$trend = $week > 0 ? __( 'None last week', 'windcodex-ai-agent-control' ) : __( 'No calls yet', 'windcodex-ai-agent-control' );
		} elseif ( $week === $prev ) {
			$trend = __( 'Same as last week', 'windcodex-ai-agent-control' );
		} elseif ( $week > $prev ) {
			/* translators: %d: number of calls */
			$trend = sprintf( _n( '%d more than last week', '%d more than last week', $week - $prev, 'windcodex-ai-agent-control' ), $week - $prev );
		} else {
			/* translators: %d: number of calls */
			$trend = sprintf( _n( '%d fewer than last week', '%d fewer than last week', $prev - $week, 'windcodex-ai-agent-control' ), $prev - $week );
		}
		$act = static function ( $show ) {
			return WCAC_Admin::url( array( 'tab' => 'activity', 'show' => $show ) );
		};
		?>
		<div class="wcac-stats wcac-tiles2">
			<?php
			self::tile( 'chart-line', 'is-accent', __( 'Calls, last 7 days', 'windcodex-ai-agent-control' ), $week, $trend, $act( 'all' ) );
			self::tile( 'edit', $g7['changed'] ? 'is-warn' : 'is-idle', __( 'Changes made', 'windcodex-ai-agent-control' ), $g7['changed'], __( 'Write tools that ran', 'windcodex-ai-agent-control' ), $act( 'changed' ) );
			self::tile( 'lock', $g7['blocked'] ? 'is-bad' : 'is-idle', __( 'Blocked', 'windcodex-ai-agent-control' ), $g7['blocked'], __( 'Refused by your rules', 'windcodex-ai-agent-control' ), $act( 'blocked' ) );
			/* translators: %d: number of plugins */
			self::tile( 'admin-tools', 'is-idle', __( 'Tools under control', 'windcodex-ai-agent-control' ), count( $tools ), sprintf( /* translators: %d: number of plugins */ _n( 'From %d plugin', 'From %d plugins', count( array_unique( wp_list_pluck( $tools, 'provider' ) ) ), 'windcodex-ai-agent-control' ), count( array_unique( wp_list_pluck( $tools, 'provider' ) ) ) ), WCAC_Admin::url( array( 'tab' => 'tools' ) ) );
			?>
		</div>

		<div class="wcac-grid-2">
			<div class="wcac-stack">
				<?php
				/* translators: %d: number of calls in 14 days */
				self::card_open( __( 'Calls per day', 'windcodex-ai-agent-control' ), '', 'chart-bar', '', sprintf( _n( '%d call in 14 days', '%d calls in 14 days', $total14, 'windcodex-ai-agent-control' ), $total14 ) );
				?>
					<div class="wcac-bars" role="img" aria-label="<?php esc_attr_e( 'Calls per day over the last 14 days', 'windcodex-ai-agent-control' ); ?>">
						<?php foreach ( $daily as $day ) : ?>
							<?php $h = $day['c'] > 0 ? max( 4, (int) round( $day['c'] / $max * 100 ) ) : 3; ?>
							<div class="wcac-bar <?php echo 0 === $day['c'] ? 'is-empty' : ''; ?>" title="<?php echo esc_attr( $day['date'] . ': ' . $day['c'] ); ?>"><i style="height:<?php echo (int) $h; ?>%"></i></div>
						<?php endforeach; ?>
					</div>
					<div class="wcac-bars-axis"><span><?php echo esc_html( $daily[0]['date'] ); ?></span><span><?php echo esc_html( $daily[ count( $daily ) - 1 ]['date'] ); ?></span></div>
				<?php self::card_close(); ?>

				<?php self::card_open( __( 'Live feed', 'windcodex-ai-agent-control' ), '', 'media-text', '', '' ); ?>
					<?php if ( empty( $feed ) ) : ?>
						<p class="wcac-help" style="margin:0;"><?php esc_html_e( 'No calls yet. They show up here the moment an AI app uses a tool.', 'windcodex-ai-agent-control' ); ?></p>
					<?php else : ?>
						<ul class="wcac-feed wcac-feed2">
							<?php foreach ( $feed as $row ) : ?>
								<?php $view = self::activity_view( $row ); ?>
								<li>
									<span class="wcac-feed-time" title="<?php echo esc_attr( self::local_time( $row->created_at ) ); ?>"><?php echo esc_html( get_date_from_gmt( $row->created_at, 'H:i' ) ); ?></span>
									<span class="wcac-feed-main"><span><?php echo esc_html( '' !== $row->app ? $row->app : __( 'AI app', 'windcodex-ai-agent-control' ) ); ?> ›</span> <?php echo esc_html( $row->ability ); ?></span>
									<span class="wcac-alog-pill is-<?php echo esc_attr( $view[0] ); ?>"><?php echo esc_html( $view[2] ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
						<p style="margin:14px 0 0;"><a href="<?php echo esc_url( WCAC_Admin::url( array( 'tab' => 'activity' ) ) ); ?>"><?php esc_html_e( 'View all activity', 'windcodex-ai-agent-control' ); ?> &rarr;</a></p>
					<?php endif; ?>
				<?php self::card_close(); ?>

				
			</div>

			<div class="wcac-stack">
				<?php self::card_open( __( 'Connected apps', 'windcodex-ai-agent-control' ), '', 'networking' ); ?>
					<?php self::connected_apps_list(); ?>
					<p style="margin:14px 0 0;"><a href="<?php echo esc_url( self::access_url( 'connection' ) ); ?>"><?php esc_html_e( 'Manage connections', 'windcodex-ai-agent-control' ); ?> &rarr;</a></p>
				<?php self::card_close(); ?>

				<?php if ( $done_count < count( $steps ) ) : ?>
				<?php self::card_open( __( 'Getting started', 'windcodex-ai-agent-control' ), '', 'yes-alt', '', $done_count . '/' . count( $steps ) ); ?>
					<div class="wcac-progress"><i style="width:<?php echo (int) $percent; ?>%"></i></div>
					<ol class="wcac-steps">
						<?php foreach ( $steps as $i => $step ) : ?>
							<li class="wcac-step <?php echo $step['done'] ? 'is-done' : ''; ?>">
								<span class="wcac-step-mark"><?php if ( $step['done'] ) { WCAC_Icons::render( 'yes' ); } else { echo (int) ( $i + 1 ); } ?></span>
								<div>
									<a class="wcac-step-title" href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['title'] ); ?></a>
									<div class="wcac-step-text"><?php echo esc_html( $step['text'] ); ?></div>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php self::card_close(); ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/* ---------- AI access ---------- */

	private static function access_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'permissions';
		$section = in_array( $section, array( 'permissions', 'connection', 'settings' ), true ) ? $section : 'permissions';
		$items   = array(
			'permissions' => array( __( 'Permissions', 'windcodex-ai-agent-control' ), 'shield' ),
			'connection'  => array( __( 'Connection', 'windcodex-ai-agent-control' ), 'admin-links' ),
			'settings'    => array( __( 'Settings', 'windcodex-ai-agent-control' ), 'admin-generic' ),
		);

		self::bypass_notice();
		self::access_header();
		?>
		<div class="wcac-split">
			<nav class="wcac-sidenav" aria-label="<?php esc_attr_e( 'AI access sections', 'windcodex-ai-agent-control' ); ?>">
				<?php foreach ( $items as $key => $info ) : ?>
					<a class="<?php echo $key === $section ? 'is-active' : ''; ?>" href="<?php echo esc_url( self::access_url( $key ) ); ?>">
						<?php WCAC_Icons::render( $info[1] ); ?><?php echo esc_html( $info[0] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
			<div>
				<?php
				if ( 'connection' === $section ) {
					self::connection_section();
				} elseif ( 'settings' === $section ) {
					self::access_settings_section();
				} else {
					self::permissions_section();
				}
				?>
			</div>
		</div>
		<?php
	}

	private static function access_url( $section ) {
		return WCAC_Admin::url( array( 'tab' => 'access', 'section' => $section ) );
	}

	/** @return array { 0: tone class, 1: label } The state of AI access right now. */
	private static function access_state( $count ) {
		if ( WCAC_Killswitch::is_paused() ) {
			return array( 'is-bad', __( 'Stopped', 'windcodex-ai-agent-control' ) );
		}
		if ( WCAC_Schedule::is_expired( WCAC_Permissions::settings() ) ) {
			return array( 'is-bad', __( 'Expired', 'windcodex-ai-agent-control' ) );
		}
		return $count > 0 ? array( 'is-ok', __( 'Connected', 'windcodex-ai-agent-control' ) ) : array( 'is-accent', __( 'Ready to connect', 'windcodex-ai-agent-control' ) );
	}

	/** The header of the AI access screen: the state in words, the one next step, and the facts. */
	private static function access_header() {
		$settings = WCAC_Permissions::settings();
		$count    = WCAC_OAuth::active_connection_count();
		$state    = self::access_state( $count );
		$total    = count( WCAC_Registry::get_tools() );
		$granted  = self::granted_count();
		$last     = WCAC_OAuth::last_used();
		$expiry   = WCAC_Schedule::expiry_ts( $settings );
		$expired  = WCAC_Schedule::is_expired( $settings );
		$deletes  = $settings->allow_destructive && WCAC_Permissions::is_destructive_unlocked();

		if ( WCAC_Killswitch::is_paused() ) {
			$hint   = __( 'AI access is stopped, so every call is refused until you resume.', 'windcodex-ai-agent-control' );
			$action = array( WCAC_Admin::url( array( 'tab' => 'settings' ) ), __( 'Open Settings', 'windcodex-ai-agent-control' ), false );
		} elseif ( $expired ) {
			$hint   = __( 'Access has ended, so every call is refused. Extend it to let AI apps work again.', 'windcodex-ai-agent-control' );
			$action = array( self::access_url( 'settings' ), __( 'Extend access', 'windcodex-ai-agent-control' ), true );
		} elseif ( $count > 0 ) {
			/* translators: %d: number of apps */
			$hint   = sprintf( _n( '%d app is signed in and can use the tools you granted.', '%d apps are signed in and can use the tools you granted.', $count, 'windcodex-ai-agent-control' ), $count );
			$action = array( self::access_url( 'connection' ), __( 'Test connection', 'windcodex-ai-agent-control' ), false );
		} else {
			$hint   = __( 'Add the connector address to your AI app, and approve the sign-in here.', 'windcodex-ai-agent-control' );
			$action = array( self::access_url( 'connection' ), __( 'Connect an app', 'windcodex-ai-agent-control' ), true );
		}

		$facts   = array();
		/* translators: 1: tools granted, 2: all tools */
		$facts[] = array( __( 'Tools', 'windcodex-ai-agent-control' ), sprintf( __( '%1$s of %2$s', 'windcodex-ai-agent-control' ), number_format_i18n( $granted ), number_format_i18n( $total ) ), $granted > 0 ? '' : 'is-muted' );
		$facts[] = array( __( 'Apps signed in', 'windcodex-ai-agent-control' ), number_format_i18n( $count ), $count > 0 ? 'is-ok' : 'is-muted' );
		$facts[] = array( __( 'Customer data', 'windcodex-ai-agent-control' ), $settings->redact ? __( 'Masked', 'windcodex-ai-agent-control' ) : __( 'Visible', 'windcodex-ai-agent-control' ), $settings->redact ? 'is-ok' : 'is-warn' );
		$facts[] = array( __( 'Deletes', 'windcodex-ai-agent-control' ), $deletes ? __( 'Allowed', 'windcodex-ai-agent-control' ) : __( 'Locked', 'windcodex-ai-agent-control' ), $deletes ? 'is-warn' : 'is-ok' );
		if ( $expiry ) {
			$facts[] = array( __( 'Access ends', 'windcodex-ai-agent-control' ), $expired ? __( 'Ended', 'windcodex-ai-agent-control' ) : sprintf( /* translators: %s: time left */ __( 'in %s', 'windcodex-ai-agent-control' ), human_time_diff( time(), $expiry ) ), $expired ? 'is-bad' : '' );
		}
		$facts[] = array(
			__( 'Last used', 'windcodex-ai-agent-control' ),
			$last ? sprintf( /* translators: %s: time span such as "5 minutes" */ __( '%s ago', 'windcodex-ai-agent-control' ), human_time_diff( strtotime( $last . ' UTC' ), time() ) ) : __( 'Never', 'windcodex-ai-agent-control' ),
			$last ? '' : 'is-muted',
			$last ? self::local_time( $last ) : '',
		);
		?>
		<section class="wcac-agenthead is-v2">
			<div class="wcac-ah-top">
				<span class="wcac-ah-avatar <?php echo esc_attr( $state[0] ); ?>" aria-hidden="true"><?php WCAC_Icons::render( 'robot' ); ?></span>
				<div class="wcac-ah-id">
					<div class="wcac-ah-title">
						<h2><?php esc_html_e( 'AI access', 'windcodex-ai-agent-control' ); ?></h2>
						<span class="wcac-ah-pill <?php echo esc_attr( $state[0] ); ?>"><span class="wcac-dot <?php echo esc_attr( $state[0] ); ?>"></span><?php echo esc_html( $state[1] ); ?></span>
					</div>
					<p class="wcac-ah-hint"><?php echo esc_html( $hint ); ?></p>
				</div>
				<a class="button <?php echo $action[2] ? 'button-primary' : ''; ?> wcac-ah-action" href="<?php echo esc_url( $action[0] ); ?>"><?php echo esc_html( $action[1] ); ?></a>
			</div>
			<dl class="wcac-ah-facts">
				<?php foreach ( $facts as $f ) : ?>
					<div class="wcac-ah-fact"<?php echo ! empty( $f[3] ) ? ' title="' . esc_attr( $f[3] ) . '"' : ''; ?>>
						<dt><?php echo esc_html( $f[0] ); ?></dt>
						<dd class="<?php echo esc_attr( $f[2] ); ?>"><?php echo esc_html( $f[1] ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		</section>
		<?php
	}

	private static function permissions_section() {
		$settings  = WCAC_Permissions::settings();
		$tools     = WCAC_Registry::get_tools();
		$levels    = WCAC_Permissions::get_levels();
		$groups    = self::group_tools( $tools );
		$available = WCAC_Presets::available( $tools );
		$locked    = ! WCAC_Permissions::is_destructive_unlocked() || ! $settings->allow_destructive;
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wcac-perm-form" data-wcac-dirty data-wcac-filter>
			<input type="hidden" name="action" value="wcac_save_permissions">
			<?php wp_nonce_field( 'wcac_save_permissions' ); ?>

			<section class="wcac-card is-flush">
				<div class="wcac-permbar" data-wcac-ignore-dirty>
					<?php self::search_box( __( 'Search abilities…', 'windcodex-ai-agent-control' ) ); ?>
					<span class="wcac-permbar-filters">
						<select data-wcac-risk aria-label="<?php esc_attr_e( 'Risk', 'windcodex-ai-agent-control' ); ?>">
							<option value=""><?php esc_html_e( 'Any risk', 'windcodex-ai-agent-control' ); ?></option>
							<option value="read"><?php esc_html_e( 'Read', 'windcodex-ai-agent-control' ); ?></option>
							<option value="write"><?php esc_html_e( 'Write', 'windcodex-ai-agent-control' ); ?></option>
							<option value="destructive"><?php esc_html_e( 'Destructive', 'windcodex-ai-agent-control' ); ?></option>
						</select>
						<select data-wcac-grantfilter aria-label="<?php esc_attr_e( 'Show', 'windcodex-ai-agent-control' ); ?>">
							<option value=""><?php esc_html_e( 'All tools', 'windcodex-ai-agent-control' ); ?></option>
							<option value="on"><?php esc_html_e( 'Granted only', 'windcodex-ai-agent-control' ); ?></option>
							<option value="off"><?php esc_html_e( 'Not granted', 'windcodex-ai-agent-control' ); ?></option>
						</select>
					</span>
					<span class="wcac-toolbar-note"><span data-wcac-visible-count></span> <?php esc_html_e( 'shown', 'windcodex-ai-agent-control' ); ?></span>
					<span class="wcac-permbar-actions">
					<select name="preset" form="wcac-preset-form" aria-label="<?php esc_attr_e( 'Profile', 'windcodex-ai-agent-control' ); ?>">
						<option value=""><?php esc_html_e( 'Apply a profile…', 'windcodex-ai-agent-control' ); ?></option>
						<?php foreach ( $available as $key => $preset ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $preset['label'] . ' – ' . WCAC_Presets::counts_text( $key, $tools ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="submit" class="button" form="wcac-preset-form"><?php esc_html_e( 'Apply', 'windcodex-ai-agent-control' ); ?></button>
					<button type="button" class="button" data-wcac-bulk-all="none"><?php esc_html_e( 'Revoke all', 'windcodex-ai-agent-control' ); ?></button>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save permissions', 'windcodex-ai-agent-control' ); ?></button>
					</span>
				</div>

				<?php
				$has_destructive = false;
				foreach ( $tools as $t ) {
					if ( 'destructive' === $t['tier'] ) {
						$has_destructive = true;
						break;
					}
				}
				?>
				<?php if ( $has_destructive && $locked ) : ?>
					<p class="wcac-perm-lockline"><?php WCAC_Icons::render( 'lock' ); ?><span>
						<?php esc_html_e( 'Destructive tools stay locked even if you grant them here.', 'windcodex-ai-agent-control' ); ?>
						<?php if ( ! $settings->allow_destructive ) : ?>
							<a href="<?php echo esc_url( self::access_url( 'settings' ) ); ?>"><?php esc_html_e( 'Turn on the destructive switch', 'windcodex-ai-agent-control' ); ?></a>
						<?php endif; ?>
						<?php if ( ! WCAC_Permissions::is_destructive_unlocked() ) : ?>
							<?php echo ! $settings->allow_destructive ? esc_html__( 'and', 'windcodex-ai-agent-control' ) : ''; ?> <a href="<?php echo esc_url( WCAC_Admin::url( array( 'tab' => 'settings' ) ) ); ?>"><?php esc_html_e( 'allow them on the site', 'windcodex-ai-agent-control' ); ?></a>
						<?php endif; ?>
						<?php esc_html_e( 'to unlock them.', 'windcodex-ai-agent-control' ); ?>
					</span></p>
				<?php endif; ?>

				<div class="wcac-permhead">
					<div><?php esc_html_e( 'Ability', 'windcodex-ai-agent-control' ); ?></div>
					<div><?php esc_html_e( 'Risk', 'windcodex-ai-agent-control' ); ?></div>
					<div><?php esc_html_e( 'Grant', 'windcodex-ai-agent-control' ); ?></div>
				</div>

				<?php foreach ( $groups as $slug => $group ) : ?>
					<?php
					$granted_here = 0;
					$risk_here    = array( 'read' => 0, 'write' => 0, 'destructive' => 0 );
					foreach ( $group as $t ) {
						$risk_here[ $t['tier'] ]++;
						if ( isset( $levels[ $t['name'] ] ) && 'none' !== $levels[ $t['name'] ] ) {
							$granted_here++;
						}
					}
					?>
					<details class="wcac-sec" data-wcac-section>
						<summary>
							<?php echo esc_html( $group[0]['group_label'] ); ?>
							<?php if ( '' !== $group[0]['group_source'] ) : ?>
								<span class="wcac-sec-src"><?php echo esc_html( $group[0]['group_source'] ); ?></span>
							<?php endif; ?>
							<span class="wcac-sec-risk">
								<?php foreach ( $risk_here as $tier_key => $tier_count ) : ?>
									<?php if ( $tier_count ) : ?>
										<span class="is-<?php echo esc_attr( $tier_key ); ?>" title="<?php echo esc_attr( self::risk_label( $tier_key ) ); ?>"><i></i><?php echo esc_html( number_format_i18n( $tier_count ) ); ?></span>
									<?php endif; ?>
								<?php endforeach; ?>
							</span>
							<span class="wcac-sec-right">
								<span class="wcac-sec-count" data-wcac-granted="<?php echo esc_attr( count( $group ) ); ?>"></span>
								<span class="wcac-minibtns">
									<button type="button" data-wcac-bulk="grant"><?php esc_html_e( 'Grant all', 'windcodex-ai-agent-control' ); ?></button>
									<button type="button" data-wcac-bulk="read"><?php esc_html_e( 'All read', 'windcodex-ai-agent-control' ); ?></button>
									<button type="button" data-wcac-bulk="none"><?php esc_html_e( 'Revoke', 'windcodex-ai-agent-control' ); ?></button>
								</span>
							</span>
						</summary>
						<?php foreach ( $group as $tool ) : ?>
							<?php
							$stored = isset( $levels[ $tool['name'] ] ) ? $levels[ $tool['name'] ] : 'none';
							$max    = 'read' === $tool['tier'] ? 'read' : 'write';
							$on     = 'read' === $max ? in_array( $stored, array( 'read', 'write' ), true ) : 'write' === $stored;
							$name   = 'levels[' . $tool['name'] . ']';
							?>
							<div class="wcac-perm <?php echo $tool['blocked'] ? 'is-blocked' : ''; ?>" data-wcac-row
								data-name="<?php echo esc_attr( strtolower( $tool['label'] . ' ' . $tool['name'] . ' ' . $tool['description'] ) ); ?>"
								data-risk="<?php echo esc_attr( $tool['tier'] ); ?>" data-max="<?php echo esc_attr( $max ); ?>">
								<div>
									<div class="wcac-perm-title"><?php echo esc_html( $tool['label'] ); ?></div>
									<?php if ( '' !== $tool['description'] ) : ?>
										<div class="wcac-perm-desc"><?php echo esc_html( $tool['description'] ); ?></div>
									<?php endif; ?>
									<code class="wcac-perm-id"><?php echo esc_html( $tool['name'] ); ?></code>
								</div>
								<div>
									<span class="wcac-risk is-<?php echo esc_attr( $tool['tier'] ); ?>"><?php echo esc_html( self::risk_label( $tool['tier'] ) ); ?></span>
									<?php if ( 'destructive' === $tool['tier'] && $locked ) : ?>
										<span class="wcac-lock" title="<?php esc_attr_e( 'Locked until destructive tools are allowed on the site and the destructive switch is on.', 'windcodex-ai-agent-control' ); ?>"><?php WCAC_Icons::render( 'lock' ); ?><?php esc_html_e( 'Locked', 'windcodex-ai-agent-control' ); ?></span>
									<?php endif; ?>
								</div>
								<div class="wcac-perm-grant">
									<?php if ( $tool['blocked'] ) : ?>
										<span class="wcac-badge is-danger" title="<?php esc_attr_e( 'Always blocked: it runs other tools or administers the site, so it is never available to AI apps.', 'windcodex-ai-agent-control' ); ?>"><?php esc_html_e( 'Always blocked', 'windcodex-ai-agent-control' ); ?></span>
									<?php else : ?>
										<div class="wcac-seg" role="radiogroup" aria-label="<?php echo esc_attr( $tool['label'] ); ?>">
											<label class="is-none"><input type="radio" name="<?php echo esc_attr( $name ); ?>" value="none" <?php checked( ! $on ); ?>><span><?php esc_html_e( 'None', 'windcodex-ai-agent-control' ); ?></span></label>
											<label><input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $max ); ?>" <?php checked( $on ); ?>><span><?php echo esc_html( 'read' === $max ? __( 'Read', 'windcodex-ai-agent-control' ) : __( 'Write', 'windcodex-ai-agent-control' ) ); ?></span></label>
										</div>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</details>
				<?php endforeach; ?>
			</section>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wcac-preset-form" data-wcac-confirm="<?php echo esc_attr__( 'Replace the permissions with the chosen profile?', 'windcodex-ai-agent-control' ); ?>">
			<input type="hidden" name="action" value="wcac_apply_preset">
			<?php wp_nonce_field( 'wcac_apply_preset' ); ?>
		</form>
		<?php
	}

	/** Each app signed in right now, newest use first: name, how, since when, last use and when it ends. */
	private static function connected_apps_list() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- a short live list for the admin screen.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT client_name, created_at, last_used_at, refresh_expires_at FROM %i WHERE revoked = 0 AND refresh_expires_at > %s ORDER BY COALESCE(last_used_at, created_at) DESC LIMIT 50', $wpdb->prefix . 'wcac_tokens', gmdate( 'Y-m-d H:i:s' ) ) );
		if ( empty( $rows ) ) {
			?>
			<p class="wcac-conn-none"><?php WCAC_Icons::render( 'info-outline' ); ?><?php esc_html_e( 'No app is signed in right now.', 'windcodex-ai-agent-control' ); ?></p>
			<?php
			return;
		}
		?>
		<ul class="wcac-conn-list">
			<?php foreach ( $rows as $row ) : ?>
				<?php
				$is_token = 'Access token' === $row->client_name;
				$name     = $is_token ? __( 'Access token', 'windcodex-ai-agent-control' ) : ( '' !== $row->client_name ? $row->client_name : __( 'AI app', 'windcodex-ai-agent-control' ) );
				?>
				<li>
					<span class="wcac-ah-avatar is-sm is-ok" aria-hidden="true"><?php WCAC_Icons::render( ( $is_token ? 'admin-network' : 'format-chat' ) ); ?></span>
					<div class="wcac-conn-main">
						<div class="wcac-conn-name"><?php echo esc_html( $name ); ?> <span class="wcac-k-kind"><?php echo $is_token ? esc_html__( 'Token', 'windcodex-ai-agent-control' ) : esc_html__( 'Signed in', 'windcodex-ai-agent-control' ); ?></span></div>
						<?php /* translators: %s: date and time */ ?>
						<div class="wcac-conn-sub"><?php echo esc_html( sprintf( __( 'Since %s', 'windcodex-ai-agent-control' ), self::local_time( $row->created_at ) ) ); ?></div>
					</div>
					<div class="wcac-conn-fact">
						<span><?php esc_html_e( 'Last used', 'windcodex-ai-agent-control' ); ?></span>
						<strong><?php echo $row->last_used_at ? esc_html( sprintf( /* translators: %s: time span such as "5 minutes" */ __( '%s ago', 'windcodex-ai-agent-control' ), human_time_diff( strtotime( $row->last_used_at . ' UTC' ), time() ) ) ) : esc_html__( 'Not yet', 'windcodex-ai-agent-control' ); ?></strong>
					</div>
					<div class="wcac-conn-fact">
						<span><?php echo $is_token ? esc_html__( 'Expires', 'windcodex-ai-agent-control' ) : esc_html__( 'Signs out', 'windcodex-ai-agent-control' ); ?></span>
						<strong title="<?php echo esc_attr( self::local_time( $row->refresh_expires_at ) ); ?>"><?php echo esc_html( sprintf( /* translators: %s: time span such as "3 days" */ __( 'in %s', 'windcodex-ai-agent-control' ), human_time_diff( time(), strtotime( $row->refresh_expires_at . ' UTC' ) ) ) ); ?></strong>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	private static function connection_section() {
		$settings = WCAC_Permissions::settings();
		$secret   = WCAC_Admin::take_secret();
		$count    = WCAC_OAuth::active_connection_count();

		self::connect_guide();

		self::card_open( __( 'Connected apps', 'windcodex-ai-agent-control' ), __( 'AI apps currently signed in. Disconnect them all if something looks wrong.', 'windcodex-ai-agent-control' ), 'networking' );
		self::connected_apps_list();
		?>
		<div class="wcac-actions">
			<span class="wcac-status"><span class="wcac-dot <?php echo $count ? 'is-ok' : ''; ?>"></span>
				<?php
				/* translators: %d: number of active connections */
				echo esc_html( sprintf( _n( '%d active connection', '%d active connections', $count, 'windcodex-ai-agent-control' ), $count ) );
				?>
			</span>
			<span style="flex:1;"></span>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wcac-confirm="<?php echo esc_attr__( 'Disconnect every connected app?', 'windcodex-ai-agent-control' ); ?>">
				<input type="hidden" name="action" value="wcac_disconnect_all">
				<?php wp_nonce_field( 'wcac_disconnect_all' ); ?>
				<button type="submit" class="button wcac-btn-danger"><?php esc_html_e( 'Disconnect all', 'windcodex-ai-agent-control' ); ?></button>
			</form>
		</div>
		<?php
		self::card_close();

		self::card_open( __( 'Client ID and secret', 'windcodex-ai-agent-control' ), __( 'Only for an app that asks for them in its advanced settings. Most apps need just the address above.', 'windcodex-ai-agent-control' ), 'admin-network' );
		if ( '' !== $settings->client_id ) :
			?>
			<div class="wcac-kv">
				<label for="wcac-cid"><?php esc_html_e( 'Client ID', 'windcodex-ai-agent-control' ); ?></label>
				<?php self::copy_box( 'wcac-cid', $settings->client_id ); ?>
			</div>
			<div class="wcac-kv">
				<label for="wcac-secret"><?php esc_html_e( 'Client secret', 'windcodex-ai-agent-control' ); ?></label>
				<div>
					<?php if ( $secret ) : ?>
						<?php self::copy_box( 'wcac-secret', $secret, true ); ?>
						<p class="wcac-help" style="color:var(--wcac-bad);"><?php esc_html_e( 'Copy this now. It is shown once and cannot be shown again.', 'windcodex-ai-agent-control' ); ?></p>
					<?php else : ?>
						<span class="wcac-badge"><?php esc_html_e( 'Hidden', 'windcodex-ai-agent-control' ); ?></span>
						<span class="wcac-help" style="margin:0 0 0 8px;"><?php esc_html_e( 'Create a new secret if you have lost it.', 'windcodex-ai-agent-control' ); ?></span>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"<?php echo '' !== $settings->client_id ? ' data-wcac-confirm="' . esc_attr__( 'Create a new secret? Apps using the old one will be disconnected.', 'windcodex-ai-agent-control' ) . '"' : ''; ?>>
			<input type="hidden" name="action" value="wcac_regen_secret">
			<?php wp_nonce_field( 'wcac_regen_secret' ); ?>
			<button type="submit" class="button"><?php echo '' !== $settings->client_id ? esc_html__( 'Create new secret', 'windcodex-ai-agent-control' ) : esc_html__( 'Create client ID and secret', 'windcodex-ai-agent-control' ); ?></button>
		</form>
		<?php
		self::card_close();

		self::test_card();
		self::token_card();
	}

	/**
	 * What to look at when an app will not connect or sees nothing. Local facts: no network calls, so
	 * this is instant. The server checks are added by the form handler.
	 *
	 * @return array[] Each: status (ok, warn or bad), text.
	 */
	public static function access_checks() {
		$rows = array();

		$rows[] = WCAC_Killswitch::is_paused()
			? array( 'bad', __( 'AI access is stopped (kill switch). Every call is refused until you resume.', 'windcodex-ai-agent-control' ) )
			: array( 'ok', __( 'The kill switch is off.', 'windcodex-ai-agent-control' ) );

		$rows[] = 0 === strpos( home_url(), 'https://' )
			? array( 'ok', __( 'The site is served over HTTPS.', 'windcodex-ai-agent-control' ) )
			: array( 'warn', __( 'The site is not served over HTTPS. Claude and ChatGPT only sign in to sites that are.', 'windcodex-ai-agent-control' ) );

		$when   = WCAC_Schedule::status( WCAC_Permissions::settings() );
		$rows[] = $when['allowed']
			? array( 'ok', __( 'Access has not expired.', 'windcodex-ai-agent-control' ) )
			: array( 'bad', $when['message'] );

		$granted = self::granted_count();
		$rows[]  = $granted > 0
			? array( 'ok', sprintf( /* translators: %d: number of tools */ _n( 'AI apps may use %d tool.', 'AI apps may use %d tools.', $granted, 'windcodex-ai-agent-control' ), $granted ) )
			: array( 'warn', __( 'No tools are granted yet, so an app will connect and see an empty list. Open Permissions and grant some.', 'windcodex-ai-agent-control' ) );

		$count = WCAC_OAuth::active_connection_count();
		if ( $count > 0 ) {
			$last   = WCAC_OAuth::last_used();
			$rows[] = array( 'ok', sprintf( /* translators: %d: number of signed-in apps */ _n( '%d app is signed in.', '%d apps are signed in.', $count, 'windcodex-ai-agent-control' ), $count ) . ( $last ? ' ' . sprintf( /* translators: %s: date and time */ __( 'Last used %s.', 'windcodex-ai-agent-control' ), self::local_time( $last ) ) : ' ' . __( 'No call has been made yet.', 'windcodex-ai-agent-control' ) ) );
		} else {
			$rows[] = array( 'warn', __( 'No app is signed in yet. Add the connector address in your AI app and approve the sign-in.', 'windcodex-ai-agent-control' ) );
		}

		return $rows;
	}

	/** The "Test connection" card: a button, and the last result. */
	private static function test_card() {
		$last = get_transient( 'wcac_test_' . get_current_user_id() );
		self::card_open( __( 'Test connection', 'windcodex-ai-agent-control' ), __( 'Checks your settings and your server in a moment, and says which step stops an app from connecting or seeing tools.', 'windcodex-ai-agent-control' ), 'yes-alt' );
		if ( is_array( $last ) && ! empty( $last['rows'] ) ) :
			$labels = array(
				'ok'      => __( 'OK', 'windcodex-ai-agent-control' ),
				'warn'    => __( 'Check', 'windcodex-ai-agent-control' ),
				'bad'     => __( 'Problem', 'windcodex-ai-agent-control' ),
				'unknown' => __( 'Could not test', 'windcodex-ai-agent-control' ),
			);
			?>
			<ul class="wcac-checklist">
				<?php foreach ( $last['rows'] as $row ) : ?>
					<?php $status = isset( $labels[ $row[0] ] ) ? $row[0] : 'unknown'; ?>
					<li class="is-<?php echo esc_attr( $status ); ?>"><strong><?php echo esc_html( $labels[ $status ] ); ?></strong> <?php echo esc_html( $row[1] ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p class="wcac-help" style="margin-top:0;"><?php echo esc_html( sprintf( /* translators: %s: date and time */ __( 'Tested %s.', 'windcodex-ai-agent-control' ), self::local_time( gmdate( 'Y-m-d H:i:s', (int) $last['time'] ) ) ) ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wcac_test_connection">
			<?php wp_nonce_field( 'wcac_test_connection' ); ?>
			<button type="submit" class="button"><?php echo is_array( $last ) ? esc_html__( 'Test again', 'windcodex-ai-agent-control' ) : esc_html__( 'Test connection', 'windcodex-ai-agent-control' ); ?></button>
		</form>
		<?php
		self::card_close();
	}

	/** Access token for apps that cannot sign in. Shown once, stored only as a hash. */
	private static function token_card() {
		$token = WCAC_Admin::take_token();
		self::card_open( __( 'Access token', 'windcodex-ai-agent-control' ), __( 'For apps that cannot sign in, such as command-line tools. The app sends it as a Bearer token to the address above. It follows the same permissions as a signed-in app.', 'windcodex-ai-agent-control' ), 'admin-network' );
		?>
		<?php if ( $token ) : ?>
			<div class="wcac-kv">
				<label for="wcac-token"><?php esc_html_e( 'Token', 'windcodex-ai-agent-control' ); ?></label>
				<div>
					<div class="wcac-copyrow">
						<input type="text" id="wcac-token" class="wcac-copy" readonly value="<?php echo esc_attr( $token ); ?>">
						<button type="button" class="button button-primary" data-wcac-copy="#wcac-token" data-wcac-copied="<?php esc_attr_e( 'Copied', 'windcodex-ai-agent-control' ); ?>"><?php esc_html_e( 'Copy', 'windcodex-ai-agent-control' ); ?></button>
					</div>
					<p class="wcac-help" style="color:var(--wcac-bad);"><?php esc_html_e( 'Copy this now. It is shown once and cannot be shown again. Treat it like a password.', 'windcodex-ai-agent-control' ); ?></p>
				</div>
			</div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wcac-actions">
			<input type="hidden" name="action" value="wcac_create_token">
			<?php wp_nonce_field( 'wcac_create_token' ); ?>
			<label for="wcac-token-days" class="screen-reader-text"><?php esc_html_e( 'How long the token lasts', 'windcodex-ai-agent-control' ); ?></label>
			<select id="wcac-token-days" name="token_days">
				<option value="30"><?php esc_html_e( 'Lasts 30 days', 'windcodex-ai-agent-control' ); ?></option>
				<option value="90" selected><?php esc_html_e( 'Lasts 90 days', 'windcodex-ai-agent-control' ); ?></option>
				<option value="365"><?php esc_html_e( 'Lasts 1 year', 'windcodex-ai-agent-control' ); ?></option>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Create access token', 'windcodex-ai-agent-control' ); ?></button>
		</form>
		<p class="wcac-help"><?php esc_html_e( 'To cut a token off, choose Disconnect all above. Every token and signed-in app stops working at once.', 'windcodex-ai-agent-control' ); ?></p>
		<?php
		self::card_close();
	}

	private static function access_settings_section() {
		$settings = WCAC_Permissions::settings();
		$unlocked = WCAC_Permissions::is_destructive_unlocked();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wcac-dirty>
			<input type="hidden" name="action" value="wcac_save_access_settings">
			<?php wp_nonce_field( 'wcac_save_access_settings' ); ?>

			<?php
			$wcac_when = WCAC_Schedule::status( $settings );
			if ( ! $wcac_when['allowed'] ) :
				?>
				<div class="wcac-notice is-warning"><?php WCAC_Icons::render( 'clock' ); ?><div><strong><?php esc_html_e( 'AI apps cannot work right now.', 'windcodex-ai-agent-control' ); ?></strong> <?php echo esc_html( $wcac_when['message'] ); ?></div></div>
			<?php endif; ?>

			<?php self::card_open( __( 'Safety', 'windcodex-ai-agent-control' ), __( 'What AI apps may do beyond the permission table, and when access ends.', 'windcodex-ai-agent-control' ), 'admin-generic' ); ?>
				<?php self::field_open( __( 'Destructive tools', 'windcodex-ai-agent-control' ), __( 'Deletes, bulk operations and similar', 'windcodex-ai-agent-control' ) ); ?>
					<?php
					self::switch_field(
						'allow_destructive',
						(bool) $settings->allow_destructive,
						__( 'Allow AI apps to use destructive tools', 'windcodex-ai-agent-control' ),
						$unlocked
							? __( 'Destructive tools are unlocked site-wide, so this switch is now active.', 'windcodex-ai-agent-control' )
							: __( 'Has no effect yet: destructive tools are locked for the whole site. Unlock them under Settings > Safety first.', 'windcodex-ai-agent-control' ),
						true
					);
					?>
				<?php self::field_close(); ?>
				<?php self::field_open( __( 'Customer details', 'windcodex-ai-agent-control' ), __( 'Names, emails, phone numbers and addresses', 'windcodex-ai-agent-control' ) ); ?>
					<?php
					self::switch_field(
						'redact',
						(bool) $settings->redact,
						__( 'Hide customer details in results', 'windcodex-ai-agent-control' ),
						__( 'Applies to order, customer, user and comment tools. Best effort, not a guarantee. Content tools are not affected. Turn it off if an app has to act on a customer\'s behalf.', 'windcodex-ai-agent-control' )
					);
					?>
				<?php self::field_close(); ?>
							<?php self::expiry_field( $settings ); ?>
			<?php self::card_close(); ?>

			<?php self::card_open( __( 'Sign-in', 'windcodex-ai-agent-control' ), __( 'Where an app using the client ID and secret may send you back after you approve it.', 'windcodex-ai-agent-control' ), 'admin-network' ); ?>
				<?php self::field_open( __( 'Allowed sign-in callbacks', 'windcodex-ai-agent-control' ), __( 'Optional, one address per line', 'windcodex-ai-agent-control' ), 'wcac-redirects' ); ?>
				<textarea id="wcac-redirects" name="redirect_uris" rows="3" placeholder="https://claude.ai/api/mcp/auth_callback"><?php echo esc_textarea( (string) $settings->redirect_uris ); ?></textarea>
				<p class="wcac-help"><?php esc_html_e( 'Leave empty to accept any HTTPS address. That is safe, because a sign-in also needs the secret. Fill it in to allow only the addresses your AI app uses. Only HTTPS addresses, or http://localhost, are kept.', 'windcodex-ai-agent-control' ); ?></p>
			<?php self::field_close(); ?>
			<?php self::card_close(); ?>

			<div class="wcac-savebar">
				<span class="wcac-savebar-note"><?php esc_html_e( 'These settings apply to every AI app.', 'windcodex-ai-agent-control' ); ?></span>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'windcodex-ai-agent-control' ); ?></button>
			</div>
		</form>

		<div style="height:22px;" id="wcac-reset"></div>
		<?php self::card_open( __( 'Reset access', 'windcodex-ai-agent-control' ), __( 'Use this to start again. Every app is signed out, and permissions go back to View only. The client ID, secret, access tokens and these settings are cleared. The activity log is kept.', 'windcodex-ai-agent-control' ), 'image-rotate', 'is-danger' ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wcac-confirm="<?php echo esc_attr__( 'Sign out every app and reset AI access?', 'windcodex-ai-agent-control' ); ?>">
				<input type="hidden" name="action" value="wcac_reset_access">
				<?php wp_nonce_field( 'wcac_reset_access' ); ?>
				<button type="submit" class="button wcac-btn-danger"><?php esc_html_e( 'Reset access', 'windcodex-ai-agent-control' ); ?></button>
			</form>
		<?php self::card_close(); ?>
		<?php
	}

	/* ---------- Access window ---------- */

	/** The expiry date field. */
	private static function expiry_field( $settings ) {
		$ts = WCAC_Schedule::expiry_ts( $settings );
		$tz = wp_timezone_string();
		?>
				<?php self::field_open( __( 'Expiry', 'windcodex-ai-agent-control' ), $ts ? ( $ts <= time() ? __( 'Already ended', 'windcodex-ai-agent-control' ) : sprintf( /* translators: %s: time left */ __( 'In %s', 'windcodex-ai-agent-control' ), human_time_diff( time(), $ts ) ) ) : __( 'No end date', 'windcodex-ai-agent-control' ), 'wcac-expiry' ); ?>
			<select id="wcac-expiry" name="expiry" data-wcac-expiry>
				<option value="keep"><?php echo esc_html( $ts ? sprintf( /* translators: %s: date and time */ __( 'Keep: %s', 'windcodex-ai-agent-control' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) ) : __( 'Keep: no end date', 'windcodex-ai-agent-control' ) ); ?></option>
				<?php foreach ( WCAC_Schedule::preset_labels() as $key => $text ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>">
						<?php echo esc_html( 'never' === $key ? $text : sprintf( /* translators: %s: for example "7 days" */ __( 'From now: %s', 'windcodex-ai-agent-control' ), $text ) ); ?>
					</option>
				<?php endforeach; ?>
				<option value="custom"><?php esc_html_e( 'A date I choose', 'windcodex-ai-agent-control' ); ?></option>
			</select>
			<input type="datetime-local" name="expires_custom" value="<?php echo esc_attr( WCAC_Schedule::local_input_value( $settings ) ); ?>" style="margin-left:8px;">
			<p class="wcac-help"><?php echo esc_html( sprintf( /* translators: %s: time zone name */ __( 'The date is in your site\'s time zone (%s). It only counts when "A date I choose" is selected.', 'windcodex-ai-agent-control' ), $tz ) ); ?></p>
		<?php self::field_close(); ?>
					<?php
	}

	/* ---------- Connect ---------- */

	private static function copy_box( $id, $value, $primary = false ) {
		?>
		<div class="wcac-copyrow">
			<input type="text" id="<?php echo esc_attr( $id ); ?>" class="wcac-copy" readonly value="<?php echo esc_attr( $value ); ?>">
			<button type="button" class="button <?php echo $primary ? 'button-primary' : ''; ?>" data-wcac-copy="#<?php echo esc_attr( $id ); ?>" data-wcac-copied="<?php esc_attr_e( 'Copied', 'windcodex-ai-agent-control' ); ?>"><?php esc_html_e( 'Copy', 'windcodex-ai-agent-control' ); ?></button>
		</div>
		<?php
	}

	/** The connector address and the guides for each AI app. */
	private static function connect_guide() {
		$url = WCAC_OAuth::mcp_url();

		if ( ! WCAC_OAuth::dcr_enabled() ) :
			?>
			<div class="wcac-notice is-warning"><?php WCAC_Icons::render( 'warning' ); ?><div><strong><?php esc_html_e( 'One-address setup is switched off.', 'windcodex-ai-agent-control' ); ?></strong> <?php esc_html_e( 'New apps cannot register themselves, so use the client ID and secret below, or turn it back on under Settings.', 'windcodex-ai-agent-control' ); ?></div></div>
		<?php endif; ?>
		<?php if ( 0 !== strpos( home_url(), 'https://' ) ) : ?>
			<div class="wcac-notice is-warning"><?php WCAC_Icons::render( 'warning' ); ?><div><strong><?php esc_html_e( 'This site is not served over HTTPS.', 'windcodex-ai-agent-control' ); ?></strong> <?php esc_html_e( 'Claude and ChatGPT only connect to sites that are, so use a staging or live address, or a tunnel.', 'windcodex-ai-agent-control' ); ?></div></div>
		<?php endif; ?>

		<?php
		self::card_open( __( 'Your connector address', 'windcodex-ai-agent-control' ), __( 'This is the only thing most AI apps need.', 'windcodex-ai-agent-control' ), 'admin-links' );
		self::copy_box( 'wcac-connect-url', $url, true );
		self::card_close();

		$apps = array(
			array(
				'title' => __( 'Claude', 'windcodex-ai-agent-control' ),
				'icon'  => 'format-chat',
				'steps' => array(
					__( 'In Claude, open Settings, then Connectors, and choose Add custom connector.', 'windcodex-ai-agent-control' ),
					__( 'Paste the address above and add it. Leave any client ID and secret fields empty.', 'windcodex-ai-agent-control' ),
					__( 'Choose Connect. WordPress opens: log in as an administrator, pick a profile and press Authorize.', 'windcodex-ai-agent-control' ),
				),
			),
			array(
				'title' => __( 'ChatGPT', 'windcodex-ai-agent-control' ),
				'icon'  => 'admin-comments',
				'steps' => array(
					__( 'In ChatGPT, open Settings, then Connectors. If custom connectors are not listed, turn on Developer mode under Advanced settings.', 'windcodex-ai-agent-control' ),
					__( 'Create a connector, paste the address above and choose OAuth as the sign-in method. Leave any client ID and secret fields empty.', 'windcodex-ai-agent-control' ),
					__( 'Sign in to WordPress as an administrator when asked, pick a profile and press Authorize.', 'windcodex-ai-agent-control' ),
				),
			),
			array(
				'title' => __( 'Grok', 'windcodex-ai-agent-control' ),
				'icon'  => 'format-status',
				'steps' => array(
					__( 'In Grok (grok.com), open Settings, then Connect Apps, and add a custom MCP connector.', 'windcodex-ai-agent-control' ),
					__( 'Paste the address above. Leave any client ID and secret fields empty.', 'windcodex-ai-agent-control' ),
					__( 'Sign in to WordPress as an administrator when asked, pick a profile and press Authorize.', 'windcodex-ai-agent-control' ),
				),
			),
			array(
				'title' => __( 'Cursor', 'windcodex-ai-agent-control' ),
				'icon'  => 'laptop',
				'steps' => array(
					__( 'In Cursor, open Settings and find the MCP section (the name varies a little between versions), then choose Add new MCP server. This opens your mcp.json file.', 'windcodex-ai-agent-control' ),
					__( 'Add the entry below to the mcpServers list and save the file.', 'windcodex-ai-agent-control' ),
					__( 'Cursor shows the server as needing sign-in. Choose it, and WordPress opens in your browser: log in as an administrator, pick a profile and press Authorize.', 'windcodex-ai-agent-control' ),
				),
				'code'  => wp_json_encode( array( 'mcpServers' => array( 'wordpress' => array( 'url' => $url ) ) ), JSON_UNESCAPED_SLASHES ),
			),
			array(
				'title' => __( 'Claude Code', 'windcodex-ai-agent-control' ),
				'icon'  => 'editor-code',
				'steps' => array(
					__( 'Run the command below in a terminal.', 'windcodex-ai-agent-control' ),
					__( 'Inside Claude Code, run /mcp, choose this server and sign in. WordPress opens in your browser: authorize it there.', 'windcodex-ai-agent-control' ),
				),
				'code'  => 'claude mcp add --transport http wordpress ' . $url,
			),
			array(
				'title' => __( 'Any other MCP app', 'windcodex-ai-agent-control' ),
				'icon'  => 'admin-plugins',
				'steps' => array(
					__( 'Add a remote (streamable HTTP) MCP server with the address above.', 'windcodex-ai-agent-control' ),
					__( 'If the app signs in with OAuth and registers itself, you are done. If it asks for a client ID and secret, use the ones under Client ID and secret, below.', 'windcodex-ai-agent-control' ),
				),
			),
		);
		// One card with a tab for each AI app, so the page stays short.
		self::card_open( __( 'Connect your AI app', 'windcodex-ai-agent-control' ), __( 'Pick the app you use. Each one signs in the same way and you approve it here.', 'windcodex-ai-agent-control' ), 'networking' );
		?>
		<div data-wcac-apptabs>
			<div class="wcac-apptabs-nav" role="tablist" aria-label="<?php esc_attr_e( 'AI apps', 'windcodex-ai-agent-control' ); ?>">
				<?php foreach ( $apps as $i => $app ) : ?>
					<button type="button" role="tab" class="wcac-apptab <?php echo 0 === $i ? 'is-active' : ''; ?>" data-wcac-apptab-link="<?php echo (int) $i; ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>">
						<?php WCAC_Icons::render( $app['icon'] ); ?><?php echo esc_html( $app['title'] ); ?>
					</button>
				<?php endforeach; ?>
			</div>
			<?php foreach ( $apps as $i => $app ) : ?>
				<div class="wcac-apptab-panel" role="tabpanel" data-wcac-apptab="<?php echo (int) $i; ?>" <?php echo 0 === $i ? '' : 'hidden'; ?>>
					<ol class="wcac-steps2">
						<?php foreach ( $app['steps'] as $step ) : ?>
							<li><p style="margin:0;"><?php echo esc_html( $step ); ?></p></li>
						<?php endforeach; ?>
					</ol>
					<?php
					if ( ! empty( $app['code'] ) ) {
						self::copy_box( 'wcac-connect-cmd-' . (int) $i, $app['code'] );
					}
					?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
		self::card_close();
		echo '<div style="height:16px;"></div>';

		self::card_open( __( 'What happens when you approve', 'windcodex-ai-agent-control' ), '', 'shield' );
		?>
		<ul style="margin:0;padding-left:18px;line-height:1.8;">
			<li><?php esc_html_e( 'The first app you approve starts with the profile you pick. View only is pre-selected.', 'windcodex-ai-agent-control' ); ?></li>
			<li><?php esc_html_e( 'An app that only registered has no access at all until you press Authorize.', 'windcodex-ai-agent-control' ); ?></li>
			<li><?php esc_html_e( 'Deletes stay locked until you change that under Settings.', 'windcodex-ai-agent-control' ); ?></li>
		</ul>
		<?php
		self::card_close();
	}

	/* ---------- Tools ---------- */

	/* ---------- Knowledge ---------- */

	private static function knowledge_tab() {
		$entries = WCAC_Knowledge::entries();
		$used    = array();
		foreach ( $entries as $e ) {
			if ( 'page' === $e['type'] ) {
				$used[ (int) $e['post_id'] ] = true;
			}
		}
		$choices = get_posts(
			array(
				'post_type'        => array( 'page', 'post' ),
				'post_status'      => 'publish',
				'has_password'     => false,
				'posts_per_page'   => 300,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => false,
			)
		);

		// What is shared, and who can read it.
		$pages = 0;
		$notes = 0;
		$chars = 0;
		$off   = 0;
		$views = array();
		foreach ( $entries as $e ) {
			$view               = WCAC_Knowledge::view( $e );
			$views[ $e['id'] ] = $view;
			if ( 'note' === $e['type'] ) {
				++$notes;
			} else {
				++$pages;
			}
			if ( $view ) {
				$chars += function_exists( 'mb_strlen' ) ? mb_strlen( $view['text'] ) : strlen( $view['text'] );
			} else {
				++$off;
			}
		}
		$tools   = array( WCAC_Knowledge::CATEGORY . '/list-knowledge', WCAC_Knowledge::CATEGORY . '/search-knowledge', WCAC_Knowledge::CATEGORY . '/get-knowledge' );
		$readers  = (bool) array_intersect_key( WCAC_Permissions::get_levels(), array_flip( $tools ) );
		$perm_url = self::access_url( 'permissions' );

		self::hero( __( 'Knowledge', 'windcodex-ai-agent-control' ), __( 'Share pages and notes so an AI app can answer from what your site says, such as your shipping and returns policies, instead of guessing.', 'windcodex-ai-agent-control' ) );

		$facts = array(
			array(
				'book-alt',
				$entries ? 'is-ok' : 'is-idle',
				__( 'Shared', 'windcodex-ai-agent-control' ),
				/* translators: %d: number of items */
				sprintf( _n( '%d item', '%d items', count( $entries ), 'windcodex-ai-agent-control' ), count( $entries ) ),
				$entries
					/* translators: 1: "3 pages or posts", 2: "1 note" */
					? sprintf( __( '%1$s, %2$s', 'windcodex-ai-agent-control' ), sprintf( /* translators: %d: number of pages and posts */ _n( '%d page or post', '%d pages or posts', $pages, 'windcodex-ai-agent-control' ), $pages ), sprintf( /* translators: %d: number of notes */ _n( '%d note', '%d notes', $notes, 'windcodex-ai-agent-control' ), $notes ) )
					: __( 'Add a page or a note below.', 'windcodex-ai-agent-control' ),
				'#wcac-k-add',
			),
			array(
				'editor-alignleft',
				'is-idle',
				__( 'Text shared', 'windcodex-ai-agent-control' ),
				/* translators: %s: number of characters */
				sprintf( __( '%s characters', 'windcodex-ai-agent-control' ), number_format_i18n( $chars ) ),
				/* translators: %s: number of words */
				sprintf( __( 'About %s words an AI app can read.', 'windcodex-ai-agent-control' ), number_format_i18n( (int) round( $chars / 6 ) ) ),
				'#wcac-k-list',
			),
			array(
				'groups',
				$readers ? 'is-ok' : 'is-warn',
				__( 'AI apps can read it', 'windcodex-ai-agent-control' ),
				$readers ? __( 'Yes', 'windcodex-ai-agent-control' ) : __( 'Not yet', 'windcodex-ai-agent-control' ),
				$readers ? __( 'The knowledge tools are granted.', 'windcodex-ai-agent-control' ) : __( 'Grant the three knowledge tools on Permissions.', 'windcodex-ai-agent-control' ),
				$perm_url,
			),
			array(
				$off ? 'warning' : 'yes-alt',
				$off ? 'is-bad' : 'is-ok',
				__( 'Not available', 'windcodex-ai-agent-control' ),
				/* translators: %d: number of items */
				$off ? sprintf( _n( '%d item', '%d items', $off, 'windcodex-ai-agent-control' ), $off ) : __( 'None', 'windcodex-ai-agent-control' ),
				$off ? __( 'Unpublished, password protected or deleted.', 'windcodex-ai-agent-control' ) : __( 'Everything shared can be read.', 'windcodex-ai-agent-control' ),
				'#wcac-k-list',
			),
		);
		?>
		<div class="wcac-setstatus">
			<?php foreach ( $facts as $f ) : ?>
				<a class="wcac-setstatus-item <?php echo esc_attr( $f[1] ); ?>" href="<?php echo esc_url( $f[5] ); ?>">
					<span class="wcac-tile2-icon" aria-hidden="true"><?php WCAC_Icons::render( $f[0] ); ?></span>
					<span class="wcac-setstatus-body">
						<span class="wcac-setstatus-label"><?php echo esc_html( $f[2] ); ?></span>
						<span class="wcac-setstatus-value"><?php echo esc_html( $f[3] ); ?></span>
						<span class="wcac-setstatus-sub"><?php echo esc_html( $f[4] ); ?></span>
					</span>
				</a>
			<?php endforeach; ?>
		</div>

		<?php if ( $entries && ! $readers ) : ?>
			<div class="wcac-notice is-warning"><?php WCAC_Icons::render( 'warning' ); ?><div><strong><?php esc_html_e( 'AI apps cannot read this yet.', 'windcodex-ai-agent-control' ); ?></strong> <?php esc_html_e( 'Open Permissions, find the group "AI Agent Control (site knowledge)" and set its three tools to Read.', 'windcodex-ai-agent-control' ); ?> <a href="<?php echo esc_url( $perm_url ); ?>"><?php esc_html_e( 'Open Permissions', 'windcodex-ai-agent-control' ); ?> &rarr;</a></div></div>
		<?php endif; ?>

		<span class="wcac-anchor" id="wcac-k-list"></span>
		<?php self::card_open( __( 'Shared with AI apps', 'windcodex-ai-agent-control' ), __( 'AI apps read these only if you grant the knowledge tools. Nothing else on your site is shared.', 'windcodex-ai-agent-control' ), 'book-alt', 'is-flush', (string) count( $entries ) ); ?>
		<?php if ( empty( $entries ) ) : ?>
			<div class="wcac-k-empty">
				<span class="wcac-tile2-icon" aria-hidden="true"><?php WCAC_Icons::render( 'book-alt' ); ?></span>
				<div>
					<strong><?php esc_html_e( 'Nothing is shared yet', 'windcodex-ai-agent-control' ); ?></strong>
					<p><?php esc_html_e( 'Start with the pages customers ask about most: shipping, returns, opening hours or an FAQ.', 'windcodex-ai-agent-control' ); ?></p>
				</div>
			</div>
		<?php else : ?>
			<ul class="wcac-k-list">
				<?php foreach ( $entries as $e ) : ?>
					<?php
					$view   = $views[ $e['id'] ];
					$is_note = 'note' === $e['type'];
					$kind   = $is_note ? 'note' : ( $view && 'post' === $view['type'] ? 'post' : 'page' );
					$gone   = ( ! $view && ! $is_note ) ? get_post( $e['post_id'] ) : null;
					$title  = $view ? $view['title'] : ( $is_note ? $e['title'] : ( $gone ? get_the_title( $gone ) : __( '(deleted page)', 'windcodex-ai-agent-control' ) ) );
					$reason = ( ! $view && ! $is_note ) ? WCAC_Knowledge::unavailable_reason( get_post( $e['post_id'] ) ) : '';
					$text   = $view ? trim( preg_replace( '/\s+/', ' ', $view['text'] ) ) : '';
					$peek   = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 140 ) : substr( $text, 0, 140 );
					$size   = $view ? ( function_exists( 'mb_strlen' ) ? mb_strlen( $view['text'] ) : strlen( $view['text'] ) ) : 0;
					$icons  = array( 'note' => 'edit-page', 'post' => 'admin-post', 'page' => 'admin-page' );
					$kinds  = array( 'note' => __( 'Note', 'windcodex-ai-agent-control' ), 'post' => __( 'Post', 'windcodex-ai-agent-control' ), 'page' => __( 'Page', 'windcodex-ai-agent-control' ) );
					?>
					<li class="<?php echo $view ? '' : 'is-off'; ?>">
						<span class="wcac-ah-avatar is-sm <?php echo $view ? 'is-accent' : 'is-bad'; ?>" aria-hidden="true"><?php WCAC_Icons::render( $icons[ $kind ] ); ?></span>
						<div class="wcac-k-main">
							<div class="wcac-k-title"><?php echo esc_html( $title ); ?> <span class="wcac-k-kind"><?php echo esc_html( $kinds[ $kind ] ); ?></span></div>
							<div class="wcac-k-peek"><?php echo '' !== $peek ? esc_html( $peek . ( strlen( $text ) > strlen( $peek ) ? '…' : '' ) ) : esc_html( '' !== $reason ? $reason : __( 'Not available', 'windcodex-ai-agent-control' ) ); ?></div>
						</div>
						<div class="wcac-k-size"><?php echo $view ? esc_html( sprintf( /* translators: %s: number of characters */ __( '%s characters', 'windcodex-ai-agent-control' ), number_format_i18n( $size ) ) ) : '&ndash;'; ?></div>
						<span class="wcac-ah-pill <?php echo $view ? 'is-ok' : 'is-bad'; ?>"><span class="wcac-dot <?php echo $view ? 'is-ok' : 'is-bad'; ?>"></span><?php echo $view ? esc_html__( 'Shared', 'windcodex-ai-agent-control' ) : esc_html( '' !== $reason ? $reason : __( 'Not available', 'windcodex-ai-agent-control' ) ); ?></span>
						<div class="wcac-rowactions">
							<?php if ( $view && '' !== $view['url'] ) : ?>
								<a href="<?php echo esc_url( $view['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View', 'windcodex-ai-agent-control' ); ?></a>
							<?php endif; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wcac-confirm="<?php echo esc_attr__( 'Stop sharing this with AI apps?', 'windcodex-ai-agent-control' ); ?>">
								<input type="hidden" name="action" value="wcac_knowledge_remove">
								<input type="hidden" name="entry_id" value="<?php echo esc_attr( $e['id'] ); ?>">
								<?php wp_nonce_field( 'wcac_knowledge_remove' ); ?>
								<button type="submit" class="wcac-linkbtn"><?php esc_html_e( 'Remove', 'windcodex-ai-agent-control' ); ?></button>
							</form>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php self::card_close(); ?>

		<span class="wcac-anchor" id="wcac-k-add"></span>
		<div class="wcac-k-add">
			<?php self::card_open( __( 'Add a page or post', 'windcodex-ai-agent-control' ), __( 'Published, without a password. An AI app reads the text, never your shortcodes, prices, stock, orders or customers.', 'windcodex-ai-agent-control' ), 'admin-page' ); ?>
				<?php $left = array_filter( $choices, static function ( $p ) use ( $used ) { return ! isset( $used[ $p->ID ] ); } ); ?>
				<?php if ( empty( $left ) ) : ?>
					<p class="wcac-help" style="margin:0;"><?php esc_html_e( 'Every published page and post is already shared.', 'windcodex-ai-agent-control' ); ?></p>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="wcac_knowledge_add_page">
						<?php wp_nonce_field( 'wcac_knowledge_add_page' ); ?>
						<label for="wcac-k-page" class="wcac-k-label"><?php esc_html_e( 'Page or post', 'windcodex-ai-agent-control' ); ?></label>
						<select id="wcac-k-page" name="post_id" class="wcac-wide">
							<?php foreach ( $left as $p ) : ?>
								<option value="<?php echo esc_attr( $p->ID ); ?>"><?php echo esc_html( get_the_title( $p ) . ( 'post' === $p->post_type ? ' (' . __( 'post', 'windcodex-ai-agent-control' ) . ')' : '' ) ); ?></option>
							<?php endforeach; ?>
						</select>
						<p style="margin:12px 0 0;"><button type="submit" class="button button-primary"><?php esc_html_e( 'Share it', 'windcodex-ai-agent-control' ); ?></button></p>
					</form>
				<?php endif; ?>
			<?php self::card_close(); ?>

			<?php self::card_open( __( 'Add a note', 'windcodex-ai-agent-control' ), __( 'Something an AI app should know that is not on a page, such as opening hours or how you handle exchanges.', 'windcodex-ai-agent-control' ), 'edit' ); ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wcac_knowledge_add_note">
					<?php wp_nonce_field( 'wcac_knowledge_add_note' ); ?>
					<label for="wcac-k-title" class="wcac-k-label"><?php esc_html_e( 'Title', 'windcodex-ai-agent-control' ); ?></label>
					<input type="text" id="wcac-k-title" name="note_title" class="wcac-wide" maxlength="120" placeholder="<?php esc_attr_e( 'Opening hours', 'windcodex-ai-agent-control' ); ?>" required>
					<label for="wcac-k-text" class="wcac-k-label" style="margin-top:10px;"><?php esc_html_e( 'Text', 'windcodex-ai-agent-control' ); ?></label>
					<textarea id="wcac-k-text" name="note_text" rows="4" maxlength="20000" class="wcac-wide" placeholder="<?php esc_attr_e( 'We answer orders Monday to Friday, 9:00 to 17:00.', 'windcodex-ai-agent-control' ); ?>" required></textarea>
					<p style="margin:12px 0 0;"><button type="submit" class="button button-primary"><?php esc_html_e( 'Share note', 'windcodex-ai-agent-control' ); ?></button></p>
				</form>
			<?php self::card_close(); ?>
		</div>

		<?php self::card_open( __( 'How reading works', 'windcodex-ai-agent-control' ), '', 'info' ); ?>
		<ul class="wcac-k-how">
			<li><?php WCAC_Icons::render( 'search' ); ?><span><?php esc_html_e( 'Three read-only tools do the reading: list, search and get. They appear under AI access, Permissions, in the group "AI Agent Control (site knowledge)". The View only profile includes them.', 'windcodex-ai-agent-control' ); ?></span></li>
			<li><?php WCAC_Icons::render( 'update' ); ?><span><?php esc_html_e( 'A page is read live, so an edit shows at once. It stops being shared if you unpublish it, add a password or delete it.', 'windcodex-ai-agent-control' ); ?></span></li>
			<li><?php WCAC_Icons::render( 'format-chat' ); ?><span><?php esc_html_e( 'What an app reads goes to the AI app and its provider. Share only what you are happy to have in a chat.', 'windcodex-ai-agent-control' ); ?></span></li>
			<li><?php WCAC_Icons::render( 'shield' ); ?><span><?php esc_html_e( 'These tools are offered only through AI Agent Control, never through other AI connectors on your site.', 'windcodex-ai-agent-control' ); ?></span></li>
		</ul>
		<?php
		self::card_close();
	}

	private static function tools_tab() {
		$tools  = WCAC_Registry::get_tools();
		$groups = self::group_tools( $tools );
		$plugins = count( array_unique( wp_list_pluck( $tools, 'provider' ) ) );

		$by_risk = array(
			'read'        => 0,
			'write'       => 0,
			'destructive' => 0,
		);
		$unrated = 0;
		foreach ( $tools as $t ) {
			$by_risk[ $t['tier'] ]++;
			if ( WCAC_Tiers::SOURCE_UNRATED === $t['source'] ) {
				$unrated++;
			}
		}

		self::hero( __( 'Tools', 'windcodex-ai-agent-control' ), __( 'Every tool your plugins offer to AI, rated by risk. Read tools need read access, Write tools need write access, and Destructive tools also need the site-wide unlock under Settings. Tools nobody has rated count as Write.', 'windcodex-ai-agent-control' ) );
		?>
		<?php $wcac_total = max( 1, count( $tools ) ); ?>
		<div class="wcac-toolbar2">
			<div class="wcac-toolbar2-head">
				<div>
					<span class="wcac-toolbar2-num"><?php echo esc_html( number_format_i18n( count( $tools ) ) ); ?></span>
					<span class="wcac-toolbar2-label"><?php echo esc_html( sprintf( /* translators: %s: number of plugins */ _n( 'tools from %s plugin', 'tools from %s plugins', $plugins, 'windcodex-ai-agent-control' ), number_format_i18n( $plugins ) ) ); ?></span>
				</div>
				<?php if ( $unrated > 0 ) : ?>
					<button type="button" class="button wcac-toolbar2-warn" data-wcac-show-unrated>
						<?php WCAC_Icons::render( 'warning' ); ?>
						<?php echo esc_html( sprintf( /* translators: %s: number of tools */ _n( '%s tool has no rating. It counts as Write. Show it', '%s tools have no rating. They count as Write. Show them', $unrated, 'windcodex-ai-agent-control' ), number_format_i18n( $unrated ) ) ); ?>
					</button>
				<?php endif; ?>
			</div>
			<div class="wcac-toolbar2-bar" role="img" aria-label="<?php esc_attr_e( 'Share of Read, Write and Destructive tools', 'windcodex-ai-agent-control' ); ?>">
				<span class="is-read" style="width:<?php echo esc_attr( round( 100 * $by_risk['read'] / $wcac_total ) ); ?>%"></span><span class="is-write" style="width:<?php echo esc_attr( round( 100 * $by_risk['write'] / $wcac_total ) ); ?>%"></span><span class="is-destructive" style="width:<?php echo esc_attr( round( 100 * $by_risk['destructive'] / $wcac_total ) ); ?>%"></span>
			</div>
			<div class="wcac-toolbar2-legend">
				<button type="button" class="is-read" data-wcac-riskchip="read" aria-pressed="false"><i></i><strong><?php echo esc_html( number_format_i18n( $by_risk['read'] ) ); ?></strong> <?php esc_html_e( 'Read', 'windcodex-ai-agent-control' ); ?> <em><?php esc_html_e( 'only looks', 'windcodex-ai-agent-control' ); ?></em></button>
				<button type="button" class="is-write" data-wcac-riskchip="write" aria-pressed="false"><i></i><strong><?php echo esc_html( number_format_i18n( $by_risk['write'] ) ); ?></strong> <?php esc_html_e( 'Write', 'windcodex-ai-agent-control' ); ?> <em><?php esc_html_e( 'changes things', 'windcodex-ai-agent-control' ); ?></em></button>
				<button type="button" class="is-destructive" data-wcac-riskchip="destructive" aria-pressed="false"><i></i><strong><?php echo esc_html( number_format_i18n( $by_risk['destructive'] ) ); ?></strong> <?php esc_html_e( 'Destructive', 'windcodex-ai-agent-control' ); ?> <em><?php esc_html_e( 'deletes or replaces', 'windcodex-ai-agent-control' ); ?></em></button>
			</div>
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wcac-dirty data-wcac-filter>
			<input type="hidden" name="action" value="wcac_save_tiers">
			<?php wp_nonce_field( 'wcac_save_tiers' ); ?>

			<section class="wcac-card is-flush">
				<div class="wcac-permbar" data-wcac-ignore-dirty>
					<?php self::search_box( __( 'Search tools…', 'windcodex-ai-agent-control' ) ); ?>
					<select data-wcac-provider aria-label="<?php esc_attr_e( 'Plugin', 'windcodex-ai-agent-control' ); ?>">
						<option value=""><?php esc_html_e( 'All plugins', 'windcodex-ai-agent-control' ); ?></option>
						<?php self::provider_options( $groups ); ?>
					</select>
					<select data-wcac-risk aria-label="<?php esc_attr_e( 'Risk', 'windcodex-ai-agent-control' ); ?>">
						<option value=""><?php esc_html_e( 'Any risk', 'windcodex-ai-agent-control' ); ?></option>
						<option value="read"><?php esc_html_e( 'Read', 'windcodex-ai-agent-control' ); ?></option>
						<option value="write"><?php esc_html_e( 'Write', 'windcodex-ai-agent-control' ); ?></option>
						<option value="destructive"><?php esc_html_e( 'Destructive', 'windcodex-ai-agent-control' ); ?></option>
					</select>
					<select data-wcac-source aria-label="<?php esc_attr_e( 'Rating source', 'windcodex-ai-agent-control' ); ?>">
						<option value=""><?php esc_html_e( 'Any source', 'windcodex-ai-agent-control' ); ?></option>
						<option value="unrated"><?php esc_html_e( 'Not rated', 'windcodex-ai-agent-control' ); ?></option>
						<option value="override"><?php esc_html_e( 'Set by you', 'windcodex-ai-agent-control' ); ?></option>
						<option value="builtin"><?php esc_html_e( 'Built-in rating', 'windcodex-ai-agent-control' ); ?></option>
						<option value="plugin"><?php esc_html_e( 'Set by the plugin', 'windcodex-ai-agent-control' ); ?></option>
					</select>
					<span class="wcac-toolbar-note"><span data-wcac-visible-count></span> <?php esc_html_e( 'shown', 'windcodex-ai-agent-control' ); ?></span>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save ratings', 'windcodex-ai-agent-control' ); ?></button>
				</div>

				<div class="wcac-permhead" style="grid-template-columns:minmax(0,1fr) 140px 200px;">
					<div><?php esc_html_e( 'Tool', 'windcodex-ai-agent-control' ); ?></div>
					<div><?php esc_html_e( 'Risk now', 'windcodex-ai-agent-control' ); ?></div>
					<div><?php esc_html_e( 'Your rating', 'windcodex-ai-agent-control' ); ?></div>
				</div>

				<?php foreach ( $groups as $slug => $group ) : ?>
					<?php
					$unrated_here = 0;
					$risk_here    = array( 'read' => 0, 'write' => 0, 'destructive' => 0 );
					foreach ( $group as $t ) {
						$risk_here[ $t['tier'] ]++;
						if ( WCAC_Tiers::SOURCE_UNRATED === $t['source'] ) {
							$unrated_here++;
						}
					}
					?>
					<details class="wcac-sec" data-wcac-section>
						<summary>
							<?php echo esc_html( $group[0]['group_label'] ); ?>
							<?php if ( '' !== $group[0]['group_source'] ) : ?>
								<span class="wcac-sec-src"><?php echo esc_html( $group[0]['group_source'] ); ?></span>
							<?php endif; ?>
							<span class="wcac-sec-right">
								<span class="wcac-sec-risk" aria-label="<?php esc_attr_e( 'Read, Write and Destructive tools', 'windcodex-ai-agent-control' ); ?>">
									<?php foreach ( $risk_here as $tier_key => $tier_count ) : ?>
										<?php if ( $tier_count ) : ?>
											<span class="is-<?php echo esc_attr( $tier_key ); ?>" title="<?php echo esc_attr( self::risk_label( $tier_key ) ); ?>"><i></i><?php echo esc_html( number_format_i18n( $tier_count ) ); ?></span>
										<?php endif; ?>
									<?php endforeach; ?>
								</span>
								<span class="wcac-badge"><?php echo esc_html( count( $group ) . ' ' . __( 'tools', 'windcodex-ai-agent-control' ) ); ?></span>
								<?php if ( $unrated_here ) : ?>
									<span class="wcac-badge is-write"><?php echo esc_html( $unrated_here . ' ' . __( 'not rated', 'windcodex-ai-agent-control' ) ); ?></span>
								<?php endif; ?>
							</span>
						</summary>
						<?php foreach ( $group as $tool ) : ?>
							<?php
							$is_override = WCAC_Tiers::SOURCE_OVERRIDE === $tool['source'];
							$tool_desc   = ( isset( $tool['ability'] ) && is_object( $tool['ability'] ) && method_exists( $tool['ability'], 'get_description' ) ) ? wp_strip_all_tags( (string) $tool['ability']->get_description() ) : '';
							?>
							<div class="wcac-rate <?php echo WCAC_Tiers::SOURCE_UNRATED === $tool['source'] ? 'is-unrated' : ''; ?>" data-wcac-row
								data-name="<?php echo esc_attr( strtolower( $tool['label'] . ' ' . $tool['name'] ) ); ?>"
								data-provider="<?php echo esc_attr( $tool['group'] ); ?>"
								data-risk="<?php echo esc_attr( $tool['tier'] ); ?>"
								data-source="<?php echo esc_attr( $tool['source'] ); ?>">
								<div>
									<div class="wcac-perm-title"><?php echo esc_html( $tool['label'] ); ?></div>
									<?php if ( '' !== $tool_desc ) : ?>
										<div class="wcac-tool-desc" title="<?php echo esc_attr( $tool_desc ); ?>"><?php echo esc_html( $tool_desc ); ?></div>
									<?php endif; ?>
									<code class="wcac-perm-id"><?php echo esc_html( $tool['name'] ); ?></code>
								</div>
								<div>
									<span class="wcac-risk is-<?php echo esc_attr( $tool['tier'] ); ?>"><?php echo esc_html( self::risk_label( $tool['tier'] ) ); ?></span>
									<div class="wcac-source"><?php echo esc_html( self::source_label( $tool['source'] ) ); ?></div>
								</div>
								<div>
									<select name="tiers[<?php echo esc_attr( $tool['name'] ); ?>]" class="<?php echo $is_override ? 'is-set' : ''; ?>" aria-label="<?php echo esc_attr( $tool['label'] ); ?>">
										<option value="default" <?php selected( ! $is_override ); ?>>
											<?php
											/* translators: %s: default risk tier */
											echo esc_html( sprintf( __( 'Default (%s)', 'windcodex-ai-agent-control' ), self::risk_label( $tool['default_tier'] ) ) );
											?>
										</option>
										<?php foreach ( WCAC_Tiers::all() as $tier ) : ?>
											<option value="<?php echo esc_attr( $tier ); ?>" <?php selected( $is_override && $tool['tier'] === $tier ); ?>><?php echo esc_html( self::risk_label( $tier ) ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
						<?php endforeach; ?>
					</details>
				<?php endforeach; ?>
			</section>
		</form>
		<?php
	}

	/* ---------- Activity ---------- */

	/** What an Activity row means in plain words: tone, icon, pill and a line about the result. */
	/** "some_error_code" as "Some error code.", for reasons this plugin has no wording for. */
	private static function readable_code( $code ) {
		$code = trim( preg_replace( '/^(ability|wcac|rest)_/', '', $code ) );
		if ( '' === $code ) {
			return '';
		}
		return ucfirst( str_replace( array( '_', '-' ), ' ', $code ) ) . '.';
	}

	private static function activity_view( $row ) {
		$reasons = array(
			'no_access'                         => __( 'AI apps have no access to this tool.', 'windcodex-ai-agent-control' ),
			'write_access_required'             => __( 'The tool changes things, and AI apps only have read access.', 'windcodex-ai-agent-control' ),
			'destructive_locked_site_wide'      => __( 'Destructive tools are locked for the whole site.', 'windcodex-ai-agent-control' ),
			'destructive_switch_off'            => __( 'The destructive switch is off.', 'windcodex-ai-agent-control' ),
			'access_expired'                    => __( 'AI access has ended.', 'windcodex-ai-agent-control' ),
			'blocked_meta_tool'                 => __( 'This tool runs other tools, so it is always blocked.', 'windcodex-ai-agent-control' ),
			'blocked_admin_tool'                => __( 'This tool administers the site (plugins, themes, users, settings or code), so it is always blocked.', 'windcodex-ai-agent-control' ),
			'ability_invalid_input'             => __( 'The tool did not accept what the app sent.', 'windcodex-ai-agent-control' ),
			'ability_invalid_output'            => __( 'The tool returned something it should not have.', 'windcodex-ai-agent-control' ),
			'ability_invalid_permissions'       => __( 'The tool\'s own permission check said no.', 'windcodex-ai-agent-control' ),
			'rest_forbidden'                    => __( 'The tool\'s own permission check said no.', 'windcodex-ai-agent-control' ),
		);
		$reason = isset( $reasons[ $row->reason ] ) ? $reasons[ $row->reason ] : self::readable_code( (string) $row->reason );

		if ( 'denied' === $row->outcome ) {
			return array( 'blocked', 'lock', __( 'Blocked', 'windcodex-ai-agent-control' ), $reason );
		}
		if ( 'rate_limited' === $row->outcome ) {
			return array( 'problem', 'warning', __( 'Rate limited', 'windcodex-ai-agent-control' ), __( 'Too many calls in a minute.', 'windcodex-ai-agent-control' ) );
		}
		if ( 'error' === $row->outcome ) {
			return array( 'problem', 'warning', __( 'Didn\'t work', 'windcodex-ai-agent-control' ), $reason );
		}
		if ( 'ok' === $row->outcome && in_array( $row->tier, array( 'write', 'destructive' ), true ) ) {
			return array( 'changed', 'edit', __( 'Changed', 'windcodex-ai-agent-control' ), '' );
		}
		return array( 'worked', 'visibility', __( 'Looked only', 'windcodex-ai-agent-control' ), '' );
	}

	private static function activity_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		$show = isset( $_GET['show'] ) ? sanitize_key( wp_unslash( $_GET['show'] ) ) : 'all';
		$show = in_array( $show, array( 'changed', 'problem', 'blocked' ), true ) ? $show : 'all';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		$q = isset( $_GET['q'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['q'] ) ) ) : '';
		$q = function_exists( 'mb_substr' ) ? mb_substr( $q, 0, 80 ) : substr( $q, 0, 80 );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		$risk   = isset( $_GET['risk'] ) ? sanitize_key( wp_unslash( $_GET['risk'] ) ) : '';
		$period = isset( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$risk   = in_array( $risk, array( 'read', 'write', 'destructive' ), true ) ? $risk : '';
		$period = in_array( $period, array( 'today', '3' ), true ) ? $period : '';
		$from   = 'today' === $period ? strtotime( wp_date( 'Y-m-d' ) . ' 00:00:00 ' . wp_timezone_string() ) : ( '3' === $period ? time() - 3 * DAY_IN_SECONDS : 0 );

		$counts = WCAC_Activity::group_counts( 7 );
		$labels = array();
		foreach ( WCAC_Registry::get_tools() as $t ) {
			$labels[ $t['name'] ] = isset( $t['label'] ) ? $t['label'] : $t['name'];
		}

		$rows = array();
		foreach ( WCAC_Activity::recent( 500, 7 ) as $row ) {
			$view = self::activity_view( $row );
			if ( 'all' !== $show && $view[0] !== $show ) {
				continue;
			}
			if ( '' !== $risk && $row->tier !== $risk ) {
				continue;
			}
			if ( $from && strtotime( $row->created_at . ' UTC' ) < $from ) {
				continue;
			}
			if ( '' !== $q ) {
				$name     = isset( $labels[ $row->ability ] ) ? $labels[ $row->ability ] : $row->ability;
				$haystack = strtolower( implode( ' ', array( $name, $row->ability, (string) $row->app, $view[2], $view[3], (string) $row->reason ) ) );
				if ( false === strpos( $haystack, strtolower( $q ) ) ) {
					continue;
				}
			}
			$rows[] = array( $row, $view );
			if ( count( $rows ) >= 100 ) {
				break;
			}
		}

		$tiles = array(
			'all'     => array( 'clipboard', __( 'Everything', 'windcodex-ai-agent-control' ), __( 'last 7 days', 'windcodex-ai-agent-control' ) ),
			'changed' => array( 'edit', __( 'Changes made', 'windcodex-ai-agent-control' ), __( 'something was changed', 'windcodex-ai-agent-control' ) ),
			'problem' => array( 'warning', __( 'Didn\'t work', 'windcodex-ai-agent-control' ), __( 'errors and rate limits', 'windcodex-ai-agent-control' ) ),
			'blocked' => array( 'lock', __( 'Blocked', 'windcodex-ai-agent-control' ), __( 'refused by your rules', 'windcodex-ai-agent-control' ) ),
		);

		self::hero( __( 'Activity', 'windcodex-ai-agent-control' ), __( 'What your AI apps did on this site in the last 7 days, including what was refused. What an app sent and received is never stored.', 'windcodex-ai-agent-control' ) );
		?>
		<div class="wcac-alog-tiles">
			<?php foreach ( $tiles as $key => $tile ) : ?>
				<a class="wcac-alog-tile is-<?php echo esc_attr( $key ); ?> <?php echo $key === $show ? 'is-active' : ''; ?>" href="<?php echo esc_url( WCAC_Admin::url( array_filter( array( 'tab' => 'activity', 'show' => $key, 'q' => $q, 'risk' => $risk, 'period' => $period ) ) ) ); ?>">
					<span class="wcac-alog-tileicon"><?php WCAC_Icons::render( $tile[0] ); ?></span>
					<span>
						<span class="wcac-alog-tilenum"><?php echo esc_html( number_format_i18n( $counts[ $key ] ) ); ?></span>
						<span class="wcac-alog-tilelabel"><?php echo esc_html( $tile[1] ); ?> <em><?php echo esc_html( $tile[2] ); ?></em></span>
					</span>
				</a>
			<?php endforeach; ?>
		</div>

		<section class="wcac-card is-flush wcac-alog">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="wcac-alog-bar" data-wcac-autosubmit>
				<input type="hidden" name="page" value="<?php echo esc_attr( WCAC_Admin::PAGE ); ?>">
				<input type="hidden" name="tab" value="activity">
				<?php if ( 'all' !== $show ) : ?>
					<input type="hidden" name="show" value="<?php echo esc_attr( $show ); ?>">
				<?php endif; ?>
				<span class="wcac-searchbox wcac-alog-search">
					<?php WCAC_Icons::render( 'search' ); ?>
					<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>" maxlength="80" data-wcac-autosubmit-search placeholder="<?php esc_attr_e( 'Search by tool, app or result…', 'windcodex-ai-agent-control' ); ?>" aria-label="<?php esc_attr_e( 'Search activity', 'windcodex-ai-agent-control' ); ?>">
				</span>
				<select name="risk" aria-label="<?php esc_attr_e( 'Risk', 'windcodex-ai-agent-control' ); ?>">
					<option value=""><?php esc_html_e( 'Any risk', 'windcodex-ai-agent-control' ); ?></option>
					<option value="read" <?php selected( $risk, 'read' ); ?>><?php esc_html_e( 'Read', 'windcodex-ai-agent-control' ); ?></option>
					<option value="write" <?php selected( $risk, 'write' ); ?>><?php esc_html_e( 'Write', 'windcodex-ai-agent-control' ); ?></option>
					<option value="destructive" <?php selected( $risk, 'destructive' ); ?>><?php esc_html_e( 'Destructive', 'windcodex-ai-agent-control' ); ?></option>
				</select>
				<select name="period" aria-label="<?php esc_attr_e( 'Period', 'windcodex-ai-agent-control' ); ?>">
					<option value=""><?php esc_html_e( 'Last 7 days', 'windcodex-ai-agent-control' ); ?></option>
					<option value="3" <?php selected( $period, '3' ); ?>><?php esc_html_e( 'Last 3 days', 'windcodex-ai-agent-control' ); ?></option>
					<option value="today" <?php selected( $period, 'today' ); ?>><?php esc_html_e( 'Today', 'windcodex-ai-agent-control' ); ?></option>
				</select>
				<noscript><button type="submit" class="button"><?php esc_html_e( 'Apply', 'windcodex-ai-agent-control' ); ?></button></noscript>
				<?php if ( '' !== $q || '' !== $risk || '' !== $period ) : ?>
					<a href="<?php echo esc_url( WCAC_Admin::url( array_filter( array( 'tab' => 'activity', 'show' => 'all' === $show ? '' : $show ) ) ) ); ?>"><?php esc_html_e( 'Clear', 'windcodex-ai-agent-control' ); ?></a>
				<?php endif; ?>
			</form>
			<?php if ( empty( $rows ) ) : ?>
				<p class="wcac-empty">
					<?php
					if ( '' !== $q || '' !== $risk || '' !== $period ) {
						esc_html_e( 'No calls match these filters.', 'windcodex-ai-agent-control' );
					} elseif ( 'all' === $show ) {
						esc_html_e( 'No calls yet. When an AI app uses your site, each call shows up here.', 'windcodex-ai-agent-control' );
					} else {
						esc_html_e( 'Nothing here in the last 7 days.', 'windcodex-ai-agent-control' );
					}
					?>
				</p>
			<?php endif; ?>
			<?php
			$last_day = '';
			$today    = wp_date( 'Y-m-d' );
			$yester   = wp_date( 'Y-m-d', time() - DAY_IN_SECONDS );
			$per_day  = array();
			foreach ( $rows as $pair ) {
				$d = wp_date( 'Y-m-d', strtotime( $pair[0]->created_at . ' UTC' ) );
				$per_day[ $d ] = isset( $per_day[ $d ] ) ? $per_day[ $d ] + 1 : 1;
			}
			foreach ( $rows as $pair ) :
				list( $row, $view ) = $pair;
				$ts   = strtotime( $row->created_at . ' UTC' );
				$day  = wp_date( 'Y-m-d', $ts );
				$name = isset( $labels[ $row->ability ] ) ? $labels[ $row->ability ] : $row->ability;
				if ( $day !== $last_day ) :
					$last_day = $day;
					$heading  = $day === $today ? __( 'Today', 'windcodex-ai-agent-control' ) : ( $day === $yester ? __( 'Yesterday', 'windcodex-ai-agent-control' ) : wp_date( 'l, F j', $ts ) );
					?>
					<p class="wcac-alog-day"><span><?php echo esc_html( $heading ); ?></span><span class="wcac-alog-daycount"><?php /* translators: %d: number of calls */ echo esc_html( sprintf( _n( '%d call', '%d calls', $per_day[ $day ], 'windcodex-ai-agent-control' ), $per_day[ $day ] ) ); ?></span></p>
				<?php endif; ?>
				<details class="wcac-alog-item">
					<summary class="wcac-alog-row">
						<span class="wcac-alog-dot is-<?php echo esc_attr( $view[0] ); ?>"><?php WCAC_Icons::render( $view[1] ); ?></span>
						<span class="wcac-alog-main">
							<span class="wcac-alog-title"><?php echo esc_html( $name ); ?></span>
							<span class="wcac-alog-meta">
								<strong><?php echo esc_html( '' !== $row->app ? $row->app : __( 'AI app', 'windcodex-ai-agent-control' ) ); ?></strong>
								<span><?php echo esc_html( wp_date( 'g:i a', $ts ) ); ?></span>
								<?php if ( $row->tier ) : ?>
									<span class="wcac-risk is-<?php echo esc_attr( $row->tier ); ?>"><?php echo esc_html( self::risk_label( $row->tier ) ); ?></span>
								<?php endif; ?>
							</span>
						</span>
						<?php if ( '' !== $view[3] ) : ?>
							<span class="wcac-alog-res"><?php echo esc_html( $view[3] ); ?></span>
						<?php endif; ?>
						<span class="wcac-alog-pill is-<?php echo esc_attr( $view[0] ); ?>"><?php echo esc_html( $view[2] ); ?></span>
						<?php WCAC_Icons::render( 'arrow-down-alt2', 'wcac-alog-chev' ); ?>
					</summary>
					<dl class="wcac-alog-detail">
						<div><dt><?php esc_html_e( 'Tool', 'windcodex-ai-agent-control' ); ?></dt><dd><code><?php echo esc_html( $row->ability ); ?></code></dd></div>
						<div><dt><?php esc_html_e( 'Risk', 'windcodex-ai-agent-control' ); ?></dt><dd><?php echo $row->tier ? '<span class="wcac-risk is-' . esc_attr( $row->tier ) . '">' . esc_html( self::risk_label( $row->tier ) ) . '</span>' : '-'; ?></dd></div>
						<div><dt><?php esc_html_e( 'When', 'windcodex-ai-agent-control' ); ?></dt><dd><?php echo esc_html( wp_date( 'M j, Y g:i:s a', $ts ) ); ?></dd></div>
						<div><dt><?php esc_html_e( 'Took', 'windcodex-ai-agent-control' ); ?></dt><dd><?php echo esc_html( (int) $row->duration_ms . ' ms' ); ?></dd></div>
						<?php if ( '' !== (string) $row->reason ) : ?>
							<div><dt><?php esc_html_e( 'Reason code', 'windcodex-ai-agent-control' ); ?></dt><dd><code><?php echo esc_html( $row->reason ); ?></code></dd></div>
						<?php endif; ?>
					</dl>
				</details>
			<?php endforeach; ?>
			<div class="wcac-tablefoot"><span><?php esc_html_e( 'The 100 most recent calls from the last 7 days.', 'windcodex-ai-agent-control' ); ?></span></div>
		</section>
		<?php
	}

	/* ---------- Settings ---------- */

	private static function settings_sections() {
		return array(
			'general' => array( __( 'General', 'windcodex-ai-agent-control' ), 'admin-generic' ),
			'safety'  => array( __( 'Safety', 'windcodex-ai-agent-control' ), 'shield' ),
			'connect' => array( __( 'Connection', 'windcodex-ai-agent-control' ), 'admin-links' ),
		);
	}

	/** The valid section keys, for the save handler. */
	public static function settings_section_keys() {
		return self::settings_sections();
	}

	/**
	 * Plain-text facts about this install for a support request. No keys, secrets, tokens, names or addresses.
	 *
	 * @param array      $routes Other AI connectors found on the site, each array( label, url ).
	 * @param array|bool $check  The last connection check, or false.
	 */
	private static function diagnostics_text( $routes, $check ) {
		global $wpdb;
		$lines   = array();
		$lines[] = 'AI Agent Control ' . WCAC_VERSION . ' (free)';
		$lines[] = 'WordPress ' . get_bloginfo( 'version' ) . ', PHP ' . PHP_VERSION . ', ' . ( is_ssl() ? 'HTTPS' : 'no HTTPS' );
		$lines[] = 'Abilities API: ' . ( function_exists( 'wp_get_abilities' ) ? 'yes' : 'no' );
		$lines[] = 'WooCommerce: ' . ( defined( 'WC_VERSION' ) ? WC_VERSION : 'not active' );
		$lines[] = 'Tools found: ' . count( WCAC_Registry::get_tools() );
		$lines[] = 'Emergency stop: ' . ( WCAC_Killswitch::is_paused() ? 'ON' : 'off' );
		$lines[] = 'Destructive tools site-wide: ' . ( WCAC_Permissions::is_destructive_unlocked() ? 'unlocked' : 'locked' );
		$lines[] = 'One-address setup: ' . ( WCAC_OAuth::dcr_enabled() ? 'on' : 'off' );

		$missing = array();
		foreach ( array( 'clients', 'codes', 'tokens', 'activity' ) as $name ) {
			$table = $wpdb->prefix . 'wcac_' . $name;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- a one-off existence check for the support box.
			if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
				$missing[] = $table;
			}
		}
		$lines[] = 'Database tables: ' . ( $missing ? 'MISSING ' . implode( ', ', $missing ) : 'all present' );
		$lines[] = 'Other AI connectors: ' . ( empty( $routes ) ? 'none' : implode( ', ', wp_list_pluck( $routes, 0 ) ) );
		if ( is_array( $check ) ) {
			foreach ( $check as $key => $row ) {
				$lines[] = 'Check ' . $key . ': ' . $row[0];
			}
		} else {
			$lines[] = 'Connection check: not run yet';
		}
		return implode( "\n", $lines );
	}

	/**
	 * Four facts at the top of Settings: are agents running, are deletes locked, can apps register
	 * themselves, and did the server pass the connection check. Each one opens the setting behind it.
	 *
	 * @param array      $links Where each fact leads: safety, general, connection.
	 * @param array|bool $check The last connection check, or false.
	 */
	private static function settings_status( $links, $check ) {
		$paused   = WCAC_Killswitch::is_paused();
		$unlocked = WCAC_Permissions::is_destructive_unlocked();
		$dcr      = WCAC_OAuth::dcr_enabled();
		if ( ! is_array( $check ) ) {
			$check_state = array( 'is-idle', __( 'Not run yet', 'windcodex-ai-agent-control' ), __( 'Run it if an app cannot connect.', 'windcodex-ai-agent-control' ) );
		} else {
			$bad = 0;
			foreach ( $check as $row ) {
				if ( 'bad' === $row[0] ) {
					++$bad;
				}
			}
			$check_state = $bad
				/* translators: %d: number of problems */
				? array( 'is-bad', __( 'Problem found', 'windcodex-ai-agent-control' ), sprintf( _n( '%d check failed. See the fix below.', '%d checks failed. See the fixes below.', $bad, 'windcodex-ai-agent-control' ), $bad ) )
				: array( 'is-ok', __( 'Passed', 'windcodex-ai-agent-control' ), __( 'Your server lets AI apps in.', 'windcodex-ai-agent-control' ) );
		}
		$facts = array(
			array( $paused ? 'controls-pause' : 'controls-play', $paused ? 'is-bad' : 'is-ok', __( 'AI access', 'windcodex-ai-agent-control' ), $paused ? __( 'Stopped', 'windcodex-ai-agent-control' ) : __( 'On', 'windcodex-ai-agent-control' ), $paused ? __( 'Every call is refused until you resume.', 'windcodex-ai-agent-control' ) : __( 'Emergency stop is ready if you need it.', 'windcodex-ai-agent-control' ), $links['safety'] ),
			array( $unlocked ? 'unlock' : 'lock', $unlocked ? 'is-warn' : 'is-ok', __( 'Destructive tools', 'windcodex-ai-agent-control' ), $unlocked ? __( 'Unlocked', 'windcodex-ai-agent-control' ) : __( 'Locked', 'windcodex-ai-agent-control' ), $unlocked ? __( 'With the destructive switch on, AI apps can delete.', 'windcodex-ai-agent-control' ) : __( 'The safe default.', 'windcodex-ai-agent-control' ), $links['safety'] ),
			array( 'admin-links', $dcr ? 'is-ok' : 'is-idle', __( 'One-address setup', 'windcodex-ai-agent-control' ), $dcr ? __( 'On', 'windcodex-ai-agent-control' ) : __( 'Off', 'windcodex-ai-agent-control' ), $dcr ? __( 'Apps connect from your site address.', 'windcodex-ai-agent-control' ) : __( 'Apps need a client ID and secret.', 'windcodex-ai-agent-control' ), $links['general'] ),
			array( 'yes-alt', $check_state[0], __( 'Connection check', 'windcodex-ai-agent-control' ), $check_state[1], $check_state[2], $links['connection'] ),
		);
		?>
		<div class="wcac-setstatus">
			<?php foreach ( $facts as $f ) : ?>
				<a class="wcac-setstatus-item <?php echo esc_attr( $f[1] ); ?>" href="<?php echo esc_url( $f[5] ); ?>">
					<span class="wcac-tile2-icon" aria-hidden="true"><?php WCAC_Icons::render( $f[0] ); ?></span>
					<span class="wcac-setstatus-body">
						<span class="wcac-setstatus-label"><?php echo esc_html( $f[2] ); ?></span>
						<span class="wcac-setstatus-value"><?php echo esc_html( $f[3] ); ?></span>
						<span class="wcac-setstatus-sub"><?php echo esc_html( $f[4] ); ?></span>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
		<?php
	}

	private static function settings_tab() {
		$unlocked = WCAC_Permissions::is_destructive_unlocked();
		$remove   = (bool) get_option( WCAC_Cleanup::OPTION_REMOVE_DATA, false );
		$paused   = WCAC_Killswitch::is_paused();
		$sections = self::settings_sections();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		$section  = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'general';
		$section  = isset( $sections[ $section ] ) ? $section : 'general';
		$check    = get_transient( WCAC_Admin::CHECK_TRANSIENT );
		$routes   = self::bypass_routes();
		$panel    = static function () {
			return ''; // One page: every section is shown.
		};

		self::hero( __( 'Settings', 'windcodex-ai-agent-control' ), __( 'Site-wide switches, connection options and data handling. What AI apps may use is under AI access.', 'windcodex-ai-agent-control' ) );
		self::settings_status(
			array(
				'safety'     => '#wcac-set-safety',
				'general'    => '#wcac-set-general',
				'connection' => '#wcac-set-connection',
			),
			$check
		);
		?>
		<div class="wcac-onepage">
			<div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wcac-dirty>
					<input type="hidden" name="action" value="wcac_save_settings">
					<input type="hidden" name="section" value="<?php echo esc_attr( $section ); ?>" data-wcac-section-field>
					<?php wp_nonce_field( 'wcac_save_settings' ); ?>

					<?php
					// General.
					echo '<span class="wcac-anchor" id="wcac-set-general"></span>';
					self::card_open( __( 'General', 'windcodex-ai-agent-control' ), __( 'How AI apps connect, and what happens to your data.', 'windcodex-ai-agent-control' ), 'admin-generic' );
					self::field_open( __( 'Let AI apps register themselves', 'windcodex-ai-agent-control' ), __( 'An app connects from just your site address. Nothing is allowed until you approve it.', 'windcodex-ai-agent-control' ) );
					self::switch_field(
						'dcr',
						WCAC_OAuth::dcr_enabled(),
						__( 'One-address setup', 'windcodex-ai-agent-control' ),
						__( 'Turn this off to accept only apps that use the client ID and secret. Apps you already approved keep working.', 'windcodex-ai-agent-control' )
					);
					self::field_close();
					self::field_open( __( 'Delete data when the plugin is removed', 'windcodex-ai-agent-control' ), __( 'Sign-in tokens and secrets are always removed.', 'windcodex-ai-agent-control' ) );
					self::switch_field(
						'remove_data',
						$remove,
						__( 'Delete all AI Agent Control data too', 'windcodex-ai-agent-control' ),
						__( 'Off keeps your permissions, settings, ratings and activity log in the database.', 'windcodex-ai-agent-control' )
					);
					self::field_close();
					?>
					<p class="wcac-cardnote">
						<?php
						/* translators: %d: number of days of activity kept */
						echo esc_html( sprintf( __( 'Activity older than %d days, expired sign-in codes and old tokens are cleaned up daily.', 'windcodex-ai-agent-control' ), WCAC_Cleanup::log_retention_days() ) );
						?>
					</p>
					<?php self::card_close(); ?>

					<?php
					// Safety.
					echo '<span class="wcac-anchor" id="wcac-set-safety"></span>';
					self::card_open( __( 'Safety', 'windcodex-ai-agent-control' ), __( 'What an AI app can never do without you.', 'windcodex-ai-agent-control' ), 'shield', $paused ? 'is-danger' : '' );
					self::field_open( __( 'Emergency stop', 'windcodex-ai-agent-control' ), __( 'Disconnects every app and refuses all calls until you resume. Nothing is deleted.', 'windcodex-ai-agent-control' ) );
					?>
						<?php if ( $paused ) : ?>
							<button type="submit" form="wcac-resume-form" class="button button-primary"><?php esc_html_e( 'Resume AI access', 'windcodex-ai-agent-control' ); ?></button>
							<span class="wcac-status-text is-bad"><?php esc_html_e( 'AI access is stopped.', 'windcodex-ai-agent-control' ); ?></span>
						<?php else : ?>
							<button type="submit" form="wcac-stop-form" class="button wcac-btn-danger"><?php esc_html_e( 'Stop AI access now', 'windcodex-ai-agent-control' ); ?></button>
							<span class="wcac-status-text"><?php esc_html_e( 'Also in the admin bar on every screen.', 'windcodex-ai-agent-control' ); ?></span>
						<?php endif; ?>
					<?php
					self::field_close();
					self::field_open( __( 'Destructive tools', 'windcodex-ai-agent-control' ), __( 'Deletes, bulk changes and find and replace. The destructive switch under AI access and write access are also needed.', 'windcodex-ai-agent-control' ) );
					self::switch_field(
						'unlock',
						$unlocked,
						__( 'Allow destructive tools on this site', 'windcodex-ai-agent-control' ),
						$unlocked
							? __( 'Unlocked. With the destructive switch on, AI apps can delete and overwrite.', 'windcodex-ai-agent-control' )
							: __( 'Locked. This is the safe default.', 'windcodex-ai-agent-control' ),
						true
					);
					self::field_close();
					self::field_open( __( 'Other AI connectors', 'windcodex-ai-agent-control' ), __( 'Plugins with their own connector are not limited by the permissions here.', 'windcodex-ai-agent-control' ) );
					?>
						<?php if ( empty( $routes ) ) : ?>
							<span class="wcac-badge is-success"><?php esc_html_e( 'None found', 'windcodex-ai-agent-control' ); ?></span>
							<span class="wcac-status-text"><?php esc_html_e( 'Everything goes through AI Agent Control.', 'windcodex-ai-agent-control' ); ?></span>
						<?php else : ?>
							<span class="wcac-badge is-danger"><?php esc_html_e( 'Switched on', 'windcodex-ai-agent-control' ); ?></span>
							<?php foreach ( $routes as $i => $route ) : ?>
								<a href="<?php echo esc_url( $route[1] ); ?>"><?php echo esc_html( $route[0] ); ?></a><?php echo $i < count( $routes ) - 1 ? ', ' : ''; ?>
							<?php endforeach; ?>
							<p class="wcac-help"><?php esc_html_e( 'An app connected through one of them is not limited here. Turn off their connectors, or deactivate them, if everything should go through AI Agent Control.', 'windcodex-ai-agent-control' ); ?></p>
						<?php endif; ?>
					<?php
					self::field_close();
					self::card_close();
					?>

					<?php
					// Connection.
					echo '<span class="wcac-anchor" id="wcac-set-connection"></span>';
					self::card_open( __( 'Connection', 'windcodex-ai-agent-control' ), __( 'How your site sees the app that calls it, and whether your server lets it in.', 'windcodex-ai-agent-control' ), 'location' );
					self::field_open( __( 'Visitor address', 'windcodex-ai-agent-control' ), __( 'Used for rate limits. Behind a proxy or CDN, choose it here.', 'windcodex-ai-agent-control' ), 'wcac-ip-source' );
					?>
						<select id="wcac-ip-source" name="ip_source">
							<?php foreach ( WCAC_Limiter::ip_sources() as $key => $text ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( WCAC_Limiter::ip_source(), $key ); ?>><?php echo esc_html( $text ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="wcac-help"><?php echo esc_html( sprintf( /* translators: %s: IP address */ __( 'Right now this site sees your address as %s.', 'windcodex-ai-agent-control' ), '' !== WCAC_Limiter::visitor_ip() ? WCAC_Limiter::visitor_ip() : __( 'unknown', 'windcodex-ai-agent-control' ) ) ); ?> <?php esc_html_e( 'Only pick a proxy option if your site really is behind that proxy, or anyone could pretend to be another address.', 'windcodex-ai-agent-control' ); ?></p>
					<?php
					self::field_close();
					self::field_open( __( 'Connection check', 'windcodex-ai-agent-control' ), __( 'Run it if an app says 401 or cannot find the sign-in settings.', 'windcodex-ai-agent-control' ) );
					?>
						<button type="submit" form="wcac-check-form" class="button"><?php esc_html_e( 'Run connection check', 'windcodex-ai-agent-control' ); ?></button>
						<span class="wcac-status-text"><?php esc_html_e( 'Tests the Authorization header and the sign-in discovery addresses.', 'windcodex-ai-agent-control' ); ?></span>
						<?php if ( is_array( $check ) ) : ?>
							<ul class="wcac-checklist" style="margin-top:12px;">
								<?php foreach ( $check as $row ) : ?>
									<li class="is-<?php echo esc_attr( $row[0] ); ?>"><strong><?php echo esc_html( 'ok' === $row[0] ? __( 'OK', 'windcodex-ai-agent-control' ) : ( 'bad' === $row[0] ? __( 'Problem', 'windcodex-ai-agent-control' ) : __( 'Could not test', 'windcodex-ai-agent-control' ) ) ); ?></strong> <?php echo esc_html( $row[1] ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					<?php
					self::field_close();
					self::card_close();

					self::card_open( __( 'Support information', 'windcodex-ai-agent-control' ), __( 'Copy this into a support request. It holds versions and states only: no keys, secrets, tokens, names or addresses.', 'windcodex-ai-agent-control' ), 'clipboard' );
					?>
						<textarea id="wcac-diagnostics" class="wcac-copy wcac-wide" rows="10" readonly><?php echo esc_textarea( self::diagnostics_text( $routes, $check ) ); ?></textarea>
						<p style="margin:10px 0 0;"><button type="button" class="button" data-wcac-copy="#wcac-diagnostics" data-wcac-copied="<?php esc_attr_e( 'Copied', 'windcodex-ai-agent-control' ); ?>"><?php esc_html_e( 'Copy', 'windcodex-ai-agent-control' ); ?></button></p>
					<?php
					self::card_close();
					?>

					<div class="wcac-savebar" data-wcac-savebar>
						<span class="wcac-savebar-note"><?php esc_html_e( 'These settings apply to the whole site.', 'windcodex-ai-agent-control' ); ?></span>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'windcodex-ai-agent-control' ); ?></button>
					</div>
				</form>

				<?php // One-click actions live in their own small forms, so they can sit inside the cards above without nesting forms. ?>
				<form id="wcac-stop-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wcac-confirm="<?php echo esc_attr__( 'Stop all AI access and disconnect every app?', 'windcodex-ai-agent-control' ); ?>">
					<input type="hidden" name="action" value="wcac_stop_all">
					<?php wp_nonce_field( 'wcac_stop_all' ); ?>
				</form>
				<form id="wcac-resume-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wcac_resume_all">
					<?php wp_nonce_field( 'wcac_resume_all' ); ?>
				</form>
				<form id="wcac-check-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wcac_connection_check">
					<?php wp_nonce_field( 'wcac_connection_check' ); ?>
				</form>
			</div>
		</div>
		<?php
	}
}
