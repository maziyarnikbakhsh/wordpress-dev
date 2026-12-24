<?php
/**
 * Connects the parts of the plugin to WordPress.
 *
 * @package __NS__
 */

namespace __NS__;

defined( 'ABSPATH' ) || exit;

/**
 * Each part registers its own hooks in register(); nothing runs while files load.
 */
final class Plugin {

	/**
	 * Starts the plugin.
	 */
	public static function boot(): void {
//#if woocommerce
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
//#endif
//#if !wporg
		add_action( 'init', array( self::class, 'load_translations' ) );
//#endif
		Installer::maybe_upgrade();

		Settings::register();
//#if rest
		Rest::register();
//#endif
//#if privacy
		Privacy::register();
//#endif
	}
//#if !wporg

	/**
	 * Loads the translations that ship with the plugin. Not before init.
	 */
	public static function load_translations(): void {
		load_plugin_textdomain( '__SLUG__', false, dirname( plugin_basename( FILE ) ) . '/languages' );
	}
//#endif
}
