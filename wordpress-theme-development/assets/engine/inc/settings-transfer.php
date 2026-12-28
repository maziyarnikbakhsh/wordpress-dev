<?php
/**
 * Import and export of theme settings and page texts as one JSON file.
 *
 * Images and pages are stored by path, because IDs differ between sites. Secrets are never included.
 *
 * @package mytheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turn IDs into paths, or paths back into IDs.
 *
 * @param mixed $value   Value.
 * @param array $field   Field definition.
 * @param bool  $export  Direction.
 * @param array $missing Paths not found on this site.
 * @return mixed
 */
function mytheme_portable( $value, $field, $export, &$missing ) {
	if ( 'array' === $field['type'] ) {
		$rows = array();
		foreach ( is_array( $value ) ? $value : array() as $row ) {
			foreach ( $field['fields'] as $key => $sub ) {
				if ( is_array( $row ) && isset( $row[ $key ] ) ) {
					$row[ $key ] = mytheme_portable( $row[ $key ], $sub, $export, $missing );
				}
			}
			$rows[] = $row;
		}
		return $rows;
	}
	if ( ! in_array( $field['type'], array( 'image', 'page' ), true ) ) {
		return $value;
	}
	if ( $export ) {
		if ( ! $value ) {
			return '';
		}
		return 'image' === $field['type'] ? (string) get_post_meta( (int) $value, '_wp_attached_file', true ) : (string) get_page_uri( (int) $value );
	}
	if ( ! is_string( $value ) || '' === $value ) {
		return 0;
	}
	if ( 'page' === $field['type'] ) {
		$page = get_page_by_path( $value );
		$id   = $page ? $page->ID : 0;
	} else {
		$found = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => '_wp_attached_file', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Rare admin action.
				'meta_value'  => $value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Rare admin action.
			)
		);
		$id    = $found ? (int) $found[0] : 0;
	}
	if ( ! $id ) {
		$missing[] = $value;
	}
	return $id;
}

/**
 * Posts that use a layout, by "type:path".
 *
 * @return WP_Post[]
 */
function mytheme_layout_posts() {
	$posts = array();
	$types = array_unique( array_map( 'mytheme_layout_type', array_keys( mytheme_page_layouts() ) ) );
	foreach ( $types ? get_posts(
		array(
			'post_type'   => $types,
			'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ),
			'numberposts' => -1,
		)
	) : array() as $post ) {
		if ( mytheme_layout_of( $post ) ) {
			$posts[ $post->post_type . ':' . get_page_uri( $post ) ] = $post;
		}
	}
	return $posts;
}

/**
 * Everything the export file holds.
 *
 * @return array
 */
function mytheme_export_data() {
	$missing = array();
	$data    = array(
		'format'   => 'mytheme-1',
		'settings' => array(),
		'pages'    => array(),
	);
	foreach ( mytheme_settings_fields() as $name => $field ) {
		if ( 'secret' !== $field['type'] ) {
			$data['settings'][ $name ] = mytheme_portable( get_option( $name ), $field, true, $missing );
		}
	}
	foreach ( mytheme_layout_posts() as $path => $post ) {
		foreach ( mytheme_layout_fields( mytheme_layout_of( $post ) ) as $key => $field ) {
			$data['pages'][ $path ][ $key ] = mytheme_portable( get_post_meta( $post->ID, $key, true ), $field, true, $missing );
		}
	}
	return $data;
}

/**
 * Compare a file with this site without saving anything.
 *
 * @param mixed $data Decoded file.
 * @return array|WP_Error { changes: array[], skipped: string[] }
 */
function mytheme_import_plan( $data ) {
	if ( ! is_array( $data ) || 'mytheme-1' !== ( $data['format'] ?? '' ) ) {
		return new WP_Error( 'mytheme_format', __( 'This is not an export file of this theme.', 'mytheme-domain' ) );
	}
	$plan    = array(
		'changes' => array(),
		'skipped' => array(),
	);
	$compare = static function ( $values, $fields, $post, $current ) use ( &$plan ) {
		foreach ( is_array( $values ) ? $values : array() as $key => $value ) {
			$label = ( $post ? get_the_title( $post ) . ': ' : '' ) . ( $fields[ $key ]['label'] ?? $key );
			if ( ! isset( $fields[ $key ] ) || 'secret' === $fields[ $key ]['type'] ) {
				$plan['skipped'][] = $label;
				continue;
			}
			$missing = array();
			$value   = mytheme_portable( $value, $fields[ $key ], false, $missing );
			foreach ( $missing as $path ) {
				/* translators: 1: field name, 2: file or page */
				$plan['skipped'][] = sprintf( __( '%1$s: "%2$s" is not on this site', 'mytheme-domain' ), $label, $path );
			}
			if ( $missing && 'array' !== $fields[ $key ]['type'] ) {
				continue;
			}
			$old = $current( $key );
			if ( mytheme_hash( $value, $fields[ $key ] ) !== mytheme_hash( $old, $fields[ $key ] ) ) {
				$plan['changes'][] = array(
					'post'  => $post ? $post->ID : 0,
					'key'   => $key,
					'label' => $label,
					'old'   => $old,
					'new'   => mytheme_sanitize( $value, $fields[ $key ] ),
				);
			}
		}
	};
	$compare( $data['settings'] ?? array(), mytheme_settings_fields(), null, 'get_option' );
	$posts = mytheme_layout_posts();
	foreach ( is_array( $data['pages'] ?? null ) ? $data['pages'] : array() as $path => $values ) {
		if ( ! isset( $posts[ $path ] ) ) {
			$plan['skipped'][] = $path;
			continue;
		}
		$post = $posts[ $path ];
		$compare(
			$values,
			mytheme_layout_fields( mytheme_layout_of( $post ) ),
			$post,
			static function ( $key ) use ( $post ) {
				return get_post_meta( $post->ID, $key, true );
			}
		);
	}
	return $plan;
}

/**
 * Save a plan.
 *
 * @param array $plan Result of mytheme_import_plan().
 */
function mytheme_import_apply( $plan ) {
	foreach ( $plan['changes'] as $change ) {
		if ( $change['post'] ) {
			if ( current_user_can( 'edit_post', $change['post'] ) ) {
				update_post_meta( $change['post'], $change['key'], wp_slash( $change['new'] ) );
			}
		} else {
			update_option( $change['key'], $change['new'] );
		}
	}
}

add_action( 'admin_post_mytheme_export', 'mytheme_handle_export' );
/**
 * Download the export file.
 */
function mytheme_handle_export() {
	check_admin_referer( 'mytheme_export', 'mytheme_export_nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'mytheme-domain' ), '', array( 'response' => 403 ) );
	}
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Content-Disposition: attachment; filename="mytheme-' . wp_date( 'Y-m-d' ) . '.json"' );
	echo wp_json_encode( mytheme_export_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
}

add_action( 'admin_post_mytheme_import', 'mytheme_handle_import' );
/**
 * Check an uploaded file, or apply the plan the user has seen.
 */
function mytheme_handle_import() {
	check_admin_referer( 'mytheme_import', 'mytheme_import_nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'mytheme-domain' ), '', array( 'response' => 403 ) );
	}
	$store = 'mytheme_import_' . get_current_user_id();
	$state = 'failed';
	if ( isset( $_POST['cancel'] ) ) {
		delete_transient( $store );
		$state = '';
	} elseif ( isset( $_POST['apply'] ) ) {
		$plan = get_transient( $store );
		if ( is_array( $plan ) ) {
			mytheme_import_apply( $plan );
			delete_transient( $store );
			$state = 'done';
		}
	} elseif ( isset( $_FILES['file']['tmp_name'], $_FILES['file']['size'] ) && $_FILES['file']['size'] <= 2 * MB_IN_BYTES && is_uploaded_file( $_FILES['file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Path made by PHP and checked here.
		$plan = mytheme_import_plan( json_decode( (string) file_get_contents( $_FILES['file']['tmp_name'] ), true, 32 ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local upload, read once and never stored.
		if ( ! is_wp_error( $plan ) ) {
			set_transient( $store, $plan, 15 * MINUTE_IN_SECONDS );
			$state = 'check';
		}
	}
	wp_safe_redirect( admin_url( 'themes.php?page=mytheme-settings' . ( $state ? '&mytheme_import=' . $state : '' ) . '#tools' ) );
	exit;
}

/**
 * Print the import and export section.
 */
function mytheme_render_tools() {
	$state = isset( $_GET['mytheme_import'] ) ? sanitize_key( $_GET['mytheme_import'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Chooses a message only.
	$plan  = 'check' === $state ? get_transient( 'mytheme_import_' . get_current_user_id() ) : false;

	echo '<section class="wpui-tabpanel" id="tools" hidden>';
	mytheme_head( __( 'Import and export', 'mytheme-domain' ), __( 'Move settings between sites. Secret keys are never included.', 'mytheme-domain' ), 'page' );
	if ( 'failed' === $state ) {
		echo '<div class="wpui-notice wpui-notice--error" role="alert"><p>' . esc_html__( 'Nothing was imported. Choose a JSON file exported by this theme, up to 2 MB.', 'mytheme-domain' ) . '</p></div>';
	} elseif ( 'done' === $state ) {
		echo '<div class="wpui-notice wpui-notice--success" role="status"><p>' . esc_html__( 'Import finished.', 'mytheme-domain' ) . '</p></div>';
	}

	echo '<section class="wpui-card">';
	mytheme_head( __( 'Export', 'mytheme-domain' ), __( 'Download page texts and settings as one JSON file.', 'mytheme-domain' ) );
	echo '<div class="wpui-card__body"><form action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post"><input type="hidden" name="action" value="mytheme_export">';
	wp_nonce_field( 'mytheme_export', 'mytheme_export_nonce' );
	echo '<button type="submit" class="wpui-btn">';
	mytheme_icon( 'tools' );
	echo '<span>' . esc_html__( 'Download', 'mytheme-domain' ) . '</span></button></form></div></section>';

	echo '<section class="wpui-card">';
	mytheme_head( __( 'Import', 'mytheme-domain' ), __( 'You see what will change before anything is saved.', 'mytheme-domain' ) );
	echo '<div class="wpui-card__body"><form action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="mytheme_import">';
	wp_nonce_field( 'mytheme_import', 'mytheme_import_nonce' );
	if ( is_array( $plan ) ) {
		/* translators: %d: number of values */
		echo '<p><strong>' . esc_html( sprintf( _n( '%d value will change.', '%d values will change.', count( $plan['changes'] ), 'mytheme-domain' ), count( $plan['changes'] ) ) ) . '</strong></p><dl class="wpui-where">';
		foreach ( $plan['changes'] as $change ) {
			echo '<dt>' . esc_html( $change['label'] ) . '</dt><dd>' . esc_html( mytheme_short( $change['old'] ) ) . ' &rarr; ' . esc_html( mytheme_short( $change['new'] ) ) . '</dd>';
		}
		echo '</dl>';
		if ( $plan['skipped'] ) {
			echo '<div class="wpui-notice wpui-notice--warning"><p>' . esc_html__( 'Skipped:', 'mytheme-domain' ) . ' ' . esc_html( implode( ', ', $plan['skipped'] ) ) . '</p></div>';
		}
		echo '<div class="wpui-actions"><button type="submit" name="apply" value="1" class="wpui-btn wpui-btn--primary"' . disabled( ! $plan['changes'], true, false ) . '>' . esc_html__( 'Import', 'mytheme-domain' ) . '</button> <button type="submit" name="cancel" value="1" class="wpui-btn wpui-btn--ghost">' . esc_html__( 'Cancel', 'mytheme-domain' ) . '</button></div>';
	} else {
		echo '<div class="wpui-field"><label class="wpui-label" for="mytheme-file">' . esc_html__( 'JSON file', 'mytheme-domain' ) . '</label><input type="file" id="mytheme-file" name="file" accept="application/json,.json" required></div><button type="submit" class="wpui-btn">' . esc_html__( 'Check file', 'mytheme-domain' ) . '</button>';
	}
	echo '</form></div></section></section>';
}

/**
 * Short form of a value for the import list.
 *
 * @param mixed $value Value.
 * @return string
 */
function mytheme_short( $value ) {
	if ( is_bool( $value ) ) {
		return $value ? __( 'On', 'mytheme-domain' ) : __( 'Off', 'mytheme-domain' );
	}
	if ( is_array( $value ) ) {
		/* translators: %d: number of rows */
		return sprintf( _n( '%d item', '%d items', count( $value ), 'mytheme-domain' ), count( $value ) );
	}
	$value = wp_strip_all_tags( (string) $value );
	return '' === $value ? '-' : wp_html_excerpt( $value, 60, '…' );
}
