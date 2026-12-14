<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site tools: a one-call overview of the site, and clearing the page cache after changes.
 */
class WCAC_Tools_Site {

	public static function tools() {
		return array(
			'get-site-overview' => array(
				'label'       => __( 'Get a site overview', 'windcodex-ai-agent-control' ),
				'description' => __( 'Returns the site name, tagline, address, language, time zone, WordPress and PHP versions, active theme, active plugins and how much content there is (posts, pages, comments waiting for approval).', 'windcodex-ai-agent-control' ),
				'tier'        => 'read',
				'cap'         => 'manage_options',
				'cb'          => 'overview',
			),
			'clear-cache'       => array(
				'label'       => __( 'Clear the site cache', 'windcodex-ai-agent-control' ),
				'description' => __( 'Clears WordPress\'s object cache and the page cache of common caching plugins (WP Rocket, W3 Total Cache, WP Super Cache, LiteSpeed Cache, WP Fastest Cache, SiteGround, Cache Enabler, Breeze, Hummingbird, Autoptimize), so visitors see recent changes. Reports which ones it cleared.', 'windcodex-ai-agent-control' ),
				'tier'        => 'write',
				'cap'         => 'manage_options',
				'cb'          => 'clear_cache',
			),
		);
	}

	public static function overview() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$all     = get_plugins();
		$plugins = array();
		foreach ( (array) get_option( 'active_plugins', array() ) as $file ) {
			if ( isset( $all[ $file ] ) ) {
				$plugins[] = array(
					'name'    => $all[ $file ]['Name'],
					'version' => $all[ $file ]['Version'],
				);
			}
		}
		$theme    = wp_get_theme();
		$posts    = wp_count_posts( 'post' );
		$pages    = wp_count_posts( 'page' );
		$comments = wp_count_comments();
		$out      = array(
			'name'         => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
			'tagline'      => html_entity_decode( get_bloginfo( 'description' ), ENT_QUOTES, 'UTF-8' ),
			'url'          => home_url( '/' ),
			'language'     => get_locale(),
			'timezone'     => wp_timezone_string(),
			'wordpress'    => get_bloginfo( 'version' ),
			'php'          => PHP_VERSION,
			'theme'        => array(
				'name'        => $theme->get( 'Name' ),
				'version'     => $theme->get( 'Version' ),
				'block_theme' => function_exists( 'wp_is_block_theme' ) && wp_is_block_theme(),
			),
			'plugins'      => $plugins,
			'content'      => array(
				'posts_published'  => (int) $posts->publish,
				'posts_drafts'     => (int) $posts->draft,
				'pages_published'  => (int) $pages->publish,
				'comments_pending' => (int) $comments->moderated,
			),
			'permalinks'   => get_option( 'permalink_structure' ) ? get_option( 'permalink_structure' ) : 'plain',
			'search_engines_discouraged' => ! get_option( 'blog_public' ),
		);
		if ( class_exists( 'WooCommerce' ) && function_exists( 'WC' ) ) {
			$products        = wp_count_posts( 'product' );
			$out['woocommerce'] = array(
				'version'            => WC()->version,
				'currency'           => get_woocommerce_currency(),
				'products_published' => (int) $products->publish,
			);
		}
		return $out;
	}

	public static function clear_cache() {
		$cleared = array();

		wp_cache_flush();
		$cleared[] = 'WordPress object cache';

		$known = array(
			'WP Rocket'          => 'rocket_clean_domain',
			'W3 Total Cache'     => 'w3tc_flush_all',
			'WP Super Cache'     => 'wp_cache_clear_cache',
			'WP Fastest Cache'   => 'wpfc_clear_all_cache',
			'SiteGround Optimizer' => 'sg_cachepress_purge_cache',
		);
		foreach ( $known as $label => $fn ) {
			if ( function_exists( $fn ) ) {
				call_user_func( $fn );
				$cleared[] = $label;
			}
		}
		if ( defined( 'LSCWP_V' ) ) {
			do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
			$cleared[] = 'LiteSpeed Cache';
		}
		if ( class_exists( 'Cache_Enabler' ) && method_exists( 'Cache_Enabler', 'clear_complete_cache' ) ) {
			Cache_Enabler::clear_complete_cache();
			$cleared[] = 'Cache Enabler';
		}
		if ( class_exists( 'Breeze_PurgeCache' ) && method_exists( 'Breeze_PurgeCache', 'breeze_cache_flush' ) ) {
			Breeze_PurgeCache::breeze_cache_flush();
			$cleared[] = 'Breeze';
		}
		if ( has_action( 'wphb_clear_page_cache' ) ) {
			do_action( 'wphb_clear_page_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hummingbird's own hook.
			$cleared[] = 'Hummingbird';
		}
		if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
			autoptimizeCache::clearall();
			$cleared[] = 'Autoptimize';
		}
		return array(
			'cleared' => $cleared,
			'note'    => 1 === count( $cleared ) ? 'No page caching plugin was found. A host or CDN cache (such as Cloudflare) is not cleared by this tool.' : 'A host or CDN cache (such as Cloudflare) is not cleared by this tool.',
		);
	}
}
