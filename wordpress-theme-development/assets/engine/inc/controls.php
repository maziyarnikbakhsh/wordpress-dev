<?php
/**
 * Form controls of the settings kit. The markup matches the kit's kit.html.
 *
 * @package mytheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print an icon.
 *
 * @param string $name Icon name.
 */
function mytheme_icon( $name ) {
	$icons = array(
		'overview'     => '<path d="M3 11 12 3l9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
		'brand'        => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="8" r="1.4"/><circle cx="8" cy="13" r="1.4"/><circle cx="16" cy="13" r="1.4"/>',
		'contact'      => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a1 1 0 0 1 1 .8l1 4-2.3 2.2a16 16 0 0 0 6.2 6.2l2.2-2.3 4 1a1 1 0 0 1 .8 1z"/>',
		'header'       => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18"/>',
		'footer'       => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 15h18"/>',
		'cta'          => '<path d="M4 8h16v8H4z"/><path d="M9 12h6"/>',
		'blog'         => '<path d="M5 3h14v18H5z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
		'search'       => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'shop'         => '<path d="M5 8h14l1 13H4z"/><path d="M9 8a3 3 0 0 1 6 0"/>',
		'checkout'     => '<circle cx="9" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/><path d="M2 3h3l2.5 12h10L20 7H6"/>',
		'forms'        => '<path d="M3 5h18v14H3z"/><path d="m3 6 9 7 9-7"/>',
		'integrations' => '<path d="M9 2v6M15 2v6M6 8h12v4a6 6 0 0 1-12 0zM12 18v4"/>',
		'tools'        => '<path d="M12 3v12M8 11l4 4 4-4M4 19h16"/>',
		'moon'         => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
		'up'           => '<path d="m6 15 6-6 6 6"/>',
		'down'         => '<path d="m6 9 6 6 6-6"/>',
		'remove'       => '<path d="M6 6l12 12M18 6 6 18"/>',
		'add'          => '<path d="M12 5v14M5 12h14"/>',
	);
	echo '<svg class="wpui-icon" viewBox="0 0 24 24" aria-hidden="true">' . ( $icons[ $name ] ?? $icons['cta'] ) . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup above.
}

/**
 * Print one field: label, help and control.
 *
 * @param array  $field   Field definition.
 * @param mixed  $value   Saved value.
 * @param string $id      Element ID.
 * @param string $name    Input name.
 * @param string $depends ID of the switch this field belongs to.
 */
function mytheme_render_field( $field, $value, $id, $name, $depends = '' ) {
	$data = ' data-setting="' . esc_attr( $id ) . '"' . ( $depends ? ' data-depends="' . esc_attr( $depends ) . '"' : '' );

	if ( 'bool' === $field['type'] ) {
		echo '<div class="wpui-switch-row"' . $data . '><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $field['label'] ) . '</strong>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		if ( ! empty( $field['help'] ) ) {
			echo '<span class="wpui-help">' . esc_html( $field['help'] ) . '</span>';
		}
		echo '</label><span>';
		mytheme_render_input( $field, $value, $id, $name );
		echo '</span></div>';
		return;
	}

	$group = in_array( $field['type'], array( 'array', 'rich' ), true ) || mytheme_is_segmented( $field );
	echo '<div class="wpui-field wpui-field--row"' . $data . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	echo $group ? '<span class="wpui-label" id="' . esc_attr( $id ) . '-l">' : '<label class="wpui-label" for="' . esc_attr( $id ) . '">';
	echo '<span>' . esc_html( $field['label'] ) . '</span>';
	if ( ! empty( $field['help'] ) ) {
		echo '<small>' . esc_html( $field['help'] ) . '</small>';
	}
	echo $group ? '</span>' : '</label>';
	echo '<div class="wpui-control">';
	mytheme_render_input( $field, $value, $id, $name );
	echo '</div></div>';
}

/**
 * Whether a choice is short enough for buttons.
 *
 * @param array $field Field definition.
 * @return bool
 */
function mytheme_is_segmented( $field ) {
	return 'select' === $field['type'] && count( $field['options'] ) <= 4 && mb_strlen( implode( '', $field['options'] ) ) <= 40;
}

/**
 * Print the control alone.
 *
 * @param array  $field  Field definition.
 * @param mixed  $value  Saved value.
 * @param string $id     Element ID, empty inside a repeater row.
 * @param string $name   Input name.
 */
function mytheme_render_input( $field, $value, $id, $name ) {
	$in_row = '' === $id;
	$attrs  = ( $in_row ? '' : ' id="' . esc_attr( $id ) . '"' ) . ' name="' . esc_attr( $name ) . '"';
	if ( $in_row ) {
		$attrs .= ' aria-label="' . esc_attr( $field['label'] ) . '"';
	}
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs is escaped above.
	switch ( $field['type'] ) {
		case 'bool':
			printf( '<input type="hidden" name="%s" value="0"><input type="checkbox" role="switch" class="wpui-switch"%s value="1"%s>', esc_attr( $name ), $attrs, checked( (bool) $value, true, false ) );
			break;

		case 'textarea':
			printf( '<textarea class="wpui-textarea"%s rows="%d"%s>%s</textarea>', $attrs, (int) ( $field['rows'] ?? 3 ), $in_row ? ' placeholder="' . esc_attr( $field['label'] ) . '"' : '', esc_textarea( $value ) );
			break;

		case 'rich':
			if ( $in_row ) {
				printf( '<textarea class="wpui-textarea"%s rows="4" placeholder="%s">%s</textarea>', $attrs, esc_attr( $field['label'] ), esc_textarea( $value ) );
				break;
			}
			wp_editor(
				$value,
				$id,
				array(
					'textarea_name' => $name,
					'textarea_rows' => $field['rows'] ?? 8,
					'media_buttons' => false,
					'teeny'         => true,
				)
			);
			break;

		case 'select':
			if ( ! $in_row && mytheme_is_segmented( $field ) ) {
				echo '<div class="wpui-segmented" role="radiogroup" aria-labelledby="' . esc_attr( $id ) . '-l">';
				foreach ( $field['options'] as $option => $label ) {
					$option_id = $id . '-' . sanitize_html_class( (string) $option, 'none' );
					printf( '<input type="radio" name="%s" id="%s" value="%s"%s><label for="%2$s">%5$s</label>', esc_attr( $name ), esc_attr( $option_id ), esc_attr( (string) $option ), checked( (string) $value, (string) $option, false ), esc_html( $label ) );
				}
				echo '</div>';
				break;
			}
			echo '<select class="wpui-select wpui-input--md"' . $attrs . '>';
			foreach ( $field['options'] as $option => $label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( (string) $option ), selected( (string) $value, (string) $option, false ), esc_html( $label ) );
			}
			echo '</select>';
			break;

		case 'page':
			echo '<select class="wpui-select wpui-input--md"' . $attrs . '><option value="0">' . esc_html__( 'Choose a page', 'mytheme-domain' ) . '</option>';
			foreach ( get_pages() as $page ) {
				printf( '<option value="%d"%s>%s</option>', (int) $page->ID, selected( (int) $value, $page->ID, false ), esc_html( $page->post_title ) );
			}
			echo '</select>';
			break;

		case 'multi':
			printf( '<input type="hidden" name="%1$s" value=""><select class="wpui-multiselect" id="%2$s" name="%1$s[]" multiple>', esc_attr( $name ), esc_attr( $id ) );
			foreach ( $field['options'] as $option => $label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( (string) $option ), selected( in_array( (string) $option, (array) $value, true ), true, false ), esc_html( $label ) );
			}
			echo '</select>';
			break;

		case 'color':
			$value = $value ? $value : mytheme_default( $field );
			printf( '<div class="wpui-color" data-color="%s" data-default="%s">', esc_attr( $field['role'] ?? '' ), esc_attr( mytheme_default( $field ) ) );
			printf( '<input type="color" value="%1$s" aria-label="%2$s"><input class="wpui-input wpui-ltr" dir="ltr"%3$s value="%1$s" maxlength="7" pattern="#[0-9a-fA-F]{6}">', esc_attr( $value ), esc_attr( $field['label'] ), $attrs );
			echo '<button type="button" class="wpui-btn wpui-btn--sm wpui-btn--ghost" data-color-default hidden>' . esc_html__( 'Default', 'mytheme-domain' ) . '</button>';
			if ( ! $in_row ) {
				echo '<div class="wpui-color__swatches" role="group" aria-label="' . esc_attr__( 'Ready colours', 'mytheme-domain' ) . '">';
				foreach ( $field['swatches'] ?? mytheme_swatches() as $swatch ) {
					printf( '<button type="button" class="wpui-color__swatch" data-swatch="%1$s" aria-label="%1$s"></button>', esc_attr( $swatch ) );
				}
				echo '</div>';
			}
			echo '</div>';
			break;

		case 'image':
			$url = $value ? wp_get_attachment_image_url( (int) $value, 'medium' ) : '';
			printf( '<div class="wpui-media%s%s"><input type="hidden" name="%s" value="%s">', empty( $field['dark'] ) ? '' : ' is-on-dark', $url ? ' has-image' : '', esc_attr( $name ), $value ? (int) $value : '' );
			echo '<div class="wpui-media__box">' . ( $url ? '<img src="' . esc_url( $url ) . '" alt="">' : esc_html__( 'No image', 'mytheme-domain' ) ) . '</div>';
			echo '<button type="button" class="wpui-btn wpui-btn--sm"' . ( $in_row ? '' : ' id="' . esc_attr( $id ) . '"' ) . ' data-media-choose>' . esc_html__( 'Choose image', 'mytheme-domain' ) . '</button>';
			echo '<button type="button" class="wpui-btn wpui-btn--sm wpui-btn--ghost" data-media-remove' . ( $url ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'mytheme-domain' ) . '</button></div>';
			break;

		case 'array':
			echo '<div class="wpui-repeater" role="group" aria-labelledby="' . esc_attr( $id ) . '-l"><input type="hidden" name="' . esc_attr( $name ) . '" value=""><ul class="wpui-repeater__list">';
			foreach ( array_values( (array) $value ) as $index => $row ) {
				mytheme_render_row( $field, (array) $row, $name . '[' . $index . ']' );
			}
			echo '</ul><div class="wpui-repeater__empty">' . esc_html__( 'Nothing here yet.', 'mytheme-domain' ) . '</div><template>';
			mytheme_render_row( $field, array(), $name . '[__i__]' );
			echo '</template><div><button type="button" class="wpui-btn wpui-btn--sm" data-row="add">';
			mytheme_icon( 'add' );
			echo esc_html__( 'Add', 'mytheme-domain' ) . '</button></div></div>';
			break;

		case 'secret':
			printf( '<input type="password" class="wpui-input wpui-input--md wpui-ltr" dir="ltr"%s value="" autocomplete="new-password" placeholder="%s">', $attrs, $value ? esc_attr__( 'Saved', 'mytheme-domain' ) : '' );
			echo '<p class="wpui-help">' . esc_html__( 'Never shown again after saving. Leave empty to keep it; type - to remove it.', 'mytheme-domain' ) . '</p>';
			break;

		case 'int':
			echo '<div class="wpui-input-group wpui-input-group--sm">';
			printf( '<input class="wpui-input" type="number"%s value="%d" min="%d"%s>', $attrs, (int) $value, (int) ( $field['min'] ?? 0 ), isset( $field['max'] ) ? ' max="' . (int) $field['max'] . '"' : '' );
			if ( ! empty( $field['suffix'] ) ) {
				echo '<span class="wpui-input-group__addon">' . esc_html( $field['suffix'] ) . '</span>';
			}
			echo '</div>';
			break;

		default:
			$ltr = in_array( $field['type'], array( 'url', 'email', 'tel' ), true ) || isset( $field['pattern'] );
			// Not type="url": browsers refuse /booking/ there and block the whole form. The server checks the value.
			$type = in_array( $field['type'], array( 'email', 'tel' ), true ) ? $field['type'] : 'text';
			if ( 'url' === $field['type'] ) {
				$attrs .= ' inputmode="url"';
			}
			printf(
				'<input class="wpui-input%s"%s type="%s"%s value="%s" placeholder="%s">',
				$ltr ? ( $in_row ? ' wpui-ltr' : ' wpui-input--md wpui-ltr' ) : '',
				$ltr ? ' dir="ltr"' : '',
				esc_attr( $type ),
				$attrs,
				esc_attr( $value ),
				esc_attr( $in_row ? $field['label'] : ( $field['placeholder'] ?? '' ) )
			);
	}
	// phpcs:enable
}

/**
 * Print one repeater row.
 *
 * @param array  $field Repeater definition.
 * @param array  $row   Row values.
 * @param string $name  Name prefix of the row.
 */
function mytheme_render_row( $field, $row, $name ) {
	echo '<li class="wpui-repeater__row"><div class="wpui-repeater__fields">';
	foreach ( $field['fields'] as $key => $sub ) {
		mytheme_render_input( $sub, $row[ $key ] ?? mytheme_default( $sub ), '', $name . '[' . $key . ']' );
	}
	echo '</div><div class="wpui-repeater__tools">';
	$tools = array(
		'up'     => __( 'Move up', 'mytheme-domain' ),
		'down'   => __( 'Move down', 'mytheme-domain' ),
		'remove' => __( 'Remove', 'mytheme-domain' ),
	);
	foreach ( $tools as $tool => $label ) {
		echo '<button type="button" class="wpui-btn wpui-btn--icon wpui-btn--ghost" data-row="' . esc_attr( $tool ) . '" aria-label="' . esc_attr( $label ) . '">';
		mytheme_icon( $tool );
		echo '</button>';
	}
	echo '</div></li>';
}

/**
 * Load the kit on one admin screen.
 */
function mytheme_enqueue_kit() {
	wp_enqueue_media();
	foreach ( array( 'kit', 'settings' ) as $file ) {
		$css  = "assets/admin/$file.css";
		$js   = "assets/admin/$file.js";
		$deps = 'settings' === $file ? array( 'mytheme-kit' ) : array();
		wp_enqueue_style( "mytheme-$file", get_theme_file_uri( $css ), $deps, (string) filemtime( get_theme_file_path( $css ) ) );
		wp_enqueue_script( "mytheme-$file", get_theme_file_uri( $js ), $deps ? array( 'jquery', 'mytheme-kit' ) : array(), (string) filemtime( get_theme_file_path( $js ) ), array( 'in_footer' => true ) );
	}
	wp_add_inline_style( 'mytheme-settings', '.wpui.wpui-theme:not([data-scheme="dark"]){--wpui-primary:' . sanitize_hex_color( mytheme_panel_accent() ) . ';--wpui-primary-hover:color-mix(in srgb,var(--wpui-primary) 85%,#000)}' );

	$kit   = array(
		'search'      => __( 'Search…', 'mytheme-domain' ),
		'noResults'   => __( 'No matching items.', 'mytheme-domain' ),
		'noOptions'   => __( 'No options found.', 'mytheme-domain' ),
		/* translators: %s: option label */
		'remove'      => __( 'Remove %s', 'mytheme-domain' ),
		'selectAll'   => __( 'Select all', 'mytheme-domain' ),
		'clear'       => __( 'Clear', 'mytheme-domain' ),
		'placeholder' => __( 'Select…', 'mytheme-domain' ),
	);
	$theme = array(
		'noImage'   => __( 'No image', 'mytheme-domain' ),
		'pass'      => __( 'readable', 'mytheme-domain' ),
		'fail'      => __( 'too low', 'mytheme-domain' ),
		'noSetting' => __( 'No setting found.', 'mytheme-domain' ),
	);
	wp_add_inline_script( 'mytheme-kit', 'window.wpuiL10n=' . wp_json_encode( $kit ) . ';window.wpuiThemeL10n=' . wp_json_encode( $theme ) . ';', 'before' );
}
