<?php
/**
 * Runs on a site with English and Persian: once with a stand-in for WPML's hooks, once with the real Polylang.
 *
 * Helpers: ml_switch(), ml_translate_text(), ml_translate_post().
 *
 * @package __NS__
 */

use __NS__\Settings;
use __NS__\Support\Language;

update_option( Settings::OPTION, array( 'message' => 'Hello' ) );
ml_translate_text( 'message', 'Hello', 'سلام', 'fa' );
$original_id   = wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Terms',
	)
);
$translated_id = ml_translate_post( $original_id, 'fa' );

ml_switch( 'en' );
check( 'languages: English is current', 'en' === Language::current() );
check( 'languages: setting in English', 'Hello' === Settings::get( 'message' ) );
check( 'languages: page ID in English', Language::object_id( $original_id, 'page' ) === $original_id );

ml_switch( 'fa' );
check( 'languages: Persian is current', 'fa' === Language::current() );
check( 'languages: setting in Persian', 'سلام' === Settings::get( 'message' ) );
check( 'languages: page ID in Persian', Language::object_id( $original_id, 'page' ) === $translated_id );
check( 'languages: original when there is no translation', 999999 === Language::object_id( 999999, 'page' ) );
