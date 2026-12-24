<?php
/**
 * Plugin Name:       __NAME__
 * Description:       __DESCRIPTION__
 * Version:           0.1.0
 * Requires at least: __WP__
 * Requires PHP:      __PHP__
//#if woocommerce
 * Requires Plugins:  woocommerce
//#endif
 * Author:            __AUTHOR__
//#if author_uri
 * Author URI:        __AUTHOR_URI__
//#endif
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       __SLUG__
 * Domain Path:       /languages
//#if smartwp
 * Update URI:        __UPDATE_SERVER__/__SLUG__
//#endif
//#if woocommerce
 * WC requires at least: __WC__
 * WC tested up to:      __WC_TESTED__
//#endif
 *
 * @package __NS__
 */

namespace __NS__;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0';
const FILE    = __FILE__;

require_once __DIR__ . '/src/autoload.php';

register_activation_hook( __FILE__, array( Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Installer::class, 'deactivate' ) );
//#if woocommerce

// A promise to the shop: test both order storages and both checkouts before a release, or pass false.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);
//#endif
//#if smartwp

require_once __DIR__ . '/lib/update-client/loader.php';
smartwp_uc_register(
	array(
		'slug'       => '__SLUG__',
		'file'       => __FILE__,
		'server'     => '__UPDATE_SERVER__',
		'public_key' => '__UPDATE_KEY__',
		'prefix'     => '__PREFIX__',
	)
);
//#endif

add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );
