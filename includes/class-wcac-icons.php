<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tabler icons (https://tabler.io/icons, MIT license) for the admin screens,
 * printed as inline SVG from the copies bundled in wcac-icon-data.php.
 *
 * The <svg> keeps the `dashicons` class, so the stylesheet's sizing and
 * colour rules apply to it as they did to the old font glyphs. The stroke is
 * currentColor, so an icon takes the colour of the text around it.
 */
class WCAC_Icons {

	/**
	 * The Dashicons names the admin screens were written with, and the Tabler icon
	 * that now draws each one. Callers may pass either kind of name.
	 */
	const ALIASES = array(
		'admin-comments'  => 'messages',
		'admin-generic'   => 'settings',
		'admin-links'     => 'link',
		'admin-network'   => 'key',
		'admin-page'      => 'file',
		'admin-plugins'   => 'plug',
		'admin-post'      => 'file-text',
		'admin-settings'  => 'adjustments',
		'admin-tools'     => 'tool',
		'admin-users'     => 'user',
		'archive'         => 'package',
		'arrow-down-alt'  => 'arrow-down',
		'arrow-down-alt2' => 'chevron-down',
		'awards'          => 'award',
		'backup'          => 'history',
		'bell'            => 'bell',
		'book-alt'        => 'book',
		'businessperson'  => 'robot',
		'calendar-alt'    => 'calendar',
		'cart'            => 'shopping-cart',
		'category'        => 'category',
		'chart-bar'       => 'chart-bar',
		'chart-line'      => 'chart-line',
		'clipboard'       => 'clipboard',
		'clock'           => 'clock',
		'controls-pause'  => 'player-pause',
		'controls-play'   => 'player-play',
		'dashboard'       => 'dashboard',
		'dismiss'         => 'circle-x',
		'download'        => 'download',
		'edit'            => 'pencil',
		'edit-page'       => 'file-pencil',
		'editor-alignleft' => 'align-left',
		'editor-code'     => 'code',
		'email'           => 'mail',
		'email-alt'       => 'mail',
		'flag'            => 'flag',
		'format-chat'     => 'messages',
		'format-image'    => 'photo',
		'format-status'   => 'message-dots',
		'groups'          => 'users-group',
		'hidden'          => 'eye-off',
		'id'              => 'id',
		'image-rotate'    => 'rotate',
		'info'            => 'info-circle',
		'info-outline'    => 'info-circle',
		'laptop'          => 'device-laptop',
		'lightbulb'       => 'bulb',
		'location'        => 'map-pin',
		'lock'            => 'lock',
		'media-text'      => 'file-description',
		'menu'            => 'menu-2',
		'migrate'         => 'arrows-right-left',
		'minus'           => 'minus',
		'money-alt'       => 'cash',
		'networking'      => 'sitemap',
		'no'              => 'x',
		'products'        => 'package',
		'saved'           => 'check',
		'schedule'        => 'calendar-time',
		'search'          => 'search',
		'shield'          => 'shield',
		'shield-alt'      => 'shield-check',
		'smartphone'      => 'device-mobile',
		'sos'             => 'lifebuoy',
		'star-filled'     => 'star',
		'tag'             => 'tag',
		'text'            => 'typography',
		'trash'           => 'trash',
		'undo'            => 'arrow-back-up',
		'unlock'          => 'lock-open',
		'update'          => 'refresh',
		'upload'          => 'upload',
		'visibility'      => 'eye',
		'warning'         => 'alert-triangle',
		'wordpress'       => 'brand-wordpress',
		'yes'             => 'check',
		'yes-alt'         => 'circle-check',
	);

	private static $map = null;

	private static function map() {
		if ( null === self::$map ) {
			self::$map = require WCAC_PLUGIN_DIR . 'includes/wcac-icon-data.php';
		}
		return self::$map;
	}

	/** The Tabler name for a Tabler or Dashicons name, or '' when there is no such icon. */
	public static function resolve( $name ) {
		$name = (string) $name;
		$map  = self::map();
		if ( isset( self::ALIASES[ $name ] ) ) {
			$name = self::ALIASES[ $name ];
		}
		return isset( $map[ $name ] ) ? $name : '';
	}

	/**
	 * The icon as an <svg> element, or '' for an unknown name.
	 *
	 * @param string $name  Tabler name, or the Dashicons name the screen used before.
	 * @param string $class Extra classes for the <svg>.
	 */
	public static function get( $name, $class = '' ) {
		$name = self::resolve( $name );
		if ( '' === $name ) {
			return '';
		}
		$map = self::map();
		return sprintf(
			'<svg class="dashicons wcac-icon wcac-icon-%1$s%2$s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
			esc_attr( $name ),
			$class ? ' ' . esc_attr( $class ) : '',
			$map[ $name ]
		);
	}

	/**
	 * The WordPress menu icon: Tabler's filled shield-check as a data URI. It is a
	 * filled icon because WordPress recolours menu icons by rewriting their fill
	 * (for hover, the current page and admin colour schemes); a stroked icon would
	 * stay one colour.
	 */
	public static function menu_icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#a7aaad"><path d="M11.998 2l.118 .007l.059 .008l.061 .013l.111 .034a.993 .993 0 0 1 .217 .112l.104 .082l.255 .218a11 11 0 0 0 7.189 2.537l.342 -.01a1 1 0 0 1 1.005 .717a13 13 0 0 1 -9.208 16.25a1 1 0 0 1 -.502 0a13 13 0 0 1 -9.209 -16.25a1 1 0 0 1 1.005 -.717a11 11 0 0 0 7.531 -2.527l.263 -.225l.096 -.075a.993 .993 0 0 1 .217 -.112l.112 -.034a.97 .97 0 0 1 .119 -.021l.115 -.007zm3.71 7.293a1 1 0 0 0 -1.415 0l-3.293 3.292l-1.293 -1.292l-.094 -.083a1 1 0 0 0 -1.32 1.497l2 2l.094 .083a1 1 0 0 0 1.32 -.083l4 -4l.083 -.094a1 1 0 0 0 -.083 -1.32z"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- WordPress needs menu SVG icons as a base64 data URI.
	}

	/** An icon for an admin bar node, in the markup WordPress uses for SVG toolbar icons. */
	public static function admin_bar_icon( $name ) {
		return '<span class="ab-icon svg-icon wcac-ab-icon" aria-hidden="true">' . self::get( $name ) . '</span>';
	}

	/** Sizes admin_bar_icon() on WordPress versions whose toolbar has no SVG icon styles of its own. */
	public static function admin_bar_css() {
		// The toolbar fills its SVG icons; these are outline icons, so the last rule outranks that.
		return '#wpadminbar .wcac-ab-icon{display:flex;align-items:center;width:20px;height:24px;margin-right:6px}#wpadminbar .wcac-ab-icon::before{content:none}#wpadminbar .wcac-ab-icon svg{display:block;width:20px;height:20px}#wpadminbar .ab-icon.svg-icon.wcac-ab-icon svg{fill:none;stroke:currentColor}';
	}

	/** Prints get(). */
	public static function render( $name, $class = '' ) {
		echo self::get( $name, $class ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bundled SVG markup; the name and classes are escaped in get().
	}
}
