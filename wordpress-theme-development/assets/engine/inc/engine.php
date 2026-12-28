<?php
/**
 * Loads the settings and page field engine. Require this file from functions.php.
 *
 * Edit config-settings.php and config-pages.php; the other files are the same in every theme.
 *
 * @package mytheme
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'config-settings', 'config-pages', 'fields', 'controls', 'settings', 'settings-transfer', 'page-fields' ) as $mytheme_file ) {
	require __DIR__ . "/$mytheme_file.php";
}
unset( $mytheme_file );
