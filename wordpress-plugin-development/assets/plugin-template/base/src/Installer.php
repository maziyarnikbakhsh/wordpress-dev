<?php
/**
 * Activation, deactivation and data upgrades.
 *
 * @package __NS__
 */

namespace __NS__;

defined( 'ABSPATH' ) || exit;

/**
 * Upgrades run by comparing a stored number, because activation does not run on updates.
 */
final class Installer {

	/** Raise by one for every change of stored data, and add the step to upgrade(). */
	const DB_VERSION = 1;

	const OPTION = '__PREFIX___db_version';

	/**
	 * Runs on activation, once per site, also when activated for a whole network.
	 *
	 * @param bool $network_wide Whether it was activated for the network.
	 */
	public static function activate( $network_wide = false ): void {
		if ( ! is_multisite() || ! $network_wide ) {
			self::maybe_upgrade();
			return;
		}
		foreach ( get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		) as $site_id ) {
			switch_to_blog( $site_id );
			self::maybe_upgrade();
			restore_current_blog();
		}
	}

	/**
	 * Stops background work. Data stays: only uninstall may remove it.
	 */
	public static function deactivate(): void {
		wp_unschedule_hook( '__PREFIX___daily' );
	}

	/**
	 * Brings the stored data to DB_VERSION. Also covers new sites of a network.
	 */
	public static function maybe_upgrade(): void {
		$from = (int) get_option( self::OPTION, 0 );
		if ( $from >= self::DB_VERSION ) {
			return;
		}
//#if table
		Entries::create_table();
//#endif
		update_option( self::OPTION, self::DB_VERSION, true );
	}
}
