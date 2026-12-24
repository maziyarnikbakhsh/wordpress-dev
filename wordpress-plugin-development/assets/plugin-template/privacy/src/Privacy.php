<?php
/**
 * Personal data: export, erasure and the suggested privacy policy text (Tools > Export / Erase Personal Data).
 *
 * @package __NS__
 */

namespace __NS__;

defined( 'ABSPATH' ) || exit;

/**
 * Connects the entries to WordPress's privacy tools.
 */
final class Privacy {

	const PER_PAGE = 100;

	/**
	 * Adds the hooks.
	 */
	public static function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'add_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'add_eraser' ) );
		add_action( 'admin_init', array( self::class, 'policy_text' ) );
	}

	/**
	 * Registers the exporter.
	 *
	 * @param array<string, mixed> $exporters Registered exporters.
	 * @return array<string, mixed>
	 */
	public static function add_exporter( array $exporters ): array {
		$exporters['__SLUG__'] = array(
			'exporter_friendly_name' => '__NAME__',
			'callback'               => array( self::class, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Registers the eraser.
	 *
	 * @param array<string, mixed> $erasers Registered erasers.
	 * @return array<string, mixed>
	 */
	public static function add_eraser( array $erasers ): array {
		$erasers['__SLUG__'] = array(
			'eraser_friendly_name' => '__NAME__',
			'callback'             => array( self::class, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * One page of a person's data.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page, from 1.
	 * @return array{data: array<int, array<string, mixed>>, done: bool}
	 */
	public static function export( $email, $page = 1 ): array {
		$rows = Entries::for_email( (string) $email, (int) $page, self::PER_PAGE );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				'group_id'    => '__SLUG__',
				'group_label' => __( 'Entries', '__SLUG__' ),
				'item_id'     => '__SLUG__-' . $row['id'],
				'data'        => array(
					array(
						'name'  => __( 'Date', '__SLUG__' ),
						'value' => $row['created_at'],
					),
					array(
						'name'  => __( 'Text', '__SLUG__' ),
						'value' => $row['content'],
					),
				),
			);
		}
		return array(
			'data' => $data,
			'done' => count( $rows ) < self::PER_PAGE,
		);
	}

	/**
	 * Erases one batch of a person's data.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Batch number; not used, erased rows are gone from the next batch.
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public static function erase( $email, $page = 1 ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$deleted = Entries::delete_for_email( (string) $email, self::PER_PAGE );
		return array(
			'items_removed'  => $deleted > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => $deleted < self::PER_PAGE,
		);
	}

	/**
	 * Suggests a text for the privacy policy page.
	 */
	public static function policy_text(): void {
		wp_add_privacy_policy_content(
			'__NAME__',
			wp_kses_post( wpautop( __( 'We store the email address and the text you send with the form, until you ask us to delete them.', '__SLUG__' ) ) )
		);
	}
}
