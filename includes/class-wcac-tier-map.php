<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Built-in ratings for tools whose plugin does not rate them well.
 *
 * WooCommerce marks order-status and product updates as destructive, though
 * they change something in place without removing it, so for permission
 * purposes they are Write. The "Enable Abilities for MCP" plugin (ewpa) rates most of
 * its post, page, term and media tools not at all.
 *
 * Everything not listed here keeps the rating the plugin set, so a tool added
 * to one of these plugins later stays as that plugin rated it until it has
 * been reviewed and added below. The owner can override any rating.
 */
class WCAC_Tier_Map {

	/** Ability name => tier, applied when the owner has not set an override. */
	public static function ratings() {
		$write = array(
			// WooCommerce marks these destructive because they overwrite; they change a
			// status or fields in place and remove nothing. Deleting a product stays destructive.
			'woocommerce/order-update-status',
			'woocommerce/product-update',
			// Enable Abilities for MCP: tools that create or change posts, pages, terms and media.
			'ewpa/assign-cpt-terms',
			'ewpa/create-category',
			'ewpa/create-cpt-item',
			'ewpa/create-page',
			'ewpa/create-post',
			'ewpa/create-post-translation',
			'ewpa/create-tag',
			'ewpa/create-term-translation',
			'ewpa/duplicate-post',
			'ewpa/link-post-translation',
			'ewpa/link-term-translation',
			'ewpa/set-post-language',
			'ewpa/set-term-language',
			'ewpa/update-cpt-item',
			'ewpa/update-post',
			'ewpa/update-post-meta',
			'ewpa/upload-image',
		);

		$read = array(
			// Enable Abilities for MCP: tools that only look things up.
			'ewpa/get-categories',
			'ewpa/get-cpt-item',
			'ewpa/get-cpt-items',
			'ewpa/get-cpt-taxonomies',
			'ewpa/get-media',
			'ewpa/get-page',
			'ewpa/get-pages',
			'ewpa/get-post',
			'ewpa/get-post-meta',
			'ewpa/get-post-translations',
			'ewpa/get-tags',
			'ewpa/get-term-translations',
			'ewpa/list-languages',
			'ewpa/list-post-types',
		);

		$destructive = array(
			// Enable Abilities for MCP: removing posts, or rewriting the database in bulk.
			'ewpa/delete-cpt-item',
			'ewpa/delete-post',
			'ewpa/search-replace',
		);

		return array_merge(
			array_fill_keys( $read, WCAC_Tiers::READ ),
			array_fill_keys( $write, WCAC_Tiers::WRITE ),
			array_fill_keys( $destructive, WCAC_Tiers::DESTRUCTIVE )
		);
	}

	/** @return string|null The built-in tier, or null if the tool is not listed. */
	public static function lookup( $ability_name ) {
		$ratings = self::ratings();
		return isset( $ratings[ $ability_name ] ) ? $ratings[ $ability_name ] : null;
	}
}
