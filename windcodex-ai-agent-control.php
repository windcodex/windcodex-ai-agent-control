<?php
/**
 * Plugin Name:       WindCodex AI Agent Control
 * Plugin URI:        https://windcodex.com/
 * Description:       Control what AI apps such as Claude and ChatGPT can do on your WordPress site. Per-tool permissions, a destructive-tool lock, masking of customer details and a kill switch.
 * Version:           1.1.0
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            WindCodex
 * Author URI:        https://windcodex.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       windcodex-ai-agent-control
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

// The free and Pro plugins cannot run together: they share the same code and data. The free plugin
// refuses to activate while Pro is active, and switches itself off if Pro is found active.
if ( ! function_exists( 'wcac_free_block_activation' ) ) {
	function wcac_free_block_activation() {
		if ( defined( 'WCAC_PRO' ) ) {
			// AI Agent Control Pro already does everything this plugin does. Stop here and say why.
			deactivate_plugins( plugin_basename( __FILE__ ) );
			wp_die(
				esc_html__( 'AI Agent Control Pro is active, and it already includes everything in this plugin, so this plugin was not activated.', 'windcodex-ai-agent-control' ),
				esc_html__( 'AI Agent Control', 'windcodex-ai-agent-control' ),
				array( 'back_link' => true )
			);
		}
	}
}
register_activation_hook( __FILE__, 'wcac_free_block_activation' );

if ( defined( 'WCAC_PRO' ) ) {
	// Pro loads first (its folder name sorts before this one) and defines WCAC_VERSION. Step aside,
	// instead of redeclaring everything.
	if ( ! function_exists( 'wcac_free_step_aside' ) ) {
		function wcac_free_step_aside() {
			if ( ! is_admin() ) {
				return;
			}
			if ( ! function_exists( 'deactivate_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			deactivate_plugins( plugin_basename( __FILE__ ) );
			set_transient( 'wcac_free_activation_blocked', 1, 30 );
		}
	}
	add_action( 'plugins_loaded', 'wcac_free_step_aside' );

	// Says why the plugin switched itself off, once, on the next admin screen.
	if ( ! function_exists( 'wcac_free_step_aside_notice' ) ) {
		function wcac_free_step_aside_notice() {
			if ( ! current_user_can( 'activate_plugins' ) || ! get_transient( 'wcac_free_activation_blocked' ) ) {
				return;
			}
			delete_transient( 'wcac_free_activation_blocked' );
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'AI Agent Control was switched off because AI Agent Control Pro is active and already includes it.', 'windcodex-ai-agent-control' ) . '</p></div>';
		}
	}
	add_action( 'admin_notices', 'wcac_free_step_aside_notice' );
	return;
}

define( 'WCAC_VERSION', '1.1.0' );
define( 'WCAC_DB_VERSION', '2' ); // Raise when a table changes.
define( 'WCAC_PLUGIN_FILE', __FILE__ );
define( 'WCAC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-tier-map.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-tiers.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-registry.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-permissions.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-presets.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-limiter.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-activity.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-oauth.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-server.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-cleanup.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-redactor.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-killswitch.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-schedule.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-knowledge.php';
require_once WCAC_PLUGIN_DIR . 'includes/class-wcac-icons.php';
// The admin screens are only needed in wp-admin, so they load the first time they are used instead of on every request.
spl_autoload_register(
	static function ( $class_name ) {
		$files = array(
			'WCAC_Admin'    => 'admin/class-wcac-admin.php',
			'WCAC_Admin_UI' => 'admin/class-wcac-admin-ui.php',
			// The built-in tools load only when the Abilities API first needs them.
			'WCAC_Tools'          => 'includes/class-wcac-tools.php',
			'WCAC_Tools_Content'  => 'includes/tools/class-wcac-tools-content.php',
			'WCAC_Tools_Terms'    => 'includes/tools/class-wcac-tools-terms.php',
			'WCAC_Tools_Media'    => 'includes/tools/class-wcac-tools-media.php',
			'WCAC_Tools_Menus'    => 'includes/tools/class-wcac-tools-menus.php',
			'WCAC_Tools_Comments' => 'includes/tools/class-wcac-tools-comments.php',
			'WCAC_Tools_Users'    => 'includes/tools/class-wcac-tools-users.php',
			'WCAC_Tools_Site'     => 'includes/tools/class-wcac-tools-site.php',
		);
		if ( isset( $files[ $class_name ] ) ) {
			require_once WCAC_PLUGIN_DIR . $files[ $class_name ];
		}
	}
);

/**
 * Tell WooCommerce this plugin works with High-Performance Order Storage and the Cart and Checkout
 * blocks. It never reads order tables itself: every order is read or changed through WooCommerce's
 * own abilities, which handle whichever storage the store uses.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WCAC_PLUGIN_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WCAC_PLUGIN_FILE, true );
		}
	}
);

if ( ! function_exists( 'wcac_install' ) ) {
	function wcac_install() {
		WCAC_Permissions::install_tables();
		update_option( 'wcac_db_version', WCAC_DB_VERSION, true );
		// Read on every request, so keep these small options preloaded with the others.
		wp_set_option_autoload_values( array( 'wcac_db_version' => true ) );
	}
}
register_activation_hook( __FILE__, 'wcac_install' );
register_deactivation_hook( __FILE__, array( 'WCAC_Cleanup', 'unschedule' ) );

add_action( WCAC_Cleanup::HOOK, array( 'WCAC_Cleanup', 'run' ) );

if ( ! function_exists( 'wcac_boot' ) ) {
	function wcac_boot() {
		// Plugin updates do not re-run the activation hook, so bring the tables up to date here.
		if ( get_option( 'wcac_db_version' ) !== WCAC_DB_VERSION ) {
			wcac_install();
		}

		WCAC_Cleanup::schedule();
		WCAC_OAuth::instance();
		WCAC_Server::instance();
		WCAC_Knowledge::boot();
		// Hooked by class name, so the tool classes stay unloaded until the Abilities API runs.
		add_action( 'wp_abilities_api_categories_init', array( 'WCAC_Tools', 'register_categories' ) );
		add_action( 'wp_abilities_api_init', array( 'WCAC_Tools', 'register_abilities' ) );

		if ( is_admin() ) {
			WCAC_Admin::instance();
		}
	}
}
add_action( 'plugins_loaded', 'wcac_boot' );
