<?php
/**
 * REST routes under /wp-json/__SLUG__/v1.
 *
 * @package __NS__
 */

namespace __NS__;

defined( 'ABSPATH' ) || exit;

/**
 * Every route has its own permission_callback and an args schema.
 */
final class Rest {

	/**
	 * Adds the hooks.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * Registers the routes.
	 */
	public static function routes(): void {
		register_rest_route(
			'__SLUG__/v1',
			'/status',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'status' ),
				'permission_callback' => static fn(): bool => current_user_can( Settings::CAPABILITY ),
			)
		);
	}

	/**
	 * Plugin version and state.
	 */
	public static function status(): \WP_REST_Response {
		return new \WP_REST_Response(
			array(
				'version' => VERSION,
				'enabled' => (bool) Settings::get( 'enabled' ),
			)
		);
	}
}
