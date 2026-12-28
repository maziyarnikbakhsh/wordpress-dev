<?php
/**
 * Page fields. Example: replace with the project's field table.
 *
 * 'editor' => false hides the main editor of that layout, so the fields are the whole screen.
 * Layout keys: 'front', 'page-templates/name.php' or 'type:post_type'.
 * A section used by several layouts must have the same definition in each: build it with a function.
 *
 * @package mytheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Layouts, their sections and fields.
 *
 * @return array
 */
function mytheme_page_layouts() {
	return array(
		'front' => array(
			'editor'   => false,
			'sections' => array(
				'hero'  => array(
					'label'  => __( 'Hero', 'mytheme-domain' ),
					'fields' => array(
						'title'  => array(
							'type'  => 'text',
							'label' => __( 'Heading', 'mytheme-domain' ),
							'help'  => __( 'The page title is used when empty.', 'mytheme-domain' ),
						),
						'text'   => array(
							'type'  => 'textarea',
							'label' => __( 'Text', 'mytheme-domain' ),
						),
						'image'  => array(
							'type'  => 'image',
							'label' => __( 'Image', 'mytheme-domain' ),
						),
						'button' => array(
							'type'  => 'text',
							'label' => __( 'Button text', 'mytheme-domain' ),
						),
						'link'   => array(
							'type'  => 'url',
							'label' => __( 'Button link', 'mytheme-domain' ),
						),
					),
				),
				'about' => array(
					'label'  => __( 'About', 'mytheme-domain' ),
					'switch' => true,
					'fields' => array(
						'title' => array(
							'type'  => 'text',
							'label' => __( 'Heading', 'mytheme-domain' ),
						),
						'text'  => array(
							'type'  => 'rich',
							'label' => __( 'Text', 'mytheme-domain' ),
						),
					),
				),
				'faq'   => array(
					'label'  => __( 'Questions', 'mytheme-domain' ),
					'switch' => true,
					'fields' => array(
						'items' => array(
							'type'   => 'array',
							'label'  => __( 'Questions', 'mytheme-domain' ),
							'fields' => array(
								'question' => array(
									'type'  => 'text',
									'label' => __( 'Question', 'mytheme-domain' ),
								),
								'answer'   => array(
									'type'  => 'rich',
									'label' => __( 'Answer', 'mytheme-domain' ),
								),
							),
						),
					),
				),
			),
		),
	);
}
