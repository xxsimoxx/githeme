<?php
/**
 * Appearance presets for the Customizer.
 *
 * @package githeme
 */

defined( 'ABSPATH' ) || exit;

/** Only settings explicitly in this list can be changed by a preset. */
function githeme_preset_defaults() {
	$settings = array(
		'githeme_color_primary',
		'githeme_color_secondary',
		'githeme_color_text',
		'githeme_color_background',
		'githeme_color_link',
		'githeme_color_header_background',
		'githeme_color_footer_background',
		'githeme_color_header_text',
		'githeme_color_header_link',
		'githeme_color_footer_text',
		'githeme_color_footer_link',
		'githeme_font_family',
		'githeme_font_size',
		'githeme_heading_scale',
		'githeme_width_content',
		'githeme_width_wide',
		'githeme_width_layout',
		'githeme_logo_height',
		'githeme_header_layout',
		'githeme_navigation_style',
		'githeme_header_mode',
		'githeme_sticky_mobile',
		'githeme_compact_logo_height',
	);
	return array_intersect_key( githeme_defaults(), array_fill_keys( $settings, true ) );
}

/** Use the theme defaults for every setting a preset leaves unspecified. */
function githeme_presets() {
	$presets  = array(
		'classic'       => array(
			'label'       => __( 'Classic', 'githeme' ),
			'description' => __( 'The original GiTheme appearance.', 'githeme' ),
			'settings'    => array(),
		),
		'editorial'     => array(
			'label'       => __( 'Editorial', 'githeme' ),
			'description' => __( 'Serif typography with warm paper tones and deep green accents.', 'githeme' ),
			'settings'    => array(
				'githeme_color_primary'           => '#214b43',
				'githeme_color_secondary'         => '#4b655b',
				'githeme_color_text'              => '#282f2b',
				'githeme_color_background'        => '#f8f5ed',
				'githeme_color_link'              => '#214b43',
				'githeme_color_header_background' => '#f0eee3',
				'githeme_color_footer_background' => '#f0eee3',
				'githeme_font_family'             => 'source-serif-4',
				'githeme_heading_scale'           => '1.333',
				'githeme_width_layout'            => 68,
				'githeme_navigation_style'        => 'underline',
			),
		),
		'high-contrast' => array(
			'label'       => __( 'High Contrast', 'githeme' ),
			'description' => __( 'Larger text and a narrower reading column with burgundy accents.', 'githeme' ),
			'settings'    => array(
				'githeme_color_primary'           => '#70283e',
				'githeme_color_secondary'         => '#625044',
				'githeme_color_text'              => '#292421',
				'githeme_color_background'        => '#f7f3eb',
				'githeme_color_link'              => '#70283e',
				'githeme_color_header_background' => '#ebe3d7',
				'githeme_color_footer_background' => '#ebe3d7',
				'githeme_font_family'             => 'atkinson-hyperlegible-next',
				'githeme_font_size'               => 1.125,
				'githeme_width_content'           => 42,
				'githeme_navigation_style'        => 'filled',
			),
		),
		'vibrant'       => array(
			'label'       => __( 'Vibrant', 'githeme' ),
			'description' => __( 'Violet and tangerine accents, a wider reading column, and a sticky header.', 'githeme' ),
			'settings'    => array(
				'githeme_color_primary'           => '#59349b',
				'githeme_color_secondary'         => '#c04e20',
				'githeme_color_text'              => '#292439',
				'githeme_color_background'        => '#faf7fd',
				'githeme_color_link'              => '#59349b',
				'githeme_color_header_background' => '#eee6f8',
				'githeme_color_footer_background' => '#eee6f8',
				'githeme_font_family'             => 'source-sans-3',
				'githeme_width_content'           => 52,
				'githeme_navigation_style'        => 'filled',
				'githeme_header_mode'             => 'sticky',
			),
		),
		'dark'          => array(
			'label'       => __( 'Dark', 'githeme' ),
			'description' => __( 'Espresso surfaces, copper accents, and sans-serif typography.', 'githeme' ),
			'settings'    => array(
				'githeme_color_primary'           => '#e2a482',
				'githeme_color_secondary'         => '#b8a69a',
				'githeme_color_text'              => '#e9dfd6',
				'githeme_color_background'        => '#292321',
				'githeme_color_link'              => '#e2a482',
				'githeme_color_header_background' => '#1d1816',
				'githeme_color_footer_background' => '#1d1816',
				'githeme_color_header_text'       => '#f0e4d8',
				'githeme_color_header_link'       => '#efb89a',
				'githeme_color_footer_text'       => '#f0e4d8',
				'githeme_color_footer_link'       => '#efb89a',
				'githeme_font_family'             => 'source-sans-3',
				'githeme_navigation_style'        => 'underline',
			),
		),
	);
	$defaults = githeme_preset_defaults();
	foreach ( $presets as &$preset ) {
		$preset['settings'] = array_replace( $defaults, array_intersect_key( $preset['settings'], $defaults ) );
	}
	unset( $preset );
	return $presets;
}

function githeme_customize_presets( $manager ) {
	require_once __DIR__ . '/class-githeme-presets-control.php';
	$manager->add_section(
		'githeme_presets',
		array(
			'title'    => __( 'Presets', 'githeme' ),
			'priority' => 39,
		)
	);
	$manager->add_control(
		new Githeme_Presets_Control(
			$manager,
			'githeme_presets',
			array(
				'section'  => 'githeme_presets',
				'settings' => array(),
			)
		)
	);
}
add_action( 'customize_register', 'githeme_customize_presets' );
