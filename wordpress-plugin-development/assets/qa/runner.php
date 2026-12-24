<?php
/**
 * Runs inside WordPress Playground for check_plugin.mjs. One stage per request; results go to /qa/out/<stage>.json.
 * Never ship this file.
 *
 * Set before including it: $qa_stage, $qa_slug (folder), $qa_main (main file), $qa_options.
 *
 * @package WP_Plugin_QA
 */

$GLOBALS['qa_results'] = array();
$GLOBALS['qa_notices'] = array();
$GLOBALS['qa_notes']   = array();
$GLOBALS['qa_done']    = false;
$GLOBALS['qa_dir']     = '/wordpress/wp-content/plugins/' . $qa_slug;

/** Records one test result. */
function check( $name, $condition ) {
	$GLOBALS['qa_results'][] = array( 'name' => (string) $name, 'ok' => (bool) $condition );
}

set_error_handler(
	static function ( $level, $message, $file, $line ) {
		if ( ( error_reporting() & $level ) && 0 === strpos( str_replace( '\\', '/', $file ), $GLOBALS['qa_dir'] . '/' ) ) {
			$GLOBALS['qa_notices'][] = $message . ' in ' . substr( $file, strlen( $GLOBALS['qa_dir'] ) + 1 ) . ':' . $line;
		}
		return false;
	}
);

register_shutdown_function(
	static function () use ( $qa_stage ) {
		$error = error_get_last();
		$fatal = $error && in_array( $error['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR ), true );
		file_put_contents(
			'/qa/out/' . $qa_stage . '.json',
			json_encode(
				array(
					'finished' => $GLOBALS['qa_done'],
					'fatal'    => $fatal ? $error['message'] . ' in ' . $error['file'] . ':' . $error['line'] : null,
					'notices'  => array_values( array_unique( $GLOBALS['qa_notices'] ) ),
					'results'  => $GLOBALS['qa_results'],
					'seconds'  => round( microtime( true ) - $_SERVER['REQUEST_TIME_FLOAT'], 1 ),
					'notes'    => $GLOBALS['qa_notes'],
					'info'     => $GLOBALS['qa_info'] ?? null,
				),
				JSON_INVALID_UTF8_SUBSTITUTE
			)
		);
	}
);

/** Everything a plugin may leave behind: options, tables and cron hooks. */
function qa_stored() {
	global $wpdb;
	$options = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name NOT LIKE '%transient%'" );
	$tables  = $wpdb->get_col( 'SHOW TABLES' );
	$hooks   = array();
	foreach ( (array) _get_cron_array() as $events ) {
		$hooks = array_merge( $hooks, array_keys( (array) $events ) );
	}
	return array(
		'option' => $options,
		'table'  => $tables,
		'cron'   => array_values( array_unique( $hooks ) ),
	);
}

/** What is stored now and was not there before the plugin. Only names with the plugin's own prefix or slug. */
function qa_left() {
	$before = json_decode( (string) file_get_contents( '/qa/out/stored.json' ), true );
	$start  = str_replace( '-', '_', $GLOBALS['qa_slug_name'] );
	$left   = array();
	foreach ( qa_stored() as $kind => $names ) {
		foreach ( array_diff( $names, $before[ $kind ] ) as $name ) {
			$core   = in_array( $name, array( 'uninstall_plugins', 'recently_activated', 'cron', 'can_compress_scripts', 'recovery_keys' ), true ) || preg_match( '/^_|^(auth|secure_auth|logged_in|nonce)_(key|salt)$/', $name );
			$others = preg_match( '/^(wp_)?(woocommerce|wc_|wc-|action_scheduler|actionscheduler|schema-|jetpack|theme_mods|widget_|user_count|wp_)/', $name ) && false === strpos( str_replace( '-', '_', $name ), $start );
			if ( ! $core && ! $others ) {
				$left[] = $kind . ' ' . $name;
			}
		}
	}
	return $left;
}

$GLOBALS['qa_slug_name'] = $qa_slug;
if ( 'multilingual' !== $qa_stage ) { // Translated settings are a front-end matter.
	define( 'WP_ADMIN', true );
}
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
wp_set_current_user( 1 );

// "Called incorrectly" and "deprecated" messages point at core files, so they are collected separately.
foreach ( array( 'doing_it_wrong_run', 'deprecated_function_run', 'deprecated_hook_run', 'deprecated_argument_run' ) as $qa_hook ) {
	add_action(
		$qa_hook,
		static function ( $what, $detail = '' ) use ( $qa_hook ) {
			foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ) as $frame ) { // phpcs:ignore
				if ( isset( $frame['file'] ) && 0 === strpos( str_replace( '\\', '/', $frame['file'] ), $GLOBALS['qa_dir'] . '/' ) ) {
					$GLOBALS['qa_notices'][] = $qa_hook . ': ' . $what . ' ' . wp_strip_all_tags( (string) $detail );
					return;
				}
			}
		},
		10,
		2
	);
}

$GLOBALS['qa_info'] = array(
	'wp'  => get_bloginfo( 'version' ),
	'php' => PHP_VERSION,
);
if ( defined( 'WC_VERSION' ) ) {
	$GLOBALS['qa_info']['wc']   = WC_VERSION;
	$GLOBALS['qa_info']['hpos'] = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
}
if ( defined( 'POLYLANG_VERSION' ) ) {
	$GLOBALS['qa_info']['polylang'] = POLYLANG_VERSION;
}

$qa_plugin = $qa_slug . '/' . $qa_main;
switch ( $qa_stage ) {
	case 'dependencies':
		foreach ( $qa_options['dependencies'] as $qa_dependency ) {
			$qa_result = activate_plugin( $qa_dependency );
			check( 'dependency active: ' . $qa_dependency, ! is_wp_error( $qa_result ) );
		}
		break;

	case 'snapshot':
		file_put_contents( '/qa/out/stored.json', json_encode( qa_stored() ) );
		break;

	case 'languages':
		require __DIR__ . '/polylang-helpers.php';
		ml_setup_polylang();
		break;

	case 'load-without-dependencies':
		// The other plugin was removed or broke: this one must not take the site down.
		include_once $GLOBALS['qa_dir'] . '/' . $qa_main;
		foreach ( array( 'plugins_loaded', 'init', 'admin_menu', 'admin_init', 'rest_api_init' ) as $qa_hook ) {
			do_action( $qa_hook, 'rest_api_init' === $qa_hook ? rest_get_server() : '' );
		}
		check( 'loads without its dependencies', true );
		break;

	case 'plugin-check':
		require __DIR__ . '/plugin-check.php';
		break;

	case 'multilingual':
		if ( $qa_options['polylang'] ) {
			require __DIR__ . '/polylang-helpers.php';
		}
		foreach ( $qa_options['tests'] as $qa_test ) {
			require $GLOBALS['qa_dir'] . '/' . $qa_test;
		}
		break;

	case 'activate':
		if ( class_exists( 'WooCommerce' ) ) {
			update_option( 'woocommerce_custom_orders_table_data_sync_enabled', 'no' );
			update_option( 'woocommerce_custom_orders_table_enabled', $qa_options['hpos'] ? 'yes' : 'no' );
		}
		ob_start();
		$qa_result = activate_plugin( $qa_plugin );
		$qa_output = ob_get_clean();
		check( 'activates' . ( is_wp_error( $qa_result ) ? ': ' . $qa_result->get_error_message() : '' ), ! is_wp_error( $qa_result ) );
		check( 'prints nothing on activation', '' === $qa_output );
		break;

	case 'tests':
		if ( class_exists( 'WooCommerce' ) ) {
			check( 'order storage is the one asked for', $GLOBALS['qa_info']['hpos'] === $qa_options['hpos'] );
		}
		check( 'plugin is active', is_plugin_active( $qa_plugin ) );
		// WooCommerce would send a new shop to its setup wizard and stop the test.
		add_filter( 'woocommerce_prevent_automatic_wizard_redirect', '__return_true' );
		add_filter( 'woocommerce_prevent_admin_access', '__return_false' );
		delete_transient( '_wc_activation_redirect' );
		add_filter(
			'wp_redirect',
			static function ( $location ) {
				$GLOBALS['qa_notices'][] = 'redirect to ' . $location . ' from ' . wp_debug_backtrace_summary( null, 3 );
				return $location;
			}
		);
		do_action( 'admin_init' );
		foreach ( $qa_options['tests'] as $qa_test ) {
			require $GLOBALS['qa_dir'] . '/' . $qa_test;
		}
		break;

	case 'uninstall':
		deactivate_plugins( $qa_plugin );
		check( 'deactivates', ! is_plugin_active( $qa_plugin ) );
		uninstall_plugin( $qa_plugin );
		check( 'uninstall routine runs', true );
		$qa_left = qa_left();
		if ( $qa_left ) {
			$GLOBALS['qa_notes'][] = 'kept after a normal uninstall: ' . implode( ', ', $qa_left );
		}
		break;

	case 'clean-uninstall':
		require $GLOBALS['qa_dir'] . '/tests/uninstall.php';
		uninstall_plugin( $qa_plugin );
		$qa_left = qa_left();
		check( 'nothing left after "delete all data"' . ( $qa_left ? ': ' . implode( ', ', $qa_left ) : '' ), ! $qa_left );
		break;
}
$GLOBALS['qa_done'] = true;
