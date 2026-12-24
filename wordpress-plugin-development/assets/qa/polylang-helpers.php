<?php
/**
 * Plugin Name: Polylang test helpers (tests only)
 *
 * The same helpers as wpml-simulator.php, on top of the real, free Polylang plugin. Never ship this file.
 *
 * @package WP_Plugin_QA
 */

function ml_setup_polylang() {
	foreach ( array( array( 'English', 'en', 'en_US', 0, 'us' ), array( 'فارسی', 'fa', 'fa_IR', 1, 'ir' ) ) as $order => $language ) {
		$args = array(
			'name'       => $language[0],
			'slug'       => $language[1],
			'locale'     => $language[2],
			'rtl'        => $language[3],
			'flag'       => $language[4],
			'term_group' => $order,
		);
		$model  = PLL()->model;
		$result = isset( $model->languages ) && method_exists( $model->languages, 'add' ) ? $model->languages->add( $args ) : $model->add_language( $args );
		check( 'Polylang language added: ' . $language[1], ! is_wp_error( $result ) );
	}
}

function ml_switch( $language ) {
	PLL()->curlang = PLL()->model->get_language( $language );
	// Texts are normally loaded once per page view, for one language.
	$mo = new PLL_MO();
	$mo->import_from_db( PLL()->curlang );
	$GLOBALS['l10n']['pll_string'] = $mo;
}

function ml_translate_text( $name, $original, $translation, $language ) {
	$object = PLL()->model->get_language( $language );
	$mo     = new PLL_MO();
	$mo->import_from_db( $object );
	$mo->add_entry( $mo->make_entry( $original, $translation ) );
	$mo->export_to_db( $object );
}

function ml_translate_post( $id, $language ) {
	$post = get_post( $id, ARRAY_A );
	unset( $post['ID'], $post['guid'], $post['post_name'] );
	$new = wp_insert_post( wp_slash( $post ) );
	pll_set_post_language( $id, 'en' );
	pll_set_post_language( $new, $language );
	pll_save_post_translations( array( 'en' => $id, $language => $new ) );
	return $new;
}
