<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// AI Agent Control Pro uses the same settings and logs. If it is installed, deleting the
// free plugin (for example after upgrading) must not remove that data.
if ( file_exists( WP_PLUGIN_DIR . '/windcodex-ai-agent-control-pro/windcodex-ai-agent-control-pro.php' ) ) {
	return;
}

require_once __DIR__ . '/includes/class-wcac-cleanup.php';

if ( is_multisite() ) {
	// Every site has its own tables, options and scheduled job.
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $wcac_blog_id ) {
		switch_to_blog( $wcac_blog_id );
		WCAC_Cleanup::uninstall( (bool) get_option( WCAC_Cleanup::OPTION_REMOVE_DATA, false ) );
		restore_current_blog();
	}
} else {
	WCAC_Cleanup::uninstall( (bool) get_option( WCAC_Cleanup::OPTION_REMOVE_DATA, false ) );
}
