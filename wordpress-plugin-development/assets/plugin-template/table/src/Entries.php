<?php
/**
 * The plugin's own table, and the only place with SQL.
 *
 * @package __NS__
 */

namespace __NS__;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- A table of our own; there is no WordPress API for it.

/**
 * Entries: one row per submitted text.
 */
final class Entries {

	/**
	 * Full table name on the current site.
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . '__PREFIX___entries';
	}

	/**
	 * Creates or updates the table.
	 */
	public static function create_table(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		// The two spaces after PRIMARY KEY and one field per line are what dbDelta() needs.
		dbDelta(
			"CREATE TABLE $table (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				email varchar(190) NOT NULL DEFAULT '',
				content text NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY email (email)
			) $charset;"
		);
	}

	/**
	 * Adds a row.
	 *
	 * @param string $email   Person's email address.
	 * @param string $content Text, already validated.
	 * @return int New ID, 0 on failure.
	 */
	public static function add( string $email, string $content ): int {
		global $wpdb;
		$done = $wpdb->insert(
			self::table(),
			array(
				'email'      => $email,
				'content'    => $content,
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s' )
		);
		return $done ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Rows of one person, oldest first.
	 *
	 * @param string $email    Email address.
	 * @param int    $page     Page, from 1.
	 * @param int    $per_page Rows per page.
	 * @return array<int, array{id: string, email: string, content: string, created_at: string}>
	 */
	public static function for_email( string $email, int $page, int $per_page = 100 ): array {
		global $wpdb;
		return (array) $wpdb->get_results(
			$wpdb->prepare( 'SELECT id, email, content, created_at FROM %i WHERE email = %s ORDER BY id LIMIT %d OFFSET %d', self::table(), $email, $per_page, max( 0, $page - 1 ) * $per_page ),
			ARRAY_A
		);
	}

	/**
	 * Deletes rows of one person.
	 *
	 * @param string $email Email address.
	 * @param int    $limit Most rows to delete in one go.
	 * @return int Rows deleted.
	 */
	public static function delete_for_email( string $email, int $limit ): int {
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE email = %s ORDER BY id LIMIT %d', self::table(), $email, $limit ) );
		$deleted = 0;
		foreach ( $ids as $id ) {
			$deleted += (int) $wpdb->delete( self::table(), array( 'id' => (int) $id ), array( '%d' ) );
		}
		return $deleted;
	}
}
