<?php
/**
 * Runs inside a real WordPress started by check_plugin.mjs. Add a test for every behaviour that must not break.
 *
 * Use check( name, condition ): it records one result; no test framework is needed.
 *
 * @package __NS__
 */

use __NS__\Installer;
use __NS__\Settings;
//#if table
use __NS__\Entries;
//#endif

check( 'schema version stored', Installer::DB_VERSION === (int) get_option( Installer::OPTION ) );

$clean = Settings::sanitize(
	array(
		'enabled' => '1',
		'message' => '<script>alert(1)</script>Hi',
		'unknown' => 'x',
	)
);
check( 'settings: tags removed', 'Hi' === $clean['message'] );
check( 'settings: unknown keys dropped', ! isset( $clean['unknown'] ) );
check( 'settings: non-array input gives defaults', false === Settings::sanitize( 'x' )['enabled'] );
//#if rest

wp_set_current_user( 0 );
$request = new WP_REST_Request( 'GET', '/__SLUG__/v1/status' );
check( 'REST: visitor refused', 401 === rest_do_request( $request )->get_status() );
$subscriber = wp_insert_user(
	array(
		'user_login' => '__PREFIX___sub',
		'user_pass'  => wp_generate_password(),
		'role'       => 'subscriber',
	)
);
wp_set_current_user( $subscriber );
check( 'REST: subscriber refused', 403 === rest_do_request( $request )->get_status() );
wp_set_current_user( 1 );
check( 'REST: administrator allowed', 200 === rest_do_request( $request )->get_status() );
//#endif
//#if table

$entry_id = Entries::add( 'person@example.com', "O'Reilly" );
check( 'table: row saved unchanged', "O'Reilly" === ( Entries::for_email( 'person@example.com', 1 )[0]['content'] ?? null ) );
//#if !privacy
check( 'table: rows deleted by email', 1 === Entries::delete_for_email( 'person@example.com', 10 ) );
//#endif
//#endif
//#if privacy

$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
$exported  = call_user_func( $exporters['__SLUG__']['callback'], 'person@example.com', 1 );
check( 'privacy: data exported', 1 === count( $exported['data'] ) && $exported['done'] );
$erasers = apply_filters( 'wp_privacy_personal_data_erasers', array() );
$erased  = call_user_func( $erasers['__SLUG__']['callback'], 'person@example.com', 1 );
check( 'privacy: data erased', $erased['items_removed'] && array() === Entries::for_email( 'person@example.com', 1 ) );
//#endif
