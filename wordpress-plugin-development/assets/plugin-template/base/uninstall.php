<?php
/**
 * Runs when the plugin is deleted. Data is removed only if the owner turned that on in the settings.
 *
 * @package __NS__
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

//#if smartwp
require_once __DIR__ . '/lib/update-client/loader.php';
smartwp_uc_uninstall( '__SLUG__' );

//#endif
( static function () {
	$delete_site_data = static function () {
		wp_unschedule_hook( '__PREFIX___daily' );

		$settings = get_option( '__PREFIX___settings' );
		if ( ! is_array( $settings ) || empty( $settings['delete_data'] ) ) {
			return;
		}
//#if table
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The plugin's own table.
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . '__PREFIX___entries' ) );
//#endif
		delete_option( '__PREFIX___settings' );
		delete_option( '__PREFIX___db_version' );
	};

	if ( ! is_multisite() ) {
		$delete_site_data();
		return;
	}
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $site_id ) {
		switch_to_blog( $site_id );
		$delete_site_data();
		restore_current_blog();
	}
} )();
