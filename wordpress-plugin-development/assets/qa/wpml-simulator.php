<?php
/**
 * Plugin Name: WPML simulator (tests only)
 *
 * Answers the WPML hooks a plugin normally uses, so tests can run without WPML. It follows the documented hook
 * signatures; it is not WPML. A pass here means "correct calls", not "tested with WPML". Never ship this file.
 *
 * Tests use these helpers, which work the same with Polylang (see polylang-helpers.php):
 *   ml_switch( 'fa' ); ml_translate_text( $name, $original, $translation, 'fa' ); ml_translate_post( $id, 'fa' );
 *
 * @package WP_Plugin_QA
 */

$GLOBALS['ml'] = array(
	'language' => 'en',
	'stack'    => array(),
	'strings'  => array(), // Registered: "domain|name" => original.
	'texts'    => array(), // Translations by language and original text.
	'objects'  => array(), // "id" => array( language => id ).
);

function ml_switch( $language ) {
	$GLOBALS['ml']['language'] = $language;
}

function ml_translate_text( $name, $original, $translation, $language ) {
	$GLOBALS['ml']['texts'][ $language ][ $original ] = $translation;
}

function ml_translate_post( $id, $language ) {
	$post = get_post( $id, ARRAY_A );
	unset( $post['ID'], $post['guid'], $post['post_name'] );
	$new = wp_insert_post( wp_slash( $post ) );
	$GLOBALS['ml']['objects'][ $id ]  = array( 'en' => $id, $language => $new );
	$GLOBALS['ml']['objects'][ $new ] = $GLOBALS['ml']['objects'][ $id ];
	return $new;
}

add_filter( 'wpml_current_language', static fn() => $GLOBALS['ml']['language'] );
add_filter( 'wpml_default_language', static fn() => 'en' );
add_filter( 'wpml_active_languages', static fn() => array( 'en' => array( 'code' => 'en' ), 'fa' => array( 'code' => 'fa' ) ) );

add_filter(
	'wpml_object_id',
	static function ( $id, $type = 'post', $original_if_missing = false, $language = null ) {
		$found = $GLOBALS['ml']['objects'][ $id ][ $language ?? $GLOBALS['ml']['language'] ] ?? null;
		if ( null === $found && 'en' === ( $language ?? $GLOBALS['ml']['language'] ) ) {
			$found = $id;
		}
		return $found ?? ( $original_if_missing ? $id : null );
	},
	10,
	4
);

add_action(
	'wpml_register_single_string',
	static function ( $domain, $name, $value ) {
		$GLOBALS['ml']['strings'][ $domain . '|' . $name ] = $value;
	},
	10,
	3
);

add_filter(
	'wpml_translate_single_string',
	static function ( $value, $domain = '', $name = '', $language = null ) {
		if ( ! isset( $GLOBALS['ml']['strings'][ $domain . '|' . $name ] ) ) {
			return $value; // Like WPML: a text that was never registered has no translation.
		}
		return $GLOBALS['ml']['texts'][ $language ?? $GLOBALS['ml']['language'] ][ $value ] ?? $value;
	},
	10,
	4
);

add_action(
	'wpml_switch_language',
	static function ( $language = null ) {
		$GLOBALS['ml']['language'] = $language ?? 'en';
	}
);
add_action(
	'wpml_switch_language_for_email',
	static function ( $email ) {
		$GLOBALS['ml']['stack'][] = $GLOBALS['ml']['language'];
		$user                     = get_user_by( 'email', $email );
		if ( $user && get_user_meta( $user->ID, 'icl_admin_language', true ) ) {
			$GLOBALS['ml']['language'] = get_user_meta( $user->ID, 'icl_admin_language', true );
		}
	}
);
add_action(
	'wpml_restore_language_from_email',
	static function () {
		$GLOBALS['ml']['language'] = array_pop( $GLOBALS['ml']['stack'] ) ?? $GLOBALS['ml']['language'];
	}
);

// admin-texts of wpml-config.xml: translate those keys whenever the option is read on the front end.
add_action(
	'plugins_loaded',
	static function () {
		foreach ( glob( WP_PLUGIN_DIR . '/*/wpml-config.xml' ) as $file ) {
			$xml = simplexml_load_file( $file );
			if ( ! $xml || ! isset( $xml->{'admin-texts'} ) ) {
				continue;
			}
			foreach ( $xml->{'admin-texts'}->key as $key ) {
				add_filter( 'option_' . $key['name'], static fn( $value ) => ml_admin_texts( $value, $key ) );
			}
		}
	},
	0
);

function ml_admin_texts( $value, $key ) {
	if ( is_string( $value ) ) {
		return $GLOBALS['ml']['texts'][ $GLOBALS['ml']['language'] ][ $value ] ?? $value;
	}
	if ( is_array( $value ) ) {
		foreach ( $key->key as $child ) {
			$pattern = '/^' . str_replace( '\*', '.*', preg_quote( (string) $child['name'], '/' ) ) . '$/';
			foreach ( preg_grep( $pattern, array_map( 'strval', array_keys( $value ) ) ) as $name ) {
				$value[ $name ] = ml_admin_texts( $value[ $name ], $child );
			}
		}
	}
	return $value;
}
