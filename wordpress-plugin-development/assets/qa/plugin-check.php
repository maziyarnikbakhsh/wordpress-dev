<?php
/**
 * Stage "plugin-check": runs the official Plugin Check in this site and records its errors. Never ship this file.
 *
 * It uses the plugin's own classes instead of WP-CLI, which needs a terminal.
 *
 * @package WP_Plugin_QA
 */

use WordPress\Plugin_Check\Checker\Check_Context;
use WordPress\Plugin_Check\Checker\Check_Result;
use WordPress\Plugin_Check\Checker\Checks;
use WordPress\Plugin_Check\Checker\Default_Check_Repository;

$qa_context = new Check_Context( WP_PLUGIN_DIR . '/' . $qa_plugin );
$qa_all     = ( new Default_Check_Repository() )->get_checks( WordPress\Plugin_Check\Checker\Check_Repository::TYPE_STATIC )->to_map();
$qa_result  = ( new Checks() )->run_checks( $qa_context, $qa_all );
$qa_list    = static function ( array $by_file ): array {
	$lines = array();
	foreach ( $by_file as $file => $by_line ) {
		foreach ( $by_line as $line => $by_column ) {
			foreach ( $by_column as $messages ) {
				foreach ( $messages as $message ) {
					$lines[] = $file . ':' . $line . ' ' . wp_strip_all_tags( $message['message'] ) . ' (' . $message['code'] . ')';
				}
			}
		}
	}
	return $lines;
};
check( 'Plugin Check ran ' . count( $qa_all ) . ' checks', count( $qa_all ) > 5 );
foreach ( $qa_list( $qa_result->get_errors() ) as $qa_error ) {
	// Rules that only concern the WordPress.org directory do not fail a plugin with its own update server.
	$qa_directory_only = ! $qa_options['wporg'] && preg_match( '/readme|plugin_updater|update_uri|trademark|hidden_files|application_detected|no_license|license/i', $qa_error );
	if ( $qa_directory_only ) {
		$GLOBALS['qa_notes'][] = 'only for WordPress.org: ' . $qa_error;
	} else {
		check( $qa_error, false );
	}
}
$qa_warnings = $qa_list( $qa_result->get_warnings() );
if ( $qa_warnings ) {
	$GLOBALS['qa_notes'][] = count( $qa_warnings ) . ' warnings, the first: ' . implode( ' | ', array_slice( $qa_warnings, 0, 4 ) );
}
