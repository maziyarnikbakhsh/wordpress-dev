<?php
/**
 * Theme settings. Example: replace with the project's field table.
 *
 * Sections: id => label, group (site, templates, system), help, icon (defaults to the id), cards.
 * Field keys: type, label, help, default, setup (listed in the overview), depends (key of a switch),
 * options, fields, rows, min, max, suffix, pattern, placeholder, dark, role, palette, swatches.
 *
 * @package mytheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Accent of the panel: a brand colour with at least 4.5:1 contrast on white.
 *
 * @return string
 */
function mytheme_panel_accent() {
	return '#0f766e';
}

/**
 * Ready colours of the colour picker: the brand palette.
 *
 * @return string[]
 */
function mytheme_swatches() {
	return array( '#14315c', '#0f766e', '#1d4ed8', '#7c3aed', '#be123c', '#c2410c', '#334155', '#f6f8fb' );
}

/**
 * Sections, cards and fields of the panel.
 *
 * @return array
 */
function mytheme_settings_config() {
	return array(
		'brand'        => array(
			'label' => __( 'Brand', 'mytheme-domain' ),
			'group' => 'site',
			'help'  => __( 'Logo and colours used on every page.', 'mytheme-domain' ),
			'cards' => array(
				array(
					'label'  => __( 'Logo', 'mytheme-domain' ),
					'fields' => array(
						'logo'      => array(
							'type'  => 'image',
							'label' => __( 'Logo', 'mytheme-domain' ),
							'help'  => __( 'For light backgrounds.', 'mytheme-domain' ),
							'setup' => true,
						),
						'logo_dark' => array(
							'type'  => 'image',
							'label' => __( 'Logo on dark', 'mytheme-domain' ),
							'help'  => __( 'For the menu and footer.', 'mytheme-domain' ),
							'dark'  => true,
						),
					),
				),
				array(
					'label'   => __( 'Colours', 'mytheme-domain' ),
					'help'    => __( 'The preview updates as you choose.', 'mytheme-domain' ),
					'preview' => true,
					'fields'  => array(
						'color_primary' => array(
							'type'    => 'color',
							'label'   => __( 'Main colour', 'mytheme-domain' ),
							'default' => '#14315c',
							'role'    => 'primary',
							'palette' => 'primary',
						),
						'color_accent'  => array(
							'type'    => 'color',
							'label'   => __( 'Button colour', 'mytheme-domain' ),
							'default' => '#0f766e',
							'role'    => 'accent',
							'palette' => 'accent',
						),
					),
				),
			),
		),
		'contact'      => array(
			'label' => __( 'Contact and social', 'mytheme-domain' ),
			'group' => 'site',
			'help'  => __( 'Entered once, shown everywhere.', 'mytheme-domain' ),
			'cards' => array(
				array(
					'label'  => __( 'Contact', 'mytheme-domain' ),
					'fields' => array(
						'phone'   => array(
							'type'  => 'tel',
							'label' => __( 'Phone', 'mytheme-domain' ),
							'setup' => true,
						),
						'email'   => array(
							'type'  => 'email',
							'label' => __( 'Email', 'mytheme-domain' ),
							'setup' => true,
						),
						'address' => array(
							'type'  => 'textarea',
							'label' => __( 'Address', 'mytheme-domain' ),
							'rows'  => 2,
						),
					),
				),
				array(
					'label'  => __( 'Social', 'mytheme-domain' ),
					'fields' => array(
						'social' => array(
							'type'   => 'array',
							'label'  => __( 'Social links', 'mytheme-domain' ),
							'fields' => array(
								'label' => array(
									'type'  => 'text',
									'label' => __( 'Name', 'mytheme-domain' ),
								),
								'url'   => array(
									'type'  => 'url',
									'label' => __( 'Link', 'mytheme-domain' ),
								),
							),
						),
					),
				),
			),
		),
		'header'       => array(
			'label' => __( 'Header', 'mytheme-domain' ),
			'group' => 'site',
			'cards' => array(
				array(
					'label'  => __( 'Announcement', 'mytheme-domain' ),
					'fields' => array(
						'announcement_on' => array(
							'type'  => 'bool',
							'label' => __( 'Show announcement bar', 'mytheme-domain' ),
							'help'  => __( 'A thin line above the header.', 'mytheme-domain' ),
						),
						'announcement'    => array(
							'type'    => 'text',
							'label'   => __( 'Announcement text', 'mytheme-domain' ),
							'depends' => 'announcement_on',
						),
					),
				),
			),
		),
		'footer'       => array(
			'label' => __( 'Footer', 'mytheme-domain' ),
			'group' => 'site',
			'cards' => array(
				array(
					'label'  => __( 'Footer', 'mytheme-domain' ),
					'fields' => array(
						'copyright' => array(
							'type'    => 'text',
							'label'   => __( 'Copyright line', 'mytheme-domain' ),
							'help'    => __( '{year} and {site} are replaced.', 'mytheme-domain' ),
							'default' => '© {year} {site}',
						),
					),
				),
			),
		),
		'blog'         => array(
			'label' => __( 'Blog', 'mytheme-domain' ),
			'group' => 'templates',
			'cards' => array(
				array(
					'label'  => __( 'List', 'mytheme-domain' ),
					'fields' => array(
						'blog_title'   => array(
							'type'  => 'text',
							'label' => __( 'Title', 'mytheme-domain' ),
						),
						'blog_per_row' => array(
							'type'    => 'select',
							'label'   => __( 'Cards per row', 'mytheme-domain' ),
							'options' => array(
								'2' => __( 'Two', 'mytheme-domain' ),
								'3' => __( 'Three', 'mytheme-domain' ),
							),
							'default' => '3',
						),
						'blog_count'   => array(
							'type'    => 'int',
							'label'   => __( 'Articles per page', 'mytheme-domain' ),
							'min'     => 1,
							'max'     => 48,
							'default' => 9,
						),
						'blog_show'    => array(
							'type'    => 'multi',
							'label'   => __( 'Show on cards', 'mytheme-domain' ),
							'options' => array(
								'date'     => __( 'Date', 'mytheme-domain' ),
								'author'   => __( 'Author', 'mytheme-domain' ),
								'category' => __( 'Category', 'mytheme-domain' ),
							),
						),
					),
				),
			),
		),
		'search'       => array(
			'label' => __( 'Search and 404', 'mytheme-domain' ),
			'group' => 'templates',
			'cards' => array(
				array(
					'label'  => __( 'Not found page', 'mytheme-domain' ),
					'fields' => array(
						'notfound_title' => array(
							'type'    => 'text',
							'label'   => __( 'Title', 'mytheme-domain' ),
							'default' => 'Page not found',
						),
						'notfound_text'  => array(
							'type'  => 'textarea',
							'label' => __( 'Text', 'mytheme-domain' ),
						),
					),
				),
			),
		),
		'forms'        => array(
			'label' => __( 'Contact form', 'mytheme-domain' ),
			'group' => 'system',
			'cards' => array(
				array(
					'label'  => __( 'Delivery', 'mytheme-domain' ),
					'fields' => array(
						'form_recipient' => array(
							'type'  => 'email',
							'label' => __( 'Send messages to', 'mytheme-domain' ),
							'setup' => true,
						),
					),
				),
			),
		),
		'integrations' => array(
			'label' => __( 'Integrations', 'mytheme-domain' ),
			'group' => 'system',
			'help'  => __( 'Enter an ID; the theme writes the code.', 'mytheme-domain' ),
			'cards' => array(
				array(
					'label'  => __( 'Google', 'mytheme-domain' ),
					'fields' => array(
						'ga4_id'           => array(
							'type'        => 'text',
							'label'       => __( 'Analytics ID', 'mytheme-domain' ),
							'pattern'     => 'G-[A-Z0-9]{4,20}',
							'placeholder' => 'G-XXXXXXXXXX',
						),
						'captcha_type'     => array(
							'type'    => 'select',
							'label'   => __( 'Captcha type', 'mytheme-domain' ),
							'help'    => __( 'Must match the keys: v2 keys do not work as v3.', 'mytheme-domain' ),
							'default' => 'v2',
							'options' => array(
								'v2' => __( 'v2 checkbox', 'mytheme-domain' ),
								'v3' => __( 'v3 invisible', 'mytheme-domain' ),
							),
						),
						'captcha_site_key' => array(
							'type'  => 'text',
							'label' => __( 'Captcha site key', 'mytheme-domain' ),
							'setup' => true,
						),
						'captcha_secret'   => array(
							'type'  => 'secret',
							'label' => __( 'Captcha secret key', 'mytheme-domain' ),
						),
					),
				),
			),
		),
	);
}
