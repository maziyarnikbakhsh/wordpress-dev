<?php
/**
 * Theme settings: registration, saving, the panel and the getter.
 *
 * @package mytheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * All settings by option name.
 *
 * @return array
 */
function mytheme_settings_fields() {
	$fields = array();
	foreach ( mytheme_settings_config() as $section ) {
		foreach ( $section['cards'] as $card ) {
			foreach ( $card['fields'] as $key => $field ) {
				$fields[ 'mytheme_' . $key ] = $field;
			}
		}
	}
	return $fields;
}

/**
 * Read a setting in a template. Escape the result when printing.
 *
 * @param string $key Setting key without prefix.
 * @return mixed
 */
function mytheme_option( $key ) {
	// Registered settings return their own default.
	return get_option( 'mytheme_' . $key );
}

add_action( 'init', 'mytheme_register_settings', 20 );
/**
 * Register every setting for the panel and REST. Secrets stay out of REST.
 */
function mytheme_register_settings() {
	foreach ( mytheme_settings_fields() as $name => $field ) {
		$secret = 'secret' === $field['type'];
		$schema = mytheme_schema( $field );
		register_setting(
			'mytheme_settings',
			$name,
			array(
				'type'              => $schema['type'],
				'label'             => $field['label'],
				'description'       => $schema['description'],
				'default'           => mytheme_default( $field ),
				'show_in_rest'      => $secret ? false : array( 'schema' => $schema ),
				'sanitize_callback' => static function ( $value ) use ( $field, $name, $secret ) {
					if ( ! $secret ) {
						return mytheme_sanitize( $value, $field );
					}
					$value = is_string( $value ) ? sanitize_text_field( $value ) : '';
					if ( '-' === $value ) {
						return '';
					}
					return '' === $value ? (string) get_option( $name, '' ) : $value;
				},
			)
		);
	}
}

// Late: core adds every registered setting to the list at priority 10.
add_filter( 'allowed_options', 'mytheme_limit_saving', 99 );
/**
 * Let options.php save only settings that changed and are valid.
 *
 * It otherwise writes every setting, which would undo REST edits made while the panel was open,
 * and would empty the settings PHP cut off when a form exceeds max_input_vars.
 * This only shortens the list; options.php checks the nonce and the capability.
 *
 * @param array $allowed Option names by group.
 * @return array
 */
function mytheme_limit_saving( $allowed ) {
	static $done = null;
	// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- See above.
	if ( ! isset( $_POST['option_page'], $_POST['action'] ) || 'mytheme_settings' !== $_POST['option_page'] || 'update' !== $_POST['action'] ) {
		return $allowed;
	}
	if ( null === $done ) {
		$done = array();
		if ( ! isset( $_POST['mytheme_orig'], $_POST['mytheme_end'] ) ) {
			add_settings_error( 'mytheme_settings', 'mytheme_cut', __( 'Nothing was saved: the server cut the form short. Raise max_input_vars in PHP and try again.', 'mytheme-domain' ) );
		} else {
			$fields  = mytheme_settings_fields();
			$changes = mytheme_changes( $fields, wp_unslash( array_intersect_key( $_POST, $fields ) ), wp_unslash( $_POST['mytheme_orig'] ), wp_unslash( $_POST['mytheme_touched'] ?? '' ) );
			$done    = array_keys( $changes['changed'] );
			if ( $changes['invalid'] ) {
				/* translators: %s: list of setting names */
				add_settings_error( 'mytheme_settings', 'mytheme_invalid', sprintf( __( 'Not saved because the value is not valid: %s. Other changes were saved.', 'mytheme-domain' ), implode( ', ', $changes['invalid'] ) ) );
			}
		}
	}
	// phpcs:enable
	$allowed['mytheme_settings'] = $done;
	return $allowed;
}

add_action( 'updated_option', 'mytheme_purge_after_save' );
add_action( 'added_option', 'mytheme_purge_after_save' );
/**
 * Purge the page cache once when any setting changed, from the panel, REST or an import.
 *
 * @param string $name Option name.
 */
function mytheme_purge_after_save( $name ) {
	static $planned = false;
	if ( ! $planned && str_starts_with( $name, 'mytheme_' ) && isset( mytheme_settings_fields()[ $name ] ) ) {
		$planned = true;
		add_action(
			'shutdown',
			static function () {
				do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache API.
			},
			1
		);
	}
}

add_filter( 'wp_theme_json_data_theme', 'mytheme_palette' );
/**
 * Put colour settings with a "palette" slug into the theme.json palette, for the site and the editor.
 *
 * @param WP_Theme_JSON_Data $theme_json Theme data.
 * @return WP_Theme_JSON_Data
 */
function mytheme_palette( $theme_json ) {
	if ( ! did_action( 'init' ) ) {
		return $theme_json;
	}
	$colors = array();
	foreach ( mytheme_settings_fields() as $name => $field ) {
		if ( 'color' === $field['type'] && isset( $field['palette'] ) ) {
			$colors[ $field['palette'] ] = mytheme_sanitize( get_option( $name ), $field );
		}
	}
	$data    = $theme_json->get_data();
	$palette = $data['settings']['color']['palette'] ?? array();
	$palette = $palette['theme'] ?? $palette;
	if ( ! $colors || ! $palette ) {
		return $theme_json;
	}
	foreach ( $palette as $index => $entry ) {
		if ( isset( $colors[ $entry['slug'] ] ) ) {
			$palette[ $index ]['color'] = $colors[ $entry['slug'] ];
		}
	}
	return $theme_json->update_with(
		array(
			'version'  => $data['version'],
			'settings' => array( 'color' => array( 'palette' => $palette ) ),
		)
	);
}

add_action( 'admin_menu', 'mytheme_add_settings_page' );
/**
 * Add Appearance > Theme settings. Its files load on this screen only.
 */
function mytheme_add_settings_page() {
	$hook = add_theme_page( __( 'Theme settings', 'mytheme-domain' ), __( 'Theme settings', 'mytheme-domain' ), 'manage_options', 'mytheme-settings', 'mytheme_render_settings' );
	add_action(
		'admin_enqueue_scripts',
		static function ( $current ) use ( $hook ) {
			if ( $current === $hook ) {
				mytheme_enqueue_kit();
			}
		}
	);
}

/**
 * Print one sidebar item.
 *
 * @param string $id    Section ID.
 * @param string $icon  Icon name.
 * @param string $label Label.
 */
function mytheme_nav_item( $id, $icon, $label ) {
	echo '<button type="button" class="wpui-sidenav__item" aria-controls="' . esc_attr( $id ) . '">';
	mytheme_icon( $icon );
	echo '<span>' . esc_html( $label ) . '</span></button>';
}

/**
 * Print the heading of a section or card.
 *
 * @param string $title Title.
 * @param string $help  Help text.
 * @param string $type  "page" or "card".
 */
function mytheme_head( $title, $help = '', $type = 'card' ) {
	$tag = 'page' === $type ? 'h2' : 'h3';
	echo 'page' === $type ? '<div class="wpui-page-head"><div class="wpui-page-head__text">' : '<div class="wpui-card__head"><div>';
	echo '<' . esc_html( $tag ) . '>' . esc_html( $title ) . '</' . esc_html( $tag ) . '>';
	if ( $help ) {
		echo '<p>' . esc_html( $help ) . '</p>';
	}
	echo '</div></div>';
}

/**
 * Print the panel.
 */
function mytheme_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$theme    = wp_get_theme( get_template() );
	$sections = array_filter(
		mytheme_settings_config(),
		static function ( $section ) {
			return (bool) array_filter( array_column( $section['cards'], 'fields' ) );
		}
	);
	$groups   = array(
		'site'      => __( 'Site-wide', 'mytheme-domain' ),
		'templates' => __( 'Template texts', 'mytheme-domain' ),
		'system'    => __( 'System', 'mytheme-domain' ),
	);
	$initials = '';
	foreach ( array_slice( (array) preg_split( '/[\s-]+/u', $theme->get( 'Name' ) ), 0, 2 ) as $word ) {
		$initials .= mb_strtoupper( mb_substr( (string) $word, 0, 1 ) );
	}
	?>
<div class="wrap wpui-wrap">
<hr class="wp-header-end">
<div class="wpui wpui-theme" data-scheme="light">
	<?php mytheme_settings_messages(); ?>
<header class="wpui-appbar">
	<div class="wpui-brand"><span class="wpui-brand__logo" aria-hidden="true"><?php echo esc_html( $initials ); ?></span><div class="wpui-brand__text">
		<h1 class="wpui-brand__name"><span><?php echo esc_html( $theme->get( 'Name' ) ); ?></span> <span class="wpui-badge wpui-badge--primary wpui-badge--plain wpui-version">v<?php echo esc_html( $theme->get( 'Version' ) ); ?></span></h1>
		<?php if ( $theme->get( 'Author' ) ) : ?>
		<p class="wpui-brand__by"><span><?php esc_html_e( 'by', 'mytheme-domain' ); ?></span> <a href="<?php echo esc_url( $theme->get( 'AuthorURI' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_strip_all_tags( $theme->get( 'Author' ) ) ); ?></a></p>
		<?php endif; ?>
	</div></div>
	<div class="wpui-appbar__actions"><a class="wpui-btn wpui-btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View site', 'mytheme-domain' ); ?></a>
	<button type="button" class="wpui-btn wpui-btn--icon" data-wpui-scheme-toggle aria-pressed="false" aria-label="<?php esc_attr_e( 'Dark mode', 'mytheme-domain' ); ?>"><?php mytheme_icon( 'moon' ); ?></button></div>
</header>
<div class="wpui-app">
<aside class="wpui-sidebar">
	<div class="wpui-find" data-wpui-ignore-dirty><label class="wpui-sr-only" for="mytheme-find"><?php esc_html_e( 'Find a setting', 'mytheme-domain' ); ?></label><input class="wpui-input" type="search" id="mytheme-find" autocomplete="off" placeholder="<?php esc_attr_e( 'Find a setting', 'mytheme-domain' ); ?>"><ul class="wpui-find__list" hidden></ul></div>
	<nav class="wpui-sidenav" data-wpui-tabs data-wpui-hash aria-label="<?php esc_attr_e( 'Theme settings', 'mytheme-domain' ); ?>">
	<?php
	mytheme_nav_item( 'overview', 'overview', __( 'Overview', 'mytheme-domain' ) );
	foreach ( $groups as $group => $label ) {
		$items = array_filter(
			$sections,
			static function ( $section ) use ( $group ) {
				return $group === $section['group'];
			}
		);
		if ( $items || 'system' === $group ) {
			echo '<div class="wpui-sidenav__group">' . esc_html( $label ) . '</div>';
		}
		foreach ( $items as $id => $section ) {
			mytheme_nav_item( $id, $section['icon'] ?? $id, $section['label'] );
		}
	}
	mytheme_nav_item( 'tools', 'tools', __( 'Import and export', 'mytheme-domain' ) );
	?>
	</nav>
</aside>
<div class="wpui-app__content">
	<?php mytheme_render_overview( $sections ); ?>
<form id="mytheme-settings" action="options.php" method="post" data-wpui-dirty>
	<?php
	settings_fields( 'mytheme_settings' );
	$hashes = array();
	foreach ( mytheme_settings_fields() as $name => $field ) {
		// Not even a fingerprint of a secret reaches the browser.
		$hashes[ $name ] = mytheme_hash( 'secret' === $field['type'] ? '' : get_option( $name ), $field );
	}
	mytheme_form_guard( $hashes );
	foreach ( $sections as $id => $section ) {
		echo '<section class="wpui-tabpanel" id="' . esc_attr( $id ) . '" hidden>';
		mytheme_head( $section['label'], $section['help'] ?? '', 'page' );
		foreach ( $section['cards'] as $card ) {
			if ( ! $card['fields'] ) {
				continue;
			}
			echo '<section class="wpui-card">';
			mytheme_head( $card['label'], $card['help'] ?? '' );
			echo '<div class="wpui-card__body">';
			foreach ( $card['fields'] as $key => $field ) {
				mytheme_render_field( $field, get_option( 'mytheme_' . $key ), 'mytheme_' . $key, 'mytheme_' . $key, empty( $field['depends'] ) ? '' : 'mytheme_' . $field['depends'] );
			}
			if ( ! empty( $card['preview'] ) ) {
				mytheme_render_color_preview();
			}
			echo '</div></section>';
		}
		echo '</section>';
	}
	?>
	<div class="wpui-savebar" hidden><span class="wpui-savebar__text"><span><?php esc_html_e( 'Unsaved changes', 'mytheme-domain' ); ?></span></span><button type="reset" class="wpui-btn wpui-btn--ghost"><?php esc_html_e( 'Discard', 'mytheme-domain' ); ?></button><button type="submit" class="wpui-btn wpui-btn--primary"><?php esc_html_e( 'Save changes', 'mytheme-domain' ); ?></button></div>
	<?php mytheme_form_end(); ?>
</form>
	<?php mytheme_render_tools(); ?>
</div>
</div>
</div>
</div>
	<?php
}

/**
 * Print saved and error messages.
 */
function mytheme_settings_messages() {
	$errors = get_settings_errors();
	$failed = array_filter(
		$errors,
		static function ( $error ) {
			return 'error' === $error['type'];
		}
	);
	foreach ( $failed as $error ) {
		echo '<div class="wpui-notices"><div class="wpui-notice wpui-notice--error" role="alert"><p>' . esc_html( $error['message'] ) . '</p></div></div>';
	}
	if ( $errors && ! $failed ) {
		echo '<div data-wpui-toast="success" hidden>' . esc_html__( 'Settings saved.', 'mytheme-domain' ) . '</div>';
	}
}

/**
 * Print the overview: settings marked "setup" that are still empty, and where to edit what.
 *
 * @param array $sections Sections in use.
 */
function mytheme_render_overview( $sections ) {
	echo '<section class="wpui-tabpanel" id="overview">';
	mytheme_head( __( 'Overview', 'mytheme-domain' ), __( 'What is still missing, and where to change things.', 'mytheme-domain' ), 'page' );
	echo '<section class="wpui-card">';
	mytheme_head( __( 'Setup', 'mytheme-domain' ), __( 'Empty settings are simply not shown on the site.', 'mytheme-domain' ) );
	echo '<ul class="wpui-setup">';
	foreach ( $sections as $id => $section ) {
		foreach ( $section['cards'] as $card ) {
			foreach ( $card['fields'] as $key => $field ) {
				if ( empty( $field['setup'] ) ) {
					continue;
				}
				$done = (bool) get_option( 'mytheme_' . $key );
				printf(
					'<li><span class="wpui-badge wpui-badge--%1$s">%2$s</span><span>%3$s</span><a class="wpui-btn wpui-btn--sm wpui-btn--ghost" href="#%4$s" data-goto aria-label="%5$s">%6$s</a></li>',
					$done ? 'success' : 'warning',
					$done ? esc_html__( 'Done', 'mytheme-domain' ) : esc_html__( 'Needed', 'mytheme-domain' ),
					esc_html( $field['label'] ),
					esc_attr( $id ),
					/* translators: %s: setting name */
					esc_attr( sprintf( __( 'Open: %s', 'mytheme-domain' ), $field['label'] ) ),
					esc_html__( 'Open', 'mytheme-domain' )
				);
			}
		}
	}
	echo '</ul></section><section class="wpui-card">';
	mytheme_head( __( 'Where do I edit it?', 'mytheme-domain' ) );
	echo '<div class="wpui-card__body"><dl class="wpui-where">';
	$where = array(
		__( 'Text on a page', 'mytheme-domain' )  => __( 'Pages > open the page > its sections', 'mytheme-domain' ),
		__( 'Text of an article or product', 'mytheme-domain' ) => __( 'The article or product itself', 'mytheme-domain' ),
		__( 'Name or description of a category', 'mytheme-domain' ) => __( 'The category itself', 'mytheme-domain' ),
		__( 'Menu links', 'mytheme-domain' )      => __( 'Appearance > Menus', 'mytheme-domain' ),
		__( 'Everything else', 'mytheme-domain' ) => __( 'This panel', 'mytheme-domain' ),
	);
	foreach ( $where as $what => $place ) {
		echo '<dt>' . esc_html( $what ) . '</dt><dd>' . esc_html( $place ) . '</dd>';
	}
	echo '</dl></div></section></section>';
}

/**
 * Print the live colour preview with contrast badges.
 */
function mytheme_render_color_preview() {
	$badges = array(
		'text'    => __( 'Text', 'mytheme-domain' ),
		'heading' => __( 'Heading', 'mytheme-domain' ),
		'button'  => __( 'Button', 'mytheme-domain' ),
	);
	echo '<div class="wpui-field"><div class="wpui-swatch-preview" aria-hidden="true"><div class="wpui-swatch-preview__bar"><span>' . esc_html( get_bloginfo( 'name' ) ) . '</span><span>' . esc_html__( 'Menu', 'mytheme-domain' ) . '</span></div>';
	echo '<div class="wpui-swatch-preview__body"><strong>' . esc_html__( 'A heading on your site', 'mytheme-domain' ) . '</strong><p>' . esc_html__( 'This is how body text looks on your background.', 'mytheme-domain' ) . '</p><span class="wpui-swatch-preview__btn">' . esc_html__( 'Contact us', 'mytheme-domain' ) . '</span></div></div><div class="wpui-contrast">';
	foreach ( $badges as $key => $label ) {
		echo '<span class="wpui-badge" data-contrast="' . esc_attr( $key ) . '"><span>' . esc_html( $label ) . '</span>&nbsp;<b dir="ltr"></b></span>';
	}
	echo '</div></div>';
}
