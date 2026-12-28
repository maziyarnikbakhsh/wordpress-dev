<?php
/**
 * Read-only: list every page, post and Elementor template with its texts in order, as JSON.
 *
 * Over SSH, leaving no file on the server:
 *   ssh HOST "cd /path/to/site && wp eval-file -" < extract-content.php > content.json
 *
 * Texts of widgets this script does not know are listed under "unknown", never dropped.
 *
 * Form entries are only counted; no visitor's data is read out.
 *
 * @package wordpress-custom-theme
 */

defined( 'ABSPATH' ) || exit;

$wct_report = array(
	'site'     => home_url( '/' ),
	'wp'       => get_bloginfo( 'version' ),
	'theme'    => get_template(),
	'warnings' => array(),
	'widgets'  => array(),
	'forms'    => array(),
	'posts'    => array(),
);

/** Plain links of a link control. */
$wct_link = static function ( $link ) {
	return is_array( $link ) ? (string) ( $link['url'] ?? '' ) : (string) $link;
};

/** Every setting that looks like text, for widgets without a rule below. */
$wct_texts = static function ( $settings, $path = '' ) use ( &$wct_texts ) {
	$found = array();
	foreach ( (array) $settings as $key => $value ) {
		if ( is_array( $value ) ) {
			$found += $wct_texts( $value, $path . $key . '.' );
		} elseif ( is_string( $value ) && preg_match( '/\p{L}{2}/u', $value ) && ( preg_match( '/title|text|label|content|desc|caption|heading|name|html|shortcode|url|placeholder|message|button/i', (string) $key ) || str_contains( trim( $value ), ' ' ) ) ) {
			$found[ $path . $key ] = $value;
		}
	}
	return $found;
};

/** Background pictures and videos of a section, column or widget, for every state and screen size. */
$wct_backgrounds = static function ( $settings ) {
	$found = array();
	foreach ( $settings as $key => $value ) {
		if ( ! is_array( $value ) || ! str_contains( (string) $key, 'background' ) ) {
			continue;
		}
		foreach ( isset( $value['url'] ) ? array( $value ) : $value as $file ) {
			if ( is_array( $file ) && ! empty( $file['url'] ) ) {
				$found[] = array(
					'place' => $key,
					'image' => (int) ( $file['id'] ?? 0 ),
					'url'   => $file['url'],
				);
			}
		}
	}
	foreach ( $settings as $key => $value ) {
		if ( is_string( $value ) && '' !== $value && str_ends_with( (string) $key, 'background_video_link' ) ) {
			$found[] = array(
				'place' => $key,
				'image' => 0,
				'url'   => $value,
			);
		}
	}
	return $found;
};

/** What to check in an old form: IDs used twice, unfinished settings, who receives it. */
$wct_check_form = static function ( $s, $where ) use ( &$wct_report ) {
	$name    = "$where, form \"" . ( $s['form_name'] ?? '' ) . '"';
	$ids     = array_filter( array_column( $s['form_fields'] ?? array(), 'custom_id' ), 'strlen' );
	$actions = (array) ( $s['submit_actions'] ?? array() );
	foreach ( array_count_values( $ids ) as $id => $count ) {
		if ( $count > 1 ) {
			$wct_report['warnings'][ "$name: $count fields share the ID \"$id\", so only one of their values is stored" ] = true;
		}
	}
	$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	foreach ( array( 'email' => '', 'email2' => '_2' ) as $action => $suffix ) {
		foreach ( array( 'email_to', 'email_to_cc', 'email_to_bcc' ) as $key ) {
			$to = (string) ( $s[ $key . $suffix ] ?? '' );
			if ( '' === $to || str_starts_with( $to, '[' ) ) {
				continue;
			}
			if ( 'email2' === $action && ! in_array( $action, $actions, true ) ) {
				$wct_report['warnings'][ "$name: recipient $to is set but its action is off; do not carry it over" ] = true;
			} elseif ( ! str_ends_with( $to, '@' . $host ) ) {
				$wct_report['warnings'][ "$name: recipient $to is outside $host; confirm it with the owner" ] = true;
			}
		}
	}
};

$wct_walk = static function ( $elements, $where ) use ( &$wct_walk, &$wct_report, $wct_link, $wct_texts, $wct_backgrounds, $wct_check_form ) {
	$out = array();
	foreach ( (array) $elements as $element ) {
		$s    = (array) ( $element['settings'] ?? array() );
		$type = (string) ( $element['widgetType'] ?? '' );
		$item = null;
		if ( str_starts_with( $type ? $type : (string) ( $element['elType'] ?? '' ), 'e-' ) ) {
			$wct_report['warnings'][ "$where uses Elementor 4 elements: check its texts by hand" ] = true;
		}
		$backgrounds = $wct_backgrounds( $s );
		if ( $backgrounds ) {
			$out[] = array(
				'widget'      => $type ? $type : (string) ( $element['elType'] ?? 'section' ),
				'backgrounds' => $backgrounds,
			);
		}
		if ( $type ) {
			$wct_report['widgets'][ $type ] = 1 + ( $wct_report['widgets'][ $type ] ?? 0 );
			switch ( $type ) {
				case 'heading':
					$item = array( 'heading' => $s['title'] ?? '', 'tag' => $s['header_size'] ?? 'h2', 'link' => $wct_link( $s['link'] ?? '' ) );
					break;
				case 'text-editor':
					$item = array( 'html' => $s['editor'] ?? '' );
					break;
				case 'image':
					$item = array( 'image' => (int) ( $s['image']['id'] ?? 0 ), 'url' => $s['image']['url'] ?? '', 'caption' => $s['caption'] ?? '' );
					break;
				case 'image-gallery':
				case 'image-carousel':
				case 'gallery':
					$pictures = $s['wp_gallery'] ?? $s['carousel'] ?? $s['gallery'] ?? array();
					foreach ( $s['galleries'] ?? array() as $row ) {
						$pictures = array_merge( $pictures, $row['multiple_gallery'] ?? array() );
					}
					$item = array( 'images' => array_map( static fn( $row ) => array( 'image' => (int) ( $row['id'] ?? 0 ), 'url' => $row['url'] ?? '' ), $pictures ) );
					break;
				case 'button':
					$item = array( 'button' => $s['text'] ?? '', 'link' => $wct_link( $s['link'] ?? '' ) );
					break;
				case 'icon-list':
					$item = array( 'list' => array_map( static fn( $row ) => array( 'text' => $row['text'] ?? '', 'link' => $wct_link( $row['link'] ?? '' ) ), $s['icon_list'] ?? array() ) );
					break;
				case 'icon-box':
				case 'image-box':
					$item = array( 'box' => $s['title_text'] ?? '', 'text' => $s['description_text'] ?? '', 'link' => $wct_link( $s['link'] ?? '' ), 'image' => (int) ( $s['image']['id'] ?? 0 ) );
					break;
				case 'accordion':
				case 'toggle':
				case 'tabs':
					$item = array( 'panels' => array_map( static fn( $row ) => array( 'title' => $row['tab_title'] ?? '', 'html' => $row['tab_content'] ?? '' ), $s['tabs'] ?? array() ), 'faq_schema' => ! empty( $s['faq_schema'] ) );
					break;
				case 'nested-accordion':
				case 'nested-tabs':
					$panels = array();
					foreach ( $s['items'] ?? $s['tabs'] ?? array() as $i => $row ) {
						$panels[] = array( 'title' => $row['item_title'] ?? $row['tab_title'] ?? '', 'items' => $wct_walk( array( $element['elements'][ $i ] ?? array() ), $where ) );
					}
					$out[] = array( 'widget' => $type, 'panels' => $panels, 'faq_schema' => ! empty( $s['faq_schema'] ) );
					continue 2;
				case 'form':
					$wct_check_form( $s, $where );
					$item = array(
						'form'      => $s['form_name'] ?? '',
						'fields'    => array_map( static fn( $row ) => array_intersect_key( $row, array_flip( array( 'custom_id', 'field_type', 'field_label', 'placeholder', 'required', 'field_options' ) ) ), $s['form_fields'] ?? array() ),
						'button'    => $s['button_text'] ?? '',
						'actions'   => $s['submit_actions'] ?? array(),
						'recipient' => $s['email_to'] ?? '',
					);
					break;
				case 'divider':
				case 'spacer':
					break;
				default:
					$texts = $wct_texts( $s );
					$item  = $texts ? array( 'unknown' => $texts ) : null;
					if ( $texts ) {
						$wct_report['warnings'][ "Widget without a rule: $type" ] = true;
					}
			}
			if ( ! empty( $s['__dynamic__'] ) ) {
				$item            = (array) $item;
				$item['dynamic'] = array_keys( $s['__dynamic__'] );
			}
			if ( $item ) {
				$out[] = array( 'widget' => $type ) + $item;
			}
		}
		if ( ! empty( $element['elements'] ) ) {
			array_push( $out, ...$wct_walk( $element['elements'], $where ) );
		}
	}
	return $out;
};

$wct_types = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) );
if ( post_type_exists( 'elementor_library' ) ) {
	$wct_types[] = 'elementor_library';
}
foreach ( get_posts(
	array(
		'post_type'        => array_unique( $wct_types ),
		'post_status'      => array( 'publish', 'draft', 'private', 'pending', 'future' ),
		'numberposts'      => -1,
		'orderby'          => 'ID',
		'order'            => 'ASC',
		'suppress_filters' => true,
	)
) as $wct_post ) {
	$wct_raw  = get_post_meta( $wct_post->ID, '_elementor_data', true );
	$wct_data = is_string( $wct_raw ) && '' !== $wct_raw ? json_decode( $wct_raw, true ) : $wct_raw;
	$wct_name = "$wct_post->post_type #$wct_post->ID $wct_post->post_name";
	if ( $wct_raw && ! is_array( $wct_data ) ) {
		$wct_report['warnings'][ "$wct_name: _elementor_data cannot be read" ] = true;
	}
	$wct_entry = array(
		'id'          => $wct_post->ID,
		'type'        => $wct_post->post_type,
		'status'      => $wct_post->post_status,
		'slug'        => $wct_post->post_name,
		'url'         => get_permalink( $wct_post ),
		'title'       => $wct_post->post_title,
		'template'    => get_page_template_slug( $wct_post ),
		'image'       => (int) get_post_thumbnail_id( $wct_post ),
		'seo'         => array_filter(
			array(
				'title'       => get_post_meta( $wct_post->ID, 'rank_math_title', true ) ?: get_post_meta( $wct_post->ID, '_yoast_wpseo_title', true ),
				'description' => get_post_meta( $wct_post->ID, 'rank_math_description', true ) ?: get_post_meta( $wct_post->ID, '_yoast_wpseo_metadesc', true ),
			)
		),
		'builder'     => $wct_raw ? 'elementor' : 'editor',
	);
	if ( 'elementor_library' === $wct_post->post_type ) {
		$wct_entry['template_type'] = get_post_meta( $wct_post->ID, '_elementor_template_type', true );
		$wct_entry['conditions']    = get_post_meta( $wct_post->ID, '_elementor_conditions', true );
	}
	if ( is_array( $wct_data ) && $wct_data ) {
		$wct_entry['items'] = $wct_walk( $wct_data, $wct_name );
	} else {
		$wct_entry['content'] = $wct_post->post_content;
	}
	$wct_report['posts'][] = $wct_entry;
}
// Stored entries per form: numbers and failed actions only.
global $wpdb;
$wct_table = $wpdb->prefix . 'e_submissions';
if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wct_table ) ) ) === $wct_table ) {
	$wct_report['forms'] = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT s.post_id, s.form_name, COUNT( DISTINCT s.id ) AS entries, MAX( s.created_at_gmt ) AS last_entry,
				SUM( CASE WHEN l.status = 'failed' THEN 1 ELSE 0 END ) AS failed_actions,
				MAX( CASE WHEN l.status = 'failed' THEN l.created_at_gmt END ) AS last_failure
			FROM %i s LEFT JOIN %i l ON l.submission_id = s.id GROUP BY s.post_id, s.form_name",
			$wct_table,
			$wct_table . '_actions_log'
		),
		ARRAY_A
	);
	foreach ( $wct_report['forms'] as $wct_form ) {
		if ( $wct_form['failed_actions'] > 0 ) {
			$wct_report['warnings'][ "Form \"{$wct_form['form_name']}\": {$wct_form['failed_actions']} failed actions, last on {$wct_form['last_failure']}" ] = true;
		}
	}
}
// Which captcha keys exist decides what the new form must support. The keys themselves are not printed.
$wct_report['captcha_keys'] = array(
	'recaptcha_v2' => (bool) get_option( 'elementor_pro_recaptcha_site_key' ),
	'recaptcha_v3' => (bool) get_option( 'elementor_pro_recaptcha_v3_site_key' ),
);
arsort( $wct_report['widgets'] );
$wct_report['warnings'] = array_keys( $wct_report['warnings'] );
echo wp_json_encode( $wct_report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
