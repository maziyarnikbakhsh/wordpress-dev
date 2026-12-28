<?php
/**
 * Field engine: one definition drives sanitising, REST, forms, import and export.
 *
 * @package mytheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sanitise one value according to its field definition.
 *
 * @param mixed $value Unslashed value.
 * @param array $field Field definition.
 * @return mixed
 */
function mytheme_sanitize( $value, $field ) {
	switch ( $field['type'] ) {
		case 'array':
			$rows = array();
			foreach ( is_array( $value ) ? $value : array() as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$clean   = array();
				$content = false;
				foreach ( $field['fields'] as $name => $sub ) {
					$clean[ $name ] = mytheme_sanitize( $row[ $name ] ?? mytheme_default( $sub ), $sub );
					// A choice, switch or colour alone does not make a row worth keeping.
					if ( $clean[ $name ] && ! in_array( $sub['type'], array( 'select', 'bool', 'color' ), true ) ) {
						$content = true;
					}
				}
				if ( $content ) {
					$rows[] = $clean;
				}
			}
			return $rows;
		case 'multi':
			$value = array_map( 'strval', array_filter( is_array( $value ) ? $value : array(), 'is_scalar' ) );
			return array_values( array_intersect( array_map( 'strval', array_keys( $field['options'] ) ), $value ) );
		case 'bool':
			return is_scalar( $value ) && rest_sanitize_boolean( $value );
	}

	$value = is_scalar( $value ) ? str_replace( "\r\n", "\n", (string) $value ) : '';

	switch ( $field['type'] ) {
		case 'textarea':
			return sanitize_textarea_field( $value );
		case 'rich':
			return trim( wp_kses_post( $value ) );
		case 'url':
			return esc_url_raw( trim( $value ) );
		case 'email':
			return sanitize_email( $value );
		case 'color':
			return preg_match( '/^#[0-9a-f]{6}$/i', $value ) ? strtolower( $value ) : mytheme_default( $field );
		case 'int':
			return min( $field['max'] ?? PHP_INT_MAX, max( $field['min'] ?? 0, (int) $value ) );
		case 'image':
		case 'page':
			return absint( $value );
		case 'select':
			return isset( $field['options'][ $value ] ) ? $value : (string) mytheme_default( $field );
		default:
			$value = sanitize_text_field( $value );
			return isset( $field['pattern'] ) && ! preg_match( '/^(?:' . $field['pattern'] . ')$/', $value ) ? '' : $value;
	}
}

/**
 * Whether the editor typed something that sanitising would throw away.
 *
 * @param mixed $value Unslashed value.
 * @param array $field Field definition.
 * @return bool
 */
function mytheme_is_invalid( $value, $field ) {
	if ( ! is_string( $value ) || '' === trim( $value ) ) {
		return false;
	}
	if ( 'color' === $field['type'] ) {
		return ! preg_match( '/^#[0-9a-f]{6}$/i', $value );
	}
	return ( in_array( $field['type'], array( 'email', 'url' ), true ) || isset( $field['pattern'] ) ) && '' === mytheme_sanitize( $value, $field );
}

/**
 * Value of a field that was never saved.
 *
 * @param array $field Field definition.
 * @return mixed
 */
function mytheme_default( $field ) {
	if ( isset( $field['default'] ) ) {
		return $field['default'];
	}
	switch ( $field['type'] ) {
		case 'bool':
			return false;
		case 'int':
			return $field['min'] ?? 0;
		case 'image':
		case 'page':
			return 0;
		case 'array':
		case 'multi':
			return array();
		case 'select':
			return (string) array_key_first( $field['options'] );
		default:
			return '';
	}
}

/**
 * JSON schema of a field, for REST and MCP.
 *
 * @param array $field Field definition.
 * @return array
 */
function mytheme_schema( $field ) {
	$types  = array(
		'bool'  => 'boolean',
		'int'   => 'integer',
		'image' => 'integer',
		'page'  => 'integer',
		'array' => 'array',
		'multi' => 'array',
	);
	$schema = array(
		'type'        => $types[ $field['type'] ] ?? 'string',
		'description' => trim( $field['label'] . '. ' . ( $field['help'] ?? '' ) ),
	);
	if ( 'select' === $field['type'] ) {
		$schema['enum'] = array_map( 'strval', array_keys( $field['options'] ) );
	} elseif ( 'multi' === $field['type'] ) {
		$schema['items'] = array(
			'type' => 'string',
			'enum' => array_map( 'strval', array_keys( $field['options'] ) ),
		);
	} elseif ( 'array' === $field['type'] ) {
		$schema['items'] = array(
			'type'                 => 'object',
			'properties'           => array_map( 'mytheme_schema', $field['fields'] ),
			'additionalProperties' => false,
		);
	}
	return $schema;
}

/**
 * Fingerprint of a value, used to skip fields the editor did not change.
 *
 * @param mixed $value Value.
 * @param array $field Field definition.
 * @return string
 */
function mytheme_hash( $value, $field ) {
	$value = mytheme_sanitize( $value, $field );
	if ( 'rich' === $field['type'] ) {
		// The visual editor adds and removes paragraph tags and line breaks by itself.
		$value = trim( (string) preg_replace( array( '/\s+/', '/\s*(<[^>]+>)\s*/' ), array( ' ', '$1' ), wpautop( $value ) ) );
	}
	return md5( (string) wp_json_encode( $value ) );
}

/**
 * Record what the form was loaded with.
 *
 * @param array $hashes Hash per field key.
 */
function mytheme_form_guard( $hashes ) {
	printf( '<input type="hidden" name="mytheme_orig" value="%s">', esc_attr( (string) wp_json_encode( $hashes ) ) );
	// Filled by settings.js: the block editor saves again and again without reloading the form.
	echo '<input type="hidden" name="mytheme_touched" value="" data-touched>';
}

/**
 * Last input of the form. When it does not arrive, PHP cut the form and nothing may be saved.
 */
function mytheme_form_end() {
	echo '<input type="hidden" name="mytheme_end" value="1">';
}

/**
 * Posted fields that were really changed.
 *
 * @param array $fields  Field definitions by key.
 * @param array $posted  Unslashed raw values by key.
 * @param mixed $orig    Unslashed JSON from mytheme_form_guard().
 * @param mixed $touched Unslashed, comma-separated keys the editor touched.
 * @return array { changed: array of values, invalid: array of labels }
 */
function mytheme_changes( $fields, $posted, $orig, $touched = '' ) {
	$touched = explode( ',', is_string( $touched ) ? $touched : '' );
	$orig    = json_decode( is_string( $orig ) ? $orig : '', true );
	$result  = array(
		'changed' => array(),
		'invalid' => array(),
	);
	foreach ( $fields as $key => $field ) {
		if ( ! is_array( $orig ) || ! isset( $orig[ $key ] ) || ! array_key_exists( $key, $posted ) ) {
			continue;
		}
		if ( mytheme_is_invalid( $posted[ $key ], $field ) ) {
			$result['invalid'][] = $field['label'];
			continue;
		}
		if ( mytheme_hash( $posted[ $key ], $field ) !== $orig[ $key ] || in_array( $key, $touched, true ) ) {
			$result['changed'][ $key ] = 'secret' === $field['type'] ? $posted[ $key ] : mytheme_sanitize( $posted[ $key ], $field );
		}
	}
	return $result;
}

/**
 * Paragraphs and safe HTML of a rich field.
 *
 * @param string $value Stored value.
 * @return string
 */
function mytheme_rich( $value ) {
	return wp_kses_post( wpautop( $value ) );
}

/**
 * Replace the allowed tokens. The result is not escaped: escape it when printing.
 *
 * @param string $text Text with tokens.
 * @return string
 */
function mytheme_tokens( $text ) {
	return strtr(
		$text,
		array(
			'{year}'  => wp_date( 'Y' ),
			'{site}'  => get_bloginfo( 'name' ),
			'{query}' => get_search_query( false ),
		)
	);
}
