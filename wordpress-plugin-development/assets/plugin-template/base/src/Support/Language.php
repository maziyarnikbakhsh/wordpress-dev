<?php
/**
 * The only place that talks to WPML or Polylang. Without either, every method returns its input.
 *
 * @package __NS__
 */

namespace __NS__\Support;

defined( 'ABSPATH' ) || exit;

/**
 * WPML hooks are filters, so calling them without WPML is safe. Polylang answers most of them too; where it
 * does not, its own functions are used.
 */
final class Language {

	/**
	 * Current language code ("fa"), or an empty string on a site with one language.
	 */
	public static function current(): string {
		if ( function_exists( 'pll_current_language' ) ) {
			return (string) pll_current_language();
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.
		$code = apply_filters( 'wpml_current_language', null );
		return is_string( $code ) && 'all' !== $code ? $code : '';
	}

	/**
	 * ID of a post or term in a language. Falls back to the given ID when there is no translation.
	 *
	 * @param int         $id       Object ID.
	 * @param string      $type     Post type or taxonomy name.
	 * @param string|null $language Language code; null for the current one.
	 */
	public static function object_id( int $id, string $type, ?string $language = null ): int {
		if ( function_exists( 'pll_get_post' ) && function_exists( 'pll_get_term' ) ) {
			$found = taxonomy_exists( $type ) ? pll_get_term( $id, $language ?? '' ) : pll_get_post( $id, $language ?? '' );
			return $found ? (int) $found : $id;
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.
		return (int) apply_filters( 'wpml_object_id', $id, $type, true, $language );
	}

	/**
	 * Registers a text the site owner typed, so it can be translated. Call it when the text is saved.
	 *
	 * Texts inside an option listed in wpml-config.xml need neither this nor translate().
	 *
	 * @param string $name  Stable name, unique in this plugin.
	 * @param string $value The text.
	 */
	public static function register_text( string $name, string $value ): void {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.
		do_action( 'wpml_register_single_string', '__SLUG__', $name, $value );
	}

	/**
	 * Translation of a registered text.
	 *
	 * @param string      $name     Name used in register_text().
	 * @param string      $value    The original text, returned when there is no translation.
	 * @param string|null $language Language code; null for the current one.
	 */
	public static function translate( string $name, string $value, ?string $language = null ): string {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.
		return (string) apply_filters( 'wpml_translate_single_string', $value, '__SLUG__', $name, $language );
	}
}
