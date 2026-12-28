<?php
/**
 * Page texts: registered meta, the edit screen and safe saving.
 *
 * @package mytheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fields of one layout by meta key, the section switches included.
 *
 * @param string $layout Layout key from mytheme_page_layouts().
 * @return array
 */
function mytheme_layout_fields( $layout ) {
	$fields = array();
	foreach ( mytheme_page_layouts()[ $layout ]['sections'] ?? array() as $section => $config ) {
		if ( ! empty( $config['switch'] ) ) {
			$fields[ "mytheme_{$section}_on" ] = array(
				'type'    => 'bool',
				'label'   => __( 'Show this section', 'mytheme-domain' ),
				'default' => true,
			);
		}
		foreach ( $config['fields'] as $key => $field ) {
			$fields[ "mytheme_{$section}_{$key}" ] = $field;
		}
	}
	return $fields;
}

/**
 * Post type a layout belongs to.
 *
 * @param string $layout Layout key.
 * @return string
 */
function mytheme_layout_type( $layout ) {
	return str_starts_with( $layout, 'type:' ) ? substr( $layout, 5 ) : 'page';
}

/**
 * Layout of a post, or an empty string.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function mytheme_layout_of( $post ) {
	if ( 'page' !== $post->post_type ) {
		$layout = 'type:' . $post->post_type;
	} elseif ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $post->ID ) {
		$layout = 'front';
	} else {
		$layout = (string) get_page_template_slug( $post );
	}
	return isset( mytheme_page_layouts()[ $layout ] ) ? $layout : '';
}

add_action( 'init', 'mytheme_register_page_fields', 20 );
/**
 * Register every field for REST, with the rights of the post it belongs to.
 */
function mytheme_register_page_fields() {
	foreach ( array_keys( mytheme_page_layouts() ) as $layout ) {
		$type = mytheme_layout_type( $layout );
		foreach ( mytheme_layout_fields( $layout ) as $key => $field ) {
			$schema = mytheme_schema( $field );
			register_post_meta(
				$type,
				$key,
				array(
					'type'              => $schema['type'],
					'description'       => $schema['description'],
					'single'            => true,
					'default'           => mytheme_default( $field ),
					'show_in_rest'      => array( 'schema' => $schema ),
					'revisions_enabled' => post_type_supports( $type, 'revisions' ),
					'sanitize_callback' => static function ( $value ) use ( $field ) {
						return mytheme_sanitize( $value, $field );
					},
					'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}
}

/**
 * Read a page field in a template. Escape the result when printing.
 *
 * @param string $section Section ID.
 * @param string $key     Field key.
 * @param int    $post_id Post ID, defaults to the queried one.
 * @return mixed
 */
function mytheme_field( $section, $key, $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_queried_object_id();
	return $post_id ? get_post_meta( $post_id, "mytheme_{$section}_{$key}", true ) : '';
}

/**
 * Whether a section is switched on.
 *
 * @param string $section Section ID.
 * @param int    $post_id Post ID, defaults to the queried one.
 * @return bool
 */
function mytheme_section_on( $section, $post_id = 0 ) {
	return (bool) mytheme_field( $section, 'on', $post_id );
}

/**
 * Whether the page is written in its fields only, without the main editor.
 *
 * @param mixed $post Post.
 * @return bool
 */
function mytheme_fields_only( $post ) {
	$layout = $post instanceof WP_Post ? mytheme_layout_of( $post ) : '';
	return $layout && false === ( mytheme_page_layouts()[ $layout ]['editor'] ?? true );
}

add_filter( 'use_block_editor_for_post', 'mytheme_choose_editor', 10, 2 );
/**
 * Show the fields as the whole screen where the main editor is not used. The block editor
 * would hide them in a closed "Meta Boxes" drawer.
 *
 * @param bool    $enabled Whether to use the block editor.
 * @param WP_Post $post    Post.
 * @return bool
 */
function mytheme_choose_editor( $enabled, $post ) {
	return $enabled && ! mytheme_fields_only( $post );
}

add_action( 'add_meta_boxes', 'mytheme_add_metabox', 10, 2 );
/**
 * Add the box to posts that use a layout.
 *
 * @param string  $post_type Post type.
 * @param WP_Post $post      Post.
 */
function mytheme_add_metabox( $post_type, $post ) {
	if ( $post instanceof WP_Post && mytheme_layout_of( $post ) ) {
		remove_meta_box( 'postcustom', $post_type, 'normal' );
		add_meta_box( 'mytheme-fields', __( 'Page content', 'mytheme-domain' ), 'mytheme_render_metabox', $post_type, 'normal', 'high' );
		if ( mytheme_fields_only( $post ) ) {
			// This request only: old content stays in the database.
			remove_post_type_support( $post_type, 'editor' );
		}
	}
}

/**
 * Print the box: one collapsible group per section.
 *
 * @param WP_Post $post Post.
 */
function mytheme_render_metabox( $post ) {
	$layout = mytheme_layout_of( $post );
	$fields = mytheme_layout_fields( $layout );
	$hashes = array();
	foreach ( $fields as $key => $field ) {
		$hashes[ $key ] = mytheme_hash( get_post_meta( $post->ID, $key, true ), $field );
	}
	echo '<div class="wpui wpui-theme wpui-theme--box" data-scheme="light">';
	wp_nonce_field( 'mytheme_fields_' . $post->ID, 'mytheme_nonce' );
	mytheme_form_guard( $hashes );
	echo '<p class="wpui-help">' . esc_html__( 'Empty fields are not shown on the site.', 'mytheme-domain' ) . '</p>';
	$first = true;
	foreach ( mytheme_page_layouts()[ $layout ]['sections'] as $section => $config ) {
		echo '<details class="wpui-group"' . ( $first ? ' open' : '' ) . '><summary>' . esc_html( $config['label'] ) . '</summary><div class="wpui-group__body">';
		$first = false;
		$keys  = empty( $config['switch'] ) ? array_keys( $config['fields'] ) : array_merge( array( 'on' ), array_keys( $config['fields'] ) );
		foreach ( $keys as $key ) {
			$meta  = "mytheme_{$section}_{$key}";
			$field = $fields[ $meta ];
			mytheme_render_field( $field, get_post_meta( $post->ID, $meta, true ), $meta, 'mytheme_fields[' . $meta . ']', empty( $field['depends'] ) ? '' : "mytheme_{$section}_{$field['depends']}" );
		}
		echo '</div></details>';
	}
	mytheme_form_end();
	echo '</div>';
}

add_action( 'save_post', 'mytheme_save_page_fields', 10, 2 );
/**
 * Save only what the editor changed, so REST and MCP edits are not overwritten.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function mytheme_save_page_fields( $post_id, $post ) {
	if ( ! isset( $_POST['mytheme_nonce'], $_POST['mytheme_orig'], $_POST['mytheme_end'], $_POST['mytheme_fields'] ) || ! wp_verify_nonce( sanitize_key( $_POST['mytheme_nonce'] ), 'mytheme_fields_' . $post_id ) ) {
		return;
	}
	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised per field in mytheme_changes().
	$posted = (array) wp_unslash( $_POST['mytheme_fields'] );
	$orig   = wp_unslash( $_POST['mytheme_orig'] );
	$touch  = wp_unslash( $_POST['mytheme_touched'] ?? '' );
	// phpcs:enable

	// The layout may change in the same save, so take the fields that were on the screen.
	$fields = array();
	foreach ( array_keys( mytheme_page_layouts() ) as $layout ) {
		if ( mytheme_layout_type( $layout ) === $post->post_type ) {
			$fields += mytheme_layout_fields( $layout );
		}
	}
	foreach ( mytheme_changes( $fields, $posted, $orig, $touch )['changed'] as $key => $value ) {
		update_post_meta( $post_id, $key, wp_slash( $value ) );
	}
}

add_action( 'admin_enqueue_scripts', 'mytheme_page_field_assets' );
/**
 * Load the kit on edit screens that show the box.
 *
 * @param string $hook Admin screen.
 */
function mytheme_page_field_assets( $hook ) {
	$post = get_post();
	if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && $post && mytheme_layout_of( $post ) ) {
		mytheme_enqueue_kit();
	}
}
